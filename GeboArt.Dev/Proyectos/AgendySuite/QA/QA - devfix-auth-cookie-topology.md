---
tags: [AgendySuite, qa]
tipo: reporte-qa
fecha: 2026-11-23
estado: APROBADO
---

# Certificación de Calidad (QA) — Remediación Devfix Topología de Cookies de Sesión y Unauthorized

Enlace al proyecto: [[AgendySuite]]

## 1. Resumen Ejecutivo
Se certifica formalmente la verificación técnica y de seguridad de la remediación implementada en el flujo `/devfix` para resolver la anomalía:
`"problemas al iniciar sesion: Error: Unauthorized - No token provided"`

- **Defecto Reportado**: Al iniciar sesión localmente con la matriz ortogonal 2x2 configurada en `APP_TOPOLOGY=LOCAL` y `APP_ENV=PRODUCTION`, el navegador rechazaba almacenar la cookie `auth_token` debido a que el backend fijaba `domain="tetecreativaagency.com"` y `secure=true` sobre conexiones HTTP locales (`http://localhost:3000` y `http://10.0.9.3:3000`), provocando que subsiguientes peticiones del cliente API no enviaran credenciales y arrojaran `Error: Unauthorized - No token provided`. Adicionalmente, `Header.tsx` disparaba `loadUnread` sin suprimir la redirección en 401, forzando navegaciones en bucle a `/login`.
- **Causa Raíz (RCA)**:
  1. `isProductionEnvironment()` en `backend/internal/handlers/auth.go` asumía que cualquier configuración con `APP_ENV=PRODUCTION` o perfil `production` debía emitir cookies con `domain="tetecreativaagency.com"` y `Secure=true`, desconociendo que bajo la arquitectura de matriz 2x2 la topología física puede ser `LOCAL` aun operando con la base de producción local.
  2. En `backend/internal/handlers/invitation_handler.go`, `setAuthCookie` inspeccionaba únicamente variables legacy y forzaba el dominio institucional si se detectaban variables de conexión.
  3. En `frontend/src/components/Header.tsx`, `loadUnread` ejecutaba `api.get("/notificaciones/unread-count")` con el valor por defecto de `redirectOn401: true`, causando que cualquier respuesta 401 expulsara al usuario hacia `/login`.
- **Remediación Aplicada**:
  1. Implementación de `resolveAuthCookieParams(r *http.Request)` desacoplando topología física (`ActiveTopology() == AppTopologyLocal`) de `APP_ENV`. En topología LOCAL sobre HTTP, la cookie se emite con `domain=""` y `secure=false`, permitiendo al navegador aceptarla en `localhost` o IPs de red local (`10.0.9.3:3000`).
  2. Preservación estricta del dominio institucional `domain="tetecreativaagency.com"` y `secure=true` únicamente para despliegues remotos reales sobre `*.tetecreativaagency.com` bajo HTTPS / proxies reversos.
  3. Modificación de `setAuthCookie` en `invitation_handler.go` para consumir `resolveAuthCookieParams(r)` de manera homogénea.
  4. Configuración explícita de `{ redirectOn401: false }` en la invocación de `loadUnread` en `Header.tsx`.

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **Criterio 1.1 (Caso Feliz - Topología LOCAL con APP_ENV=PRODUCTION en HTTP)**: En topología `LOCAL`, la cookie `auth_token` se emite con `domain=""`, `secure=false` y `SameSite=Lax`, siendo aceptada en `http://localhost:3000` | `backend/internal/handlers/auth_cookie_test.go` > `TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_with_PRODUCTION_env_on_HTTP_must_not_enforce_domain_or_secure` | **OK** |
| **Criterio 1.2 (Caso Límite - Topología LOCAL en IP de Red LAN HTTP)**: En topología `LOCAL`, una petición HTTP hacia una IP LAN privada (ej. `http://10.0.9.3:3000`) emite cookie con `domain=""` y `secure=false` | `backend/internal/handlers/auth_cookie_test.go` > `TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_on_LAN_IP_over_HTTP_must_not_enforce_domain_or_secure` | **OK** |
| **Criterio 1.3 (Caso Límite - Topología LOCAL con HTTPS vía proxy/TLS)**: Si la topología es `LOCAL` pero la petición viaja con `X-Forwarded-Proto: https` o TLS nativo, activa `secure=true` manteniendo `domain=""` | `backend/internal/handlers/auth_cookie_test.go` > `TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_over_HTTPS_via_X-Forwarded-Proto_enables_secure_without_domain` y `native_TLS` | **OK** |
| **Criterio 2.1 (Caso Feliz - Topología REMOTE Institucional)**: En despliegue remoto bajo `tetecreativaagency.com`, la cookie preserva `domain="tetecreativaagency.com"`, `secure=true` y `SameSite=Lax` | `backend/internal/handlers/auth_cookie_test.go` > `TestResolveAuthCookieParams_RemoteTopology/REMOTE_topology_on_tetecreativaagency.com_enforces_domain_and_secure` | **OK** |
| **Criterio 2.2 (Caso Límite - REMOTE con Túnel de Pruebas localhost)**: Si la topología es `REMOTE` pero el Host es `localhost` o IP local, no restringe dominio a la agencia ni fuerza secure en HTTP | `backend/internal/handlers/auth_cookie_test.go` > `TestResolveAuthCookieParams_RemoteTopology/REMOTE_topology_on_localhost_test_tunnel_keeps_local_cookie_policy` | **OK** |
| **Criterio 2.3 (Caso Límite - Logout Atributos Consistentes)**: Endpoint `Logout` elimina la cookie aplicando exactamente los mismos atributos contextuales (`domain` y `secure`) de la topología | `backend/internal/handlers/auth_cookie_test.go` > `TestLogoutCookieAttributes` (subtests LOCAL y REMOTE) | **OK** |
| **Criterio 2.4 (Caso Feliz - Invitaciones Consistentes)**: Endpoint de aceptación de invitaciones emite la cookie con la misma política contextual | `backend/internal/handlers/auth_cookie_test.go` > `TestSetAuthCookie_Invitation` | **OK** |
| **Criterio 3.1 (Caso Feliz - Header.tsx redirectOn401: false)**: La consulta de notificaciones en `Header.tsx` especifica `{ redirectOn401: false }` evitando redirecciones involuntarias a `/login` | `frontend/src/__tests__/cpanel_session_devfix.test.mjs` > `Header.tsx: Consulta de notificaciones no leídas utiliza redirectOn401: false` | **OK** |
| **Criterio 3.2 (Caso Límite - Supresión de navegación forzada en 401)**: El cliente API no altera `window.location.href` cuando `redirectOn401` es `false` ante códigos HTTP 401 | `frontend/src/__tests__/cpanel_session_devfix.test.mjs` > `RCA & Fix: redirectOn401 false silencia navegación forzada a /login en peticiones background` | **OK** |
| **Criterio 4.1 (Regresión Backend Handlers)**: Suite completa de handlers Go pasa al 100% | `go test -v -count=1 ./internal/handlers/...` | **OK** |
| **Criterio 4.2 (Regresión Backend Global)**: Todos los paquetes de backend pasan al 100% sin fallas | `go test -count=1 ./...` | **OK** |
| **Criterio 4.3 (Regresión Frontend Global)**: Suite completa de pruebas unitarias y de integración de frontend pasa al 100% | `node --test frontend/src/__tests__/*.test.mjs` (31 tests) | **OK** |

---

## 3. Registro de Ejecución de Pruebas

### 3.1. Handlers Backend Go (`go test -v -count=1 ./internal/handlers/...`)
```text
=== RUN   TestResolveAuthCookieParams_LocalTopology
=== RUN   TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_with_PRODUCTION_env_on_HTTP_must_not_enforce_domain_or_secure
=== RUN   TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_on_LAN_IP_over_HTTP_must_not_enforce_domain_or_secure
=== RUN   TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_over_HTTPS_via_X-Forwarded-Proto_enables_secure_without_domain
=== RUN   TestResolveAuthCookieParams_LocalTopology/LOCAL_topology_over_native_TLS_enables_secure_without_domain
--- PASS: TestResolveAuthCookieParams_LocalTopology (0.00s)
=== RUN   TestResolveAuthCookieParams_RemoteTopology
=== RUN   TestResolveAuthCookieParams_RemoteTopology/REMOTE_topology_on_localhost_test_tunnel_keeps_local_cookie_policy
=== RUN   TestResolveAuthCookieParams_RemoteTopology/REMOTE_topology_on_tetecreativaagency.com_enforces_domain_and_secure
=== RUN   TestResolveAuthCookieParams_RemoteTopology/REMOTE_topology_on_third-party_host_(e.g._Render)_scopes_cookie_to_host_without_forcing_agency_domain
--- PASS: TestResolveAuthCookieParams_RemoteTopology (0.00s)
=== RUN   TestLogoutCookieAttributes
=== RUN   TestLogoutCookieAttributes/Logout_clears_cookie_without_domain_and_without_secure_in_LOCAL_topology_on_HTTP
=== RUN   TestLogoutCookieAttributes/Logout_sets_institutional_domain_and_secure_in_REMOTE_topology_on_institutional_host
--- PASS: TestLogoutCookieAttributes (0.00s)
=== RUN   TestSetAuthCookie_Invitation
=== RUN   TestSetAuthCookie_Invitation/setAuthCookie_in_LOCAL_topology_produces_browser-acceptable_cookie_for_localhost
--- PASS: TestSetAuthCookie_Invitation (0.00s)
=== RUN   TestBackupHandlersAuthenticationGuard
--- PASS: TestBackupHandlersAuthenticationGuard (0.00s)
=== RUN   TestGetGoogleOAuthRedirectURLUsesEnvOverride
--- PASS: TestGetGoogleOAuthRedirectURLUsesEnvOverride (0.00s)
=== RUN   TestGoogleOAuthStateRoundTrip
--- PASS: TestGoogleOAuthStateRoundTrip (0.00s)
=== RUN   TestRequireEmpresaPropia
--- PASS: TestRequireEmpresaPropia (0.00s)
=== RUN   TestHealthCheck
--- PASS: TestHealthCheck (0.00s)
PASS
ok  	github.com/geboart/agendysuite-backend/internal/handlers	0.133s
```

### 3.2. Backend Global (`go test -count=1 ./...`)
```text
ok  	github.com/geboart/agendysuite-backend/cmd/api	0.986s
ok  	github.com/geboart/agendysuite-backend/config	0.134s
ok  	github.com/geboart/agendysuite-backend/internal/backup	0.605s
ok  	github.com/geboart/agendysuite-backend/internal/dgii	0.665s
ok  	github.com/geboart/agendysuite-backend/internal/handlers	0.253s
ok  	github.com/geboart/agendysuite-backend/internal/middleware	0.625s
ok  	github.com/geboart/agendysuite-backend/internal/services	0.207s
ok  	github.com/geboart/agendysuite-backend/pkg/cache	0.459s
ok  	github.com/geboart/agendysuite-backend/pkg/crypto	0.440s
```

### 3.3. Suite Frontend Node.js (`node --test frontend/src/__tests__/*.test.mjs`)
```text
✔ Fase 3: BackupDisasterRecoveryCard contiene contratos de endpoint y estados UI (7.6089ms)
✔ Fase 3: Integración en ConfigPage monta el tab backup bajo perfil de administrador (1.6142ms)
✔ Fase 3: Formateador de bytes maneja B, KB y MB con precisión decimal (1.7365ms)
✔ Fase 3: Truncador de Checksum preserva prefijo y sufijo criptográfico (0.3323ms)
✔ RCA: Buggy initialData setter throws TypeError when api.get returns null (4.2895ms)
✔ Fix: extractClienteInitialData maneja respuestas nulas, vacías o malformadas sin lanzar error (1.6338ms)
✔ Fix: extractClienteInitialData extrae correctamente entidad directa o envuelta en { data } (0.4292ms)
✔ Fix: Simulación de flujo de carga y transición de estados en EditarClientePage (0.4622ms)
✔ RCA & Fix: Safe response extractor handles null response without throwing TypeError in save flow (0.3087ms)
✔ Concurrency / Double-submit guard prevents duplicate API requests (54.2885ms)
✔ Clientes filter logic correctly applies search term and status filters (0.3884ms)
✔ RCA: Claves de firma efímeras en memoria invalidan tokens ante reinicios de cPanel (5.6964ms)
✔ Fix: Derivación determinista garantiza persistencia de sesión a través de reinicios (1.049ms)
✔ Cookie auth_token: Atributos HttpOnly, SameSite Lax, Secure y expiración segura (0.3232ms)
✔ Verificación estática de api.ts: Todas las llamadas HTTP usan credentials include y cache no-store (8.2674ms)
✔ Guardas en Frontend: Dashboard bloquea peticiones si authLoading está activo o empresa_id no está hidratado (0.271ms)
✔ AuthContext login handler hidrata el usuario inmediatamente evitando redirecciones en carrera (0.1997ms)
✔ Header.tsx: Consulta de notificaciones no leídas utiliza redirectOn401: false (1.9847ms)
✔ RCA & Fix: redirectOn401 false silencia navegación forzada a /login en peticiones background (0.3353ms)
✔ RCA: Demostración de colapso de columnas con 12-cols fijas en viewport estrecho sin min-w (2.955ms)
✔ Fix: Diseño ergonómico con tabla min-w-[650px] garantiza espacio óptimo para cada celda (0.4125ms)
✔ Cálculo de componentes del costo propio acumula subtotales correctamente (0.4383ms)
✔ Cálculo de ítem subcontratado aplica ITBIS y TET según configuración fiscal (0.2125ms)
✔ Detección de venta a pérdida cuando precio_venta es menor que costoReal (0.2548ms)
✔ Sanitización del payload de guardado filtra componentes vacíos y formatea suplidor_id (0.2107ms)
✔ Validación de seguridad: Rechaza ítem subcontratado sin suplidor seleccionado (0.5479ms)
✔ Modal ItemSelectorModal: Aplica clase dinámica de ancho amplio (max-w-5xl) en modo creación (0.161ms)
✔ RCA: Desbordamiento vertical de formulario al superar 4-5 componentes sin viewport bounding (0.2153ms)
✔ Fix: Arquitectura de modal ergonómico con body scroll y sticky footer garantiza accesibilidad a 768px, 900px y 1080px (0.3922ms)
✔ Fix: Tabla de componentes de costo propio con contención max-h-[320px] y thead/tfoot sticky (0.1739ms)
✔ Verificación estática de código fuente: ItemSelectorModal y ProductoForm implementan clases de contención y sticky footer (9.4757ms)
ℹ tests 31
ℹ suites 0
ℹ pass 31
ℹ fail 0
```

---

## 4. Bugs Encontrados
- **Ninguno**: La remediación cubre completamente los casos felices y casos límite especificados, respetando la separación de topología física y entorno operativo sin generar regresiones en el flujo institucional cPanel ni en el entorno de desarrollo local.

---

## 5. Veredicto Final

# **APROBADO**

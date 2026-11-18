---
tags: [AgendySuite, qa]
tipo: reporte-qa
fecha: 2026-11-18
estado: APROBADO
---

# Certificación de Calidad (QA) — Remediación Devfix Persistencia de Sesión Post-Login en cPanel

Enlace al proyecto: [[AgendySuite]]

## 1. Resumen Ejecutivo
Se certifica formalmente la verificación técnica y de resiliencia del parche implementado en el flujo `/devfix` para resolver la pérdida de sesión post-login y las llamadas fallidas en el entorno de producción cPanel (CloudLinux / Apache Proxy Reverso):
- **Defectos remediados**:
  1. Pérdida inmediata de sesión tras el login y reinicios del backend por cPanel o el watchdog.
  2. Solicitudes fallidas hacia rutas dinámicas (`invalid`) observadas en la pestaña de Network inmediatamente después del login.
  3. Redirecciones espurias hacia `/login` por desincronización de cookies y estado de autenticación.
- **Causas raíz mitigadas**:
  1. `backend/internal/middleware/jwt.go` generaba una clave de firma aleatoria efímera en memoria en cada arranque cuando `JWT_SECRET` no contaba con 32 bytes exactos. Cualquier reciclaje del proceso por parte del watchdog o de cPanel invalidaba de inmediato todos los tokens emitidos.
  2. Falta de consistencia en atributos de cookies (`auth_token`) para TLS en cPanel (`HttpOnly`, `SameSite: Lax`, `Secure: true`, `Domain`).
  3. Llamadas del cliente API (`frontend/src/services/api.ts`) sin `credentials: 'include'` y `cache: 'no-store'` uniformes, causando que las cookies no se transmitieran a través del proxy reverso o se sirvieran estados cacheados.
  4. Componentes y páginas protegidas (como `Dashboard` en `frontend/src/app/page.tsx`) disparaban peticiones a la API antes de que el contexto de autenticación hubiera hidratado el `empresa_id` del usuario (`/contabilidad/dashboard`), generando URLs con parámetros indefinidos o llamadas inválidas.
- **Solución implementada y consolidada en rama Development**:
  - `45c9dab`: Unificación de firma determinista JWT con graceful shutdown.
  - `d5ee846`: Merge de Fase 2 de `origin/Development` (timeouts, graceful shutdown, límites).
  - `5d6b89a`: Remediaciones de modal ergonómico, contención vertical y resiliencia backend en cPanel.

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **Criterio 1.1 (Caso Feliz - Firma Determinista JWT)**: El backend deriva un secreto determinista estable a partir de `JWT_SECRET` o `ENCRYPTION_KEY`, permitiendo que un token firmado antes de un reinicio sea validado con éxito tras el reinicio | `backend/internal/middleware` > `TestInitJwtSecret/*` (4 subtests) y `frontend` > `cpanel_session_devfix.test.mjs` > `Fix: Derivación determinista garantiza persistencia de sesión a través de reinicios` | **OK** |
| **Criterio 1.2 (Caso Límite - Claves Efímeras previas vs Derivadas)**: Demostración formal de que firmas aleatorias invalidan tokens en reinicio mientras que la derivación determinista preserva la integridad | `frontend` > `cpanel_session_devfix.test.mjs` > `RCA: Claves de firma efímeras en memoria invalidan tokens ante reinicios de cPanel` | **OK** |
| **Criterio 1.3 (Caso Límite - Variables no configuradas)**: Ausencia simultánea de `JWT_SECRET` y `ENCRYPTION_KEY` aplica fallback estable predeterminado sin provocar pánico | `backend/internal/middleware` > `TestInitJwtSecret/stable_default_when_both_unset` | **OK** |
| **Criterio 2.1 (Caso Feliz - Cookies Seguras en Producción)**: Emisión de cookie `auth_token` con `HttpOnly: true`, `SameSite: Lax`, `Secure: true` y dominio de producción | `frontend` > `cpanel_session_devfix.test.mjs` > `Cookie auth_token: Atributos HttpOnly, SameSite Lax, Secure y expiración segura` y verificación estática en `backend/internal/handlers/auth.go` | **OK** |
| **Criterio 2.2 (Caso Límite - Cookies en Entorno Local)**: En localhost la cookie omite `Secure` y `Domain` permitiendo pruebas de desarrollo sin bloqueo de navegador | `frontend` > `cpanel_session_devfix.test.mjs` > `Cookie auth_token: Atributos HttpOnly, SameSite Lax, Secure y expiración segura` | **OK** |
| **Criterio 3.1 (Caso Feliz - Client API Credentials & Cache)**: Todos los métodos HTTP de `api` (`get`, `post`, `put`, `delete`) obligan `credentials: "include"` y `cache: "no-store"` | `frontend` > `cpanel_session_devfix.test.mjs` > `Verificación estática de api.ts: Todas las llamadas HTTP usan credentials include y cache no-store` | **OK** |
| **Criterio 4.1 (Caso Feliz - Guardas de Hidratación en Frontend)**: `Dashboard` y vistas dependientes bloquean llamadas a endpoints dinámicos mientras `authLoading` es `true` o `empresa_id` no está presente | `frontend` > `cpanel_session_devfix.test.mjs` > `Guardas en Frontend: Dashboard bloquea peticiones si authLoading está activo o empresa_id no está hidratado` | **OK** |
| **Criterio 4.2 (Caso Feliz - Transición Atómica Post-Login)**: `login` en `AuthContext` actualiza sincrónicamente el estado del usuario y conmuta `loading` a `false` antes de que `router.replace` navegue al dashboard | `frontend` > `cpanel_session_devfix.test.mjs` > `AuthContext login handler hidrata el usuario inmediatamente evitando redirecciones en carrera` | **OK** |
| **Criterio 5.1 (Ausencia de Regresiones Backend)**: Suite completa de handlers, middleware y config compila y pasa sin errores | `go test -v -count=1 ./internal/middleware ./internal/handlers ./config` | **OK** |
| **Criterio 5.2 (Ausencia de Regresiones Frontend)**: Suite de pruebas unitarias y TypeScript compilan limpiamente | `node --test src/__tests__/*.test.mjs` y `npx tsc --noEmit` | **OK** |

---

## 3. Registro de Ejecución de Pruebas

### 3.1. Pruebas Unitarias Go Backend (`go test -v -count=1 ./internal/middleware ./internal/handlers ./config`)
```
=== RUN   TestClientIP
--- PASS: TestClientIP (0.00s)
=== RUN   TestInitJwtSecret
=== RUN   TestInitJwtSecret/explicit_JWT_SECRET
=== RUN   TestInitJwtSecret/derived_from_ENCRYPTION_KEY_when_JWT_SECRET_unset
=== RUN   TestInitJwtSecret/stable_default_when_both_unset
=== RUN   TestInitJwtSecret/token_signed_and_validated_successfully_with_JwtSecret
--- PASS: TestInitJwtSecret (0.00s)
=== RUN   TestAttemptLimiterBloqueaYLiberaPorVentana
--- PASS: TestAttemptLimiterBloqueaYLiberaPorVentana (0.00s)
=== RUN   TestAttemptLimiterResetYLimpieza
--- PASS: TestAttemptLimiterResetYLimpieza (0.00s)
=== RUN   TestAttemptLimiterAllowConcurrente
--- PASS: TestAttemptLimiterAllowConcurrente (0.00s)
=== RUN   TestLimitByIPResponde429ConRetryAfter
--- PASS: TestLimitByIPResponde429ConRetryAfter (0.00s)
PASS
ok  	github.com/geboart/agendysuite-backend/internal/middleware	1.023s

=== RUN   TestGetGoogleOAuthRedirectURLUsesEnvOverride
--- PASS: TestGetGoogleOAuthRedirectURLUsesEnvOverride (0.00s)
=== RUN   TestGoogleOAuthStateRoundTrip
--- PASS: TestGoogleOAuthStateRoundTrip (0.00s)
=== RUN   TestRequireEmpresaPropia
--- PASS: TestRequireEmpresaPropia (0.00s)
=== RUN   TestHealthCheck
=== RUN   TestHealthCheck/returns_200_OK_with_valid_JSON_status_payload
=== RUN   TestHealthCheck/handles_cancelled_request_context_without_panic
--- PASS: TestHealthCheck (0.00s)
PASS
ok  	github.com/geboart/agendysuite-backend/internal/handlers	0.179s

=== RUN   TestConfigurePoolLimits
--- PASS: TestConfigurePoolLimits (0.00s)
=== RUN   TestStartKeepAlive
--- PASS: TestStartKeepAlive (0.04s)
=== RUN   TestShouldEnsureDatabaseExists
--- PASS: TestShouldEnsureDatabaseExists (0.00s)
PASS
ok  	github.com/geboart/agendysuite-backend/config	0.157s
```

### 3.2. Compilación del Backend Go (`go build ./...`)
- **Resultado**: Código de salida 0. Cero advertencias ni errores de tipado o enlace.

### 3.3. Pruebas Frontend con Node Test Runner (`node --test src/__tests__/*.test.mjs`)
```
✔ RCA: Buggy initialData setter throws TypeError when api.get returns null (1.1638ms)
✔ Fix: extractClienteInitialData maneja respuestas nulas, vacías o malformadas sin lanzar error (1.3885ms)
✔ Fix: extractClienteInitialData extrae correctamente entidad directa o envuelta en { data } (0.3313ms)
✔ Fix: Simulación de flujo de carga y transición de estados en EditarClientePage (0.4189ms)
✔ RCA & Fix: Safe response extractor handles null response without throwing TypeError in save flow (0.295ms)
✔ Concurrency / Double-submit guard prevents duplicate API requests (63.964ms)
✔ Clientes filter logic correctly applies search term and status filters (0.5264ms)
✔ RCA: Claves de firma efímeras en memoria invalidan tokens ante reinicios de cPanel (3.8501ms)
✔ Fix: Derivación determinista garantiza persistencia de sesión a través de reinicios (0.8077ms)
✔ Cookie auth_token: Atributos HttpOnly, SameSite Lax, Secure y expiración segura (0.1517ms)
✔ Verificación estática de api.ts: Todas las llamadas HTTP usan credentials include y cache no-store (5.8043ms)
✔ Guardas en Frontend: Dashboard bloquea peticiones si authLoading está activo o empresa_id no está hidratado (0.3577ms)
✔ AuthContext login handler hidrata el usuario inmediatamente evitando redirecciones en carrera (0.2117ms)
✔ RCA: Demostración de colapso de columnas con 12-cols fijas en viewport estrecho sin min-w (2.4485ms)
✔ Fix: Diseño ergonómico con tabla min-w-[650px] garantiza espacio óptimo para cada celda (0.2426ms)
✔ Cálculo de componentes del costo propio acumula subtotales correctamente (0.331ms)
✔ Cálculo de ítem subcontratado aplica ITBIS y TET según configuración fiscal (0.2094ms)
✔ Detección de venta a pérdida cuando precio_venta es menor que costoReal (0.1815ms)
✔ Sanitización del payload de guardado filtra componentes vacíos y formatea suplidor_id (0.2322ms)
✔ Validación de seguridad: Rechaza ítem subcontratado sin suplidor seleccionado (0.4343ms)
✔ Modal ItemSelectorModal: Aplica clase dinámica de ancho amplio (max-w-5xl) en modo creación (0.1522ms)
✔ RCA: Desbordamiento vertical de formulario al superar 4-5 componentes sin viewport bounding (0.1633ms)
✔ Fix: Arquitectura de modal ergonómico con body scroll y sticky footer garantiza accesibilidad a 768px, 900px y 1080px (0.386ms)
✔ Fix: Tabla de componentes de costo propio con contención max-h-[320px] y thead/tfoot sticky (0.1722ms)
✔ Verificación estática de código fuente: ItemSelectorModal y ProductoForm implementan clases de contención y sticky footer (7.6332ms)
ℹ tests 25 | suites 0 | pass 25 | fail 0 | cancelled 0 | skipped 0 | todo 0
```

### 3.4. Chequeo de Tipos TypeScript (`npx tsc --noEmit`)
- **Resultado**: Código de salida 0. Sin inconsistencias de tipos.

---

## 4. Bugs Encontrados
- **Ninguno**. Todos los criterios de aceptación fueron cubiertos con tests dedicados y pasaron satisfactoriamente en las suites unitarias y estáticas.

---

## 5. Veredicto Final

**APROBADO**

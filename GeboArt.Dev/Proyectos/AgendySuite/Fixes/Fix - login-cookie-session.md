---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-23
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-auth-cookie-topology]]"
---

# Reporte de Cierre Tecnico - Fix: Topologia de Cookies de Sesion y Supresion de Redireccion Involuntaria en Header

Enlace al proyecto: [[AgendySuite]]
Enlace a QA: [[QA - devfix-auth-cookie-topology]]

> [FIX: devfix-login-cookie-session]

---

## 1. Resumen de la Intervencion y Causa Raiz (RCA)

- **Incidente**: Al iniciar sesion localmente con la matriz ortogonal 2x2 configurada en `APP_TOPOLOGY=LOCAL` y `APP_ENV=PRODUCTION`, las peticiones subsecuentes del cliente fallaban con `Error: Unauthorized - No token provided`, impidiendo el acceso a rutas protegidas y forzando bucles de redireccion hacia `/login`.
- **Causas Raiz Identificadas**:
  1. *Fijacion Rigida de Dominio y Secure en Local*: `backend/internal/handlers/auth.go` inspeccionaba el entorno asumiendo que `APP_ENV=PRODUCTION` siempre correspondia a la nube institucional. Esto fijaba `domain="tetecreativaagency.com"` y `Secure=true` en la cookie `auth_token`, provocando que el navegador descartara la cookie en conexiones HTTP sobre `localhost` o IPs locales (ej. `10.0.9.3:3000`).
  2. *Discrepancia en Endpoints de Invitacion*: `backend/internal/handlers/invitation_handler.go` mantenia una implementacion duplicada y obsoleta de `setAuthCookie` que no respetaba la resolucion dinamica de topologia.
  3. *Redireccion Forzada en Background*: En `frontend/src/components/Header.tsx`, el hook `loadUnread` invocaba `/notificaciones/unread-count` sin el parametro `{ redirectOn401: false }`, lo cual forzaba la navegacion abrupta a `/login` ante cualquier fallo de sesion o arranque en frio.

---

## 2. Parche Auditado y Archivos Modificados

| Archivo | Intervencion Auditada |
|---|---|
| `backend/internal/handlers/auth.go` | Implementacion modular de `resolveAuthCookieParams(r *http.Request)` desacoplando topologia fisica (`AppTopologyLocal`) del entorno de datos. En topologia LOCAL o sobre hostnames de desarrollo (localhost, IPs LAN), omite Domain y fija Secure dinamicamente con `isHTTPS(r)` (inspeccionando r.TLS y cabecera X-Forwarded-Proto). Preserva estrictamente Domain: `tetecreativaagency.com`, Secure: true y SameSite: Lax para despliegues remotos institucionales. Aplica la resolucion de forma simetrica en Login y Logout. |
| `backend/internal/handlers/invitation_handler.go` | Refactorizacion de `setAuthCookie(w, r, tokenString)` para consumir homogeneamente `resolveAuthCookieParams(r)`, garantizando paridad contextual. |
| `backend/internal/handlers/auth_cookie_test.go` | Suite unitaria en Go cubriendo la matriz ortogonal completa: LOCAL en HTTP/HTTPS, IPs LAN, REMOTE en institucional vs tuneles localhost, y consistencia de atributos en Logout e Invitaciones. |
| `frontend/src/components/Header.tsx` | Configuracion explicita de `{ redirectOn401: false }` en `api.get("/notificaciones/unread-count")`, suprimiendo expulsiones involuntarias de la interfaz. |
| `frontend/src/__tests__/cpanel_session_devfix.test.mjs` | Incorporacion de 2 nuevos tests automatizados certificando la supresion de redirecciones forzadas y verificando el contrato de Header.tsx. |

---

## 3. Auditoria de Seguridad y Cumplimiento de Contratos

1. **Seguridad de Cookies (OWASP / RFC 6265bis)**:
   - Atributo `HttpOnly: true` presente en todos los flujos de emision, mitigando exfiltraciones por vulnerabilidades XSS.
   - Atributo `SameSite: Lax` garantiza proteccion contra ataques CSRF en navegaciones entre sitios, facilitando a su vez la transicion entre subdominios institucionales.
   - Cero exposicion de secretos o credenciales en respuestas o logs.
2. **Contexto TLS y Prevencion de Fugas**:
   - `isHTTPS(r)` verifica tanto TLS directo de socket (`r.TLS != nil`) como terminacion TLS en balanceadores y proxies inversos mediante cabecera `X-Forwarded-Proto: https`.
   - Si la peticion no viaja por HTTPS y no pertenece a dominio institucional, `Secure` permanece inactivo para permitir desarrollo local sin corromper el almacenamiento de la sesion en el agente de usuario.
3. **Aislamiento Multi-Dominio**:
   - Se valida que hosts de terceros (ej. pruebas en Render u otros proveedores) no hereden indebidamente el dominio `tetecreativaagency.com`, evitando fugas de cookies fuera del perimetro institucional.

---

## 4. Evidencia de Pruebas y Certificacion

- **Backend Go**:
  - `go -C backend test ./...`: Todos los paquetes PASS (0 fallos).
  - Subtest dedicado `internal/handlers`: 100% PASS (`TestResolveAuthCookieParams_LocalTopology`, `TestResolveAuthCookieParams_RemoteTopology`, `TestLogoutCookieAttributes`, `TestSetAuthCookie_Invitation`).
- **Frontend Node.js & TypeScript**:
  - `node --test frontend/src/__tests__/cpanel_session_devfix.test.mjs`: 8/8 tests PASS.
  - Suite global `node --test frontend/src/__tests__/*.test.mjs`: 31/31 tests PASS.
  - `npm --prefix frontend run build`: Compilacion exitosa Next.js / TypeScript (codigo de salida 0, 0 errores).
- **Validacion Cruzada QA**:
  - Certificado en [[QA - devfix-auth-cookie-topology]] con veredicto APROBADO.

---

## 5. Veredicto Final

0 hallazgos bloqueantes detectados.

# **LISTO PARA MERGE (APROBADO)**

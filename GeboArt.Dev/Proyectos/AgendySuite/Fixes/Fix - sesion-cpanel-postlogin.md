---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-18
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-sesion-cpanel-postlogin]]"
---

# Reporte de Cierre Tecnico - Fix: Persistencia de Sesion Post-Login en cPanel, Derivacion Determinista JWT y Guardas de Hidratacion

Enlace al proyecto: [[AgendySuite]]  
Enlace a QA: [[QA - devfix-sesion-cpanel-postlogin]]

> [FIX: devfix-sesion-cpanel-postlogin]

---

## 1. Resumen de la Intervencion y Causa Raiz (RCA)

- **Incidente**: En el entorno de cPanel (CloudLinux / Apache Reverse Proxy), los usuarios experimentaban cierre de sesion inmediato tras autenticarse o ante el reciclaje periodico del backend ejecutado por el watchdog. Adicionalmente, el frontend emitia solicitudes fallidas hacia rutas dinamicas (`invalid` en la pestana de Network) y redirecciones espurias a `/login`.
- **Causas Raiz Identificadas**:
  1. *Firma JWT Efimera en Memoria*: `backend/internal/middleware/jwt.go` generaba un secreto aleatorio volatil de 32 bytes en memoria en cada inicio si `JWT_SECRET` no contaba con al menos 32 caracteres. Cada reciclaje del backend por inactividad o supervision de cPanel invalidaba todos los tokens de sesion previamente emitidos.
  2. *Falta de Atributos Seguros de Cookies para cPanel*: La cookie de sesion `auth_token` carecia de configuracion explicita y coherente de `HttpOnly`, `SameSite: Lax`, `Secure: true` y `Domain` adaptada a la topologia de subdominios de `tetecreativaagency.com`.
  3. *Llamadas del Cliente API sin Credenciales Uniformes*: Los metodos HTTP en `frontend/src/services/api.ts` no forzaban de forma uniforme `credentials: include` y `cache: no-store`, lo que provocaba omision de cookies a traves del proxy reverso de Apache o respuestas cacheadas obsoletas.
  4. *Llamadas Prematuras sin Hidratacion de Contexto*: Vistas protegidas como el Tablero principal (`frontend/src/app/page.tsx`) ejecutaban llamadas a endpoints como `/contabilidad/dashboard` antes de que el contexto de autenticacion hubiera finalizado la hidratacion del `empresa_id`, generando URLs incompletas o peticiones rechazadas con 401.

---

## 2. Parche Auditado y Archivos Modificados

| Archivo | Intervencion Auditada |
|---|---|
| `backend/internal/middleware/jwt.go` | - Unificacion de derivacion determinista mediante `InitJwtSecret()` y singleton `JWTSecret()`.<br>- Prioriza `JWT_SECRET`; si no esta fijada, deriva una clave determinista segura de 32 bytes mediante `sha256.Sum256([]byte("agendysuite-jwt-derived:" + encKey))` a partir de `ENCRYPTION_KEY`.<br>- Aplica fallback estable de desarrollo sin recurrir a secretos volatiles efimeros.<br>- Validacion estricta de algoritmo HMAC (`*jwt.SigningMethodHMAC`) contra ataques de sustitucion. |
| `backend/internal/middleware/jwt_test.go` | - Cobertura unitaria de derivacion: clave explicita, derivacion determinista entre reinicios sucesivos, fallback predeterminado y ciclo de firma/verificacion con tokens JWT. |
| `backend/cmd/api/main.go` | - Sincronizacion temprana de la clave JWT en el arranque con `customMiddleware.InitJwtSecret()`.<br>- Configuracion estricta de CORS (`cors.Options` con origenes explicitos via `resolveAllowedOrigins()`, sin comodines y con `AllowCredentials: true`).<br>- Manejo robusto de senales (`signal.Ignore(syscall.SIGHUP)` y *graceful shutdown* en SIGTERM/SIGINT). |
| `backend/internal/handlers/auth.go` | - Emision segura de cookie `auth_token` con `HttpOnly: true`, `SameSite: Lax`, `Secure: true` y `Domain: tetecreativaagency.com` en produccion.<br>- Mecanismo defensivo de rate limiting en intentos fallidos (`loginFailuresByIP` y `loginFailuresByEmail`). |
| `frontend/src/services/api.ts` | - Forzado obligatorio de `credentials: include` y `cache: no-store` en todos los verbos HTTP (`get`, `post`, `put`, `delete`).<br>- Soporte para opcion `redirectOn401: false` en verificaciones silenciosas de sesion. |
| `frontend/src/contexts/AuthContext.tsx` | - Transicion atomica en `login`: actualizacion inmediata y sincrona del usuario y conmutacion de `loading` a `false`.<br>- Guarda contra condiciones de carrera mediante `authRequestId` en `checkAuth` y parametro anti-cache `_t=`. |
| `frontend/src/app/page.tsx` | - Guarda de ciclo de vida en `useEffect`: inhibe llamadas a `/contabilidad/dashboard` y `/contabilidad/limite-rst` mientras `authLoading` es `true` o `empresa_id` no esta presente. |
| `frontend/src/__tests__/cpanel_session_devfix.test.mjs` | - Suite de 6 tests de regresion verificando RCA efimero vs determinista, atributos de cookie, configuracion de `api.ts`, guardas de hidratacion y reactividad de `AuthContext`. |
| `README.md` | - Documentacion tecnica actualizada sobre la arquitectura de cookies, proxy Apache y persistencia de sesion. |

---

## 3. Auditoria de Seguridad Criptografica y Arquitectura

1. **Seguridad Criptografica JWT**:
   - La derivacion a partir de `ENCRYPTION_KEY` mediante SHA-256 con prefijo canonico de dominio (`agendysuite-jwt-derived:`) produce una clave pseudoaleatoria uniforme de 256 bits, inmune a ataques de fuerza bruta y determinista ante reciclajes del proceso.
   - No se registran ni exponen secretos en logs ni en respuestas de error.
   - El middleware verifica explicitamente `token.Method.(*jwt.SigningMethodHMAC)`, mitigando vulnerabilidades criticas de omision de firma (*alg: none* o confusion RSA/HMAC).
2. **Seguridad de Cookies y Transporte**:
   - `HttpOnly: true` mitiga la exfiltracion del token por ataques XSS en el navegador.
   - `Secure: true` en entornos de produccion garantiza que la cookie viaje exclusivamente sobre TLS/HTTPS.
   - `SameSite: Lax` protege frente a ataques CSRF en peticiones de origen cruzado no idempotentes mientras permite la navegacion transparente entre subdominios.
   - `Domain: tetecreativaagency.com` asegura la comparticion legitima de la sesion entre el host web y el proxy de la API.
3. **CORS y Control de Origenes**:
   - `resolveAllowedOrigins()` restringe las llamadas a los origenes autorizados (`https://agendysuite.tetecreativaagency.com`, localhost de testing), evitando la vulnerabilidad critica de combinar `Access-Control-Allow-Origin: *` con `Access-Control-Allow-Credentials: true`.
4. **Resiliencia en el Cliente Web**:
   - Las guardas de hidratacion en `page.tsx` y el manejo sincrono del estado en `AuthContext.tsx` eliminan de raiz las peticiones prematuras que producian respuestas `invalid` en Network y bucles de redireccion hacia `/login`.

---

## 4. Evidencia de Pruebas y Certificacion

- **Backend Go**:
  - `go test -v -count=1 ./internal/middleware ./internal/handlers ./config`: **13/13 tests PASS**.
  - `go build ./...`: **Compilacion exitosa (codigo de salida 0)**.
- **Frontend Node & TypeScript**:
  - `node --test src/__tests__/*.test.mjs`: **25/25 tests PASS** (incluyendo los 6 tests dedicados de `cpanel_session_devfix.test.mjs`).
  - `npx tsc --noEmit`: **0 errores de tipado**.
- **QA Aprobado**:
  - Certificacion formal de `qa-engineer` validada en [[QA - devfix-sesion-cpanel-postlogin]].

---

## 5. Veredicto Final

0 hallazgos bloqueantes detectados.

# **LISTO PARA MERGE (APROBADO)**

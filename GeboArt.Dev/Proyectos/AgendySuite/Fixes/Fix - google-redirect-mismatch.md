---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-23
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-google-oauth-redirect-uri]]"
---

# Reporte de Cierre Técnico - Fix: Discrepancia en URI de Redirección Google OAuth (400 redirect_uri_mismatch)

Enlace al proyecto: [[AgendySuite]]
Enlace a QA: [[QA - devfix-google-oauth-redirect-uri]]

> [FIX: devfix-google-oauth-redirect-uri]

---

## 1. Resumen de la Intervención y Causa Raiz (RCA)

- **Incidente**: Al intentar vincular Google Drive en el modulo de integraciones (`/configuracion?tab=integraciones`), Google devolvía un error HTTP 400 `redirect_uri_mismatch`, impidiendo completar el handshake de autorización OAuth 2.0.
- **Causas Raiz Identificadas**:
  1. *Sensibilidad a Trailing Slash en Google Cloud Console*: La variable `GOOGLE_OAUTH_REDIRECT_URL` frecuentemente contenia una barra diagonal final (`/`) al configurarse en entornos de desarrollo/staging (ej: `.../callback/`). Google OAuth 2.0 exige coincidencia canónica exacta byte por byte contra las URIs autorizadas registradas en Google Cloud Console.
  2. *Fallback Rígido a Puerto Histórico 8080*: Cuando no existía cabecera `Host` o en invocaciones locales sin variable explícita, `getGoogleOAuthRedirectURL` recurría por defecto a `localhost:8080`. Dado que AgendySuite opera canónicamente en el puerto `8089` (y admite `BACKEND_PORT` o `PORT\), esto producía discordancias automáticas.
  3. *Consistencia del Parámetro state y redirect_url*: Era indispensable que la URL utilizada para construir `auth_url` (`AuthCodeURL`) coincidiera de forma determinista y simetrica con la enviada en el canje (`Exchange`), asi como blindar el deserializador de `state` contra entradas truncadas o maliciosas.

---

## 2. Parche Auditado y Archivos Modificados

| Archivo | Intervención Auditada |
|---|---|
| `backend/internal/handlers/config_handler.go` | Sanitización canónica mediante `strings.TrimRight(redirectURL, "/")`. Fallback dinđmico y ordenado de puertos para entornos locales: `BACKEND_PORT` -> `PORT\ -> `8089` (erradicando la referencia obsoleta a 8080). Soporte contextual de esquema HTTPS (`r.TLS != nil` y `X-Forwarded-Proto`). Validación estricta en `decodeGoogleOAuthState` requiriendo base64 URL-safe válido, JSON íntegro y `empresa_id > 0`. |
| `backend/internal/handlers/config_handler_test.go` | Implementación de 9 tests unitarios dedicados: override por env, recorte de trailing slash, proxy reverso (`X-Forwarded-Proto` / `X-Forwarded-Host`), fallback de puerto 8089, variables dinámicas de puerto, soporte nativo TLS, round-trip de estado y rechazo de payloads inválidos/vacíos. |
| `README.md` | Actualización de documentación de configuración del entorno y aclaración sobre puerto canónico 8089 para backend. |

---

## 3. Auditoría de Seguridad y Cumplimiento de Estándares OWASP

1. **Prevención de Open Redirects**:
   - El párametro `returnTo` capturado en `obtenerOrigenFrontend` se extrae de las cabeceras `Origin`/`Referer` del navegador o cae en default seguro (`http://localhost:3000`). La redirección final pos-autenticación (`http.Redirect`) redirige exclusivamente a la subruta relativa estricta `/configuracion?tab=integraciones&success=true` dentro de ese origen, previniendo inyección de rutas externas arbitrarias.
2. **Mitigación de SSRF e Inyección de Host/Cabeceras**:
   - `getGoogleOAuthRedirectURL` construye el URI que se entrega a la libresía cliente de Google OAuth. Google OAuth Authorization Server valida estrictamente el párametro `redirect_uri` contra la lista de control de acceso autorizada en Google Cloud Console. Si un actor malicioso alterase `X-Forwarded-Host` a un dominio no autorizado, Google aborta inmediatamente la negociación con `redirect_uri_mismatch`.
3. **Integridad y Robustez del Parámetro state**:
   - El estado se serializa con `base64.RawURLEncoding`.
   - `decodeGoogleOAuthState` valida decodificación base64, desserialización JSON y existencia de `empresa_id` legítimo (`empresa_id != 0`), evitando estados zombies, desbordamientos o accesos descontextualizados entre inquilinos.
4. **Proteccion de Credenciales y Secretos**:
   - Las credenciales de Google OAuth (`GOOGLE_OAUTH_CLIENT_ID` y `GOOGLE_OAUTH_CLIENT_SECRET`) se leen exclusivamente desde variables de entorno y no se exponen ni serializan en el frontend ni en los mensajes de error.
   - El `refresh_token` obtenido se persiste de forma segura en la base de datos vinculado exclusivamente al `empresaID` validado.

---

## 4. Evidencia de Pruebas y Certificacion

- **Backend Go**:
  - `go test -v ./internal/handlers -run \"GoogleOAuth\"`: 9/9 PASS (100% pruebas de unidad específicas).
  - `go test ./..`: 100% passing en toda la suite backend.
  - `go build ./cmd/api`: Compilación limpia sin errores ni advertencias.
- **Frontend**:
  - Suite de regresión frontend: 31/31 PASS.
- **Validación Cruzada QA**:
  - Certificado en [[QA - devfix-google-oauth-redirect-uri]] con veredicto APROBADO.

---

## 5. Veredicto Final

0  hallazgos bloqueantes detectados.

# **LISTO PARA MERGE (APROBADO)**

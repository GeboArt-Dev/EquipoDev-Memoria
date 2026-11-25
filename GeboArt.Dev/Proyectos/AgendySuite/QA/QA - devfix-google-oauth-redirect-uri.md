---
tags: [AgendySuite, qa]
feature: devfix-google-oauth-redirect-uri
fecha: 2026-11-23
veredicto: APROBADO
---

# QA - Remediación de Discrepancia en URI de Redirección Google OAuth (400 redirect_uri_mismatch)

Proyecto: [[AgendySuite]]
Referencia Técnica: `backend/internal/handlers/config_handler.go`, `backend/internal/handlers/config_handler_test.go`

---

## 1. Resumen Ejecutivo de Verificación

Se ejecutó la verificación integral de aseguramiento de calidad sobre la remediación técnica del error HTTP 400 `redirect_uri_mismatch` emitido por el servicio Google OAuth 2.0 durante la vinculación de Google Drive.

### Incidencias Mitigadas
1. **Trailing Slash en `GOOGLE_OAUTH_REDIRECT_URL`**: Google Cloud Console exige correspondencia exacta byte por byte en las URIs autorizadas (`.../callback` vs `.../callback/`). Se sanitizó la variable mediante `strings.TrimRight(redirectURL, "/")`.
2. **Fallback Residual a Puerto 8080**: Ante peticiones sin cabeceras o en testing local, el código utilizaba un fallback histórico a `localhost:8080`. Se alineó al puerto operativo `8089` soportando las variables `BACKEND_PORT` y `PORT`.
3. **Persistencia Simétrica de `redirect_url` en State**: Se verificó el almacenamiento y decodificación de `redirect_url` en el token opaco base64 URL-safe, garantizando que el paso de intercambio de código (`Exchange`) use exactamente la misma URI que el paso inicial de solicitud (`AuthCodeURL`).

### Resultados de Ejecución de Pruebas
- **Backend Go (`backend/internal/handlers`)**:
  - `go test -v -count=1 ./internal/handlers -run "GoogleOAuth"`: **9/9 PASS** (100% pruebas de unidad, casos felices y casos límite críticos).
- **Suite Completa Backend (`backend/`)**:
  - `go test -count=1 ./...`: **100% PASS** (Cero regresiones en todos los paquetes del backend).
- **Compilación de Producción (`backend/cmd/api`)**:
  - `go build -v ./cmd/api`: **100% OK** (Compilación limpia sin errores ni advertencias).
- **Suite Frontend (`frontend/`)**:
  - `node --test frontend/src/__tests__/*.test.mjs`: **31/31 PASS** (Integridad general intacta).

---

## 2. Matriz de Cobertura y Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
| :--- | :--- | :--- |
| **[CA1 - Override Env]** Escenario Feliz: `GOOGLE_OAUTH_REDIRECT_URL` explícita prevalece sobre cualquier cabecera de la petición | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLUsesEnvOverride` | **OK** |
| **[CA2 - Trailing Slash]** Caso Límite: Sanitización automática de trailing slash (`/`) en la URL configurada por entorno | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLTrimsTrailingSlash` | **OK** |
| **[CA3 - Reverse Proxy]** Escenario Feliz: Resolución dinámica mediante cabeceras `X-Forwarded-Proto` y `X-Forwarded-Host` en proxy reverso institucional | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLFallbackHeaders` | **OK** |
| **[CA4 - Fallback Port 8089]** Caso Límite: Sin variables de puerto ni Host, utiliza fallback por defecto a `localhost:8089` (no 8080) | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLFallbackHostDefaultPort8089` | **OK** |
| **[CA5 - Custom BACKEND_PORT]** Escenario Feliz: Respeta el puerto personalizado definido en `BACKEND_PORT` (`localhost:9090`) | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLFallbackCustomBackendPort` | **OK** |
| **[CA6 - Fallback PORT]** Caso Límite: Utiliza `PORT` cuando `BACKEND_PORT` está vacío | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLFallbackPortEnv` | **OK** |
| **[CA7 - Native TLS]** Caso Límite: Detección de protocolo HTTPS a partir de conexión TLS nativa (`r.TLS != nil`) en ausencia de cabeceras de proxy | `backend/internal/handlers/config_handler_test.go:TestGetGoogleOAuthRedirectURLSchemeFromTLS` | **OK** |
| **[CA8 - State RoundTrip]** Escenario Feliz: Serialización y deserialización íntegra del estado OAuth con `empresa_id`, `return_to` y `redirect_url` | `backend/internal/handlers/config_handler_test.go:TestGoogleOAuthStateRoundTrip` | **OK** |
| **[CA9 - State Robustness]** Caso Límite: Rechazo seguro de estados malformados (base64 inválido, JSON corrupto o `empresa_id == 0`) | `backend/internal/handlers/config_handler_test.go:TestDecodeGoogleOAuthStateInvalid` | **OK** |

---

## 3. Bugs Encontrados

Durante la auditoría y ejecución de pruebas no se detectaron defectos adicionales ni regresiones funcionales:
- **Pasos para reproducir**: N/A (Todas las aserciones de prueba pasaron exitosamente).
- **Esperado vs Obtenido**: Coincidencia 100% en todos los casos de prueba.
- **Severidad**: N/A.

---

## 4. Veredicto Final

**APROBADO**

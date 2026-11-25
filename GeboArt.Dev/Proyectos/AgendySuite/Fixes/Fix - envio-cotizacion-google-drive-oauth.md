---
tipo: fix
proyecto: AgendySuite
fecha: 2026-11-25
estado: aprobado
veredicto_reviewer: LISTO PARA MERGE
tags: [devfix, agendysuite, google-drive, oauth, backend]
---

# Fix: Envío de cotización bloqueado por "Integración de Google Drive incompleta"

Proyecto: [[AgendySuite]]

## Causa raíz (RCA)
`EnviarCotizacion` y `EnviarFacturaPorCorreo` validaban `configuracion.GoogleOAuthClientID` y `configuracion.GoogleOAuthClientSecret` directamente desde la configuración en BD (`PA001`). Sin embargo, las credenciales OAuth de aplicación son globales por variables de entorno (`GOOGLE_OAUTH_CLIENT_ID` / `GOOGLE_OAUTH_CLIENT_SECRET`), el callback OAuth solo persiste `GoogleOAuthRefreshToken` en BD y `GetConfiguracion` limpia ambos campos de cliente, provocando falsos negativos al validar la integración.

## Solución aplicada
- `backend/internal/services/google_service.go`: se añadieron `ResolveGoogleOAuthCredentials` (resolución prioritaria por entorno con respaldo heredado en BD y manejo seguro de `nil`) e `IsGoogleDriveConfigured` (valida credenciales OAuth, `GoogleOAuthRefreshToken` y `GoogleDriveFolderID` con `TrimSpace`), reutilizadas en `uploadToDrive`.
- `backend/internal/handlers/cotizacion_handler.go`: se revirtió el fallback; `EnviarCotizacion` mantiene Google Drive estrictamente obligatorio validando con `services.IsGoogleDriveConfigured(configuracion)`.
- `backend/internal/handlers/factura_handler.go`: `EnviarFacturaPorCorreo` unifica la validación usando `services.IsGoogleDriveConfigured(configuracion)`.
- `backend/internal/services/google_service_test.go`: tests de regresión para entorno OAuth con campos de BD vacíos, `nil config`, refresh token vacío/espacios, folder ID vacío, ausencia total de credenciales y respaldo heredado en BD.

## Validación y Auditoría
- `go test -count=1 ./...`: PASS (100%).
- `go vet ./...`: PASS (0 hallazgos).
- Revisión de seguridad OWASP: 0 hallazgos bloqueantes, sin exposición de credenciales en logs ni respuestas HTTP.
- Veredicto Code Reviewer: **LISTO PARA MERGE**.

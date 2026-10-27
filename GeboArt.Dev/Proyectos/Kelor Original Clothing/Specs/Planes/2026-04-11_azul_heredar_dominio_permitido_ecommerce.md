---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-04-11 - Heredar dominio permitido AZUL desde E-Commerce Configuraciones

## Objetivo
Hacer que la validacion de dominio permitido para return URL de AZUL herede automaticamente la base configurada en E-Commerce (`ECOMMERCE_FRONTEND_BASE_URL_TEST/PROD`) segun ambiente activo.

## Alcance
- Archivo: `backend/CapaPresentacionTienda/Controllers/CarritoController.cs`
- Bloque: construccion de `mergedAllowedBaseUrls` en `AZUL_PAGO_PREPARAR_WEB`.

## Cambio Minimalista
1. Obtener `inheritedAllowedBaseUrl` con `ResolveFrontendBaseUrlByEnvironment()`.
2. Construir `mergedAllowedBaseUrls` incluyendo:
   - `inheritedAllowedBaseUrl` (heredado de E-Commerce)
   - `AZUL_ALLOWED_BASE_URL`
   - `AZUL_ALLOWED_BASE_URLS`
3. Mantener validacion existente (`ValidateUrlBase`) sin cambios.

## Resultado esperado
- Si el frontend base URL esta bien configurado en E-Commerce, el dominio queda permitido automaticamente.
- `AZUL_ALLOWED_BASE_URL(S)` permanece opcional para overrides/listas extras.

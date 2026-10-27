---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix backend CS0103: BuildCheckoutDireccionSnapshot

## EXPLORE
- Error activo: `CS0103` en `CapaPresentacionTienda/Controllers/CarritoController.cs` línea 3121.
- Se encontró otra referencia en la línea 3152.
- El método faltante existía en el historial (`commit 79a3eb9`) y fue eliminado en cambios posteriores.
- `CarritoController` mantiene `ExtractDireccionSegment(...)`, por lo que el formato de snapshot debe conservar etiquetas y separador `|`.

## PLAN
1. Reintroducir `BuildCheckoutDireccionSnapshot(...)` en `CarritoController`.
2. Mantener formato de segmentos compatible con el parseo actual:
   - `Provincia`, `Terminal`, `Empresa Paquete`, `Punto Entrega` para envío.
   - `Zona`, `Destino` para delivery.
   - `Ciudad`, `Pais` cuando existan.
3. No agregar fallback nuevo ni tocar flujos no relacionados.
4. Validar compilación del proyecto `CapaPresentacionTienda`.

## IMPLEMENT
- Insertar método utilitario faltante cerca de helpers de tipo de dirección.

## COMMIT/PR
- Pendiente de confirmación del usuario.

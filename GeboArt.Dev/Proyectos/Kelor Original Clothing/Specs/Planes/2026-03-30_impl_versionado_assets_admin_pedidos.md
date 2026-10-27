---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-03-30 - Versionado automatico de assets en Admin (Pedidos)

## EXPLORE
- Se reviso versionado actual en Pedidos.
- `Pedido_Registros` tenia `?v=` atado a `AssemblyVersion` fija (1.0.0.0).
- `Pedido_Consulta` y `Pedido_Consulta V2` cargaban assets sin `?v=`.

## PLAN
1. Crear helper `Url.VersionedContent(path)` en backend MVC.
2. Generar `?v=` desde `LastWriteTimeUtc` del archivo fisico.
3. Migrar vistas de Pedidos:
   - `_PedidoRegistrosScripts.cshtml`
   - `_PedidoConsultaV2.cshtml`
   - `Pedido_Consulta.cshtml`
4. Validar referencias resultantes con busqueda.
5. Commit + push al PR activo.

## IMPLEMENT
- Se agrego `AssetVersioningExtensions` en `CapaPresentacionAdmin/Utilidades.cs`:
  - `VersionedContent(this UrlHelper url, string contentPath)`
  - calcula `v` con `FileInfo.LastWriteTimeUtc.Ticks` del asset.
- Pedidos migrado a helper:
  - `Views/Pedidos/_PedidoRegistrosScripts.cshtml`
  - `Views/Pedidos/_PedidoConsultaV2.cshtml`
  - `Views/Pedidos/Pedido_Consulta.cshtml`
- Resultado: cuando cambie un js/css, cambia automaticamente el querystring y el navegador/hosting solicita archivo nuevo.

## COMMIT + PR
- Commit: `36b5350`
- Rama: `fix/mejoras-correccion-errores`
- PR actualizado: https://github.com/Kelor-Original-Clothing/backend/pull/45

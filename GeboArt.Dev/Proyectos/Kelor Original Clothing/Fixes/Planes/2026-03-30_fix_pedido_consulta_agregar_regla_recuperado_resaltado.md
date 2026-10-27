---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan - Pedido Consulta AGREGAR (Regla + Resaltado)

Fecha: 2026-03-30
Responsable: Codex
Estado: Completado

## Objetivo
Implementar la regla funcional para que los pedidos recuperados/completados caigan en `AGREGAR` solo bajo la condicion definida, y que en `VER` de AGREGAR se resalten en amarillo las modificaciones.

## Alcance tecnico
- `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
- `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.detail.js`
- `backend/CapaPresentacionAdmin/Views/Pedidos/_PedidoConsultaV2Modals.cshtml`
- `backend/CapaPresentacionAdmin/Content/style/pedido-consulta.v2.css`

## Pasos
1. Ajustar el endpoint `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB` para aplicar la regla de AGREGAR solo en `ESTADO=4` y excluir ese caso de tableros de modalidad.
2. Mantener `FINALIZADOS` sin impacto (usa `TIPO=3` tambien, pero `ESTADO=5`).
3. Reforzar en V2 el sombreado amarillo de productos modificados en AGREGAR y agregar una leyenda visual.
4. Verificar diff, commit y push a la rama activa/PR.

## Criterios de aceptacion
- Los pedidos de modalidad no muestran los casos que deben ir en AGREGAR.
- AGREGAR solo muestra casos elegibles por la nueva regla.
- En `VER` de AGREGAR, los cambios recuperados se visualizan claramente en amarillo.

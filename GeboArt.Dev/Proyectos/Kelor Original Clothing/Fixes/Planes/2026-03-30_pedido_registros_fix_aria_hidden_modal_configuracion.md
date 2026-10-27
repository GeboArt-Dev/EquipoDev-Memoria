---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Registros fix aria-hidden modal configuracion

## EXPLORE
- Revisar warning `Blocked aria-hidden` al cerrar `FormModal_Configuracion_Pedido`.
- Verificar funciones `ABRIR_CONFIGURACION_PEDIDO_MODAL` y `CERRAR_CONFIGURACION_PEDIDO_MODAL`.

## PLAN
1. Antes de ocultar el modal, remover foco del elemento activo si esta dentro del modal.
2. En `hidden.bs.modal`, restaurar foco a un control visible del flujo principal.
3. Validar sintaxis JS.
4. Commit y push en rama activa / PR #44.

## IMPLEMENT
- En ejecucion.

## COMMIT + PR
- En ejecucion.

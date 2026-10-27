---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Bloqueo Pedido Consulta en SP (sin fallback local)

Fecha: 2026-04-01
Proyecto: backend

## Objetivo
Pasar el bloqueo "pedido abierto en Pedido Consulta" a base de datos y usarlo para impedir RECUPERAR en Pedido Registro de forma global (entre sesiones/equipos), sin depender de localStorage para esta regla.

## EXPLORE
1. Ubicar flujo actual de lock en `pedido-consulta.v2.detail.js` y `pedido-registros.flujo.js`.
2. Ubicar endpoint de recuperar (`PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`) y validaciones backend.
3. Ubicar endpoints de listas de Pedido Registro/Historial para exponer estado bloqueado visual.

## PLAN
1. Crear script SQL con tabla y SPs de lock:
   - `PEDIDOS_PEDIDO_CONSULTA_LOCK_ABRIR_WEB`
   - `PEDIDOS_PEDIDO_CONSULTA_LOCK_CERRAR_WEB`
   - `PEDIDOS_PEDIDO_CONSULTA_LOCK_LISTA_ACTIVOS_WEB`
   - `PEDIDOS_PEDIDO_CONSULTA_LOCK_ACTIVO_WEB`
2. Implementar métodos en `CD_Pedidos`/`CN_Pedidos` para abrir/cerrar/consultar locks activos.
3. En `CD_Pedidos.PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`, validar lock activo antes de cambiar a estado 7.
4. En `PedidosController`, agregar endpoints abrir/cerrar lock y marcar filas bloqueadas en listas de Pedido Registro/Historial.
5. En frontend:
   - `pedido-consulta.v2.detail.js`: usar endpoints lock abrir/cerrar + heartbeat.
   - `pedido-registros.flujo.js`: quitar dependencia localStorage para lock de Consulta y usar `row.BLOQUEADO_CONSULTA`.
6. Mantener la mejora ya aplicada: estado 7 no aparece en Pedido Consulta.

## Validacion esperada
1. Abrir pedido en Consulta V2 crea lock en BD.
2. En Pedido Registro aparece como `EN PROCESO` y boton recuperar bloqueado.
3. Cerrar modal en Consulta libera lock.
4. Si intenta recuperar con lock activo (aunque manipulen UI), backend lo bloquea con mensaje.
5. Recuperados (estado 7) siguen ocultos en Consulta hasta completar flujo.

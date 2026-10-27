---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Diagnostico - Pedido_Registros sin pedidos

Fecha: 2026-04-15
Ruta analizada: Backend > /Pedidos/Pedido_Registros > Pedidos del Vendedor > Lista de Pedidos

## Hallazgo principal (causa raiz)
La lista de pedidos del vendedor ahora se consulta siempre con rango de fecha, y ambos campos se inicializan automaticamente en la fecha de hoy.

Evidencia:
1. `CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.init.js` (lineas ~857-858)
   - `#txtfechainicio_vendedor` y `#txtfechafin_vendedor` se setean a `new Date()`.
2. `CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.flujo.js` (lineas ~1271-1274)
   - El DataTable siempre llama:
     - `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB?CODIGO=...&FECHAI=...&FECHAF=...`
3. `CapaPresentacionAdmin/Controllers/PedidosController.cs` (lineas ~1161-1182)
   - El backend parsea FECHAI/FECHAF y aplica filtro por rango a cada pedido con `IsPedidoFechaDentroRango(...)`.

Efecto:
- Si no existen pedidos del vendedor para la fecha de hoy, la tabla regresa vacia (aunque existan pedidos historicos).

## Evidencia de regresion
En `CapaPresentacionAdmin/Views/Pedidos/Pedido_Registros.20260319_114112.bak.cshtml` (lineas ~4972-4974), la consulta legacy de la lista no enviaba FECHAI/FECHAF; solo CODIGO de vendedor.

## Hallazgo secundario (riesgo)
Existe un filtro silencioso de sesion en backend:
- `ResolveVendedorFiltroSesion()` retorna `"__SIN_ACCESO__"` si `usuarioActual == null` o `!usuarioActual.ACTIVO`.
- Eso produce lista vacia sin feedback explicito al usuario.

## Diagnostico final
La razon principal por la que "no aparecen pedidos" es que la pantalla esta filtrando por hoy desde el inicio. El comportamiento cambio respecto al flujo legacy, que cargaba sin rango por defecto.

## Plan minimo sugerido (sin fallback complejo)
1. No autocompletar FECHAI/FECHAF en `Pedido_Registros` (dejar vacios por defecto).
2. Mantener el filtro por fecha solo cuando usuario lo define y pulsa Buscar.
3. (Opcional recomendado) mostrar aviso cuando backend resuelve `__SIN_ACCESO__` para evitar vacio silencioso.

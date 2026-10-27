---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de corrección: nombre de cliente no actualizado en Pedidos Consulta

Fecha: 2026-03-28
Módulo: Backend Admin / Pedidos

## Contexto
Flujo reportado:
1. Crear cliente desde creación de pedido.
2. Crear y guardar pedido.
3. Recuperar pedido.
4. Editar nombre del cliente desde botón de edición.
5. Completar pedido.

Resultado actual: en `/Pedidos/Pedido_Consulta` se muestra el nombre anterior.

## Diagnóstico
- La edición del cliente actualiza `CLIENTES_WEB`.
- El listado de pedidos en consulta usa el campo `CLIENTE` de `PEDIDOS_WEB`.
- En el flujo de edición de cliente desde creación de pedido no se está persistiendo el cambio en el pedido activo.

## Estrategia
1. Reutilizar el endpoint existente `PEDIDOS_PEDIDO_VER_MODIFICAR_WEB` para sincronizar los datos del pedido activo sin tocar estado.
2. Al guardar cliente editado (`pedido-registros.clientes.js`), si existe pedido activo, disparar sincronización de los campos del pedido (`CLIENTE_ID`, `CLIENTE`, `CORREO`, `TELEFONO`, `DIRECCION`, etc.).
3. Mantener comportamiento actual cuando no exista pedido activo (no bloquear creación/edición de cliente).
4. Mostrar aviso si el cliente se guardó pero falló la sincronización del pedido.

## Validación
- Repetir escenario reportado y verificar que en `/Pedidos/Pedido_Consulta` se vea el nombre actualizado sin editar manualmente el pedido desde otra vista.
- Probar edición de cliente sin pedido activo para confirmar que no rompe el flujo.

## Riesgos
- Bajo: se toca solo JS de orquestación de guardado de cliente.
- Mitigación: usar endpoint ya existente para modificar pedido (`pedidoModificarVer`) y mensajes controlados en UI.

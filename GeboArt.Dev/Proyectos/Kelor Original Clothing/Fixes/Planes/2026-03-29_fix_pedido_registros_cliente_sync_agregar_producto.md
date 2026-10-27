---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de trabajo: Fix Pedido_Registros cliente/modalidad al agregar producto

Fecha: 2026-03-29
Vista: `/Pedidos/Pedido_Registros`
Objetivo: evitar falso error de "Debes iniciar el pedido..." cuando el cliente ya fue cargado pero el estado no queda sincronizado hasta presionar Enter.

## 1) Explore
- Revisar flujo `AGREGAR_PRODUCTO_PEDIDO` y validaciones de inicio de pedido.
- Comparar flujo de carga de cliente por click (`btnBuscar_Cliente_Header`) vs Enter.
- Confirmar causa de desincronizacion entre datos visibles y estado operativo.

## 2) Implement
- Hacer que `CLIENTE_BUSCAR_CODIGO()` retorne su promesa AJAX para permitir reintento controlado.
- En `AGREGAR_PRODUCTO_PEDIDO`, agregar reintento unico de sincronizacion:
  - si falla `AsegurarPedidoTrabajo`,
  - y existe codigo de cliente,
  - ejecutar `CLIENTE_BUSCAR_CODIGO()` y reintentar agregar una vez.
- Mantener mensaje de error actual cuando no sea posible iniciar pedido.

## 3) Validacion
- Verificar diff acotado a scripts de `Pedidos` sin tocar cambios no relacionados.
- Intentar build de `CapaPresentacionAdmin` para smoke-check de sintaxis.

## 4) Commit + PR
- Commit solo con archivos del fix y este plan.
- Push de rama actual.
- Crear PR con contexto, causa raiz y pasos de prueba.

## Resultado
- Implementado.
- Pendiente en entorno local: build completo de WebApplication por dependencia de `Microsoft.WebApplication.targets` fuera del entorno CLI actual.

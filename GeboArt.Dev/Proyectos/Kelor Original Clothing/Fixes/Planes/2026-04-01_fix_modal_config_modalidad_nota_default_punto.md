---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan: Nota por defecto en Modal de Configuracion de Modalidad

## Objetivo
En `/Pedidos/Pedido_Registros`, dentro del modal de configuracion de modalidad, el campo `NOTA` debe cargar por defecto con `.` cuando no tenga valor.

## EXPLORE
1. Revisar vista y scripts de `Pedido_Registros` para identificar:
- Campo `#txtNota`.
- Punto de apertura del modal `#FormModal_Configuracion_Pedido`.
- Flujos que limpian o resetean el valor de `#txtNota`.
2. Confirmar que no se sobreescriba una nota ya digitada por el vendedor.

## PLAN
1. Implementar normalizacion al abrir el modal:
- Si `#txtNota` esta vacio o solo tiene espacios, asignar `"."`.
2. Mantener compatibilidad:
- No modificar el valor cuando ya exista texto valido.
3. Validacion manual:
- Abrir modal en pedido nuevo y confirmar `NOTA = "."`.
- Escribir una nota personalizada, cerrar/abrir modal y confirmar que se conserva.

## IMPLEMENT
1. Editar `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.init.js` en la funcion `ABRIR_CONFIGURACION_PEDIDO_MODAL`.
2. Agregar seteo condicional de `#txtNota` antes de mostrar modal.

## COMMIT + PR
1. Commit con mensaje:
- `fix(pedidos): nota por defecto "." en modal de configuracion de modalidad`
2. Push a rama de trabajo.
3. Crear/actualizar PR con descripcion corta del ajuste y validacion manual.

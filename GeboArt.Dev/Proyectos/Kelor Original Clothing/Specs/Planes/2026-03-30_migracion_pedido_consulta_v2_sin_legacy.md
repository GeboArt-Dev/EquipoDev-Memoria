---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-03-30 - Migracion Pedido Consulta V2 sin Legacy

## EXPLORE
- Revisar integracion actual de `/Pedidos/Pedido_Consulta` V2.
- Identificar dependencias legacy activas en vista, modales, tablas e impresion.
- Confirmar archivos impactados y puntos de entrada de botones `Ver` / `Imprimir`.

## PLAN
1. Eliminar `pedidoConsultaLegacyShadow` y banderas legacy de la vista V2.
2. Implementar plantilla de impresion nativa V2.
3. Reemplazar bridge de impresion para usar solo JS V2 (sin fallback).
4. Reemplazar ejecucion de acciones de tabla para usar handlers V2 nativos.
5. Ajustar readiness de modales para depender solo de detail V2.
6. Limpiar configuracion API V2 para no referenciar funciones legacy.
7. Validar sintaxis JS y compilar Admin para detectar regresiones.
8. Commit y push a la rama activa para actualizar el PR.

## IMPLEMENT
- Se aplicaron cambios en 6 archivos de V2 para eliminar dependencia legacy y dejar flujo nativo.

## COMMIT + PR
- Pendiente en ejecucion: commit y push para actualizar PR abierto de la rama `fix/mejoras-correccion-errores`.

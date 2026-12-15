---
tags: [smart-logic-solutions, fix]
---
# Fix - Histórico estado empresas (#146)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## RCA
El Dashboard traducía el estado con su propia tabla `PASOS` (PENDIENTE a "Sin asignar", E. CLIENTE a "Entregada", RECIBIDA a "Recibida por SLS", ASIGNADA a "En camino" en envíos). El Histórico (`Home_Empresas.js`) mostraba `ESTADO_TEXTO` crudo en el tooltip del badge. Dos nombres para el mismo estado.

## Cambio
- Nuevo `Js/Home_E/Home_Empresas_Estados.js`: tabla única y `window.nombreEstadoEmpresa(estado, tipo)`; desconocidos se devuelven tal cual.
- Dashboard: `PASOS` ya no lleva nombres; los lee de la tabla.
- Histórico (domicilio y envíos): `title` y texto `visually-hidden` con el nombre traducido; `data` sigue siendo el valor crudo (la búsqueda por "Sin asignar" funciona porque el texto oculto entra al filtro de DataTables).
- Incluido en `Home_Empresas.cshtml` (antes de Home_Empresas.js), en el csproj como Content y en el CI (`Tests/Empresas`).

## Reporte de estado de envíos (ampliación)
`Empresa_Reporte_EstadoEnvios.js` usa la tabla compartida (badges con title/texto oculto y badge del reporte imprimible en mayúsculas); se eliminó la conversión local E. CLIENTE a ENTREGADA. Tipo: tabla local = DELIVERY, nacional = ENVIOS. `EmpresaReporte.cshtml` carga `Home_Empresas_Estados.js` antes.
Exportaciones: el Histórico y el reporte no tienen botones de exportación (buttons/excel/pdf); solo impresión propia, ya cubierta.

## Correcciones tras QA
- B1: Dashboard tolerante (si `nombreEstadoEmpresa` no existe usa el texto crudo); `Tests/Liquidacion/contratos-capas.test.js` carga `Home_Empresas_Estados.js` en su vm.
- B2: `_ReporteEstadoEnvios.cshtml`: etiquetas Entregada, Recibida por SLS, En terminal y cabecera de impresión ENTREGADA / RECIBIDA POR SLS; texto estático cubierto por test que lo compara con la tabla.
- B3: test del span visually-hidden con el nombre traducido en el render del Histórico.

## Pruebas
`Tests/Empresas/estados-empresa-unico.test.js`: 9 pruebas en Tests/Empresas; suite completa de CI (globs): 952 de 952 en verde. Compilación MSBuild no posible en el worktree (sin carpeta `packages`, errores Dapper preexistentes y ajenos).

## Novedades y README
Entrada 2.20.3 en `Notas_Version.js` (Cliente e Interno, Corregido), clave Interno `2026-12-v2203` en `Tutor.js` (la de Cliente la fija un test), README con el registro. Suite node de CI: 952 de 952.

## Revisión (menores)
Nombre escapado (& < > " ') con `nombreEstadoEmpresaHtml`/`escaparHtml` en la tabla compartida y helper `estadoHtml` con respaldo al valor crudo escapado en Home_Empresas.js y Empresa_Reporte_EstadoEnvios.js; test de escape con `<"`. Mensaje del throw del CI muestra los globs reales. Tests/Empresas: 10; suite node CI: 953 de 953.

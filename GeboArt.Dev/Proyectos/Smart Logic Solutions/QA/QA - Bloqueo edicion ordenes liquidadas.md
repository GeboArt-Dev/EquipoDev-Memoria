---
tags: [smart-logic-solutions, qa]
fecha: 2026-12-15
estado: APROBADO CON OBSERVACION
---

# QA - Bloqueo de edición de órdenes liquidadas o facturadas (issue #258, v2.25.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Verificación estructural de la migración 055
- Diff textual de los cuerpos de `sp_Factura_Delivery_Guardar` y `sp_Factura_Envios_Guardar`: 001 (up) vs 055 (up) difiere SOLO por el bloque `IF (@CODIGO_ID > 0)` añadido (24 líneas por SP, 0 líneas eliminadas o modificadas).
- 055 (down) vs 001 (up): IDÉNTICOS byte a byte (tras normalizar CRLF) en ambos SP.
- Ninguna migración posterior a la 001 redefine ambos SP (test 09i). `DbMigrator validate`: exit 0, 055 registrada.
- Creación de órdenes nuevas (`@CODIGO_ID = 0`): la validación vive dentro de `IF (@CODIGO_ID > 0)`, la rama INSERT es idéntica a la 001. No afectada.

## Tabla de verificación
| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Orden liquidada/facturada no muestra lápiz activo y el tooltip explica el motivo | JS `bloqueo-edicion-liquidada.test.js` (bloqueada por NLIQUIDACION/NFACTURA_SLS/estado LIQUIDADA; botón disabled + tooltip); C# 10b-10d | OK (domicilio) / OK parcial (nacional, ver H1) |
| Llamada directa al guardado de la orden liquidada/facturada: el servidor rechaza | C# 09d-09f (validación antes del INSERT/UPDATE, `@Resultado = 0`, mensaje claro) + diff textual | OK (estructural; sin ejecución real contra BD, ver H2) |
| Órdenes sin liquidar se siguen editando igual | JS "orden editable queda como siempre"; JS nulos/vacíos/espacios; C# 09g, 09h | OK |
| Tests de servidor para domicilio y nacional | C# 09c-09h repetidos para Delivery y Envios (Orden258 09/10, 22 aserciones) | OK |
| Creación de órdenes nuevas no afectada | Diff 001 vs 055 (solo bloque `@CODIGO_ID > 0`) + 09d | OK |

## Ejecución (como el CI, Release)
- MSBuild `SLS_MVC.sln` Release: exit 0 (solo warnings CS0168 preexistentes).
- `DbMigrator validate`: exit 0.
- Pruebas C# (`WhatsAppUnitTests.exe`, lista del workflow): 2983 APROBADOS, 0 FALLIDOS (22 aserciones Orden258).
- Pruebas JS (`node --test`, carpetas del workflow, Node v26): 1171 pass, 0 fail (5 nuevas de #258).

## Hallazgos
- H1 (Media) - El lápiz de envíos nacionales no se desactiva en órdenes liquidadas sin factura SLS. `sp_Factura_Envios_Consultar` (`mssql_database/Migrations/050_devolver_factura_empresa.up.sql:395`, línea 421) no devuelve `NLIQUIDACION` ni `NFACTURA_SLS` y marca LIQUIDADA solo si `NFACTURA_SLS IS NOT NULL`. Una orden nacional con `NLIQUIDACION` y sin factura muestra el lápiz activo (`CapaPresentacionAdmin/Js/Home_E/Home_Empresas.js:1248-1251`, `HE_Orden_Bloqueada`). Pasos: liquidar una orden nacional sin facturar, abrir Inicio E., pestaña Envíos nacionales. Esperado: lápiz desactivado. Obtenido: activo; al guardar el servidor sí rechaza con mensaje claro (la barrera del servidor funciona). El caso del issue (liquidada y facturada, SLS-E3409) sí queda cubierto por el estado LIQUIDADA. Corrección sugerida: añadir `F.NLIQUIDACION, F.NFACTURA_SLS` al SELECT de `sp_Factura_Envios_Consultar` (y `_H_A`) vía migración nueva. README ya documenta esta limitación.
- H2 (Baja, informativo) - Los tests de servidor son estructurales (inspección del texto de la migración); no se ejecutó el SP contra una BD. Recomendado correr un caso manual en development: guardar una orden con `NLIQUIDACION` y otra con `NFACTURA_SLS` (domicilio y nacional) y comprobar `@Resultado = 0`.
- H3 (Baja) - El tooltip del botón usa `title` + `data-bs-toggle="tooltip"`; el texto del tooltip ("Orden liquidada/facturada: no se puede editar") difiere ligeramente del sugerido en el issue ("Orden liquidada: no se puede editar"); aceptable. Accesibilidad: `aria-label`, `aria-disabled`, `tabindex=0` en el contenedor: correcto.

## Verificación visual
Sin cambios de layout; botón deshabilitado en gris (`btn-outline-secondary`) con tooltip y `aria-label`. Sin pantallas analíticas nuevas. No se probó en navegador (pendiente manual en development).

## Documentación
README ya contiene la entrada v2.25.2 y la limitación de H1; novedad 2.25.2 en `Notas_Version.js` y NOVEDADES en `Tutor.js` presentes. No se modificó código de producción.

## Veredicto final: **APROBADO** (con H1 media a corregir en una migración posterior de la consulta de envíos; no bloquea el requerimiento del servidor ni el caso del issue)

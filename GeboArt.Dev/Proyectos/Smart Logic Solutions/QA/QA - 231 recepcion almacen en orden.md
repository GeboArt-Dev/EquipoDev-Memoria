---
tags: [Smart Logic Solutions, qa]
---
# QA - 231 recepción en almacén desde la orden

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix fix/231-recepcion-almacen-en-orden · Fecha 2026-12-14

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| /Almacen_Devoluciones ya no existe (menú, Inicio, rutas, csproj, Web.config) | grep sin restos fuera de Tests; `RecepcionEnOrden231Tests` (C#) | OK |
| Recibir desde la fila de consulta y desde Devoluciones por revisar | `recibir-almacen-orden.test.js` (9 JS) + revisión de `Home_A_F_D_Consulta.js`/`Home_Administrativo.js` | OK |
| Al recibir queda Sin asignar con historial | SP 048 sin cambios (sin diff en mssql_database); `DevolucionAlmacenTests` | OK |
| Bloqueos #202 vigentes | sin cambios en SP ni reglas (diff solo CD/CN +39 líneas aditivas) | OK |
| Contrato JS-endpoint (nFactura, nota, fotos, persona, header RequestVerificationToken) | revisión + tests | OK |
| Permiso igual al controlador quitado (EsAdministrador, AJAX, antiforgery) | comparación con git HEAD | OK |
| Pruebas C# y JS actualizadas | CI replicado | OK (tras corrección) |
| Novedades y README | Notas_Version 2.22.1 ≤120 caracteres (tests de notas) | OK (README lo añadió QA) |

## Bugs
1. Media (corregido por QA en Tests/): `Tests/Notas/notas-version.test.js` fijaba el texto antiguo de la #202 («Almacén de devoluciones» y «Recibe los paquetes devueltos…»); 2 pruebas JS fallaban y habrían roto el CI. Se actualizaron los dos matchers.
2. Baja (corregido por QA): README no tenía la entrada 2.22.1 ni la ruta de `Devolucion_Reglas.js`; se añadió.

## Observaciones
Sin migración. Métodos `Listar`/`Resumen` de CD/CN quedan sin uso (deuda menor, no bloqueante).

## Resultados
MSBuild Debug: 0 errores. C# (csc Roslyn como CI): 2827 aprobadas / 0 fallidas. JS (node --test, carpetas del CI): 1104 / 0 (inicialmente 1102/2 por el bug 1).

## Veredicto: **APROBADO**

## Segundo ajuste (v2.22.2) — 2026-12-14
| Verificación | Resultado |
|---|---|
| Dapper mapea por nombre: `DEVOLUCIONES` e `DEV_POR_REVISAR` (ISNULL(SUM(...),0) = int) y `DEV_ABIERTA_ESTADO` (varchar, NULL -> string null) del SP 048 `sp_Factura_Delivery_Consultar_H_A`; tipos compatibles | OK |
| Otros consumidores de `Factura_Delivery` (`sp_Factura_Delivery_Consultar`, `sp_SLS_Factura_Delivery_*_Asignacion_Delivery` / `Por_NFactura`): Dapper ignora propiedades sin columna; quedan en 0/null. Ningún JS lee esos campos fuera de la consulta H_A y el Dashboard (otro origen) | OK |
| `sweet-alert.css`: único `height` era el 44px; ahora `height:auto` + `min-height:44px` + padding 8px 14px. `Usuario.css`/`Usuario_Empresa.css` (height 40px, width 100px) y `Calendario.css` (padding propio) mantienen su regla; resto de pantallas conserva el alto mínimo de 44px y solo crece si el texto envuelve | OK (estático) |
| Novedades 2.22.2: 1 punto, solo Interno, texto < 120 caracteres; clave Interno `2026-12-v2222` | OK |
| README coherente (2828 pruebas C#, 1106 JS, entrada v2.22.2); tests sin fijar versión | OK |

Observación menor (no bloqueante): el JSON de los demás endpoints que serializan `Factura_Delivery` ahora incluye 3 campos extra (0/null); inocuo.

Resultados: MSBuild Debug 0 errores. C# (csc Roslyn con los archivos del CI): 2828 aprobadas / 0 fallidas. JS (node --test, carpetas del CI): 1106 pasan / 0 fallan.

Bugs: ninguno.

## Veredicto: **APROBADO**

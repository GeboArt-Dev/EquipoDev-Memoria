---
tags: [smart-logic-solutions, review]
---

# Review - Ficha de la orden v1

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #298 F2-1 · ADR: [[ADR 022 - Ficha de la orden v1]] · QA: [[QA - Ficha de la orden v1]]

## Ronda 1 (16/12/2026): CAMBIOS REQUERIDOS

Verificado: MSBuild Debug OK; C# 3321/0; JS 1398/0 (+1 todo).

| Sev. | Hallazgo | Arreglo | Responsable |
|---|---|---|---|
| Bloqueante | `Tests/FichaOrdenTests.cs:448` el texto `Password=abc` dispara el escaneo de secretos del CI (`backend-iis-deploy.yml:56`) | Usar `Pwd=***` y comprobar `Pwd` en la línea 450 | backend |
| Bloqueante | `Tests/Ficha/orden-ficha-integracion.test.js:172-173` lee la spec desde una ruta local (ENOENT en CI) y deja una referencia externa en el repo | Borrar esas líneas | frontend |
| Mayor | `mssql_database/tests/066_ficha_orden_previa.sql:3` menciona el vault | «anote el resultado antes de desplegar» | backend |
| Mayor | `066_ficha_orden.up.sql:737-791` redefine `sp_Factura_Envios_Consultar_Asignadas`, que no tiene fuente versionada (pre066 sale de una BD local) | Compuerta por HASHBYTES de OBJECT_DEFINITION (pre066 o post-066) | backend |
| Mayor | `066_ficha_orden.up.sql:546,553,677,683` `RTRIM(NFACTURA)` impide usar el índice | Comparar sin RTRIM | backend |
| Menor | `README.md:984` dice «sin oyentes» | Actualizar | frontend |
| Menor | Error 51451 no está en el ADR §5.4 | Anotarlo en el ADR | backend |

Lo que cumple: 403 antes de leer la BD, validación, Dapper parametrizado, escape XSS, AntiForgeryToken limitado, SP de la Ficha de solo lectura, sin «Pago: Pendiente/Pagada», VERSION y AppVersion sin tocar, sin secretos.

## Ronda 2 (16/12/2026): LISTO PARA MERGE

Los 7 hallazgos están corregidos y no hay regresiones. Escaneo de secretos: 0. JS 1398/0 (1 todo QA-4). C# 3321/0. Sin referencias al vault en el repo.
Menor, no bloquea: si la base de destino guarda `sp_Factura_Envios_Consultar_Asignadas` con otros saltos de línea, la compuerta 51461 detiene la 066. Correr `066_ficha_orden_previa.sql` en development y en production antes de aplicar.

## Ronda 3 (16/12/2026, commit 7a78906): LISTO PARA MERGE

La compuerta 51461/51462 compara el hash del texto normalizado (sin CR, desde `[dbo].[sp_...]` y recortado), igual en up, down y previa. Se descarta el falso positivo: un cambio de lógica o un comentario dentro del cuerpo cambia el hash y la migración se detiene. Hash esperado en development: D21B…85BC. Secretos: 0. Menor, sin bloquear: `066_ficha_orden_casos.sql` no limpia sus datos `F066-*` al repetirse.

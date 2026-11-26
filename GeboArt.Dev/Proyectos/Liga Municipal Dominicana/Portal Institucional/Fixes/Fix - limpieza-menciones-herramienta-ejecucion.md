---
tags: [portal-institucional-lmd, fix]
---

# Fix - limpieza de menciones de la herramienta de IA (ejecución)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] | Plan previo: [[Fix - limpieza-menciones-herramienta-plan]] | Fecha: 2026-11-25. Todo local: sin push, fetch, pull ni borrado de ramas.

## Resultado
- Se reescribieron los mensajes de los 27 commits de la rama de trabajo desde 8d5803e (9 tenían la mención; se quitó solo la línea de coautoría y las líneas en blanco finales). Autor, committer, fechas, asuntos, orden y árbol quedan idénticos.
- `Development` se reemplazó por el contenido de la rama de trabajo (decisión de la CEO): ahora ambas apuntan a c37cf67.

| Rama | Antes | Después |
|---|---|---|
| test-78ab576eca74bb38715e4aa9e5ca830e850d0840 | 0887fe1 | c37cf67 |
| Development | a962ea1 | c37cf67 |
| Production | 3b9eea2 | 3b9eea2 (sin cambio) |
| origin/Development (local, sin fetch) | 28861d0 | 28861d0 |

## Respaldos (no borrar hasta decisión de la CEO)
- `backup-pre-limpieza-20261125-test` = 0887fe1 (9 commits con la mención).
- `backup-pre-limpieza-20261125-development` = a962ea1 (60 commits con la mención; contiene el rediseño de Sprint 5-6 descartado de Development).

## Relación con origin
28861d0 (origin/Development) es ancestro de Development nueva; Development queda 29 commits por delante y 0 por detrás: un futuro push sería avance simple (no forzado). No se hizo.

## Verificación
- `git diff` entre respaldo y rama reescrita: vacío. 27 commits, mismos asuntos y mismo orden; 0 menciones en mensajes.
- `git diff test Development`: vacío; `git status` limpio.
- `php -l`: sin errores en los PHP modificados desde 58b2e4e.
- Runner PHP (PHP 8.4.28 de Local, php.ini del sitio): 56 casos, 1390 aserciones, 0 fallos (el esperado 55/1372 era anterior a los últimos commits).
- `http://localhost:10011/`: 200.

## Advertencia sobre hashes de Sprint 5-6
Los hashes de Sprint 5-6 citados en las notas existían solo en el Development anterior: no se cambiaron y ya no están en Development; solo existen en `backup-pre-limpieza-20261125-development`. La nota del plan conserva los hashes previos a la reescritura a propósito (describe el estado anterior). Las notas sustituidas usan los hashes nuevos de la tabla.

## Equivalencia de hashes (viejo -> nuevo)
| Viejo | Nuevo |
|---|---|
| 8d5803e | af9a939 |
| 5a242a2 | 138341b |
| 6ac3119 | 475d728 |
| d84aff7 | 7405ad9 |
| 9e63795 | 98f463c |
| fabbda5 | 5c6b983 |
| 0f03941 | 088d106 |
| 78411ab | 6275be5 |
| 78ab576 | 58b2e4e |
| 9f34319 | e4413e6 |
| 6bb89bf | 9bc4f57 |
| 7e474a9 | d2ee3c8 |
| c4cb5cb | 9c5e9bf |
| c3d0c1d | 678512a |
| 82c8498 | 2770d4d |
| a469070 | e720ad3 |
| 44c30f4 | 6050612 |
| 2a28d4a | d43b20b |
| 141f595 | 2eef633 |
| f5963a7 | ba01d2b |
| 966354a | d90ecb7 |
| 4d97cbc | cba648f |
| 5c6342f | 7a21d6e |
| d3bbf33 | 995de98 |
| 5f07800 | fc3135a |
| 9c6a89a | 9d9e408 |
| 0887fe1 | c37cf67 |

## Notas del vault con hashes sustituidos
Inicio; ADR - propuesta-actualizacion-automatica-de-datos; Aprendizaje - inventario-diseno-inicial-78ab576; Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable; Fix - correcciones-qa-portada-s6; Sprint 4 - Registro de Implementacion; QA - rama-test-78ab576-normativa-y-contenido-editable; QA - Sprint 4 ADR 001; Revision - rama-test-78ab576-normativa-y-contenido-editable; Review - Sprint 4 ADR 001; Spec - portada-diseno-inicial-contenido-editable. Copias previas fuera del vault (scratchpad, vault-backup-hashes). Los nombres de rama y de nota no se tocaron.

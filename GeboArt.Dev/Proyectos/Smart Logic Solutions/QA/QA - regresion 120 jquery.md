---
tags: [Smart Logic Solutions, qa]
---
# QA - regresion 120 jquery (v2.23.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

| Criterio | Test / verificacion | Resultado |
|---|---|---|
| Los 3 JS se evaluan sin jQuery sin ReferenceError | `jquery-orden-carga.test.js` (18 casos de barrido Home_A, Home_E, Delivery) | OK |
| Home_A_F_D / F_E enlazan Devolver una vez al DOMContentLoaded | 2 casos "enlaza ..." (off+on una vez) | OK |
| Delivery.js registra el filtro `ext.search` una vez | 1 caso "enlaza Delivery.js" | OK |
| La prueba detecta la regresion | Con los 3 archivos de origin/development: 21 tests, 15 pasan, 6 FALLAN (3 barrido + 3 enlace); con el fix 21/21 | OK |
| Carga por AJAX (`CargarModulo`, `$.ajax` en Global.js / `.load` en Layout.js) | Revision: jQuery ya existe, rama directa, sin esperar evento; `off('click.homeAD/AE')` evita duplicados | OK |
| Carga de pagina completa (script en linea antes de jQuery) | Revision: readyState loading, listener propio se registra antes que el ready de jQuery; el filtro queda antes de crear la tabla (`DataTable` se crea en funcion posterior) | OK |
| Notas 2.23.1 | 1 punto, 108 caracteres, `para: ["Interno"]`, clave Interno `2026-12-v2231` | OK |
| Tests sin version fija; VERSION/Web.config coherentes (2.23.0, el CI sube) | Revision | OK |
| Compilacion | MSBuild Debug: 0 errores | OK |
| Suite C# (como CI) | 2852 aprobados, 0 fallidos | OK |
| Suite JS (como CI, carpetas del workflow) | 1149 pass, 0 fail | OK |

## Bugs
Ninguno bloqueante.
- Observacion menor (preexistente, no del fix): si `Delivery.js` se reevalua por recarga AJAX, el predicado de `ext.search` se agrega de nuevo (duplicado inocuo, misma logica).
- README dice "issue #(pendiente)": completar al crear el issue.
- La prueba usa vm con DOM simulado; el caso "jQuery existe, DOM ya cargado" no tiene test propio (cubierto por revision, rama sin espera).

## Veredicto: **APROBADO**

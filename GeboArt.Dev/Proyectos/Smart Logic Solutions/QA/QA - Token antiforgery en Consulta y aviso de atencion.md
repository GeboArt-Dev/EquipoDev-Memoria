---
tags: [smart-logic-solutions, qa]
---
# QA - Token antiforgery en Consulta y aviso de atencion (#163, v2.15.4)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix: [[Fixes/Fix - Token antiforgery en Consulta y aviso de atencion]]

| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Token unico en Home_Administrador, a nivel raiz (fuera de if/rol/seccion), antes de los scripts WA_*; Layout no lo emite | `Test_Antiforgery_HomeAdministrador_TokenUnico` (C#) | OK |
| 1b. Toda vista con scripts WA_* que envian token lo emite (Home_Administrador, Configuracion_Bot; Factura_API solo referencia WA_Api, vive en Home) | `Test_Antiforgery_VistasConScriptsWA_EmitenToken` (C#) | OK |
| 2. Aviso: titulo, "Falta en la orden:" con chips / "La orden tiene todos los datos", nota 0/500, boton, texto gris sin "Falta:"; escapado, aria-hidden, contraste (chip #78350f/#fef3c7, ok #166534) | `wa-traza.test.js` (2 tests: orden, chips, sin datos faltantes) + `Test_Traza_AvisoAtencion_*` | OK |
| 3. Notas_Version 2.15.4 (Corregido + Mejorado, Donde: Consulta > Historial de la factura), NOVEDADES Interno `2026-12-v2154`, README; VERSION y Web.config intactos; tests sin version fija | revision del diff + suite | OK |
| 4. Build Debug sin errores; C# 2153/0 fallos; node 629/0 fallos | MSBuild, runner csc, `node --test` | OK |
| 4b. Regresion falla sin el token | Se quito `@Html.AntiForgeryToken()`: FALLAN ambos tests de Antiforgery #163 (sin token: Home_Administrador; ocurrencias=0). Archivo restaurado, `git diff` identico | OK |

## Bugs
Ninguno bloqueante.
Observaciones menores (no bloquean):
- La regla de faltantes solo contempla ubicacion; es lo declarado en el fix.
- Home_Administrador puede cargarse por AJAX (Layout null): el token sigue en el HTML devuelto, por lo que queda en el DOM.

## Veredicto: **APROBADO**

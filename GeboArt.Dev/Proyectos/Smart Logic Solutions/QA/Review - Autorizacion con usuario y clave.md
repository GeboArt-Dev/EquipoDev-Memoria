---
tags: [Smart Logic Solutions, review]
tipo: review
issue: "#134"
version: 2.12.2
fecha: 2026-12-12
---
# Review - Autorización con usuario y clave (issue #134, v2.12.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Fix: [[Fix - Autorizacion con usuario y clave]]. QA: [[QA - Autorizacion con usuario y clave]] (APROBADO). Rama `fix/134-autorizacion-usuario-clave` contra `origin/development` (v2.12.1).

## Veredicto: APROBADO
0 Bloqueantes · 1 Importante · 3 Menores. Se aplican I-1 y los menores antes del commit `fix:`.

## Verificación del revisor
- MSBuild Debug sin errores; `DbMigrator validate` OK con 032; C# 2078/2078; `node --test Tests/` 541/541.
- 032: up = SP de la 031 + una columna; down idéntico byte a byte al de la 031; 031 intacta; dump UTF-16 LE con BOM; compuertas 51305/51394; up repetible.
- Ticket: login en 4.º dato, lectura con `Skip(3)`; `|` no desplaza ID/tipo/empresa; «Actuar como» intacto; tickets antiguos → vacío.
- Autorización propia deducida en el servidor por ID (`sp_Cierre_Caja_Autorizacion_Verificar`); el cliente no amplía privilegios.
- Sin enumeración nueva: `data-usuario` solo con el login propio, codificado por Razor.
- Novedades/README/tests coherentes con AGENTS.md; sin versión fija.

## Hallazgos
| ID | Severidad | Ubicación | Hallazgo | Solución |
|---|---|---|---|---|
| I-1 | Importante | `Controllers/AccesoController.cs:54` | El ticket guarda el `Usuario` crudo del formulario; `sp_ValidarAcceso` (`VARCHAR(20)`) trunca y la comparación ignora espacios finales, así que un login con espacios y sufijo entra y se guarda tal cual (prellenado erróneo, cookie > 4 KB). No afecta ID/tipo/empresa. | Usar `oLogin.Usuario` de la base; opcional: límite de 50 en `ArmarUserData` y caso en test 134. |
| M-1 | Menor | `Cierre_Caja_Autorizacion.js:197` | `volverAPrincipal` pasa `BLOQUEADO` a `INICIAL`; al volver se reactiva «Autorizar» para un usuario bloqueado (el servidor rechaza y audita otro BLOQUEO). | Solo pasar `ERROR` a `INICIAL`. |
| M-2 | Menor | `Cierre_Caja_Autorizacion.js:156, :227` | Dos errores iguales seguidos pueden no anunciarse por el lector de pantalla. | Escribir el texto con un `setTimeout` breve tras vaciar. |
| M-3 | Menor | `Cierre_Caja_Autorizacion.js:189` | Al pasar a credenciales no se anuncia el título/descripción del paso. | Añadir `ccAutCredDesc` a `aria-describedby` de usuario y contraseña. |

## Pendiente
- Revisión manual en navegador real (sin scroll a 1366x768, lector de pantalla, gestor de contraseñas).
- Aplicar la 032 en staging y producción tras la 031; el retiro (#130) usará la 033.

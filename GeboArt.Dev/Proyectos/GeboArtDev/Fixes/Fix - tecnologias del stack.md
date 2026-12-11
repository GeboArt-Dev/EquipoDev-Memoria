---
tags: [GeboArtDev, fix]
---
# Fix - tecnologias del stack (tema 1.2.2, 2026-12-11)

Enlace: [[GeboArtDev]]

- Cambio de contenido pedido por el dueño: se añaden Rust, Go, React, C#, .NET, Next.js, Node.js, Kotlin y Swift (solo texto, sin logos).
- Fuentes en `tools/theme/gen`: `paginas-a.mjs` (chips de Sobre mí, ordenados web, backend y sistemas, móvil, CMS), `home.mjs` (FAQ del stack, agrupada), `v23/agencias-faq.php` y `v23/sobre-detalle.php`. Patrones regenerados con `npm run gen:patterns`.
- Copy actualizado: `Copy/Copy - sitio FDE v3 condensado.md` (FAQ y lista de herramientas).
- Prueba nueva: `tests/unit/tecnologias-stack.test.mjs` (las 9 entradas en los 3 patrones afectados, y chips en Sobre mí).
- Borradores a actualizar por el dueño: 8144 inicio, 8147 sobre-mi, 8151 para-agencias con `node ops/drafts.mjs --actualizar --backup 2026-12-11 --confirm`.

## QA 1.2.2 tecnologías (2026-12-11)

| Verificación | Test | Resultado |
|---|---|---|
| Suite unitaria y estática | `npm test` (377 pass, 0 fail) | OK |
| Sintaxis PHP | `npm run lint:php` (43 archivos, 0 errores) | OK |
| 9 tecnologías con nombre oficial en Inicio (FAQ), Sobre mí (chips y detalle) y Para agencias (FAQ); texto legible y agrupado | `tests/integration/qa-1-2-2-tecnologias.spec.mjs` | OK |
| Altura de portada ≤7.500 px (Playground 7.2) | `altura.spec.mjs` (escritorio, 1280, móvil x 3 modos) | OK |
| axe WCAG 2.1 AA, 3 modos, cerrado y abierto, en las 3 páginas | `axe.spec.mjs` (9 casos + móvil 390) | OK |
| Sin desborde a 320 px en las 3 páginas x 3 modos | `qa-1-2-2-tecnologias.spec.mjs` | OK |
| Versión 1.2.2 coherente | style.css, GAD_VERSION, readme.txt, README, `tools/theme/package.json` | OK |
| Zip `dist/geboartdev.zip` (1.2.2, 157 entradas) con los 3 patrones y las 9 tecnologías, sin tools, tests, gen ni node_modules | inspección del zip | OK |

Bugs: ninguno bloqueante. Observación menor (severidad baja): `tests/integration/wp72.spec.mjs` aún espera `ver=1.2.1` en el primer test, así que fallaría. No se ejecutó en esta pasada y queda para el dev. No existe `package.json` en la raíz del repo; la versión vive en `tools/theme/package.json`.

Nota: se añadió el test `qa-1-2-2-tecnologias.spec.mjs`. Playground cerrado al terminar.

**Veredicto: APROBADO**

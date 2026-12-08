---
tipo: review
proyecto: "Equipo-Dev"
fecha: 2026-12-08
veredicto: APROBADO (re-revisión 2026-12-08)
tags: [equipo-dev, review]
---

# Review - Release Notes Writer

[[Proyectos/Equipo-Dev/Inicio]] · [[Proyectos/Equipo-Dev/ADR/ADR 011 - Release Notes Writer|ADR 011]] · [[Proyectos/Equipo-Dev/QA/QA - Release Notes Writer|QA - Release Notes Writer]] · [[Proyectos/Equipo-Dev/Implementacion/Implementacion - Release Notes Writer|Implementacion]] · [[Proyectos/TETE360/Inicio|TETE360]]

## Verificación ejecutada (2026-12-08)
- Equipo-Dev `npm test`: 178 / 171 pasan / 0 fallan / 7 omitidos (ya existentes). `npm run check:marketplace`: sincronizado.
- TÊTE 360 `npm test`: 208 / 208. `npm run security:scan`: código 0.
- Sonda en vault temporal: enlace simbólico de archivo en `Release Notes/` (I-01) y casos de stack trace con viñeta (D-01).
- Comparación con los nombres de proyectos de clientes del vault en los archivos de la feature: 0 coincidencias en el diff (1 previa en `packages/equipo-dev/README.md:711`, fuera del diff, palabra común).

## Hallazgos
- [Bloqueante] B-01 · TETE360 `packages/equipo-dev` (gitlink 424adfe = v0.9.1) - El puntero del submódulo no contiene `src/skills/release-notes/`. En CI, con checkout recursivo, fallan `release.yml:81`, `npm test` (release-notes-integration) y el empaquetado del skill | Impacto: el release de TÊTE 360 0.12.0 queda bloqueado en `production` | Solución: commit, tag y release de Equipo-Dev v0.10.0; luego actualizar el puntero del submódulo a ese commit y hacer commit del gitlink en TÊTE 360 (con autorización del dueño) antes de fusionar TÊTE 360.
- [Importante] I-01 · packages/equipo-dev/src/skills/release-notes/scripts/config-proyecto.mjs:126-131 (llamado en 150-151) - `leerNota` sigue enlaces simbólicos en los archivos `Config - ...` y `Terminos privados - ...`; `verificarSinEnlaces` solo cubre las carpetas | Impacto: incumple ADR 5.4 ("se rechazan enlaces simbólicos"); se leen archivos externos al vault como configuración o lista privada (confirmado con una sonda) | Solución: `lstatSync` del archivo antes de leer; si es enlace simbólico o no es un archivo normal, `ErrorConfig(4)`; `ENOENT` devuelve null. Test con `fs.symlinkSync` (con `skip` si no hay privilegios en Windows).
- [Importante] I-02 · TETE360 .github/workflows/release.yml:79 - Si el submódulo está desactualizado, el fallo es un "Cannot find module" poco claro | Impacto: diagnóstico lento de D-02 | Solución: comprobación previa de que existe el CLI, con `::error::` que pida actualizar el submódulo a Equipo-Dev >= 0.10.0.
- [Importante, previo, fuera del alcance del ADR] I-03 · TETE360 .github/workflows/release.yml:48-49 y la comparación con `inputs.force` - Se interpolan `${{ github.event.inputs.tag_name }}` y `force` dentro de `run:` | Impacto: inyección de comandos con `GITHUB_TOKEN contents: write` para quien pueda lanzar el workflow | Solución: pasarlos por `env:` y usar `"$INPUT_TAG"` y `"$INPUT_FORCE"` (iteración aparte).
- [Menor] M-01 · packages/equipo-dev/src/skills/release-notes/scripts/nota-usuario.mjs:51 - D-01: `- at Orders.Process (OrderService.cs:42)` no se etiqueta `stack-trace` (la nota igualmente es inválida por `identificador-tecnico`) | Solución: aceptar una viñeta opcional en la regex y actualizar la aserción de `tests/release-notes.qa.test.mjs:84`.
- [Menor] M-02 · Heurística `identificador-tecnico` - marcas como iPhone, WhatsApp o JavaScript dan falso positivo (riesgo P6 previsto) | Solución: documentar en `regla-editorial.md` el uso de `permitidos` y `--permitir`, sin cambiar código.

## Valoración de los defectos de QA
- D-01: basta como Menor; no bloquea porque la nota ya es inválida. Se recomienda la corrección de una línea.
- D-02: bloquea el merge de TÊTE 360, no el de Equipo-Dev. El workflow debería fallar con un mensaje claro (I-02).

## Cumplimiento
- ADR 011: decisiones, ubicación de las piezas, contrato del CLI (códigos 0 a 5, `--ci` incompatible con `--proyecto`, 64 KiB, SemVer estricto), 14 reglas, esquema `ResultadoValidacion` determinista, pie técnico delimitado y exento, y configuración del vault de solo lectura con contención de nombres. Desviación: I-01.
- Seguridad: términos privados como literales escapados (sin ReDoS); `escanear` omite enlaces simbólicos, `.git` y `node_modules`; los pasos nuevos usan `env:` y no interpolan `${{ }}` en `run:`; `$VERSION` queda limitado por la regex SemVer (sin traversal); no hay secretos; la lista privada no se escribe en el repo y `dev-rules` excluye `exportable: false`.
- CI: Equipo-Dev valida en `build` antes de subir, firmar y publicar; TÊTE 360 valida antes de construir, usa `body_path` y `generate_release_notes: false`, y la retención 1+1 se mantiene.
- DoD: 0.10.0 y 0.12.0 (SemVer menor); CHANGELOG (Keep a Changelog, lectura comercial, metodológica y técnica); README con v0.12.0 Latest y v0.11.0 Previous, enlaces directos y Latest.
- Atribución: sin Co-Authored-By ni nombres reales en el diff.

## Observación ajena (no bloquea esta feature)
- `codesign.pfx` sin seguimiento en la raíz de TÊTE 360: añadir a `.gitignore` (`*.pfx`) o sacarlo del árbol para no subir la clave privada de firma.

## Veredicto
**CAMBIOS REQUERIDOS.** Equipo-Dev 0.10.0 está listo para merge. TÊTE 360 0.12.0 se fusiona solo después de resolver B-01 (y se recomienda I-02). Se recomienda corregir I-01 antes del tag de Equipo-Dev v0.10.0.

## Re-revisión (2026-12-08)

Origen: "Correcciones tras review (2026-12-08)" en [[Proyectos/Equipo-Dev/Implementacion/Implementacion - Release Notes Writer|Implementacion - Release Notes Writer]]. Revisión de solo lectura.

### Verificación ejecutada
- Equipo-Dev `npm test`: 180 / 173 pasan / 0 fallan / 7 omitidos (los mismos de antes; el test de enlaces simbólicos se ejecutó, no se omitió). `npm run check:marketplace`: sincronizado.
- TÊTE 360 `npm test`: 208 / 208. `npm run security:scan`: código 0.
- Sonda repetida en vault temporal: un enlace simbólico en `Terminos privados - Release Notes P.md` se rechaza con `ErrorConfig(4)`; `- at Orders.Process (OrderService.cs:42)` se etiqueta como `stack-trace`.

### Estado de los hallazgos
| Id | Estado | Evidencia |
|---|---|---|
| I-01 | Resuelto | `config-proyecto.mjs` `leerNota`: `lstat` + rechazo de enlace simbólico o archivo no normal (código 4), `ENOENT` → null; tests en `tests/release-notes.test.mjs:374-395` (Config, Terminos privados, junction) |
| I-02 | Resuelto | TETE360 `.github/workflows/release.yml:81-85`: comprobación `[ -f "$CLI" ]` con `::error::` y solo variables de `env:` |
| M-01 | Resuelto | `nota-usuario.mjs:51` acepta viñeta opcional; aserción de QA actualizada |
| M-02 | Resuelto | `references/regla-editorial.md:45` documenta `permitidos` y `--permitir`; bundle regenerado |
| B-01 | Pendiente (decisión del dueño) | Commit, tag y release de Equipo-Dev v0.10.0 → puntero del submódulo → merge de TÊTE 360 |
| I-03 | Pendiente (decisión del dueño, previo) | `release.yml:48-49` interpola `inputs` en `run:` |
| codesign.pfx | Pendiente (decisión del dueño, ajeno) | Añadir `*.pfx` a `.gitignore` o sacarlo del árbol |

0 hallazgos bloqueantes detectados en el código de la feature.

### Veredicto de la re-revisión
**APROBADO** para el código. Equipo-Dev 0.10.0: listo para merge. TÊTE 360 0.12.0: merge condicionado a B-01 (orden de entrega del ADR 011), no a cambios de código.

## Re-revisión I-03 (2026-12-08)

Aprobado por el dueño: corregir I-03 y añadir `*.pfx` a `.gitignore` en TÊTE 360 0.12.0. Revisión de solo lectura.

| Comprobación | Resultado |
|---|---|
| `${{ }}` dentro de `run:` | 0. Check Version (`release.yml:40-75`) recibe `INPUT_TAG`, `INPUT_FORCE`, `REF_FULL` y `REF_NAME` por `env:` y los usa entre comillas |
| Test de contrato (`tests/release-notes-integration.test.mjs:87-110`) | Recorre todos los bloques `run:` delimitados por sangría (≥ 4), falla si aparece `${{`, verifica las variables de `env:` y su uso entre comillas. Sin falsos negativos |
| `.gitignore` | `*.pfx` (línea 11). `codesign.pfx` solo aparece como ignorado (`!!`), no está versionado y el archivo no se modificó |
| `npm test` / `security:scan` | 210 / 210, código 0 |
| CHANGELOG v0.12.0 | Documenta el endurecimiento y `*.pfx` |

- [Menor, opcional] `release.yml:83`: el `case` de formato del tag es laxo (la regex SemVer del CLI lo cubre). Mejora opcional: validar `TAG_NAME` con una regex SemVer en Check Version antes de escribir en `$GITHUB_OUTPUT`.

**Veredicto: APROBADO.** I-03 y `codesign.pfx`, resueltos. Solo queda pendiente B-01 (puntero del submódulo a Equipo-Dev v0.10.0 antes del merge de TÊTE 360).

---
tipo: adr
proyecto: "Equipo-Dev"
numero: "011"
estado: aprobado
aprobado: 2026-12-07
fecha: 2026-12-07
tags: [equipo-dev, adr]
spec_origen: "[[Proyectos/Equipo-Dev/Specs/Spec - Release Notes Writer|Spec - Release Notes Writer]]"
repos_afectados: [Equipo-Dev (submódulo packages/equipo-dev), TETE360]
---

# ADR 011 - Release Notes Writer

[[Proyectos/Equipo-Dev/Inicio]] · Spec: [[Proyectos/Equipo-Dev/Specs/Spec - Release Notes Writer|Spec - Release Notes Writer]] · Proyecto afectado: [[Proyectos/TETE360/Inicio|TETE360]] · Relacionado: [[Proyectos/Equipo-Dev/ADR/ADR 010 - Firma Authenticode y atestacion de releases|ADR 010]] · [[Decisión - versionado semántico global]] · [[Decisión - idioma español]] · [[Proyectos/Equipo-Dev/Aprendizaje/Aprendizaje - Jobs sin checkout y gh CLI|Aprendizaje - Jobs sin checkout y gh CLI]]

- **Estado**: Aprobado por el dueño el 2026-12-07 ("Sí, apruebo"), incluidos el orden de entrega, las decisiones P5 a P14, A1 y A2 y la creación de `Proyectos/TETE360/`
- **Fecha**: 2026-12-07
- **Dominio**: Skills y reglas distribuidas del plugin, CLI determinista en Node.js, CI de releases

> Confidencialidad (D4): este ADR usa solo identificadores ficticios (`OrderController`, `SP_Ejemplo`, `CN_Ejemplo`, `SQL_00_Ejemplo`, "Proyecto X", "Proyecto Y", "Zafiro"). Ningún fixture, test, ejemplo ni regla publicada podrá contener identificadores reales de clientes.

---

## 1. Contexto y diagnóstico epistémico

Historias cubiertas: H0, H1, H2, H3, H5, H6, H9 y H10 (Must); H4, H7 y H8 (Should). Decisiones vinculantes D1 a D8.

- [Seguro] Las fuentes canónicas de Equipo-Dev viven en `packages/equipo-dev/src/agents/` y `src/skills/`. `scripts/build.mjs` copia **todo** el árbol de `src/skills/` a cada plataforma y solo aplica sustitución de tokens a los `.md`; el resto de archivos (por ejemplo `.mjs`) se copian tal cual.
- [Seguro] Antigravity añade overrides solo para `dev-report` y `equipo-reiniciar`; vscode-agent y claude-code heredan `src/skills/` sin override; copilot y cursor generan además un archivo único de instrucciones desde `platforms/<p>/templates/`.
- [Seguro] Codex no usa `build.mjs` para los skills: `scripts/codex.mjs` tiene un mapa fijo `SKILLS` y una lista blanca de carpetas instalables. Un skill nuevo que no esté en ese mapa **no llega a Codex**.
- [Seguro] El marketplace de Claude Code (`plugins/equipo-dev/`) se regenera desde `src/` y el workflow de release falla si está desincronizado (`npm run check:marketplace`).
- [Seguro] TÊTE 360 empaqueta los agentes y skills de `packages/equipo-dev/src/` dentro de su ZIP (`scripts/package-tete360.mjs`) y sus reglas globales viven en `src/rules/AGENTS.md` y `src/rules/GEMINI.md`, sincronizadas por `npm run harness:sync`.
- [Seguro] `dev-rules` se carga al invocar cualquier subagente del equipo; es el vector natural para volver obligatoria una regla en todos los roles de desarrollo.
- [Seguro] Workflow de Equipo-Dev: el job `build` extrae el cuerpo del release del `CHANGELOG.md` (inglés técnico) y el job `publish` (sin checkout) le añade el bloque de integridad. Workflow de TÊTE 360: un único job con `softprops/action-gh-release@v2` y `generate_release_notes: true`.
- [Seguro] En CI no hay acceso al vault. Cualquier regla que dependa de la lista privada solo puede aplicarse en local.
- [Probable] Un validador de reglas medibles basado en heurísticas léxicas (PascalCase, `_`, `()`, rutas, hashes) detecta la gran mayoría de fugas técnicas sin dependencias, pero producirá falsos positivos en marcas con formato de código (P6).
- [Especulando] El umbral de ≥ 90 % de notas válidas al primer intento se alcanzará solo si el skill obliga al agente a ejecutar el validador y reescribir antes de entregar (bucle cerrado), no con la regla escrita por sí sola.

[Grounding Memoria] Consultados `Aprendizajes/Hipotesis-Validadas.md` (solo HV-FE-001, de frontend, no aplica), `Decisiones/` (idioma español, versionado semántico global, sin atribución en git, sin esperas largas, usar siempre subagentes) y el aprendizaje del proyecto "Jobs sin checkout y gh CLI". No hay patrones invalidados que coincidan con esta solución. El aprendizaje de jobs sin checkout condiciona el diseño: **la validación se hace en el job `build`**, nunca en `publish`.

---

## 2. Decisión arquitectónica

Una sola fuente de verdad en el submódulo Equipo-Dev: un **skill autocontenido `release-notes`** que incluye la regla editorial, el comando `/release-notes` y un **validador determinista sin dependencias** (módulo puro + CLI), distribuido por el pipeline existente a las 6 plataformas y reempaquetado por TÊTE 360. La obligatoriedad se consigue con una sección corta en `dev-rules` (todos los roles de desarrollo), en las reglas globales de TÊTE 360 y en `marketing-rules` (P11). La configuración y la lista privada de cada proyecto viven solo en el vault y el CLI las lee **en modo solo lectura**. En CI de los repos piloto, el CLI corre en modo `--ci` (solo reglas base) y bloquea el release.

```mermaid
flowchart TD
    subgraph ED["Submódulo Equipo-Dev (repo público)"]
        SK["src/skills/release-notes/SKILL.md\n(comando + regla editorial)"]
        REF["references/regla-editorial.md\nreferences/bloqueo-ci-clientes.md"]
        MOD["scripts/nota-usuario.mjs\n(módulo puro)"]
        CFG["scripts/config-proyecto.mjs\n(lectura vault, solo lectura)"]
        CLI["scripts/validar-nota.mjs\n(CLI)"]
        DR["src/skills/dev-rules\n§ Comunicación a usuario final"]
        TPL["templates copilot y cursor\n+ mapa SKILLS de codex.mjs"]
    end
    subgraph T3["TÊTE 360"]
        PKG["package-tete360.mjs\n(copia skills del submódulo)"]
        RUL["src/rules/AGENTS.md y GEMINI.md\nmarketing-rules (P11)"]
    end
    subgraph V["Vault (privado)"]
        PC["Proyectos/<P>/Release Notes/\nConfig - Release Notes <P>.md"]
        PT["Terminos privados - Release Notes <P>.md"]
        NV["Nota de version - <P> vX-Y-Z - usuario.md\n(H8)"]
    end
    SK --> MOD & CFG & CLI
    CLI --> MOD
    CLI -->|--proyecto, local| CFG
    CFG -. lee .-> PC & PT
    SK -->|agente escribe vía memoria| NV
    ED -->|build.mjs / codex.mjs / marketplace| PLAT["6 plataformas"]
    ED -->|submódulo| PKG
    CLI -->|--ci, sin vault| CI1["release.yml Equipo-Dev (job build)"]
    CLI -->|--ci, sin vault| CI2["release.yml TÊTE 360"]
```

### 2.1 Dónde vive cada pieza y en qué repo

| Pieza | Repo | Ruta (relativa al repo) | Alcance |
|---|---|---|---|
| Skill/comando `/release-notes` | Equipo-Dev | `src/skills/release-notes/SKILL.md` | Las 6 plataformas (build + codex) y TÊTE 360 (empaquetado) |
| Regla editorial completa | Equipo-Dev | `src/skills/release-notes/references/regla-editorial.md` | Fuente única; el resto de sitios la resumen y enlazan |
| Guía de activación del bloqueo en clientes (D8) | Equipo-Dev | `src/skills/release-notes/references/bloqueo-ci-clientes.md` | Solo documentación genérica con nombres ficticios |
| Módulo puro del validador | Equipo-Dev | `src/skills/release-notes/scripts/nota-usuario.mjs` | Sin I/O; importado por CLI y tests |
| Carga de configuración y lista privada | Equipo-Dev | `src/skills/release-notes/scripts/config-proyecto.mjs` | Solo lectura del vault; parser de frontmatter mínimo propio (el skill debe ser autocontenido) |
| CLI | Equipo-Dev | `src/skills/release-notes/scripts/validar-nota.mjs` | Local, agentes y CI |
| Sección obligatoria en `dev-rules` | Equipo-Dev | `src/skills/dev-rules/SKILL.md` | Los 7 roles de desarrollo |
| Regla condensada para IDE monoarchivo | Equipo-Dev | `platforms/copilot/templates/copilot-instructions.md`, `platforms/cursor/templates/.cursorrules` | copilot y cursor |
| Registro en Codex | Equipo-Dev | `scripts/codex.mjs` (`SKILLS['release-notes'] = 'equipo-dev-release-notes'`) | codex |
| Prompt sugerido (H7) | Equipo-Dev | `src/manifest.json` → `suggestedPrompts` | Antigravity y catálogos |
| Nota de usuario por versión del piloto | Ambos | `notas-de-version/v<X.Y.Z>.md` | Fuente del cuerpo del release (ver 2.4) |
| Regla global en harnesses TÊTE | TÊTE 360 | `src/rules/AGENTS.md`, `src/rules/GEMINI.md` | Todos los agentes TÊTE (vía `harness:sync`) |
| Obligación para marketing (P11) | TÊTE 360 | `src/marketing/skills/marketing-rules/SKILL.md` + una línea en `src/marketing/agents/copywriter.md` y `content-creator.md` | Solo novedades de producto, notas y comunicados de despliegue |

**Orden de entrega (obligatorio):**
1. Equipo-Dev **v0.10.0** (validador, skill, reglas, plataformas, workflow, tests, nota `notas-de-version/v0.10.0.md`). Su propio release ya se publica con el flujo nuevo (dogfooding).
2. TÊTE 360 **v0.12.0**: actualizar el puntero del submódulo a Equipo-Dev v0.10.0, workflow, reglas globales, marketing-rules, tests, nota `notas-de-version/v0.12.0.md`.
TÊTE 360 depende del CLI del submódulo; no puede entregarse antes.

### 2.2 Regla editorial: herencia y obligatoriedad (H1, H9)

- Contenido normativo único en `references/regla-editorial.md`: dos audiencias, tabla de reglas de la spec sin reinterpretar, pregunta de control, ejemplos ficticios, y el procedimiento **obligatorio**: redactar → ejecutar el validador → reescribir hasta 0 infracciones → entregar. Nunca se entrega una nota de usuario inválida (D8), con o sin comando.
- `dev-rules` añade la sección "Comunicación para usuario final" (≤ 12 líneas): si un rol redacta notas de versión, changelogs para usuarios, comunicados de despliegue o novedades, aplica el skill `release-notes` aunque no se haya invocado el comando (H9, "aplicación automática"); los artefactos técnicos (CHANGELOG técnico, ADR, QA, Fix) quedan fuera (H1).
- La `description` del skill incluye disparadores explícitos ("notas de versión", "release notes", "changelog para usuarios", "novedades", "comunicado de despliegue") para que los hosts que cargan skills por descripción lo activen.
- Al vivir en el plugin, cualquier proyecto donde se instale lo hereda sin archivos nuevos en su repo; una actualización del plugin actualiza la regla (H9).

### 2.3 Comando `/release-notes` (H0, H2, H4, H8, H9, H10)

Sintaxis: `/release-notes [--audiencia tecnica|usuario] [--proyecto "<Nombre>"] [--version X.Y.Z | --rango A..B] [--destino changelog|release|archivo|comunicado|chat] [--no-pause|--auto-approve] <entrada libre: commits, historias, tickets>`

Algoritmo del skill (ejecutado por el agente; las funciones marcadas con † son puras y testeables en `nota-usuario.mjs`):

1. **Proyecto destino** † `resolverProyectoDestino({ argProyecto, proyectoSesion, origenEntrada, modoContinuo })`:
   - `--proyecto` explícito → ese proyecto, motivo "indicado".
   - Sin `--proyecto` y entrada tomada del repo de la sesión (`--rango` o historial git del directorio actual) → proyecto de la sesión (`Proyecto en memoria:` del archivo guía; si falta, nombre de la carpeta), motivo "repo de la sesión".
   - Sin `--proyecto` y entrada libre → en modo supervisado **pregunta** "¿Para qué proyecto es la nota?"; en modo continuo **se detiene** (un proyecto erróneo aplicaría una lista privada equivocada: riesgo de confidencialidad, bloqueante).
   - La salida imprime siempre `Proyecto destino: <P>` y el motivo.
2. **Audiencia** † `inferirAudiencia({ argAudiencia, destino, modoContinuo })`: valor explícito válido prevalece (con aviso si no coincide con el destino habitual); valor no válido → error con "tecnica" y "usuario"; destino `changelog` → técnica; `release|archivo|comunicado` → usuario; sin pista → pregunta (supervisado) o "usuario" con supuesto registrado (continuo).
3. **Versión** (P8): `--version` > `--rango` (extremo superior) > fuente canónica detectada (`fuenteVersion` de la config o, en orden, `package.json`, `*.csproj` `<Version>`, `pyproject.toml`, `Cargo.toml`) > preguntar. Nunca emite cabecera sin número; en modo continuo sin versión, se detiene.
4. **Rango** (H4): verifica que ambas versiones existen (tags o entradas del CHANGELOG) y que A < B por SemVer; si no, error que nombra la versión faltante o "rango invertido".
5. **Configuración**: carga config y lista privada del proyecto (sección 5.3). Si no hay config, aplica y **lista** los valores por defecto. Si la config contradice lo detectado (p. ej. ruta de CHANGELOG inexistente), informa la discrepancia y usa los valores por defecto.
6. **Redacción**: técnica → formato del CHANGELOG existente (sin reescribir historial); usuario → regla editorial. Cada elemento de entrada se clasifica en una categoría o se descarta con motivo.
7. **Validación**: el agente ejecuta el CLI con `--proyecto` y reescribe hasta 0 infracciones (máximo 3 iteraciones; si no lo logra, entrega como BORRADOR NO VÁLIDO y escala al dueño).
8. **Entrega**: nota final en el chat + bloque aparte "Descartados" (elemento y motivo) + `Proyecto destino`, `Audiencia` y motivo, valores por defecto aplicados, resultado del validador.
9. **Persistencia (H8)**: el agente guarda la nota en el vault con las herramientas de memoria de `dev-rules` (el CLI nunca escribe). Nombre único sin puntos: `Proyectos/<P>/Release Notes/Nota de version - <P> v1-4-0 - usuario.md` (y `- tecnica` si el proyecto no tiene CHANGELOG). Si la carpeta del proyecto no existe, se crea con su `Inicio.md` y se avisa al dueño. Nada se escribe en el repo del cliente sin autorización.

### 2.4 Integración en los repos piloto (H5, D2, D3, D7, D8)

**Fuente de la nota en el repo** (A1, aprobada por el dueño): `notas-de-version/v<X.Y.Z>.md`, un archivo por versión con exactamente la nota de usuario. Motivo: el CI no tiene vault, la extracción por archivo es trivial y determinista, y el CHANGELOG técnico no se mezcla. Es contenido de producto publicado (como el CHANGELOG), no documentación del equipo; la copia canónica con trazabilidad sigue en el vault (H8).

**Pie técnico (D3)**: delimitado por comentarios HTML invisibles en el render:

```text
<nota de usuario>

<!-- pie-tecnico:inicio -->
---
### Verificación de integridad y procedencia
...
- Historial técnico de esta versión: <enlace al CHANGELOG en el tag>
<!-- pie-tecnico:fin -->
```

El enlace al CHANGELOG va **dentro** del pie técnico (contiene "github.com", término prohibido en la nota).

**Equipo-Dev `.github/workflows/release.yml`:**
- Job `build`: se mantiene la verificación de que `CHANGELOG.md` tiene entrada `## [<VERSION>]` (ahora solo como compuerta, D7). Se sustituye la extracción del CHANGELOG como cuerpo por: `node src/skills/release-notes/scripts/validar-nota.mjs --archivo notas-de-version/v$VERSION.md --version $VERSION --audiencia usuario --ci`. Código ≠ 0 → el job falla → no hay `sign` ni `publish` ni release. Si es válida, se copia a `dist/release/release-notes.md` (el `publish` ya exige ese archivo).
- Job `publish` (sin checkout, solo shell): el paso "Compose release notes" añade, tras la nota, el pie técnico delimitado con el bloque de integridad actual (traducido sin cambiar datos) y la línea `Historial técnico: https://github.com/GeboArt-Dev/Equipo-Dev/blob/v$VERSION/CHANGELOG.md`. No se valida en `publish` (no hay checkout; ver aprendizaje). La garantía es que `build` validó la nota y que `publish` solo concatena texto fijo delimitado; `tests/release.test.mjs` verifica estáticamente esa composición.
- La firma, la atestación y la retención no cambian (fuera de alcance).

**TÊTE 360 `.github/workflows/release.yml`:**
- Nuevo paso "Validate user release note" tras "Check Version" y antes de "Build", condicionado a `should_release == 'true'`: deriva `VERSION` del tag objetivo (sin la `v`), ejecuta `node packages/equipo-dev/src/skills/release-notes/scripts/validar-nota.mjs --archivo notas-de-version/v$VERSION.md --version $VERSION --audiencia usuario --ci`. Falla → no se crea el release.
- Nuevo paso "Compose release body": nota + pie técnico con `Historial técnico: https://github.com/GeboArt-Dev/TETE360/blob/v$VERSION/CHANGELOG.md` → `$RUNNER_TEMP/release-body.md`.
- `softprops/action-gh-release@v2`: `generate_release_notes: false` y `body_path: ${{ runner.temp }}/release-body.md`.
- Endurecimiento acotado al paso tocado: los valores `github.event.inputs.*` y la versión se pasan por `env:` y no se interpolan dentro de `run:` en los pasos nuevos (inyección de comandos).

**Clientes (D8):** bloqueo desactivado por defecto. El equipo no crea ni modifica workflows en repos de clientes. Si el dueño activa `bloqueoCi` en la config del vault, el agente **prepara** (no aplica) el paso de CI descrito en `references/bloqueo-ci-clientes.md`: descargar el ZIP del release fijado de Equipo-Dev, verificar SHA256 y `gh attestation verify`, y ejecutar el CLI con `--ci` sobre el archivo de nota que el cliente use. Commit y push solo con autorización explícita del dueño.

---

## 3. Decisión de Stack Visual y UI

No aplica: la feature no tiene interfaz gráfica (skill de texto + CLI). No se autoriza ninguna dependencia de UI ni de gráficos. Stack: Node.js 22 ESM, solo módulos nativos (`node:fs`, `node:path`, `node:util` `parseArgs`, `Intl.Segmenter`), tests con `node --test`. **Cero dependencias npm nuevas** en ambos repos.

---

## 4. Alternativas descartadas

1. **Validación solo por instrucciones al agente (sin validador)**: descartada. H3 exige determinismo y detección automática; un LLM no es reproducible ni sirve de compuerta de CI.
2. **Regla editorial añadida a cada agente individual**: descartada. Duplica texto en 7 + 11 agentes y se desincroniza; `dev-rules`, las reglas globales y `marketing-rules` ya se cargan en todos los roles.
3. **Validador en TÊTE 360 o en `scripts/` raíz de Equipo-Dev**: descartada. TÊTE 360 no llega a los clientes que solo usan Equipo-Dev, y `scripts/` no se distribuye a las 6 plataformas. Dentro de la carpeta del skill viaja con el plugin sin cambios en `build.mjs`.
4. **Lista privada en el repo (cifrada o en `.gitignore`)**: descartada por D4 y H6. Un archivo ignorado sigue en el árbol del cliente y una exportación lo filtra; cifrado añade gestión de claves sin beneficio.
5. **Lista privada como GitHub Secret en el CI del piloto**: no adoptada por defecto (crear secretos es una acción del dueño y la lista de Equipo-Dev contendría identificadores de clientes en un tercero). Queda como opción para el dueño (sección 8).
6. **Nota de usuario como sección de `CHANGELOG.md` o en un único `NOVEDADES.md`**: descartada. Mezcla audiencias (D7) o exige parsear secciones por versión; un archivo por versión es más simple y robusto.
7. **Configuración en JSON o YAML aparte**: descartada. Una nota Markdown con frontmatter es editable en Obsidian, entra en el grafo y no necesita parser externo.
8. **Validación del texto compuesto en el job `publish`**: descartada; `publish` no tiene checkout ni Node con el código (aprendizaje "Jobs sin checkout y gh CLI").

---

## 5. Contratos

No hay endpoints HTTP. Los contratos son la CLI, el módulo y el esquema de configuración.

### 5.1 Módulo `nota-usuario.mjs` (puro, determinista)

```text
validarNotaUsuario(texto: string, opciones?: {
  version?: string,              // si se indica, la cabecera debe coincidir
  terminosPrivados?: string[],   // literales, sin regex
  permitidos?: string[],         // excepciones de marca (P6)
}) -> ResultadoValidacion

separarPieTecnico(texto) -> { nota: string, pie: string|null, lineaInicioPie: number|null, error: Infraccion|null }
medirLinea(linea) -> number      // grafemas (Intl.Segmenter), ver P10
inferirAudiencia({ argAudiencia, destino, modoContinuo }) -> { audiencia|null, motivo, preguntar, aviso|null, error|null }
resolverProyectoDestino({ argProyecto, proyectoSesion, origenEntrada, modoContinuo }) -> { proyecto|null, motivo, preguntar, detener }
```

`ResultadoValidacion` (JSON Schema):

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "ResultadoValidacion",
  "type": "object",
  "required": ["schemaVersion", "valida", "audiencia", "aplicado", "listaPrivada", "infracciones", "resumen"],
  "properties": {
    "schemaVersion": { "const": 1 },
    "valida": { "type": "boolean" },
    "audiencia": { "enum": ["usuario", "tecnica"] },
    "aplicado": { "type": "boolean", "description": "false en audiencia técnica" },
    "version": { "type": ["string", "null"] },
    "proyecto": { "type": ["string", "null"] },
    "listaPrivada": { "enum": ["cargada", "ausente", "omitida-ci", "no-solicitada"] },
    "avisos": { "type": "array", "items": { "type": "string" } },
    "infracciones": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["linea", "regla", "etiqueta", "fragmento"],
        "properties": {
          "linea": { "type": "integer", "minimum": 0 },
          "columna": { "type": "integer", "minimum": 1 },
          "regla": { "enum": ["nota-sin-contenido", "cabecera-version", "version-no-coincide", "categoria-no-permitida", "orden-categorias", "seccion-vacia", "punto-fuera-de-categoria", "punto-demasiado-largo", "longitud", "termino-prohibido", "identificador-tecnico", "identificador-ticket", "stack-trace", "pie-tecnico-mal-delimitado"] },
          "etiqueta": { "type": "string", "description": "texto humano de la spec, p. ej. 'término prohibido'" },
          "fragmento": { "type": "string" },
          "detalle": { "type": "string", "description": "p. ej. 'longitud 121 > 120'" }
        }
      }
    },
    "resumen": { "type": "object", "required": ["total"], "properties": { "total": { "type": "integer" }, "porRegla": { "type": "object" } } }
  }
}
```

Determinismo: infracciones ordenadas por `linea`, `columna`, `regla`, `fragmento`; sin marcas de tiempo ni rutas absolutas en la salida. `linea` es 1-based sobre el texto original (0 solo para `nota-sin-contenido` en texto vacío).

### 5.2 Reglas del validador (audiencia usuario)

Preprocesado: normalización NFC, CRLF → LF, eliminación de U+FE0F (selector de variación de emoji) solo para comparar categorías. Se separa el pie técnico y se valida solo la nota.

| Regla (`regla` / etiqueta) | Definición determinista |
|---|---|
| `pie-tecnico-mal-delimitado` | Hay marcadores `<!-- pie-tecnico:inicio -->` / `<!-- pie-tecnico:fin -->` pero no exactamente un par, en orden, con solo espacios tras `fin`. En ese caso se valida **todo** el texto (los términos del pie cuentan). Sin marcadores: todo el texto es nota. |
| `nota-sin-contenido` / "nota sin contenido" | Texto vacío o solo espacios (se emite solo esta), o cabecera sin ninguna sección con al menos un punto. |
| `cabecera-version` / "cabecera de versión" | La primera línea no vacía debe ser `^(#{1,6} )?Versión <semver>$` con `semver = \d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?`. "Release v1.2", "Version 1.2.0" (sin tilde) o ausencia → infracción. |
| `version-no-coincide` | Con `--version`, el número de la cabecera debe ser idéntico. |
| `categoria-no-permitida` / "categoría no permitida" | Toda línea no vacía, no viñeta y no continuación, posterior a la cabecera, es un encabezado de sección. Quitando `#{1,6} ` inicial, debe ser exactamente `✅ Corregido`, `✨ Mejorado`, `🆕 Nuevo` o `⚡ Optimizado`. El fragmento nombra la sección ("🔒 Seguridad", "Added"). |
| `orden-categorias` / "orden de categorías" | Las secciones deben seguir el orden Corregido < Mejorado < Nuevo < Optimizado; una sección repetida también infringe. |
| `seccion-vacia` / "sección vacía" | Sección permitida sin ninguna viñeta antes de la siguiente sección o del final (D5). |
| `punto-fuera-de-categoria` | Viñeta antes de la primera sección. |
| `punto-demasiado-largo` / "punto demasiado largo" | Un punto = línea `- ` o `* ` + líneas de continuación (sangría ≥ 2 espacios, sin línea en blanco entre medias). Más de 2 líneas → infracción. |
| `longitud` / "longitud" | Cualquier línea de la nota con `medirLinea > 120`. 120 exactos es válido. `detalle` incluye la longitud medida. |
| `termino-prohibido` / "término prohibido" | Base, sin distinguir mayúsculas y con límites de palabra Unicode `(?<![\p{L}\p{N}_])…(?![\p{L}\p{N}_])`: `github`, `pull request(s)`, `commit(s)`, `patch(es)`. Más cada término de la lista privada (literal escapado, mismas reglas). Una infracción por aparición. `permitidos` **no** exime de esta regla. |
| `identificador-tecnico` / "identificador técnico" | Heurísticas: PascalCase con ≥ 2 tramos (`OrderController`, `NullReferenceException`); camelCase (`validateUser`); token con `_` (`SP_Ejemplo`, `SQL_00_Ejemplo`); llamada `nombre()` (`validate()`); ruta que empieza por `/` con ≥ 2 segmentos (`/api/orders`); URL `http(s)://`; texto entre comillas invertidas; archivo con extensión de código (`.cs`, `.js`, `.mjs`, `.ts`, `.py`, `.java`, `.sql`, `.json`, `.yml`); hash hexadecimal de 7 a 40 caracteres con letras y dígitos. `permitidos` exime solo de esta regla, por coincidencia exacta sin distinguir mayúsculas. |
| `identificador-ticket` (P7) | `#\d+` y `\b[A-Z][A-Z0-9]{1,9}-\d+\b` (`#123`, `PROJ-45`). |
| `stack-trace` / "stack trace" | Línea `^\s*at\s+\S+.*\(.*:\d+(:\d+)?\)` (`at Orders.Process (OrderService.cs:42)`), `File ".+", line \d+` o `\S+\.\w+:\d+` aislado. |

Audiencia `tecnica`: no aplica reglas; devuelve `valida: true, aplicado: false` y aviso "El validador editorial no se aplica a la nota técnica".

### 5.3 CLI `validar-nota.mjs`

```text
node validar-nota.mjs validar   (--archivo <ruta> | --stdin) --audiencia usuario|tecnica
                                [--version X.Y.Z] [--proyecto "<Nombre>"] [--vault <ruta>]
                                [--organizacion GeboArt.Dev] [--ci] [--permitir <término>]...
                                [--formato texto|json]
node validar-nota.mjs escanear  --dir <ruta> --proyecto "<Nombre>" [--vault <ruta>] [--formato texto|json]
```

- `validar` es el subcomando por defecto. `--audiencia` es obligatoria en el CLI (la inferencia es del skill).
- `--ci`: no busca vault; incompatible con `--proyecto` (código 2); `listaPrivada: "omitida-ci"`.
- Vault: `--vault` > `$OBSIDIAN_VAULT_PATH`. El CLI solo lee; nunca escribe ni crea carpetas.
- `escanear` (H6, local): busca los términos privados del proyecto en los archivos de texto de `--dir` (respeta `.gitignore` básico, omite `.git/` y `node_modules/`) y reporta `archivo:línea` y término solo por stdout. Sirve para verificar "0 coincidencias" en el repo público y en repos de clientes.
- Salida `texto`: una línea por infracción `L<n>:<col> [<etiqueta>] "<fragmento>" <detalle>` y un resumen; siempre imprime `Proyecto destino:` y `Lista privada:`. Salida `json`: `ResultadoValidacion`.

| Código | Significado |
|---|---|
| 0 | Válida (o audiencia técnica, o escaneo sin coincidencias) |
| 1 | Inválida (≥ 1 infracción) o escaneo con coincidencias |
| 2 | Uso incorrecto: argumento desconocido, audiencia no válida (mensaje: "valores aceptados: tecnica, usuario"), `--ci` con `--proyecto`, versión mal formada |
| 3 | Nota no encontrada o ilegible (en CI: "falta la nota de usuario de la versión X.Y.Z") |
| 4 | Vault no disponible con `--proyecto` (ruta no resuelta, inexistente o error de lectura): la nota no puede darse por final |
| 5 | Configuración del proyecto inválida (frontmatter ilegible o valores fuera de esquema) |

### 5.4 Configuración por proyecto en el vault

Ubicación: `<vault>/<Organización>/Proyectos/<Proyecto>/Release Notes/`

1. `Config - Release Notes <Proyecto>.md` (frontmatter plano; parser mínimo: escalares y listas en bloque):

```yaml
---
tipo: config-release-notes
tags: [<proyecto-slug>, release-notes, config]
schemaVersion: 1
tipoProyecto: cliente            # cliente | propio. Por defecto: cliente
idioma: es                       # solo "es" en esta iteración (P9)
changelogRuta: ""                # vacío = detectar CHANGELOG*.md en la raíz del repo
changelogFormato: detectar       # detectar | keep-a-changelog | propio
destinoUsuario: chat-vault       # chat-vault | release-github | release-gitlab | archivo | comunicado
destinoUsuarioRuta: ""           # solo si destinoUsuario = archivo
fuenteVersion: ""                # vacío = detección (package.json, csproj, pyproject, Cargo)
bloqueoCi: false                 # D8: solo el dueño lo cambia
bloqueoCiActivadoPor: ""         # "dueño" obligatorio si bloqueoCi = true
bloqueoCiFecha: ""               # AAAA-MM-DD obligatorio si bloqueoCi = true
---
[[Proyectos/<Proyecto>/Inicio]]
```

2. `Terminos privados - Release Notes <Proyecto>.md` (nota separada, nunca exportable):

```yaml
---
tipo: terminos-privados-release-notes
tags: [<proyecto-slug>, release-notes, privado]
exportable: false
terminos:
  - CN_Ejemplo
  - Zafiro
permitidos:
  - NombreDeMarcaEjemplo
---
```

Resolución y valores por defecto:
- Nota ausente → valores por defecto de la spec (nota en chat y vault, nada en el repo, `bloqueoCi: false`, `idioma: es`), listados en la salida.
- `bloqueoCi: true` sin `bloqueoCiActivadoPor: dueño` y `bloqueoCiFecha` válida → se trata como `false` y se avisa "solo el dueño puede activar el bloqueo" (D8, H10).
- `idioma` distinto de `es` → aviso y se usa `es`.
- Ruta de CHANGELOG configurada inexistente → aviso de discrepancia y valores por defecto (H10).
- Contención de rutas: `<Proyecto>` y `<Organización>` se rechazan si contienen separadores, `..`, caracteres reservados de Windows o nombres de dispositivo; la ruta real (`realpath`) debe quedar dentro de `<vault>/<Organización>/Proyectos/`; se rechazan enlaces simbólicos (mismo criterio que `safePath` de `codex.mjs`).
- Aislamiento: solo se lee la carpeta del proyecto destino; nunca se fusionan listas de proyectos distintos (H6).

### 5.5 Plan de contingencia si Obsidian o el vault no responden

| Situación | Comportamiento |
|---|---|
| API REST de Obsidian caída, archivos del vault accesibles | El CLI lee por sistema de archivos (no depende de la API). La escritura de H8 sigue la regla de `dev-rules`: fallback a filesystem solo si está autorizado; si no, se avisa al dueño y la persistencia queda pendiente. |
| Vault no resoluble o ilegible con `--proyecto` | Código 4. El agente avisa al dueño de que la lista privada no pudo consultarse, entrega el texto marcado **BORRADOR - no validado contra la lista privada del proyecto**, no lo da por final y no escribe nada en el repo (H6). Se reintenta cuando el vault vuelva. |
| Config inválida | Código 5; el agente informa el campo y no continúa hasta que el dueño la corrija. |
| CI de los pilotos | No usa vault por diseño (`--ci`). La validación con lista privada se hace en local antes de crear el tag (paso obligatorio del skill). |

---

## 6. Seguridad

1. **Confidencialidad (D4, H6)**: la lista privada solo existe en el vault; el CLI la lee en memoria y nunca la escribe, la registra ni la incluye en errores salvo el fragmento infractor en la salida local de quien ejecuta. `--ci` impide cargarla. La nota de términos lleva `exportable: false`; el procedimiento de exportación a `docs/` de `dev-rules` debe excluir notas con esa marca (tarea B11).
2. **Identificadores reales**: todos los fixtures, tests, ejemplos y referencias usan nombres ficticios. QA ejecuta `validar-nota.mjs escanear` en local contra el repo de Equipo-Dev y de TÊTE 360 con la lista del vault: 0 coincidencias es criterio de aprobación. `security:scan` de TÊTE 360 sigue pasando.
3. **Validación de entradas**: `node:util parseArgs` en modo estricto; versión validada con regex SemVer; tamaño máximo de nota 64 KiB (código 2 si se excede); términos privados tratados como literales (escape de regex) para evitar ReDoS e inyección de patrones; todas las regex del validador sin cuantificadores anidados.
4. **Rutas**: contención estricta del vault (5.4) y del `--dir` de `escanear` (no sigue enlaces simbólicos).
5. **CI**: los pasos nuevos no interpolan `github.event.inputs.*` en `run:` (se pasan por `env:`); permisos de los jobs sin cambios; el pie técnico solo contiene datos ya públicos (huella, SHA256 del `.cer`, enlace al CHANGELOG). Ningún secreto nuevo.
6. **Gobernanza (Nivel 3)**: coste $0. Ninguna publicación, commit, push, creación de CHANGELOG en un cliente ni activación de bloqueo en un cliente sin autorización explícita del dueño. La activación de `bloqueoCi` es una compuerta documental (campo + quién + fecha); [Seguro] no es una garantía criptográfica de identidad: la protección real es que el agente tiene prohibido editar esos campos y que el workflow del cliente solo se aplica con autorización del dueño.

---

## 7. Plan de implementación

Versión: Equipo-Dev **0.9.1 → 0.10.0** (menor); TÊTE 360 **0.11.0 → 0.12.0** (menor). No se tocan los cambios sin commitear ajenos a esta feature en TÊTE 360.

### Entrega 1: Equipo-Dev v0.10.0 (`backend-dev`)

- [ ] **B1** `src/skills/release-notes/scripts/nota-usuario.mjs`: `validarNotaUsuario`, `separarPieTecnico`, `medirLinea`, `inferirAudiencia`, `resolverProyectoDestino` según 5.1 y 5.2.
- [ ] **B2** `scripts/config-proyecto.mjs`: resolución del vault, contención de rutas, parser mínimo de frontmatter, esquema y valores por defecto de 5.4.
- [ ] **B3** `scripts/validar-nota.mjs`: subcomandos `validar` y `escanear`, códigos 0 a 5, formatos texto y JSON.
- [ ] **B4** `SKILL.md` (comando y algoritmo de 2.3, disparadores en `description`), `references/regla-editorial.md` (regla de la spec sin reinterpretar y ejemplos ficticios), `references/bloqueo-ci-clientes.md`.
- [ ] **B5** Sección "Comunicación para usuario final" en `src/skills/dev-rules/SKILL.md`.
- [ ] **B6** Regla condensada en `platforms/copilot/templates/copilot-instructions.md` y `platforms/cursor/templates/.cursorrules`.
- [ ] **B7** `scripts/codex.mjs`: entrada `release-notes` en `SKILLS`; actualizar los tests de Codex que cuentan skills.
- [ ] **B8** `src/manifest.json`: prompt sugerido `/release-notes --audiencia usuario --proyecto "Proyecto X" 1.4.0`; versión 0.10.0 en `package.json` y `manifest.json`.
- [ ] **B9** `.github/workflows/release.yml`: validación en `build`, composición con pie técnico delimitado en `publish` (2.4).
- [ ] **B10** `notas-de-version/v0.10.0.md` (válida), entrada en `CHANGELOG.md` y `CHANGELOG.es.md`, README y README.es (comando, regla, versión), `npm run build:marketplace`.
- [ ] **B11** Excluir notas con `exportable: false` en el procedimiento de exportación descrito en `dev-rules`.
- [ ] **B12** `tests/release-notes.test.mjs` añadido al script `test` de `package.json`.

### Entrega 2: TÊTE 360 v0.12.0 (`backend-dev`, después de la entrega 1)

- [ ] **T1** Actualizar el submódulo a Equipo-Dev v0.10.0 (commit solo con autorización del dueño).
- [ ] **T2** `.github/workflows/release.yml`: pasos de validación y composición, `generate_release_notes: false`, `body_path`, entradas por `env:`.
- [ ] **T3** `src/rules/AGENTS.md` y `src/rules/GEMINI.md`: sección de comunicación a usuario final que remite al skill `release-notes`; `npm run harness:sync` en local.
- [ ] **T4** `marketing-rules` + una línea en `copywriter.md` y `content-creator.md` (P11).
- [ ] **T5** `tests/release-notes-integration.test.mjs` (añadido a `npm test`): el ZIP de `npm run package` contiene `skills/release-notes/SKILL.md` y `skills/release-notes/scripts/validar-nota.mjs`; el workflow no contiene `generate_release_notes: true`, sí el paso de validación con `--ci` y `body_path`; AGENTS.md, GEMINI.md y marketing-rules referencian `release-notes`.
- [ ] **T6** `notas-de-version/v0.12.0.md`, `CHANGELOG.md` (Keep a Changelog, resumen comercial, metodológico y técnico), README (enlaces de descarga a v0.12.0), `package.json` 0.12.0.
- [ ] **T7** P13: la carpeta `<vault>/GeboArt.Dev/Proyectos/TETE360/` con su `Inicio.md` ya está creada (aprobada por el dueño el 2026-12-07). Queda para `backend-dev` añadir `Proyecto en memoria: TETE360` al `CLAUDE.md` del repo TÊTE 360, avisando al dueño.

### Tests unitarios por regla (`tests/release-notes.test.mjs`, todos con datos ficticios)

| Regla / comportamiento | Debe pasar (0 infracciones de esa regla) | Debe fallar |
|---|---|---|
| Nota válida completa | "Versión 2.0.0" + "✅ Corregido" y "🆕 Nuevo" con 1 punto cada una | n/a |
| `nota-sin-contenido` | Nota con una sección y un punto | Texto vacío; solo cabecera |
| `cabecera-version` | `Versión 1.4.0`, `## Versión 1.4.0`, `Versión 1.4.0-beta.1` | `Release v1.2`, `Version 1.2.0`, sin cabecera |
| `version-no-coincide` | `--version 1.4.0` con cabecera 1.4.0 | `--version 1.4.1` con cabecera 1.4.0 |
| `categoria-no-permitida` | Las 4 categorías, también con U+FE0F | `🔒 Seguridad`, `Added` |
| `orden-categorias` | Corregido, Mejorado, Nuevo | Nuevo antes que Corregido; sección repetida |
| `seccion-vacia` | Sección omitida | `⚡ Optimizado` sin viñetas |
| `punto-fuera-de-categoria` | Viñeta bajo sección | Viñeta antes de la primera sección |
| `punto-demasiado-largo` | Punto de 1 y de 2 líneas | Punto de 3 líneas |
| `longitud` | Línea de exactamente 120 grafemas (con emoji y viñeta) | 121 grafemas; `detalle` contiene 121 |
| `termino-prohibido` base | "Mayor estabilidad al procesar pedidos" | "patch", "Patch", "GitHub", "Pull Request", "commits": una infracción por aparición con línea y fragmento |
| `termino-prohibido` privado | Proyecto Y sin "Zafiro" en su lista (aislamiento) | Proyecto X con "Zafiro" en la lista del vault temporal |
| `identificador-tecnico` | "Validación de información más confiable durante el registro"; marca de `permitidos` | `NullReferenceException`, `OrderController`, `SP_Ejemplo`, `SQL_00_Ejemplo`, `/api/orders`, `validate()`, hash `a1b2c3d` |
| `identificador-ticket` | "Versión 1.4.0" sin tickets | `#123`, `PROJ-45` |
| `stack-trace` | Texto normal | `at Orders.Process (OrderService.cs:42)` |
| `pie-tecnico-mal-delimitado` / exención D3 | Nota válida + pie delimitado con "GitHub", huella y SHA256 → válida | Pie sin marcador `fin`; término técnico fuera del pie → infracción |
| Escenario H0 jerga | n/a | "- Se refactorizó SP_Ejemplo para corregir el commit anterior" → `identificador-tecnico` y `termino-prohibido` |
| Determinismo | Dos validaciones → JSON idéntico byte a byte | n/a |
| Audiencia técnica | Nota con `OrderController` y hash → `valida: true, aplicado: false` | n/a |
| `inferirAudiencia` | Explícita, destino changelog → técnica, destino release → usuario, continuo sin pista → usuario con supuesto | `marketing` → error; supervisado sin pista → `preguntar` |
| `resolverProyectoDestino` | `--proyecto` gana; rango del repo → sesión | Entrada libre sin proyecto → `preguntar` (supervisado) o `detener` (continuo) |
| Config (vault temporal en `os.tmpdir()`) | Sin config → defaults listados; lista ausente → solo base, sin fallo | `bloqueoCi: true` sin dueño y fecha → tratado como `false` con aviso; `..` en proyecto → rechazo; frontmatter roto → código 5 |
| CLI códigos | 0 válida | 1 inválida; 2 `--audiencia marketing` y `--ci --proyecto`; 3 archivo ausente; 4 vault inexistente |
| `escanear` | Directorio sin términos → 0 | Directorio con "Zafiro" → 1 con archivo:línea |
| Distribución (H7) | Tras `build --target all`: skill y scripts presentes en claude-code, antigravity, vscode-agent; regla en plantillas de copilot y cursor; `release-notes` en `SKILLS` de Codex; prompt sugerido presente | n/a |
| Workflow Equipo-Dev | Contiene validación `--ci` en `build` y marcadores `pie-tecnico` en `publish` | n/a |
| Fixtures | Ningún fixture contiene identificadores fuera de la lista ficticia aprobada | n/a |

### `qa-engineer`

- [ ] **Q1** Suites completas en verde en ambos repos (`npm test`), `npm run check:marketplace` en Equipo-Dev y `npm run security:scan` en TÊTE 360.
- [ ] **Q2** `validar-nota.mjs escanear` en local sobre ambos repos con la lista privada del vault: 0 coincidencias.
- [ ] **Q3** Ejecutar `/release-notes` en el piloto y en al menos un proyecto ficticio de vault temporal con sesión de otro proyecto (H9): salida con `Proyecto destino`, audiencia, motivo y valores por defecto; nada escrito en el repo.
- [ ] **Q4** Verificar que el CI bloquea: rama de prueba con nota ausente y con nota inválida (sin publicar: `workflow_dispatch` en fork o simulación local de los pasos).
- [ ] **Q5** Actualizar README y documentar funciones exportadas del módulo (JSDoc breve).
- No aplica `legacy-scan` de modern-web-guidance: no hay frontend.

`frontend-dev`: sin tareas.

---

## 8. Decisiones delegadas (aprobadas por el dueño el 2026-12-07)

| Id | Decisión | Estado |
|---|---|---|
| P5 | Los cambios sin valor para el usuario se descartan siempre y se listan en "Descartados". Si no queda ningún cambio comunicable, no se genera nota ni nota genérica automática; el comando lo informa y puede **proponer** un texto genérico que solo vale si el dueño lo aprueba. En el piloto, sin nota el release se bloquea (D2). | Aprobada por el dueño |
| P6 | Se permiten excepciones de marca solo por proyecto, en `permitidos` de la nota privada del vault (o `--permitir` en CI del piloto). Eximen únicamente de `identificador-tecnico`, nunca de términos prohibidos ni tickets. No hay lista global de marcas. | Aprobada por el dueño |
| P7 | Los identificadores de ticket (`#123`, `PROJ-45`) están prohibidos en la nota de usuario de todos los proyectos (regla `identificador-ticket`). | Aprobada por el dueño |
| P8 | Versión: argumento > rango > fuente canónica del proyecto > preguntar; en modo continuo sin versión, se detiene. Se aceptan prelanzamientos SemVer en la cabecera (`1.4.0-beta.1`); los pilotos ya los marcan como prerelease. | Aprobada por el dueño |
| P9 | Solo español en esta iteración; `idioma` queda reservado en la config y otro valor genera aviso. Equipo-Dev no publica nota de usuario en inglés (su CHANGELOG técnico sigue en inglés). | Aprobada por el dueño |
| P10 | 120 caracteres = grafemas de la línea completa, incluida la viñeta y la sangría, sin el salto de línea; cada emoji cuenta 1. Se acepta la prueba con 5 lectores como métrica manual, fuera del CI. | Aprobada por el dueño |
| P11 | Sí: la regla obliga a `copywriter` y `content-creator` (y a cualquier agente TÊTE) cuando redactan novedades de producto, notas de versión o comunicados de despliegue para usuarios de un proyecto; no a anuncios, posts ni copy publicitario general. | Aprobada por el dueño |
| P13 | Se crea la carpeta `Proyectos/TETE360/` con su `Inicio.md` (hecho el 2026-12-07). Este ADR, alojado en Equipo-Dev, documenta también los cambios de TÊTE 360; las notas de versión de TÊTE 360 (H8) irán a `Proyectos/TETE360/Release Notes/`. | Aprobada por el dueño |
| P14 | Categorías y emojis fijos en todos los proyectos; un cliente no puede renombrarlas en esta iteración. | Aprobada por el dueño |
| A1 (architect) | La nota de usuario del piloto vive en el repo como `notas-de-version/v<X.Y.Z>.md` (contenido publicado, como el CHANGELOG), con copia canónica en el vault. | Aprobada por el dueño |
| A2 (architect) | El CI de los pilotos valida solo con reglas base (`--ci`); la validación con lista privada es local y obligatoria antes del tag. Cargar la lista privada en CI mediante un GitHub Secret queda como opción que solo el dueño puede activar; no se crea ningún secreto. | Aprobada por el dueño |

---

## 9. Riesgos y consecuencias

| Riesgo | Impacto | Mitigación |
|---|---|---|
| [Probable] Falsos positivos de `identificador-tecnico` en marcas (p. ej. nombres compuestos con mayúsculas internas) | Medio: releases del piloto bloqueados por un término legítimo | `permitidos` por proyecto y `--permitir` en CI; mensaje con línea y fragmento para corregir rápido |
| [Probable] Falsos negativos: nombres técnicos con forma de palabra común (p. ej. una tabla llamada como un sustantivo) | Alto en clientes (confidencialidad) | Lista privada obligatoria (D4) y validación local con vault antes de entregar; `escanear` en QA |
| [Seguro] En CI de los pilotos no se aplica la lista privada | Medio: un identificador de cliente sin forma técnica podría llegar al release público | Paso local obligatorio antes del tag; opción A2 (secreto) a decisión del dueño |
| [Seguro] El job `publish` de Equipo-Dev concatena el pie sin revalidar | Bajo | El pie es texto fijo delimitado; test estático del workflow |
| [Probable] Desincronización de la regla condensada en copilot y cursor respecto a la referencia | Medio | Test de distribución que comprueba las frases clave en las plantillas |
| [Seguro] TÊTE 360 depende de la versión del submódulo | Medio | Orden de entrega fijo; T5 falla si el skill no está en el ZIP |
| [Especulando] Los agentes omiten ejecutar el validador cuando redactan sin el comando | Medio | Regla en `dev-rules` y reglas globales con procedimiento obligatorio; métrica de primer intento registrada en H8 |
| [Seguro] La activación de `bloqueoCi` no es verificable criptográficamente | Bajo | Compuerta documental + prohibición a agentes + workflow del cliente solo con autorización del dueño |
| [Seguro] Releases anteriores (v0.9.1, v0.11.0) no cambian | Nulo | Fuera de alcance; la política de retención los depurará |

Consecuencias positivas: una única implementación sirve a 6 plataformas, a TÊTE 360 y a los clientes; cero dependencias; las reglas medibles dejan de depender del criterio del agente. Negativas: un archivo de nota por versión en cada repo piloto; mantenimiento de heurísticas léxicas; un paso local adicional antes de cada tag.

## Registro de aprobación

El dueño aprobó el 2026-12-07 ("Sí, apruebo"):
1. El ADR y el orden de entrega (Equipo-Dev 0.10.0 → TÊTE 360 0.12.0).
2. Las decisiones delegadas P5 a P14, A1 y A2.
3. La creación de `Proyectos/TETE360/` (hecha). La línea `Proyecto en memoria:` en el `CLAUDE.md` de TÊTE 360 queda asignada a `backend-dev` (T7).
4. No se crea ningún secreto nuevo (A2 desactivada salvo decisión expresa).

Siguiente paso: `backend-dev`, entrega 1 (Equipo-Dev v0.10.0).

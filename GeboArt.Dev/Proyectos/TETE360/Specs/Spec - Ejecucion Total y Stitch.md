---
tags: [TETE360, spec]
proyecto: TETE360
estado: aprobada
fecha: 2026-12-14
---

# Spec — Ejecución Total (`--total`) y Bocetos con Google Stitch

Proyecto: [[TETE360]]

## Decisiones tomadas por el dueño (aprobadas)

- **A1 (Invocación y triage):** Se añade el parámetro `--total` aplicable a `/origen`, `/respira`, `/dev`, `/feature`, `/devfix`, `/seo` y `/trend-hunter`. Se mantiene el triage selectivo (`Necesito: ✅ / No necesito: ❌`): solo se convoca a los miembros necesarios y se puede sumar uno en mitad del flujo dejando el motivo (`➕ Incorporado: <rol>: <motivo>`).
- **A2 (Gobernanza Nivel 3):** Nivel 3 sigue siendo la única pausa bloqueante: pauta con dinero real (`> $0`), despliegue a producción, operaciones destructivas (borrado de datos, `rm`, `drop table`, migraciones destructivas), `commit` y `push`. El equipo deja esas acciones preparadas y documentadas en `Pendientes.md` para la firma del dueño. Todo lo demás se resuelve sin pausa.
- **A3 (Mecanismo de consenso y decisión):** Los roles afectados dan su posición → el ORQUESTADOR (`operations-director`, o el orquestador raíz en Equipo-Dev standalone) decide → la IA PRINCIPAL (el modelo raíz de la sesión del harness que despacha los subagentes) valida esa decisión y la confirma u objeta.
- **A4 (Google Stitch MCP):** `ux-designer` ofrece y usa Stitch para bocetos y pantallas; `frontend-dev` usa esos bocetos solo como referencia visual y los adapta al stack del proyecto. La oferta se hace una vez por proyecto, solo si la feature tiene interfaz y Stitch no está conectado. La respuesta queda guardada en `<vault>/GeboArt.Dev/Proyectos/<proyecto>/UX/Preferencias-Diseno.md`.

## Gobernanza de ejecución

- El hilo raíz opera exclusivamente como orquestador; las ediciones técnicas las ejecutan subagentes especializados (`architect`, `backend-dev`, `qa-engineer`, `code-reviewer`).
- El working tree actual contiene cambios previos del usuario sin commitear; se edita sumando sin revertir ni ejecutar `git add`, `commit` ni `push`, ni en el repo raíz ni en el submódulo `packages/equipo-dev`.
- Memoria en `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/TETE360/` con índice `TETE360.md`.

---

## B. Cambios en TETE360 (raíz)

### B1. Nueva skill `src/marketing/skills/ejecucion-total/SKILL.md`
- **Frontmatter:**
  - `name: ejecucion-total`
  - `description: "Protocolo del parámetro --total: ejecución completa de una solicitud sin pausas de aprobación; las decisiones se resuelven por consenso (roles afectados → operations-director → validación de la IA principal) y Nivel 3 sigue bloqueante. Se carga cuando cualquier comando incluye --total."`
- **Secciones obligatorias:**
  1. **Sintaxis:** Comandos admitidos: `/origen --total [--no-respira] <cliente>: <solicitud>`, `/respira --total`, `/dev --total`, `/feature --total`, `/devfix --total`, `/seo --total` y `/trend-hunter --total`. También al retomar: `continuemos con X --total`. El flag no distingue mayúsculas, puede ir en cualquier posición y se extrae de la descripción neta. `--total` tiene prioridad sobre `--no-pause` y `--auto-approve`.
  2. **Ficha de despacho:** Incluye la línea `⏸️ GOBERNANZA: Nivel 1 autónomo + Protocolo de Decisión; Nivel 3 bloqueante`, más la cabecera `Modo: Total / Consenso (aprobaciones sustituidas por Protocolo de Decisión; Nivel 3 sigue bloqueante)`.
  3. **Delegación adaptativa:**
     - Caso A: con subagentes (`invoke_subagent` / `Agent`).
     - Caso B: monohilo, con banners simétricos `🤖 [ROL ACTIVO: <rol>] ➔ ...` y `🏁 [ROL COMPLETADO: <rol>] ➔ ...` y Context-Folding (síntesis de 15 a 25 líneas en el chat).
  4. **Semántica:**
     - Se mantiene el triage `Necesito:` / `No necesito:`. Si una tarea o decisión lo requiere, se puede sumar un rol en mitad del flujo con `➕ Incorporado: <rol>: <motivo>`.
     - No hay pausas humanas de aprobación intermedia.
     - Se encadenan todos los flujos necesarios hasta su Definition of Done (por ejemplo `/dev` y luego `/seo`).
     - Una etapa que requiere datos reales posteriores al lanzamiento o una acción Nivel 3 queda preparada en `Pendientes.md`, y se continúa con todo lo que no dependa de ella.
  5. **Clasificación de decisiones:**
     - (A) Operativa, técnica o creativa → Protocolo de Decisión.
     - (B) Nivel 3 → No se decide por consenso: se deja preparada con recomendación en `Pendientes.md`.
     - (C) Insumo externo (credenciales, accesos, datos del cliente ausentes en memoria, validaciones legales) → Se registra en `Pendientes.md` y se continúa con el resto.
  6. **Protocolo de Decisión (5 pasos):**
     - **Paso 1 — Escucha:** De 1 a 3 roles afectados dan su posición en un bloque fijo de máximo 8 líneas: opción, justificación citando memoria del proyecto (Spec, ADR, `design-system/<proyecto>/MASTER.md`, `Decisiones/`, `Aprendizajes/`), riesgo y reversibilidad. Si el rol ya dejó su recomendación en su artefacto, se reutiliza sin re-invocar innecesariamente. Las decisiones del mismo paso se agrupan en una sola ronda.
     - **Paso 2 — Propuesta:** `operations-director` decide. En Equipo-Dev standalone, sin `operations-director`, el orquestador raíz asume este paso.
     - **Paso 3 — Validación de la IA principal:** El modelo raíz del harness valida la propuesta contra un checklist de 5 criterios:
       1. Coherencia con la memoria del proyecto.
       2. No cruza Nivel 3 ni salvaguardas inviolables.
       3. Es la opción más reversible o de menor costo de cambio.
       4. Costo `$0` o dentro del presupuesto aprobado.
       5. Cumplimiento de seguridad, privacidad y políticas publicitarias.
       El resultado es `CONFIRMADA` u `OBJETADA`, con motivo explícito.
     - **Paso 4 — Conciliación:** Una sola ronda devolviendo la objeción al orquestador. Si persiste el desacuerdo, se adopta la opción más reversible que cumpla la memoria y se marca `"Revisable por el dueño"`.
     - **Paso 5 — Registro:** Archivo `<vault>/GeboArt.Dev/Proyectos/<proyecto>/Decisiones/Acta de Consenso - <slug>.md`, con frontmatter `tags: [<proyecto>, decision, consenso]` y enlace `[[<proyecto>]]`. Cada decisión es una sección `D-n` con: contexto, opciones, posiciones por rol, propuesta del orquestador, validación de la IA principal, decisión final, reversibilidad y artefactos afectados. Además, se añade una sección `"Decisiones por consenso"` en la Spec, UX o ADR afectados con enlace a `D-n`.
  7. **Salvaguardas inviolables:**
     - Sin `commit` ni `push` sin autorización explícita del dueño.
     - Sin comandos destructivos, sin gasto real (`> $0`) y sin despliegue a producción.
     - QA / Code Review con máximo 3 vueltas; si persisten rechazos/bloqueantes, se detiene esa rama y se informa al dueño.
     - Los rechazos de `qa-director` por brand safety o políticas publicitarias no pueden anularse por consenso.
     - Prohibido inventar datos del cliente (métricas, testimonios, cifras).
     - Los secretos y claves API nunca se escriben en repositorio, vault, chat ni commits.
  8. **Cierre:** Archivo `<vault>/GeboArt.Dev/Proyectos/<proyecto>/Informe - Ejecucion Total - <slug>.md` con: resumen, flujos ejecutados, artefactos producidos, tabla de decisiones `D-n` (decisión, propuso, validación, reversible), pendientes de firma Nivel 3, insumos externos y riesgos. Si quedó una oferta Stitch pendiente, se incluye aquí una sola vez.

### B2. `src/marketing/skills/origen/SKILL.md`
- Añadir las 2 líneas de sintaxis `--total` (`/origen --total <cliente/proyecto>: ...` y `/origen --total --no-respira <cliente/proyecto>: ...`).
- Añadir sección `### Parámetro \`--total\`` que carga `ejecucion-total`: sin `--no-respira`, ejecuta el ciclo RESPIRA completo con consenso; con `--no-respira`, ejecuta triage y los flujos directos hasta terminar.
- Preservar íntegro el texto existente (los tests verifican `--no-respira` y cadenas actuales).

### B3. `src/marketing/skills/respira/SKILL.md`
- Añadir `--total` a la sintaxis.
- En Etapa P, el plan se aprueba por consenso salvo la asignación de dinero real (`> $0`), que queda en `Pendientes.md`.
- La Etapa I avanza con actividades de `$0` (código, piezas creativas, configuraciones en borrador o pausadas).

### B4. `src/marketing/skills/seo/SKILL.md` y `src/marketing/skills/trend-hunter/SKILL.md`
- Añadir una sección corta para `--total` que referencia `ejecucion-total` y permite completar toda la cadena sin pausas intermedias, manteniendo QA y Brand Safety vinculantes.

### B5. `src/marketing/skills/comandos/SKILL.md` y `src/marketing/skills/marketing-rules/SKILL.md`
- En `comandos/SKILL.md`: añadir fila o sección `Modificador \`--total\`` mencionando `ejecucion-total`.
- En `marketing-rules/SKILL.md`: añadir nueva regla numerada `"Modo Total y Protocolo de Decisión por Consenso"` mencionando `--total` y `ejecucion-total`.

### B6. `src/marketing/agents/operations-director.md`
- Añadir únicamente (conservando los cambios previos del usuario) la sección `"Decisor en Modo Total"` con su papel en el Paso 2 del protocolo y el formato de propuesta.

### B7. Tests `tests/ejecucion-total.test.mjs` y `package.json`
- Crear `tests/ejecucion-total.test.mjs` usando `node:test` + `assert`, y registrarlo en `scripts.test` de `package.json`.
- Verificaciones obligatorias:
  - `ejecucion-total/SKILL.md` contiene `name: ejecucion-total`, `--total`, `Necesito:`, `No necesito:`, `operations-director`, `IA principal`, `Acta de Consenso`, `Pendientes.md`, `Nivel 3`, `ROL ACTIVO`, `ROL COMPLETADO` e `invoke_subagent`.
  - `origen`, `respira`, `seo`, `trend-hunter`, `comandos` y `marketing-rules` contienen `--total` y `ejecucion-total`.
  - `packages/equipo-dev/src/skills/{dev,feature,devfix}/SKILL.md` contienen `--total` y `Modo: Total / Consenso`.
  - `dev` y `feature` contienen `Preferencias-Diseno.md` y `Stitch`.
  - `ux-designer.md` contiene `https://stitch.googleapis.com/mcp`, `X-Goog-Api-Key: TU-CLAVE`, `claude mcp add stitch`, `serverUrl`, `mcp_servers.stitch`, `Bocetos Stitch` y `El código que genera Stitch nunca se copia al proyecto`.
  - `frontend-dev.md` contiene `Stitch` y `referencia visual`.
  - Ningún archivo modificado o creado coincide con `/AIza[0-9A-Za-z-_]{35}/`.

### B8. Versión `0.13.0` y Release Notes
- Actualizar `"version": "0.13.0"` en `package.json`.
- Añadir entrada `## [v0.13.0] - 2026-12-14` en `CHANGELOG.md` siguiendo el formato existente (comercial, metodológico, técnico; ADR 025).
- Actualizar `README.md`: tabla de releases con `v0.13.0` como `Latest Release` y `v0.12.0` como `Previous Release` (retirar fila `v0.11.0`), y actualizar los enlaces de descarga directa (~líneas 551-553) a `v0.13.0`.
- Crear `notas-de-version/v0.13.0.md` con cabecera `Versión 0.13.0` y categorías `🆕 Nuevo` / `✨ Mejorado`, puntos de máximo 120 caracteres, sin términos técnicos prohibidos, validada con `packages/equipo-dev/src/skills/release-notes/scripts/validar-nota.mjs` (copiando flags de `.github/workflows/release.yml` + `--proyecto TETE360`) hasta obtener 0 infracciones.

---

## C. Cambios en el submódulo `packages/equipo-dev/src`

### C1. `agents/ux-designer.md`
- Nueva sección `## Extra opcional: bocetos con Google Stitch (MCP)`:
  - Propósito: agilizar la exploración de layouts y bocetos; NO es código de producción. Incluir frase literal: `"El código que genera Stitch nunca se copia al proyecto"`; el equipo lo adapta al stack del ADR.
  - Detección: herramientas del servidor MCP `stitch` disponibles en la sesión (`generate_screen_from_text`, `list_projects`, `mcp__stitch__*`) y la preferencia en `<vault>/GeboArt.Dev/Proyectos/<proyecto>/UX/Preferencias-Diseno.md` (`stitch: aceptado | rechazado | pendiente`; si falta, cuenta como pendiente; aquí también se guarda el `projectId` de Stitch, que no es secreto).
  - Uso cuando está conectado:
    1. Crear o reutilizar el proyecto Stitch `<proyecto>`.
    2. Un prompt por pantalla clave armado con historia, decisión de layout, tokens de `MASTER.md`, dispositivo (`MOBILE` o `DESKTOP`) y estados; sin datos privados.
    3. Máximo 1 o 2 variantes por pantalla.
    4. Evaluar contra el design system y WCAG 2.1 AA.
    5. Guardar solo referencias (IDs de pantalla y capturas en `<vault>/.../UX/Bocetos/<feature>/`); el código generado nunca se descarga ni se guarda.
  - Si el agente no tiene acceso a las herramientas MCP pero Stitch está disponible para el orquestador, escribe un `"Prompt Pack Stitch"` en el documento UX para que el orquestador lo ejecute y anexe las referencias.
  - Bloque `"Oferta Stitch"` cuando no está conectado: clave API en `https://stitch.withgoogle.com` → Settings → API Keys, guardada SOLO en la configuración MCP de usuario del harness (nunca en repo, vault, chat ni commits), con instrucciones para:
    - **Claude Code:** `claude mcp add stitch --transport http https://stitch.googleapis.com/mcp --header "X-Goog-Api-Key: TU-CLAVE" -s user`
    - **Antigravity:** panel del agente → `…` → MCP Servers → Manage MCP Servers → View raw config → `{"mcpServers":{"stitch":{"serverUrl":"https://stitch.googleapis.com/mcp","headers":{"X-Goog-Api-Key":"TU-CLAVE"}}}}`
    - **Codex:** `~/.codex/config.toml` → `[mcp_servers.stitch]` `url = "https://stitch.googleapis.com/mcp"` `http_headers = { "X-Goog-Api-Key" = "TU-CLAVE" }`
  - En Salida obligatoria: añadir ítem **13. Bocetos Stitch (referencia visual)** (por pantalla: prompt, `projectId`/`screenId`, captura, qué se adopta —layout, jerarquía, ritmo de espaciado, composición—, qué se descarta y mapeo a tokens de `MASTER.md`). En ítem 12 de trazabilidad se añaden los prompts de Stitch. En caso de conflicto, `MASTER.md` y el ADR prevalecen sobre Stitch. Stitch nunca bloquea: sin él se continúa con `ui-ux-pro-max`.
  - Mantener intacta la regla `"{{CMD_TOOL}} SOLO para ejecutar search.py"` y no modificar el frontmatter `tools`.

### C2. `agents/frontend-dev.md`
- Añadir regla: si el documento UX incluye `"Bocetos Stitch"`, usarlos únicamente como referencia visual (layout, jerarquía, espaciado). Prohibido pegar HTML, CSS o JSX exportado de Stitch. Implementar con el stack y librerías autorizadas en el ADR y los tokens de `MASTER.md`. Reportar divergencias si existen.

### C3. `agents/code-reviewer.md`
- Añadir criterio: hallazgo bloqueante si detecta código exportado de Stitch pegado (por ejemplo CDN `cdn.tailwindcss.com` o valores hexadecimales fijos fuera de los tokens del design system).

### C4. `skills/dev/SKILL.md` y `skills/feature/SKILL.md`
- Argumento `[--total | --no-pause | --auto-approve]`.
- En `Modos de Ejecución`: añadir **Modo Total / Consenso** y cabecera `Modo: Total / Consenso (aprobaciones sustituidas por Protocolo de Decisión; Nivel 3 sigue bloqueante)`. Si la skill `ejecucion-total` está disponible (TÊTE 360), cargarla; en standalone, incluir resumen de 6 a 8 líneas (escucha de roles → orquestador → validación de la IA principal; acta en `Decisiones/`; Nivel 3, commit/push y destructivos siguen bloqueantes).
- Sustituir `"adopta supuestos razonables"` en modo total por la aplicación del Protocolo de Decisión.
- En el paso 2, añadir **2.0 Oferta Stitch** (una vez por proyecto y solo si hay interfaz):
  - Lee `Preferencias-Diseno.md` y detecta Stitch.
  - Conectado → pasa `Stitch: disponible` en el prompt de `ux-designer` y, si devuelve un Prompt Pack, el orquestador lo ejecuta.
  - No conectado y `pendiente` en modo supervisado → muestra al dueño la Oferta Stitch con 2 opciones (conectar con el comando de su harness / seguir sin Stitch) y guarda `aceptado` o `rechazado` con fecha en `Preferencias-Diseno.md`.
  - Con `--no-pause` / `--total` → no pregunta, continúa sin bloquear y lo menciona una sola vez en el informe final.
  - `rechazado` → no se vuelve a ofrecer.
  - `aceptado` pero no conectado → recordatorio de una línea.

### C5. `skills/devfix/SKILL.md` y `skills/dev-rules/SKILL.md`
- `devfix/SKILL.md`: aceptar `--total`, aplicar Protocolo de Decisión en decisiones técnicas (por ejemplo, entre causas raíz o parches) y emitir cabecera `Modo: Total / Consenso (...)`.
- `dev-rules/SKILL.md`: añadir sección breve `"Modo Total"` con las salvaguardas inviolables.

### C6. Registro de `ux-designer` en Antigravity y resolución de tokens
- En `scripts/package-tete360.mjs` → `sanitizeAgentBuffer` (y en el flujo equivalente de `scripts/update-plugin-local.mjs` si procesa agentes): eliminar la línea `skills:` del frontmatter para el target Antigravity y asegurar que los tokens `{{...}}` del cuerpo de los agentes (`{{AGENT_GUIDE_FILE}}`, `{{CMD_TOOL}}`, `{{SEARCH_TOOL}}`, `{{UX_SEARCH_LOCATION}}`) queden resueltos. Mantener el target Claude sin cambios.

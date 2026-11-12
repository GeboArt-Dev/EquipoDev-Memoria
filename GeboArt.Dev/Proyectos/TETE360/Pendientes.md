# Pendientes
## 1. `tete360:architect` pasa a un modelo más barato

**Qué lo pone en Opus:** el agente se genera desde un archivo fuente. Allí tiene `model_tier: pro`, y el empaquetador traduce `pro` a Opus, `balanced` a Sonnet y `light` a Haiku. Hoy hay 5 copias activas con Opus, y todas salen de esa fuente. Lo que usa esta sesión es una copia instalada de la versión 0.7.6, aunque la fuente ya va por la 0.7.10.

**Cambios propuestos:**

|#|Archivo|Cambio|
|---|---|---|
|1a|`D:\GeboArt.Dev\TETE360\packages\equipo-dev\src\agents\architect.md`, línea 4|`model_tier: pro` → `model_tier: balanced`|
|1b|`D:\GeboArt.Dev\TETE360\tests\claude-code-compatibility.test.mjs`, línea 137|`'model: opus'` → `'model: sonnet'` (si no, el test del plugin falla)|
|1c|Volver a empaquetar con `npm run package` en TETE360|regenera `dist/…/agents/architect.md` con `model: sonnet`|
|1d|`~/.claude/agents/architect.md`|`model: opus` → `model: sonnet`. Es una copia suelta, idéntica a la del plugin; de ahí sale el `architect` sin prefijo|
|1e|Tú, en Claude Code: `/plugin` y actualizar `tete360`|la copia instalada no se refresca sola|

Con esto el arquitecto pasa de Opus a Sonnet.

Hay otros 5 agentes del plugin en Opus: `code-reviewer`, `product-owner`, `ux-designer`, `operations-director` y `strategy-consultant`. No los toco, porque no salieron en tu `/usage`. `code-reviewer` es el siguiente candidato si quieres bajar más el consumo.

## 2. El plugin `tete360`, solo donde se usa

**Qué carga el plugin en cada sesión:** las descripciones de 17 agentes y 23 skills. Además, al invocarlos carga el cuerpo completo del skill o del agente. El plugin no tiene hooks.

La mayor parte de su 80 % no viene de lo que carga, sino de lo que obliga a hacer. Tu `~/.claude/CLAUDE.md` global exige delegar en subagentes en todos los proyectos. Desactivar el plugin no cambia ese archivo.

**Solo 3 proyectos lo usan:** `CheckIn`, `TETE360` y `kelororiginalclothing.com`, cuyo CLAUDE.md menciona TÊTE, RESPIRA o el vault. Los otros 27 no.

**Te recomiendo la opción B:**

- **A (literal):** crear `.claude/settings.json` con `{"enabledPlugins": {"tete360@tete360-local": false}}` en esos 27 proyectos.
    
- **B (inversa):**
    
    - En `~/.claude/settings.json`, cambiar `"tete360@tete360-local": true` por `false`.
    - Crear `.claude/settings.json` con el valor en `true` solo en los 3 proyectos que lo usan.
    
    Son 4 archivos en vez de 27, y los proyectos nuevos arrancan sin el plugin.
    

Dudosos: `Equipo-Dev`, `AgendyDB`, `AgendySuite` y `harvey` tienen CLAUDE.md, pero no mencionan TÊTE. Con la opción B se quedarían sin el plugin. Dime si alguno lo necesita.
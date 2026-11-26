---
tags: [TETE360, adr]
tipo: adr
proyecto: TETE360
numero: "012"
estado: aprobado-modo-continuo
aprobado_por: "Auto-aprobado en /dev --no-pause (sujeto a revisión CEO)"
fecha: 2026-11-26
semver_objetivo: "0.11.0"
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Fabrica Produccion Audiovisual Fase 3]]"
decisiones_clave:
  companion_tts_cli: "scripts/generate-voiceover.mjs en Node.js ESM puro (0 dependencias npm externas), soporte multi-proveedor (ElevenLabs con timestamps palabra a palabra, OpenAI Audio TTS-1/HD, Google Cloud TTS), modo --dry-run activo por defecto ($0, 0 llamadas de red, audio sintético PCM/WAV válido y subtítulos .srt, .vtt y .json generados a 150 ppm) y compuerta Nivel 3 (--confirm-cost + variables de entorno bajo política Zero-Secrets)"
  companion_render_cli: "scripts/render-video.mjs en Node.js ESM puro (0 binarios empaquetados en .zip, plugin <= 1.2 MB), ensamblaje vertical 1080x1920 (9:16), audio ducking paramétrico (-18 dB durante la voz), subtítulos dinámicos con Safe Zones WCAG 2.1 AA (20% superior e inferior libre) y ejecución desacoplada: local FFmpeg seguro vía spawnSync (shell: false) o exportador declarativo JSON para Shotstack, Creatomate o Remotion"
  contrato_audio_subtitulos: "Contratos tipados VoiceoverGenerationV1 y VideoRenderManifestV1 con validación exhaustiva de CreativeTimelineV1 (schema 1.0.0, duraciones consistentes, safe zones) y generación determinista de .srt, .vtt y .json"
  integracion_ecosistema_respira: "Nuevo skill src/marketing/skills/video-render/SKILL.md (/video-render), actualización de comandos/SKILL.md, content-creator.md, qa-director.md y plantilla templates/respira/10-produccion-render-audiovisual.md articulada en Etapa I (Implementación)"
  empaquetado_v0_11_0: "Registro de scripts en scripts/package-tete360.mjs (3 ZIPs, peso <= 1.2 MB), scripts npm media:tts y media:render, suite determinista tests/creative-factory-phase3.test.mjs (0 llamadas de red, $0) y SemVer 0.11.0"
---

# ADR 012: Fábrica de Producción Audiovisual Automatizada — Fase 3 (`v0.11.0`)

- **Estado**: Aprobado en Modo Continuo (`/dev --no-pause`, sujeto a revisión de la CEO)
- **Fecha**: 2026-11-26
- **Proyecto**: [[TETE360]]
- **Spec de Origen**: [[Spec - Fabrica Produccion Audiovisual Fase 3]]
- **Versión Objetivo**: `v0.11.0` (SemVer MINOR; versión previa verificada: `0.10.1`)
- **Dominio**: Automatización de Posproducción Audiovisual, Síntesis Vocal Multiproveedor (TTS), Ensamblaje Headless de Video Vertical (9:16), Subtítulos Dinámicos Mobile-First (WCAG 2.1 AA), Gobernanza Nivel 3 (`$0` por defecto) y Empaquetado Ultraligero (0 binarios pesados en `.zip`)

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Pre-flight Check en Memoria (`Aprendizajes/Hipotesis-Validadas.md`)
[Seguro] Se ejecutó el Paso 0 de verificación pre-flight en la memoria empresarial. Los aprendizajes históricos vigentes confirman:
1. `[HV-FE-001]`: El mantenimiento de herramientas y utilitarios CLI en Node.js nativo (ESM) con `0` dependencias externas bloqueantes previene bundles pesados, saturación de dependencias transmutables y fallos de portabilidad multiplataforma.
2. `[ADR 010 / ADR 011]`: La estructuración de contratos declarativos versionados (`schema_version: "1.0.0"`) y el desacoplamiento de herramientas de renderizado respecto a binarios del sistema permite ejecutar suites de pruebas 100% deterministas en `$0` sin llamadas de red ni dependencias de compiladores C/C++.
No existen hipótesis invalidadas que contraindiquen esta arquitectura.

### 1.2. Diagnóstico Técnico
[Seguro] Tras las Fases 1 (`v0.9.0`, 208 ángulos creativos) y 2 (`v0.10.0`/`v0.10.1`, deconstrucción forense de video y telemetría de retención), el cuello de botella crítico de TÊTE 360 reside en la **posproducción audiovisual**: los guiones aprobados y los timelines estructurados (`CreativeTimelineV1`) requieren intervención manual externa para sintetizar locuciones, alinear subtítulos palabra a palabra y ensamblar pistas de video con música y audio ducking.  
[Seguro] La inclusión de binarios pesados de terceros (tales como `ffmpeg.exe` o paquetes estáticos de 70+ MB) en el repositorio o en los archivos distribuibles (`dist/tete360.zip`) violaría la restricción no negociable de empaquetado del plugin, cuyo límite estricto es de $\le 1.2\text{ MB}$.  
[Probable] Diseñar una arquitectura desacoplada en dos companion CLIs (`scripts/generate-voiceover.mjs` y `scripts/render-video.mjs`) que operen en modo `--dry-run` por defecto ($0 de coste, 0 peticiones de red) y admitan exportación a manifiestos JSON universales (Shotstack, Creatomate, Remotion) o ejecución local con FFmpeg si está en el PATH, elimina el bloqueo manual garantizando Gobernanza Nivel 3 y portabilidad total.  
[Especulando] La capacidad de pasar de un timeline estructurado a un video vertical 9:16 listo para pauta en menos de 60 segundos reducirá el tiempo de iteración de creativos de 48 horas a menos de 5 minutos por variante.

### 1.3. Historias de Usuario de la Spec Cubiertas
Este ADR cubre el 100% de los requerimientos especificados en [[Spec - Fabrica Produccion Audiovisual Fase 3]]:
- **HU-01**: Ingesta, validación y normalización del contrato canónico `CreativeTimelineV1`.
- **HU-02**: Generador de locución IA (TTS) multi-proveedor con subtítulos sincronizados (`.srt`, `.vtt`, `.json`).
- **HU-03**: Ensamblador y renderizador de video 9:16 con audio ducking (-18 dB) y 0 binarios pesados en `.zip`.
- **HU-04**: Subtítulos dinámicos WCAG 2.1 AA y Safe Zone mobile-first 20% (libre de colisiones con UI de TikTok/Reels).
- **HU-05**: Integración con el ecosistema RESPIRA®, comando `/video-render`, skills y plantilla `10-produccion-render-audiovisual.md`.
- **HU-06**: Suite determinista offline (`tests/creative-factory-phase3.test.mjs`), empaquetado limpio ($\le 1.2\text{ MB}$) y bump a `v0.11.0`.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura de **dos motores CLI desacoplados en Node.js 22 LTS (ESM nativo puro, `0` dependencias npm externas, `0` binarios precompilados empaquetados)**, coordinados por un nuevo skill oficial (`/video-render`) e integrados en la Etapa I (Implementación) de la Metodología RESPIRA®:

1. **Motor de Síntesis Vocal (`scripts/generate-voiceover.mjs` / `npm run media:tts`)**:
   - Ingesta timelines estructurados (`CreativeTimelineV1`) o guiones de texto plano.
   - Arquitectura de adaptadores polimórficos de proveedores (`ElevenLabsAdapter`, `OpenAiAudioAdapter`, `GoogleCloudTtsAdapter`).
   - Modo `--dry-run` por defecto (`$0`, 0 peticiones de red): sintetiza un archivo de audio determinista (cabecera WAV/PCM válida con duración exacta calculada) y genera subtítulos temporizados (`.srt`, `.vtt`, `.json`) a razón de 150 palabras por minuto.
   - Modo real protegido por Gobernanza Nivel 3: exige `--confirm-cost` y presencia de variables de entorno seguras (`ELEVENLABS_API_KEY`, `OPENAI_API_KEY`, `GCP_TTS_API_KEY`).
   - Emite subtítulos sincronizados palabra a palabra cuando el proveedor lo soporte (ElevenLabs timestamps) o calculados por interpolación silábica determinista.

2. **Motor de Ensamblaje y Renderizado (`scripts/render-video.mjs` / `npm run media:render`)**:
   - Ensambla pistas de video vertical 1080×1920 (9:16, 30 fps, H.264 / AAC).
   - Mezcla de audio inteligente con **audio ducking**: aplica filtro de compresión o reducción de -18 dB a la pista musical de fondo durante los intervalos donde la locución está activa (con ataque y desvanecimiento suaves de 200 ms).
   - Generador de subtítulos dinámicos tipo Hormozi respetando **Safe Zones Mobile-First (WCAG 2.1 AA)**: 20% superior libre (Y $\in [0, 384]$), 20% inferior libre (Y $\in [1536, 1920]$), ubicando el texto en la zona central-inferior segura (Y $\in [1100, 1400]$) con ratio de contraste $\ge 4.5:1$.
   - **Estrategia Híbrida de Render (0 Binarios en ZIP)**:
     - Si `ffmpeg` está instalado en el PATH del sistema operativo y no se especifica `--export-format`, genera la orden segura de renderizado local ejecutada mediante `spawnSync(..., { shell: false })` o emite un script ejecutable `.sh` / `.bat`.
     - Si `ffmpeg` no está disponible o se solicita `--export-format <shotstack|creatomate|remotion>`, exporta de inmediato el manifiesto JSON declarativo listo para la API del proveedor seleccionado sin fallar.
     - Modo `--dry-run` por defecto valida la existencia geométrica de assets y coherencia de duraciones sin consumir recursos de renderizado intensivo.

### 2.1. Diagrama de Arquitectura y Flujo de Producción Audiovisual

```mermaid
flowchart TD
    subgraph Entrada ["1. Entrada y Validación de Timeline"]
        TL["CreativeTimelineV1 (JSON / Markdown)\nschema_version: 1.0.0"] --> VAL["scripts/generate-voiceover.mjs\n(Validación y Normalización de Escenas)"]
    end

    subgraph TTS ["2. Generación de Locución y Subtítulos (HU-02)"]
        VAL --> DRY_TTS{"¿--confirm-cost && API_KEY?"}
        DRY_TTS -->|No (Default: dry-run $0)| SYNTH["Generador Sintético Offline\n(WAV PCM Válido + 150 wpm)"]
        DRY_TTS -->|Sí (Gobernanza Nivel 3)| API_TTS["Llamada API Externa\n(ElevenLabs / OpenAI / GCP)"]
        SYNTH & API_TTS --> OUT_AUDIO["Pista de Locución (.mp3 / .wav)"]
        SYNTH & API_TTS --> OUT_SUBS["Subtítulos Sincronizados\n(.srt / .vtt / .json word-level)"]
    end

    subgraph RenderEngine ["3. Ensamblaje y Renderizado 9:16 (HU-03 / HU-04)"]
        OUT_AUDIO & OUT_SUBS --> REN["scripts/render-video.mjs\n(Configuración 1080x1920, 30fps)"]
        BROLL["Clips B-roll / Assets Visuales"] --> REN
        MUSIC["Pista Musical de Fondo"] --> REN
        REN --> DUCK["Filtro Audio Ducking (-18 dB en voz)"]
        REN --> SAFE["Filtro Safe Zones (WCAG 2.1 AA)\n20% Superior y 20% Inferior Libres"]
        DUCK & SAFE --> DISPATCH{"¿ffmpeg en PATH y modo local?"}
        DISPATCH -->|ffmpeg disponible| CLI_EXEC["spawnSync(['ffmpeg', ...], shell: false)\n-> Video Final MP4"]
        DISPATCH -->|ffmpeg ausente o --export-format| DECL_SPEC["Exportador Declarativo JSON\n(Shotstack / Creatomate / Remotion)"]
    end

    subgraph RESPIRA ["4. Entrega e Integración RESPIRA (HU-05)"]
        CLI_EXEC & DECL_SPEC --> REP["templates/respira/10-produccion-render-audiovisual.md\n-> Cuentas/<cliente>/Media/"]
        REP --> QA["Certificado Doble QA (qa-director + qa-engineer)"]
    end
```

### 2.2. Inventario Exacto de Archivos a CREAR (5 archivos)

| # | Ruta Relativa | Responsabilidad Exacta |
|---|---|---|
| 1 | `scripts/generate-voiceover.mjs` | Companion CLI en Node.js ESM puro para síntesis vocal multiproveedor (`--input`, `--provider`, `--voice`, `--dry-run`, `--confirm-cost`, `--out-dir`, `--json`). Genera audio (`.mp3`/`.wav`) y subtítulos sincronizados (`.srt`, `.vtt`, `.json`) con cálculo determinista en `$0` por defecto y protección Zero-Secrets. |
| 2 | `scripts/render-video.mjs` | Companion CLI en Node.js ESM puro para ensamblaje 9:16 vertical (`--timeline`, `--voiceover`, `--subtitles`, `--music`, `--output`, `--export-format`, `--dry-run`, `--confirm-cost`). Implementa audio ducking (-18 dB), safe zones mobile-first (20%), ejecución segura de FFmpeg local vía `spawnSync` (`shell: false`) y exportación declarativa para Shotstack, Creatomate y Remotion. |
| 3 | `src/marketing/skills/video-render/SKILL.md` | Skill operativa `/video-render` para el ecosistema TÊTE 360 y orquestación del flujo audiovisual desde el chat/CLI con soporte para modos dry-run y Nivel 3. |
| 4 | `templates/respira/10-produccion-render-audiovisual.md` | Plantilla canónica de entrega de producción audiovisual y certificación de render en la Etapa I (Implementación), con frontmatter auditable y métricas de safe zones y costos. |
| 5 | `tests/creative-factory-phase3.test.mjs` | Suite offline determinista (100% $0, 0 llamadas de red) para validar validación de `CreativeTimelineV1`, síntesis dry-run, subtítulos, comandos FFmpeg sin shell, exportadores declarativos, cálculo geométrico de safe zones y verificación de tamaño del paquete distribuible. |

### 2.3. Inventario Exacto de Archivos a MODIFICAR (8 archivos)

| # | Ruta Relativa | Modificación Requerida |
|---|---|---|
| 1 | `src/marketing/skills/comandos/SKILL.md` | Registrar formalmente el comando `/video-render` en la matriz de comandos de TÊTE 360, especificando rol líder (`content-creator`), entregable y compuerta N3. |
| 2 | `src/marketing/agents/content-creator.md` | Incorporar la competencia de posproducción audiovisual automatizada, uso de `npm run media:tts` y `npm run media:render`, validación de safe zones y respeto de compuerta N3. |
| 3 | `src/marketing/agents/qa-director.md` | Añadir el checklist de aseguramiento de calidad audiovisual: verificación de ratio de contraste WCAG 2.1 AA ($\ge 4.5:1$), respeto del 20% de safe zones, inteligibilidad de audio ducking (-18 dB) y auditoría de costos. |
| 4 | `scripts/package-tete360.mjs` | Agregar `'generate-voiceover.mjs'` y `'render-video.mjs'` a la lista blanca de scripts empaquetados en `dist/` para los 3 ZIPs oficiales (`tete360.zip`, `tete360-claude.zip`, `tete360-codex.zip`), verificando tamaño $\le 1.2\text{ MB}$. |
| 5 | `package.json` | Actualizar versión a `"0.11.0"`, agregar scripts `"media:tts": "node scripts/generate-voiceover.mjs"`, `"media:render": "node scripts/render-video.mjs"` y registrar `tests/creative-factory-phase3.test.mjs` en el script `"test"`. |
| 6 | `README.md` | Actualizar badges y versión a `v0.11.0`, documentar los comandos de la Fábrica de Producción Audiovisual (`media:tts`, `media:render`), requisitos opcionales de FFmpeg y exportadores cloud. |
| 7 | `CHANGELOG.md` | Registrar entrada detallada para la versión `[v0.11.0]` cubriendo las nuevas capacidades de la Fábrica Audiovisual Automatizada (Fase 3). |
| 8 | `<vault>/GeboArt.Dev/Proyectos/TETE360/TETE360.md` | Enlazar `ADR 012` en la tabla de decisiones de arquitectura de la memoria central del proyecto. |

---

## 3. Decisión de Stack Visual, UI y Especificaciones Mobile-First

[Seguro] La solución no incorpora una interfaz de usuario pesada basada en navegador ni editores WYSIWYG en cliente. Opera mediante companion CLIs ligeros y Markdown auditable en Obsidian. No obstante, dado que genera activos audiovisuales visuales destinados a plataformas móviles (Instagram Reels, TikTok, YouTube Shorts), se establecen formalmente las **reglas de diseño visual, accesibilidad y geometría de renderizado**:

### 3.1. Geometría del Lienzo y Safe Zones Mobile-First (WCAG 2.1 AA)
Para un lienzo estándar de **1080×1920 píxeles (aspect ratio 9:16 vertical)**:
- **Margen Superior No Apto (20%)**: $Y \in [0, 384\text{ px}]$. Reservado para cabeceras de app, selector de audio, barra de búsqueda y barra de estado del SO. Queda terminantemente prohibido ubicar subtítulos o información crítica en esta franja.
- **Margen Inferior No Apto (20%)**: $Y \in [1536, 1920\text{ px}]$. Reservado para nombre de usuario, copy de pie, botones de engagement (like, comment, share) y barra de scrubber. Prohibido ubicar llamadas a la acción (CTA) o subtítulos principales en esta franja.
- **Zona Central Segura de Contenido**: $Y \in [384, 1536\text{ px}]$ ($60\%$ de la pantalla).
- **Franja Canónica de Subtítulos Dinámicos**: $Y \in [1150, 1380\text{ px}]$ (centro-inferior seguro), garantizando visibilidad inmediata sin obstruir el rostro del orador ni los botones interactivos de la plataforma nativa.

### 3.2. Estilo y Tipografía de Subtítulos Dinámicos (Estilo Hormozi)
- **Tipografía**: Fuentes sans-serif estándar del sistema (`Arial`, `DejaVu Sans`, `Montserrat`, `Inter`), formato `UPPERCASE` bold.
- **Tamaño de Fuente**: 48 a 60 pt a escala 1080p.
- **Ratio de Contraste WCAG 2.1 AA**: Mínimo $4.5:1$ garantizado:
  - Color de texto primario: Blanco puro (`#FFFFFF`) o Amarillo de alta luminancia (`#FFE600`).
  - Contorno / Borde de protección: Negro puro (`#000000`) con grosor de trazo de 4 a 6 px o recuadro de fondo semitransparente con opacidad $\ge 85\%$ (`#1A1A1A`).
- **Paginación / Ritmo**: Máximo de 3 a 5 palabras por bloque en pantalla para evitar saturación visual y permitir lectura ágil en reproducciones en bucle.

### 3.3. Dinámica de Mezcla de Audio y Ducking
- **Pista Principal (Locución)**: Normalizada a -14 LUFS con limitador de picos a -1.0 dBTP.
- **Pista Secundaria (Música de Fondo)**: Nivel base en -24 dBFS; durante los intervalos donde la locución está presente, se aplica un ducking automático atenuando la música a -36 dBFS (reducción de -18 dB relativo a la voz), con ataque de 150 ms y liberación (*release*) de 300 ms para evitar bombeos acústicos perceptibles.

---

## 4. Alternativas Descartadas

### 4.1. Empaquetar Binarios de FFmpeg / FFprobe en el Repositorio o ZIP
- **Motivo de Descarte**: [Seguro] Un binario compilado de FFmpeg para Windows o Linux añade entre 60 y 85 MB por plataforma. Empaquetarlo en `dist/tete360.zip` violaría inmediatamente la restricción arquitectónica de $\le 1.2\text{ MB}$, saturaría repositorios Git y rompería la portabilidad en entornos restringidos. La arquitectura delega el render local al FFmpeg preinstalado del sistema o exporta manifiestos JSON declarativos para renderizadores en la nube.

### 4.2. Ejecutar Llamadas Directas a APIs de TTS de Pago en Tests o Invocaciones Sin Confirmación
- **Motivo de Descarte**: [Seguro] Viola la directriz de Gobernanza Nivel 3 y el anti-patrón `AP-ARC-04`. Cualquier consumo de APIs de ElevenLabs u OpenAI tiene un coste $> $0. El modo `--dry-run` activo por defecto garantiza que la suite de pruebas y las ejecuciones exploratorias operen siempre a coste $0.00 USD mediante síntesis sintética determinista.

### 4.3. Implementar un Editor de Video Gráfico WYSIWYG en Navegador (Canvas / WebGL)
- **Motivo de Descarte**: [Seguro] Excede innecesariamente la complejidad del proyecto y requeriría dependencias masivas de frontend (React, PixiJS, etc.) que contradicen la filosofía headless de TÊTE 360 y la directriz `[HV-FE-001]`. La producción audiovisual se orquesta de forma declarativa mediante especificaciones estructuradas.

### 4.4. Integrar Modelos Generativos de Video Text-to-Video (Sora, Runway, Pika, Kling) en Fase 3
- **Motivo de Descarte**: [Seguro] Estas tecnologías presentan latencias superiores a 3 minutos por clip, costes por render prohibitivos ($0.50 a $2.00 por iteración) y nula determinabilidad de sincronización temporal con locución. Fase 3 se enfoca en el ensamblaje ágil de clips pregrabados, B-rolls y animaciones tipográficas sobre locución profesional.

---

## 5. Contratos Técnicos de API, CLI y Esquemas de Datos

### 5.1. Script 1: `scripts/generate-voiceover.mjs` (`npm run media:tts`)

#### Invocación CLI:
```text
node scripts/generate-voiceover.mjs --input <timeline.json|guion.txt> [--provider <elevenlabs|openai|gcp>] [--voice <id|name>] [--dry-run] [--confirm-cost] [--out-dir <ruta>] [--json] [--help]
```
- **Valores Predeterminados**:
  - `--provider elevenlabs`
  - `--voice default`
  - `--dry-run true` (por defecto activo; requiere `--confirm-cost` explícito para llamadas reales)
  - `--out-dir ./dist/media/voiceover`
- **Exports ESM Requeridos**:
  `VoiceoverGenerationError`, `validateTimelinePayload(data)`, `generateSyntheticAudio(scenes, opts)`, `synthesizeElevenLabs(scenes, opts)`, `synthesizeOpenAi(scenes, opts)`, `synthesizeGoogleCloud(scenes, opts)`, `buildSrtSubtitles(timedWordsOrScenes)`, `buildVttSubtitles(timedWordsOrScenes)`, `generateVoiceover(options)`, `parseVoiceoverCliArgs(argv)`.

#### Contrato JSON-Schema `VoiceoverGenerationV1` (`exit 0`):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "VoiceoverGenerationV1",
  "type": "object",
  "required": [
    "schema_version",
    "status",
    "provider",
    "voice_id",
    "governance",
    "audio",
    "subtitles",
    "scenes"
  ],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "status": { "type": "string", "enum": ["success", "simulated_dry_run"] },
    "provider": { "type": "string", "enum": ["elevenlabs", "openai", "gcp", "synthetic"] },
    "voice_id": { "type": "string" },
    "governance": {
      "type": "object",
      "required": ["dry_run", "confirm_cost", "cost_usd", "characters_processed", "network_calls"],
      "properties": {
        "dry_run": { "type": "boolean" },
        "confirm_cost": { "type": "boolean" },
        "cost_usd": { "type": "number", "minimum": 0 },
        "characters_processed": { "type": "integer", "minimum": 0 },
        "network_calls": { "type": "integer", "minimum": 0 }
      }
    },
    "audio": {
      "type": "object",
      "required": ["file_path", "format", "duration_sec", "sample_rate_hz", "channels", "size_bytes"],
      "properties": {
        "file_path": { "type": "string" },
        "format": { "type": "string", "enum": ["mp3", "wav"] },
        "duration_sec": { "type": "number", "minimum": 0 },
        "sample_rate_hz": { "type": "integer", "minimum": 8000 },
        "channels": { "type": "integer", "minimum": 1, "maximum": 2 },
        "size_bytes": { "type": "integer", "minimum": 0 }
      }
    },
    "subtitles": {
      "type": "object",
      "required": ["srt_file", "vtt_file", "json_file", "total_cues", "word_level_available"],
      "properties": {
        "srt_file": { "type": "string" },
        "vtt_file": { "type": "string" },
        "json_file": { "type": "string" },
        "total_cues": { "type": "integer", "minimum": 1 },
        "word_level_available": { "type": "boolean" }
      }
    },
    "scenes": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["scene_index", "start_sec", "end_sec", "text", "duration_sec"],
        "properties": {
          "scene_index": { "type": "integer" },
          "start_sec": { "type": "number" },
          "end_sec": { "type": "number" },
          "text": { "type": "string" },
          "duration_sec": { "type": "number" }
        }
      }
    }
  }
}
```

#### Contrato JSON de Error Estructurado (`exit 1`):
```json
{
  "status": "error",
  "error": {
    "code": "MISSING_API_KEY",
    "message": "La variable de entorno 'ELEVENLABS_API_KEY' es requerida para síntesis en vivo con --confirm-cost.",
    "field": "provider",
    "provider": "elevenlabs"
  }
}
```
Códigos de error tipados obligatorios: `INVALID_INPUT_FILE`, `TIMELINE_VALIDATION_ERROR`, `UNSUPPORTED_PROVIDER`, `MISSING_API_KEY`, `UNAUTHORIZED_COST`, `NETWORK_SYNTHESIS_FAILED`, `FILE_WRITE_ERROR`.

---

### 5.2. Script 2: `scripts/render-video.mjs` (`npm run media:render`)

#### Invocación CLI:
```text
node scripts/render-video.mjs --timeline <ruta.json> [--voiceover <ruta.mp3|wav>] [--subtitles <ruta.srt|json>] [--music <ruta.mp3>] [--output <ruta.mp4>] [--export-format <ffmpeg|shotstack|creatomate|remotion>] [--dry-run] [--confirm-cost] [--json] [--help]
```
- **Valores Predeterminados**:
  - `--export-format ffmpeg` (si `ffmpeg` está en PATH) o autoselección declarativa
  - `--dry-run true` (valida assets y construye el comando/manifiesto a coste $0)
  - `--output ./dist/media/render/output_9_16.mp4`
- **Exports ESM Requeridos**:
  `VideoRenderError`, `detectFfmpegAvailability()`, `computeSafeZones(width, height)`, `buildFfmpegRenderCommand(config)`, `buildShotstackManifest(config)`, `buildCreatomateManifest(config)`, `buildRemotionManifest(config)`, `executeLocalRender(command)`, `renderVideo(options)`, `parseRenderCliArgs(argv)`.

#### Contrato JSON-Schema `VideoRenderManifestV1` (`exit 0`):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "VideoRenderManifestV1",
  "type": "object",
  "required": [
    "schema_version",
    "status",
    "render_target",
    "resolution",
    "audio_mixing",
    "safe_zones",
    "execution",
    "output"
  ],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "status": { "type": "string", "enum": ["success", "manifest_exported", "dry_run_validated"] },
    "render_target": { "type": "string", "enum": ["ffmpeg_local", "shotstack", "creatomate", "remotion"] },
    "resolution": {
      "type": "object",
      "required": ["width", "height", "aspect_ratio", "fps"],
      "properties": {
        "width": { "type": "integer", "const": 1080 },
        "height": { "type": "integer", "const": 1920 },
        "aspect_ratio": { "type": "string", "const": "9:16" },
        "fps": { "type": "integer", "const": 30 }
      }
    },
    "audio_mixing": {
      "type": "object",
      "required": ["ducking_enabled", "voice_level_lufs", "music_ducking_db", "attack_ms", "release_ms"],
      "properties": {
        "ducking_enabled": { "type": "boolean" },
        "voice_level_lufs": { "type": "number" },
        "music_ducking_db": { "type": "number", "const": -18 },
        "attack_ms": { "type": "integer" },
        "release_ms": { "type": "integer" }
      }
    },
    "safe_zones": {
      "type": "object",
      "required": ["top_unusable_px", "bottom_unusable_px", "subtitles_band_y", "wcag_contrast_ratio"],
      "properties": {
        "top_unusable_px": { "type": "integer", "const": 384 },
        "bottom_unusable_px": { "type": "integer", "const": 384 },
        "subtitles_band_y": {
          "type": "object",
          "required": ["min_y", "max_y"],
          "properties": {
            "min_y": { "type": "integer", "minimum": 384 },
            "max_y": { "type": "integer", "maximum": 1536 }
          }
        },
        "wcag_contrast_ratio": { "type": "number", "minimum": 4.5 }
      }
    },
    "execution": {
      "type": "object",
      "required": ["dry_run", "ffmpeg_available", "command_preview", "manifest_file"],
      "properties": {
        "dry_run": { "type": "boolean" },
        "ffmpeg_available": { "type": "boolean" },
        "command_preview": { "type": ["string", "null"] },
        "manifest_file": { "type": ["string", "null"] }
      }
    },
    "output": {
      "type": "object",
      "required": ["target_file", "exists_on_disk"],
      "properties": {
        "target_file": { "type": "string" },
        "exists_on_disk": { "type": "boolean" }
      }
    }
  }
}
```

#### Contrato JSON de Error de Render (`exit 1`):
```json
{
  "status": "error",
  "error": {
    "code": "MISSING_ASSET",
    "message": "El archivo de locución especificado en '--voiceover' no existe en disco.",
    "field": "--voiceover",
    "path": "./dist/media/voiceover/audio.mp3"
  }
}
```
Códigos de error tipados obligatorios: `MISSING_TIMELINE`, `INVALID_TIMELINE_SCHEMA`, `MISSING_ASSET`, `UNSUPPORTED_TARGET`, `FFMPEG_EXECUTION_ERROR`, `MANIFEST_GENERATION_ERROR`.

---

## 6. Seguridad, Blindaje Anti-Inyección y Gobernanza Nivel 3

1. **Anti-Command Injection (OWASP A03)**:
   - Toda invocación de FFmpeg o binarios del sistema debe ejecutarse **exclusivamente** mediante `spawnSync('ffmpeg', argsArray, { shell: false })`.
   - Queda terminantemente prohibido el uso de `exec`, `execSync` o la concatenación directa de rutas de archivos en cadenas de terminal con `shell: true`.
2. **Política Zero-Secrets Estricta**:
   - Las claves de API (`ELEVENLABS_API_KEY`, `OPENAI_API_KEY`, `GCP_TTS_API_KEY`) deben leerse exclusivamente de `process.env`.
   - Jamás se deben escribir secretos en archivos de texto, commits, parámetros CLI persistidos en disco o salidas de consola (`stdout`/`stderr`).
   - Las excepciones de red deben sanitizar encabezados HTTP de autorización antes de emitir trazas de depuración. Verificado por `npm run security:scan` (0 hallazgos).
3. **Gobernanza Nivel 3 (Compuertas Financieras)**:
   - Cualquier acción que implique llamadas a servicios externos con coste $> $0 exige la presencia explícita del parámetro `--confirm-cost`. Sin este parámetro, el sistema ejecuta de forma forzada el modo `--dry-run` a coste $0.00 USD.
4. **Prohibición de Rutas Absolutas Fijas de Windows (`AP-ARC-01`)**:
   - Todo código, contrato y plantilla debe referenciar rutas relativas o variables contextuales (`<vault>/GeboArt.Dev/...`). Queda estrictamente prohibido codificar letras de unidad (`C:\`, `D:\`) en el código fuente.
5. **Anti-Path Traversal**:
   - Se valida que las rutas de entrada y salida permanezcan dentro de los límites del proyecto o del workspace permitido utilizando `path.resolve` y validación de prefijo de directorio.

---

## 7. Plan de Implementación Atómico por Roles

### Tareas Asignadas a `backend-dev` (Orden Secuencial Estricto)
- [ ] **Tarea 1 (`scripts/generate-voiceover.mjs`)**: Implementar el CLI companion de locución con validación de `CreativeTimelineV1`, adaptadores para ElevenLabs, OpenAI Audio y GCP, modo `--dry-run` determinista ($0, cabecera WAV válida, subtítulos `.srt`/`.vtt`/`.json` a 150 wpm), compuerta Nivel 3 (`--confirm-cost`), Zero-Secrets y exportación de funciones ESM.
- [ ] **Tarea 2 (`scripts/render-video.mjs`)**: Implementar el CLI companion de renderizado con resolución 1080×1920 (9:16), cálculo de safe zones mobile-first (20%), filtro FFmpeg de audio ducking (-18 dB), ejecución segura vía `spawnSync(..., { shell: false })`, exportadores declarativos para Shotstack, Creatomate y Remotion, y modo `--dry-run` con validación de assets.
- [ ] **Tarea 3 (Skill e Integración CLI)**: Crear `src/marketing/skills/video-render/SKILL.md` documentando la invocación de `/video-render`, y actualizar `src/marketing/skills/comandos/SKILL.md` registrando el comando en la matriz oficial.
- [ ] **Tarea 4 (Agentes y Plantilla RESPIRA®)**: Actualizar `src/marketing/agents/content-creator.md` y `src/marketing/agents/qa-director.md` con las competencias de posproducción audiovisual, y crear la plantilla canónica `templates/respira/10-produccion-render-audiovisual.md`.
- [ ] **Tarea 5 (Empaquetado, Scripts y Versión `v0.11.0`)**: Registrar ambos scripts en `scripts/package-tete360.mjs` (manteniendo el `.zip` en $\le 1.2\text{ MB}$ sin binarios pesados); añadir `"media:tts"`, `"media:render"` y actualizar versión a `"0.11.0"` en `package.json`; actualizar `README.md` y `CHANGELOG.md`.
- [ ] **Tarea 6 (Suite de Pruebas Offline Determinista)**: Crear `tests/creative-factory-phase3.test.mjs` (100% offline, $0, 0 llamadas de red) probando validación de timelines, síntesis dry-run, subtítulos SRT/VTT, comandos FFmpeg sin shell, exportadores declarativos, safe zones y verificación de tamaño de los 3 paquetes zip. Registrar el test en `npm test`.

### Tareas Asignadas a `frontend-dev`
- *No aplica interfaz web en esta fase (arquitectura 100% CLI y Markdown).*

### Tareas Asignadas a `qa-engineer`
- [ ] **Tarea 7 (Verificación de Pruebas y Seguridad)**: Ejecutar `npm test` verificando que las 20 suites pasen en verde al 100% sin llamadas de red y a coste $0. Ejecutar `npm run security:scan` garantizando 0 hallazgos.
- [ ] **Tarea 8 (Auditoría de Empaquetado y Safe Zones)**: Ejecutar `npm run package` y auditar que los 3 archivos ZIP pesen $\le 1.2\text{ MB}$ con 0 binarios ejecutables incrustados. Verificar geométricamente que los subtítulos respeten la zona libre del 20% superior e inferior con contraste $\ge 4.5:1$.

### Tareas Asignadas a `code-reviewer`
- [ ] **Tarea 9 (Revisión Final de Código)**: Auditar el estricto cumplimiento de `spawnSync` con `shell: false`, Zero-Secrets en `process.env`, compuerta de Gobernanza Nivel 3, sincronización SemVer `0.11.0` y ausencia de rutas absolutas Windows.

---

## 8. Riesgos, Consecuencias y Mitigaciones

| Riesgo Técnico Identificado | Certeza | Impacto | Mitigación Arquitectónica |
|---|---|---|---|
| **Ausencia de `ffmpeg` en el entorno local del usuario o servidor CI/CD** | `[Seguro]` | Medio | `render-video.mjs` detecta la disponibilidad en PATH; si no existe, conmuta automáticamente a modo exportador declarativo JSON (Shotstack, Creatomate o Remotion) o genera un script ejecutable `.sh`/`.bat` sin fallar. |
| **Consumo accidental de saldo en APIs de pago (ElevenLabs / OpenAI)** | `[Probable]` | Alto | El flag `--dry-run` es `true` por defecto; cualquier ejecución con `--confirm-cost` sin la clave de API aborta inmediatamente antes de procesar nada, garantizando $0 en tests y demos. |
| **Inyección de comandos mediante nombres de archivo de video o texto malicioso** | `[Seguro]` | Crítico | Se prohibe el uso de shells intermedias (`shell: false`); los parámetros se transmiten como elementos aislados en un array a `spawnSync`, anulando la interpretación de metacaracteres. |
| **Solapamiento de subtítulos con la interfaz nativa de TikTok o Instagram Reels** | `[Seguro]` | Medio | El motor de renderizado fuerza el cálculo de Safe Zones: 20% superior ($Y \le 384$) y 20% inferior ($Y \ge 1536$) permanecen completamente desprovistos de overlays de texto. |
| **Consecuencia Positiva: Reducción drástica del tiempo de ciclo creativo** | `[Probable]` | Positivo | Permite a `content-creator` y `performance-buyer` convertir lotes modulares en creativos listos para pauta en minutos bajo metodología RESPIRA®. |

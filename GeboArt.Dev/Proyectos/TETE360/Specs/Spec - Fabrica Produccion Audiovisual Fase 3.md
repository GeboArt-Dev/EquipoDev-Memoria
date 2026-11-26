---
tipo: spec
proyecto: TETE360
feature: fabrica-produccion-audiovisual-fase-3
version_objetivo: "0.11.0"
estado: aprobada-modo-continuo
fecha: 2026-11-26
tags: [TETE360, spec]
---

# Spec — Fábrica de Producción Audiovisual Automatizada (Fase 3, v0.11.0)

**Proyecto**: [[TETE360]]  
**Versión SemVer objetivo**: `v0.11.0` (actual verificada en `package.json`: `0.10.1` `[Seguro]`)  
**Modo de ejecución**: `/dev --no-pause` (Modo Continuo / Autónomo con supuestos técnicos formalizados).

---

## 1. Objetivo

Eliminar el cuello de botella manual en la posproducción de creativos audiovisuales mediante dos herramientas CLI desacopladas (`generate-voiceover.mjs` y `render-video.mjs`) que transforman el contrato estructurado `CreativeTimelineV1` en videos verticales 9:16 (1080×1920) listos para pauta y redes, incorporando locución multivoz con subtítulos sincronizados, audio ducking y respeto estricto de Safe Zones mobile-first bajo Gobernanza Nivel 3 (`$0`, `--dry-run` por defecto). Beneficia directamente a la CEO, `content-creator`, `creative-director` y `performance-buyer`, garantizando la distribución de un plugin ultraligero sin binarios pesados incrustados.

---

## 2. Historias de Usuario, Criterios de Aceptación y Prioridad MoSCoW

### HU-01 — Ingesta, Validación y Normalización de `CreativeTimelineV1`
**Prioridad MoSCoW**: **Must**

> **Como** pipeline automatizado de producción audiovisual en TETE360,  
> **quiero** validar exhaustivamente los archivos JSON y bloques incrustados conforme al contrato canónico `CreativeTimelineV1` (`schema_version: "1.0.0"`),  
> **para** asegurar que las duraciones, textos de locución, overlays, segmentos (`hook_0_3s`, `problem_3_15s`, `solution_15_45s`, `cta_loop_45_60s`) y safe zones sean consistentes antes de iniciar cualquier proceso de síntesis o render.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un archivo JSON de timeline generado por `content-creator` o extraído de un markdown,  
  **Cuando** el validador analiza el payload,  
  **Entonces** verifica que `schema_version` sea igual a `"1.0.0"`, que `duration_sec` coincida con la suma de los intervalos `start_sec`/`end_sec` de cada escena, y que cada escena contenga `segment`, `voiceover`, `overlay_text` y `safe_zone` válidos `[Seguro]`.
- **Dado** un timeline con solapamientos temporales, duraciones negativas o campos obligatorios ausentes,  
  **Cuando** se somete a validación,  
  **Entonces** el validador arroja un error estructurado `TimelineValidationError` con el índice de la escena afectada y detiene el procesamiento inmediatamente con código de salida distinto de `0` `[Seguro]`.
- **Dado** un payload válido sin arquetipo visual o con omisión de safe zone,  
  **Cuando** se normaliza el timeline,  
  **Entonces** asigna valores predeterminados seguros (`safe_zone: "center_safe"`, `aspect_ratio: "9:16"`) sin mutar el archivo de origen `[Probable]`.

---

### HU-02 — Generador de Locución IA (TTS) Multi-Proveedor (`scripts/generate-voiceover.mjs` / `npm run media:tts`)
**Prioridad MoSCoW**: **Must**

> **Como** `content-creator` u operador de campaña,  
> **quiero** un script companion CLI de síntesis de voz que soporte múltiples proveedores (ElevenLabs, OpenAI Audio TTS, Google Cloud TTS) y genere tanto el archivo de audio (`.mp3`) como los subtítulos sincronizados (`.srt`, `.vtt`, `.json`),  
> **para** disponer de la pista vocal y los textos temporizados requeridos por el renderizador de video.

**Criterios de Aceptación (Gherkin)**:
- **Dado** una ejecución de `node scripts/generate-voiceover.mjs --timeline <ruta>` sin banderas de coste,  
  **Cuando** el script procesa las escenas,  
  **Entonces** opera obligatoriamente en modo `--dry-run` por defecto ($0 de costo, 0 peticiones de red), genera un archivo de audio sintético/silencioso determinista y emite subtítulos temporizados (`.srt`, `.vtt`, `.json`) calculados a una tasa de lectura estándar de 150 palabras por minuto `[Seguro]`.
- **Dado** una ejecución con `--confirm-cost` y `--provider elevenlabs` (u `openai` / `google`),  
  **Cuando** la variable de entorno correspondiente (`ELEVENLABS_API_KEY`, etc.) está configurada,  
  **Entonces** ejecuta la llamada de síntesis real, guarda el archivo de audio generado en la carpeta de salida designada y produce la alineación temporal de subtítulos palabra a palabra reportando el coste estimado en USD bajo Gobernanza Nivel 3 `[Seguro]`.
- **Dado** una ejecución con `--confirm-cost` pero sin la variable de entorno del proveedor requerido,  
  **Cuando** se realiza el pre-flight check de credenciales,  
  **Entonces** el script falla inmediatamente indicando el nombre de la variable faltante bajo la política estricta Zero-Secrets (sin imprimir tokens ni valores en consola o logs) `[Seguro]`.

---

### HU-03 — Ensamblador y Renderizador de Video 9:16 (`scripts/render-video.mjs` / `npm run media:render`) con 0 Binarios Pesados
**Prioridad MoSCoW**: **Must**

> **Como** director de operaciones o desarrollador de TETE360,  
> **quiero** un motor CLI de ensamblaje audiovisual vertical 9:16 (1080×1920) que integre clips de video/B-roll, pista de locución, subtítulos dinámicos en Safe Zone (WCAG 2.1 AA) y música de fondo con ducking automático sin incluir binarios pesados en el plugin,  
> **para** producir creativos finales sin inflar el paquete `.zip` del repositorio (manteniendo el peso del plugin menor a 1.2 MB).

**Criterios de Aceptación (Gherkin)**:
- **Dado** el script de renderizado y el empaquetador del plugin (`package-tete360.mjs`),  
  **Cuando** se inspecciona la distribución del plugin,  
  **Entonces** se verifica de forma determinista que no existe ningún binario ejecutable (`ffmpeg.exe`, `ffprobe.exe` o equivalentes Linux/Darwin) dentro del árbol empaquetado y que el archivo `.zip` final pesa estrictamente menos de 1.2 MB `[Seguro]`.
- **Dado** un entorno donde `ffmpeg` está instalado y disponible en el `PATH` del sistema operativo,  
  **Cuando** se invoca `node scripts/render-video.mjs --timeline <ruta> --audio <ruta>` con assets locales válidos,  
  **Entonces** genera el comando de renderizado multipista con filtro de ducking para la música de fondo (-18 dB durante la locución), superposición de subtítulos en zona segura mobile-first (20% superior e inferior libres) y renderiza el archivo `MP4` final codificado en H.264 / AAC `[Seguro]`.
- **Dado** un entorno sin `ffmpeg` en el `PATH` o una invocación explícita con `--target shotstack`, `--target creatomate` o `--target remotion`,  
  **Cuando** se ejecuta el renderizador,  
  **Entonces** exporta un manifiesto declarativo JSON de renderizado conforme a la especificación del motor seleccionado (`render-spec.<target>.json`) sin fallar ni bloquear el pipeline `[Seguro]`.
- **Dado** el modo `--dry-run` activo por defecto en `render-video.mjs`,  
  **Cuando** se invoca el comando,  
  **Entonces** valida la presencia de los assets de entrada (video, audio, subtítulos), computa las transformaciones geométricas y genera un script ejecutable preview/manifest sin consumir CPU en renders de pago o procesamiento intensivo no autorizado `[Seguro]`.

---

### HU-04 — Subtítulos Dinámicos WCAG 2.1 AA y Safe Zone Mobile-First 20%
**Prioridad MoSCoW**: **Must**

> **Como** especialista en accesibilidad y retención de audiencias mobile-first,  
> **quiero** que los overlays de texto y subtítulos respeten la Safe Zone del 20% superior e inferior y mantengan un ratio de contraste mínimo de 4.5:1,  
> **para** evitar solapamientos con la UI nativa de Instagram Reels y TikTok garantizando legibilidad total.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un lienzo de 1080×1920 (9:16),  
  **Cuando** se calculan las coordenadas de renderizado de texto,  
  **Entonces** el área comprendida entre Y=0 y Y=384 (20% superior) y entre Y=1536 y Y=1920 (20% inferior) se mantiene desprovista de subtítulos o llamadas a la acción críticas en configuración estándar `[Seguro]`.
- **Dado** un subtítulo renderizado en pantalla,  
  **Cuando** se define su estilo visual (color de fuente y caja/borde de fondo),  
  **Entonces** la relación de contraste lumínico calculada cumple formalmente con WCAG 2.1 AA ($\ge 4.5:1$, ej. texto blanco `#FFFFFF` con sombra o recuadro oscuro `#1A1A1A`) `[Seguro]`.

---

### HU-05 — Integración con Ecosistema RESPIRA®, Skill `/trend-hunter` y Comando `/video-render`
**Prioridad MoSCoW**: **Should**

> **Como** agente `content-creator` o usuario de TETE360 en chat/CLI,  
> **quiero** ejecutar la generación y renderizado desde comandos integrados (`/trend-hunter render` o `/video-render`),  
> **para** completar el flujo desde la ideación del lote modular hasta el archivo audiovisual final sin salir de la metodología.

**Criterios de Aceptación (Gherkin)**:
- **Dado** la finalización de un lote modular con `--timeline-json` en `/trend-hunter`,  
  **Cuando** el operador solicita `/video-render --timeline <ruta>`,  
  **Entonces** el sistema orquesta la verificación pre-flight, invoca los scripts companion en modo seguro (`--dry-run` salvo autorización explícita) y reporta la ruta del entregable en `Cuentas/<cliente>/Media/` `[Probable]`.
- **Dado** una entrega para revisión de QA,  
  **Cuando** `qa-director` o `qa-engineer` audita el entregable audiovisual,  
  **Entonces** verifica la presencia del certificado de validación de timeline, la conformidad de safe zone y el registro de costos auditado en el frontmatter del reporte `[Probable]`.

---

### HU-06 — Suite Offline Determinista, Empaquetado Limpio y Bump a `v0.11.0`
**Prioridad MoSCoW**: **Must**

> **Como** Tech Lead y auditor de seguridad de TETE360,  
> **quiero** una suite de pruebas automatizadas determinista (`tests/creative-factory-phase3.test.mjs`) que ejecute en `$0` con 0 llamadas de red, junto con el bump formal a `v0.11.0` y verificación de `security:scan`,  
> **para** garantizar cero regresiones y conformidad absoluta de gobernanza.

**Criterios de Aceptación (Gherkin)**:
- **Dado** la ejecución de `npm test`,  
  **Cuando** corre la suite `tests/creative-factory-phase3.test.mjs`,  
  **Entonces** todos los tests de validación de timeline, síntesis dry-run, generación de subtítulos, construcción de comandos FFmpeg, exportación a Shotstack/Creatomate y comprobación de safe zones pasan exitosamente en modo offline estricto ($0) `[Seguro]`.
- **Dado** la ejecución de `npm run package`,  
  **Cuando** se generan los archivos `dist/tete360.zip` y derivados,  
  **Entonces** el tamaño total del archivo zip se mantiene por debajo de 1.2 MB y el comando `npm run security:scan` finaliza con 0 hallazgos críticos `[Seguro]`.
- **Dado** la actualización de versión,  
  **Cuando** se verifica el repositorio,  
  **Entonces** `package.json`, `README.md` y `CHANGELOG.md` reflejan de manera sincronizada la versión `0.11.0` `[Seguro]`.

---

## 3. Fuera de Alcance (Exclusiones Explícitas de Fase 3)

1. **Incrustación de binarios precompilados**: Queda prohibido descargar, commitear o empaquetar ejecutables de FFmpeg, FFprobe o librerías dinámicas C/C++ en el repositorio o paquete distribuible `[Seguro]`.
2. **Generación directa de video con IA generativa (Sora, Runway Gen-2, Pika, Kling)**: Fase 3 ensambla clips B-roll preexistentes o imágenes con efectos de paneo/zoom (Ken Burns); la generación sintética de video vía APIs de difusión queda reservada para fases posteriores `[Seguro]`.
3. **Avatares hiperrealistas sincronizados (HeyGen, D-ID, Synthesia)**: La sincronización labial (lip-sync) de avatares sintéticos no forma parte de esta versión `[Seguro]`.
4. **Editor de video interactivo WYSIWYG en navegador**: El alcance comprende la automatización CLI y exportación de manifiestos headless; no se implementa una interfaz gráfica de edición basada en canvas/webgl en este hito `[Seguro]`.

---

## 4. Métricas de Éxito e Indicadores Verificables

1. **Tamaño de Distribución**: Tamaño de `dist/tete360.zip` $\le 1.2\text{ MB}$ (cero binarios pesados incrustados) `[Seguro]`.
2. **Costo Determinista en Pruebas**: Costo de ejecución de `npm test` = $0.00 USD (0 llamadas a ElevenLabs, OpenAI o APIs externas) `[Seguro]`.
3. **Cobertura de Subtítulos y Audio**: 100% de los timelines válidos procesados generan archivos `.srt`, `.vtt` y `.json` con timestamps estrictamente crecientes `[Seguro]`.
4. **Conformidad de Safe Zone y Contraste**: 100% de los elementos de texto generados para video vertical 9:16 respetan la zona libre del 20% (Y $\in [384, 1536]$) con contraste lumínico $\ge 4.5:1$ `[Seguro]`.
5. **Seguridad y Vulnerabilidades**: `npm run security:scan` = 0 hallazgos y 0 secretos expuestos en commits o código `[Seguro]`.

---

## 5. Supuestos Técnicos Adoptados (Modo Continuo `--no-pause`)

1. **Arquitectura de TTS Desacoplada (`TtsProvider`)**: Se implementa un adaptador polimórfico en `scripts/generate-voiceover.mjs` con soporte para ElevenLabs, OpenAI Audio TTS y Google Cloud TTS. En modo `--dry-run`, genera un archivo WAV o MP3 sintético válido (cabecera PCM vacía o tono de prueba de duración exacta) y calcula los timestamps basándose en la velocidad media de lectura (150 palabras/minuto) sin requerir llamadas externas `[Seguro]`.
2. **Sincronización de Subtítulos**: Se adopta el formato estándar de subtítulos SRT y WebVTT con segmentación por frase/escena, permitiendo la opción de palabras individuales (*word-level timing*) cuando el proveedor TTS lo suministre en modo real `[Probable]`.
3. **Estrategia de Renderizado Híbrida / Desacoplada**: `scripts/render-video.mjs` detecta automáticamente si `ffmpeg` está en el `PATH`. Si está presente y no se especifica `--target`, ejecuta el renderizado local mediante comandos CLI estandarizados. Si no está en el `PATH` o si se pasa `--target shotstack|creatomate|remotion`, genera un manifiesto JSON estructurado conforme a los esquemas oficiales de dichos motores `[Seguro]`.
4. **Audio Ducking Parametrizado**: Se utiliza el filtro `sidechaincompress` o `volume` de FFmpeg para aplicar un ducking de -18 dB a la música de fondo en los intervalos temporales donde la locución está activa, con un ataque y decaimiento de 200 ms `[Probable]`.
5. **Resolución y Formato Estándar**: Resolución fija de 1080×1920 píxeles, 30 fps, codec de video H.264 (perfil high, nivel 4.1), codec de audio AAC a 192 kbps estéreo `[Seguro]`.
6. **Integración de Scripts en `package.json`**: Se añaden formalmente los scripts `"media:tts"` y `"media:render"` para facilitar la invocación ergonómica desde npm `[Seguro]`.

---

**Spec lista para aprobación del dueño**.

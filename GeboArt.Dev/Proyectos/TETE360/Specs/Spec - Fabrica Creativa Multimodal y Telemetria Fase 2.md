---
tipo: spec
proyecto: TETE360
feature: fabrica-creativa-multimodal-telemetria-fase-2
version_objetivo: "0.10.0"
estado: aprobada-modo-continuo
fecha: 2026-11-26
tags: [TETE360, spec]
---

# Spec — Fábrica Creativa Multimodal de Video y Telemetría Creativa (Fase 2, v0.10.0)

**Proyecto**: [[TETE360]]  
**Versión SemVer objetivo**: `v0.10.0` (actual verificada en `package.json`: `0.9.0` `[Seguro]`)  
**Modo de ejecución**: `/dev --no-pause` (Modo Continuo / Autónomo con supuestos documentados).

---

## 1. Objetivo

Cerrar la brecha entre la ideación de alto volumen (Fase 1, `v0.9.0`) y la evidencia empírica real mediante dos capacidades integradas: (1) deconstrucción forense sobre **videos MP4 locales reales** con pacing/cortes verificables y análisis multimodal opcional gobernado por Nivel 3, y (2) **telemetría creativa determinista** (`$0`, offline) que mide retención y rentabilidad por `angle_id` y `hook_id` para detectar ganadores, alertar fatiga creativa y capitalizar aprendizajes en `RESPIRA®`. Beneficia directamente a la CEO, `content-creator`, `data-analyst`, `performance-buyer` y `operations-director`, sustituyendo estimaciones manuales por datos objetivos de retención y retorno.

---

## 2. Historias de Usuario, Criterios de Aceptación y Prioridad MoSCoW

### HU-01 — Desarme Forense sobre Video MP4 Local (`--video <ruta>`) y Contrato `AdDeconstructionV1`
**Prioridad MoSCoW**: **Must**

> **Como** `content-creator` ejecutando `/trend-hunter <cliente>: desarmar`,  
> **quiero** pasar un archivo de video MP4 local (`--video <ruta>`) para extraer telemetría real de cortes de escena y ritmo promedio por plano (ASL) en los bloques `0-3s`, `3-15s` y `15-45s` en un formato estructurado `AdDeconstructionV1`,  
> **para** alimentar `Cuentas/<cliente>/Desarme-<slug>.md` con datos medidos del creativo de referencia en lugar de estimaciones manuales.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un archivo de video MP4 local válido y disponible en la ruta indicada por `--video <ruta>`,  
  **Cuando** se ejecuta el desarmador sobre el video con soporte local de extracción de escenas disponible,  
  **Entonces** el sistema calcula la duración total, el conteo real de cortes y el pacing/ASL (segundos promedio por plano) desglosado en los bloques `0-3s`, `3-15s` y `15-45s`, y emite un objeto JSON válido conforme al contrato `AdDeconstructionV1`.
- **Dado** la salida estructurada `AdDeconstructionV1` generada para un creativo,  
  **Cuando** se redacta o actualiza `Cuentas/<cliente>/Desarme-<slug>.md`,  
  **Entonces** la Ficha Forense de 6 ejes incorpora la telemetría real medida (cortes y ASL por bloque) indicando explícitamente la fuente (`ffmpeg_local`, `gemini_multimodal` o `fallback_manual`) con certeza `[Seguro]` para las métricas extraídas del archivo.
- **Dado** una ruta inexistente o un archivo con extensión/formato inválido en `--video <ruta>`,  
  **Cuando** se invoca el desarmador,  
  **Entonces** el sistema retorna un error claro y accionable (código de salida distinto de `0`) sin generar artefactos corruptos ni interrumpir el flujo estándar de `/trend-hunter desarmar` por texto/URL.

---

### HU-02 — Gobernanza Nivel 3 (`--dry-run` / `--confirm-cost`) y Degradación Elegante (*Graceful Fallback*)
**Prioridad MoSCoW**: **Must**

> **Como** CEO / dueño del proyecto y operador de TETE360,  
> **quiero** que el análisis multimodal opcional mediante API externa opere en modo `--dry-run` (`$0`) por defecto, exija confirmación explícita de coste (`--confirm-cost`) bajo Gobernanza Nivel 3 y degrade con elegancia si faltan dependencias locales o credenciales,  
> **para** garantizar cero gastos no autorizados, cero binarios pesados en el paquete distribuible y continuidad operativa en cualquier entorno.

**Criterios de Aceptación (Gherkin)**:
- **Dado** una invocación del desarmador de video sin la bandera `--confirm-cost`,  
  **Cuando** el operador solicita análisis multimodal (incluso si `GEMINI_API_KEY` está presente en el entorno),  
  **Entonces** el sistema opera en modo `--dry-run` seguro por defecto, realiza `0` llamadas de red a APIs de pago, reporta el plan de ejecución y el requisito de Gobernanza Nivel 3 (`--confirm-cost`) para habilitar gasto real.
- **Dado** una invocación con `--confirm-cost` cuando `GEMINI_API_KEY` no está definida en el entorno,  
  **Cuando** el sistema valida precondiciones,  
  **Entonces** degrada con elegancia emitiendo un diagnóstico claro de variable faltante (`GEMINI_API_KEY`) y continúa entregando la telemetría local disponible (o plantilla manual guiada) sin colapsar ni exponer secretos.
- **Dado** un entorno sin `ffmpeg` instalado en `PATH`,  
  **Cuando** se invoca el desarmador con `--video <ruta>`,  
  **Entonces** el sistema detecta la ausencia de `ffmpeg`, emite un diagnóstico claro con instrucciones de instalación externa (sin empaquetar binarios en el proyecto), devuelve una estructura `AdDeconstructionV1` en estado `degraded_fallback` y permite continuar el desarme manual sin romper el flujo.

---

### HU-03 — Estandarización de Telemetría Creativa en Agentes y Skills (`RESPIRA®` Etapas R y A)
**Prioridad MoSCoW**: **Must**

> **Como** `data-analyst` y `performance-buyer` operando `/resultados` y `/alineacion`,  
> **quiero** contar con definiciones estandarizadas de **Thumbstop / Hook Rate (3s)**, **Hold Rate (15s / ThruPlay)**, **CTR**, **CPA** y **ROAS** atribuidos a `angle_id` y `hook_id` en los roles y skills oficiales,  
> **para** conectar los 208 ángulos de la biblioteca de Fase 1 con el rendimiento real de pauta bajo criterios estadísticos homogéneos.

**Criterios de Aceptación (Gherkin)**:
- **Dado** los archivos de definición de `data-analyst` y `performance-buyer`,  
  **Cuando** se auditan sus entregables y reglas operativas,  
  **Entonces** ambos documentan explícitamente las 5 métricas creativas estándar (`Hook Rate 3s`, `Hold Rate 15s / ThruPlay`, `CTR`, `CPA`, `ROAS`) trazadas por `angle_id` y `hook_id`, preservando intactos sus anti-patrones bloqueantes actuales (significancia $p < 0.05$, muestra mínima, Gobernanza Nivel 3 en gasto).
- **Dado** los skills `/resultados` y `/alineacion` y sus contratos de artefacto (`Resultados/Reporte-Telemetria-Dual.md` y `Aprendizajes/Hipotesis-Validadas.md`),  
  **Cuando** se inspeccionan sus protocolos y plantillas,  
  **Entonces** `/resultados` integra la sección de **Telemetría Creativa por `angle_id` / `hook_id`** (ganadores vs fatiga creativa) junto a la telemetría técnica (`p95`, `5xx`), y `/alineacion` exige referenciar los `angle_id` / `hook_id` validados al clasificar decisiones (`Escalar`, `Iterar`, `Descartar`).

---

### HU-04 — Calculador Determinista Offline de Telemetría Creativa (`$0`) y Detección de Fatiga
**Prioridad MoSCoW**: **Must**

> **Como** `data-analyst` o `performance-buyer`,  
> **quiero** procesar exportaciones de campaña en JSON o CSV mediante un calculador determinista local (`$0`, offline) que compute tasas de retención y rentabilidad por `angle_id`/`hook_id`, clasifique ganadores vs fatiga creativa y genere salida Markdown y JSON,  
> **para** producir `Resultados/Reporte-Telemetria-Dual.md` sin errores aritméticos manuales ni dependencia de APIs de pago.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un dataset de campaña válido en formato JSON o CSV con columnas/campos de impresiones, reproducciones `3s`, `thruplays_15s`, clics, gasto, conversiones, ingresos, frecuencia, `angle_id` y `hook_id`,  
  **Cuando** se ejecuta el calculador determinista offline,  
  **Entonces** calcula exactamente `hook_rate_3s_pct`, `hold_rate_15s_pct`, `ctr_pct`, `cpa`, `roas` y agregados por `angle_id` y `hook_id`, con manejo seguro de divisiones por cero (`0` o `null` controlado, nunca `NaN` ni `Infinity`), en menos de `2 segundos` para datasets de hasta `1 000` filas.
- **Dado** los umbrales de rendimiento y fatiga configurados (o los valores por defecto documentados en la Sección 7),  
  **Cuando** el calculador evalúa cada creativo/ángulo,  
  **Entonces** clasifica deterministamente cada fila en uno de los estados canónicos (`ESCALAR`, `ITERAR`, `FATIGA`, `DESCARTAR`, `MUESTRA_INSUFICIENTE`) con la razón explícita y etiqueta epistémica (`[Seguro]` / `[Probable]` / `[Especulando]`).
- **Dado** la solicitud de formato de salida (`markdown` o `json`),  
  **Cuando** finaliza el cálculo,  
  **Entonces** emite un bloque Markdown listo para incrustar en `Resultados/Reporte-Telemetria-Dual.md` (y una lista de candidatos de hipótesis para `Aprendizajes/Hipotesis-Validadas.md`) o un JSON estructurado validable.

---

### HU-05 — Promoción Estructurada de Hipótesis Creativas en Etapa A (`/alineacion`)
**Prioridad MoSCoW**: **Should**

> **Como** `operations-director` y `strategy-consultant` ejecutando `/alineacion`,  
> **quiero** recibir desde la telemetría creativa los hallazgos consolidados por `angle_id` y `hook_id` listos para registrar en `Aprendizajes/Hipotesis-Validadas.md`,  
> **para** cerrar el ciclo `RESPIRA®` y que futuras ejecuciones de Pre-flight Check descarten ángulos fatigados y prioricen ángulos ganadores probados.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un resultado de telemetría creativa con al menos `1` creativo clasificado como `ESCALAR` o `FATIGA`/`DESCARTAR` con muestra suficiente,  
  **Cuando** se genera la propuesta de promoción de aprendizaje para `/alineacion`,  
  **Entonces** cada hipótesis candidata incluye `angle_id`, `hook_id`, métricas observadas (`Hook Rate 3s`, `Hold Rate 15s`, `CTR`, `CPA`, `ROAS`), nivel de certeza epistémica (`[Seguro]` si cumple muestra mínima) y decisión estratégica (`Escalar`, `Iterar` o `Descartar`).
- **Dado** un creativo en estado `MUESTRA_INSUFICIENTE`,  
  **Cuando** se genera la propuesta de promoción de aprendizaje,  
  **Entonces** el sistema impide promoverlo como aprendizaje `[Seguro]` y lo marca explícitamente como `[Especulando]` pendiente de mayor volumen de datos.

---

### HU-06 — Empaquetado Ligero, Pruebas Offline, Seguridad y Release `v0.10.0`
**Prioridad MoSCoW**: **Must**

> **Como** responsable de release y calidad de TETE360,  
> **quiero** incorporar los nuevos scripts ligeros en el empaquetador oficial (sin binarios pesados), actualizar versión y documentación a `v0.10.0`, cubrir la funcionalidad con tests deterministas offline y superar el escaneo de seguridad con `0` hallazgos,  
> **para** distribuir `v0.10.0` sin regresiones ni exposición de credenciales.

**Criterios de Aceptación (Gherkin)**:
- **Dado** la nueva suite de pruebas deterministas sin red de Fase 2 junto a las `18` suites existentes (`[Seguro]`),  
  **Cuando** se ejecuta `npm test`,  
  **Entonces** el `100%` de las pruebas pasan en verde sin requerir conexión a internet, ni `ffmpeg` instalado, ni `GEMINI_API_KEY` activa.
- **Dado** el paquete distribuible generado por el empaquetador oficial (`npm run package`),  
  **Cuando** se audita su contenido y se ejecuta `npm run security:scan`,  
  **Entonces** incluye los nuevos scripts ligeros, contiene `0` binarios pesados (`ffmpeg`, ejecutables compilados), `package.json`, `README.md` y `CHANGELOG.md` reflejan `0.10.0`, y `security:scan` reporta exactamente `0` hallazgos.

---

## 3. Resumen de Priorización MoSCoW

| ID | Historia | Prioridad |
|---|---|---|
| HU-01 | Desarme sobre video MP4 local (`--video`) y contrato `AdDeconstructionV1` | **Must** |
| HU-02 | Gobernanza Nivel 3 (`--dry-run` / `--confirm-cost`) y degradación elegante | **Must** |
| HU-03 | Estandarización de métricas creativas en `data-analyst`, `performance-buyer`, `/resultados`, `/alineacion` | **Must** |
| HU-04 | Calculador determinista offline (`$0`) con detección de ganadores vs fatiga creativa | **Must** |
| HU-05 | Promoción estructurada de hipótesis creativas por `angle_id`/`hook_id` en `/alineacion` | **Should** |
| HU-06 | Empaquetado ligero, tests deterministas offline, `security:scan` = 0 y release `v0.10.0` | **Must** |

---

## 4. Fuera de Alcance (Exclusiones Explícitas de Fase 2 — `v0.10.0`)

- **Síntesis de voz (TTS)**: Integraciones con ElevenLabs, Google Cloud TTS u otros motores de locución (reservado para **Fase 3**).
- **Renderizado programático de video**: Generación o ensamblaje automático de MP4 mediante Remotion, Creatomate u otros motores (reservado para **Fase 3**).
- **Empaquetado de binarios pesados**: Prohibido incluir `ffmpeg`, `ffprobe` o binarios nativos dentro del repositorio o del paquete `.zip`.
- **Descarga/scraping automatizado de videos de terceros**: El desarmador procesa únicamente archivos MP4 locales provistos por el operador (`--video <ruta>`); no descarga ni evade controles de plataformas externas.
- **Conexión en vivo a APIs de plataformas de pauta**: La ingesta de telemetría creativa opera sobre exportaciones locales JSON/CSV (`$0`, offline), sin conectores OAuth en tiempo real a Meta/TikTok/Google Ads.

---

## 5. Métricas de Éxito (Indicadores Numéricos Verificables)

1. **Cobertura de Métricas Creativas**: `5/5` métricas obligatorias (`Hook Rate 3s`, `Hold Rate 15s / ThruPlay`, `CTR`, `CPA`, `ROAS`) calculadas deterministamente por `angle_id` y `hook_id` con `0` resultados `NaN`/`Infinity`.
2. **Rendimiento Offline**: Ejecución del calculador de telemetría creativa en `< 2 segundos` para datasets de `1 000` registros con costo `$0`.
3. **Control de Coste Nivel 3**: `0` llamadas de red a APIs de pago cuando no se pasa explícitamente `--confirm-cost` (modo `--dry-run` por defecto verificado por test).
4. **Resiliencia de Entorno**: `100%` de degradación elegante verificada por test en ausencia de `ffmpeg` y/o `GEMINI_API_KEY`, y `0` binarios pesados en el paquete distribuible.
5. **Calidad y Seguridad**: `100%` de suites en verde en `npm test` (`18` existentes + nueva suite Fase 2 = `19` suites, `0` regresiones) y `npm run security:scan` = `0` hallazgos.

---

## 6. Riesgos y Calibración Epistémica

- `[Seguro]` `package.json` se encuentra en `0.9.0` con `18` suites de pruebas activas; la biblioteca de ángulos de Fase 1 (`208` ángulos) y `templates/respira/09-desarme-creativo.md` ya existen y deben preservarse sin ruptura de compatibilidad.
- `[Seguro]` `data-analyst.md` exige muestra mínima (`>= 30` conversiones o `>= 7` días) y prohibición de métricas de vanidad aisladas; la telemetría creativa debe respetar estas restricciones vinculando retención (`3s`/`15s`) con `CPA`/`ROAS`.
- `[Probable]` En equipos Windows/macOS/Linux de distintos operadores, `ffmpeg` puede no estar instalado o no encontrarse en `PATH`; el *graceful fallback* y el diagnóstico accionable mitigan bloqueos operativos.
- `[Probable]` La invocación accidental de APIs multimodales sobre videos largos generaría costos inesperados; imponer `--dry-run` por defecto y compuerta `--confirm-cost` elimina el gasto silencioso.
- `[Especulando]` Correlacionar `Hook Rate 3s` y `Hold Rate 15s` directamente con `angle_id` y `hook_id` acelerará la iteración de creativos ganadores en campañas piloto de My Tête Shop; esto deberá contrastarse empíricamente en futuras ejecuciones de `/resultados`.

---

## 7. Preguntas Abiertas y Supuestos Adoptados (Modo Continuo `--no-pause`)

En cumplimiento del modo continuo (`--no-pause`), las siguientes decisiones de negocio no bloqueantes se registran con un **supuesto operativo razonable y configurable** sujeto a ajuste posterior por la CEO:

1. **Umbrales por defecto de clasificación creativa (Ganador vs Fatiga)**:
   - *Pregunta abierta*: ¿Desea la CEO umbrales diferenciados por vertical desde el inicio o un conjunto estándar configurable por parámetros?
   - *Supuesto adoptado*: Umbrales estándar configurables por parámetros:
     - **Muestra mínima**: `impresions >= 1000` (o `conversions >= 30` / `days >= 7`); debajo de este umbral ➔ `MUESTRA_INSUFICIENTE` (`[Especulando]`).
     - **Thumbstop / Hook Rate (3s)**: `(views_3s / impressions) * 100`. Saludable: `>= 30%`; débil: `< 20%`.
     - **Hold Rate (15s / ThruPlay)**: `(thruplays_15s / views_3s) * 100` (con `thruplays_15s / impressions * 100` como indicador auxiliar). Saludable: `>= 40%`; débil: `< 25%`.
     - **Fatiga creativa (`FATIGA`)**: `frequency > 3.0` combinada con caída de `CTR >= 20%` o caída de `Hook Rate >= 15%` vs periodo base (o `ROAS < breakeven_roas` / `CPA > 1.25 * target_cpa` cuando hay tendencia de desgaste).
     - **Ganador (`ESCALAR`)**: Muestra suficiente + `Hook Rate >= 30%` + `Hold Rate >= 40%` + rentabilidad en objetivo (`ROAS >= target_roas` o `CPA <= target_cpa`) sin señal de fatiga.
     - **Iterar (`ITERAR`)**: Muestra suficiente con desempeño mixto (ej. Hook Rate fuerte `>= 30%` con Hold Rate/ROAS bajo ➔ iterar cuerpo; o Hold Rate fuerte con Hook Rate `< 20%` ➔ rotar hooks vía `--hook-matrix`).
     - **Descartar (`DESCARTAR`)**: Muestra suficiente con Hook Rate `< 20%`, Hold Rate `< 25%` y rentabilidad bajo breakeven.
2. **Sensibilidad de detección de cortes de escena (`scdet`) y límites de video local**:
   - *Pregunta abierta*: ¿Qué umbral de cambio de escena y límites de tamaño de MP4 deben aplicarse por defecto?
   - *Supuesto adoptado*: Umbral moderado configurable de detección de escena (evitando falsos positivos por compresión), orientado a creativos publicitarios cortos (`<= 180s`, `<= 100 MB` por defecto) y bloques canónicos `0-3s`, `3-15s`, `15-45s` (más bloque `45s+` si el video supera 45s).
3. **Formato de exportación CSV/JSON de entrada para telemetría creativa**:
   - *Pregunta abierta*: ¿Se prioriza el esquema de exportación de Meta Ads, TikTok Ads o un esquema canónico normalizado?
   - *Supuesto adoptado*: Esquema canónico normalizado con alias comunes de columnas/campos (Meta/TikTok/GA4) para facilitar la ingesta directa desde CSV o JSON sin preprocesamiento manual complejo.

---

**Estado**: Spec lista para aprobación del dueño.

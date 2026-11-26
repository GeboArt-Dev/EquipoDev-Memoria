---
tipo: perfil-cliente
proyecto: "Portal Institucional LMD"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-11-19"
plan_recomendado: "Hibrido-360"
madurez_comercial:
  propuesta_valor: "Rojo"
  canales_performance: "Rojo"
  embudos_conversion: "Rojo"
  crm_retencion: "Rojo"
madurez_tecnica:
  stack_arquitectura: "Amarillo"
  ux_usabilidad: "Rojo"
  calidad_seguridad: "Rojo"
  rendimiento_escalabilidad: "Rojo"
tags: ["portal-institucional-lmd","revelacion","perfil"]
---

# Diagnóstico de Revelación: Portal Institucional LMD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Cuenta: [[LMD]]

Matrices de brechas normativas (fuente de esta actualización): [[Brechas - A2 2023 y B2 2017]] · [[Brechas - A4 2024 y E1 2026]] · [[Brechas - A3 2018]]

Taxonomía epistémica: `[Seguro]` verificado en código, en el texto de la norma o en el vault · `[Probable]` inferido con evidencia parcial · `[Especulando]` hipótesis sin evidencia directa.

Especialistas consolidados: architect (técnico y matrices normativas), strategy-consultant (comercial), data-analyst (medición), account-lead (cuenta y gobernanza). Síntesis y conciliación: operations-director (AI COO).

**Responsable del proyecto y punto focal:** el dueño del proyecto (persona a cargo y punto focal ante la LMD y la OGTIC) `[Seguro]`. Ambiente de trabajo: rama `Development`. Producción (`https://lmd.gob.do`) se trata **solo en modo lectura**.

**Meta del proyecto:** **recertificar NORTIC** `[Seguro]`, según lo definido por el dueño el 2026-11-19.

**Alcance actual** `[Seguro]`, según lo definido por el dueño:
- **Dentro del alcance:** `lmd.gob.do` y sus páginas internas servidas por WordPress (temas padre e hijo de este repositorio).
- **Fuera del alcance por ahora:** `/transparencia`. Es un portal Joomla que forma parte integral del portal principal, pero se deja para una fase posterior.
- **METM:** es un proyecto propio de la LMD, orientado a la sociedad, aunque no es un portal principal de la institución. Por eso la relación LMD↔METM es **intrainstitucional**.

> **Historial de revisiones:**
> - v1 (2026-11-19): diagnóstico inicial de Revelación.
> - v2 (2026-11-19): meta de recertificación, estado en OGTIC, tres matrices de brechas, corrección de datos abiertos, semáforos reevaluados y backlog por olas.
> - v2.1 (2026-11-19): declaración de alcance (`/transparencia` fuera de alcance) y METM como proyecto intrainstitucional, con la reevaluación del bloqueo de A4.

## 1. Resumen Ejecutivo y Línea Base Empírica

**Diagnóstico integrado:** el portal **no está hoy en condiciones de recertificar ninguna NORTIC de portal sin intervención**. De las cinco certificaciones relevantes, solo A3-2014 (datos abiertos) sigue activa, y vence el 01/04/2027. A2-2021 y E1-2022 están vencidas, y A4 y B2 nunca se obtuvieron.

La base técnica es funcional: WordPress con PHP 8.2, interoperabilidad M2M real con METM, un diseño REST alineado en buena parte con A4:2024 y un combobox WAI-ARIA 1.2 completo. Pero las matrices normativas suman 27 incumplimientos directos (20 en A2/B2, 6 en A4/E1 y 1 en A3) y 109 requisitos no verificables desde el repositorio, que dependen de producción, del contenido o de documentos institucionales.

Hay tres bloqueos para la recertificación:
1. **Integridad institucional.** El portal publica contenido ficticio cuando faltan datos, afirmaciones de cumplimiento sin fuente ("100%", "A+", "98.4%") y un sello A2 vencido en la home de producción.
2. **Conformidad A2:2023 y B2 (AA sobre WCAG 2.2).** Cabecera y pie fuera del SDD, sin mapa del sitio ni sitemap, sin las herramientas obligatorias, HTML inválido y plantillas del hijo sin migas ni metadatos.
3. **Evidencia documental inexistente.** Faltan la Política de Gestión de Portales, la resolución del CIGETIC, la política de accesibilidad, la política de contraseñas con MFA, el plan de métricas, el Plan de Medios Sociales y el Plan de Crisis.

**Riesgo de alcance** `[Probable]`: la A2:2023 incluye la transparencia en su alcance (4.02.c y 4.03-4.04). Si se recertifica A2 sin `/transparencia`, la evaluación puede quedar incompleta o ser rechazada. **Hay que confirmar con la OGTIC si el alcance de la evaluación puede excluir `/transparencia`** o si conviene evaluarla en la misma solicitud.

**Brief del dueño:** mejora en proceso del portal en producción `https://lmd.gob.do`. Busca un portal institucional moderno apegado a las Normativas OGTIC, con el Modelo Portal Institucional como punto de partida y no como límite: informativo, dinámico, interoperable y con datos en línea. **Meta operativa: recertificar NORTIC.**

**Estado de certificaciones en OGTIC.** Lo informó el dueño a partir de `https://nortic.ogtic.gob.do/instituciones/LMD`. La página mostró un aviso de error, así que **hay que verificarlo a mano** `[Probable]`.

| Norma | Estado | Fecha | Observación |
|---|---|---|---|
| A3-2014 (datos abiertos) | ACTIVA | Vence el 01/04/2027 | Renovar antes del vencimiento |
| A2-2021 (portales) | VENCIDA | 28/04/2025 | La home de producción **sigue mostrando el sello A2** `[Seguro]` según el dueño. Riesgo reputacional |
| E1-2022 (medios sociales) | VENCIDA | 22/09/2025 | Se recertifica directamente en la E1:2026, sin período de adecuación `[Seguro]` |
| A4 (interoperabilidad) | No figura | — | Ver la reevaluación del bloqueo en 3.1 |
| B2 (accesibilidad) | No figura | — | Nivel a declarar: AA, diseñado contra WCAG 2.2 |

**Línea base empírica disponible:**

| Dimensión | Estado | Evidencia |
|---|---|---|
| Stack | PHP 8.2, WordPress, tema padre más hijo | `[Seguro]` repo de temas |
| Tema activo en producción | Probablemente el hijo, que anula las migas, la meta, el canonical y el OG del padre | `[Probable]`, falta confirmarlo |
| Interoperabilidad | REST `lmd/v1/directorio/*` que consume METM por HTTPS directo. METM es un proyecto de la propia LMD, así que el intercambio es intrainstitucional | `[Seguro]` código `directory-api.php:150-181` y aclaración del dueño |
| Transparencia | Portal Joomla (`/transparencia`), parte integral del portal principal, fuera del alcance actual | `[Seguro]` según el dueño |
| Caché | LRU en cliente (30 entradas) y `Cache-Control: public, max-age=300, stale-while-revalidate=600` | `[Seguro]` commit 3baf15f |
| Analítica | 0 coincidencias de gtag, GA4, dataLayer o consentimiento en los temas | `[Seguro]` |
| Plugin google-site-kit | Presente; activación y propiedad sin verificar | `[Probable]` |
| Datos abiertos | Organización LMD en datos.gob.do (cuenta `lmd2`) con 3 conjuntos (Nómina, OAI e ICAM), período 2018-2026, en XLSX, ODS y CSV, licencia ODbL | `[Seguro]` según [[Brechas - A3 2018]] |
| Tráfico, TTFB y Core Web Vitals de lmd.gob.do | Sin datos. Las cifras de TTFB del vault son de METM y no se extrapolan | `[Seguro]` ausencia |
| Estado real de producción | Solo lectura, sin acceso a la administración | `[Seguro]` limitación |
| Texto normativo | A2:2023, B2:2017, A4:2024, E1:2026 y A3-2:2018 leídos completos. **Falta la A3:2014**, que es la certificada | `[Seguro]` |

## 2. Auditoría Comercial (4 Ejes)

### 2.1 Propuesta de valor: ROJO (antes Amarillo)
- `front-page.php` organiza la portada en 8 bloques institucionales `[Seguro]`.
- Cuando faltan datos se publica **contenido ficticio como si fuera oficial**: noticias inventadas con fecha (`banner-carrusel.php:7-47`, `section-news.php:17-74`) y la cifra "98.4%" (`section-stats.php:58`, `inc/home.php:176`) `[Seguro]` en código. Incumple A2 4.01.h.
- Hay afirmaciones de cumplimiento fijas en el código y sin fuente: "CUMPLIMIENTO 100%" y "Máxima Calificación A+" (`section-transparency.php:20,38-39`) `[Seguro]`.
- La home de producción muestra el **sello A2 vencido** `[Seguro]` según el dueño. `stamps.php` publica cualquier sello sin comprobar su vigencia `[Seguro]`.
- Las cifras institucionales salen de `theme_mods` estáticos y no de una fuente de datos viva `[Seguro]`. Esto contradice el atributo "datos en línea" del brief.
- **Audiencias identificadas** `[Probable]`: ciudadanos; alcaldes y directores de juntas; servidores municipales (ICAM); medios; fiscalizadores (DIGEIG, OGTIC, CCRD, SISMAP); academia y cooperación internacional.
- **Por qué pasa a Rojo:** en un portal de gobierno, la propuesta de valor es la veracidad. Ahora está confirmado que el portal exhibe una certificación vencida y declaraciones de cumplimiento sin respaldo, que es lo primero que ve un auditor de la OGTIC. La estructura sólida no compensa un daño reputacional que está activo.

### 2.2 Canales y performance: ROJO (conciliado)
- Activos `[Seguro]`: interoperabilidad real con METM, sello DIGEIG y enlace a datos.gob.do (`inc/home.php:281-284`). Ese enlace apunta a la portada genérica y no a la organización LMD. Además, el texto del pilar anuncia datasets "territoriales" y formatos JSON/XML que no existen.
- **Corrección de datos abiertos:** la versión anterior de este perfil decía que los datos abiertos solo cubrían 2018-2021. **Era incorrecto.** La LMD publica 3 conjuntos en datos.gob.do (Nómina de Empleados, Estadísticas OAI y Estadísticas ICAM) con período **2018-2026**, en XLSX, ODS y CSV y con licencia ODbL, desde la cuenta `lmd2` `[Seguro]` ([[Brechas - A3 2018]]). Quedan brechas menores:
  - Los títulos no llevan la sigla "LMD".
  - La fecha de última actualización no coincide con la cobertura declarada.
  - El catálogo no ha crecido desde 2018.
- `/transparencia` es un portal Joomla con una sección "Datos Abiertos" que enlaza a la organización `[Seguro]`. Queda **fuera del alcance actual**.
- Redes sociales, SEO y tráfico no se pueden verificar `[Seguro]` ausencia. No hay sitemap ni JSON-LD `[Seguro]`.
- **Conciliación (strategy-consultant decía Amarillo y data-analyst Rojo; se decide Rojo):** sin instrumentación no se puede medir ningún canal ni hay línea base. La corrección de datos abiertos mejora el activo, pero no cambia el semáforo.
- Paid media no aplica a una entidad pública `[Probable]`.

### 2.3 Embudos de conversión: ROJO (consenso)
- No hay analítica, suscripción, RSS ni eventos `[Seguro]`. A2 5.04.3 exige una herramienta estadística con informes al CIGETIC `[Seguro]`.
- Faltan los eventos del embudo clave del directorio: provincia, municipio, ficha, contacto y descargas `[Seguro]`.
- **Riesgo de privacidad:** si Site Kit inyecta GA4 sin banner ni registro de consentimiento, puede haber exposición bajo la Ley 172-13 `[Especulando]`. No se verificó si el plugin está activo.

### 2.4 CRM y retención: ROJO (conciliado)
- No hay boletín, alertas ni registro de alcaldes y técnicos `[Seguro]`.
- Ya están documentados el punto focal (el dueño), la meta (recertificar NORTIC) y el alcance. Siguen sin documentarse el contrato, el presupuesto y los stakeholders de la LMD `[Seguro]`.
- E1:2026 exige un Plan de Medios Sociales, un Plan de Crisis con simulacro y un registro de cuentas con MFA. No hay evidencia de ninguno `[Seguro]` ausencia.
- **Conciliación (account-lead decía Amarillo y strategy-consultant Rojo; se decide Rojo):** el eje mide la retención de las audiencias del portal, y ahí la capacidad es nula.

## 3. Auditoría Técnica e Infraestructura (4 Ejes)

### 3.1 Stack y arquitectura: AMARILLO (sin cambio)
- PHP 8.2, conforme a los requisitos del proyecto `[Seguro]`.
- Acoplamiento invertido: el tema padre depende de una ruta del hijo (`front-page.php:7`) `[Seguro]`. Si el hijo está activo, sus plantillas anulan las migas, la meta, el canonical y el OG del padre `[Probable]`.
- El cliente M2M de METM está bien construido. La API REST cumple 16 de 48 requisitos de A4:2024: JSON en objeto, un verbo por operación, paginación, sin estado, UTF-8 y versión en la ruta `[Seguro]`.
- **Fallo grave:** si no hay red ni caché, el directorio sirve fixtures simulados marcados con `data_source: 'origin'` (`directory-api.php:708-715`) `[Seguro]` en código.
- **Reevaluación del bloqueo de A4** (v2.1), a partir de la aclaración del dueño de que METM es un proyecto de la propia LMD:
  - La matriz consideraba que A4 quedaba bloqueada por X-Road (PUI), el acuerdo interinstitucional y el SLA. Esos requisitos aplican al intercambio **entre organismos** (A4 6.01.a, 4.03.1 y 2.01.d) `[Seguro]` según el texto de la norma.
  - Como METM pertenece a la LMD, el intercambio LMD↔METM **probablemente no es interoperabilidad entre organismos**. En ese caso no harían falta X-Road, el acuerdo firmado ni el SLA entre MAE para ese flujo `[Probable]`. A4-22 deja de ser un "No cumple" potencial y pasa a "No aplica, por confirmar".
  - **Hay que confirmar con la OGTIC** si el intercambio con METM cuenta como interoperabilidad entre organismos. También queda abierta la cuestión de **cómo certificar A4 sin ningún intercambio por la PUI**, porque 2.01.d pide constancia de un intercambio por la PUI para emitir la certificación `[Probable]`. Si la LMD no intercambia datos con otros organismos, A4 podría no ser certificable o no aplicar `[Especulando]`.
  - Aunque el intercambio sea interno, A4 sigue exigiendo para la API expuesta un **contrato de API (OpenAPI)**, un **diccionario de datos**, un **versionado semántico** con política de cambio y baja, un error uniforme y una licencia de los datos. Ninguno existe hoy `[Seguro]`.
  - El riesgo de redistribución sin autorización (A4-07) queda mitigado, porque los datos son de la propia LMD `[Probable]`.
- **Por qué se mantiene Amarillo:** el diseño de base es reutilizable y los incumplimientos de A4 que quedan son de formalización (contrato, diccionario y versionado), no de rehacer la arquitectura. Las brechas de calidad, como el mock en producción, se valoran en 3.3.

### 3.2 UX y usabilidad: ROJO (antes Amarillo)
- A favor `[Seguro]`: combobox WAI-ARIA 1.2 completo, página 404 propia, buscador, menú horizontal y skip-link (solo en el hijo).
- En A2:2023 y B2:2017 hay 20 incumplimientos directos `[Seguro]` ([[Brechas - A2 2023 y B2 2017]]):
  - Cabecera fuera del SDD: logo de 150 px, sin nombre del organismo, selector de idioma que no funciona y cabecera no fija.
  - Menú de enlaces de interés incompleto: 3 de los 8 portales y sin las secciones Ventanillas ni Instituciones.
  - Pie con `href="#"`, sin isotipo y con íconos fuera de especificación.
  - `/mapa-del-sitio/` y `/sitemap.xml` devuelven 404, y no hay JSON-LD.
  - Faltan las herramientas obligatorias: imprimir, PDF y correo; tamaño de texto y contraste.
  - Plantillas del hijo sin migas, meta, canonical ni OG `[Probable]`, si el hijo es el tema activo.
  - HTML inválido: `<main>` anidado, `<ul>` con `<div>` como hijos y `<style>` dentro de `body`.
  - Ortografía sin tildes en las cadenas del hijo.
  - No existe `search.php` con conteo de resultados.
- Conviven tres sistemas visuales (Bootstrap 5.2.1, Kit SDD y Tailwind en tiempo de ejecución). Se carga `ssd-lib` en lugar de `sdd-lib` `[Probable]`.
- No se midió el contraste AA `[Seguro]` ausencia. Para B2 se recomienda AA diseñado contra WCAG 2.2, que cubre a la vez A2 cap. 7 y B2 `[Probable]`.
- **Por qué pasa a Rojo:** con el texto normativo ya leído, las brechas dejan de ser `[Probable]` y pasan a ser incumplimientos directos. Están en elementos que un auditor revisa a simple vista: cabecera, pie, menú de interés, mapa del sitio y herramientas. Con la evidencia actual, el portal no aprueba A2 ni B2.

### 3.3 Calidad y seguridad: ROJO (antes Amarillo)
- Correcto `[Seguro]`: nonces y capacidades en escrituras privilegiadas, JS que escapa las salidas y ningún enlace a `wp-login` en el tema.
- Secretos en texto claro en `wp_options`: el token del actualizador de GitHub (`theme-github-updater.php:79,246`) y la clave de la API del directorio (`directory-api.php:167`) `[Seguro]`. Los valores no se reproducen en este documento.
- El token se envía duplicado (Bearer y X-API-Key) `[Seguro]`.
- **Hay código de pruebas dentro del artefacto productivo**: `tests/test-live-metm-qa.php`, filtros de mock y fixtures usados como fallback en producción. Incumple A4 6.03.f `[Seguro]`.
- La API expone `data_source` y la cabecera `X-LMD-Data-Source` (A4 6.02.1.d). Además usa `permission_callback => '__return_true'` sin una excepción documentada (A4 6.02.e.ii) `[Seguro]`.
- `official-header` y `ssd-lib` se cargan en `@latest` sin SRI `[Seguro]`, y la actualización automática desde GitHub Releases añade un riesgo de cadena de suministro `[Probable]`.
- `$_POST` se lee sin `wp_unslash` (`organigrama-meta.php:157,176`; `carta-reporte-meta.php:119-128`) `[Seguro]`. El prefijo `LMD_` no sigue el estándar `lmd_` `[Seguro]`.
- No hay una suite de pruebas real: 3 scripts Node con `fs` y 1 script PHP contra METM real `[Seguro]`. El fix de provincia sigue sin commit y sin validación en navegador `[Seguro]`.
- No hay evidencia de la política de contraseñas con MFA (A2 5.05.o) ni de las demás medidas de A2 5.05: WAF, IDS/IPS, EDR, respaldos cifrados e informe anual de vulnerabilidades `[Seguro]` ausencia.
- **Por qué pasa a Rojo:** a los secretos en claro que ya se conocían se suman dos incumplimientos directos de A4 (código de pruebas en producción y mock presentado como origen) y la falta total de evidencia de los controles de A2 5.05. Sin suite de pruebas no se puede demostrar que las correcciones no rompan nada. En conjunto, esto bloquea la certificación.

### 3.4 Rendimiento y escalabilidad: ROJO (sin cambio)
- Tailwind Play CDN se carga de forma bloqueante en el `<head>` (`assets.php:191-307`) `[Seguro]`. Sin JS, la portada pierde la maquetación (B2 2.02-2.05) `[Seguro]`.
- Hay unos 8 dominios de terceros, cuando A2 5.04.2.ii pide reducirlos al mínimo `[Seguro]`.
- Hay dos `delete_transient` en cada llamada a provincias (`directory-api.php:640-641`) y se crea un transient por cada hash de consulta `[Seguro]` en código. El impacto real depende del servidor `[Especulando]`.
- A2:2023 no fija umbrales numéricos. Exige un **sistema de métricas** (5.04.2) con informes y optimización periódica, y ese sistema no existe `[Seguro]`.
- A favor `[Seguro]`: LRU en cliente y cabeceras Cache-Control con stale-while-revalidate.

### 3.5 Matriz de brechas OGTIC: `[Seguro]` con el texto normativo, salvo la A3:2014

| Norma | Estado en OGTIC | Resultado de la matriz | Bloqueos principales | Nota |
|---|---|---|---|---|
| NORTIC A2:2023 + B2:2017 | A2-2021 vencida; B2 no figura | 129 requisitos: 27 C · 39 P · 20 NC · 43 NV | Contenido ficticio; menú de interés; cabecera y pie según el SDD; mapa del sitio y sitemap; herramientas; HTML inválido; documentos institucionales | [[Brechas - A2 2023 y B2 2017]] |
| NORTIC E1:2026 | E1-2022 vencida | Forma parte de los 90 de A4 + E1: 1 C · 6 P · 1 NC · 34 NV | Plan de Medios Sociales, Plan de Crisis y registro de cuentas con MFA. Sin período de adecuación | [[Brechas - A4 2024 y E1 2026]] |
| NORTIC A4:2024 | No figura | 48 requisitos: 16 C · 12 P · 5 NC · 15 NV (A4 + E1 = 90: 17 C · 18 P · 6 NC · 49 NV) | X-Road, acuerdo y SLA **reevaluados como probablemente no aplicables** al flujo con METM, por ser intrainstitucional (por confirmar con la OGTIC). Siguen pendientes el contrato OpenAPI, el diccionario de datos y el versionado | [[Brechas - A4 2024 y E1 2026]] |
| NORTIC A3 (guía A3-2:2018) | A3-2014 activa hasta el 01/04/2027 | 30 requisitos: 9 C · 3 P · 1 NC · 17 NV | Falta el texto de la A3:2014; los títulos no llevan "LMD"; metadatos incompletos en el backoffice | [[Brechas - A3 2018]] |
| Kit SDD | — | Clases diluidas por Tailwind y Bootstrap; `ssd-lib` en `@latest` | — | [[Brechas - A2 2023 y B2 2017]] |

**Requisitos fuera del alcance actual (dependen de `/transparencia`, Joomla), pendientes de una fase posterior:**

| Norma | Requisitos | Impacto en la certificación |
|---|---|---|
| A2:2023 | C10 (Transparencia en el menú principal), C15-C17 (19 secciones según DIGEIG, enlace a transparencia.gob.do, versión móvil), S2 (ruta `dominio/transparencia`), más los informes de pauta que E1 remite a transparencia (E1-11) | **Alto.** A2 incluye la transparencia dentro de su alcance. Recertificar sin ella puede dejar la evaluación incompleta o rechazada `[Probable]`. **Hay que confirmar con la OGTIC si se puede excluir** y con DIGEIG cuál es la resolución vigente |
| A3 (A3-2:2018) | R09 (sección "Datos Abiertos" en transparencia, hoy en Cumple), R15 (campo Fuente apuntando a transparencia), R20 (recursos descargables alojados en `/transparencia`, phocadownload), D4 (continuidad de las URL) | **Medio-alto.** La renovación de A3 depende de recursos alojados en Joomla. Cualquier cambio allí puede romper enlaces de datos.gob.do. Se recomienda congelar las URL de `/transparencia` hasta la renovación `[Probable]` |

## 4. Diagnóstico por Semáforo y Cuellos de Botella

| Eje | Semáforo | Cambio | Motivo principal |
|---|---|---|---|
| Propuesta de valor | Rojo | **Amarillo → Rojo** | Contenido ficticio; "100%", "A+" y "98.4%" sin fuente; sello A2 vencido visible en producción |
| Canales y performance | Rojo | = | Ningún canal medible. La corrección de datos abiertos (2018-2026) no mueve el semáforo |
| Embudos de conversión | Rojo | = | Sin eventos, suscripción, RSS ni la herramienta estadística de A2 5.04.3 |
| CRM y retención | Rojo | = | Sin boletín ni alertas; sin Plan de Medios Sociales ni Plan de Crisis (E1) |
| Stack y arquitectura | Amarillo | = | Diseño REST mayormente conforme a A4. METM es intrainstitucional; faltan el contrato, el diccionario y el versionado |
| UX y usabilidad | Rojo | **Amarillo → Rojo** | 20 incumplimientos directos de A2/B2 en elementos visibles de la auditoría |
| Calidad y seguridad | Rojo | **Amarillo → Rojo** | Secretos en claro; código de pruebas y mock en producción; sin suite de pruebas ni controles de A2 5.05 |
| Rendimiento y escalabilidad | Rojo | = | Tailwind Play CDN bloqueante; CDN sin versión ni SRI; sin sistema de métricas |

**Cuellos de botella, de mayor a menor impacto:**
1. **Integridad y sellos.** El contenido ficticio, las afirmaciones sin fuente, el sello A2 vencido en la home y el mock marcado como `origin` pueden publicar información no oficial a nombre de la LMD `[Seguro]`. Es el mayor riesgo reputacional y lo primero que vería un auditor.
2. **Plazo duro de A3.** La única certificación activa vence el 01/04/2027, dentro de unos 4,5 meses. Todavía no se tiene el texto de la A3:2014 ni acceso al backoffice de datos.gob.do, y los recursos dependen de `/transparencia`, que está fuera de alcance `[Seguro]`.
3. **Evidencia documental institucional.** Sin la Política de Gestión de Portales, el CIGETIC por resolución, la política de accesibilidad AA, la política de contraseñas con MFA, el plan de métricas (SUS ≥ 70) y los planes de Medios Sociales y de Crisis, no se puede certificar A2 ni E1, aunque el código sea perfecto `[Seguro]`.
4. **Conformidad de interfaz (A2 y B2).** Cabecera y pie según el SDD, menú de interés, mapa del sitio y sitemap, herramientas, HTML y accesibilidad AA `[Seguro]`.
5. **Alcance de A2 frente a `/transparencia`.** Si la OGTIC no permite excluir la transparencia, la recertificación de A2 necesita una fase Joomla que hoy no está planificada `[Probable]`.
6. **Secretos y cadena de suministro.** Tokens en claro, autoactualización desde GitHub, CDN `@latest` sin SRI y código de pruebas en el artefacto productivo `[Seguro]`.
7. **Gobernanza externa.** Falta saber si la LMD está obligada por A4 y E1, y cómo trata la OGTIC el intercambio intrainstitucional con METM. Sigue abierta la incidencia 404 `rest_no_route` del 2026-11-06, y siguen sin cerrar los riesgos de servidor SEC-05 (BIND9, prioridad ALTA), SEC-07 y SEC-08 `[Seguro]` según el vault.

**Factor mitigante:** la relación con el cliente está activa, el dueño es el punto focal, la LMD ya publica datos abiertos vivos (2018-2026), METM es un activo propio de la LMD y el patrón de interoperabilidad funciona `[Seguro]`. Muchas de las brechas de A2 requieren poco esfuerzo `[Probable]`.

## 5. Recomendación Formal de Plan y Próximos Pasos

**Plan recomendado: Hibrido-360, orientado a recertificar NORTIC** dentro del alcance WordPress de `lmd.gob.do`. Combina tres frentes:
- Remediación técnica: integridad, conformidad A2/B2, seguridad y rendimiento.
- Gobernanza documental: CIGETIC, políticas y planes.
- Una capa mínima de medición.

Paid media no aplica. Ninguna acción de Nivel 3 (cambios en producción, deploy, rotación de credenciales, compromisos legales o activación pública) se ejecuta sin la confirmación explícita del dueño o la CEO. Producción se trata solo en lectura.

**Orden de certificación recomendado:**
1. **A2:2023 + B2 (AA sobre WCAG 2.2).** Es la base de las demás: E1:2026 remite a A2 para el CIGETIC y la transparencia. Está condicionada a que la OGTIC confirme si `/transparencia` se puede excluir de la evaluación.
2. **E1:2026**, que no tiene período de adecuación.
3. **Renovación de A3 antes del 01/04/2027.** Su trabajo no requiere código y avanza en paralelo desde la ola P0 para no perder el plazo.
4. **A4 al final.** Primero hay que confirmar con Jurídica si la LMD está obligada o la adopta de forma voluntaria, y con la OGTIC si el intercambio intrainstitucional con METM sirve para certificar.

**Hitos objetivo.** Las fechas son `[Especulando]` mientras no se conozcan los plazos de tramitación de "Cómo solicitar" de la OGTIC.

| Hito | Fecha objetivo |
|---|---|
| Ola P0 cerrada | 2026-12-31 |
| Ola P1 cerrada y solicitud de A2:2023 + B2 | 2027-02-28 |
| Solicitud de renovación de A3 | A más tardar el 2027-03-01, con margen antes del 01/04/2027 |
| Solicitud de E1:2026 | 2027-03-31, si Comunicaciones entrega el paquete documental |
| Ola P2 (A4 y madurez) y fase de `/transparencia` | Desde 2027-04 |

### 5.1 Backlog priorizado por olas

**Ola P0: sin código** (configuración, contenido y documentos; diciembre de 2026). Todo lo que toque producción requiere aprobación (Nivel 3).

| Prioridad | Acción | Responsable | Métrica de cierre | Nivel |
|---|---|---|---|---|
| P0-1 | Neutralizar el contenido ficticio desde el administrador: publicar noticias, banners y cifras reales con fuente para que el código de relleno no se muestre. Retirar "98.4%", "100%" y "A+" si no tienen fuente | Dueño (punto focal) con Comunicaciones de la LMD; strategy-consultant | 0 contenidos ficticios o cifras sin fuente visibles en producción | 3 |
| P0-2 | Sellos: despublicar los CPT `certificacion` de A2-2021 y E1-2022, que están vencidos, y verificar a mano el estado en nortic.ogtic.gob.do | Dueño; account-lead | 0 sellos vencidos visibles; estado en la OGTIC confirmado con captura | 3 |
| P0-3 | Enlaces `#` y datos de contacto desde el Customizer: Términos, Privacidad, FAQ, correo (quitar `info@ogtic.gob.do`), dirección y redes oficiales | Dueño; account-lead | 0 `href="#"` en el pie; contactos de la LMD correctos | 3 |
| P0-4 | Paquete documental institucional: Política de Gestión de Portales, resolución del CIGETIC, política de accesibilidad con AA declarado, política de contraseñas con MFA y plan de métricas (SUS ≥ 70 y 5.04.2). En paralelo, paquete E1: Plan de Medios Sociales, Plan de Crisis y registro de cuentas con MFA | account-lead; LMD (MAE, TIC, Planificación, Comunicaciones, Jurídica) | Documentos firmados y archivados en el vault | 3 |
| P0-5 | Datos abiertos (A3): obtener acceso al backoffice de datos.gob.do; añadir "LMD" a los títulos de los 3 conjuntos y subir la versión; alinear la fecha de actualización con la cobertura; completar Fuente, Autor, Mantenedor, Periodicidad y Etiquetas; congelar las URL de los recursos alojados en `/transparencia` hasta la renovación | Dueño; Oficial OAI de la LMD; data-analyst | R10 en Cumple; metadatos completos en los 3 conjuntos | 3 |
| P0-6 | Cerrar los insumos pendientes: texto de la A3:2014; consulta a Jurídica sobre A4 y E1; versión y alcance que evaluará la OGTIC (si excluye `/transparencia` y cómo trata el intercambio con METM); tema activo en producción; exportación en solo lectura de `theme_mods`, menús y plugins | Dueño; account-lead; architect | Preguntas abiertas respondidas; unos 15 NV de A2 reclasificados | 1 |

**Ola P1: código** (plantillas, SDD, sitemap, accesibilidad, rendimiento y secretos; enero y febrero de 2027). Sigue el flujo `/feature` o `/fix`: Spec, UX y ADR aprobados antes de implementar.

| Prioridad | Acción | Responsable | Métrica de cierre | Nivel |
|---|---|---|---|---|
| P1-1 | Integridad en código: eliminar el relleno ficticio y la función de mantenimiento 503; añadir un campo de vigencia al CPT de sellos y ocultar los vencidos; hacer que el fallback mock responda 503 o un `data_source` honesto; sacar los mocks y `tests/` del artefacto productivo | backend-dev; qa-engineer | 0 rutas de código que publiquen datos ficticios; pruebas unitarias | 3 |
| P1-2 | Plantillas del hijo: migas, meta description, canonical, OG y `search.php` con conteo y aviso de consulta vacía | frontend-dev | U4, U19, U20, E3 y E5 en Cumple | 2 |
| P1-3 | Cabecera y pie según el SDD; menú de interés completo (Ventanillas, los 8 Portales e Instituciones); isotipo; íconos sociales oficiales; ortografía con tildes; migración de `ssd-lib` a `sdd-lib` | ux-designer; frontend-dev | D5, D6, D15, D16, C3 y U9 en Cumple | 2 |
| P1-4 | Mapa del sitio HTML, `sitemap.xml` y JSON-LD `Organization` con `sameAs` | backend-dev | E6, E8 y E11 en Cumple; 200 en producción tras el deploy | 2 |
| P1-5 | Accesibilidad AA (WCAG 2.2): barra de imprimir, PDF y correo; tamaño de texto y contraste; HTML válido; `width` y `height` en las imágenes; ARIA; pausa en los carruseles; foco visible; auditoría de contraste y zoom al 200% | ux-designer; frontend-dev; qa-engineer | Validador HTML sin errores; axe sin errores críticos; contraste AA aprobado | 2 |
| P1-6 | Rendimiento: compilar Tailwind, fijar versiones con SRI, reducir los dominios de terceros, optimizar los transients y definir el sistema de métricas de 5.04.2 | frontend-dev; backend-dev; data-analyst | 0 recursos bloqueantes sin SRI; línea base de LCP y TTFB | 2 |
| P1-7 | Secretos: token M2M solo desde constante o variable de entorno, sin doble envío y rotado con acta; evaluar desactivar la autoactualización desde GitHub; añadir `wp_unslash` | architect; backend-dev | 0 secretos en BD; acta de rotación | 3 |
| P1-8 | Medición con consentimiento (Ley 172-13) y eventos del embudo del directorio, para cumplir A2 5.04.3 | data-analyst | Plan aprobado; 0 cookies antes del consentimiento | 3 |
| P1-9 | Commit y validación en navegador del fix de provincia; cierre de la incidencia 404 `rest_no_route` | frontend-dev; qa-engineer | QA APROBADO; endpoint en 200 | 3 |
| P1-10 | Portal para E1: página de reglas de participación; una sola fuente de enlaces sociales con allowlist; logo oficial de X; confirmar que la línea de WhatsApp es institucional | ux-designer; frontend-dev; Jurídica | E1-01, E1-02 y E1-08 en Cumple | 2 |

**Ola P2: después de las solicitudes de A2, B2, E1 y A3** (desde abril de 2027).

| Prioridad | Acción | Responsable | Métrica de cierre | Nivel |
|---|---|---|---|---|
| P2-1 | Ruta de A4. Con la decisión de Jurídica y la respuesta de la OGTIC sobre el intercambio intrainstitucional con METM, definir si A4 aplica. Si se exige un intercambio por la PUI con otro organismo, planificar la vinculación a X-Road | account-lead; Jurídica; TIC; architect | Decisión documentada en el vault; si aplica, constancia de intercambio por la PUI | 3 |
| P2-2 | OpenAPI 3.1 de `lmd/v1` con diccionario de datos, DCAT v2, recurso `/entidades/{id}`, error uniforme, versionado semántico con política de cambio y baja, y licencia de los datos. Es obligatorio en A4 aunque el intercambio sea interno | architect; backend-dev | Contrato publicado; A4-19, A4-20 y A4-44 en Cumple | 2 |
| P2-3 | Publicar el directorio de municipios y juntas como dataset CSV/JSON con licencia ODbL en datos.gob.do | architect; data-analyst; Oficial OAI | Cuarto conjunto publicado | 3 |
| P2-4 | Saneamiento: prefijo `lmd_`, desacoplar el padre del hijo y crear una suite de pruebas real | backend-dev; frontend-dev; code-reviewer | Revisión sin hallazgos Bloqueantes | 2 |
| P2-5 | Retención: boletín, RSS y alertas por audiencia | strategy-consultant; copywriter | Suscriptores activos | 3 |
| P2-6 | Fase `/transparencia` (Joomla): incorporar al alcance los requisitos de A2 4.02.c y 4.03-4.04 y la continuidad de las URL de A3. Se adelanta a P1 si la OGTIC no permite excluirla de A2 | Dueño; architect; account-lead | Alcance y plan aprobados | 3 |
| Siguiente etapa | Pasar a `/estructura` (Etapa E de RESPIRA) con este perfil, las 3 matrices y las respuestas a las preguntas abiertas | operations-director | Artefacto de Estructura persistido | 2 |

### 5.2 Lo NO verificado
- El estado de las certificaciones en la OGTIC: la página mostró un aviso de error y hay que verificarlo a mano.
- El estado real de producción de `https://lmd.gob.do`: tema activo, plugins, `theme_mods`, menús y sellos publicados.
- Si el fallback mock y el relleno ficticio se muestran hoy al público. El sello A2 vencido sí lo confirmó el dueño.
- Si google-site-kit está activo y si hay GA4 sin consentimiento.
- Tráfico, SEO, cuentas sociales (MFA y administradores), TTFB y Core Web Vitals.
- El texto de la NORTIC A3:2014 y los metadatos internos de los 3 conjuntos en datos.gob.do.
- El contraste AA, el zoom al 200% y las pruebas con lector de pantalla.
- La infraestructura que exige A2 5.05 (TLS, WAF, IDS/IPS, EDR y respaldos) y el estado de SEC-05, SEC-07 y SEC-08.
- El comportamiento en runtime del fix de provincia.
- `/transparencia` (Joomla), que está fuera del alcance actual y no se auditó.

### 5.3 Preguntas abiertas para el dueño

**Preguntas abiertas:**
- Texto de la A3:2014.
- Obligatoriedad de A4 y E1 para la LMD, a consultar con Jurídica.
- Versión de cada norma que evaluará la OGTIC y alcance de la evaluación: si puede excluir `/transparencia` y si el intercambio con METM cuenta como interoperabilidad entre organismos.
- Plazos y costos del trámite "Cómo solicitar" de la OGTIC.
- Acceso al backoffice de datos.gob.do (cuenta `lmd2`).
- Tema activo en producción.

Pendientes de la cuenta:
1. Contrato, presupuesto y stakeholders de la LMD (MAE, TIC, Comunicaciones, OAI y Jurídica).
2. Estado de activación del plugin metm-api-directorio en producción y su acta.
3. Autorización para hacer commit y deploy del fix de provincia.
4. Aprobación para crear una Memoria-Cuenta propia del portal, separada de METM e ICAM.

Resueltas en v2 y v2.1:
- Punto focal: el dueño.
- Meta: recertificar NORTIC.
- Certificaciones vigentes: ver la sección 1, pendientes de verificar a mano.
- Pertenencia de METM: es un proyecto de la LMD.
- Alcance: WordPress de `lmd.gob.do`, con `/transparencia` fuera por ahora.

**Estado:** propuesta consolidada actualizada (Etapa R, Revelación, v2.1). **Requiere la aprobación de la CEO o del dueño** para el plan Hibrido-360 orientado a la recertificación, para el orden de certificación y para todas las acciones de Nivel 3 (P0-1 a P0-5, P1-1, P1-7 a P1-9, P2-1, P2-3, P2-5 y P2-6) antes de ejecutarlas.

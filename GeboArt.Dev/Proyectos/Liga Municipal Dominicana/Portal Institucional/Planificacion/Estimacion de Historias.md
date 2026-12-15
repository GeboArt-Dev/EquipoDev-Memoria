---
tags: [portal-institucional-lmd, planificacion]
tipo: estimacion-historias
etapa_respira: "Planificacion (P), tramo product-owner"
fecha: 2026-11-19
estado: propuesta para aprobacion del dueno
---

# Estimación de Historias: Portal Institucional LMD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido]] · Medición: [[Matriz de Eventos de Medicion]] · UX: [[Narrativa-y-UX]] · Perfil: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Decisiones: [[Decision - Aprobacion Revelacion 2026-11-19]] · [[Decision - Aprobacion Estructura 2026-11-19]] · [[Decision - Aprobacion ADR Sistema 2026-11-19]]

**Diagnóstico.** El ADR aprobado define 25 épicas y 20 criterios de aceptación. Lo que limita el calendario no es la capacidad de los agentes para escribir código, sino tres factores:
- Las aprobaciones del dueño: Specs, UX y ADR de feature, además de cada acción de Nivel 3.
- Las dependencias externas: Jurídica, TIC, Comunicaciones y el equipo METM.
- El plazo duro de A3, que no depende de ninguna línea de código.

El backlog suma **432 puntos**, con **183 puntos Must de código en P1**. Esos 183 puntos solo caben entre el 2027-01-04 y el 2027-02-26 si se cumple el supuesto de capacidad de §2.1 `[Especulando]`.

Taxonomía: `[Seguro]` verificado en el vault o el código · `[Probable]` inferencia con alta confianza · `[Especulando]` hipótesis sin contrastar.

---

## 0. Supuestos de estimación

| # | Supuesto | Certeza |
|---|---|---|
| S-1 | Los puntos de historia (Fibonacci 1, 2, 3, 5, 8, 13) miden complejidad y esfuerzo relativos. Una historia de código incluye la implementación, sus pruebas unitarias, el informe de QA y la revisión, según la Definition of Done global | `[Seguro]` (regla del equipo) |
| S-2 | Historia de referencia: **HU-15.2 Migas = 3 pts** (un template tag, JSON-LD `BreadcrumbList` y sus pruebas) | Convención de esta estimación |
| S-3 | La preparación de cada feature (Spec, UX y ADR de feature) se estima aparte, en las historias HU-PR1 a HU-PR3 (P1) y HU-PR4 a HU-PR5 (P2). En diciembre de 2026 se hace la preparación de P1, que no es código y por tanto es compatible con la regla "P0 sin código" | `[Probable]` |
| S-4 | Hay dos bolsas de capacidad: **A** (agentes: product-owner, ux-designer, architect, backend-dev, frontend-dev, qa-engineer y code-reviewer) y **B** (dueño y externos: Jurídica, TIC, Comunicaciones, METM, Oficial OAI y MAE). En la bolsa B, los puntos miden el esfuerzo de gestión y coordinación, no el tiempo que tardan los terceros en responder | `[Probable]` |
| S-5 | Todas las historias de código llevan qa-engineer y code-reviewer, aunque la ficha nombre solo el rol principal | `[Seguro]` (flujo obligatorio) |
| S-6 | Las estimaciones no incluyen las rondas de observaciones de la OGTIC. Para ellas se reserva capacidad en los sprints S9 a S11 | `[Especulando]` (no se conoce el plazo de la OGTIC) |
| S-7 | Para validar en runtime hace falta el entorno aislado (Q5 del ADR). Sin él, la validación se limita a `php -l` y a los tests de node, y no se afirma ningún comportamiento en runtime | `[Seguro]` (instrucciones del proyecto) |
| S-8 | No se estiman costos ni horas, solo puntos | `[Seguro]` (encargo) |

---

## 1. Backlog por épica

Formato de ficha: **ID · Título** · MoSCoW · Puntos · Bolsa · Rol responsable · Dependencias · Sprint.

### Ola P0: decisiones e insumos, sin código (2026-11-23 a 2026-12-31)

#### EP-00 · Aprobación del ADR

**HU-00.1 · Registro de la aprobación del ADR** · Must · 1 · B · dueño · — · **Hecho (2026-11-19)**
Como dueño, quiero dejar registrada la aprobación de DS-01 a DS-15, para que ningún rol empiece sin ese insumo.
- Dado el ADR Híbrido, cuando el dueño lo aprueba, entonces existe la nota "Decision - Aprobacion ADR Sistema 2026-11-19" en `Decisiones/` `[Seguro]`.

**HU-00.2 · Ajuste del ADR y de la Matriz de medición a GA4** · Must · 3 · A · architect + data-analyst · HU-00.1 · S1
Como dueño, quiero que el ADR y la Matriz reflejen la decisión de usar GA4 con Consent Mode v2, para que frontend-dev y backend-dev no implementen la opción de Matomo, que ya está descartada.
- Dado el ADR, cuando se revisan DS-13, §2.1, §2.4, §4.2, §4.3, §4.5 y la vista de componentes, entonces hay 0 menciones de Matomo como opción vigente, `medicion.proveedor` solo admite `ninguno | ga4`, se eliminan `matomo_url`, `matomo_site_id` y `modo_previo_consentimiento = matomo_sin_cookies`, y el ID de medición se documenta como **constante de configuración**, no como opción editable. Hoy el esquema §2.4 lo guarda en `lmd_portal_options` `[Seguro]` y la decisión lo contradice.
- Dada la Matriz, cuando se revisa la §2.4, entonces se eliminan `texto_tamano_cambio` y `contraste_cambio`, y K9 se calcula solo con `herramienta_imprimir`, `herramienta_pdf` y `herramienta_correo`.
- Dada la Matriz, cuando se revisa cada evento, entonces ningún nombre de evento ni de parámetro supera 40 caracteres, ningún evento tiene más de 25 parámetros, ningún valor de texto supera 100 caracteres y las dimensiones personalizadas están listadas con un total ≤ 50. Los límites de GA4 son `[Probable]` y data-analyst los verifica en la documentación oficial de Google.
- Dada la Matriz, cuando se revisan los principios 8 y 2.8, entonces:
  - `origen_datos` se reconcilia con `meta.frescura` y no con `data_source` ni `X-LMD-Data-Source`, que el ADR retira `[Seguro]`.
  - `provincia_id` se sustituye por el código ONE de dos dígitos, siguiendo DS-05 `[Seguro]`.
  - `consentimiento_decision` deja de registrarse "siempre": con el modo básico no se envía nada antes del consentimiento. K17 se redefine o se retira y se deja constancia del cambio `[Seguro]` (contradicción entre la Matriz §2.8 y la Decisión).

#### EP-01 · Inventario de producción

**HU-01.1 · Inventario de producción en solo lectura** · Must · 5 · B · dueño (con TIC) · HU-00.1 · S1
Como architect, quiero conocer el estado real de producción, para que la migración de opciones no pierda configuración (R1).
- Dado el acceso de solo lectura, cuando se hace el inventario, entonces queda una nota en el vault con: tema activo, export de `theme_mods` del padre, menús, plugins activos (en especial Site Kit y cualquier plugin SEO), CPT `certificacion` publicados con su norma y su vigencia, y existencia de las constantes de secretos (sí o no, **sin valores**).
- Dado el inventario, cuando se revisa, entonces no contiene ningún secreto (0 tokens ni claves).

#### EP-02 · Plan de rotación de secretos

**HU-02.1 · Plan y acta de rotación** · Must · 3 · B · dueño + TIC · HU-01.1 · S2
Como dueño, quiero un plan de rotación de la clave de METM y del token de GitHub, para retirar de forma segura los secretos que estuvieron en `wp_options`.
- Dado el plan, cuando se aprueba, entonces incluye la ventana coordinada con METM, la prueba en staging, el responsable, la vuelta atrás y el borrado posterior de las opciones. Cada paso que toque producción está marcado como Nivel 3.

#### EP-03 · Acuerdo técnico con METM

**HU-03.1 · Contrato confirmado con METM** · Must · 5 · B · architect + equipo METM · HU-00.1 · S1-S2
Como backend-dev, quiero el contrato de METM confirmado, para implementar el directorio sin adivinar parámetros.
- Dado el anexo de §3.8, cuando METM responde, entonces están confirmados por escrito: la cabecera de autenticación (una sola), los nombres de parámetros, la presencia de `codigo_oficial`, la existencia o ausencia de `actualizado_en`, la ruta `entidades/{id}` y los hosts de ficha permitidos.
- Dada una respuesta negativa sobre `actualizado_en`, cuando se registra, entonces EP-37 queda bloqueada y documentada (R2).

#### EP-04 · Medición con GA4

**HU-04.1 · Textos legales de medición aprobados** · Must · 5 · B · Jurídica + contenido/Comunicaciones · HU-01.1 · S2-S3
Como persona que visita el portal, quiero un aviso de cookies claro y una política de privacidad, para decidir si acepto la medición (Ley 172-13).
- Dado el borrador del equipo, cuando Jurídica lo revisa, entonces quedan aprobados por escrito: el microcopy del banner (dos opciones), la política de privacidad con la tabla de cookies de GA4 (`_ga*`), la retención de 2 meses, la ausencia de User-ID y de Google Signals, y el tratamiento de la transferencia internacional.
- Dada la aprobación, cuando se fecha, entonces la fecha es ≤ 2026-12-31. Si es posterior, S6 queda en riesgo (RC-4).

**HU-04.2 · Propiedad GA4 e ID de medición** · Must · 2 · B · dueño + TIC · HU-04.1 · S3
Como backend-dev, quiero el ID de medición entregado como constante de configuración, para no escribirlo en el código ni en la base de datos.
- Dada la propiedad GA4 creada por la LMD, cuando TIC la configura, entonces la retención es de 2 meses, Google Signals está desactivado, no hay vínculos publicitarios y el ID está disponible para `wp-config.php` en staging. La activación en producción es Nivel 3 y se hace en HU-T9.

#### EP-05 · Indicadores y catálogo ONE

**HU-05.1 · Fichas de 3 a 4 indicadores** · Should · 5 · B · data-analyst + Planificación/Comunicaciones · HU-00.1 · S2-S3
Como persona fiscalizadora, quiero cifras con fuente, fecha de corte y umbral de frescura, para poder auditarlas.
- Dado cada indicador propuesto, cuando se documenta, entonces tiene los 6 campos `required` del esquema §2.5 y un responsable de carga (Q4). Un indicador sin fuente con URL `https` no entra.

**HU-05.2 · Catálogo ONE de provincias verificado** · Should · 2 · A · data-analyst · — · S2
Como persona usuaria del directorio, quiero que el selector use la división territorial oficial, para encontrar mi provincia.
- Dado el catálogo estático (`inc/home.php:307-340`), cuando se contrasta con la ONE, entonces las 32 demarcaciones tienen código ONE de dos dígitos, nombre oficial, fuente y fecha declaradas.

#### Historias transversales de P0 (no son épicas del ADR; vienen del Perfil, P0-1 a P0-6)

**HU-T1 · Neutralizar en producción el contenido ficticio, los sellos vencidos y los enlaces `#`** · Must · 3 · B · dueño + contenido/Comunicaciones · HU-01.1 · S1
Como LMD, quiero que producción deje de mostrar cifras sin fuente y sellos vencidos, para reducir el riesgo reputacional antes de que exista el código nuevo.
- Dado el administrador de producción (Nivel 3), cuando se ejecuta la acción, entonces hay 0 cifras "98.4%", "100%" o "A+" visibles, 0 sellos A2-2021 o E1-2022 publicados, 0 apariciones de `info@ogtic.gob.do` y 0 `href="#"` en el pie. La evidencia son capturas fechadas.

**HU-T2 · Preparación de la renovación de A3** · Must · 8 · B · dueño + Oficial OAI · Acceso al backoffice de datos.gob.do · S1-S6
Como LMD, quiero los 3 conjuntos de datos abiertos con metadatos completos, para renovar A3 antes de que venza.
- Dado el acceso al backoffice, cuando se editan los conjuntos, entonces los 3 llevan "LMD" en el título, la fecha de actualización coincide con la cobertura, y tienen completos Fuente, Autor, Mantenedor, Periodicidad y Etiquetas.
- Dado que no hay acceso al backoffice al 2027-01-15, cuando se evalúa, entonces el dueño decide si presentar la solicitud solo con lo observable públicamente y deja constancia en `Decisiones/`.
- Dado `/transparencia`, cuando se prepara el expediente, entonces se congelan las URL de los recursos enlazados hasta la renovación.

**HU-T4 · Paquete documental de A2** · Must · 8 · B · dueño + Jurídica + MAE/TIC/Planificación · — · S1-S6
Como LMD, quiero la Política de Gestión de Portales, la resolución del CIGETIC, la política de accesibilidad AA, la política de contraseñas con MFA y el plan de métricas, para presentar la solicitud de A2 y B2.
- Dados los 5 documentos, cuando se firman, entonces están archivados en el vault con fecha ≤ 2027-02-26.

**HU-T5 · Redacción de Términos de uso y de la Política de privacidad** · Must · 3 · A · contenido/Comunicaciones (redacta el equipo) + Jurídica (aprueba) · HU-04.1 · S2
Como persona que visita el portal, quiero páginas legales reales, para que el pie no tenga enlaces vacíos.
- Dados los textos aprobados, cuando se crean las páginas en staging, entonces sus IDs se pueden asignar en `enlaces_legales` y el pie renderiza 0 enlaces legales vacíos.

**HU-T6 · Recepción del paquete de marca** · Should · 2 · B · contenido/Comunicaciones · [[Solicitud a Comunicaciones - Marca Institucional]] · ≤ 2027-01-29
Como ux-designer, quiero el logo y el isotipo vectoriales oficiales, para cerrar la cabecera y el pie según el SDD.
- Dada la fecha límite del 2027-01-29, cuando Comunicaciones no ha entregado, entonces se sigue con el logo provisional (regla aprobada) y HU-20.4 pasa a S9.

**HU-PR1 · Specs de feature de P1** · Must · 8 · A · product-owner · HU-00.2, HU-01.1 · S1-S2
Como Tech Lead, quiero las Specs de las épicas EP-10 a EP-20 agrupadas en un máximo de 7 notas, para que el dueño las apruebe antes del 2026-12-31.
- Dadas las épicas, cuando se redactan las Specs, entonces cada una está en `Specs/Spec - <feature>.md`, trazada a los CA-01 a CA-20 que le corresponden, y aprobada con fecha ≤ 2026-12-18.

**HU-PR2 · UX de feature de P1** · Must · 13 · A · ux-designer · HU-PR1 · S2-S3
Como frontend-dev, quiero el diseño de cabecera y pie (SDD), portada D4 con los dos estilos de Actualidad, barra de herramientas, banner de consentimiento, búsqueda, migas y mapa del sitio, para implementar sin rediseñar.
- Dados los 5 a 7 entregables de `UX/UX - <feature>.md`, cuando el dueño los revisa, entonces están aprobados con fecha ≤ 2026-12-31 y cada estado (vacío, error, desactualizado, sin JS) tiene su microcopy.

**HU-PR3 · ADR de feature de P1** · Must · 8 · A · architect · HU-PR1, HU-PR2 (si hay interfaz) · S2-S3
Como backend-dev, quiero un ADR por feature, para implementar con los contratos ya fijados.
- Dadas las Specs aprobadas, cuando se redactan los ADR, entonces existen como `ADR/ADR <NNN> - <feature>.md` y están aprobados con fecha ≤ 2026-12-31.

### Ola P1: código para la recertificación de A2 y B2 (enero y febrero de 2027; colchón en marzo)

#### EP-10 · Frontera padre/hijo y opciones

**HU-10.1 · Un solo `<main>` y catálogo de template tags en el padre** · Must · 8 · A · backend-dev + frontend-dev · HU-PR3 · S4
Como persona que usa un lector de pantalla, quiero un único contenido principal por página, para saltar a él sin ambigüedad.
- Dado el hijo activo, cuando se renderizan la portada, una página, una noticia, la búsqueda y la 404, entonces cada HTML tiene exactamente 1 `<main id="contenido">` y 1 `<h1>`, y el validador HTML da 0 errores de anidamiento (CA-05).
- Dado el padre, cuando se busca `liga-municipal-dominicana-child`, entonces hay 0 coincidencias (CA-03).

**HU-10.2 · Hijo reescrito sobre el catálogo** · Must · 8 · A · frontend-dev · HU-10.1 · S4
Como dueño, quiero que el hijo solo contenga plantillas y estilos, para poder evolucionarlo sin romper la lógica.
- Dado el `functions.php` del hijo, cuando se inspecciona, entonces hay 0 coincidencias de `add_filter|register_|WP_Query|get_option|get_theme_mod` (CA-04).
- Dada cualquier página, cuando se inspecciona la red, entonces el `style.css` del hijo se carga 1 vez y la hoja del padre se carga por sus handles propios.

**HU-10.3 · `lmd_portal_options` editable en el Customizer** · Must · 8 · A · backend-dev · HU-10.1 · S4
Como editor de la LMD, quiero que la configuración del portal sobreviva a un cambio de tema activo, para no perderla al activar el hijo (R1).
- Dado un valor guardado en el panel "Portal LMD", cuando se cambia el tema activo y se vuelve atrás, entonces el valor se conserva.
- Dada una URL `#`, un dominio no permitido o una clave extra, cuando se guarda, entonces se rechaza con un mensaje en español (caso PHPUnit 12).
- Dado un campo vacío, cuando se renderiza, entonces el bloque no aparece (0 valores por defecto ficticios).

**HU-10.4 · Migración de opciones con `--dry-run`** · Must · 5 · A · backend-dev · HU-10.3, HU-01.1 · S4
Como dueño, quiero simular la migración antes de ejecutarla, para aprobarla con datos (Nivel 3).
- Dados los `theme_mods` del inventario, cuando se ejecuta `--dry-run`, entonces hay 0 escrituras en la base de datos y un informe con las claves que se migran y las que se descartan (caso PHPUnit 13).
- Dadas las claves `lmd_stats_*`, un correo `@ogtic.gob.do` o una URL `#`, cuando se migra, entonces no se copian.
- Dada una segunda ejecución, cuando se compara el resultado, entonces es idéntico (idempotente).

#### EP-11 · Integridad

**HU-11.1 · Fuera mock y relleno; 503 honesto** · Must · 5 · A · backend-dev · HU-10.1 · S4
Como ciudadana, quiero que el portal nunca muestre datos inventados como oficiales, para confiar en lo que leo.
- Dado el artefacto, cuando se ejecuta el grep de CA-01 y CA-02, entonces hay 0 coincidencias.
- Dado METM caído y sin caché, cuando se consulta `/directorio/provincias` o `/directorio/entidades`, entonces la respuesta es 503 `lmd_directorio_no_disponible` con `Retry-After: 30` (CA-06).

**HU-11.2 · Sellos con vigencia** · Must · 5 · A · backend-dev · HU-10.3 · S5
Como persona fiscalizadora, quiero ver solo sellos vigentes y verificados, para no ser inducida a error.
- Dado un sello con `hoy > vencimiento` o sin fecha de verificación, cuando se renderiza el pie, entonces no aparece, y tampoco aparece el texto "No hay certificaciones registradas." (CA-08).
- Dado un sello que vence en ≤ 90 días, cuando un administrador entra al panel, entonces ve un aviso interno que el público no ve.

**HU-11.3 · CPT `lmd_indicador` con regla de render** · Must · 8 · A · backend-dev · HU-10.3 · S5
Como editor, quiero cargar cifras con fuente y fecha de corte y conservar su historial, para que cada cifra se pueda auditar.
- Dado un indicador sin alguno de los campos `required`, con `estado ≠ publicado`, con `fecha_corte` futura o con fuente sin `https`, cuando se renderiza, entonces no aparece (caso PHPUnit 10).
- Dado un indicador con `hoy − fecha_corte > umbral_frescura_dias`, cuando se renderiza, entonces muestra el chip "Último dato disponible".

**HU-11.4 · Retiro del mantenimiento por página** · Should · 2 · A · backend-dev · HU-10.1 · S8
Como persona que visita el portal, quiero que solo exista el mantenimiento de sitio completo, para no encontrar páginas sueltas caídas.
- Dado el artefacto, cuando se busca `page-maintenance`, entonces hay 0 coincidencias, y el mantenimiento de sitio responde 503 con `Retry-After`.

**HU-11.5 · `tests/` fuera del artefacto** · Must (flexible) · 2 · A · backend-dev · — · S7
Como TIC, quiero un artefacto de producción sin código de pruebas, para cumplir A4 6.03.f.
- Dado el zip de la versión, cuando se lista su contenido, entonces hay 0 rutas `tests/` ni fixtures (CA-20).

#### EP-12 · Directorio

**HU-12.1 · Caché acotada, limpieza de v1 y circuit breaker** · Should · 8 · A · backend-dev · HU-11.1, HU-03.1 · S8
Como TIC, quiero que el directorio no haga crecer `wp_options` sin límite, para sostener el rendimiento.
- Dada una petición de provincias, cuando se procesa, entonces se ejecutan 0 `delete_transient`. Dada una búsqueda con `q` y sin object cache, entonces se crean 0 transients (CA-07).
- Dados 3 fallos seguidos de METM, cuando llega la cuarta petición en los 60 s siguientes, entonces no se hace ninguna llamada HTTP (caso PHPUnit 5).

**HU-12.2 · Código ONE canónico (v1.1) y error tipificado** · Should · 5 · A · backend-dev + frontend-dev · HU-12.1, HU-05.2 · S8
Como consumidor de la API, quiero un identificador de provincia independiente de la plataforma, para integrarme sin depender de IDs internos de METM.
- Dada la petición `?provincia=25`, cuando se procesa, entonces se resuelve por código ONE y la respuesta incluye `provincia_codigo_one`.
- Dado `per_page=7`, cuando se valida, entonces la respuesta es 400 `lmd_parametro_invalido` con `errors[]` y el esquema de §3.2.

**HU-12.3 · Cliente del directorio sin nonce, con ficha avisada y voz de "usted"** · Must · 5 · A · frontend-dev · HU-11.1, HU-PR2 · S7
Como ciudadana, quiero saber que la ficha se abre en METM en otra pestaña, para no desorientarme (B2 3.03.2).
- Dado un usuario anónimo, cuando el cliente hace un GET al directorio, entonces la petición no lleva `X-WP-Nonce`.
- Dada una entidad con ficha, cuando se muestra el enlace, entonces incluye "(se abre en una pestaña nueva)" y su URL es `https` con un host de la allowlist. Si no hay URL válida, se muestra "Ficha no disponible en línea".
- Dadas las cadenas del directorio, cuando se revisan, entonces hay 0 formas de tuteo ("SELECCIONA", "Escribe", "Revisa").

#### EP-13 · Activos

**HU-13.1 · `tokens.css`, Poppins autoalojada y sprite SVG** · Must · 5 · A · frontend-dev · HU-10.2 · S4
Como persona usuaria, quiero una sola tipografía e iconos que no dependan de terceros, para que la página cargue sin servicios externos.
- Dada cualquier página, cuando se inspecciona la red, entonces hay 0 peticiones a `fonts.googleapis.com`, `fonts.gstatic.com` y `cdnjs.cloudflare.com`, y las 4 fuentes woff2 pesan ≤ 100 KB en total.
- Dado el sprite, cuando se vendoriza, entonces el `LICENSE` de la versión elegida está en el repositorio (R9).

**HU-13.2 · Retiro de Tailwind de los template parts** · Must · 13 · A · frontend-dev · HU-13.1 · S5
Como persona con JS desactivado, quiero ver la portada maquetada, para leerla sin scripts (B2).
- Dada la portada con JS desactivado, cuando se carga, entonces conserva la maquetación (comparación con capturas de QA a 320, 768 y 1280 px).
- Dado el HTML, cuando se inspecciona, entonces hay 0 peticiones a `cdn.tailwindcss.com` (CA-10).

**HU-13.3 · Terceros fijados con SRI** · Must · 3 · A · backend-dev · HU-13.1 · S5
Como TIC, quiero las dependencias de OGTIC fijadas a una versión inmutable, para evitar cambios no revisados.
- Dados `ssd-lib` y `official-header`, cuando se cargan, entonces usan un tag o commit fijo con `integrity` y `crossorigin`, hay 0 referencias a `@latest` y hay ≤ 2 dominios de terceros por página.

#### EP-14 · Portada D4

**HU-14.1 · Secciones en orden D4** · Must · 5 · A · frontend-dev · HU-13.2 · S6
Como ciudadana, quiero encontrar primero el territorio y luego el dato, el servicio, la rendición y la actualidad, para llegar antes a mi municipio.
- Dada la portada, cuando se renderiza, entonces las secciones siguen el orden Territorio, Dato, Servicio, Rendición, Actualidad. Una sección sin contenido no se renderiza ni aparece en el menú.

**HU-14.2 · Actualidad conmutable entre carrusel y destacada** · Must · 8 · A · frontend-dev + backend-dev · HU-14.1 · S6
Como editor de Comunicaciones, quiero cambiar el estilo del bloque de noticias desde el Customizer, para adaptarlo sin pedir código (D5).
- Dado `portada.noticias.estilo = carrusel`, cuando se cambia a `destacada` y se publica, entonces la portada muestra la noticia destacada con la lista, sin desplegar código (CA-11).
- Dado el carrusel, cuando pasan 30 s sin interacción, entonces no ha avanzado ninguna diapositiva. Con JS desactivado, se ve como una lista.

**HU-14.3 · Sección Dato y `GET /cifras`** · Should · 5 · A · backend-dev + frontend-dev · HU-11.3, HU-05.1 · S8
Como periodista, quiero cifras con "Datos actualizados al {fecha} · Fuente: {fuente}", para citarlas.
- Dados como máximo 4 indicadores válidos destacados, cuando se renderiza la portada, entonces cada tarjeta muestra el valor, la fuente enlazada y la fecha en `<time>`. Si no hay ninguno válido, la sección no existe.
- Dado `GET /lmd/v1/cifras` sin indicadores, cuando se consulta, entonces devuelve 200 con `items: []`.

**HU-14.4 · Lugar y fuente de las noticias** · Must · 3 · A · backend-dev · HU-10.3 · S6
Como periodista, quiero que cada noticia de portada indique lugar y fuente, para cumplir A2 4.02.d.
- Dada una noticia sin `lmd_lugar`, cuando se arma la portada, entonces no entra en ella, aunque sí aparece en el archivo (pendiente de confirmar con Comunicaciones).

#### EP-15 · SEO y navegación

**HU-15.1 · Metadatos y JSON-LD en `wp_head`** · Must · 8 · A · backend-dev · HU-10.1 · S6
Como buscador o red social, quiero meta description, canonical, Open Graph y JSON-LD con el hijo activo, para indexar y previsualizar bien.
- Dada cualquier plantilla del hijo, cuando se inspecciona el `<head>`, entonces están presentes la meta description, el canonical, el OG y `GovernmentOrganization` sin errores en el validador de schema.org (CA-16).
- Dada la portada, cuando se lee `<title>`, entonces es exactamente "Liga Municipal Dominicana (LMD)".

**HU-15.2 · Migas de pan** · Must · 3 · A · frontend-dev · HU-10.1 · S5
Como persona usuaria, quiero ver dónde estoy, para volver a niveles superiores.
- Dada una página interna, cuando se renderiza, entonces hay un `<nav aria-label="Migas de pan">` con `aria-current` en el elemento actual y un JSON-LD `BreadcrumbList` válido.

**HU-15.3 · Barra de herramientas** · Must · 8 · A · frontend-dev · HU-15.2, HU-PR2 · S6
Como persona con baja visión, quiero ajustar el tamaño del texto y el contraste e imprimir, guardar en PDF o enviar por correo, para leer y compartir el contenido (A2 7.01.v, 2.01.e).
- Dada la barra bajo las migas, cuando se pulsa Imprimir o PDF, entonces se abre el diálogo de impresión. Cuando se pulsa Correo, entonces se genera un `mailto:` con el título y la URL canónica (CA-17).
- Dados un tamaño de texto y un contraste elegidos, cuando se navega a otra página, entonces se conservan y no hay parpadeo visible en la carga.

**HU-15.4 · Búsqueda con conteo** · Must · 5 · A · frontend-dev + backend-dev · HU-10.1 · S7
Como persona usuaria, quiero saber cuántos resultados hay, para decidir si reformulo la búsqueda.
- Dado el término "agua" con resultados, cuando se busca, entonces se muestra "{n} resultados para 'agua'" con el conteo de Páginas y de Noticias.
- Dada una consulta vacía, cuando se envía, entonces se muestra "Escriba una palabra para buscar.", no se ejecuta ninguna consulta y la página lleva `noindex` (CA-15).

**HU-15.5 · Sitemap XML y mapa del sitio** · Must · 5 · A · backend-dev · HU-10.1 · S7
Como auditor de la OGTIC, quiero `/sitemap.xml` y `/mapa-del-sitio/`, para verificar E6 y E8.
- Dado staging, cuando se hace `curl -I /sitemap.xml`, entonces la respuesta es 301 hacia `/wp-sitemap.xml` (200). `/mapa-del-sitio/` responde 200 con el menú principal y `robots.txt` contiene `Sitemap:` (CA-14).

#### EP-16 · Seguridad

**HU-16.1 · Secretos solo en constantes y una sola cabecera de autenticación** · Must · 5 · A · backend-dev · HU-02.1, HU-03.1 · S5
Como TIC, quiero que ningún secreto se lea de la base de datos, para reducir la exposición.
- Dado el grep de CA-09, cuando se ejecuta, entonces hay 0 coincidencias. Con la opción presente y sin la constante, la petición a METM sale sin cabecera de autenticación (caso PHPUnit 14).
- Dada una petición a METM, cuando se inspecciona, entonces lleva exactamente 1 cabecera de autenticación.

**HU-16.2 · Actualizador de GitHub desactivado en producción** · Must (flexible) · 3 · A · backend-dev · HU-16.1 · S7
Como TIC, quiero que el tema no se instale solo desde GitHub, para controlar cada versión.
- Dado `LMD_GITHUB_UPDATER_ENABLED = false`, cuando WordPress busca actualizaciones, entonces no se hace ninguna petición al repositorio. Hay 0 campos que impriman el token, y el filtro `http_request_args` solo actúa sobre las URL exactas del repositorio fijado.

**HU-16.3 · `wp_unslash` y recomendación de cabeceras** · Should · 2 · A · backend-dev · — · S8
Como TIC, quiero entradas saneadas y una recomendación de cabeceras de servidor, para cerrar los hallazgos de §2.12.
- Dados `organigrama-meta.php` y `carta-reporte-meta.php`, cuando se revisan, entonces cada lectura de `$_POST` pasa por `wp_unslash` antes de sanitizarse. TIC recibe la lista de cabeceras (CSP en Report-Only, HSTS, nosniff, Referrer-Policy y Permissions-Policy).

**HU-16.4 · Ejecución de la rotación con acta** · Must · 3 · B · dueño + TIC + equipo METM · HU-02.1, HU-16.1 · S8 (junto con HU-T9)
Como dueño, quiero rotar los secretos que estuvieron expuestos, para invalidarlos.
- Dada la ventana Nivel 3, cuando se rota, entonces METM responde 200 en staging y en producción tras la rotación, las opciones antiguas están borradas y el acta está archivada en el vault (sin valores).

#### EP-17 · Medición con GA4 y consentimiento

**HU-17.1 · Banner de consentimiento propio** · Must · 8 · A · frontend-dev · HU-04.1, HU-PR2 · S6
Como persona que visita el portal, quiero aceptar o rechazar la medición con la misma facilidad, para decidir libremente.
- Dado el banner, cuando se revisa, entonces "Aceptar" y "Rechazar" tienen el mismo tamaño, color y peso tipográfico, son operables con teclado y no tapan el foco (WCAG 2.4.11).
- Dado el enlace "Preferencias de privacidad" del pie, cuando se pulsa, entonces el banner se reabre. Si sube la versión del consentimiento, el banner vuelve a aparecer.

**HU-17.2 · GA4 cargado por el padre después del consentimiento** · Must · 5 · A · backend-dev + frontend-dev · HU-17.1, HU-04.2, HU-00.2 · S7
Como LMD, quiero que GA4 solo se cargue tras el consentimiento, para cumplir la Ley 172-13 y A2 5.04.3.
- Dada una primera visita con perfil limpio, cuando todavía no hay decisión, entonces hay 0 peticiones a dominios de Google y 0 cookies `_ga*` (CA-12, V1).
- Dada la decisión "Rechazar", cuando se navega por 5 páginas, entonces no se emite ningún evento. Si se revoca tras haber aceptado, se borran las cookies `_ga*` (V2).
- Dado el código del tema, cuando se busca el ID de medición, entonces aparece 0 veces: se lee de una constante.

**HU-17.3 · Eventos P0 de la Matriz ajustada** · Must · 8 · A · frontend-dev + data-analyst · HU-17.2, HU-15.4 · S7
Como data-analyst, quiero los eventos del embudo del directorio, de contacto, de descargas, de búsqueda, de 404 y de vista de página, para reportar al CIGETIC.
- Dado el recorrido F1 (provincia, escritura, selección, error simulado, reintento), cuando se ejecuta, entonces se emite 1 evento por acción y ninguno por tecla (V4).
- Dada la carga de cada evento, cuando se valida contra la lista blanca, entonces hay 0 campos fuera de la lista, 0 cadenas con `@`, 0 teléfonos o cédulas y 0 `?` en `ruta_normalizada` (CA-13, V5).

**HU-17.4 · Eventos P1 de la Matriz** · Should · 5 · A · frontend-dev · HU-17.3 · S9
Como data-analyst, quiero medir los enlaces externos, el uso de imprimir, PDF y correo y la apertura de noticias, para completar los KPI K7 a K10 y K15.
- Dada la barra de herramientas, cuando se pulsan Imprimir, PDF o Correo, entonces se emite el evento correspondiente. Cuando se cambian el tamaño de texto o el contraste, entonces se emiten 0 eventos.

#### EP-18 · Pruebas y documentación

**HU-18.1 · Entorno aislado y base de PHPUnit** · Must · 5 · A · backend-dev + qa-engineer · Autorización del dueño (Q5) · S3
Como qa-engineer, quiero un entorno aislado autorizado, para validar en runtime sin tocar producción.
- Dada la autorización escrita del dueño, cuando se monta el entorno, entonces PHPUnit ejecuta al menos 1 caso en verde con METM simulado mediante `pre_http_request`. Sin autorización, el riesgo R10 queda registrado y el plan sigue con `php -l` y los tests de node.

**HU-18.2 · Tests de node reubicados en `tests/js/`** · Must (flexible) · 2 · A · qa-engineer · — · S8
- Dados los 3 scripts de node, cuando se ejecutan desde `tests/js/`, entonces terminan con código de salida 0.

**HU-18.3 · Accesibilidad y E2E** · Must · 8 · A · qa-engineer · HU-14.2, HU-15.3, HU-17.1 · S7
Como persona con discapacidad, quiero que el portal cumpla AA, para usarlo sin barreras.
- Dadas la portada (en los dos estilos), una noticia, la búsqueda, la 404, la barra de herramientas y el banner, cuando se pasan axe y el validador HTML, entonces hay 0 errores críticos y 0 errores de validación. Hay una pasada manual con NVDA, zoom al 200 % y reflujo a 320 px, documentada en `QA/`.

**HU-18.4 · Lighthouse CI con presupuestos** · Should · 3 · A · qa-engineer · HU-18.1, HU-13.3 · S8
- Dadas la portada y una noticia en móvil, cuando se ejecuta Lighthouse CI, entonces LCP ≤ 2,5 s, CLS ≤ 0,1, CSS propio ≤ 60 KB gzip y JS propio ≤ 40 KB gzip (CA-18). Si no hay entorno, queda declarado como no verificado.

**HU-18.5 · README y documentación de hooks** · Must (flexible) · 3 · A · qa-engineer · HU-10.1 · S8
- Dado el catálogo de §2.2, cuando se documenta, entonces cada hook y template tag tiene firma, propósito y ejemplo, y el README indica la versión SemVer del tema.

#### EP-19 · Observabilidad

**HU-19.1 · `lmd_log` sin datos personales** · Should · 3 · A · backend-dev · HU-12.1 · S8
- Dado un fallo de METM, cuando se registra, entonces la línea JSON contiene el código, la latencia y el endpoint, y 0 tokens, 0 IP y 0 términos de búsqueda.

**HU-19.2 · Pruebas de Site Health** · Should · 5 · A · backend-dev · HU-11.2, HU-16.1 · S8
- Dado Site Health, cuando se ejecuta, entonces reporta: METM accesible, secretos definidos como constantes, actualizador desactivado, sellos que vencen en ≤ 90 días, indicadores vencidos y plugins que duplican el SEO o la analítica.

#### EP-20 · Cabecera y pie según el SDD

**HU-20.2 · Cabecera y pie según el SDD** · Must · 8 · A · frontend-dev · HU-PR2, HU-13.1 · S6
Como auditor de la OGTIC, quiero la cabecera y el pie del Kit SDD con el nombre del organismo, para verificar A2.
- Dada la cabecera, cuando se renderiza, entonces muestra el logo (provisional, si no hay oficial) con el nombre del organismo y sin selector de idioma. El pie muestra los enlaces legales, los datos de contacto que vienen de opciones y 0 `href="#"`.

**HU-20.3 · Menú de interés completo y redes** · Must · 3 · A · frontend-dev + contenido/Comunicaciones · HU-20.2 · S7
- Dado el menú de interés, cuando se abre, entonces contiene los 8 portales, Ventanillas e Instituciones. Los íconos sociales oficiales miden ≤ 16 px.

**HU-20.4 · Sustitución por el logo oficial** · Should · 2 · A · frontend-dev · HU-T6 · S9
- Dado el paquete de marca recibido, cuando se sustituye el logo, entonces el logo y el isotipo vectoriales se ven en la cabecera y el pie, respetando el tamaño mínimo y el área de respeto del manual.

#### Historias transversales de P1

**HU-T7 · Validación y commit autorizado del fix de provincia** · Must · 2 · A · frontend-dev + qa-engineer · Autorización de commit (Nivel 3) · S4
- Dado el fix (`test-directory-province-reset.js`, sin commit `[Seguro]` según git status), cuando se valida, entonces el test de node pasa, QA lo aprueba y el commit se hace solo con autorización escrita del dueño.

**HU-T8 · Empaquetado del release P1** · Must · 3 · A · backend-dev · HU-11.5 · S7
- Dado el tag de la versión, cuando se genera el zip, entonces se publica su SHA-256, la guía de despliegue incluye vuelta atrás (reactivar el padre) y purga de caché, y la versión SemVer coincide en el README y en `style.css`.

**HU-T9 · Ventana Nivel 3: activación del hijo, migración y GA4 en producción** · Must · 3 · B · dueño + TIC · HU-T8, HU-10.4, HU-04.2 · S8 (objetivo ≤ 2027-03-05)
- Dada la confirmación escrita del dueño, cuando se despliega, entonces: la migración se ejecuta primero con `--dry-run`, el hijo queda activo, CA-03 a CA-17 se verifican en producción con evidencia, y GA4 solo se activa si CA-12 da 0 cookies antes del consentimiento.

**HU-T3 · Solicitud de renovación de A3** · Must · 2 · B · dueño · HU-T2 · S7 (objetivo 2027-02-19; **límite 2027-03-01**)
- Dado el expediente, cuando se presenta a la OGTIC, entonces hay un acuse con fecha ≤ 2027-03-01.

**HU-T10 · Solicitud de A2:2023 y B2** · Must · 2 · B · dueño · HU-T9, HU-T4 · S8 (objetivo ≤ 2027-03-12)
- Dados el despliegue verificado y el paquete documental firmado, cuando se presenta la solicitud, entonces hay un acuse de la OGTIC.

**HU-T11 · Elementos de portal para E1** · Could · 3 · A · frontend-dev + Jurídica · HU-20.3 · S9
- Dada la página de reglas de participación aprobada por Jurídica, cuando se publica, entonces los enlaces sociales salen de una sola fuente con allowlist, con el logo oficial de X.

**HU-T12 · Release de los Should de P1** · Should · 2 · A · backend-dev · S8 · S9
**HU-T13 · Ventana Nivel 3 del segundo release** · Should · 2 · B · dueño + TIC · HU-T12 · S9
- Dado el segundo zip, cuando se despliega, entonces se verifican de nuevo CA-06, CA-07 y CA-12 en producción.

### Ola P2: madurez (desde abril de 2027)

**HU-PR4 · Specs y UX de P2** · Must · 5 · A · product-owner + ux-designer · — · S9
**HU-PR5 · ADR de feature de P2** · Must · 5 · A · architect · HU-PR4 · S9
- Dadas EP-30, EP-31 y EP-35, cuando se preparan, entonces la Spec, la UX (si aplica) y el ADR están aprobados antes de que empiece su sprint.

#### EP-30 · OpenAPI y gobierno de la API
**HU-30.1 · OpenAPI 3.1 publicado** · Should · 5 · A · backend-dev · HU-12.2 · S10
Como consumidor externo, quiero el contrato de la API publicado, para integrarme sin ingeniería inversa.
- Dado `GET /lmd/v1/openapi`, cuando se consulta, entonces devuelve 200 con OpenAPI 3.1 válido, versión 1.1.0 y los esquemas de §3.2 a §3.6.

**HU-30.2 · Política de versionado y licencia de los datos** · Should · 3 · B · dueño + Jurídica · — · S10
- Dada la propuesta (6 meses de convivencia de v1, ODbL), cuando Jurídica la revisa, entonces la decisión queda en `Decisiones/` y se refleja en `info.license`.

#### EP-31 · Recurso de entidad
**HU-31.1 · `GET /directorio/entidades/{id}`** · Should · 5 · A · backend-dev · HU-03.1 · S10
- Dado un ID inexistente, cuando se consulta, entonces la respuesta es 404 `lmd_entidad_no_encontrada`. Dada una entidad sin ficha, entonces es 200 con `has_ficha: false`.

**HU-31.2 · Grupo "Directorio" en la búsqueda** · Could · 5 · A · frontend-dev · HU-31.1, HU-15.4 · S11
- Dado un término que coincide con una entidad, cuando se busca, entonces `search.php` muestra el grupo Directorio con su conteo.

#### EP-32 · Boletín y alertas
**HU-32.0 · Decisión de proveedor de boletín** · Should · 3 · B · dueño + Jurídica · — · S10
**HU-32.1 · UX del formulario de suscripción** · Could · 3 · A · ux-designer · HU-32.0 · S11
**HU-32.2 · `lmd_pii_hash` (HMAC-SHA-256)** · Could · 3 · A · backend-dev · — · S11
**HU-32.3 · `POST /boletin/suscripciones` con doble opt-in** · Could · 13 · A · backend-dev + frontend-dev · HU-32.0 a HU-32.2 · después de S11
**HU-32.4 · Webhook firmado** · Could · 8 · A · backend-dev · HU-32.3 · después de S11
Como alcalde, quiero recibir alertas de mi municipio, para enterarme sin tener que revisar el portal.
- Dado un correo válido con la casilla de consentimiento marcada, cuando se suscribe, entonces la respuesta es 202 `pendiente_confirmacion`, y es idéntica si el correo ya existía. WordPress guarda 0 correos en claro.
- Dado un webhook con firma inválida o con una marca de tiempo fuera de ±300 s, cuando llega, entonces se rechaza con 401.

#### EP-33 · Dataset del directorio
**HU-33.1 · Directorio publicado en datos.gob.do** · Could · 5 · B · data-analyst + Oficial OAI · Acceso al backoffice · después de S11
- Dado el acceso, cuando se publica, entonces existe un cuarto conjunto en CSV y JSON con licencia ODbL y metadatos completos.

#### EP-34 · Medición del lado del servidor
**HU-34.1 · Contadores agregados vía GA4 Measurement Protocol** · Won't (en esta ventana) · 8 · A · backend-dev · HU-17.3, object cache (Q6), Jurídica · —
- Dada una aprobación futura de Jurídica, cuando se active, entonces los eventos se envían sin identificador de usuario, sin IP y sin user agent.

#### EP-35 · Saneamiento
**HU-35.1 · Prefijo `lmd_` con alias deprecados** · Should · 8 · A · backend-dev · P1 cerrada · S10
**HU-35.2 · Reorganización de `inc/`** · Could · 8 · A · backend-dev · HU-35.1 · S11
**HU-35.3 · Retiro de Bootstrap JS y CSS** · Could · 8 · A · frontend-dev · HU-20.2 · S11
**HU-35.4 · Actualizador endurecido (opción B)** · Won't (salvo que el dueño lo pida) · 5 · A · backend-dev · —
- Dado el código, cuando se busca el prefijo `LMD_` en funciones, entonces solo quedan alias marcados como `_deprecated_function` durante 1 versión menor. code-reviewer no encuentra hallazgos Bloqueantes.

#### EP-36 · Minificación de CSS
**HU-36.1 · Lightning CSS en CI** · Won't (en esta ventana) · 3 · A · backend-dev · Autorización de dependencias de desarrollo · —

#### EP-37 · Indicadores derivados de METM
**HU-37.1 · Cifras derivadas con fecha de corte de origen** · Could · 5 · A · backend-dev + data-analyst · HU-03.1 (`actualizado_en`) · después de S11
- Dado que METM no entrega `actualizado_en`, cuando se evalúa la historia, entonces no se publica ninguna cifra derivada.

### Totales

| Ola | Bolsa A (agentes) | Bolsa B (dueño y externos) | Total | Must | Should | Could | Won't |
|---|---|---|---|---|---|---|---|
| P0 | 37 | 47 | **84** (1 hecho) | 75 | 9 | 0 | 0 |
| P1 | 228 | 12 | **240** | 193 (183 A + 10 B) | 44 | 3 | 0 |
| P2 | 97 | 11 | **108** | 10 | 24 | 58 | 16 |
| **Total** | **362** | **70** | **432** | 278 | 77 | 61 | 16 |

Del total de P2, **61 pts** caben en la ventana (S9 a S11) y **47 pts** quedan para después del 2027-04-23.

---

## 2. Propuesta de sprints (2 semanas)

### 2.1 Supuesto de capacidad `[Especulando]`

- **No hay velocidad histórica.** Se asume una capacidad nominal de **48 pts por sprint en la bolsa A**, que se reduce por feriados y por el arranque: S3 = 30, S4 = 42, S5 = 38, S9 = 44.
  - En S3 caen el 25/12 y el 01/01.
  - En S4 cae el Día de Reyes; en S5, la Altagracia (21/01) y Duarte (26/01). Los traslados de fecha según la Ley 139-97 están por confirmar `[Probable]`.
  - En S9 cae el Viernes Santo (26/03/2027).
- **Bolsa B:** se asume que el dueño puede aprobar como máximo **3 artefactos por semana** (Spec, UX, ADR o QA) y abrir **1 ventana de Nivel 3 por sprint** `[Especulando]`.
- **Regla de recalibración:** al cerrar S4, si la velocidad real es menor de 38 pts, se reabre el plan. La primera opción es mover a S8 las historias "Must (flexible)" (10 pts), y la segunda, cambiar la fecha de la solicitud de A2.
- **Reserva para observaciones de la OGTIC:** 15 pts por sprint en S9, S10 y S11 `[Especulando]`.

### 2.2 Calendario

| Sprint | Fechas | Cap. A | Objetivo | Historias (pts A; B sin puntos de capacidad) | Carga A | Hito |
|---|---|---|---|---|---|---|
| S1 | 2026-11-23 a 12-04 | 48 | Insumos de producción y GA4 reflejado en los documentos | HU-00.2 (3), HU-PR1 (8, inicio) · B: HU-01.1, HU-03.1 (inicio), HU-T1, HU-T2 (inicio), HU-T4 (inicio) | 11 | — |
| S2 | 12-07 a 12-18 | 48 | Specs aprobadas; contrato METM; textos legales en revisión | HU-PR1 (cierre), HU-05.2 (2), HU-T5 (3), HU-PR2 y HU-PR3 (inicio) · B: HU-02.1, HU-03.1 (cierre), HU-04.1 (inicio), HU-05.1 (inicio) | 5 + PR | Specs P1 aprobadas ≤ 12-18 |
| S3 | 12-21 a 2027-01-01 | 30 | UX y ADR de feature aprobados; entorno aislado | HU-PR2 (13), HU-PR3 (8), HU-18.1 (5) · B: HU-04.1 (cierre), HU-04.2, HU-05.1 (cierre) | 26 + PR | **Fin de P0: 2026-12-31** |
| S4 | 2027-01-04 a 01-15 | 42 | Frontera padre/hijo y opciones | HU-10.1 (8), HU-10.2 (8), HU-10.3 (8), HU-10.4 (5), HU-11.1 (5), HU-13.1 (5), HU-T7 (2) | 41 | Recalibración de velocidad |
| S5 | 01-18 a 01-29 | 38 | Integridad y retiro de Tailwind | HU-13.2 (13), HU-13.3 (3), HU-11.2 (5), HU-11.3 (8), HU-16.1 (5), HU-15.2 (3) · B: HU-T6 (límite 01-29) | 37 | Logo oficial o provisional decidido |
| S6 | 02-01 a 02-12 | 48 | Portada D4, SEO, herramientas, cabecera y pie, banner | HU-14.1 (5), HU-14.2 (8), HU-14.4 (3), HU-15.1 (8), HU-15.3 (8), HU-20.2 (8), HU-17.1 (8) | **48 (sin holgura)** | — |
| S7 | 02-15 a 02-26 | 48 | Cierre de los Must de A2/B2, GA4 en staging, release P1 | HU-12.3 (5), HU-20.3 (3), HU-15.4 (5), HU-15.5 (5), HU-17.2 (5), HU-17.3 (8), HU-18.3 (8), HU-T8 (3), HU-11.5 (2), HU-16.2 (3) · B: **HU-T3**, cierre de HU-T4 | 47 | **Solicitud de A3: objetivo 02-19, límite 2027-03-01** · **Fin de P1 (code-complete y QA aprobado): 2027-02-26** |
| S8 | 03-01 a 03-12 | 48 | Despliegue Nivel 3, solicitud de A2+B2, Should de P1 | HU-18.2 (2), HU-18.5 (3), HU-12.1 (8), HU-12.2 (5), HU-11.4 (2), HU-16.3 (2), HU-18.4 (3), HU-19.1 (3), HU-19.2 (5), HU-14.3 (5) · B: **HU-T9**, HU-16.4, **HU-T10** | 38 (+10 para hotfix) | Despliegue ≤ 03-05; solicitud A2+B2 ≤ 03-12 |
| S9 | 03-15 a 03-26 | 44 | Cierre de P1 y preparación de P2 | HU-17.4 (5), HU-20.4 (2), HU-T11 (3), HU-T12 (2), HU-PR4 (5), HU-PR5 (5) · B: HU-T13 · reserva OGTIC 15 | 22 + 15 | — |
| S10 | 03-29 a 04-09 | 48 | Arranque de P2: contrato de API y recurso de entidad | HU-30.1 (5), HU-31.1 (5), HU-35.1 (8) · B: HU-30.2, HU-32.0 · reserva OGTIC 15 | 18 + 15 | **Vencimiento de A3: 2027-04-01** · Inicio de P2: 2027-04-01 |
| S11 | 04-12 a 04-23 | 48 | Saneamiento y base del boletín | HU-31.2 (5), HU-35.2 (8), HU-35.3 (8), HU-32.1 (3), HU-32.2 (3) · reserva OGTIC 15 | 27 + 15 | Fin de la ventana planificada |

En S2 y S3, "PR" son las historias de preparación (Spec, UX y ADR de feature): ocupan a los agentes y tienen su puntuación en la columna de historias.

### 2.3 Definición de hecho por sprint

Base común: se cumple la Definition of Done global (tests en verde, QA APROBADO, revisión sin Bloqueantes, documentación en el vault, README con la versión SemVer) y `php -l` pasa sin errores en cada PHP modificado.

| Sprint | DoD específica |
|---|---|
| S1 | Inventario en el vault sin secretos; ADR y Matriz sin Matomo vigente (HU-00.2); evidencia fechada de HU-T1 |
| S2 | Specs de P1 aprobadas; contrato METM confirmado por escrito; borrador de privacidad entregado a Jurídica |
| S3 | UX y ADR de feature aprobados; textos legales aprobados; entorno aislado operativo o R10 registrado; ID de GA4 disponible para staging |
| S4 | CA-03 y CA-04 en verde; migración `--dry-run` con 0 escrituras; fix de provincia aprobado por QA |
| S5 | CA-01, CA-02, CA-08, CA-09 y CA-10 (Tailwind) en verde; regresión visual a 320, 768 y 1280 px aprobada |
| S6 | CA-05, CA-11, CA-16 y CA-17 en verde; banner con paridad de botones verificada |
| S7 | CA-06, CA-12, CA-13, CA-14, CA-15 y CA-20 en verde; axe y validador sin errores críticos; zip con SHA-256; acuse de la solicitud de A3 |
| S8 | CA-03 a CA-17 verificados en producción tras HU-T9; acuse de A2+B2; CA-07 en verde; QA de datos de GA4 en las primeras 48 h (V12) |
| S9 | Segundo release desplegado; Specs y ADR de P2 aprobados |
| S10 | OpenAPI válido publicado en staging; constancia de la vigencia o renovación de A3 en el vault |
| S11 | Prefijo `lmd_` con alias; 0 hallazgos Bloqueantes en la revisión de saneamiento |

---

## 3. Camino crítico y riesgos de calendario

### 3.1 Caminos críticos

1. **Código (A2/B2):** HU-PR1 → HU-PR2 → HU-PR3 (aprobaciones de diciembre) → HU-18.1 (Q5) → EP-10 (S4) → EP-11 y EP-13 (S5) → EP-14, EP-15 y EP-20 (S6) → EP-17 y HU-18.3 (S7) → HU-T8 → HU-T9 (Nivel 3) → HU-T10. **Holgura: 1 pt en S7 y 0 en S6** `[Probable]`.
2. **Medición:** HU-04.1 (Jurídica ≤ 2026-12-31) → HU-17.1 (S6) → HU-17.2 y HU-17.3 (S7) → activación en HU-T9. Cada semana de retraso de Jurídica mueve el banner a S7 y deja A2 5.04.3 abierto en la solicitud (R6).
3. **A3 (sin código):** acceso al backoffice y texto de la A3:2014 → HU-T2 → HU-T3 (≤ 2027-03-01) → vencimiento el 2027-04-01. **No depende de ninguna historia de código** `[Seguro]`. Su riesgo está entero en la bolsa B.
4. **Documental (A2):** HU-T4 (Jurídica y MAE). Si no se firma, la solicitud de A2 no procede aunque el código esté completo `[Seguro]` (Perfil §4, cuello de botella 3).

### 3.2 Riesgos de calendario

| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| RC-1 | Velocidad real por debajo de 48 pts | `[Especulando]` · Alto | Recalibrar en S4; mover los Must flexibles (10 pts) y los Should a S8 |
| RC-2 | Cuello de botella de aprobaciones en diciembre: unas 19 aprobaciones (7 Specs, 5 UX y 7 ADR) en 6 semanas con feriados | `[Probable]` · Alto | Agrupar las Specs (máximo 7); aprobar por lotes semanales; si a 2026-12-31 faltan ADR, la épica afectada empieza más tarde y no en S4 |
| RC-3 | Sin entorno aislado autorizado (R10) | `[Probable]` · Alto | HU-18.1 en S3; sin él, CA-18 y CA-19 quedan como no verificados y no se afirma validación en runtime |
| RC-4 | Jurídica aprueba los textos después del 2026-12-31 | `[Probable]` · Medio | El adaptador queda listo con `proveedor = ninguno`; la solicitud de A2 declara 5.04.3 en curso |
| RC-5 | Sin acceso al backoffice de datos.gob.do | `[Seguro]` (hoy no hay acceso) · Alto para A3 | Decisión del dueño el 2027-01-15 (HU-T2); renovación sobre lo observable |
| RC-6 | La fecha de solicitud de A2+B2 se mueve del 2027-02-28 (Perfil) a ≤ 2027-03-12 | `[Probable]` · Medio | Es consecuencia del despliegue Nivel 3 después de cerrar QA. Si el dueño exige el 28/02, el alcance del despliegue se limita a lo que esté aprobado al 2027-02-24 |
| RC-7 | La OGTIC exige `/transparencia` dentro de A2 (R11) | `[Probable]` · Alto | Fuera de este plan; si se confirma, hay que abrir una fase de Joomla que hoy no tiene capacidad asignada |
| RC-8 | Plazos y rondas de observación de la OGTIC desconocidos | `[Especulando]` · Medio | Reserva de 15 pts por sprint en S9 a S11 |
| RC-9 | La rotación de secretos rompe METM en producción (R7) | `[Probable]` · Alto | HU-16.4 se ejecuta dentro de HU-T9, tras la prueba en staging, con vuelta atrás |
| RC-10 | El logo oficial no llega | `[Probable]` · Bajo | Logo provisional aprobado; HU-20.4 en S9 |
| RC-11 | El fin de semana de la Independencia (27/02, sábado) coincide con el cierre de P1 | `[Probable]` · Bajo | El despliegue va en S8, no el 26/02 |

---

## 4. Dependencias externas

| Parte | Qué entrega | Historias afectadas | Fecha límite para no mover el plan | Controlable |
|---|---|---|---|---|
| Comunicaciones | Logo e isotipo vectoriales, manual de marca, fotografías con licencia, contenido real para HU-T1, quién aprueba el contenido, copy del banner | HU-T1, HU-T6, HU-20.4, HU-14.2, HU-14.4 | Logo: 2027-01-29 · Contenido de HU-T1: 2026-12-04 | Parcial (vía el dueño) |
| Jurídica | Política de privacidad y tabla de cookies de GA4, texto del banner, términos de uso, política de accesibilidad, licencia ODbL, base legal del boletín | HU-04.1, HU-T5, HU-T4, HU-30.2, HU-32.0 | Banner y privacidad: 2026-12-31 · Paquete A2: 2027-02-26 | Parcial |
| TIC | Propiedad GA4 e ID como constante, constantes de secretos en `wp-config.php`, rotación, ventana de despliegue y purga de caché, cabeceras de servidor, monitoreo de uptime, object cache (Q6), hosting de staging | HU-04.2, HU-16.1, HU-16.4, HU-T9, HU-T13, HU-16.3, HU-34.1 | ID de GA4: 2027-01-29 · Ventana de despliegue: reservada para 2027-03-01 a 03-05 | Parcial |
| Equipo METM | Contrato de autenticación, parámetros, `codigo_oficial`, `actualizado_en`, `entidades/{id}` y hosts de ficha | HU-03.1, HU-12.x, HU-31.1, HU-37.1 | 2026-12-18 | Sí (es intrainstitucional) |
| Oficial OAI y Planificación | Acceso al backoffice, metadatos de A3, fichas de indicadores | HU-T2, HU-05.1, HU-33.1 | Backoffice: 2027-01-15 · Indicadores: 2026-12-31 | Parcial |
| MAE | Resolución del CIGETIC y firma de las políticas | HU-T4 | 2027-02-26 | Parcial |
| OGTIC | Plazos de evaluación, alcance de `/transparencia`, criterio sobre el intercambio con METM, estado de los sellos | HU-T3, HU-T10, RC-7, RC-8 | — | **No controlable** |

---

## 5. Fuera de alcance de esta planificación

- `/transparencia` (Joomla) y su fase de adecuación.
- Costos, horas y presupuesto.
- Las historias de P2 posteriores al 2027-04-23 (47 pts).
- Las historias Won't: EP-34, EP-36 y HU-35.4.
- La ficha interna de municipio (va a METM) y la medición dentro de METM.
- Cualquier CRM, CAPI o píxel publicitario.
- Los eventos de tamaño de texto y de contraste.

## 6. Métricas de éxito

| Métrica | Umbral |
|---|---|
| Must de código de P1 con QA APROBADO y revisión sin Bloqueantes | 183 de 183 pts al 2027-03-12; ≥ 173 pts (sin los flexibles) al 2027-02-26 |
| Acuse de la solicitud de renovación de A3 | Fecha ≤ 2027-03-01 |
| Acuse de la solicitud de A2+B2 | Fecha ≤ 2027-03-12 |
| Criterios de aceptación del ADR verificados en producción tras HU-T9 | CA-01 a CA-17 y CA-20 = 18 de 20; CA-18 y CA-19 solo si existe el entorno aislado |
| Desviación de velocidad a partir de S5 | ≤ 15 % por sprint frente a lo planificado |
| Historias de código iniciadas sin Spec y ADR aprobados | 0 |
| Specs, UX y ADR de P1 aprobados | 100 % al 2026-12-31 |

## 7. Preguntas abiertas

1. ¿Confirma el dueño la capacidad de aprobar 3 artefactos por semana y 1 ventana de Nivel 3 por sprint? Si no puede, el calendario de P1 se alarga.
2. ¿La solicitud de A2+B2 puede presentarse hasta el 2027-03-12, o el 2027-02-28 es una fecha firme (RC-6)?
3. ¿Autoriza el entorno aislado con dependencias de desarrollo (Q5) antes del 2026-12-18?
4. ¿Quién carga y mantiene los indicadores y quién verifica los sellos, y con qué frecuencia (Q4)?
5. ¿Quién es el titular de la propiedad GA4: TIC o Comunicaciones? ¿Se desactiva Site Kit si está activo?
6. ¿Acepta agrupar las Specs de P1 en un máximo de 7 notas?
7. Si el 2027-01-15 no hay acceso al backoffice, ¿se renueva A3 solo con lo observable públicamente?
8. ¿Se mantiene la solicitud de E1:2026 para el 2027-03-31, aunque E1 no es obligatoria? De eso depende si HU-T11 pasa de Could a Should.
9. ¿Cómo debe quedar K17 (tasa de consentimiento) ahora que el modo básico no envía nada antes de la decisión?
10. ¿TIC puede reservar una ventana de despliegue del 2027-03-01 al 03-05 y un staging equivalente a producción?

Spec lista para aprobación del dueño.

---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-21
estado: lista para UX y ADR
epicas: [EP-20, EP-15 (parcial), EP-18 (parcial)]
historias: [HU-20.2, HU-20.3, HU-20.4, HU-15.2, HU-15.3, HU-18.3]
sprint: S5 a S7 (HU-20.4 en S9)
requiere_ux: sí (cabecera, pie, migas y barra de herramientas)
---
# Spec - Cabecera, pie, migas y barra de herramientas (A2/B2)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-01, DS-15; §2.2, §2.10) · UX: [[Narrativa-y-UX]] §4.2, §4.5, §5.1, §5.8 · Decisiones: [[Decision - Aprobacion Estructura 2026-11-19]] (D6, regla de logo provisional) · Marca: [[Solicitud a Comunicaciones - Marca Institucional]] · Datos: [[Datos Institucionales Oficiales]]

## 1. Objetivo
- **Problema** `[Seguro]`: la cabecera y el pie no siguen el Kit SDD exigido por A2 (selector de idioma, enlaces `href="#"`, `info@ogtic.gob.do`, "Desarrollado por OGTIC", mensaje "No hay certificaciones registradas"); no existen migas de pan ni la barra de herramientas obligatoria (tamaño de texto, contraste, imprimir, PDF, correo).
- **Beneficiarios**: auditores de la OGTIC (verifican A2 3.02 y 4.01), personas con baja visión (ajustan texto y contraste) y periodistas (imprimen, guardan y comparten).

## 2. Historias de usuario, criterios y prioridad

### HU-20.2 · Cabecera y pie según el Kit SDD · **Must** · S6
Como auditor de la OGTIC, quiero la cabecera y el pie del Kit SDD con el nombre del organismo, para verificar A2.
- Dada la cabecera, cuando se renderiza, entonces el Identificador Oficial es el primer elemento tras "Saltar al contenido", muestra el logo (provisional si no hay oficial) junto al nombre "Liga Municipal Dominicana" como un único enlace a inicio, y hay 0 selectores de idioma.
- Dada la cabecera en escritorio, cuando se mide, entonces el logo mide ≤ 40 px de alto, el menú 56 px y el buscador 246 × 40 px; en móvil el logo ≤ 44 px y el botón de menú 42 × 44 px (A2 3.02.b, 3.04.a).
- Dado el pie, cuando se renderiza, entonces muestra las secciones Conócenos, Contáctanos, Búscanos e Infórmate, con datos de contacto leídos de la configuración, y hay 0 `href="#"`, 0 `info@ogtic.gob.do` y 0 "Desarrollado por OGTIC".
- Dado un enlace legal sin página asignada, cuando se renderiza el pie, entonces ese enlace no aparece.
- Dado el pie en móvil, cuando se usan los acordeones, entonces se abren y cierran con teclado y anuncian su estado.
- Dado el menú móvil o el panel de enlaces de interés abierto, cuando se pulsa Escape, entonces se cierra y el foco vuelve al botón que lo abrió.
- Dada la cabecera fija, cuando un elemento recibe el foco, entonces no queda tapado (WCAG 2.4.11).
- Requisitos: A2 3.01.b.vii, 3.02.a-b, 3.02.f, 3.02.g, 3.04.a, 3.04.c, 4.01.b, 4.02.f-h · B2 3.02.1.a, 3.03.2.c · WCAG 2.4.11, 2.5.8, 3.2.6.

### HU-20.3 · Enlaces de interés completos y redes · **Must** · S7
Como ciudadana, quiero el panel de enlaces de interés y las redes oficiales, para llegar a otros servicios del Gobierno.
- Dado el panel de enlaces de interés, cuando se abre, entonces contiene las 3 secciones (Ventanillas, Portales, Instituciones), con los 8 portales listados en [[Narrativa-y-UX]] §4.2, y cada enlace anuncia "(se abre en una pestaña nueva)".
- Dados los íconos de redes, cuando se renderizan, entonces son los logotipos oficiales, miden ≤ 16 px, tienen área táctil ≥ 44 × 44 px y nombre accesible; solo aparecen las redes con URL configurada.

### HU-20.4 · Sustitución por el logo oficial · **Should** · S9
Como LMD, quiero el logo y el isotipo vectoriales oficiales, para cumplir el manual de marca.
- Dado el paquete de marca recibido (HU-T6), cuando se sustituye el logo, entonces el logo y el isotipo se ven en la cabecera y el pie, respetando el tamaño mínimo y el área de respeto del manual. Sin paquete al 2027-01-29, se mantiene el provisional.

### HU-15.2 · Migas de pan · **Must** · S5
Como persona usuaria, quiero ver dónde estoy, para volver a niveles superiores.
- Dada una página interna, cuando se renderiza, entonces hay un `<nav aria-label="Migas de pan">` con `aria-current="page"` en el elemento actual y datos estructurados `BreadcrumbList` válidos.
- Dadas una noticia, la búsqueda y la 404, cuando se renderizan, entonces las migas son "Inicio › Noticias › {título corto}", "Inicio › Búsqueda" e "Inicio › Página no encontrada".
- Dada la portada, cuando se renderiza, entonces no hay migas.
- Requisitos: A2 2.01.b.iii · brecha U4.

### HU-15.3 · Barra de herramientas · **Must** · S6
Como persona con baja visión, quiero ajustar el tamaño del texto y el contraste e imprimir, guardar en PDF o enviar por correo, para leer y compartir el contenido (A2 7.01.v, 2.01.e).
- **CA-17** · Dada la barra, cuando se pulsa Imprimir o "Guardar como PDF", entonces se abre el diálogo de impresión; cuando se pulsa Correo, entonces se genera un `mailto:` con el título de la página como asunto y la URL canónica en el cuerpo.
- **CA-17** · Dados un tamaño de texto (Normal, Grande 112,5 %, Muy grande 125 %) y el alto contraste elegidos, cuando se navega a otra página, entonces se conservan y no hay parpadeo visible en la carga.
- Dada la ubicación, cuando se renderiza, entonces en páginas internas está en la fila de las migas (escritorio) o debajo (móvil), y en portada justo después de Territorio; nunca dentro de la cabecera (A2 3.02.b, D6).
- Dados los controles, cuando se inspeccionan, entonces son botones con nombre accesible, área ≥ 44 × 44 px y `aria-pressed` en los de tamaño y contraste.
- Dada la vista de impresión, cuando se imprime, entonces se ocultan la barra, el menú y el pie extenso, y se muestran las URL de los enlaces.
- Dado el ajuste de preferencias, cuando se inspecciona el almacenamiento, entonces no se crea ninguna cookie y no se emite ningún evento de medición.

### HU-18.3 · Accesibilidad y pruebas de extremo a extremo · **Must** · S7
Como persona con discapacidad, quiero que el portal cumpla AA, para usarlo sin barreras.
- Dadas la portada (en los dos estilos), una noticia, la búsqueda, la 404, la barra de herramientas y el banner de consentimiento, cuando se pasan el analizador automático de accesibilidad y el validador HTML, entonces hay 0 errores críticos y 0 errores de validación.
- Dada una pasada manual con NVDA, zoom al 200 % y reflujo a 320 px, cuando se documenta en `QA/`, entonces hay 0 pérdidas de contenido o función.

## 3. Fuera de alcance
- Modo oscuro (el SDD no lo tiene).
- Generación de PDF en el servidor (rechazada, DS-15).
- Contenido de las páginas legales (HU-T5, redacción y Jurídica) y de la política de accesibilidad (HU-T4).
- Redes sociales con reglas de participación de E1 (HU-T11, Could).
- Retiro de Bootstrap JS (EP-35).
- Eventos de medición de la barra (HU-17.4, en [[Spec - medicion-ga4-y-consentimiento]]).

## 4. Dependencias
- [[Spec - frontera-padre-hijo-y-opciones-del-tema]] (catálogo de template tags y opciones institucionales).
- [[Spec - activos-base-y-portada-d4]] HU-13.1 (tokens y sprite).
- HU-PR2 (UX), HU-T5 (páginas legales con ID), HU-T6 (logo).
- Listado de Ventanillas e Instituciones de Comunicaciones.
- Sellos: regla de vigencia en [[Spec - integridad-de-datos-sellos-y-directorio]].

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| RC-10 | El logo oficial no llega | `[Probable]` · Bajo | Logo provisional aprobado; HU-20.4 en S9 |
| RS-6 | Los nombres del menú no coinciden con el texto de A2 4.01.a | `[Probable]` · Medio | Validar contra la norma antes de cargar el menú (P-UX7) |
| RS-7 | Las páginas legales no existen al cerrar S6 | `[Probable]` · Medio | El pie oculta los enlaces sin página; la solicitud de A2 queda condicionada |

## 6. Interfaz
**Sí. Requiere UX**: cabecera (móvil y escritorio, menú y panel de enlaces de interés), pie (con sellos y acordeones), migas y barra de herramientas, con estados de foco, alto contraste e impresión. Base en [[Narrativa-y-UX]] §5.1 y §5.8.

## 7. Métrica de éxito
- CA-17 en verde; 0 `href="#"` en todo el sitio.
- 0 errores críticos del analizador y 0 errores del validador en las 6 vistas de HU-18.3.
- Brechas cerradas de [[Brechas - A2 2023 y B2 2017]]: U4, U11, U13, A22 y D8 a D16 en Cumple.

## 8. Preguntas abiertas
1. P-UX7: ¿nombre exacto de los ítems del menú según A2:2023 ("Contacto" o "Contáctanos")?
2. [RESUELTA 2026-11-21] Se muestran las 5 redes (Facebook, Instagram, X, YouTube, Threads) también en móvil; nada se oculta. El logo provisional va sobre placa blanca en el pie azul, sin recolorear.
3. ¿Quién entrega el listado de Ventanillas e Instituciones?

Spec lista para aprobación del dueño.

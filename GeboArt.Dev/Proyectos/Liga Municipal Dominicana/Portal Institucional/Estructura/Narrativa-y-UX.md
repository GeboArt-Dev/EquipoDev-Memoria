---
tipo: estructura
proyecto: Portal Institucional LMD
etapa_respira: Estructura
estado: completado
fecha: 2026-11-19
referencia_revelacion: "[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]"
tags:
  - portal-institucional-lmd
  - estructura
  - branding
  - ux
---

# Estructura Estratégica y UX: Portal Institucional LMD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Revelación: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Decisión: [[Decision - Aprobacion Revelacion 2026-11-19]] · Fuentes de esta Estructura: [[Copy - UVP Voz y Pilares]] · [[Direccion de Arte - Big Idea]] · Norma: [[Brechas - A2 2023 y B2 2017]]

Taxonomía epistémica: `[Seguro]` verificado en código, norma o vault · `[Probable]` inferido con evidencia parcial · `[Especulando]` hipótesis.

**Alcance de este artefacto** `[Seguro]` (Decisión 2026-11-19): solo `lmd.gob.do` y sus páginas internas WordPress. `/transparencia` (Joomla) queda fuera: se enlaza desde el menú, no se rediseña. Tema hijo activo, lógica en el padre. Mobile-first, diseño contra WCAG 2.2 AA (cubre A2 cap. 7 y B2), `prefers-reduced-motion`, sin contenido ficticio, todo dato con fuente y fecha, sin Tailwind por CDN.

**Lo que se conserva porque ya cumple** `[Seguro]` (revisión del tema): el combobox WAI-ARIA 1.2 del directorio (`home-portal.js`, `section-directory-sig.php`) con región `aria-live`, estados de carga, vacío, error con reintento, aviso de caché vieja (`stale`) y paginación "Mostrando n de N"; la 404 con identidad (U7, E7); el skip-link del hijo; el carrusel con avance manual. Se ajustan solo sus brechas puntuales (sección 4.6).

---

## 1. Posicionamiento Estratégico y Propuesta de Valor Única (UVP)

Síntesis de [[Copy - UVP Voz y Pilares]] §1.

**Problema de partida.** El valor de un portal de gobierno es su veracidad, y hoy la desmienten el relleno ficticio, las cifras sin respaldo ("98.4%", "100%", "A+") y un sello A2 vencido en la home ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] 2.1) `[Seguro]`. El posicionamiento, por tanto, no se apoya en adjetivos sino en una **regla editorial comprobable: sin fuente y fecha, no se publica**.

**Posicionamiento.** `lmd.gob.do` es el portal de la Liga Municipal Dominicana donde quien necesita información municipal la encuentra con procedencia y fecha de corte, y puede consultar, verificar y contactar a los gobiernos locales sin intermediarios.

**UVP por audiencia** (cada una con su prueba; las marcadas `[por activar]` no se afirman hasta que existan en producción):

| Audiencia | Promesa | Prueba que la sostiene |
|---|---|---|
| Ciudadanía | Encontrar su ayuntamiento o junta, cómo contactarlos y sus trámites | Directorio vía API propia `lmd/v1/directorio` `[Seguro]`; etiqueta "Datos actualizados al… · Fuente: …" `[por activar]` |
| Alcaldes y directores de distrito | Ser encontrados y recibir lo que la LMD les comunica sin intermediarios | Ficha corregible y canal institucional `[por activar]` / `[por confirmar]` |
| Servidores municipales (ICAM) | Capacitación, convocatorias y estadísticas en un solo sitio | Estadísticas ICAM en datos.gob.do 2018-2026, ODbL `[Seguro]`; enlace a la organización LMD `[por corregir]` |
| Medios | Fuentes citables con fecha, lugar, autor y contacto de prensa | Campos lugar y fuente en noticias `[por activar]` (A2 4.02.d) |
| Fiscalizadores (DIGEIG, OGTIC, CCRD, SISMAP) | Un portal que se deja auditar | Estructura NORTIC, trazabilidad de datos, solo sellos vigentes verificados `[Seguro]` como regla |
| Academia y cooperación | Datos abiertos con licencia y metadatos | 3 conjuntos (Nómina, OAI, ICAM), CSV/XLSX/ODS, ODbL `[Seguro]` |

**Frases paraguas para el hero y la meta description** (no para el `<title>`, que en portada es solo "Liga Municipal Dominicana (LMD)", A2 7.01.m):
- A (servicio): "Encuentre su ayuntamiento, sus trámites y datos municipales con fuente y fecha."
- B (confianza): "Información municipal que usted puede verificar."

**Excluido del posicionamiento** `[Seguro]`: "Cumplimiento 100%", "Máxima calificación A+", "98.4%", "el portal más transparente", "datos territoriales JSON/XML" (no existen).

---

## 2. Narrativa de Marca, Tono de Voz y Pilares de Contenido

Síntesis de [[Copy - UVP Voz y Pilares]] §2-4.

**Narrativa.** La LMD se legitima por lo que pone a disposición de los gobiernos locales y de la ciudadanía, no por lo que dice de sí misma. El relato avanza del territorio (dónde, quién) al dato (cuánto, desde cuándo), al servicio (qué puedo hacer), a la rendición de cuentas (cómo lo compruebo) y a la actualidad (qué pasó).

**Voz: siete principios.** Claro (≤ 25 palabras por frase, voz activa) · Verificable (cifra con fuente y fecha; "hicimos X" con enlace) · Institucional y cercano (trato de "usted") · Útil primero (la primera frase dice qué puede hacer la persona) · Honesto con los límites (si no hay dato, se dice) · Inclusivo (legible en voz alta, nada solo por color o icono) · Dominicano neutro y formal.

**Reglas de microcopy que la UX hereda tal cual:**
- Etiqueta de dato: `Datos actualizados al {fecha} · Fuente: {fuente}`; si no hay fecha de corte conocida, la cifra no se publica.
- Búsqueda: vacía → "Escriba una palabra para buscar."; con conteo → "{n} resultados para '{término}'"; sin resultados → sugerencia concreta (otra palabra, explorar por provincia).
- Errores que dicen qué pasó y qué hacer, sin culpar a la persona; nunca códigos técnicos al público.
- Sin "Próximamente", "En construcción" ni "Leer más" sin contexto; descargas con nombre, tipo, tamaño y fecha.
- Dato ausente, desactualizado, en revisión o fuente caída: textos de [[Copy - UVP Voz y Pilares]] §4.5. Caché nunca etiquetada como origen.
- Todo contacto, dirección o nombre legal lleva `[por confirmar]` hasta que la LMD lo entregue.

**Corrección de voz en lo que ya existe** `[Seguro]`: el directorio tutea ("SELECCIONA PROVINCIA", "Escribe o busca", "Revisa la ortografía") y debe pasar a "usted"; el hijo tiene cadenas sin tildes (U9).

**Pilares de contenido:**

| Pilar | Propósito | Ejemplos | KPI (con la medición de P1-8) |
|---|---|---|---|
| 1. Informar y educar | Entender qué es la LMD y qué hace el gobierno local | Sobre nosotros (A2 4.02.a), guía ayuntamiento/junta, noticias mensuales con 5 campos, explicadores de datos abiertos, glosario | % de noticias con 5 campos (meta 100 %); ≥ 1 noticia/mes; éxito de tareas ≥ 80 % (A2 5.04.1) |
| 2. Autoridad y transparencia | Ser fuente de referencia auditable | Etiqueta de dato, página "Cómo publicamos los datos", registro de correcciones, enlace a la organización LMD en datos.gob.do, sellos solo vigentes | % de cifras con fuente y fecha (meta 100 %); 0 ficticios o sellos vencidos |
| 3. Servicio | Que la persona complete su tarea | Directorio y ficha, fichas de servicio A5 (A2 4.02.b), contactos (4.02.e), FAQ (4.02.h), "Reportar un dato incorrecto" | Éxito provincia→ficha; clics en contacto; búsquedas sin resultado; SUS ≥ 70 (A2 5.04.1) |
| 4. Retención | Volver cuando algo cambia | Boletín, alertas por municipio y por audiencia, RSS | Solo cuando exista y con consentimiento (Ley 172-13); fuera de la ola P1 |

Las metas numéricas distintas de las normativas se fijan tras 90 días de medición: hoy no hay línea base `[Seguro]`.

---

## 3. Big Idea y Concepto de Campaña

Síntesis de [[Direccion de Arte - Big Idea]] §1-2 y §4-6. **Pendiente de aprobación del dueño** (ver 5.9).

**Big Idea: "Cada municipio cuenta."** Doble lectura: *importa* (la LMD representa por igual al ayuntamiento más grande y a la junta más pequeña) y *se cuenta* (cada municipio tiene datos, autoridades, contacto y ubicación consultables, con fuente y fecha).

**Concepto rector, convertido en regla de diseño:** *el dato antes que el adjetivo; el territorio antes que la institución.* La portada abre con el territorio (directorio y visor SIG), no con un autorretrato institucional.

**Orden narrativo de portada:** Territorio → Dato → Servicio → Rendición de cuentas → Actualidad (5.9, decisión D4).

**Alternativas descartadas:** "La casa de los municipios" (autorreferencial, empuja a la foto protocolar, no genera reglas verificables) y "Gobierno local en tiempo real" (promete lo que la infraestructura no sostiene: caché de 300 s, datos abiertos periódicos, fallback simulado; además invita a contadores animados contrarios a A2 7.01.w).

**Traducción visual de la idea:**
- Motivo gráfico: el trazo del límite municipal, solo desde cartografía oficial con licencia, siempre decorativo (`aria-hidden`).
- Tarjeta de dato: etiqueta, valor final sin animación, fuente enlazada, fecha absoluta con `<time>`; sin fuente o con fuente caída, no se renderiza.
- Sellos como afirmación jurídica: solo vigentes, solo en el pie, con "Verificado el…" y enlace al emisor.
- Fotografía real y propia con pie (lugar, fecha, autor); cero banco genérico, cero imágenes generadas presentadas como reales, texto nunca sobre foto.
- Sin movimiento automático; con `prefers-reduced-motion`, duraciones a 0,01 ms.

**Ángulos:** racional para fiscalizadores, medios y academia (procedencia, fechas, datos descargables, coherencia SDD); emocional para alcaldes y ciudadanía ("mi municipio aparece, con su nombre y su gente").

---

## 4. Arquitectura de Experiencia de Usuario (Flujos Mobile-First)

### 4.1 Recomendación y justificación de stack visual

Stack detectado `[Seguro]`: WordPress (PHP 8.2), temas padre e hijo, sin `package.json`, `composer.json` ni build. Tipo de producto: **portal institucional público B2C de gobierno con design system impuesto por norma** (Kit SDD v1.0.3 de OGTIC). Caso aplicable: "Proyecto existente con design system".

- **Componentes:** clases y primitivas del **Kit SDD** (`header-light`, `topbar`, `menu-grid`, `search-bar`, `card`, `footer-light`, `footer-menu-list`, `nortic-seals`) más una capa `--lmd-*` y clases `lmd-` propias. No se propone FlyonUI, DaisyUI, Shadcn ni Mantine: añadirían un cuarto sistema visual a los tres que ya conviven y contradicen A2 1.05 y 2.01.f.
- **Utilidades CSS:** se retira Tailwind Play CDN. Si el architect decide conservar utilidades, deben compilarse en build y autoalojarse; la decisión es del ADR.
- **Iconografía:** un solo set lineal en sprite SVG autoalojado (base recomendada Remix Icon, ya usada por el kit y el tema), sin ligaduras Material Symbols. Excepción: logotipos oficiales de redes a color ≤ 16 px en el pie.
- **Gráficos:** ninguno en la ola P1. La tarjeta de dato comunica en texto; un micro-gráfico, si llega en P2, es decorativo y lleva tabla equivalente. Para un portal que se recertifica, una librería de gráficos añade peso, terceros y riesgo B2 sin beneficio verificable `[Probable]`.
- **Layout:** mobile-first (< 640 px) con rejilla 4 / 8 / 12 columnas y contenedor máx. 1200 px ([[Direccion de Arte - Big Idea]] §2.4). Ni App Shell ni bento: no es un panel de gestión.

### 4.2 Arquitectura de información

**Menú principal** (A2 4.01.a y 4.02; nombres y orden a validar contra el texto de la norma antes de cargarlos en el administrador `[Probable]`):

```
Inicio
Sobre nosotros            (A2 4.02.a)
  ├ Quiénes somos (misión, visión, valores)
  ├ Historia
  ├ Organigrama (descargable)
  ├ Dependencias
  ├ Conoce al Presidente
  └ Marco legal (ordenado y descargable)
Servicios                 (A2 4.02.b)
  ├ Catálogo de servicios (ficha A5)
  ├ Directorio de ayuntamientos y juntas   ← propuesta, ver P-UX2
  ├ Visor SIG municipal (externo, se anuncia)
  └ Capacitación ICAM
Transparencia             (A2 4.02.c) → /transparencia (Joomla, fuera de alcance; enlace sin cambios)
Noticias                  (A2 4.02.d)
  └ Archivo por categoría
Contacto                  (A2 4.02.e)
```

**Páginas de soporte (fuera del menú principal):** Búsqueda (`search.php`), Mapa del sitio (`/mapa-del-sitio/`, E6), Términos de uso, Política de privacidad, Preguntas frecuentes (pie, A2 4.02.f-h), "Cómo publicamos los datos" (Pilar 2), Política de accesibilidad (B2 1.04, cuando esté firmada), 404 y mantenimiento de sitio completo.

**Secciones obligatorias A2 4.01 y cómo las resuelve la UX:**

| Numeral | Requisito | Resolución |
|---|---|---|
| 4.01.a | No alterar orden ni nombres de la estructura obligatoria | Menú anterior; nombres revisados contra la norma antes de publicarlos |
| 4.01.b | Identificador Oficial | `<official-header>` en tema claro (opción A), primer elemento del `body` tras el skip-link |
| 4.01.c | Enlaces de interés con 3 secciones | Panel de la cuadrícula: **Ventanillas** → **Portales** (los 8: dominicana.gob.do, gob.do, 311, 911, Observatorio, Beca tu Futuro, IWF, CNCS) → **Instituciones** (encabezada por Presidencia). Logos del kit con `width`/`height` y `https`; pestaña nueva anunciada |
| 4.01.d-e | Citar fuentes externas con enlace directo | Etiqueta de dato y pie de foto con enlace |
| 4.01.f-g | Sin publicidad ni acceso al administrador | Sin cambios (cumple) |
| 4.01.h | Sin secciones vacías ni en mantenimiento | Sección sin contenido = no se renderiza ni aparece en el menú; mantenimiento solo de sitio completo con 503 |

**Enlaces de interés en móvil:** dentro del menú hamburguesa, después del menú principal, como bloque desplegable con las mismas 3 secciones (A2 3.04.a).

### 4.3 Flujos por audiencia (con camino de error)

**F1. Ciudadano busca el contacto de su ayuntamiento** (móvil, tarea principal)
1. Portada → bloque Territorio, primero bajo la cabecera.
2. Elige provincia (`<select>` nativo) → el combobox filtra "Municipio o junta".
3. Escribe ≥ 2 letras → lista de sugerencias con tipo en texto (Ayuntamiento / Junta de distrito municipal) y provincia.
4. Elige con Enter, toque o flechas → **Ficha** (misma pestaña si es interna; si es externa, el enlace lo anuncia, ver P-UX1).
5. En la ficha: Llamar (`tel:`), Escribir (`mailto:`), Copiar dirección, Cómo llegar (enlace a mapa), "Reportar un dato incorrecto".
- Ruta alternativa: buscador de cabecera "ayuntamiento de {nombre}" → Resultados con conteo → la entidad aparece en el grupo "Directorio" (P-UX3) → Ficha.
- Errores: sin coincidencias → "No encontramos coincidencias para '{x}' en {provincia}" + botón "Buscar en todas las provincias"; servicio caído → mensaje honesto + Reintentar + canal alterno (nunca datos simulados); sin conexión → aviso persistente y el reintento se habilita al volver la red; ficha sin contacto → "Contacto no disponible. Si usted lo conoce y puede acreditarlo, ayúdenos a completarlo: {canal}".

**F2. Alcalde o técnico municipal consulta datos**
1. Portada → bloque Dato (3-4 tarjetas con fuente y fecha).
2. "Ver datos y metodología: {indicador}" → página del indicador o conjunto: qué mide, período, fuente, fecha de corte, licencia y descarga (CSV/XLSX/ODS con tamaño y fecha).
3. Enlace a la organización LMD en datos.gob.do (no a la portada genérica).
4. Desde su propia ficha en el directorio → "Reportar un dato incorrecto" → formulario breve (campo, valor correcto, fuente, correo) con `maxlength` y confirmación con número de caso y plazo (A2 2.01.b.x-xi) `[por definir con el CIGETIC]`.
5. Servicios → Capacitación ICAM → estadísticas ICAM y convocatorias.
- Errores: indicador desactualizado → etiqueta "Último dato disponible: {fecha}"; fuente caída → la tarjeta no se renderiza (si caen todas, la sección desaparece); descarga rota → no se muestra el enlace.

**F3. Periodista busca una fuente citable**
1. Menú → Noticias → archivo con filtros por categoría (enlaces, no controles que cambian de contexto al recibir el foco).
2. Noticia → H1, metadatos (fecha, lugar, fuente o autor), foto con pie, cuerpo a 70ch.
3. Barra de herramientas: Imprimir, PDF, Enviar por correo.
4. Contacto de prensa visible al final de la noticia y en Contacto `[por confirmar]`.
- Errores: archivo sin noticias de la categoría → la categoría no se lista; la búsqueda por término sin resultados sugiere otra palabra y el archivo completo.

**F4. Fiscalizador u auditor (OGTIC, DIGEIG, CCRD)**
1. Pie → Mapa del sitio → verifica la estructura completa.
2. Pie → Infórmate (Términos, Privacidad, Preguntas frecuentes, con URL reales).
3. Pie → sellos vigentes con "Vigente hasta…", "Verificado el…" y "Verificar en OGTIC".
4. Sobre nosotros → Marco legal y organigrama descargables.
5. Transparencia → `/transparencia` (Joomla, fuera de alcance; solo se garantiza el enlace).
6. Herramientas de accesibilidad bajo las migas: cambia tamaño de texto y contraste; navega solo con teclado.
- Errores: sin sellos vigentes → el bloque no existe (sin mensaje "No hay certificaciones registradas"); documento no publicado → el ítem no aparece en el menú.

### 4.4 Estados de UI transversales

| Estado | Regla | Patrón visual y semántico |
|---|---|---|
| **Carga** | Texto antes que animación | Región `aria-live="polite"`: "Cargando resultados…"; esqueleto estático (sin pulso con reduced-motion); sin spinner infinito como único indicador; `aria-busy` en el contenedor |
| **Vacío** (sin selección o sin contenido) | Instrucción, no hueco | Directorio: "Elija una provincia para ver sus municipios."; sección editorial sin contenido = no se renderiza (4.01.h) |
| **Sin resultados** | Sugerencia accionable | Término repetido + 2 sugerencias + acción ("Buscar en todas las provincias", "Ver el mapa del sitio") con `role="status"` |
| **Error de servicio** | Qué pasó y qué hacer | `role="alert"`, icono + título en texto + Reintentar + canal alterno; nunca fixtures ni `data_source: origin` simulado |
| **Sin datos** (dato puntual) | Declarar, no inventar | "Dato no disponible. La fuente aún no lo ha publicado." en `--lmd-text-muted`; tarjeta de dato completa: no se renderiza |
| **Dato desactualizado / caché** | Honestidad temporal | Chip `--lmd-status-stale-*` (6,37:1) + icono reloj + "Mostrando la última consulta guardada el {fecha}" |
| **Sin conexión** | Aviso y recuperación | Evento `offline`: aviso fijo bajo la cabecera, `role="status"`: "Parece que no tiene conexión. Cuando vuelva, esta página se actualizará."; acciones de red deshabilitadas con `aria-disabled` y motivo; al volver (`online`), reintento automático único y aviso "Conexión restablecida". Aplica a las consultas en página; sin service worker no hay modo offline de navegación |
| **Éxito** | Confirmación verificable | Formularios: mensaje con número de caso, plazo y vías (A2 2.01.b.x); foco movido al mensaje |
| **Deshabilitado** | Nunca solo gris | `aria-disabled="true"` + texto del motivo; contraste del texto deshabilitado ≥ 4,5:1 si comunica información |
| **Mantenimiento** | Solo sitio completo | HTTP 503 + `Retry-After`; página con identidad (5.7) |

### 4.5 Accesibilidad y herramientas (A2 2.01.e, 7.01; B2; WCAG 2.2 AA)

**Barra de herramientas obligatoria** (no va en la cabecera, porque A2 3.02.b limita su contenido; Direccion de Arte §5.1):
- **Ubicación:** en páginas internas, en la misma fila que las migas, alineada a la derecha en escritorio y en una fila propia bajo las migas en móvil. En portada, inmediatamente después del bloque Territorio.
- **Controles** (todos `<button>` con texto visible o nombre accesible completo, ≥ 44 × 44 px de área táctil):
  - **Imprimir** → `window.print()` con hoja `@media print` (sin cabecera fija, menú ni pie extensos; URL de los enlaces visible).
  - **PDF** → descarga o diálogo de impresión a PDF; el mecanismo lo decide el ADR. Etiqueta "Guardar como PDF".
  - **Correo** → `mailto:` con asunto = título de la página y cuerpo = URL canónica. Sin formulario propio (evita captura de datos).
  - **Tamaño de texto** → grupo de 3 botones "A Normal / A+ Grande / A++ Muy grande" con `aria-pressed`; escala la raíz (`data-lmd-text-size`, 112,5 % y 125 %).
  - **Contraste** → interruptor "Alto contraste" con `aria-pressed` (`data-lmd-contrast="alto"`).
- Preferencias guardadas en `localStorage` (no cookies, no datos personales) y aplicadas antes del primer pintado para evitar parpadeo; el architect valida el método.
- La barra se oculta en impresión.

**Checklist WCAG 2.2 AA aplicado al diseño:**
- [x] Contraste texto ≥ 4,5:1 y grande ≥ 3:1; componentes y foco ≥ 3:1. Solo combinaciones "AA/AAA" de la matriz de [[Direccion de Arte - Big Idea]] §2.2. `#0087FF` nunca en texto normal; `#64748B` nunca como texto sobre lienzo.
- [x] Objetivos ≥ 44 × 44 px en táctil; nunca < 24 × 24 px (2.5.8). Hamburguesa 42 × 44 (A2 3.04.a).
- [x] Foco visible en todo lo interactivo: `outline: 2px solid var(--lmd-focus-color); outline-offset: 2px` vía `:focus-visible`; blanco sobre navy; naranja en alto contraste.
- [x] Foco no tapado por la cabecera fija (2.4.11): `scroll-padding-top` = altura de cabecera.
- [x] Teclado completo: Tab en orden visual; Enter/Espacio activan; Escape cierra menú, panel de enlaces de interés, buscador móvil y lista del combobox, y devuelve el foco al disparador; flechas en el combobox y en submenús.
- [x] Skip-link "Saltar al contenido" (primero en el foco) en padre e hijo.
- [x] Un solo `<main>`, un solo H1 por página, jerarquía H1→H6 sin saltos.
- [x] Nada solo por color (tipo de entidad, estado del dato, ítem activo con subrayado de 3 px además del color).
- [x] Zoom 200 % y reflujo a 320 px sin pérdida (1.4.4, 1.4.10); sin alturas fijas en contenedores con texto.
- [x] Espaciado de texto ajustable (1.4.12).
- [x] Sin movimiento automático; carrusel manual con Pausa/Anterior/Siguiente o sustituido por destacado; `prefers-reduced-motion` respetado.
- [x] Sin cambios de contexto al recibir foco o selección; toda pestaña nueva anunciada en texto ("se abre en una pestaña nueva").
- [x] Ayuda consistente (3.2.6): el enlace a Contacto y Preguntas frecuentes, siempre en el mismo lugar (pie).
- [x] Errores en texto, asociados con `aria-describedby`, con sugerencia.
- [x] Imágenes con `width`/`height`, `alt` adecuado; iconos decorativos con `aria-hidden="true" focusable="false"`.

### 4.6 Ajustes al directorio existente (se conserva la interacción)

| Hallazgo `[Seguro]` en código | Ajuste UX |
|---|---|
| Botones (Reintentar, Ver más, Buscar en todas las provincias) y mensajes **dentro** de `role="listbox"` | Mover estados y acciones a un contenedor hermano fuera del listbox; el listbox solo contiene `role="option"` (ARIA 1.2) |
| Selección de ficha abre `window.open(..., '_blank')` sin aviso; `<form target="_blank">` | Ficha interna en la misma pestaña (P-UX1); si es externa, la opción muestra "Ver ficha (se abre en una pestaña nueva)"; quitar `target` del formulario |
| Etiquetas en mayúsculas de 11 px ("1. SELECCIONA PROVINCIA") y tuteo | Etiqueta 14 px, 500, en caja normal: "Provincia" / "Municipio o junta de distrito"; ayuda: "Elija la provincia y escriba el nombre." |
| Cifras sin fuente "158 municipios", "393 Territorios Mapeados", "CAPAS EN LÍNEA" con punto `animate-pulse` | Retirar o sustituir por cifra con fuente y fecha del propio API; sin animación |
| Imagen del visor desde `lh3.googleusercontent.com` y leyenda solo por color | Miniatura propia autoalojada con `alt`; leyenda con forma + texto; o retirar la vista previa y dejar el enlace "Abrir el visor SIG (se abre en una pestaña nueva)" |
| Colores `#003660`, `#bb001e`, `#002D5D` en el panel | Tokens `--lmd-surface-strong`, `--lmd-action-accent`, `--lmd-focus-color` |
| Botón Limpiar 32 × 32 con `tabindex="-1"` | Área táctil 44 × 44; Escape limpia y la acción también es alcanzable por teclado |

---

## 5. Wireframes de Pantallas Críticas y Design Tokens

Convenciones: `[ ]` botón · `( )` campo · `▾` desplegable · `→` enlace · `≡` hamburguesa · `▦` cuadrícula de enlaces de interés · `⌕` buscar · `{ }` dato dinámico · `[pc]` por confirmar. Móvil = 360-400 px; escritorio ≥ 1024 px, contenedor 1200 px.

### 5.1 Cabecera (A2 3.02.b, 3.04.a, 4.01.b-c)

**Móvil (≤ 400 px)**
```
┌──────────────────────────────────────┐
│ [Saltar al contenido] (solo con foco)│
│ ▣ Un sitio oficial del Gobierno de…▾ │ ← official-header (se oculta al bajar)
├──────────────────────────────────────┤
│ [logo≤44] Liga Municipal    [⌕] [≡]  │ sticky; ⌕ 28×28 (área 44), ≡ 42×44
│           Dominicana · LMD           │ logo+nombre = 1 enlace "…(LMD), inicio"
└──────────────────────────────────────┘
 ⌕ abierto:
│ (Buscar en el portal…        )[Buscar]│ label oculto, required, maxlength
 ≡ abierto (panel, foco atrapado solo mientras está abierto, Esc cierra):
│ Inicio                               │
│ Sobre nosotros                    ▾  │ nivel II expandible
│ Servicios                         ▾  │
│ Transparencia  (pestaña nueva)       │
│ Noticias                             │
│ Contacto                             │
│ ── Enlaces de interés ────────────── │
│ Ventanillas ▾ · Portales ▾ · Instit.▾│
```

**Escritorio**
```
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ ▣ Un sitio oficial del Gobierno de la República Dominicana   ¿Cómo saberlo? ▾          │ 27 px
├───────────────────────────────────────────────────────────────────────────────────────┤
│ [logo≤40] Liga Municipal Dominicana          (Buscar en el portal… 246×40)[⌕]   [▦]32 │
│           LMD                                                                         │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ Inicio   Sobre nosotros ▾   Servicios ▾   Transparencia ↗   Noticias   Contacto       │ 56 px
│ ═══════  (activo: subrayado rojo 3 px + peso 600 + aria-current="page")               │
└───────────────────────────────────────────────────────────────────────────────────────┘
 Panel ▦ (aria-expanded; Esc cierra y devuelve foco):
 ┌ Ventanillas ──────────┬ Portales (8) ─────────────────────────────┬ Instituciones ──┐
 │ {ventanillas [pc]}    │ dominicana.gob.do · gob.do · 311 · 911    │ Presidencia     │
 │                       │ Observatorio · Beca tu Futuro · IWF · CNCS│ {otras [pc]}    │
 └───────────────────────┴───────────────────────────────────────────┴─────────────────┘
```
Sin selector de idioma. Cabecera y menú fijos; el Identificador reaparece al subir (instantáneo con reduced-motion).

### 5.2 Portada (orden Territorio → Dato → Servicio → Rendición → Actualidad)

**Móvil**
```
[ cabecera ]
┌──────────────────────────────────────┐
│ H1 (visible) Liga Municipal          │
│ Dominicana                            │
│ Encuentre su ayuntamiento, sus       │ ← frase paraguas A/B (aprobación)
│ trámites y datos municipales con     │
│ fuente y fecha.                      │
├── ▬ TERRITORIO ──────────────────────┤ filete rojo 4×32
│ H2 Encuentre su municipio            │
│ Elija la provincia y escriba el      │
│ nombre.                              │
│ Provincia                            │
│ (Todas las provincias           ▾)   │
│ Municipio o junta de distrito        │
│ (Escriba el nombre…            ✕)    │ combobox existente
│ → Abrir el visor SIG (pestaña nueva) │
├──────────────────────────────────────┤
│ [Imprimir][PDF][Correo]              │ barra de herramientas
│ Texto: [A][A+][A++]  [Alto contraste]│
├── ▬ DATO ────────────────────────────┤ solo si hay ≥1 dato verificable
│ H2 Datos municipales                 │
│ ┌──────────────────────────────────┐ │
│ │ H3 {Indicador}                   │ │
│ │ {valor}  {unidad}                │ │ 32 px, tabular
│ │ Fuente: {fuente} →               │ │
│ │ Actualizado: {d de mes de aaaa}       │ │
│ │ → Ver datos y metodología: {ind.}│ │
│ └──────────────────────────────────┘ │ (×3-4, apiladas)
├── ▬ SERVICIO ────────────────────────┤
│ H2 Servicios a los gobiernos locales │
│ ┌ H3 {servicio} ─────────────────┐   │
│ │ {descripción breve}            │   │ titular = enlace (1 tab stop)
│ └────────────────────────────────┘   │ (lista desde CPT service)
│ → Ver todos los servicios            │
├── ▬ RENDICIÓN DE CUENTAS ────────────┤
│ H2 Transparencia y datos abiertos    │
│ → Portal de Transparencia (pestaña n)│
│ → Datos abiertos de la LMD en        │
│   datos.gob.do (pestaña nueva)       │
│ → Cómo publicamos los datos          │
├── ▬ ACTUALIDAD ──────────────────────┤ solo si hay noticias reales
│ H2 Noticias                          │
│ [img 16:9 con alt]                   │
│ H3 {titular destacado} (enlace)      │
│ {fecha} · {lugar} · {fuente/autor}   │
│ ─ H3 {titular 2}  {fecha}·{lugar}    │
│ ─ H3 {titular 3}  {fecha}·{lugar}    │
│ ─ H3 {titular 4}  {fecha}·{lugar}    │
│ → Ver todas las noticias             │
└──────────────────────────────────────┘
[ pie ]
```

**Escritorio (12 columnas)**
```
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ H1 Liga Municipal Dominicana · Encuentre su ayuntamiento, sus trámites y datos…       │
├─ ▬ TERRITORIO ────────────────────────────────────────────────────────────────────────┤
│ ┌ col 1-5 (navy, texto blanco) ─────────┐ ┌ col 6-12 ─────────────────────────────────┐│
│ │ H2 Encuentre su municipio              │ │ Visor SIG municipal                       ││
│ │ Provincia (▾)                          │ │ [miniatura propia, alt]  o  solo enlace   ││
│ │ Municipio o junta (Escriba… ✕)         │ │ Leyenda: ● Obras en ejecución ■ Conclui-  ││
│ │ ┌ lista de sugerencias ─────────────┐  │ │   das ▲ Licitaciones (forma + texto)      ││
│ │ │ {Nombre}  [Ayuntamiento]          │  │ │ [Abrir el visor SIG (pestaña nueva)]      ││
│ │ │ Municipio · Prov. {x}             │  │ └───────────────────────────────────────────┘│
│ │ └───────────────────────────────────┘  │                                              │
│ │ Mostrando {n} de {N} entidades [Ver más]│ (fuera del listbox)                         │
│ └────────────────────────────────────────┘                                              │
│                                        [Imprimir][PDF][Correo] Texto [A][A+][A++] [Contr]│
├─ ▬ DATO ──────────────────────────────────────────────────────────────────────────────┤
│ ┌ {Indicador} ──┐ ┌ {Indicador} ──┐ ┌ {Indicador} ──┐ ┌ {Indicador} ──┐  (3 col c/u)   │
│ │ {valor}       │ │ {valor}       │ │ {valor}       │ │ {valor}       │                 │
│ │ Fuente → Fecha│ │ Fuente → Fecha│ │ Fuente → Fecha│ │ Fuente → Fecha│                 │
│ └───────────────┘ └───────────────┘ └───────────────┘ └───────────────┘                 │
├─ ▬ SERVICIO ─────────────────────── (4 tarjetas, 3 col) ──────── → Ver todos ─────────┤
├─ ▬ RENDICIÓN DE CUENTAS ──── (3 enlaces destacados, 4 col c/u) ───────────────────────┤
├─ ▬ ACTUALIDAD ────────────────────────────────────────────────────────────────────────┤
│ ┌ destacada col 1-7: img 16:9, H3, meta ┐ ┌ col 8-12: 3 titulares H3 + meta ┐           │
└───────────────────────────────────────────────────────────────────────────────────────┘
```
Se retiran de la portada: carrusel de relleno, "Cifras clave" sin fuente, "CUMPLIMIENTO 100%", "A+", sellos duplicados y el bloque "Agenda / Mesa de ayuda" mientras no tenga datos y canales confirmados (P-UX4).

### 5.3 Directorio (página `/directorio/` o bloque Territorio; mismo componente)

**Móvil**
```
Inicio › Servicios › Directorio            ← migas
[Imprimir][PDF][Correo] [A][A+][A++][Contr]
H1 Directorio de ayuntamientos y juntas
Elija la provincia y escriba el nombre del
municipio o de la junta de distrito.
Provincia
(Santiago                              ▾)
Municipio o junta de distrito
(Tam                                   ✕)
┌──────────────────────────────────────┐
│ Tamboril              [Ayuntamiento] │ ← option, tipo en texto + icono
│ ⌖ Municipio Tamboril · Prov. Santiago│
│ ──────────────────────────────────── │
│ Canca La Piedra    [Junta de distrito│ (ejemplo de forma; datos reales de API)
│ ⌖ Municipio … · Prov. Santiago       │
└──────────────────────────────────────┘
Mostrando {n} de {N} entidades
[Ver más resultados ({r})]
Datos: {fuente} · Actualizado: {fecha}
```
Nota: los nombres de este wireframe ilustran la forma del componente; en producción provienen solo del API.

**Estados en el mismo lugar del listado:**
```
Carga     │ Cargando resultados…  [esqueleto estático]          (aria-live polite)
Vacío     │ Elija una provincia o escriba un nombre para empezar.
Sin res.  │ No encontramos coincidencias para "xyz" en Santiago.
          │ • Revise la ortografía. • Use solo el nombre principal.
          │ [Buscar en todas las provincias]                     (role=status)
Caché     │ ⏱ Mostrando la última consulta guardada el {fecha}.  (chip stale)
Error     │ ⚠ El directorio no está disponible en este momento.
          │ [Reintentar]  → Escribir a {correo [pc]}             (role=alert)
Offline   │ Sin conexión. Cuando vuelva, la búsqueda se repetirá. [Reintentar]
          │ (deshabilitado con motivo hasta evento online)
```

**Escritorio:** mismo flujo; formulario col 1-5, resultados y paginación col 6-12 como lista persistente (no flotante) en la página dedicada; en portada la lista sigue flotante bajo el campo.

### 5.4 Ficha de municipio o junta (propuesta interna `/directorio/{slug}/`, ver P-UX1)

**Móvil**
```
Inicio › Servicios › Directorio › Tamboril
[Imprimir][PDF][Correo] [A][A+][A++][Contr]
[Ayuntamiento]  Provincia {Santiago}
H1 Ayuntamiento de {nombre}
┌ trazo del límite municipal (decorativo,┐
│ solo con cartografía oficial)          │
└────────────────────────────────────────┘
H2 Autoridad
{Alcalde/Directora}: {nombre} · Período {aaaa-aaaa}
H2 Contacto
[☎ Llamar {teléfono}]            44 px alto
[✉ Escribir {correo}]
Dirección: {dirección}  [Copiar dirección]
→ Cómo llegar (se abre en una pestaña nueva)
→ Sitio web oficial (pestaña nueva)
H2 Datos del municipio
Población: {valor} · Fuente: {ONE →} · Corte: {fecha}
Dato no disponible. La fuente aún no lo ha publicado.   ← si falta
──────────────────────────────────────
Fuente: METM (sistema de la LMD) · Actualizado: {fecha}
[Reportar un dato incorrecto]
→ Volver al directorio
```

**Escritorio:** col 1-8 (autoridad, contacto, datos), col 9-12 (tarjeta "Contacto rápido" con Llamar/Escribir fija dentro del contenido, no sobre él, y trazo del límite). Campos ausentes: texto "Contacto no disponible…" con canal; nunca vacío silencioso.

### 5.5 Resultados de búsqueda con conteo (`search.php`, A2 2.01.i.ii)

**Móvil**
```
Inicio › Búsqueda
H1 Resultados de búsqueda
(ayuntamiento tamboril            )[⌕]
12 resultados para "ayuntamiento tamboril"   ← role=status, también en <title>
Filtrar: → Todo (12) → Páginas (3)
         → Noticias (7) → Directorio (2)    (enlaces, aria-current)
──────────────────────────────────────
H2 → {Título del resultado}
Página · {fecha de actualización}
…{extracto con el término resaltado}…
──────────────────────────────────────
H2 → {Título}  Noticia · {fecha}·{lugar}
…
[‹ Anterior]  Página 1 de 2  [Siguiente ›]
```
Estados:
```
Consulta vacía  │ Escriba una palabra para buscar.         (validación, aria-describedby)
Sin resultados  │ No encontramos resultados para "xyz". Revise la ortografía,
                │ pruebe con una palabra más general o → explore por provincia.
                │ → Ver el mapa del sitio
Error           │ No pudimos completar la búsqueda. [Intentar de nuevo]
```
Escritorio: filtros en columna lateral col 1-3; resultados col 4-12. Título de pestaña: "{n} resultados para '{término}' · Búsqueda · Liga Municipal Dominicana". Búsquedas con `noindex`. Sin duplicados.

### 5.6 Noticias (archivo y noticia individual, A2 4.02.d)

**Archivo, móvil**
```
Inicio › Noticias
[Imprimir][PDF][Correo] [A][A+][A++][Contr]
H1 Noticias
Categorías: → Todas → {cat} → {cat}
┌──────────────────────────────────────┐
│ [img 16:9, width/height, alt]        │
│ H2 → {Titular}                       │ img y titular: un solo destino, 1 tab
│ {12 nov 2026} · {lugar} · {autor}    │
│ {extracto 2-3 líneas}                │
└──────────────────────────────────────┘ (×10)
[‹ Anterior] 1 [2] 3 [Siguiente ›]      aria-current="page"
```
**Noticia, móvil**
```
Inicio › Noticias › {titular corto}
[Imprimir][PDF][Correo] [A][A+][A++][Contr]
H1 {Titular}
{fecha <time>} · {lugar} · Fuente/autor: {x}
[foto 16:9]
Pie: {lugar}, {fecha}. Foto: {autor/fuente}
{cuerpo ≤ 70ch}
H2 Documentos
→ Descargar {nombre} (PDF, 1,2 MB, publicado el {fecha})
Contacto de prensa: {[pc]}
H2 Otras noticias  (3 titulares)
```
Escritorio: archivo en rejilla 3 × n (4 col por tarjeta); noticia con cuerpo col 1-8 y "Otras noticias" col 9-12. Sin noticias publicadas: la sección y el ítem de menú no se muestran (4.01.h). Sin carrusel automático.

### 5.7 404 y mantenimiento

**404 (cabecera, pie e identidad completas; indexable)**
```
Inicio › Página no encontrada
H1 No encontramos esta página
Es posible que la dirección tenga un error o
que la página haya cambiado de lugar. Estas
opciones pueden ayudarle:
(Buscar en el portal…             )[⌕]
[Ir al inicio]
[Encontrar mi municipio]
[Ver el mapa del sitio]
Si llegó aquí desde un enlace del portal,
avísenos para corregirlo: {canal [pc]}.
```
**Mantenimiento (solo sitio completo, HTTP 503 + Retry-After; sin menú navegable)**
```
┌──────────────────────────────────────┐
│ ▣ Identificador oficial              │
│ [logo] Liga Municipal Dominicana·LMD │
├──────────────────────────────────────┤
│ H1 Estamos mejorando el portal       │
│ El portal no está disponible por una │
│ tarea técnica programada. Volveremos │
│ el {fecha} a las {hora} (hora de RD).│
│ (o, sin hora cierta: "…lo reabriremos│
│ en cuanto sea seguro.")              │
│ Para algo urgente: {tel/correo [pc]} │
├──────────────────────────────────────┤
│ © 2026 Liga Municipal Dominicana     │
└──────────────────────────────────────┘
```
Escritorio: mismo contenido centrado en col 3-10. Se elimina el mantenimiento por página (`page-maintenance.php`) por contradecir 4.01.h.

### 5.8 Pie (A2 3.02.f, 3.04.c)

**Móvil**
```
┌──────────────── fondo navy #001938 ──┐
│ [isotipo LMD ≤56]  [logo Gob. ≤75]   │
│ Conócenos ▾                          │ acordeones (button aria-expanded)
│   Liga Municipal Dominicana (LMD)    │
│   → Sobre nosotros → Servicios →…    │
│ Contáctanos ▾                        │
│   Tel. {[pc]} · Correo {[pc]}        │
│ Búscanos ▾                           │
│   {dirección [pc]}, Santo Domingo, RD│
│ Infórmate ▾                          │
│   → Términos de uso                  │
│   → Política de privacidad           │
│   → Preguntas frecuentes             │
│   → Mapa del sitio                   │
│   → Accesibilidad [cuando exista]    │
│ [f][ig][x][yt] ≤16 px, área 44×44    │ máx. 4, logos oficiales a color
│ [▲ Sellos NORTIC vigentes] cerrado   │ pestaña hacia arriba; ausente si 0
│ © 2026 Liga Municipal Dominicana.    │
│ Todos los derechos reservados.       │
└──────────────────────────────────────┘
```
**Escritorio**
```
┌──────────────────────────────────────── navy ─────────────────────────────────────────┐
│ [isotipo≤56] [Gob.]  │ Conócenos        │ Contáctanos      │ Búscanos     │ Infórmate │
│                      │ LMD · enlaces    │ Tel/Fax/Correo   │ Dirección    │ Términos  │
│                      │                  │                  │              │ Privacidad│
│                      │                  │                  │              │ FAQ · Mapa│
├───────────────────────────────────────────────────────────────────────────────────────┤
│ Sellos vigentes: [100×100] Vigente hasta {fecha} · Verificado el {fecha} → Verificar  │
│ Redes: [f][ig][x][yt]                       © 2026 Liga Municipal Dominicana. Todos…  │
└───────────────────────────────────────────────────────────────────────────────────────┘
```
Enlaces subrayados, foco blanco. Se retiran "Desarrollado por OGTIC", `href="#"`, `info@ogtic.gob.do` y el mensaje "No hay certificaciones registradas".

### 5.9 Design tokens (resumen; fuente única: [[Direccion de Arte - Big Idea]] §2-3)

No existe `design-system/<proyecto>/MASTER.md`; el contrato de tokens vigente es la nota de arte (archivo propuesto `liga-municipal-dominicana/assets/css/tokens.css` en el padre; el hijo solo sobrescribe `--lmd-*`). No se inventan tokens nuevos aquí.

| Grupo | Tokens que consume esta UX |
|---|---|
| Color texto | `--lmd-text` (#111C2C, 17,12:1), `--lmd-text-muted` (#43474F, 9,32:1), `--lmd-text-on-dark` (#FFF) |
| Color acción | `--lmd-link` / `--lmd-action-primary` (SDD #003670, 11,92:1), `--lmd-action-accent` (SDD #DC052D, 5,12:1), `--lmd-action-accent-hover` (#A50E1E) |
| Superficies | `--lmd-bg` (#F4F6F9), `--lmd-surface` (#FFF), `--lmd-surface-alt` (SDD #F3F3F3), `--lmd-surface-strong` (#001938: Territorio y pie) |
| Estado | `--lmd-status-ok` (#15803D, con texto), `--lmd-status-stale-ink/bg` (#92400E/#FEF3C7, 6,37:1), `--lmd-control-border` (#64748B, 4,76:1) |
| Foco | `--lmd-focus-color` (#003670; blanco sobre navy; naranja SDD en alto contraste), `--lmd-focus-width` 2 px, `--lmd-focus-offset` 2 px |
| Tipografía | `--lmd-font-family` Poppins autoalojada; escala `min` 12 px · `small` 14 · `body` 16 · `h3` 20/22 · `h2` 24/28 · `display` 28/36 · `data` 32/40 (rem) |
| Espaciado | `--lmd-space-1…24` (base 4 px); secciones 48 px móvil / 64 px escritorio; `--lmd-container-max` 75rem; `--lmd-radius` 4 px; `--lmd-target-min` 44 px |
| Dimensiones A2 | logo 40/44 px, menú 56 px, buscador 246×40, cuadrícula 32 px, isotipo ≤ 56, logo Gob. móvil ≤ 75, redes ≤ 16, sello 100 px |
| Motion | 120/200/300 ms, `cubic-bezier(0.2,0,0,1)`; 0,01 ms con reduced-motion |
| Herramientas | `html[data-lmd-text-size]` (112,5 % / 125 %), `html[data-lmd-contrast="alto"]` |

**Retirados:** `#002D5D`, `#0A2540`, `#BB001E`, `#2ECC71` y `#9370F0` para texto, familias Tailwind; Inter, Roboto y DM Sans; sombras decorativas.

**Responsive:** ≤ 639 px 4 col, una columna de contenido, acordeones en el pie; 640-1023 px 8 col, tarjetas de dato 2 × 2, noticias 2 col; ≥ 1024 px 12 col. Ningún dato se oculta en móvil: se apila en el mismo orden de lectura del DOM.

### 5.10 Trazabilidad pantallas → requisitos A2:2023 / B2:2017

IDs de [[Brechas - A2 2023 y B2 2017]].

| Pantalla / componente | A2:2023 | B2:2017 / WCAG 2.2 | Brechas que cierra |
|---|---|---|---|
| Cabecera | 3.01.b.vii, 3.02.a-b, 3.02.g, 3.04.a, 4.01.b-c, 2.01.d, 2.01.i.ii.a, 7.01.k | 3.02.1.a, 3.02.4.a, 3.04.1.b; 2.4.11, 2.5.8 | D5, D6, D17, D18, U11, U12, U19, U24, C2, C3, A10, A11, A16 |
| Barra de herramientas | 2.01.e, 7.01.v | 3.01.4.d (1.4.4), 1.4.3 | U13, A22, A21 |
| Portada | 3.02.e.ii, 4.01.h, 7.01.m, 7.01.w, 6.01.b.iv | 3.02.2.b, 3.01.4.c | D7, C7, A13, A23, E2, D14 (duplicado) |
| Directorio | 2.01.i.i, 2.01.b.vii-ix, 7.01.f, 7.01.g, 7.01.z | 3.01.3.c, 3.03.2.a-b, 3.03.3.a-c, 3.04.1.b | U5, U17, A6, A7, A26 |
| Ficha de municipio | 2.01.b.iii, 4.01.d-e, 7.01.n | 3.02.4.d, 3.02.4.f | U4, C4, A14 |
| Resultados de búsqueda | 2.01.i.ii.a-d, 6.01.j | 3.02.4.e-f | U19, U20, A30, E9 |
| Noticias | 4.02.d, 2.01.i.iii, 2.01.b.xiii, 7.01.a-b, 7.01.n | 3.01.1.a, 3.01.4.e | C11, U21, U8, A1, A2, A14, U3 |
| 404 / mantenimiento | 2.01.b.xii, 6.01.i.ii, 4.01.h, 7.01.y | 3.03.2.c-d | U7, E7, C7, A25 |
| Pie | 3.02.f, 3.02.f.i, 3.04.c, 4.02.f-h, 6.01.i | 3.03.2.c (ayuda consistente 3.2.6) | D8-D16, D20, D12, E6, A17 |
| Todas (plantillas del hijo) | 2.01.b.iii, 2.01.c.iii, 6.01.b, 6.01.e, 6.01.g, 7.01.d, 7.01.s | 3.04.1.a, 2.02-2.05 | U4, U9, E1, E3, E5, A4, A19, A31, A35 |

### 5.11 Decisiones que requieren aprobación del dueño

| # | Decisión | Recomendación | Impacto si se rechaza |
|---|---|---|---|
| D1 | Big Idea **"Cada municipio cuenta"** como concepto rector | Aprobar | Se reabre la dirección creativa; el orden de portada pierde su justificación |
| D2 | **Retirar los colores sin contraste** (`#BB001E`, `#002D5D`, `#0A2540`, verdes y morado SDD para texto, `#0087FF` en texto normal) | Aprobar; reincorporar `#002D5D` solo si Comunicaciones acredita que es oficial | Riesgo directo de no conformidad AA (A2 7.01.i, B2 3.01.4.c) |
| D3 | **Poppins como tipografía única**, autoalojada | Aprobar | Mantener 4 familias suma terceros (A2 5.04.2.ii) y distancia con el SDD |
| D4 | **Orden de portada Territorio → Dato → Servicio → Rendición → Actualidad** | Aprobar | Volver a abrir con carrusel institucional y cifras sin fuente |
| D5 | Sustituir el carrusel de portada por destacado único + lista | Aprobar | Si se conserva: solo manual, con Pausa y sin bucle |
| D6 | Barra de herramientas bajo las migas (fuera de la cabecera) | Aprobar | Ubicarla en cabecera incumple A2 3.02.b |

Para cerrar el diseño de UX hacen falta respuestas a preguntas abiertas (5.13).

### 5.12 Decisiones visuales para el README

- **SDD primero:** los componentes del Kit SDD se heredan sin reinterpretar y lo propio vive en tokens `--lmd-*`. Se retira Tailwind en runtime.
- **Sin fuente y fecha, no se publica:** toda cifra, sello o afirmación lleva procedencia y fecha. Si falta, el bloque no se renderiza.
- **Portada orientada al territorio:** la primera sección es el directorio de ayuntamientos y juntas, seguida de datos, servicios, rendición de cuentas y noticias.
- **Accesibilidad AA contra WCAG 2.2:** foco visible, objetivos de 44 px, herramientas de tamaño de texto y contraste bajo las migas, y sin movimiento automático.
- **Tipografía e iconos únicos:** Poppins autoalojada y un sprite SVG lineal. Sin fuentes icónicas por CDN.

### 5.13 Necesidades de datos para el architect (sin contratos ni endpoints)

| Pantalla | Información requerida |
|---|---|
| Cabecera / pie | Logo e isotipo oficiales a color (vector); nombre legal y siglas; teléfono, fax, correo y dirección institucionales; redes verificadas (las 5 también en móvil); URL de Términos, Privacidad y FAQ; listado de Ventanillas e Instituciones; sellos con norma, emisión, vencimiento, URL de verificación y fecha de verificación manual |
| Portada, bloque Dato | 3-4 indicadores con valor, unidad, fuente con URL, fecha de corte y umbral de frescura (data-analyst) |
| Directorio | Provincias; entidades con nombre, tipo, municipio y provincia; total y paginación; indicador honesto de origen (vivo, caché con fecha o error), sin fixtures |
| Ficha | Autoridad y período, teléfono, correo, dirección, sitio web, coordenadas o enlace a mapa, fecha de actualización y fuente por campo; contorno cartográfico oficial con licencia (opcional) |
| Búsqueda | Conteo total, conteo por tipo (página, noticia, entidad del directorio), extracto, fecha y paginación |
| Noticias | Título, fecha, **lugar**, **fuente o autor**, imagen con `alt` y pie (lugar, fecha, autor), categoría y adjuntos con tipo, tamaño y fecha |
| Herramientas | URL canónica y título de cada página (correo y PDF) |
| Mantenimiento | Fecha y hora de regreso, si se conoce; canal urgente |

### 5.14 Preguntas abiertas

- **P-UX1:** ¿La ficha de municipio será **interna** (`/directorio/{slug}/`, recomendada: misma pestaña, migas, herramientas y SEO propio) o seguirá **externa** en `municipalidadentusmanos.gob.do` (METM) con aviso de pestaña nueva? Depende del ADR y de qué campos expone el API.
- **P-UX2:** ¿Se acepta "Directorio" como subitem de Servicios sin alterar los nombres obligatorios del menú (A2 4.01.a)? Hay que confirmarlo contra el texto de la norma.
- **P-UX3:** ¿Las entidades del directorio deben aparecer en la búsqueda general del sitio?
- **P-UX4:** El bloque "Agenda de capacitación / Mesa de ayuda" tiene canales (central, WhatsApp, ticket) sin confirmar como institucionales. ¿Se mantiene en portada cuando haya datos y canales verificados, o pasa a Servicios → ICAM?
- **P-UX5:** ¿Qué textos institucionales, contactos y contacto de prensa se tienen? Hoy todos están `[por confirmar]`.
- **P-UX6:** ¿El mecanismo de PDF será la impresión del navegador o un PDF generado en el servidor? Lo decide el ADR, pero afecta la etiqueta del botón.
- **P-UX7:** ¿Se confirma el nombre exacto de los ítems del menú en la A2:2023 (por ejemplo "Contacto" o "Contáctanos")?

### 5.15 Trazabilidad de herramientas (ui-ux-pro-max)

Script: `C:/Users/geboa/.claude/plugins/synced/…/ui-ux-pro-max~g3/src/ui-ux-pro-max/scripts/search.py` (intérprete `python`).

| Comando | Resultado | Uso |
|---|---|---|
| `search.py "government public portal accessibility" --domain ux` | Alt text, errores anunciados (`role="alert"`/`aria-live`), contraste 4,5:1 | 4.4, 4.5 |
| `search.py "search results empty state" --domain ux` | "No results" con sugerencias; autocompletado con debounce; vacío con acción | 4.4, 5.3, 5.5 |
| `search.py "offline network error" --domain ux` | Errores anunciados; error en línea con `aria-describedby`; resumen enfocable | 4.4 (offline, formularios) |
| `search.py "reduced motion focus keyboard" --domain ux` | `prefers-reduced-motion`; foco visible; 2.4.12 es AAA (no se exige como AA) | 4.5 |
| `search.py "touch target size" --domain ux` | Web: 24 px mínimo WCAG 2.2 AA; 44 pt en iOS como guía | 4.5 (44 px de diseño, 24 px de piso normativo) |
| `search.py "government institutional portal" --domain landing` | 0 resultados | Reintento abajo |
| `search.py "public service directory" --domain landing` (reintento) | 0 resultados | **Fallback sin coincidencia**: la estructura de portada sale de A2 3.02.e y de la nota de arte |
| `--design-system --persist` | **No ejecutado** | El design system ya está definido en [[Direccion de Arte - Big Idea]] y persistirlo escribiría documentación en el repo, lo que la regla del vault prohíbe |

---

**Estado:** Estructura completada (Etapa E). Las decisiones D1-D6 y las preguntas P-UX1 a P-UX7 requieren respuesta del dueño antes de los ADR de las olas P1-2, P1-3 y P1-5. Ninguna acción en producción.

Diseño UX listo para el arquitecto.

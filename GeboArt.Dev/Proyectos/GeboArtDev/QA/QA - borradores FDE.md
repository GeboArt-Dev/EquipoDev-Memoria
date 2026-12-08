---
tipo: qa
proyecto: GeboArtDev
fecha: 2026-11-29
autor: qa-engineer
veredicto: APROBADO (Re-QA 2026-11-29; el primer informe fue RECHAZADO)
tags: [GeboArtDev, qa]
---

# QA - borradores FDE (8104-8110)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Implementación: [[Implementacion - borradores FDE]] · ADR: [[ADR 001 - implementacion reposicionamiento FDE]] · Copy: [[Copy - sitio FDE]] v2.2

Alcance: solo lectura sobre el sitio. Se leyó `_elementor_data` por REST (`context=edit`) de los 7 borradores y de las 9 páginas publicadas. No se escribió nada en el sitio. Datos de trabajo fuera del repo y del vault (carpeta temporal de sesión). La contraseña de aplicación no se imprimió.

## Veredicto: **RECHAZADO**

Dos hallazgos Bloqueantes (contraste AA de la tarjeta WEBSAFE y contenido heredado en Sobre mí) y uno Mayor (cifra "13 sitios"). Los 7 borradores vuelven al dev (paso 5). El resto de los criterios pasa. No se actualizó el `README.md`: la regla exige hacerlo al validar y no hay validación; la nota de implementación lo difiere a la publicación.

## Tabla de verificación

| Criterio (tarea / ADR sec. 11) | Test asociado | Resultado |
|---|---|---|
| Copy: hero literal v2.2 (eyebrow, H1, subtítulo, apoyo, CTA, microprueba) | Diff de textos 8104 vs copy 1.1 | OK |
| Copy: textos coinciden sección por sección | Diff por oraciones, 7 páginas (ver "Diferencias de copy") | OK con diferencias Menores |
| D: cero `[PENDIENTE`, `PENDIENTE DUEÑO`, `Arturo`, `Bueno`, `ISO 27001`, `Lorem`, U+200B, `SErvicios`, `gebaort` (incluye URLs decodificadas) | Escaneo de todas las cadenas de los 7 JSON | OK (0 coincidencias) |
| D: sin nombres propios, testimonios, logos, cifras o certificaciones inventados | Escaneo de nombres, cifras y widgets | **FALLA** (B2, M1) |
| Precios 700/600/650 en texto y en `wa.me?text=` | Decodificación de los 3 enlaces en 8104 y 8105; búsqueda de 500/350 | OK |
| Teléfono +1 (849) 201-9391 y emergencias de fin de semana | Conteo por página (8104, 8105, 8106, 8107, 8109 con número; 8110 con la frase, sin número, igual que el copy) | OK |
| A: enlaces internos y anclas resuelven | 34 enlaces únicos; anclas contra `_element_id`/`id` del borrador destino | OK con condición (ver "Enlaces") |
| A: externos 2xx/3xx | HEAD/GET con 15 s de límite | OK |
| C: un solo H1 y jerarquía sin saltos | Recorrido de widgets heading y HTML | OK (1 H1 en las 7); Menor m5 |
| C: texto de botones descriptivo | Lista de botones por página | OK |
| C: alt en imágenes | Lectura de `image.alt` | OK con Menor m6 |
| C: contraste AA (4,5:1 texto; 3:1 grande y componentes) | Cálculo WCAG con colores del Kit 91 y del JSON | **FALLA** (B1); Menor m4 |
| F: blog 5730 y 9 páginas publicadas sin cambios | SHA-256 de `_elementor_data` y `modified_gmt` contra `manifest.json`; integridad de los 40 archivos de respaldo | OK |
| F: Kit sin cambios | Kit 91 `modified_gmt` 2025-01-31 (anterior a la sesión) | OK |
| F: muestra de 5 entradas | Ids 1160, 1279, 1319, 1390, 1471: `modified_gmt` de 2023, estado `publish`; total 2712 igual que el inventario | OK (ver límite abajo) |
| Nada publicado | 7 borradores en `draft`; las 9 originales en `publish` | OK |
| Tests | `node --test tests/` en `tools/fde` | OK (31 de 31) |
| G: Lighthouse "antes" | `npx --no-install lighthouse` | No ejecutado (no disponible) |
| E: metas Yoast, `refresh`, caché | Requiere el mu-plugin, que aún no está subido | No verificable (pendiente) |
| B: responsive, CTA en primer viewport, burbuja Chatway | Requiere render autenticado | No verificable (revisión del dueño) |

## Hallazgos

### Bloqueantes

**B1. Contraste AA insuficiente en la tarjeta WEBSAFE de Servicios (8105).** Es una sección modificada, así que aplica el criterio 11-C.
- Pasos: leer 8105, columna `57eb7f8` (fondo global `primary` #FF7B00), widgets `5b3401d`, `405bee9`, `bc62494`, `8f8854e`, `e43537a`, `a07ef0d`, `c046655`.
- Esperado: texto normal ≥ 4,5:1, texto grande y bordes de botón ≥ 3:1.
- Obtenido: texto blanco sobre #FF7B00 = 2,60:1 (título, precio, subtítulo y lista); botón "Cotizar WEBSAFE" con texto #404040 sobre #FF7B00 = 3,99:1; borde #006884 sobre #FF7B00 = 2,44:1. El botón mejoró respecto al original (blanco, 2,60:1) pero sigue sin llegar.
- Sugerencia: texto #000000 sobre #FF7B00 (8,09:1), o fondo `accent` #006884 con texto blanco (6,34:1) y botón blanco.
- El resto de combinaciones medibles pasa (ver tabla de contraste).

**B2. Sobre mí (8106) conserva el timeline del original con nombres de organizaciones y una cifra no autorizadas por el copy.**
- Pasos: leer 8106, widget HTML `04fa0d3`.
- Contiene "OPGSOFT - Rojas Lee Rojas", "Óptica Almanzar", "Colegio Luis Muñoz Rivera", "Desetech Systems, SRL", "Contact America LLC", "PayPort Inc", "Confidencial", y la cifra "soporte a 27 sucursales". Ninguno está en el copy v2.2.
- Esperado (decisión 3 y criterio 11-D): sin nombres propios y sin cifras no respaldadas. El ADR eliminaba este widget.
- Obtenido: el widget se conservó (divergencia que el dev ya señaló). Además tiene faltas de ortografía heredadas ("socidad", "creción", "tecnologias", "analisis", "ha alumnos") y un `@media` inválido (`min-width: 400px ?? max-width: 660px`).
- Requiere decisión del dueño: eliminar el widget, o conservarlo sin nombres ni cifra y con ortografía corregida.

### Mayores

**M1. Cifra "13 sitios publicados en el portafolio" no coincide con el portafolio (8104, sección "Trayectoria verificable").**
- El respaldo de la página 2063 lista 12 proyectos (incluye "OQ Lucia Roque"). La lista de la portada nombra 11. El copy v2.2 trae "13".
- Esperado: cifra verificable. Obtenido: no verificable y contradice la página enlazada.
- Acción: el copywriter confirma el número, o se retira la cifra.

### Menores

- **m1.** Contratar (8107) no incluye el formulario de 16 campos ni el microcopy "Formulario de 2 minutos" (decisión R13, ya documentada). El H1 "Solicitar una Auditoría" lleva a una página con Calendar, WhatsApp, teléfono y correos. El aviso "Este canal no es para emergencias" es ambiguo sin formulario; el copy decía "Este formulario no es el canal para emergencias".
- **m2.** Reemplazo de "ISO 27001" por "PCI DSS o SOC 2" (8109, Alcance y límites). El copy v2.2 dice "PCI DSS, SOC 2 o ISO 27001". El reemplazo es consistente con el criterio 11-D del ADR, pero se aparta del copy aprobado. El copywriter debe confirmar.
- **m3.** Servicios secundarios en 8105 conservan listas del original que no están en el copy y con erratas: "Analisis de palabras clave", "Revisión y analisis", "Incluye US$150 en pautas", "/ Mes". Si el original ya las tenía, no son regresión.
- **m4.** Texto #7A7A7A sobre blanco = 4,29:1 (listas SEO y SEM en 8105, `73ab948`, `142164f`, y el texto "Optimización de la web"). No llega a 4,5:1.
- **m5.** Jerarquía en las tarjetas SEO/SEM/WEBSAFE de 8105: H3 ("SEO") seguido de H2 ("US$700"). Los precios no deberían ser H2. No hay saltos que rompan la navegación, pero el esquema queda invertido.
- **m6.** Imágenes decorativas `Mask-Group-2.png` (todas las páginas) sin `alt` en el JSON. Elementor tomará el alt de la biblioteca; hay que verificarlo en el render. La imagen de la portada `geboart_selfy_rigth-e1686153075903.png` lleva como alt una cita larga que no describe la imagen, y devuelve 403 (también en la portada publicada, así que viene de antes).
- **m7.** Widget `testimonial` en Sobre mí con la cita "La costumbre se hace ley." atribuida a GeboArt.Dev con su logo. Es del original y no es un testimonio de cliente, pero se ve como uno. El dueño decide si se queda.
- **m8.** Dependencia de publicación: `/como-trabajo/`, `/forward-deployed-engineer/` y `/para-agencias/` devuelven 404 hasta publicarlas. Las 3 páginas nuevas deben salir antes que la portada, o en la misma ventana, para que los enlaces del hero y del menú no queden rotos. Las 4 páginas existentes responden 200.
- **m9.** La portada conserva la sección "Sobre mí / Conoce mis inicios" (Pentium 4, autodidacta), que no está en el copy v2.2.
- **m10.** Los enlaces del Contratar a Skype (`join.skype.com`) y Twitter heredados responden 200 tras redirección; `join.skype.com` redirige a `teams.live.com`. Conviene confirmar que sigan vigentes.

## Diferencias de copy (borrador frente a v2.2)

**Hero (8104): idéntico.** Eyebrow, H1 (frase ancla, primera mitad), subtítulo (segunda mitad), apoyo, CTA principal "Solicitar Auditoría" → /contratar/, CTA secundario "Ver cómo trabajo" → /como-trabajo/ y microprueba coinciden palabra por palabra. Microcopy bajo el botón: omite "Formulario de 2 minutos." (ver m1). Terminal con la etiqueta "Ejemplo ilustrativo": presente.

**Textos añadidos que no están en el copy** (todos son rótulos o transiciones, sin afirmaciones nuevas salvo la nota):
- "Evidencia" (cinta) + H2 "Entregables que puedes revisar" (8104). El texto debajo sí es del copy ("Línea de cierre").
- "Importante" (cinta) + H2 "Qué significa atención inmediata" (8104 y 8105). El copy tenía solo la nota en texto pequeño.
- "Trayectoria" (cinta) con el H2 "Trayectoria en resumen", y "Recorrido" / "Mi recorrido profesional" con la frase "De soporte y docencia en informática a gestión de TI, desarrollo web y proyectos." (8106). Esa frase es nueva y resume el timeline heredado.
- Otras cintas y H2 estructurales: "El problema", "Qué es un FDE", "Servicios", "Presencia digital", "Proceso", "Más detalle" + "Proceso, estándares y límites por escrito", "Proyectos", "Portafolio", "Para quién", "Siguiente paso", "Elige cómo quieres comunicarte", "Tres pasos, sin compromiso", "Cómo nos comunicamos", "Historia", "El rol", "Comparación", "Contexto", "Responsabilidad", "Cómo trabajo yo / Cuatro paquetes".
- Tarjeta 4 de la portada: añade "Atención crítica 24/7 con primera respuesta en 1 hora o menos (ver SLA)". Es coherente con v2.2.
- Pilar Estable: "escenarios típicos de más abajo" pasa a "escenarios típicos".
- Cada paquete de 8105 antepone "El problema:" y cada tarjeta de la portada antepone "Resultado:" / "Entregable clave:" (formato de tabla a tarjeta).
- Portada: bloque heredado "Conoce mis inicios" (m9).
- Sobre mí: se omite el rótulo "Lo que hago, en una línea cada cosa"; "Contacto" cambia "formulario en /contratar/" por "solicitud en Contratar".
- Contratar: el H2 "Cuéntame qué construiste…" toma el subtítulo del copy, y se unen "Intro" y subtítulo.

**ISO 27001 → PCI DSS o SOC 2:** ver m2.

## Precios, canales y contenido prohibido

- WhatsApp 8104 y 8105 (decodificados): SEO "US$700 / mes", SEM "US$600 / mes", WEBSAFE "US$650 / mes". Coinciden con el precio visible. Cero apariciones de US$500, US$350 o "Mantenimiento".
- Número de WhatsApp 18492019391 coincide con +1 (849) 201-9391. El enlace `wa.me/message/CLY74P3LTSI7B1` responde 302→200.
- Marcadores y marca: 0 coincidencias en los 7 JSON. Sin `<script>`, `<style>` global, ni handlers `on*`. El único `<style>` es el del timeline de 8106, con selectores de clase propios (`.timeline`, `.flag`, `.direction-*`).
- Cifras revisadas: "más de 10 años", "100 modelos / 80 tareas / 45 %" (Veracode, con fuente enlazada y nota de contexto), "hasta 40 cambios al mes", "US$150 de pauta", plazos del SLA. Fuera del copy o dudosas: "27 sucursales" (B2) y "13 sitios" (M1).

## Enlaces

| Tipo | Resultado |
|---|---|
| Internos publicados (`/contratar/`, `/servicios/`, `/sobre-mi/`, `/portafolio/`) | 200 |
| Internos a páginas nuevas (`/como-trabajo/`, `/forward-deployed-engineer/`, `/para-agencias/`) | 404 hasta publicar (m8); los destinos existen como borrador |
| Anclas (`#alcance-y-limites`, `#sla`, `#checklist`, `#ejemplo-informe`, `#ejemplo-adr`, `#escenarios`) | Todas existen en su borrador destino |
| Anclas del menú 5 (`#inicio`, `#sobre-mi`, `#servicios`) | Existen en 8104 |
| Externos: Veracode, Pragmatic Engineer, Instagram, Twitter | 200 |
| Externos: WhatsApp (4), Google Calendar, Skype | 302→200 |
| Imágenes (7 de 8) | 200; `geboart_selfy_rigth-e1686153075903.png` 403 (m6) |

## Contraste (colores del Kit 91: primary #FF7B00, secondary #404040, text #7A7A7A, accent #006884; blanco y #F9F9FC)

| Texto sobre fondo | Razón | Uso | Resultado |
|---|---|---|---|
| #404040 sobre #FFFFFF | 10,37 | cuerpo, listas, descripciones (7 páginas) | OK |
| #404040 sobre #F9F9FC | 9,87 | cuerpo del hero (8104) | OK |
| #006884 sobre #FFFFFF | 6,34 | cintas y botones rellenos (blanco sobre #006884 = 6,34) | OK |
| #006884 sobre #F9F9FC | 6,03 | cinta del hero | OK |
| #FFFFFF sobre #000000 | 21,00 | terminal del hero | OK |
| #404040 sobre #FF7B00 | 3,99 | botón WEBSAFE | FALLA (B1) |
| #FFFFFF sobre #FF7B00 | 2,60 | tarjeta WEBSAFE | FALLA (B1) |
| #006884 sobre #FF7B00 | 2,44 | borde del botón WEBSAFE | FALLA (B1) |
| #7A7A7A sobre #FFFFFF | 4,29 | listas SEO y SEM | FALLA menor (m4) |

Los H1/H2/H3 sin color propio heredan #404040 del Kit (verificado en `post-91.css` publicado). Los H1 de las páginas interiores se apoyan en la imagen `bg-header.png`: ratio no calculable en estático, pasa a la revisión visual.

## Blog y páginas publicadas

| Elemento | SHA-256 `_elementor_data` | `modified_gmt` |
|---|---|---|
| 5730 blog (testigo) | igual al respaldo | 2025-01-31T02:58:16, igual |
| 168, 560, 420, 254, 2063, 801, 820, 1129 | iguales | iguales |

- Los 40 archivos del respaldo coinciden con los SHA-256 de `manifest.json`.
- Límite: el respaldo no incluye entradas, así que para las 5 entradas no existe SHA de referencia. La evidencia es indirecta: todas tienen `modified_gmt` de 2023, anteriores a la sesión, y el total sigue en 2712.

## Tests y rendimiento

- `node --test tests/` en `tools/fde`: 31 pruebas, 31 en verde, 0 fallos.
- Lighthouse: `npx --no-install lighthouse` falla (no hay instalación local ni global). No se instaló nada. Hay Chrome y Edge en la máquina; la medición queda para cuando el dueño autorice una instalación local del paquete.
- Línea base parcial de la portada publicada (https://geboartdev.com/, 3 mediciones con curl): HTTP 200, TTFB 0,66-0,91 s, total 0,73-0,98 s, HTML 194.631 bytes, `x-cache: HIT/GZIP` (atec APCu). No sustituye a Lighthouse.

## Pendiente para la revisión visual del dueño (la vista previa requiere sesión)

1. Render en móvil (360×640, 768×1024) y escritorio (1280×800): sin scroll horizontal ni contenido cortado, sobre todo el timeline de 662 px de 8106, las tablas de 8108, 8109 y 8110, y las tarjetas de 2 columnas.
2. CTA principal del hero dentro del primer viewport a 360×640.
3. Ningún CTA bajo la burbuja de Chatway.
4. Terminal del hero (negro, texto blanco, etiqueta "Ejemplo ilustrativo").
5. Contraste real de los H1 sobre `bg-header.png` y de las tarjetas de precios tras corregir B1.
6. FAQ con `<details>`: foco visible y operación con teclado.
7. alt efectivo de las imágenes decorativas (m6) y estado del CSS de Elementor tras `refresh`.
8. Metas Yoast, `css_status`, `post_content` y caché: se comprueban cuando se suba el mu-plugin.
9. Lighthouse antes/después (criterio G) y Accessibility ≥ 90.

## Siguiente paso

Vuelve a frontend-dev: B1, B2 (con decisión del dueño), M1 y los Menores m1-m7. Tras el fix, QA repite diff, contraste y la verificación del blog. Hasta entonces no se actualiza el README.

---

## Re-QA (2026-11-29, tras las correcciones del frontend-dev)

Solo lectura, mismos criterios. Se volvió a leer `_elementor_data` de los 7 borradores. Decisiones del dueño aplicadas: el timeline de Sobre mí se conserva con nombres reales (excepción aprobada, ya no es hallazgo) y Contratar va sin formulario (R13 deja de ser hallazgo).

### Veredicto Re-QA: **APROBADO** (para vista previa; la publicación sigue sujeta a G1/G2 y a la revisión visual del dueño)

| Hallazgo | Verificación | Resultado |
|---|---|---|
| B1 tarjeta WEBSAFE | Título, precio, subtítulo, lista y botón en #000000 sobre #FF7B00 = 8,09:1; borde del botón negro (≥ 3:1) | OK |
| B2 timeline de Sobre mí | Conservado con nombres reales por decisión del dueño; sin la cita testimonial | OK (excepción aprobada) |
| M1 cifra de sitios | "13 sitios" ya no aparece en 8104; queda "más de 10 años… Ver los proyectos publicados" | OK |
| m2 exclusión de la Auditoría | 8109: "PCI DSS, SOC 2 o ISO 27001" (texto exacto v2.2). Es la única aparición de "ISO 27001" en los 7 JSON | OK |
| m1 Contratar | Sin formulario; frase nueva "Para emergencias críticas en fin de semana o feriado, llama al +1 (849) 201-9391" | OK |
| m3 erratas SEO/SEM | Sin "Analisis"; "Incluye US$150 de pauta" | OK |
| m4 gris #7A7A7A | Pasa a #404040 (10,37:1 sobre blanco) | OK |
| m5 precios como H2 | Ahora `div` bajo el H3 del plan; sin H2 de precio | OK |
| m6 alt | Retrato con alt descriptivo; decorativas con alt vacío explícito en la portada. `Mask-Group-2.png` sigue sin `alt` en el JSON (depende de la biblioteca de medios) | Menor abierto: confirmar en el render |
| m7 testimonial | Eliminado | OK |
| m9 "Conoce mis inicios" | Eliminado de la portada | OK |
| m10 Skype | Enlace retirado | OK |
| Ancla `#sobre-mi` | Existe una sola vez, en la sección "Lo que puedes exigirme" de 8104; las anclas `inicio` y `servicios` siguen presentes | OK |
| Hero, precios y WhatsApp | Sin cambios: 700/600/650 en texto y en `wa.me`, teléfono y emergencias presentes | OK |
| Contenido prohibido | 0 coincidencias de marcadores, "Arturo", "Bueno", "Lorem", U+200B, `SErvicios`, `gebaort` | OK |
| H1 | Uno por página, 7 de 7 | OK |
| Publicadas y blog | Las 9 páginas (incl. 5730) con SHA-256 y `modified_gmt` iguales al respaldo; 40 archivos del respaldo íntegros; 2712 entradas; muestra de 5 entradas con `modified_gmt` de 2023 | OK |
| Tests | `node --test tests/`: 33 de 33 en verde | OK |

Notas del recálculo de contraste: las filas "FALLA" del script (botones transparentes `#02010100` leídos como opacos, y el terminal blanco sobre fondo propio negro) son artefactos de medición; reales: botones SEO/SEM #404040 sobre blanco 10,37:1, terminal 21:1.

### Pendiente (sin cambios)
- Revisión visual del dueño: móvil y escritorio, CTA del hero en 360×640, timeline fluido de 8106, burbuja de Chatway, H1 sobre `bg-header.png`, foco y teclado de las FAQ.
- Metas Yoast, `refresh` y caché: tras subir el mu-plugin.
- Lighthouse antes/después: no disponible sin instalar.
- Las 3 páginas nuevas devuelven 404 hasta publicarse: publicarlas antes o junto con la portada.
- Revisar el menú 5 en G1 (el ancla `#sobre-mi` ahora apunta a "Lo que puedes exigirme").
- README y versión: se actualizan al publicar.

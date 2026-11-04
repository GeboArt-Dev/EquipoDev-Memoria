# UX: home Stitch y páginas interiores

Estado: **aprobado conjuntamente con ADR por el dueño el 13 de octubre de 2026**. Spec aprobada, con Header y Footer originales intactos. Implementación autorizada.

## Referencias y límite

Fuentes: `docs/specs/home-stitch-y-paginas-interiores.md`, `design-system/LMD/MASTER.md`, ambos `code.html` y `screen.png` de `design-system/stitch_lmd_site/`, `front-page.php`, partials de home y banner, Customizer y `page-quienes-somos.php`. Se inspeccionaron las dos capturas. Esto define el resultado futuro; no afirma configuración o validación de WordPress en ejecución.

El export de escritorio guía jerarquía, fotografía dominante, superficies claras, bloques azules y tarjetas sobrias. El móvil guía apilado y densidad, pero sus textos diminutos, capturas como fotografías, dock y Header/Footer no se adoptan. No se modificarán Header/Footer, sus variantes, opciones, recursos, estilos ni comportamiento, incluidos los cambios previos sin commit. Tampoco se sustituye MASTER.md.

## Composición acordada para el contenido

Un único orden DOM y visual en todos los anchos:

1. Hero editorial: fotografía real, degradado azul suficiente para lectura, categoría/fecha cuando existan, título y CTA del registro. En escritorio la fotografía ocupa todo el ancho del contenido y el texto el tercio inferior izquierdo; en móvil la imagen conserva protagonismo y el texto puede pasar a una zona azul inferior para evitar recortes. Altura flexible: referencia 480–560 px en escritorio; imagen de proporción 16:10 y texto en flujo en móvil. Nunca altura fija que recorte títulos.
2. Servicios: título, enlace al archivo real si está disponible y hasta cuatro servicios publicados. Cuatro columnas desde 1200 px, dos desde 640 px y una debajo. Las imágenes editoriales existentes se conservan; no sustituirlas por iconos arbitrarios. Bordes superiores azul/rojo, CTA inferior, títulos sin truncado obligatorio.
3. Acceso al mapa: tarjeta horizontal de texto y composición gráfica abstracta decorativa en escritorio, apilada en móvil. Preservar título, texto y botón configurados; ninguna cartografía ficticia, contador, ficha municipal o selector. Sin URL válida mostrar solo información, sin área que parezca interactiva. Si falta también contenido, omitir.
4. Secciones destacadas: tres tarjetas editoriales del Customizer; tres columnas desde 1024 px y apiladas debajo. Mantener títulos, textos y destinos incluso si se parecen a otros módulos. El acceso de transparencia existente puede recibir el énfasis azul dentro de esta sección, sin cambiar su contenido ni duplicarlo en un segundo portal ficticio.
5. Noticias: hasta cuatro entradas reales, cuatro columnas desde 1200 px, dos desde 640 px y una debajo. Fotografía 16:10, fecha, categoría si existe, título, extracto breve y acceso a noticia. Sin imagen: tarjeta tipográfica con borde, sin fotografía inventada ni espacio visual roto.
6. Testimonio: conservar el registro publicado y su cargo; bloque institucional con retrato si existe, cita completa y atribución. Dos columnas desde 768 px y apilado debajo; sin retrato, texto a todo el ancho. No convertirlo en autoridad o declaración oficial si su contenido no lo acredita.
7. Atención: bloque azul final solo con canales explícitamente configurados y válidos. Teléfono y correo pueden reutilizar opciones existentes mediante lectura, sin cambiar sus valores o el Footer. No usar valores de demostración o defaults no confirmados como evidencia. Sin canales, omitir todo el bloque.

No se añaden cifras ni agenda: no hay fuente editorial verificable revisada para sus datos. No se crea configuración nueva para rellenar esas secciones. Tampoco se crean SIG, directorio, tickets, WhatsApp o puntuaciones. La banda independiente de transparencia del export se resuelve mediante los destacados existentes; no se infieren destinos de un texto o slug. Si arquitectura encuentra una fuente real adicional, debe documentarla y conservar esta ausencia como comportamiento por defecto.

## Tokens locales y medidas

Los nombres siguientes son nuevos alias exclusivos del contenedor `.lmd-home-stitch`, no cambios de variables compartidas:

| Uso | Valor propuesto |
|---|---|
| Azul institucional/títulos | `--lmd-home-blue: #003670` (fuente SDD existente) |
| Acción/acentos | `--lmd-home-red: #dc052d` (fuente SDD existente) |
| Fondo del contenido | `--lmd-home-canvas: #F4F6F9` (Stitch) |
| Tarjetas | blanco |
| Texto principal/secundario | `#111c2c` / `#43474f` |
| Bordes decorativos | `#E2E8F0`; no usar como único contorno identificador de controles |
| Radios / sombra | 8 px / sombra suave y opcional; sin cristal ni desenfoque |
| Ritmo | 4, 8, 16, 24, 32, 48, 64 px |

Mantener tipografía heredada del tema dentro del contenido; no cargar DM Sans ni modificar body para igualar una referencia que tampoco usa la misma fuente en móvil. Peso 700 en títulos, cuerpo 16 px/1.6, metadatos al menos 14 px/1.5, títulos de tarjeta 18–20 px, secciones 24–32 px, hero 28–44 px. No mayúsculas extensas ni texto de 7–10 px.

Ancho interior máximo 1280 px, márgenes laterales de 16 px hasta 639 px, 24 px desde 640 px y 32 px desde 1024 px. Separación vertical de secciones 40 px móvil y 64 px escritorio. Hero/bandas pueden llenar únicamente el ancho permitido por el marco actual: no ensanchar ni alterar el main del hijo para lograr full bleed. En 320 px permitir salto de palabras y crecimiento de controles; ninguna lista horizontal oculta. Los breakpoints son locales al contenido, no reemplazan los del Header/Footer.

## Interacción, estados y accesibilidad

- Conservar un solo principal y el destino original de salto al contenido. El hijo ya abre `main#content` en Header; no anidar otro main ni repetir ese ID. El padre necesita la solución de landmark local que determine el ADR, sin editar el marco.
- Título principal estable del home accesible; títulos de slides y secciones subordinados, tarjetas un nivel inferior. Carrusel con nombre, posición real «1 de N», anterior/siguiente y nombres accesibles. Preferir avance manual. Si se mantiene automático, añadir pausa/reanudar y detener con foco, hover y movimiento reducido; no reanudar sin acción explícita tras pausa del usuario.
- Cero slides: omitir hero sin hueco. Uno: sin controles de rotación. Varios: solo slide activo expuesto a foco/lector; las transiciones no anuncian contenido automáticamente. Sin JavaScript, mostrar contenido legible y enlaces operables sin controles falsos. Imagen ausente: fondo azul y texto; reservar proporción cuando sí hay imagen.
- Cero servicios/noticias/testimonios: omitir módulo en portada. Uno: tarjeta con ancho legible, sin estirarla como cuatro tarjetas. Destacado sin enlace conserva texto sin CTA. Error de una integración futura no equivale a colección vacía: mostrar mensaje y acción solo si hay reintento real. No añadir spinners o skeletons a consultas PHP renderizadas en servidor.
- Foco visible mediante anillo de alto contraste y separación; comprobar sobre azul, rojo, blanco e imágenes. Controles nuevos mínimo 44 × 44 px. Contraste objetivo 4.5:1 texto normal y 3:1 texto grande/controles. Confirmar combinaciones en QA, no afirmar certificación.
- Un enlace principal por tarjeta cuando sea viable; no enlaces anidados ni tarjetas con múltiples tabulaciones redundantes. Iconos decorativos ocultos al lector; imágenes informativas con alternativa contextual, imágenes repetidas decorativas sin lectura duplicada. Zoom 200 %, orden natural y movimiento reducido sin pérdida de información.
- CSS descendiente de `.lmd-home-stitch`, nunca reglas globales para body, main, header, footer, .card, .container o tokens raíz. El footer semántico de una cita no autoriza un selector footer global. Los recursos nuevos no afectarán páginas interiores ni el marco.

## Interiores e instrucciones

Las cinco pantallas se describen en `docs/stitch/home-y-paginas-interiores.md`. Solo se entregan prompts, no se envían a Stitch. Ambas vistas de cada página usan exactamente el marco original adjunto, migas dentro del contenido y los tokens de esta propuesta una vez aprobada. Sobre Nosotros se asocia a la plantilla existente `page-quienes-somos.php`, pero su permalink no se puede identificar desde el código: queda pendiente de verificación en WordPress, sin modificar el menú ni aceptar `/#` como destino.

## Evidencia de consulta y entrega

Se usó la guía local `.github/prompts/ui-ux-pro-max.prompt.md` y `python .github/prompts/ui-ux-pro-max/scripts/search.py`. Búsqueda inicial `carousel pause keyboard --domain ux` solo devolvió navegación general; se afinó a `auto rotating pause --domain ux`, cuyo resultado «Auto-Rotating Content Controls» respalda pausa, foco y movimiento reducido. `error summary validation --domain ux` devolvió «Focusable Error Summary», aplicable al formulario condicional de Contacto. No se incorporaron recomendaciones de marca, bibliotecas o navegación nativa ajenas a LMD.

QA futuro: comparar contenido a 375/768/1024/1440 px, comprobar 320 px y zoom 200 %, casos de contenido vacío/largo/sin imagen, teclado y ausencia de JS. Comparar Header/Footer en padre e hijo contra capturas y estado inicial, y páginas genéricas/noticias/búsqueda/institucional contra su baseline. Este documento no acredita esas pruebas. ADR debe concretar landmark compatible, carga aislada, fuentes efectivas, invalidación de caché al pasar servicios de tres a cuatro y preservación de cambios pendientes.

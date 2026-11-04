# ADR 002: portada Stitch dentro del marco original

Estado: **aprobado conjuntamente con UX por el dueño el 13 de octubre de 2026; implementación autorizada**.

## Contexto y alcance

Implementa la spec aprobada `docs/specs/home-stitch-y-paginas-interiores.md` según `docs/ux/home-stitch-y-paginas-interiores.md`. Los cinco prompts se entregan en `docs/stitch/home-y-paginas-interiores.md`; no se ejecutan en Stitch ni se implementan las páginas interiores en esta feature.

Se revisaron CLAUDE.md, ambos README, las plantillas padre/hijo, carga de recursos, Customizer, CPT, consultas y hooks de portada. El hijo hereda `front-page.php` y sus partials, pero abre `main#content` al final de su Header y lo cierra al comienzo del Footer. El padre no abre ese landmark. El enqueue del hijo corre con prioridad 20. El carrusel existente tiene `data-bs-ride="carousel"` y `slideshow.js` inicia Bootstrap con intervalo 3500; el bundle compartido también busca `.slider`. Estas diferencias exigen una implementación explícitamente aislada.

La revisión es de código: no confirma tema activo, contenido, permalinks ni comportamiento de WordPress en ejecución. `php` no está disponible en PATH en esta fase. No hay suite Composer/npm documentada.

## Decisión

Renderizado PHP en servidor, partials comunes en el padre, CSS y JavaScript propios de portada sin dependencias nuevas. No Tailwind, fuentes/CDN adicionales, API, opciones, migraciones, menú o escrituras editoriales. No modificar MASTER.md, Header, Footer, sus variantes, sellos ni recursos compartidos. El original incluye todos los cambios pendientes existentes, no solamente HEAD de Git.

Orden único: hero, servicios, acceso al mapa, destacados, noticias, testimonio y atención. Se omiten cifras y agenda. Transparencia permanece en el destacado configurable existente, con énfasis visual en su segunda tarjeta, sin inferir su destino ni sobrescribir su título. Un editor puede cambiar esa tarjeta: el estilo no le asignará semántica adicional ni anuncios de transparencia.

### Landmark padre/hijo sin modificar el marco

`front-page.php` determina si el Header resuelto por `locate_template( 'header.php' )` corresponde al `header.php` del hijo conocido `liga-municipal-dominicana-child`, comparando rutas normalizadas. Para ese contrato conocido, imprime un `div.lmd-home-stitch` y lo cierra antes de `get_footer()`; conserva el `main#content` que ya rodea el contenido y el destino original del skip link. Con el padre imprime y cierra `main#content.lmd-home-stitch` alrededor del mismo contenido. No inferir que cualquier tema hijo abre main usando solamente `is_child_theme()`; no inspeccionar HTML mediante buffers ni modificar el DOM desde JavaScript para arreglar landmarks.

Solo se garantiza el par de temas de este repositorio. Si aparecen nuevas sobrescrituras de Header, deben revisar este contrato antes de ampliar compatibilidad. Dentro del contenedor habrá un H1 accesible estable de inicio con el nombre real del sitio; secciones y slides H2, tarjetas H3. Ningún ID nuevo repite `content`. El CSS se limita al contenedor nuevo, sin cambiar el ancho, padding o clase `site-content` del main del hijo.

### Recursos y aislamiento

Añadir en `inc/assets.php` una función pública `lmd_enqueue_home_stitch_assets()` con PHPDoc, enganchada a `wp_enqueue_scripts` con prioridad **30**. Retorna inmediatamente si no es `is_front_page()`. Carga `assets/css/home-stitch.css` y `assets/js/home-stitch.js`, versionados con `filemtime` y ubicados con las constantes del padre. El CSS depende de `lmd-main` y, solo si está registrado, de `lmd-child-style`; así se imprime después de las sobrescrituras del hijo sin editarlo. El JS se carga en footer, sin depender de Bootstrap y con inicialización segura tanto antes como después de DOMContentLoaded.

Se conservan los enqueues actuales, incluidos slideshow y Bootstrap, y todos los atributos/filtros compartidos. El nuevo hero no utiliza `#newsSlider`, `.slider`, `.carousel`, `.carousel-item`, clases `slider-*` ni atributos `data-bs-*`: los inicializadores antiguos quedan sin objetivo nuevo. Esto evita modificar recursos que podrían intervenir en el marco. Suprimir recursos antiguos por optimización queda fuera de esta intervención.

Cada selector del nuevo CSS empieza por `.lmd-home-stitch` (incluido el propio contenedor); variables locales `--lmd-home-*`, clases `lmd-home-*`. Sin reglas para raíz, body, Header/Footer, componentes genéricos o ancestros, ni selectores `:has()` externos. Se conservan las clases SDD existentes que sigan correspondiendo; las modificaciones visuales se expresan con clases locales. No incorporar dock, barras fijas globales ni cambios de tipografía heredada. La salida de los partials permanece destinada al home; confirmar consumidores con búsqueda antes de editar.

### Hero manual y mejora progresiva

Conservar `lmd_slideshow_category`, `lmd_slideshow_count`, `lmd_slideshow_custom_count` y los campos `lmd_slideshow_custom_{i}_{image,title,link,button}`. Normalizar IDs/URL de imágenes sin perder la compatibilidad actual. Los slides personalizados se ordenan primero, seguidos de entradas publicadas de la categoría elegida.

El límite total procede de `lmd_slideshow_count` (valor inválido o cero: fallback actual 5); la configuración admite hasta cinco personalizados. Contar solo personalizados utilizables y limitarlos al total elegido; una imagen o título permite un slide, un registro completamente vacío no. Completar el cupo restante con entradas reales. No ejecutar `WP_Query` con `posts_per_page=0`: si no queda cupo, no hay consulta. Entradas con `post_status=publish`, sin filas totales y sin promoción de sticky posts que exceda el límite. Los botones dependen de una URL utilizable, no de un valor meramente no vacío.

En HTML inicial todos los slides aparecen legibles en flujo y no hay controles visibles. Cero slides omite todo el hero; uno mantiene presentación estática. Con varios, el JS inicializa únicamente `[data-lmd-home-carousel]` dentro del contenedor, oculta los inactivos mediante `hidden`, muestra controles y actualiza posición y `aria-current`. La regla local de `[hidden]` debe garantizar que estilos heredados no vuelvan visibles slides/controles. Los slides ocultos no quedan en tabulación ni árbol accesible.

Avance exclusivamente manual: anterior, siguiente e indicadores con nombres traducibles y posición real. Mantener el foco en el control accionado y actualizar un estado breve `aria-live="polite"` tras la acción, sin anunciar la cita o noticia completa. No autoavance, temporizadores, gestos exclusivos ni necesidad de botón pausa. Respetar movimiento reducido; puede emplearse cambio inmediato sin animación. No depender del carrusel Bootstrap. Fallo o ausencia de JS conserva enlaces y todos los contenidos, sin botones inertes.

Imagen ausente produce fondo azul con texto, no una fotografía ficticia. Imagen inicial prioritaria, restantes diferidas, dimensiones/proporciones reservadas y `srcset` de WordPress cuando hay adjunto. CTA, categoría y fecha provienen del registro; personalizados no adquieren metadatos inventados.

### Consultas, caché y fuentes

Añadir `inc/home.php`, cargado desde `functions.php`, para helpers de portada y su invalidación. No cambiar contratos de CPT, shortcodes ni la consulta principal de archivos (actualmente nueve elementos). Todas las funciones públicas llevan PHPDoc y prefijo `lmd_`.

| Bloque | Contrato |
|---|---|
| Servicios | CPT `service`, publicado, cuatro como máximo; último primero. Permalink por registro; CTA general obtenido de `get_post_type_archive_link( 'service' )`, si existe. No hardcodear `/servicios/`. |
| Noticias | `post`, publicado, cuatro como máximo, último primero y sticky ignorados para respetar el límite. Fecha/categoría/título/extracto/imagen del registro. CTA general únicamente con página de entradas publicada configurada en `page_for_posts`; omitir si no existe o coincide con portada. No inferir `/noticias/`. |
| Testimonio | CPT `testimonial`, publicado, uno; conservar contenido completo, título, imagen y metadato `position`. No convertir su atribución en cargo oficial distinto. |
| Mapa | `lmd_home_map_title/text/link/button`; conservar textos y valores administrados. Sin destino válido, texto sin CTA ni apariencia clicable; sin contenido, omitir. El fallback del texto actual no acredita proyectos o mapas operativos. |
| Destacados | Título general y tres grupos `lmd_home_highlight_{1,2,3}_*`; conservar textos y orden, sin CTA para destinos vacíos o `#`. |
| Atención | Solo `lmd_contact_phone` y `lmd_contact_email` explícitamente guardados y válidos, consultados sin defaults de demostración. No interpretar dirección, fax o red social como canal de asistencia. Sin ambos, omitir bloque; sin uno, mostrar únicamente el válido. |

Las consultas nuevas de servicios/noticias usarán claves separadas y versionadas `lmd_home_stitch_services_v1` y `lmd_home_stitch_news_v1`, con TTL 12 horas. No reutilizar `lmd_home_services`, que puede contener tres registros, ni cambiar consumidores de caché anteriores. Es válido conservar el patrón local de caché de WP_Query, creando una copia de trabajo antes de iterar para no compartir cursor. Validar tipo del valor recuperado; cache corrupta se trata como miss. Consultas explícitas con `post_type`, `post_status`, `posts_per_page`, `no_found_rows`, orden y límites; restaurar postdata tras cada loop.

Agregar invalidación dedicada de las claves nuevas en `save_post`, `before_delete_post`, `trashed_post` y `untrashed_post`, usando tipo del post antes de eliminarlo y omitiendo revisiones/autosaves. La callback de borrado actual se ejecuta en `deleted_post`, cuando `get_post_type( $post_id )` puede no recuperar el registro: no copiar ese fallo. Mantener intacta su lógica para los consumidores antiguos; la invalidación nueva también puede borrar `lmd_home_testimonial` para testimonial en esos eventos antes del borrado, conservando su consulta y contrato. No borrar caché global ni efectuar migración al cargar la página. Probar publicar, editar, despublicar, papelera, restaurar y borrado definitivo en fixtures aisladas.

Los textos e imágenes se leen de sus fuentes en cada render/caché según patrón actual. No añadir caché de HTML para atención, mapa o destacados: deben reflejar las opciones vigentes. Para atención comprobar presencia real de la clave en `get_theme_mods()`; validar email con `is_email`, teléfono con caracteres/longitud plausibles y normalizar `tel:` conservando el texto legible original. No crear WhatsApp desde un teléfono.

Destinos nuevos de contenido: HTTP(S) no vacíos, con host o relativos internos resolubles y sin fragmentos solitarios; descartar `#`, `javascript:` y esquemas inesperados. Normalizar relativos contra `home_url`, escapar con `esc_url`; no hacer solicitudes remotas durante el render. Una URL configurada no acredita respuesta HTTP: QA verificará su navegación. Texto simple con `esc_html`, atributos con `esc_attr`, HTML editorial mediante el patrón WordPress correspondiente y filtros seguros; no envolver `the_excerpt()` en otro párrafo.

### Enlaces de los prompts

`page-quienes-somos.php` identifica plantilla, no permalink. Sobre Nosotros queda explícitamente pendiente de verificación de la página publicada asociada; `https://lmd.local/#` no es un destino válido. Las rutas solicitadas de Datos Abiertos, Noticias y Contacto tampoco quedan acreditadas por su nombre. Servicios declara rewrite en el CPT, pero puede existir conflicto con página o reglas activas. Verificación posterior de solo lectura; no crear páginas, modificar menús, activar temas ni regenerar permalinks para resolverlo. Los prompts pueden avanzar identificando esa incertidumbre y pidiendo referencias originales adjuntas.

## Archivos y tareas después de aprobación

1. Registrar `git status --short`, diffs actuales y SHA-256 de archivos protegidos antes de editar. Guardar evidencia local en `docs/qa/` sin secretos. Capturar baseline del marco en ambos temas/variantes si el entorno aislado lo permite; no cambiar el tema activo o base de datos del sitio original para producirlo.
2. Crear `inc/home.php` y su carga en `functions.php`; implementar fuentes, validación e invalidación sin alterar opciones. Verificar número real de slides y límites antes del marcado.
3. Modificar `front-page.php`, `template-parts/banners/banner-carrusel.php` y los cinco partials `template-parts/home/section-{services,map,highlights,news,testimonial}.php`. Añadir `template-parts/home/section-contact.php`. Mantener todos los cambios previos de esos archivos que no contradigan el alcance aprobado y documentar adaptación puntual.
4. Crear `assets/css/home-stitch.css` y `assets/js/home-stitch.js`; añadir exclusivamente el enqueue aislado descrito en `inc/assets.php`. Implementar layout, estados y accesibilidad según UX.
5. Actualizar documentación de uso del home en README del padre sin reescribir cambios previos. Revisar los cinco prompts terminados contra fuentes, marco intacto, vistas y estados requeridos.
6. Ejecutar lint y QA, corregir fallos dentro del alcance y entregar `docs/qa/home-stitch-y-paginas-interiores.md`; revisión de código sin hallazgos bloqueantes antes de cerrar. No commits, pushes, releases ni despliegues.

## Verificación y criterios de salida

Protegidos: ambos Header/Footer; `template-parts/header/`, `template-parts/footer/`, certificaciones/sellos; CSS y JS compartidos actuales; CSS/functions del hijo; Customizer, logos y MASTER. Comparar hashes inicial/final y diff de recursos cargados. `inc/assets.php` es excepción controlada solo para añadir recursos del home: revisar que no altere los enqueues o filtros originales. Hashes iguales prueban integridad de archivos, no ausencia de efectos visuales; se requieren ambas comprobaciones.

En entorno WordPress aislado autorizado, matriz padre light/dark e hijo: home a 375, 768, 1024 y 1440 px; adicional 320 px y zoom 200 %. Comparar capturas y DOM de Header/Footer contra baseline, menú/búsqueda/sellos por no regresión y contenido contra Stitch/UX. Comprobar un solo main, `#content`, teclado, foco, nombres, contraste, 44 × 44, títulos largos, imágenes ausentes, cero/uno/varios registros, JS deshabilitado y navegación real. Verificar los cambios de contenido/caché con fixtures, nunca escrituras sobre datos originales. Los casos de varias variantes no se afirman probados si el entorno no permite seleccionarlas de forma aislada.

Verificar ausencia de recursos nuevos en página genérica, entrada, listado de noticias, búsqueda y plantilla institucional. Confirmar que las consultas de esos consumidores conservan sus límites. Revisar consola y peticiones del home, sin introducir dependencias ni errores nuevos. Incidencias preexistentes de landmark en interiores, enlaces `#` del marco o estilos compartidos se registran fuera de alcance, sin corregirlas aquí.

Ejecutar `php -l` por cada PHP modificado si se localiza ejecutable ya instalado. No instalar dependencias para esta fase. Cuando no sea posible lint o runtime, identificar exactamente la validación pendiente; no sustituirla por una afirmación de QA aprobado. La aprobación de este ADR autoriza desarrollo según flujo, no equivale a la aceptación final de pruebas inexistentes.

## Riesgos y reversibilidad

- CSS heredado puede interferir en componentes del contenido: resolver con clases locales y cascada posterior, nunca retocando Header/Footer o su CSS.
- Contenido real más extenso y ausencia de fuentes cambian las proporciones de Stitch: crecimiento natural y omisiones previstas prevalecen sobre datos ficticios.
- El contrato especial del main se limita al hijo inspeccionado; nuevas variantes requieren revisión.
- Rutas, imágenes y fuentes remotas pueden estar indisponibles en local: documentar evidencia y limitaciones sin prometer integración.
- Revertir una implementación futura mediante parches inversos de los cambios de esta feature únicamente, basados en su snapshot inicial; nunca restaurar todo el árbol a HEAD ni borrar trabajo anterior. No se requiere migración de base de datos; las cachés nuevas caducan y pueden dejar de consumirse sin afectar las antiguas.

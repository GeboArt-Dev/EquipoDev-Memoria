---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - frontera-padre-hijo-y-opciones-del-tema]]"
historias: [HU-10.1, HU-10.2, HU-10.3, HU-10.4, HU-18.5]
criterios: [CA-03, CA-04, CA-05]
sprint: S4 (HU-18.5 en S8)
---
# ADR 001 - Frontera padre/hijo y opciones del tema

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - frontera-padre-hijo-y-opciones-del-tema]] · UX: no aplica (solo Customizer nativo) · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-01, DS-02, §2.2, §2.4) · Índice: [[Indice de ADR P1 - Parte 1]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]] · Autonomía: [[Decision - Autonomia de Ejecucion 2026-11-19]]

**Diagnóstico.** La frontera padre/hijo está rota en tres puntos verificables y la configuración depende del tema activo. Este ADR fija el catálogo de template tags del padre, saca `<main>` de las cabeceras, reescribe el hijo sobre ese catálogo y mueve las opciones a `lmd_portal_options` con una migración simulable.

Pre-flight de memoria: `Aprendizajes/Hipotesis-Validadas.md` solo contiene [HV-FE-001]. Ninguna alternativa elegida aquí coincide con una hipótesis invalidada.

Tokens de entorno (sin letras de unidad): `<LOCAL_PHP>` = PHP CLI de Local y `<LOCAL_SITE>` = ruta del sitio, ambos en [[Decision - Entorno Aislado Local 2026-11-21]]. `<WP_ROOT>` = `<LOCAL_SITE>/app/public`. Ahí está `wp-load.php` `[Seguro]`: la raíz WordPress queda un nivel `app/public` por debajo de la ruta registrada en la Decisión. Las rutas de código son relativas a `wp-content/themes/`.

## 1. Contexto

| Historia | Qué cubre este ADR | CA |
|---|---|---|
| HU-10.1 | Un solo `<main id="contenido">`, catálogo de template tags, salto al contenido | CA-03, CA-05 |
| HU-10.2 | Hijo reescrito: `functions.php` sin lógica y plantillas sobre el catálogo | CA-04 |
| HU-10.3 | `lmd_portal_options` independiente del tema activo, con validación en español | caso 12 |
| HU-10.4 | Migración `wp lmd migrar-opciones [--dry-run]`, idempotente y sin secretos | caso 13 |
| HU-18.5 | Documentación de hooks y template tags en el README | — |

Hallazgos del código, rama `Development`:
- `[Seguro]` `liga-municipal-dominicana/front-page.php:7` compara la ruta de `header.php` con la ruta literal del hijo (CA-03 en rojo).
- `[Seguro]` `liga-municipal-dominicana-child/header.php:188` abre `<main id="content">` y `child/footer.php:8` lo cierra. El hijo no sobrescribe `archive.php`, `home.php` ni `page-quienes-somos.php`, y esas tres plantillas del padre abren su propio `<main>` (`archive.php:35`, `home.php:30`, `page-quienes-somos.php:26`). Con el hijo activo, esas vistas tienen **dos `<main>` anidados**. Este hallazgo no estaba en el ADR-Hibrido.
- `[Seguro]` `inc/assets.php:66-71` encola `get_stylesheet_uri()` como `lmd-style`, y `child/functions.php:5-24` lo vuelve a encolar con dependencias condicionales.
- `[Seguro]` El padre no tiene `single.php`. Con el padre activo solo, una noticia cae en `index.php`.
- `[Seguro]` `inc/customizer.php` registra más de 60 `theme_mods`, con defaults ficticios (`:97` `info@ogtic.gob.do`; `:699-724` cifras; `child/footer.php:86-96` `href="#"`).
- `[Seguro]` `inc/theme-setup.php:13` ya declara `title-tag`.

Decisiones de equipo del ciclo que aplican aquí:
1. Fechas visibles con el formato "21 de noviembre de 2026" y `datetime` ISO. Se resuelve con el template tag `lmd_time()`.
2. Nueva opción `paginas.cookies`.
3. Carrusel sin autoplay por defecto. Se resuelve con la opción `portada.noticias.carrusel_autoplay`.
4. Cinco redes visibles en móvil. El esquema tiene exactamente 5 redes.

## 2. Decisión

1. **El padre es la única fuente de lógica.** Se crea `inc/template-tags.php` con el catálogo (§5.1).
   - Las cabeceras (`header.php` del padre y del hijo) **nunca** abren `<main>`.
   - Cada plantilla de contenido llama a `lmd_main_open()` y `lmd_main_close()`.
   - El padre no contiene la cadena `liga-municipal-dominicana-child` (CA-03).
2. **El hijo solo tiene plantillas y estilos.**
   - Su `functions.php` encola únicamente su `style.css`, dependiente de `lmd-base` (el handle lo crea el ADR 003).
   - Sus plantillas `header.php`, `footer.php`, `page.php`, `single.php`, `index.php`, `404.php` y `searchform.php` se reescriben sobre el catálogo, sin `get_theme_mod` ni `get_option`.
3. **Opciones en `lmd_portal_options`**, una sola opción autocargada (§5.2), editada en el Customizer con controles `type => option` y capacidad `edit_theme_options`.
   - Sin defaults ficticios.
   - Validación por campo con `WP_Error` en español y trato de "usted".
4. **Migración** desde los `theme_mods` del tema de origen.
   - El origen se recibe como argumento; por defecto es `get_template()`, para no escribir el slug del hijo en el padre.
   - Solo se copian claves guardadas explícitamente y válidas.
   - Por defecto corre en simulación. Es idempotente y nunca sobrescribe destinos ya poblados.
5. **Versión de esquema** `lmd_portal_db_version` en `inc/upgrade.php`. Este ADR crea la rutina. Los ADR 002 y 003 le añaden pasos.

## 3. Decisión de stack visual y UI
No hay interfaz pública nueva. El panel "Portal LMD" usa los controles nativos del Customizer (`text`, `email`, `url`, `select`, `radio`, `checkbox`, `dropdown-pages`, `number`). **No se autoriza ninguna dependencia nueva.** No hay iconos, gráficos ni layout shell que decidir: un portal público no usa sidebar ni Bento ([[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] §2.3).

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| Que `header.php` siga abriendo `<main>` y que el padre detecte al hijo | Mantiene la dependencia invertida (CA-03) y no resuelve el doble `<main>` en `archive.php` y `home.php` `[Seguro]` |
| Borrar las plantillas de contenido del hijo y heredar las del padre | Reduce duplicación, pero contradice el contrato aprobado (§2.2 del ADR-Hibrido lista esos overrides), y el diseño visual del hijo lo fija la Spec de cabecera y pie `[Probable]` |
| Mantener `theme_mods` y copiarlos al activar el hijo (`after_switch_theme`) | Duplica el estado en dos temas y vuelve a divergir con la primera edición `[Probable]` |
| Una opción por clave (`lmd_contact_phone`, …) | Fragmenta `wp_options` y obliga a validar el conjunto en N sitios. Una opción con esquema permite rechazar claves extra (caso 12) `[Probable]` |
| Página de ajustes propia (Settings API) en lugar del Customizer | La Spec pide el Customizer y su vista previa. Sería una segunda interfaz que mantener `[Seguro]` |
| Ejecutar la migración automáticamente en `admin_init` | Escribiría en producción sin simulación previa. Contradice HU-10.4 y Nivel 3 `[Seguro]` |

## 5. Diseño concreto

### 5.1 Catálogo de template tags y hooks (`liga-municipal-dominicana/inc/template-tags.php`, nuevo)

| Firma | Tipo | Contrato |
|---|---|---|
| `lmd_main_open( array $args = array() ): void` | tag | Imprime `<main id="contenido" tabindex="-1" class="…">` **una vez** por petición. `$args['class']` se pasa por `sanitize_html_class` (por token). Si ya se abrió, no imprime nada y registra `_doing_it_wrong` si `WP_DEBUG` está activo |
| `lmd_main_close(): void` | tag | Imprime `</main>` solo si se abrió |
| `lmd_main_is_open(): bool` | función | Estado interno (variable `static` en `lmd_main_state()`) |
| `lmd_skip_link(): void` | tag | `<a class="lmd-skip-link" href="#contenido">Saltar al contenido</a>`. Va justo después de `wp_body_open()` |
| `lmd_breadcrumbs( array $args = array() ): void` | tag | Envoltorio de `get_template_part( 'template-parts/components/migas', null, $args )`. El contenido lo define el ADR de cabecera, pie y migas (Parte 2). Hasta entonces es un template part vacío |
| `lmd_toolbar( array $args = array() ): void` | tag | Envoltorio de `template-parts/components/toolbar`. Igual que el anterior |
| `lmd_external_link( string $url, string $label, array $args = array() ): string` | tag | Devuelve HTML **ya escapado**, o `''` si la URL no es `https` o su host no está en `$args['hosts']` (si se indica). Añade `target="_blank" rel="noopener"` y `<span class="lmd-external-hint"> (se abre en una pestaña nueva)</span>`. Args: `class`, `hosts`, `aviso` (por defecto `true`) |
| `lmd_get_option( string $path, mixed $default = null ): mixed` | función | §5.2. Las cadenas vacías, los `0` en IDs de página y las URL inválidas devuelven `$default` (por defecto `null`) |
| `lmd_time( string $ymd, array $args = array() ): string` | tag | Devuelve `<time datetime="2026-11-21">21 de noviembre de 2026</time>` escapado. Si la fecha no es `Y-m-d` válida, devuelve `''`. Usa `wp_date( 'j \d\e F \d\e Y', … )` en la zona del sitio |
| `lmd_fecha_texto( string $ymd ): string` | función | Solo el texto ("21 de noviembre de 2026"), para `aria-label` y textos compuestos |
| `lmd_get_indicadores_destacados(): array` | función | La define el ADR 002 |
| `lmd_get_sellos_vigentes(): array` | función | La define el ADR 002 |
| `lmd_home_sections` | filtro | Orden de la portada. Lo define el ADR 003 |
| `lmd_after_header` | acción | Se dispara en `header.php` (padre e hijo) justo después de `</header>`. Ahí se insertan el aviso sin conexión y el banner de consentimiento (`role="region"`, Aceptar/Rechazar), que define el ADR de medición |
| `lmd_before_footer` | acción | Se dispara antes de `<footer>` en `footer.php` (padre e hijo) |
| `lmd_directory_upstream_failed` | acción | La define el ADR 002 |

Ejemplo de uso en una plantilla del hijo (ilustra el contrato, no es código final):
```php
get_header();
lmd_breadcrumbs();
lmd_toolbar();
lmd_main_open( array( 'class' => 'lmd-page' ) );
/* loop con the_title() en <h1> y the_content() */
lmd_main_close();
get_footer();
```

**Orden de carga en `functions.php` (padre):** después de las constantes van `inc/options.php`, `inc/template-tags.php` e `inc/upgrade.php`, y luego los módulos existentes. Con `defined( 'WP_CLI' ) && WP_CLI` se carga además `inc/cli.php`. `LMD_VERSION` se mantiene igual a `Version` de `style.css`; una prueba de node lo comprueba.

### 5.2 `lmd_portal_options` (`liga-municipal-dominicana/inc/options.php`, nuevo)

**Esquema:** es el de [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] §2.4, con estos **cambios del ciclo**. Se publican como `schema_version: "1.0.0"`, porque ninguna instancia del esquema existe todavía en ninguna base de datos `[Seguro]`.

| Ruta | Tipo y regla | Origen |
|---|---|---|
| `enlaces_legales.cookies_page_id` | integer ≥ 0 (página publicada) | Decisión de equipo "nueva opción `paginas.cookies`". **Ruta canónica en el grupo existente de IDs de página.** `lmd_get_option( 'paginas.cookies' )` funciona como **alias** documentado (tabla `lmd_portal_option_aliases()`, una sola entrada) para que ningún ADR de la Parte 2 rompa |
| `portada.noticias.carrusel_autoplay` | boolean, default `false` | Decisión de equipo. Si es `true`, el ADR 003 exige el botón Pausa |
| `institucional.redes` | exactamente 5 claves: `facebook`, `instagram`, `x`, `youtube`, `threads` | Decisión "5 redes visibles en móvil". Sin LinkedIn, TikTok, WhatsApp ni Foro |

**Funciones:**

| Firma | Contrato |
|---|---|
| `lmd_portal_options_register(): void` | En `init`: `register_setting( 'lmd_portal', 'lmd_portal_options', array( 'type' => 'object', 'sanitize_callback' => 'lmd_sanitize_portal_options', 'show_in_rest' => false, 'default' => array() ) )` |
| `lmd_portal_options_defaults(): array` | Árbol completo. Cadenas `''`, IDs `0`, `estilo` `destacada`, `carrusel_cantidad` 4, `lista_cantidad` 3, `servicios_cantidad` 4, `carrusel_autoplay` `false`, `medicion.proveedor` `ninguno`, `consentimiento_version` `"1"`, visibilidad según el ADR-Hibrido |
| `lmd_portal_options_rules(): array<string, array>` | Una regla por ruta hoja: `tipo` (`text`, `email`, `url`, `int`, `bool`, `enum`, `page_id`, `int_list`), `max`, `min`, `pattern`, `hosts`, `enum` y `mensaje`. Es la **fuente única** de validación del Customizer, de CLI y de las pruebas |
| `lmd_portal_options_validate_field( string $path, mixed $value ): mixed\|WP_Error` | Devuelve el valor saneado o un `WP_Error( 'lmd_opcion_invalida', <mensaje> )` |
| `lmd_portal_options_validate( array $input, array $previous ): array` | Devuelve `array( 'valor' => array, 'errores' => WP_Error )`. Recorre solo las rutas de `rules()`. Las claves extra se descartan y se reportan (`lmd_clave_no_prevista`). Si un campo es inválido, conserva el valor previo |
| `lmd_sanitize_portal_options( mixed $input ): array` | Callback de `register_setting`. Si `$input` no es array, conserva el valor previo. Llama a `validate()` y vuelca cada error con `add_settings_error( 'lmd_portal_options', $code, $mensaje )`. Es idempotente |
| `lmd_get_option( string $path, mixed $default = null ): mixed` | `get_option( 'lmd_portal_options', array() )`, que va autocargada y no hace consulta extra, combinado con los defaults mediante `array_replace_recursive`, y lectura por puntos. Memoriza el resultado por petición salvo en `is_customize_preview()`. El hook `update_option_lmd_portal_options` invalida la memoria |
| `lmd_portal_option_aliases(): array` | `array( 'paginas.cookies' => 'enlaces_legales.cookies_page_id' )` |
| `lmd_get_page_link( string $path ): ?string` | Para las rutas `*_page_id`: `get_permalink()` solo si el post existe, es `page` y está `publish`. Si no, devuelve `null` (elimina `href="#"` por diseño) |

**Reglas y mensajes** (trato de usted, se muestran en el Customizer):

| Regla | Mensaje |
|---|---|
| URL sin `https` | "Escriba una dirección completa que empiece por https://." |
| URL `#` o que empieza por `#` | "No use \"#\" como enlace. Deje el campo vacío si aún no tiene la dirección." |
| Host fuera de la lista (redes, METM, `gob.do`, datos.gob.do) | "Esta dirección no pertenece al sitio permitido para este campo ({sitio})." |
| Correo fuera de `lmd.gob.do` | "Use un correo del dominio lmd.gob.do." La lista de dominios sale del filtro `lmd_portal_correo_dominios` (por defecto `['lmd.gob.do']`; solo un plugin la amplía, nunca el hijo). Pregunta abierta 1 de la Spec |
| Teléfono o fax | "Escriba un teléfono válido, solo con números, espacios, paréntesis, puntos o guiones." |
| Longitud | "Este campo admite como máximo {n} caracteres." |
| Entero fuera de rango | "Elija un valor entre {min} y {max}." |
| Página no publicada | "Elija una página publicada." |
| Más de 4 indicadores | "Puede destacar como máximo 4 indicadores." |
| Clave extra | "Se ignoró la clave no prevista \"{clave}\"." |

**Customizer (`liga-municipal-dominicana/inc/customizer.php`, reescrito):**
- `lmd_customize_register_portal( WP_Customize_Manager $wp_customize ): void` crea el panel `lmd_portal` ("Portal LMD") con estas secciones:
  - "Portada: noticias": estilo (radio "Noticia destacada con lista" / "Carrusel manual"), cantidades, categoría, `carrusel_autoplay` (casilla "Avanzar solo (añade botón Pausa)").
  - "Portada: texto y cifras": `texto_hero`, 4 selectores de indicador y `servicios_cantidad`.
  - "Datos institucionales".
  - "Redes sociales" (5 campos).
  - "Páginas legales" (6 `dropdown-pages`, incluida Cookies).
  - "Directorio y datos abiertos".
  - "Secciones opcionales" (`visibilidad.*`).
  - "Medición": solo se registran los settings. Los controles los define el ADR de medición (Parte 2).
- Setting por hoja: id `lmd_portal_options[portada][noticias][estilo]`, `type => 'option'`, `capability => 'edit_theme_options'`, `default` desde `defaults()`, `sanitize_callback` que delega en `validate_field` y `validate_callback => 'lmd_customize_validate_portal_field'`. Esa función recibe `( WP_Error $validity, mixed $value, WP_Customize_Setting $setting )` y devuelve `$validity` con el mensaje.
- **Se retiran** los registros de `lmd_contact_*`, `lmd_social_*`, `lmd_link_*`, `lmd_stats_*`, `lmd_slideshow_*`, `lmd_home_agenda_*`, `lmd_helpdesk_*`, `lmd_home_highlights_*`, `lmd_home_map_*`, `lmd_home_directory_url` y `lmd_transparency_*`. **Los `theme_mods` se quedan en la base de datos** para poder volver atrás.
- Se mantienen por ahora `lmd_header_style`, `lmd_footer_style`, `lmd_logo_*`, `lmd_portal_*_url` (enlaces de interés) y `lmd_official_header_theme`. Son presentación y pasan al ADR de cabecera y pie. `lmd_official_header_enabled` se retira allí, porque el Identificador Oficial no es desactivable.

### 5.3 Migración (`liga-municipal-dominicana/inc/upgrade.php`, nuevo, e `inc/cli.php`, nuevo)

| Firma | Contrato |
|---|---|
| `lmd_options_migration_map(): array` | `clave_theme_mod => ruta_destino`. Claves: `lmd_contact_phone`, `lmd_contact_fax`, `lmd_contact_email`, `lmd_contact_address`, `lmd_social_{facebook,instagram,x,youtube}`, `lmd_link_{terms,privacy,faq}` (→ `*_page_id` con `url_to_postid()`, solo si es una página interna), `lmd_slideshow_category`, `lmd_home_map_url` → `directorio.sig_url`, `lmd_home_directory_url` → `directorio.metm_portal_url` y `lmd_transparency_datos_url` → `directorio.datos_abiertos_org_url` |
| `lmd_options_migration_discard_rules(): array` | Motivos fijos de descarte: `lmd_stats_*` "cifra sin fuente ni fecha (DS-08)"; correo `@ogtic.gob.do` "dominio no institucional"; `#` "enlace vacío"; `lmd_social_{linkedin,tiktok,whatsapp,forum}` "red fuera del esquema aprobado"; `lmd_home_agenda_*` y `lmd_helpdesk_*` "canal no confirmado"; `lmd_slideshow_custom_*` "relleno editorial retirado (DS-03)" |
| `lmd_migrate_portal_options( string $source_stylesheet = '', bool $dry_run = true ): array` | Lee `get_option( 'theme_mods_' . ( $source_stylesheet ?: get_template() ) )` **en bruto**: solo lo guardado de forma explícita, nunca `get_theme_mod` con default. Valida cada valor con `validate_field`. Si el destino ya tiene un valor no vacío, **no lo sobrescribe** (estado `conservada`). Solo escribe si `! $dry_run`: un único `update_option` con autoload, o `add_option` si no existe. Devuelve `array( 'origen', 'simulacion' => bool, 'migradas' => [ clave => ruta ], 'conservadas' => [ … ], 'descartadas' => [ clave => motivo ], 'escrituras' => int )` |
| `lmd_migration_report_is_safe( array $report ): bool` | Comprueba que el informe no contiene valores de claves que coincidan con `/token\|key\|secret\|pass\|licen/i`. El informe **solo lista claves y motivos, nunca valores** |
| `WP_CLI::add_command( 'lmd migrar-opciones', 'lmd_cli_migrar_opciones' )` | `wp lmd migrar-opciones [--origen=<slug>] [--ejecutar]`. **La simulación es el modo por defecto** (más seguro que el `--dry-run` opcional del ADR-Hibrido). Imprime una tabla y termina con código 0 |
| `lmd_upgrade_maybe_run(): void` | En `admin_init`: si `lmd_portal_db_version` < `LMD_DB_VERSION` (`'2'`), ejecuta solo pasos **no destructivos y por nombre**. Los pasos de ADR 002 y 003 se registran con el filtro `lmd_upgrade_steps`. Las migraciones de datos **nunca** corren aquí |
| `lmd_upgrade_steps(): array` | Lista ordenada `version => callable` |

### 5.4 Plantillas

**Padre (`liga-municipal-dominicana/`):**
- `front-page.php`: se quitan la línea 7 y los condicionales de las líneas 9 y 23. Queda `lmd_main_open( array( 'class' => 'lmd-home' ) )` y su cierre. El H1 se rehace en el ADR 003.
- `index.php`, `archive.php`, `home.php`, `page.php`, `page-quienes-somos.php` y `404.php`: el hero que hoy está **antes** de `<main>` y contiene el `<h1>` pasa a quedar dentro de `lmd_main_open()`. Las migas quedan fuera. `<main class="…">` se sustituye por el tag, y el `<h1>` debe ser único por plantilla.
- `single.php`: **nuevo**. Tiene `<h1>` con el título, `lmd_time()` con la fecha y `the_content()`.
- `header.php` y `template-parts/header/*.php`: `lmd_skip_link()` justo tras `wp_body_open()` y `do_action( 'lmd_after_header' )` tras `</header>`. **No se mueven aquí** la meta description, OG y canonical; los traslada a `wp_head` el ADR de SEO (Parte 2).
- `footer.php`: `do_action( 'lmd_before_footer' )` antes del partial.

**Hijo (`liga-municipal-dominicana-child/`):**
- `functions.php` queda con una sola función:
  ```php
  function lmd_child_enqueue_style(): void {
      wp_enqueue_style( 'lmd-child', get_stylesheet_uri(), array( 'lmd-base' ), wp_get_theme()->get( 'Version' ) );
  }
  add_action( 'wp_enqueue_scripts', 'lmd_child_enqueue_style', 20 );
  ```
  Así se cumple CA-04: cero coincidencias de `add_filter|register_|WP_Query|get_option|get_theme_mod`.
- `header.php`: sin `<main>` (se borra la línea 188), con `lmd_skip_link()` y `do_action( 'lmd_after_header' )`. Los 5 `get_theme_mod` pasan a ser llamadas al catálogo. El logo usa `the_custom_logo()` o un tag `lmd_logo()`, que crea el ADR de cabecera.
- `footer.php`: sin `</main>`. Lee contacto, redes y páginas legales **solo** con `lmd_get_option()` y `lmd_get_page_link()`, y omite los ítems vacíos (0 `href="#"`). El diseño final lo da el ADR de pie.
- `page.php`, `single.php`, `index.php` y `404.php`: el patrón de §5.1, con 1 `<h1>`.
- Tildes en todas las cadenas visibles (U9): "Página no encontrada", "¿Qué desea buscar?", "Enlaces de interés", "Menú principal", "Conócenos", "Contáctenos", "Búsquenos", "Infórmese", "Síganos", "República Dominicana", "Términos de uso", "Política de privacidad". Trato de usted.
- `style.css` del hijo: sube a `Version: 2.0.0-alpha.1` y conserva `Template: liga-municipal-dominicana`.

### 5.5 Seguridad
- **Capacidad:** todos los settings usan `edit_theme_options`, así que un usuario sin ella no ve ni guarda nada (lo aplica el núcleo del Customizer `[Seguro]`). La migración por CLI necesita acceso a la consola del servidor, y la Spec la deja en Nivel 3 para producción.
- **Nonces:** el Customizer los gestiona por sí mismo (`customize_save` con nonce de núcleo) `[Seguro]`. No se crea ningún formulario propio.
- **Entradas:** todo pasa por `lmd_portal_options_validate_field()`. URLs con `wp_parse_url`, esquema `https` y allowlist de host; se rechazan credenciales en la URL. Correos con `is_email` y dominio. Enteros con `absint` y rango. Textos con `sanitize_text_field` y `mb_strlen`.
- **Salidas:** `esc_html`, `esc_attr` y `esc_url` en cada plantilla. `lmd_external_link()` y `lmd_time()` devuelven HTML ya escapado; code-reviewer debe aceptarlos como salidas seguras documentadas.
- **Secretos:** `lmd_portal_options` no admite ninguna clave de secreto (`additionalProperties: false`). El informe de migración no imprime valores.

### 5.6 Rendimiento
- `lmd_portal_options` va autocargada: 0 consultas extra por petición, con un tamaño estimado < 4 KB `[Probable]`.
- `lmd_get_option()` memoriza el árbol combinado: cada petición hace un único `array_replace_recursive`.
- El hijo deja de cargar dos veces `style.css`: una hoja menos en cada página.

## 6. Contratos
No hay endpoints REST nuevos (`show_in_rest => false`). El contrato es el JSON Schema de §2.4 del ADR-Hibrido con los cambios de §5.2. El contrato de la CLI es este:

```json
{
  "$id": "urn:lmd:schema:informe-migracion:1.0.0",
  "type": "object",
  "required": ["origen", "simulacion", "migradas", "conservadas", "descartadas", "escrituras"],
  "properties": {
    "origen": { "type": "string", "pattern": "^[a-z0-9-]+$" },
    "simulacion": { "type": "boolean" },
    "migradas": { "type": "object", "additionalProperties": { "type": "string" } },
    "conservadas": { "type": "object", "additionalProperties": { "type": "string" } },
    "descartadas": { "type": "object", "additionalProperties": { "type": "string", "description": "Motivo en español" } },
    "escrituras": { "type": "integer", "minimum": 0, "maximum": 1 }
  }
}
```
Errores de la CLI: origen inexistente → `WP_CLI::error( 'No existen opciones guardadas para el tema "{slug}".' )` y código 1.

## 7. Plan de pruebas

| Capa | Comando o método | Qué verifica |
|---|---|---|
| Sintaxis | `"<LOCAL_PHP>" -l <archivo>` sobre cada PHP modificado (`inc/options.php`, `inc/template-tags.php`, `inc/upgrade.php`, `inc/cli.php`, `inc/customizer.php`, todas las plantillas tocadas de padre e hijo) | 0 errores |
| Estático (node) | `node liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js` (**nuevo**, aserciones con `fs`) | CA-03: 0 `liga-municipal-dominicana-child` en el padre. CA-04: 0 `add_filter\|register_\|WP_Query\|get_option\|get_theme_mod` en `child/functions.php`. 0 `<main` en `header.php` y `footer.php` de ambos temas. Cada plantilla del hijo contiene `wp_head()`/`wp_body_open()` (header) o `wp_footer()` (footer). `LMD_VERSION` igual a `Version` de `style.css`. 0 `href="#"` en `child/footer.php` |
| Integración (lmd.local) | Runner del ADR 004: `wp eval-file liga-municipal-dominicana/tests/php/run.php --grep=opciones` desde el shell de sitio de Local | Caso 12: `validate()` rechaza `#`, `http://`, el host `ogtic.gob.do` en el correo, una clave extra y `carrusel_cantidad=9`, con mensajes en español. Caso 13: `lmd_migrate_portal_options( 'liga-municipal-dominicana', true )` deja `escrituras = 0` y no cambia `get_option` (se compara un hash antes y después). Idempotencia: ejecutar dos veces con `--ejecutar` da el mismo hash de la opción. Informe sin secretos (`lmd_migration_report_is_safe`) |
| Integración (lmd.local) | Manual, guiada por QA: exportar la BD local, guardar 10 claves en "Portal LMD", activar el padre, volver al hijo y comprobar las 10 claves | HU-10.3, sin valores perdidos |
| Integración (lmd.local) | `curl -s http://localhost:10011/<ruta> \| grep -c '<main'` y `grep -c '<h1'` en portada, una página, una noticia, `/?s=ley` y `/no-existe`, **con el hijo y con el padre activos** | CA-05: 10 de 10 con 1 `<main id="contenido">` y 1 `<h1>`. Nu Html Checker (vnu) solo si el dueño autoriza su uso; sin él, se declara la parte de "0 errores de anidamiento" como no verificada |
| Accesibilidad manual | Pulsar Tab en cada plantilla | El primer foco es "Saltar al contenido" y lleva a `#contenido` |
| Capacidad | Usuario de prueba con rol Autor en lmd.local | No ve el panel "Portal LMD" |

Lo validado en lmd.local es comportamiento en WordPress local, **no en producción**, y QA debe decirlo así.

## 8. Migración y reversa
- **Local:** exportar la BD con la herramienta de Local. Luego `wp lmd migrar-opciones` (simulación), revisar el informe, `wp lmd migrar-opciones --ejecutar` y activar el hijo.
- **Producción (HU-T9, Nivel 3, lo ejecuta el dueño con TIC):**
  1. Inventario HU-01.1 y respaldo de la BD.
  2. Simulación y aprobación del informe.
  3. Ejecución, activación del hijo y purga de la caché de página.
- **Reversa:**
  - Reactivar el tema padre (el tema de hoy); los `theme_mods` siguen intactos.
  - Si hace falta, `wp option delete lmd_portal_options` (Nivel 3).
  - Las plantillas nuevas no dependen de que la opción exista, porque sin ella los bloques no se renderizan.

## 9. Tareas de implementación (S4, salvo indicación)

| # | Tarea | Rol | HU |
|---|---|---|---|
| 1 | `inc/template-tags.php` con todo el catálogo de §5.1 (stubs de migas y barra como template parts vacíos en `template-parts/components/`) y `lmd_time()` | backend-dev | HU-10.1 |
| 2 | `inc/options.php`: registro, defaults, reglas, validación, getters y alias `paginas.cookies` | backend-dev | HU-10.3 |
| 3 | Reescribir `inc/customizer.php` sobre el panel "Portal LMD" y retirar los controles legados | backend-dev | HU-10.3 |
| 4 | `inc/upgrade.php` (versión de esquema y pasos) e `inc/cli.php` (migración) | backend-dev | HU-10.4 |
| 5 | Plantillas del padre: `front-page.php` sin la línea 7, `lmd_main_open()` en 7 plantillas, `single.php` nuevo y hooks en header y footer | frontend-dev | HU-10.1 |
| 6 | Reescribir el hijo: `functions.php`, `header.php`, `footer.php`, `page.php`, `single.php`, `index.php`, `404.php`, `searchform.php` y tildes | frontend-dev | HU-10.2 |
| 7 | Retirar el encolado de `get_stylesheet_uri()` en el padre (coordinado con la tarea 2 del ADR 003, que crea `lmd-base`) | backend-dev | HU-10.2 |
| 8 | `tests/js/test-frontera-padre-hijo.js` y casos 12 y 13 en `tests/php/cases/` | qa-engineer | HU-10.1 a HU-10.4 |
| 9 | Pruebas de integración en lmd.local con el hijo y con el padre activos, e informe QA | qa-engineer | HU-10.1, HU-10.3 |
| 10 | README del padre: sección "Hooks y template tags" con firma, propósito y ejemplo de los 15 elementos de §5.1, y versión SemVer (S8) | qa-engineer | HU-18.5 |

## 10. Riesgos y consecuencias
| Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|
| (+) El hijo deja de romper landmarks y configuración, y el padre sigue funcionando solo | `[Seguro]` | — |
| Romper el padre en producción al tocar 7 plantillas (RS-1) | `[Probable]` | Prueba CA-05 con el padre activo en lmd.local antes de cada commit |
| Pérdida de configuración al activar el hijo (R1) | `[Probable]` | Migración simulada y reversa por reactivación del padre |
| El logo y el estilo de cabecera siguen en `theme_mods` durante S4 | `[Seguro]` | El ADR de cabecera los trae al catálogo. Al activar el hijo, el logo se carga de nuevo con `custom_logo` |
| Vista previa del Customizer con la memoria de `lmd_get_option` | `[Probable]` | Sin memorizar en `is_customize_preview()` |
| La regla de dominio de correo bloquea correos legítimos de prensa | `[Especulando]` | Filtro `lmd_portal_correo_dominios`, a decidir por el dueño (Spec, pregunta 1) |
| El alias `paginas.cookies` diverge si la Parte 2 escribe otra ruta | `[Probable]` | Se documenta aquí la ruta canónica y el alias |

## 11. Criterios de aceptación trazados
| CA | Cómo se cumple | Prueba |
|---|---|---|
| CA-03 | Se elimina `front-page.php:7` y no hay rutas del hijo en el padre | `test-frontera-padre-hijo.js` |
| CA-04 | `child/functions.php` de §5.4 | `test-frontera-padre-hijo.js` |
| CA-05 | Las cabeceras no abren `<main>`, `lmd_main_open()` es único y hay 1 `<h1>` por plantilla | `curl` + `grep` en lmd.local, con el hijo y con el padre activos |
| HU-10.3 (caso 12) | `lmd_portal_options_validate()` | Runner PHP en lmd.local |
| HU-10.4 (caso 13) | `lmd_migrate_portal_options()` en simulación por defecto | Runner PHP en lmd.local |
| HU-18.5 | README con el catálogo | Revisión de code-reviewer |

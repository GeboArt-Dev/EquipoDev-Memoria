---
tipo: review
proyecto: GeboArtDev
fecha: 2026-11-29
autor: code-reviewer
tags: [GeboArtDev, review]
---

# Review - código FDE (mu-plugin, scripts Node, repo, swap/rollback)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · ADR: [[ADR 001 - implementacion reposicionamiento FDE]] · Implementación: [[Implementacion - borradores FDE]] · QA: [[QA - borradores FDE]]

**Veredicto: CAMBIOS REQUERIDOS** (para publicar, G2). El mu-plugin se puede subir para trabajar sobre los borradores, preferiblemente después de corregir I1 e I2.

## Evidencia ejecutada
- `node --test tests/` (Node 26.13.0): 33 de 33 en verde.
- `php -l gad-fde-bridge.php` (PHP 8.1.29): sin errores. SHA-256 `a60414518622091dc97aafa5b2b900a986242ec016eaf2d25bef936a50b094a1`, que coincide con la nota de implementación y con el ADR 6.3.
- git: solo cambia `.gitignore` (+`.env`, +`tools/fde/`). Aparece `.env.example` sin rastrear y con valores de ejemplo. No hay secretos en archivos rastreados.
- El respaldo 2026-11-29 **no contiene `_yoast_wpseo_*`**.
- Elementor local 3.30.0 frente a 4.4.2 en producción: las APIs de 3.30 no están verificadas en 4.4.2.

## Verificado correcto
- Autorización: `manage_options` y `edit_post`. El `id` se valida con regex, esquema, conversión `(int)` y `get_post`.
- Solo se registran 3 metas, así que no se pueden escribir metas arbitrarias.
- `sanitize_text_field` conserva las variables de Yoast.
- La exposición de HFE está desactivada.
- La caducidad funciona (activo hasta el 2027-01-31 inclusive).
- No puede tumbar el sitio al cargar: no referencia Elementor al cargar.
- ATEC: no se redeclara.
- La contraseña se redacta en los errores y el cliente se detiene tras un 401. Se exige https.
- Escrituras en borradores: dry-run por defecto, lista de borradores, comprobación de estado draft, control de deriva por SHA y verificación posterior.
- Los respaldos van fuera del repo.

## Hallazgos

### Bloqueantes
- **B1:** `swap.mjs`, `restore.mjs` y `menu.mjs` no existen (ADR §5.3, §5.5 y §7.1). El swap y el rollback no están implementados. Solución:
  - `swap.mjs --page P [--dry-run]` con control de deriva (`modified_gmt` y SHA), instantánea `fde-respaldo-<slug>` y lista blanca de payload (4 metas de Elementor, 2 de Yoast, `template` y `content`) que rechace `slug`, `status`, `parent` y `date`;
  - `refresh` con purge y verificación de SHA y `yoast_head_json`;
  - código de salida distinto de 0 si falla;
  - `restore.mjs` y `menu.mjs restore`, con tests que simulen `fetch`.
- **B2:** el respaldo se hizo sin el mu-plugin, así que no tiene las metas de Yoast (ADR §5.4). Solución: después de subir el plugin y antes de G2, volver a ejecutar `backup.mjs --date <G2>` y que falle si faltan las metas de Yoast. `restore` debe escribir `''` cuando el original no tenía valor.

### Importantes
- **I1** (`gad-fde-bridge.php:85`): `/refresh` acepta `elementor-hf` aunque la exposición de HFE esté en false. Solución: `$types = GAD_FDE_EXPOSE_HFE ? ['page','elementor-hf'] : ['page']`. Registrarlo como enmienda del ADR §6.3.
- **I2** (`gad-fde-bridge.php:100-102, 109-110, 130-131`): no hay guardas para Elementor 4.4.2 ni para ATEC. Solución:
  - `method_exists` y `class_exists` antes de borrar las metas, y si fallan devolver un 501;
  - `try/catch \Throwable` que devuelva un 500 sin el mensaje de la excepción;
  - compuerta: no hay swap hasta que el refresh devuelva 200 en los 7 borradores con `css_status` igual a `file` o `inline`.
- **I3** (`apply-yoast.mjs:11-16`): no comprueba en vivo que la página siga en `draft`. Las páginas 8108-8110 se publican con el mismo id, así que una nueva ejecución escribiría sobre páginas publicadas. Solución: comprobar el `status` en vivo y omitir la página si no es draft.
- **I4** (`lib.mjs:35`): sin timeout ni reintentos. Solución: `AbortSignal.timeout(30000)` y reintentar solo los GET ante 429, 502, 503 o 504 (1, 2 y 4 s).
- **I5** (`tests/`): faltan tests de `createClient` (401 y redacción de secretos), de las guardas de escritura y del mu-plugin. Solución: extraer `assertWritableDraft` a una función pura y añadir una lista de verificación manual del mu-plugin.
- **I6** (`reset-draft.mjs:12-19`): no comprueba que el respaldo exista ni verifica después de escribir. Solución: lanzar un error si no hay respaldo, y releer y comprobar SHA y draft antes de `saveState`.

### Menores
- `gad-fde-bridge.php`: funciones sin guarda. Solución: `if (defined('GAD_FDE_LOADED')) return; define('GAD_FDE_LOADED', true);`.
- `_elementor_version` sin validar con `^\d+\.\d+\.\d+$`.
- `backup-drafts.mjs:6` y `reset-draft.mjs:7` tienen la fecha fija en el código. Solución: exigir `--date`.
- `tools/fde/` está fuera del control de versiones: comprobar el SHA-256 del mu-plugin antes de subirlo y actualizarlo en la nota si cambia.

## Swap y rollback
El diseño es seguro y reversible:
- conserva id, slug, status y fecha;
- controla la deriva;
- tiene 3 capas de rollback;
- publica en orden de menor a mayor exposición.

Queda condicionado a B1, B2 e I2. El respaldo completo del hosting es la compuerta previa al primer swap (254).

## Condiciones para APROBADO
- B1 y B2 resueltos.
- I1 a I6 corregidos.
- Tests en verde.
- Nueva revisión del diff de swap/restore.

## Re-review (2026-11-29): CAMBIOS REQUERIDOS
Verificado correcto: 53/53 tests, `php -l`, SHA `3a22a679…d634bc` (coincide con la enmienda del ADR), guardas del mu-plugin, lista blanca de swap/restore, dry-run y `--confirm`, control de deriva, `yoast_meta_present` en swap, instantánea, refresh con purga, timeout y reintentos.
- **[Bloqueante] `swap.mjs:77`:** `--publish-new` publica con el título `[FDE borrador] …`, visible en las migas de Yoast, en la búsqueda y en el menú. Solución: quitar el prefijo con una lista blanca propia, comprobar en `verifyPage` que el título no empiece por `[FDE` y añadir un test.
- **[Importante] `swap.mjs:39-41, 71-73`:** no se compara el SHA del borrador con `base_sha256`, que es el aprobado por QA. Además, `requiredAnchors: []`. Solución: abortar si el SHA no coincide y usar `PAGES[originalId].required`.
- **[Importante] `restore.mjs:11-13`:** no exige `yoast_meta_present`, así que borraría las metas de Yoast. Solución: aplicar la misma guarda que en swap.
- **[Menor] `gad-fde-bridge.php:12-15`:** la guarda `GAD_FDE_LOADED` no evita el redeclare. Solución: envolver cada función en `function_exists`.
- **[Menor] `gad-fde-bridge.php:139-140`:** `get_meta` y `get_url` están fuera del try y sin `method_exists`.
- **[Menor] `backup.mjs:17`:** sobrescribe una carpeta existente. Solución: abortar si existe `manifest.json`.
- **[Menor] `swap.mjs:58-59`:** si el refresh falla después de escribir, el error no indica que hay que hacer restore.
- **[Menor] `menu.mjs:20`:** el restore no reasigna el `parent` de los ítems hijos.

## Tercera revisión (2026-11-30): **APROBADO**
Se verificó el mu-plugin v0.3.0 con SHA-256 `e21000384f5cfbaf872f0c572854b94e5ae3a5c0804d2bf15c7f0c9965ac1cd4`. `php -l` sale limpio y `node --test` pasa 62/62. Todos los hallazgos del re-review quedan resueltos: lista blanca y retirada del prefijo en publish-new, `assertApproved` sobre base_sha256, anclas requeridas, `yoast_meta_present` en restore, `function_exists` (carga doble probada), guardas de get_meta/get_url, backup que no sobrescribe, mensaje de restore si el refresh falla tras escribir, y reasignación de parent en el menú.
Antes de G2:
1. El dueño sube la v0.3.0.
2. `backup.mjs` con una fecha nueva.
3. `apply-yoast.mjs --confirm` sobre los borradores, que sirve de primera prueba de refresh contra Elementor 4.4.2. Si devuelve 501 o 500, no hay swap.
4. El dueño hace el respaldo completo del hosting antes del primer swap (254).

---
tags: [tipholistica, qa]
tipo: qa-report
proyecto: tipholistica
feature: Coming Soon Landing Page y Waitlist
referencia: "[[tipholistica]]"
spec: "[[Spec - Landing Coming Soon y Base Modular WordPress]]"
adr: "[[ADR-Hibrido]]"
veredicto: APROBADO
fecha: 2026-11-22
autor: "QA Engineer"
---

# Informe de Aseguramiento de Calidad (QA) — Coming Soon Landing Page y Waitlist

- **Proyecto**: [[tipholistica]]
- **Feature**: Landing Page Editorial Coming Soon y Sistema de Captación Waitlist
- **Fecha de Evaluación**: 2026-11-22
- **Veredicto Final**: **APROBADO** (100% Pass)

---

## 1. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requisito | Test Asociado | Resultado |
| :--- | :--- | :---: |
| **GHE-01: Identidad Cromática 60-30-10**<br>Dado que el navegador carga el sitio, cuando se evalúa `:root` en `style.css`, entonces deben existir las variables `--color-cream: #F4EFEA` (60%), `--color-camel: #B89678` (30%), `--color-charcoal: #141414` (30%) y `--color-burgundy: #750B11` (10%). | Inspección AST CSS / `style.css:11-28` | **OK** |
| **GHE-02: Tipografías Editoriales Google Fonts**<br>Dado que WordPress procesa `wp_enqueue_scripts`, cuando se registran las hojas de estilo, entonces deben encolarse `Cormorant Garamond` y `Plus Jakarta Sans` mediante `wp_enqueue_style`. | `tests/test-waitlist.php` (Test 1.4: Google Fonts) | **OK** |
| **GHE-03: Modularidad del Tema WordPress**<br>Dado el core del tema, cuando se activa el tema, entonces deben existir cabeceras canónicas en `style.css`, soporte para `post-thumbnails` y `title-tag` en `functions.php`, y plantillas `header-minimal.php` y `footer-minimal.php` con hooks `wp_head()` y `wp_footer()`. | `tests/test-waitlist.php` (Test 1.1, 1.2, 1.3) + Inspección de plantillas | **OK** |
| **GHE-04: Plantilla Coming Soon Registrada**<br>Dado un usuario administrador en WordPress, cuando edita una página, entonces la plantilla `Coming Soon - Una Tipa Holística` debe estar disponible en `page-coming-soon.php`. | Inspección de cabecera de plantilla en `page-coming-soon.php:3` | **OK** |
| **GHE-05: Dinamismo de Hero con Fallback**<br>Dado que una página Coming Soon no define imagen destacada, cuando se renderiza el arco visual, entonces debe utilizarse `assets/images/hero-thais.jpg` como fallback seguro. | Inspección de runtime en `page-coming-soon.php:13-16` y comprobación de fichero | **OK** |
| **GHE-06: Fidelidad de Copy y Mensajería**<br>Dado el diseño aprobado, cuando se renderiza la UI, entonces el título debe ser exacto a *"Simplificando el bienestar desde una experiencia real."*, el párrafo introductorio debe reflejar la visión holística del 1% diario, la tarjeta flotante debe indicar *"COMUNIDAD · Mente, Cuerpo, Espíritu y Propósito"* y el pie debe enlazar a Instagram. | Validación de DOM en `page-coming-soon.php:35, 40, 190` y `footer-minimal.php:16` | **OK** |
| **GHE-07: Cliente AJAX Vanilla sin jQuery**<br>Dado que el usuario envía el formulario de suscripción, cuando se ejecuta el evento `submit`, entonces la petición debe despacharse mediante `fetch()` asíncrono hacia `admin-ajax.php` con headers adecuados y payload serializado. | Inspección de código en `assets/js/waitlist.js:89-96` + Validación sintáctica | **OK** |
| **GHE-08: Seguridad y Token CSRF Nonce**<br>Dado un intento de suscripción sin token de seguridad o con nonce caducado, cuando el endpoint AJAX recibe la petición, entonces debe abortar inmediatamente con HTTP 403 `INVALID_NONCE`. | `tests/test-waitlist.php` (Test 4: Nonce Inválido) | **OK** |
| **GHE-09: Validación Sintáctica de Email**<br>Dado un intento de suscripción con formato de correo inválido, cuando el formulario o el servidor procesan el dato, entonces deben rechazar con HTTP 400 `INVALID_EMAIL`. | `tests/test-waitlist.php` (Test 5: Email Inválido) + `assets/js/waitlist.js:204` | **OK** |
| **GHE-10: Suscripción Exitosa en Base de Datos**<br>Dado un correo válido no existente previamente, cuando el endpoint lo procesa, entonces debe persistirse en `wp_tipholistica_waitlist` y responder con HTTP 200 `SUBSCRIBED`. | `tests/test-waitlist.php` (Test 6: Inserción Exitosa) | **OK** |
| **GHE-11: Prevención de Correos Duplicados**<br>Dado un correo previamente registrado, cuando el endpoint recibe una nueva solicitud idéntica, entonces debe responder con HTTP 409 `DUPLICATE_EMAIL` sin duplicar filas. | `tests/test-waitlist.php` (Test 7: Duplicados) | **OK** |
| **GHE-12: Panel WP-Admin de Lista de Espera**<br>Dado un usuario con capacidad `manage_options`, cuando accede al panel de WordPress, entonces debe disponer de la opción de menú "Lista de Espera" con tabla de registros y totalizador. | `tests/test-waitlist.php` (Test 8: Menú de Administración) | **OK** |
| **GHE-13: Control de Acceso al Exportador CSV**<br>Dado un usuario no autenticado o sin rol de administrador, cuando intenta acceder a la exportación CSV, entonces el sistema debe rechazar la descarga con HTTP 403. | `tests/test-waitlist.php` (Test 9: Control de Acceso Exportador) | **OK** |
| **GHE-14: Exportación CSV con BOM UTF-8**<br>Dado un administrador que descarga la lista de suscriptores, cuando se genera el archivo en streaming, entonces debe incluir el BOM UTF-8 (`\xEF\xBB\xBF`) garantizando visualización sin fallos de codificación en Excel. | `tests/test-waitlist.php` (Test 10: BOM UTF-8 y Streaming) | **OK** |

---

## 2. Calidad Visual (Visual Definition of Done & Accesibilidad)

- **Arquitectura de Layout**: Retícula editorial asimétrica (7 columnas texto / 5 columnas composición visual) fiel al prototipo Stitch, sin frameworks externos CDN (desacoplada de Tailwind CDN a favor de 100% CSS nativo).
- **Arco Arquitectónico**:
  - Contenedor con border-radius superior asimétrico (`13rem 13rem 2rem 2rem`).
  - Capas de profundidad decorativas (`arch-backdrop--outer`, `arch-backdrop--border`) con leves rotaciones orgánicas (-1.5deg y 1.2deg).
  - Microinteracción de zoom sutil (`transform: scale(1.04)`) al hover de la tarjeta.
- **5 Estados de Interfaz Validados**:
  1. *Carga (Loading)*: Botón deshabilitado con spinner SVG animado y texto "Uniendo...".
  2. *Vacío (Empty/Initial)*: Formulario despejado con placeholder legible y botón activo con flecha direccional.
  3. *Error*: Feedback en contenedor rojo pastel accesible (`#FFEBEE`), borde semántico y mensaje contextual.
  4. *Éxito (Success)*: Feedback en contenedor verde pastel (`#E8F5E9`), icono de verificación y reseteo automático de inputs.
  5. *Deshabilitado / Duplicado (Disabled/Conflict)*: Manejo de estado 409 con banner burdeos suave (`#F7E8E9`), icono de advertencia y sugerencia amigable.
- **Accesibilidad WCAG 2.1 AA**:
  - Contraste de colores verificado (> 4.5:1 en textos principales sobre fondo `#F4EFEA`).
  - Región de feedback en vivo con `role="status"` y `aria-live="polite"`.
  - Campos etiquetados con `aria-label`, `aria-required="true"` y toggle dinámico de `aria-invalid`.
  - Respeto nativo a preferencias de usuario vía `@media (prefers-reduced-motion: reduce)` suprimiendo transiciones bruscas.

---

## 3. Pruebas Automatizadas y Verificación de Código

### 3.1 Suite Automatizada (`php tests/test-waitlist.php`)
```text
=== INICIANDO PRUEBAS UNITARIAS DE TIPHOLISTICA BACKEND ===

 [PASS] Soporte de tema: title-tag registrado
 [PASS] Soporte de tema: post-thumbnails registrado
 [PASS] Registro de menu de navegación primary
 [PASS] Google Fonts encoladas correctamente
 [PASS] Hoja de estilos principal style.css encolada
 [PASS] Hoja condicional coming-soon.css encolada en page-coming-soon
 [PASS] Script vanilla waitlist.js encolado en page-coming-soon
 [PASS] wp_localize_script expone url y nonce de forma correcta
 [PASS] Función de migración dbDelta() ejecutada con DDL de wp_tipholistica_waitlist
 [PASS] Endpoint AJAX: Retorna HTTP 403 INVALID_NONCE ante token CSRF inválido
 [PASS] Endpoint AJAX: Retorna HTTP 400 INVALID_EMAIL ante correo con formato erróneo
 [PASS] Endpoint AJAX: Inserta correctamente y retorna HTTP 200 SUBSCRIBED
 [PASS] Endpoint AJAX: Detecta suscriptor existente y retorna HTTP 409 DUPLICATE_EMAIL
 [PASS] Panel Admin: Menú "Lista de Espera" registrado con capacidad manage_options
 [PASS] Exportador CSV: Rechaza con HTTP 403 si el usuario carece de capacidad manage_options
 [PASS] Exportador CSV: Incluye BOM UTF-8 (\xEF\xBB\xBF) para compatibilidad con Microsoft Excel
 [PASS] Exportador CSV: Vuelca registros de suscriptores correctamente en streaming

=======================================================
RESULTADOS: 17/17 PRUEBAS EN VERDE (100% PASS)
=======================================================
```

### 3.2 Linter y Verificación Sintáctica
- **PHP Lint (`php -l`)**: 13/13 archivos verificados sin errores sintácticos (`footer-minimal.php`, `functions.php`, `header-minimal.php`, `page-coming-soon.php`, `test-waitlist.php`, etc.).
- **JavaScript Syntax Check (`node -c`)**: 3/3 archivos verificados sin errores sintácticos (`assets/js/waitlist.js`, `assets/js/app.js`).

---

## 4. Registro de Bugs y Observaciones

- **Bugs Críticos**: 0
- **Bugs Mayores**: 0
- **Bugs Menores**: 0
- **Observaciones no bloqueantes**: La tabla de base de datos `wp_tipholistica_waitlist` cuenta con aprovisionamiento dual: en la activación del tema (`after_switch_theme`) y con verificación defensiva en tiempo de ejecución (`tipholistica_ensure_waitlist_table`), lo cual previene excepciones ante entornos donde la migración DDL no se haya disparado formalmente.

---

## 5. Veredicto Final

# **APROBADO**

La implementación satisface con total rigurosidad los 5 Criterios de Aceptación, los estándares de calidad visual y accesibilidad WCAG 2.1 AA, y la estabilidad técnica del core de WordPress.

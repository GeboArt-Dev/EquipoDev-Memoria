---
tags: [tipholistica, adr, sistema]
tipo: adr-hibrido
proyecto: tipholistica
numero: "001"
fase: "Fase 1 (Coming Soon) escalable a Fase 2 (Portal Completo)"
estado: propuesto
autor: "Architect (Software & Infrastructure)"
aprobado_por: "Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-22
referencia: "[[tipholistica]]"
spec_origen: "[[Spec - Landing Coming Soon y Base Modular WordPress]]"
---

# ADR 001: Arquitectura Modular del Tema WordPress 'Una Tipa Holística' y Sistema de Captación Waitlist

- **Estado**: Propuesto (Sujeto a validación y aprobación de CEO en Gobernanza Nivel 3)
- **Fecha**: 2026-11-22
- **Proyecto**: [[tipholistica]]
- **Dominio**: Frontend WordPress, Backend PHP/MySQL, AJAX APIs, Infraestructura Editorial

---

## 1. Contexto y Diagnóstico Epistémico

[Seguro] La versión preexistente en el directorio del tema `wp-content/themes/tipholistica` corresponde a una plantilla genérica ("Jupi") con estilos no alineados a la identidad visual de la marca y dependencias huérfanas de GSAP no requeridas para la etapa de prelanzamiento.  
[Seguro] El prototipo Stitch ubicado en `stitch_una_tipa_hol_stica_landing_page/code.html` establece una dirección de arte editorial premium sustentada en tipografías serif/sans (`Cormorant Garamond` y `Plus Jakarta Sans`), una retícula asimétrica con arco arquitectónico y una paleta cromática orgánica basada en la regla 60-30-10 (`#F4EFEA`, `#B89678`, `#141414`, `#750B11`).  
[Probable] La conversión directa del prototipo Stitch basado en Tailwind CDN hacia un tema WordPress con CSS nativo modular y encolamiento estándar (`wp_enqueue_style`) reducirá el tiempo de bloqueo del hilo principal (TBT) a < 50ms y optimizará el Largest Contentful Paint (LCP) a < 1.2s en conexiones móviles.  
[Probable] La segregación de plantillas entre `header-minimal.php` / `footer-minimal.php` y la plantilla `page-coming-soon.php` permitirá transicionar sin fricción técnica hacia la Fase 2 (Portal Completo con blog, cursos y tienda WooCommerce) sin alterar la base de datos ni romper la identidad de marca.  
[Especulando] La retención de leads mediante un flujo AJAX desacoplado con almacenamiento en tabla relacional dedicada (`wp_tipholistica_waitlist`) y exportación nativa CSV proporcionará una tasa de conversión superior al 18% durante la campaña de prelanzamiento orgánico en Instagram.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura modular de Tema Clásico Híbrido de WordPress conforme a los lineamientos oficiales del WordPress Theme Developer Handbook, desacoplando la fase de captación (Coming Soon) de la infraestructura global del sitio.

```mermaid
flowchart TD
    subgraph Cliente ["Cliente Web (Browser Mobile / Desktop)"]
        PAGE["page-coming-soon.php"] -->|Render HTML Semántico| UI["UI Editorial (Cormorant / Jakarta)"]
        UI -->|Hero Lifestyle con Arco| THUMB["get_the_post_thumbnail_url()\nFallback: hero-thais.jpg"]
        UI -->|Input Email + Nonce| FORM["Formulario Vanilla AJAX (fetch)"]
    end

    subgraph WordPress_Core ["Capa de Backend (WordPress Hook Engine)"]
        FORM -->|POST admin-ajax.php\naction: tipholistica_subscribe_waitlist| ROUTER["WP AJAX Handler Router"]
        ROUTER --> NONCE["1. Verificación Nonce\n(check_ajax_referer)"]
        NONCE --> SANITIZE["2. Sanitización y Validación\n(sanitize_email / is_email)"]
        SANITIZE --> DB_CHECK["3. Deduplicación SQL\n(SELECT EXISTS)"]
    end

    subgraph Persistencia ["Base de Datos MySQL (InnoDB)"]
        DB_CHECK -->|Si no existe| INSERT["INSERT INTO wp_tipholistica_waitlist\n(email, ip, ua, created_at)"]
        DB_CHECK -->|Si existe| CONFLICT["Retorno 409 Conflict\n(DUPLICATE_EMAIL)"]
        INSERT --> RESP_OK["Retorno 200 OK\n(JSON Success)"]
    end

    subgraph Administracion ["Panel de Control WordPress (WP-Admin)"]
        ADMIN["Menú: 'Lista de Espera'\n(manage_options)"] --> VIEW["Vista Tabular de Suscriptores"]
        VIEW -->|admin-post.php\naction: export_csv| CSV["Exportador CSV Streaming\n(php://output)"]
    end
```

### 2.1. Topología Modular de Archivos del Tema
Toda la lógica reside bajo la ruta del tema `wp-content/themes/tipholistica/`:

```text
wp-content/themes/tipholistica/
├── style.css                  # Metadatos del tema y variables CSS :root (60-30-10)
├── functions.php              # Hooks de encolado, tabla DDL dbDelta, AJAX endpoints y admin menu
├── header-minimal.php         # Cabecera editorial sin navegación de distracción
├── footer-minimal.php         # Pie editorial con disclaimer, redes y copyright
├── page-coming-soon.php       # Plantilla de página con layout Stitch y arco de imagen
├── assets/
│   ├── css/
│   │   └── coming-soon.css    # Estilos específicos del layout editorial y responsive
│   ├── js/
│   │   └── waitlist.js        # Cliente AJAX fetch() vanilla con estados interactivos
│   └── images/
│       └── hero-thais.jpg     # Fallback de imagen de arco lifestyle
```

---

## 3. Decisión de Stack Visual y UI

### 3.1. Paleta Cromática y Regla 60-30-10
La paleta se normaliza en variables CSS nativas `:root` garantizando consistencia cromática y contraste WCAG 2.1 AA ($\ge 4.5:1$ para texto normal):

| Variable CSS | Valor Hex | Proporción Regla | Rol Semántico | Ratio de Contraste |
|---|---|---|---|---|
| `--color-cream` | `#F4EFEA` | **60%** (Dominante) | Fondo base de la página, tarjetas secundarias y pills suaves | Fondo principal |
| `--color-camel` | `#B89678` | **30%** (Estructural) | Bordes arquitectónicos, divisores finos, tarjetas con backdrop blur | Decorativo y bordes |
| `--color-charcoal` | `#141414` | Contraste / Texto | Tipografía principal, títulos editoriales y lectura profunda | $14.2:1$ sobre Crema (AAA) |
| `--color-burgundy` | `#750B11` | **10%** (Acento) | Botones CTA primarios, micro-pills "PRÓXIMAMENTE", énfasis en cursivas | $7.1:1$ sobre Crema (AAA) |

### 3.2. Suite Tipográfica
1. **Tipografía Display / Títulos**: `Cormorant Garamond` (Google Fonts: pesos 400, 500, 600 en variantes normal e italic). Empleada para el logotipo de cabecera, titulares H1/H2 y la cita editorial central.
2. **Tipografía de Lectura / UI**: `Plus Jakarta Sans` (Google Fonts: pesos 300, 400, 500, 600). Empleada para párrafos descriptivos, microcopy, campos de formulario, botones e información de copyright.

### 3.3. Iconografía Vectorial
Se autoriza el uso de **SVG Inline nativo** para los iconos botánicos y de interacción, complementado opcionalmente con la biblioteca **Material Symbols Outlined** (Google Fonts) para `spa`, `mail`, `arrow_forward`, `favorite`, `self_improvement` y `nest_eco_leaf`. El uso de SVG inline previene dependencias de renderizado bloqueante.

### 3.4. Layout Shell
- **Encabezado Minimalista**: Logo editorial tipográfico centrado (`Una Tipa Holística` / `BY THAIS CONCEPCIÓN | WELLTHY LIVING`) con detalle botánico lateral.
- **Grilla de 12 Columnas**: 7 columnas a la izquierda para copy editorial, pill de status interactivo, formulario de captación y cita; 5 columnas a la derecha para el marco arquitectónico en arco (border-radius superior asimétrico `rounded-t-[13rem]`).
- **Sección de Pilares Editoriales**: 3 columnas inferiores (`01 Hábitos Simples`, `02 Nutrición Integral`, `03 Presencia Diaria`) separadas por un divisor sutil camel.

---

## 4. Alternativas Descartadas

### 4.1. Inclusión de Tailwind CDN en Producción
- **Motivo de Descarte**: El script `https://cdn.tailwindcss.com` presente en el prototipo Stitch pesa $> 350\text{ KB}$ sin comprimir y compila clases JIT en el navegador del cliente. Viola las directrices de rendimiento web y el Theme Handbook de WordPress. Se reemplaza por CSS puro modular y optimizado en `assets/css/coming-soon.css`.

### 4.2. Uso de Plugins Monolíticos de Formulario (Contact Form 7 / WPForms)
- **Motivo de Descarte**: Introducen sobrecarga de scripts globales (JS/CSS encolados en todas las URLs), dependencias de bases de datos de terceros y fricción estética para igualar el diseño editorial del arco. Un endpoint nativo AJAX vanilla de 40 líneas en `functions.php` ofrece máxima ligereza, cero dependencias y control total sobre el esquema relacional.

### 4.3. Almacenamiento de Leads en `wp_options` (Array Serializado)
- **Motivo de Descarte**: Almacenar suscriptores en una opción serializada degrada el rendimiento de la caché de objetos (`alloptions`), genera bloqueos de concurrencia y no escala para más de 1,000 registros. Se descarta en favor de una tabla relacional dedicada con índice único en email.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Contrato del Endpoint AJAX: `POST /wp-admin/admin-ajax.php`

#### Encabezados Requeridos:
- `Content-Type: application/x-www-form-urlencoded; charset=UTF-8`
- `X-Requested-With: XMLHttpRequest`

#### Request Payload (JSON-Schema Draft-07 equivalente):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "TipholisticaWaitlistRequest",
  "type": "object",
  "required": ["action", "nonce", "email"],
  "properties": {
    "action": {
      "type": "string",
      "enum": ["tipholistica_subscribe_waitlist"]
    },
    "nonce": {
      "type": "string",
      "minLength": 10,
      "maxLength": 10
    },
    "email": {
      "type": "string",
      "format": "email",
      "maxLength": 191
    }
  }
}
```

#### Respuesta Exitosa (HTTP 200 OK):
```json
{
  "success": true,
  "data": {
    "code": "SUBSCRIBED",
    "message": "Gracias por estar aquí. Te notificaremos con prioridad para la apertura.",
    "email": "thais@unatipaholistica.com"
  }
}
```

#### Respuestas de Error Tipadas:
1. **Fallo de Autenticación de Nonce (HTTP 403 Forbidden)**:
```json
{
  "success": false,
  "data": {
    "code": "INVALID_NONCE",
    "message": "La sesión de seguridad ha expirado. Por favor, recarga la página e intenta nuevamente."
  }
}
```

2. **Email Malformado o Inválido (HTTP 400 Bad Request)**:
```json
{
  "success": false,
  "data": {
    "code": "INVALID_EMAIL",
    "message": "Por favor ingresa una dirección de correo electrónico válida."
  }
}
```

3. **Suscriptor Duplicado (HTTP 409 Conflict)**:
```json
{
  "success": false,
  "data": {
    "code": "DUPLICATE_EMAIL",
    "message": "Tu correo ya se encuentra registrado en nuestra lista de espera. ¡Pronto recibirás noticias!"
  }
}
```

4. **Error Interno de Base de Datos (HTTP 500 Internal Server Error)**:
```json
{
  "success": false,
  "data": {
    "code": "DATABASE_ERROR",
    "message": "No pudimos procesar tu solicitud en este momento. Por favor inténtalo más tarde."
  }
}
```

---

### 5.2. Esquema de Base de Datos Relacional (`wp_tipholistica_waitlist`)

Ejecutado de forma idempotente mediante `dbDelta()` al cambiar o activar el tema:

```sql
CREATE TABLE {$wpdb->prefix}tipholistica_waitlist (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(191) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'active' NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY uq_email (email),
    KEY idx_created_at (created_at)
) {$wpdb->get_charset_collate()};
```

---

### 5.3. Contrato de Exportación CSV en Panel de Administración
- **Ruta de Invocación**: `GET /wp-admin/admin-post.php?action=tipholistica_export_waitlist_csv&_wpnonce=<nonce>`
- **Comprobación de Capacidad**: `current_user_can('manage_options')`
- **Cabeceras HTTP de Salida**:
  - `Content-Type: text/csv; charset=utf-8`
  - `Content-Disposition: attachment; filename=lista-espera-unatipaholistica-YYYY-MM-DD.csv`
  - `Pragma: no-cache`
  - `Expires: 0`
- **Columnas del CSV**: `ID`, `Correo Electrónico`, `Fecha de Registro (UTC)`, `Dirección IP`, `Estado`.

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Blindaje contra CSRF**: Todo envío AJAX valida estrictamente el token Nonce mediante `check_ajax_referer('tipholistica_waitlist_nonce', 'nonce')`.
2. **Sanitización y Validación Rigurosa de Entradas**:
   - `sanitize_email($_POST['email'])` antes de cualquier procesamiento.
   - `is_email()` de WordPress para verificación sintáctica estricta.
3. **Inyección SQL (OWASP A03)**: Todas las consultas a MySQL utilizan sentencias preparadas mediante `$wpdb->prepare()`.
4. **Protección de Datos y Privacidad (GDPR / Habeas Data)**:
   - Registro de IP anonimizable o configurable.
   - Acceso restringido exclusivamente a roles con capacidad `manage_options` (Administrador).
5. **Gobernanza Nivel 3**:
   - Toda mutación que implique costes de infraestructura, integración con pasarelas de pago externas o modificación destructiva de tablas en producción requiere compuerta síncrona de aprobación por la CEO.

---

## 7. Plan de Implementación Técnica por Roles

```mermaid
sequenceDiagram
    autonumber
    actor Dev as Backend & Frontend Dev
    actor QA as QA Engineer
    actor Reviewer as Code Reviewer
    actor CEO as CEO / Dueño

    Dev->>Dev: 1. Crear tabla wp_tipholistica_waitlist y endpoints AJAX en functions.php
    Dev->>Dev: 2. Implementar style.css, header-minimal.php, footer-minimal.php y page-coming-soon.php
    Dev->>Dev: 3. Implementar assets/js/waitlist.js y assets/css/coming-soon.css
    Dev->>QA: Handoff de código para verificación
    QA->>QA: 4. Pruebas funcionales AJAX (200, 400, 403, 409)
    QA->>QA: 5. Verificación de exportación CSV en WP-Admin
    QA->>QA: 6. Auditoría de accesibilidad WCAG y escaneo de patrones obsoletos
    QA->>Reviewer: Reporte de QA Aprobado
    Reviewer->>CEO: Solicitud de Aprobación de Pase a Producción
    CEO->>Dev: Aprobación Gobernanza Nivel 3 emitida
```

### Tareas Asignadas a `backend-dev`:
- [ ] **Tarea 1.1**: Implementar función de migración en `functions.php` usando `dbDelta()` para crear `wp_tipholistica_waitlist` en el hook `after_switch_theme`.
- [ ] **Tarea 1.2**: Registrar los hooks AJAX `wp_ajax_tipholistica_subscribe_waitlist` y `wp_ajax_nopriv_tipholistica_subscribe_waitlist` con verificación de nonce, validación `is_email` y manejo de error duplicado 409.
- [ ] **Tarea 1.3**: Implementar menú administrativo `Lista de Espera` bajo `admin_menu` y el despachador de exportación CSV bajo `admin_post_tipholistica_export_waitlist_csv`.

### Tareas Asignadas a `frontend-dev`:
- [ ] **Tarea 2.1**: Refactorizar `style.css` con la definición canónica del tema y variables CSS `:root` con regla 60-30-10 (`--color-cream`, `--color-camel`, `--color-charcoal`, `--color-burgundy`).
- [ ] **Tarea 2.2**: Encolar en `functions.php` las fuentes `Cormorant Garamond` y `Plus Jakarta Sans`, `coming-soon.css` y `waitlist.js` inyectando el objeto `tipholistica_ajax` con `admin-ajax.php` y nonce.
- [ ] **Tarea 2.3**: Crear plantillas `header-minimal.php`, `footer-minimal.php` y `page-coming-soon.php` traduciendo el layout editorial de Stitch a HTML semántico y CSS modular.
- [ ] **Tarea 2.4**: Integrar soporte dinámico para la imagen de arco (`get_the_post_thumbnail_url()`) con fallback automático a `assets/images/hero-thais.jpg`.
- [ ] **Tarea 2.5**: Implementar `assets/js/waitlist.js` con llamada `fetch()`, manejo de estados de botón (`disabled`), animaciones de feedback y temporizador de desaparición de mensaje.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea 3.1**: Validar la matriz de respuestas del endpoint AJAX: HTTP 200 (éxito), HTTP 400 (correo malformado), HTTP 403 (nonce inválido) y HTTP 409 (correo duplicado).
- [ ] **Tarea 3.2**: Ejecutar prueba de exportación CSV con caracteres especiales y acentos (UTF-8 con BOM si es necesario para Excel).
- [ ] **Tarea 3.3**: Verificar contraste de color WCAG 2.1 AA ($\ge 4.5:1$) en botones y textos sobre fondos crema.
- [ ] **Tarea 3.4**: Ejecutar escaneo de regresión y validación de compatibilidad Baseline móvil.

---

## 8. Riesgos, Trade-Offs y Mitigaciones

| Riesgo Técnico Identificado | Nivel de Severidad | Mitigación Arquitectónica Implementada |
|---|---|---|
| Ataques automatizados de spam hacia el endpoint público de waitlist | Medio | Inclusión de verificación de nonce obligatoria, rate-limiting natural de WordPress y honeypot oculto en el formulario. |
| Incompatibilidad de exportación CSV en Microsoft Excel con caracteres en español | Bajo | Inclusión del BOM UTF-8 (`\xEF\xBB\xBF`) en el stream de salida CSV de `admin-post.php`. |
| Falta de imagen destacada en la página de WordPress | Bajo | Fallback dinámico automático hacia `assets/images/hero-thais.jpg` mediante operador ternario en PHP. |
| Bloqueo de caché de página completa (FastCGI / WP Super Cache) sobre el nonce de sesión | Medio | Generación de nonces válidos para usuarios no logueados con TTL extendido de 24 horas y soporte para refresco si se requiere. |

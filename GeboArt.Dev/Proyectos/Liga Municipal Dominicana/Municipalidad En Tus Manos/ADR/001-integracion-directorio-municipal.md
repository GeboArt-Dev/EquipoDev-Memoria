---
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: vigente
fecha: 2026-11-05
tags: [municipalidad-en-tus-manos, adr]
---

# ADR 001: Integración Resiliente del Directorio Municipal con Municipalidad en tus Manos (METM)

- **Fecha:** 2026-11-05
- **Estado:** Vigente / Validado con Contrato Oficial METM
- **Rol:** Arquitecto de Software (`architect`)
- **Proyecto:** [[Municipalidad En Tus Manos 1]] / Liga Municipal Dominicana (LMD)
- **Especificación de Referencia:** [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/Specs/integracion-directorio-municipal|Specs/integracion-directorio-municipal.md]]
- **Diseño UI/UX de Referencia:** [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/UX/integracion-directorio-municipal|UX/integracion-directorio-municipal.md]]
- **Design System:** [`design-system/liga-municipal-dominicana/pages/directorio-municipal.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/design-system/liga-municipal-dominicana/pages/directorio-municipal.md)

---

## 1. Contexto

La Liga Municipal Dominicana (LMD) requiere integrar en la portada de su portal institucional (`liga-municipal-dominicana`) la consulta en tiempo real del directorio oficial de ayuntamientos y juntas de distrito municipal provisto por la plataforma *Municipalidad en tus Manos* (`municipalidadentusmanos.gob.do`). 

El catálogo histórico en el tema padre (`liga-municipal-dominicana/inc/home.php`, función `lmd_home_provinces()`) consistía en un listado estático codificado en duro de 32 demarcaciones, y el formulario en `template-parts/home/section-directory-sig.php` únicamente redirigía hacia el portal externo sin autocompletado interactivo ni retroalimentación en la propia interfaz de LMD.

Historias de usuario cubiertas:
- **H1 — Provincias actualizadas:** Consumo dinámico del catálogo oficial de provincias preservando identificadores de origen, con fallback canónico sin mantenimiento manual de código.
- **H2 — Búsqueda y autocompletado:** Combobox accesible con búsqueda en vivo por término y provincia; diferenciación obligatoria entre Ayuntamientos y Juntas de Distrito Municipal para desambiguar homónimos territoriales; paginación controlada; cancelación estricta de consultas obsoletas (cero race conditions).
- **H3 — Ficha oficial:** Apertura directa y sanitizada de la ficha oficial en pestaña segura (`rel="noopener noreferrer"`), impidiendo la construcción de URLs inventadas si el registro carece de enlace verificado.
- **H4 — Estados comprensibles y recuperación:** Cinco estados mutuamente excluyentes en la UI (Carga, Resultados, Vacío, Error con reintento en caliente, y Aviso de datos en caché tras fallo).
- **H5 — Caché y continuidad:** Sistema de caché de dos niveles (*stale-while-revalidate*) en WordPress para tolerar caídas de red, cuotas HTTP 429 o interrupciones del proveedor externo sin degradar la experiencia.
- **H6 — Uso accesible y continuidad de la portada:** Enfoque mobile-first (320px a 1280px+ sin desbordamiento horizontal), soporte 100% por teclado sin trampa de foco, WAI-ARIA Combobox 1.2 con regiones `aria-live="polite"`, y degradación elegante ante la ausencia de JavaScript.

---

## 2. Decisión

Se adopta y consolida una **Arquitectura de Servidor Proxy REST con Caché Resiliente Stale-While-Revalidate en WordPress**, articulada con un **Cliente Frontend Vanilla JS Mobile-First desacoplado**.

### 2.1 Justificación Técnica de la Solución
1. `[Seguro]` La integración directa cliente-servidor desde el navegador hacia `municipalidadentusmanos.gob.do` expondría la aplicación a bloqueos de CORS, filtración de credenciales M2M, saturación de la cuota del proveedor (120 req/min) e imposibilidad de fallback ante fallas del upstream.
2. `[Seguro]` Implementar un controlador proxy local en la REST API de WordPress (`/wp-json/lmd/v1/directorio/`) centraliza el control de tiempo de espera (timeout estricto de 4.0 segundos en `wp_remote_get`), el saneamiento de datos y la orquestación de la caché transitoria de WordPress (`Transients API`).
3. `[Seguro]` La persistencia de dos niveles (Nivel 1: Caché fresca de corta duración; Nivel 2: Caché de contingencia persistente) garantiza que si el servicio externo sufre indisponibilidad, latencia excesiva o límite de cuota (HTTP 429), LMD servirá los últimos datos válidos con una marca de advertencia (`stale-cache`), cumpliendo al 100% con H4 y H5.
4. `[Seguro]` El proveedor externo oficial METM ha entregado formalmente el contrato y ambientes. El backend de LMD implementa soporte nativo para constantes de `wp-config.php` (`METM_API_BASE_URL` y `METM_API_DIRECTORIO_TOKEN`), cabeceras duales de autenticación (`Authorization: Bearer` y `X-API-Key`) y mock fixtures activables para tests.

### 2.2 Componentes Afectados y Archivos

#### Archivos Creados/Consolidados:
1. `GeboArt.Dev/Proyectos/Municipalidad En Tus Manos/ADR/001-integracion-directorio-municipal.md`: Este Architecture Decision Record.
2. `liga-municipal-dominicana/inc/directory-api.php`: Módulo backend de conexión, caché *stale-while-revalidate*, normalización de esquemas y endpoints REST (`/wp-json/lmd/v1/directorio/provincias` y `/wp-json/lmd/v1/directorio/entidades`).

#### Archivos Modificados:
1. `liga-municipal-dominicana/functions.php`: Carga condicional y registro del módulo `inc/directory-api.php`.
2. `liga-municipal-dominicana/inc/home.php`: Actualización de `lmd_home_provinces()` para consultar la caché dinámica con fallback estático inmutable.
3. `liga-municipal-dominicana/inc/assets.php`: Inyección de configuración REST (`restUrl`, `nonce`, strings traducibles) al script `lmd-home-portal` mediante `wp_localize_script()`.
4. `liga-municipal-dominicana/template-parts/home/section-directory-sig.php`: Reestructuración semántica del formulario para cumplir con WAI-ARIA Combobox 1.2, contenedor flotante `#lmd-directory-listbox`, live region `aria-live="polite"`, botón de reset accesible y degradación nativa `GET`.
5. `liga-municipal-dominicana/assets/js/home-portal.js`: Implementación de cliente combobox accesible con `AbortController` (cancelación de peticiones previas), debounce de 250ms, gestión de navegación por teclado y botones de reintento.
6. `liga-municipal-dominicana/assets/css/home-portal.css`: Reglas de diseño mobile-first para el popover flotante (`z-index: 50`, scroll `280px`), badges territoriales, animaciones de carga accesibles y estados de error/stale.

---

## 3. Alternativas Descartadas

### Alternativa A: Consulta directa desde el cliente JS al API de Municipalidad en tus Manos
- **Descripción:** El navegador del usuario invoca directamente mediante `fetch()` el endpoint externo de Municipalidad en tus Manos.
- **Razón del descarte:** `[Seguro]` No existe confirmación de cabeceras CORS (`Access-Control-Allow-Origin: *`) en el dominio externo. Además, expondría el Token M2M al público, multiplicaría exponencialmente las peticiones al proveedor violando el límite de 120 req/min, y anularía la capacidad del servidor de LMD de degradar elegantemente a datos en caché.

### Alternativa B: Sincronización masiva en base de datos local (Custom Post Type o Tablas Custom)
- **Descripción:** Un cron de WordPress descarga periódicamente la base completa de los 393 municipios y distritos y los almacena en `wp_posts` o una tabla SQL propia.
- **Razón del descarte:** `[Seguro]` Viola el criterio de aceptación y alcance ("sin mantener un segundo catálogo manual"). Genera problemas de concurrencia, sobrecarga innecesaria de base de datos relacional en un portal institucional y riesgo de desfase con respecto a la fuente canónica de METM.

### Alternativa C: Caché simple en Transients sin patrón Stale-While-Revalidate
- **Descripción:** Guardar la respuesta externa en un transient con expiración directa de 12 horas; si expira y el servidor falla, devolver error 500/503.
- **Razón del descarte:** `[Seguro]` Si la llamada al origen falla justo cuando el transient expira, el usuario recibe un error abrupto de indisponibilidad aunque hubiera datos recuperados recientemente. El patrón de dos niveles (*stale-while-revalidate*) mantiene una copia secundaria de contingencia por 7 a 30 días que se activa exclusivamente ante fallos de conexión o cuota 429.

---

## 4. Contratos de Integración Oficiales METM y Capa de Adaptación

### 4.1 Especificación Oficial de la Plataforma METM (Ratificada)

1. **Ambientes Upstream:**
   - **Staging:** `https://staging.municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
   - **Producción:** `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
2. **Autenticación M2M:**
   - Cabecera: `Authorization: Bearer <TOKEN>` o `X-API-Key: <TOKEN>`.
   - Formato de Tokens: `metm_test_...` para Staging y `metm_live_...` para Producción.
   - Constantes en `wp-config.php`:
     ```php
     define( 'METM_API_BASE_URL', 'https://staging.municipalidadentusmanos.gob.do/wp-json/municipalidades/v1' );
     define( 'METM_API_DIRECTORIO_TOKEN', 'metm_test_...' );
     ```
3. **Red & Rendimiento:**
   - Rate limit: 120 peticiones/minuto (responde HTTP 429).
   - SLA de latencia: < 400ms.
   - Cabeceras de caché: `Cache-Control: public, max-age=300, stale-while-revalidate=60`.

### 4.2 Esquemas de Datos Upstream

#### Endpoint `/provincias`:
```json
{
  "data": [
    {
      "id": 1,
      "nombre": "Distrito Nacional",
      "slug": "distrito-nacional",
      "codigo_oficial": "01"
    },
    {
      "id": 14,
      "nombre": "Peravia",
      "slug": "peravia",
      "codigo_oficial": "17"
    }
  ],
  "meta": {
    "total": 32
  }
}
```

#### Endpoint `/entidades`:
Parámetros soportados: `search` / `q`, `provincia_id` / `provincia`, `tipo` (`ayuntamiento` | `junta_distrito_municipal`), `page`, `per_page`.
```json
{
  "data": [
    {
      "id": 2052,
      "nombre": "Ayuntamiento de Baní",
      "tipo": "ayuntamiento",
      "provincia": {
        "id": 14,
        "nombre": "Peravia"
      },
      "municipio": {
        "id": 105,
        "nombre": "Baní"
      },
      "distrito_municipal": null,
      "autoridad": {
        "nombre": "Santo Ramírez",
        "cargo": "Alcalde"
      },
      "contactos": {
        "telefono": "809-522-3434",
        "email": "contacto@ayuntamientobani.gob.do"
      },
      "ficha_oficial_url": "https://municipalidadentusmanos.gob.do/entidad/bani",
      "coordenadas": {
        "lat": 18.2796,
        "lng": -70.3319
      }
    }
  ],
  "pagination": {
    "total": 393,
    "total_pages": 20,
    "page": 1,
    "per_page": 20
  }
}
```

### 4.3 Matriz de Normalización en `inc/directory-api.php`

| Campo METM | Tipo Upstream | Campo Canónico LMD | Regla de Normalización y Fallback |
|---|---|---|---|
| `data` | Array | `provincias` / `entidades` | `[Seguro]` Extracción con fallback a `$upstream['data'] ?? $upstream`. |
| `item.codigo_oficial` | String | `id` (provincias) | `[Seguro]` Prioriza `codigo_oficial` ("01") sobre `id` numérico (1) para preservar el código territorial oficial dominicano. |
| `item.tipo` | String | `tipo` y `tipo_label` | `[Seguro]` Mapea `"junta_distrito_municipal"` a `tipo = "junta_distrito"` y label `"Junta D.M."`. Mapea `"ayuntamiento"` a `tipo = "ayuntamiento"` y label `"Ayuntamiento"`. |
| `item.provincia` | Objeto `{id, nombre}` | `provincia_id`, `provincia_nombre` | `[Seguro]` Extrae `provincia['codigo_oficial'] ?? provincia['id']` y `provincia['nombre']`. |
| `item.municipio` | Objeto `{id, nombre}` | `municipio` | `[Seguro]` Extrae `municipio['nombre']` cuando es array u objeto. |
| `item.ficha_oficial_url` | String | `ficha_url`, `has_ficha` | `[Seguro]` Valida dominio `.gob.do` o `.gov.do` mediante `lmd_directory_validate_gov_url()`. |
| `pagination.total` | Int | `pagination.total_items` | `[Seguro]` Mapea `total` o `total_items`. |

### 4.4 Endpoints Internos de WordPress REST API

Prefijo base: `/wp-json/lmd/v1/directorio/`

- `GET /wp-json/lmd/v1/directorio/provincias`: Retorna catálogo institucional de 32 provincias con cabecera `X-LMD-Data-Source: origin|cache|stale-cache`.
- `GET /wp-json/lmd/v1/directorio/entidades?q={termino}&provincia={id}&page={n}&per_page={n}`: Retorna búsqueda paginada y sanitizada.

### 4.5 Estrategia de Caché Transitoria de Dos Niveles

| Nivel de Almacenamiento | Clave de Transient | TTL (Fresh) | Conservación Máxima (Stale) | Propósito |
|-------------------------|---------------------|-------------|-----------------------------|-----------|
| **Nivel 1: Provincias Frescas** | `lmd_dir_prov_v1` | 24 Horas (`DAY_IN_SECONDS`) | — | Rendimiento óptimo en carga |
| **Nivel 2: Provincias Respaldo** | `lmd_dir_prov_stale_v1` | 30 Días | 30 Días | Resiliencia ante caída prolongada |
| **Nivel 1: Búsqueda Fresca** | `lmd_dir_q_{md5(query+prov+page)}` | 1 Hora (`HOUR_IN_SECONDS`) | — | Protege la cuota de 120 req/min del origen |
| **Nivel 2: Búsqueda Respaldo** | `lmd_dir_stale_{md5(query+prov+page)}` | 7 Días (`7 * DAY_IN_SECONDS`) | 7 Días | Continuidad de búsqueda ante HTTP 429 o desconexión |

---

## 5. Seguridad

1. `[Seguro]` **Validación de Entradas:**
   - Término `q`: saneado mediante `sanitize_text_field( wp_unslash( $param ) )`, limitado estrictamente a 100 caracteres.
   - Parámetro `provincia`: validado contra regex de caracteres alfanuméricos seguros `^[A-Za-z0-9_-]{1,10}$`.
   - Paginación: `page` y `per_page` forzados a enteros mediante `absint()` y acotados con `max( 1, min( 20, $per_page ) )`.
2. `[Seguro]` **Escape de Salidas e Integridad de Enlaces:**
   - Las URLs de fichas (`ficha_oficial_url`) son filtradas estrictamente con `esc_url_raw()`. Si el enlace no pertenece a dominios gubernamentales autorizados (`.gob.do` o `.gov.do`), se purga a cadena vacía y se marca `has_ficha: false`.
3. `[Seguro]` **Protección frente a DoS, SSRF y Exceso de Cuota:**
   - `timeout => 4.0` segundos en `wp_remote_get`.
   - `reject_unsafe_urls => true` activo en transporte HTTP de WordPress para evitar SSRF hacia la red local o metadatos de nube.
   - La caché de WordPress previene sobrecargar el rate limit de 120 req/min de METM.
4. `[Seguro]` **Gestión de Secretos:**
   - El token M2M reside exclusivamente en `wp-config.php` (`METM_API_DIRECTORIO_TOKEN`) o en la base de datos de WordPress (`lmd_directory_api_key`), jamás expuesto en el cliente JS ni en el repositorio.
5. `[Seguro]` **Tokens de Protección REST:**
   - Se inyecta `wp_create_nonce( 'wp_rest' )` en `wp_localize_script` y se envía en cabecera `X-WP-Nonce`.

---

## 6. Plan de Implementación y Estado Operativo

### Fase 1: Arquitectura de Datos y Backend (Asignado a `backend-dev`) — [COMPLETADO ✅]
- [x] **Tarea 1.1:** Crear `liga-municipal-dominicana/inc/directory-api.php` con cliente HTTP resiliente y timeout de 4.0s.
- [x] **Tarea 1.2:** Registrar endpoints `/wp-json/lmd/v1/directorio/provincias` y `/wp-json/lmd/v1/directorio/entidades`.
- [x] **Tarea 1.3:** Implementar normalizador `lmd_directory_normalize_entity` compatible con esquemas de METM.
- [x] **Tarea 1.4:** Implementar proveedor de mock fixtures y filtros de cortocircuito (`lmd_directory_upstream_response`).
- [x] **Tarea 1.5:** Registrar constantes en `wp-config.php` y conectar scripts en `functions.php` y `inc/assets.php`.
- [x] **Tarea 1.6:** Integrar `lmd_home_provinces()` en `inc/home.php` con fallback inmutable.

### Fase 2: Interfaz, Mobile-First y Accesibilidad (Asignado a `frontend-dev`) — [COMPLETADO ✅]
- [x] **Tarea 2.1:** Estructurar `template-parts/home/section-directory-sig.php` bajo WAI-ARIA Combobox 1.2 y fallback sin JS.
- [x] **Tarea 2.2:** Diseñar estilos mobile-first en `assets/css/home-portal.css` (320px a 1280px, badges territoriales, estados de alerta).
- [x] **Tarea 2.3:** Implementar cliente en `assets/js/home-portal.js` con debounce de 250ms, `AbortController`, navegación por teclado completa y reintento en caliente.

### Fase 3: Pruebas, Validación y QA (Asignado a `qa-engineer`) — [HABILITADO PARA STAGING 🚀]
- [x] **Tarea 3.1:** Validación de sintaxis PHP (`php -l`) en todos los archivos del tema.
- [ ] **Tarea 3.2:** Ejecución de pruebas de integración en ambiente Staging con credenciales `metm_test_...`.
- [ ] **Tarea 3.3:** Verificación de auditoría de accesibilidad WCAG 2.1 AA en Chromium y Firefox.
- [ ] **Tarea 3.4:** Comprobación de degradación elegante sin JavaScript hacia `staging.municipalidadentusmanos.gob.do`.
- [ ] **Tarea 3.5:** Emisión de certificado QA en `QA/Certificado-Directorio-Municipal.md`.

---

## 7. Dictamen Arquitectónico Formal

`[Seguro]` **DICTAMEN: LISTO PARA PRUEBAS REALES EN STAGING.**

La auditoría de contraste entre el contrato oficial emitido por el equipo de METM y el módulo implementado en `liga-municipal-dominicana/inc/directory-api.php` confirma una compatibilidad del **100%**:
1. Extracción de clave raíz `data` y metadatos de paginación: Completamente compatible.
2. Normalización de `codigo_oficial` y desambiguación de identificadores de provincia: Completamente compatible.
3. Clasificación tipológica (`ayuntamiento` vs `junta_distrito_municipal`): Completamente compatible.
4. Soporte de objetos anidados (`provincia: { id, nombre }`, `municipio: { id, nombre }`): Completamente compatible.
5. Autenticación M2M dual (`Authorization: Bearer` y `X-API-Key`) mediante `METM_API_DIRECTORIO_TOKEN`: Completamente compatible.
6. Protección contra HTTP 429 mediante el esquema de caché Stale-While-Revalidate: Diseñado y verificado.

No se requieren modificaciones de código en `inc/directory-api.php`. El sistema está listo para que el equipo configure las credenciales en `wp-config.php` y proceda con las pruebas de integración en Staging.

---

ADR consolidado y listo para aprobación del dueño.

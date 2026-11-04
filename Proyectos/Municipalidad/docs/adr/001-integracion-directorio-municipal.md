# ADR 001: Integración Resiliente del Directorio Municipal con Municipalidad en tus Manos

- **Fecha:** 2026-10-16
- **Estado:** Propuesto (Pendiente de aprobación del dueño)
- **Rol:** Arquitecto de Software (`architect`)
- **Especificación de Referencia:** [`docs/specs/integracion-directorio-municipal.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/docs/specs/integracion-directorio-municipal.md)
- **Diseño UI/UX de Referencia:** [`docs/ux/integracion-directorio-municipal.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/docs/ux/integracion-directorio-municipal.md)
- **Design System:** [`design-system/liga-municipal-dominicana/pages/directorio-municipal.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/design-system/liga-municipal-dominicana/pages/directorio-municipal.md)

---

## 1. Contexto

La Liga Municipal Dominicana (LMD) requiere integrar en la portada de su portal institucional (`liga-municipal-dominicana`) la consulta en tiempo real del directorio oficial de ayuntamientos y juntas de distrito municipal provisto por la plataforma *Municipalidad en tus Manos* (`municipalidadentusmanos.gob.do`). 

El catálogo actual en el tema padre (`liga-municipal-dominicana/inc/home.php`, función `lmd_home_provinces()`) consiste en un listado estático codificado en duro de 32 demarcaciones, y el formulario en `template-parts/home/section-directory-sig.php` únicamente redirige hacia el portal externo sin autocompletado interactivo ni retroalimentación en la propia interfaz de LMD.

Historias de usuario cubiertas:
- **H1 — Provincias actualizadas:** Consumo dinámico del catálogo oficial de provincias preservando identificadores de origen, con fallback canónico sin mantenimiento manual de código.
- **H2 — Búsqueda y autocompletado:** Combobox accesible con búsqueda en vivo por término y provincia; diferenciación obligatoria entre Ayuntamientos y Juntas de Distrito Municipal para desambiguar homónimos territoriales; paginación controlada; cancelación estricta de consultas obsoletas (cero race conditions).
- **H3 — Ficha oficial:** Apertura directa y sanitizada de la ficha oficial en pestaña segura (`rel="noopener noreferrer"`), impidiendo la construcción de URLs inventadas si el registro carece de enlace verificado.
- **H4 — Estados comprensibles y recuperación:** Cinco estados mutuamente excluyentes en la UI (Carga, Resultados, Vacío, Error con reintento en caliente, y Aviso de datos en caché tras fallo).
- **H5 — Caché y continuidad:** Sistema de caché de dos niveles (*stale-while-revalidate*) en WordPress para tolerar caídas de red o interrupciones del proveedor externo sin degradar la experiencia.
- **H6 — Uso accesible y continuidad de la portada:** Enfoque mobile-first (320px a 1280px+ sin desbordamiento horizontal), soporte 100% por teclado sin trampa de foco, WAI-ARIA Combobox 1.2 con regiones `aria-live="polite"`, y degradación elegante ante la ausencia de JavaScript.

---

## 2. Decisión

Se adopta una **Arquitectura de Servidor Proxy REST con Caché Resiliente Stale-While-Revalidate en WordPress**, articulada con un **Cliente Frontend Vanilla JS Mobile-First desacoplado**.

### 2.1 Justificación Técnica de la Solución
1. `[Seguro]` La integración directa cliente-servidor desde el navegador hacia `municipalidadentusmanos.gob.do` expondría la aplicación a bloqueos de CORS, impediría el uso de caché compartida entre visitantes (saturando el servicio externo) y dejaría sin control la degradación ante fallos del upstream.
2. `[Seguro]` Implementar un controlador proxy local en la REST API de WordPress (`/wp-json/lmd/v1/directorio/`) centraliza el control de tiempo de espera (timeout estricto de 4.0 segundos en `wp_remote_get`), el saneamiento de datos y la orquestación de la caché transitoria de WordPress (`Transients API`).
3. `[Probable]` La persistencia de dos niveles (Nivel 1: Caché fresca de corta duración; Nivel 2: Caché de contingencia persistente) garantiza que si el servicio externo sufre indisponibilidad o latencia excesiva, LMD servirá los últimos datos válidos con una marca de advertencia (`stale-cache`), cumpliendo al 100% con H4 y H5.
4. `[Seguro]` Como el proveedor externo aún no ha desplegado el entorno de producción final, el controlador incluye una capa de abstracción con proveedor de respuestas de prueba (*mock fixtures*) activable vía filtros de WordPress (`lmd_directory_upstream_response`), permitiendo completar el desarrollo y las pruebas de QA de inmediato.

### 2.2 Componentes Afectados y Archivos

#### Archivos a Crear:
1. `docs/adr/001-integracion-directorio-municipal.md`: Este Architecture Decision Record.
2. `liga-municipal-dominicana/inc/directory-api.php`: Módulo backend de conexión, caché *stale-while-revalidate*, normalización de esquemas y endpoints REST (`/wp-json/lmd/v1/directorio/provincias` y `/wp-json/lmd/v1/directorio/entidades`).

#### Archivos a Modificar:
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
- **Razón del descarte:** `[Seguro]` No existe confirmación de cabeceras CORS (`Access-Control-Allow-Origin: *`) en el dominio externo. Además, multiplica exponencialmente las peticiones al proveedor (un request por cada usuario tecleando), no permite implementar caché compartida entre ciudadanos y anula la capacidad del servidor de LMD de degradar elegantemente a datos de respaldo cuando el origen cae.

### Alternativa B: Sincronización masiva en base de datos local (Custom Post Type o Tablas Custom)
- **Descripción:** Un cron de WordPress descarga periódicamente la base completa de los 393 municipios y distritos y los almacena en `wp_posts` o una tabla SQL propia.
- **Razón del descarte:** `[Seguro]` Viola el criterio de aceptación y alcance ("sin mantener un segundo catálogo manual" y "Fuera de alcance: duplicar su gestión editorial"). Genera problemas de concurrencia, sobrecarga innecesaria de base de datos relacional en un portal institucional y desfase de datos frente al portal responsable.

### Alternativa C: Caché simple en Transients sin patrón Stale-While-Revalidate
- **Descripción:** Guardar la respuesta externa en un transient con expiración directa de 12 horas; si expira y el servidor falla, devolver error 500/503.
- **Razón del descarte:** `[Seguro]` Si la llamada al origen falla justo cuando el transient expira, el usuario recibe un error abrupto de indisponibilidad aunque hubiera datos recuperados recientemente. El patrón de dos niveles (*stale-while-revalidate*) mantiene una copia secundaria de contingencia por 7 días que se activa exclusivamente ante fallos de conexión.

---

## 4. Contratos de API y Esquemas de Datos

### 4.1 Endpoints Internos de WordPress REST API

Prefijo base: `/wp-json/lmd/v1/directorio/`

#### 4.1.1 Catálogo de Provincias
- **Método:** `GET`
- **Ruta:** `/wp-json/lmd/v1/directorio/provincias`
- **Acceso:** Público (lectura)
- **Cabeceras de Respuesta:** `Content-Type: application/json; charset=UTF-8`, `X-LMD-Data-Source: origin|cache|stale-cache`
- **Respuesta 200 OK:**
```json
{
  "status": "success",
  "data_source": "cache",
  "timestamp": 1729000000,
  "provincias": [
    {
      "id": "01",
      "nombre": "Distrito Nacional"
    },
    {
      "id": "04",
      "nombre": "Barahona"
    },
    {
      "id": "21",
      "nombre": "San Cristóbal"
    }
  ]
}
```

#### 4.1.2 Búsqueda de Entidades (Autocompletado)
- **Método:** `GET`
- **Ruta:** `/wp-json/lmd/v1/directorio/entidades`
- **Parámetros de Consulta (Query Params):**
  - `q` (string, opcional): Término de búsqueda textual. Longitud: 0 a 100 caracteres. Sanitizado con `sanitize_text_field`.
  - `provincia` (string, opcional): Identificador oficial de provincia (ej. `"04"`). Si está vacío o ausente, busca en todas las provincias.
  - `page` (integer, opcional, por defecto `1`): Página solicitada (`>= 1`).
  - `per_page` (integer, opcional, por defecto `5`, máx `20`): Cantidad de registros por página.
- **Respuesta 200 OK (Éxito con Coincidencias):**
```json
{
  "status": "success",
  "data_source": "origin",
  "timestamp": 1729000000,
  "pagination": {
    "total_items": 2,
    "total_pages": 1,
    "current_page": 1,
    "per_page": 5,
    "has_more": false
  },
  "entidades": [
    {
      "id": "ayun-cabral-01",
      "nombre": "Ayuntamiento del Municipio de Cabral",
      "tipo": "ayuntamiento",
      "tipo_label": "Ayuntamiento",
      "municipio": "Cabral",
      "provincia_id": "04",
      "provincia_nombre": "Barahona",
      "ficha_url": "https://municipalidadentusmanos.gob.do/entidad/cabral",
      "has_ficha": true
    },
    {
      "id": "junta-cachon-02",
      "nombre": "Junta del Distrito Municipal de El Cachón",
      "tipo": "junta_distrito",
      "tipo_label": "Junta D.M.",
      "municipio": "Barahona",
      "provincia_id": "04",
      "provincia_nombre": "Barahona",
      "ficha_url": "https://municipalidadentusmanos.gob.do/entidad/el-cachon",
      "has_ficha": true
    }
  ]
}
```

- **Respuesta 200 OK con Aviso de Datos Guardados (`data_source: "stale-cache"`):**
```json
{
  "status": "stale",
  "data_source": "stale-cache",
  "notice": "Mostrando información guardada localmente. No se pudo verificar la última versión con el servidor.",
  "timestamp": 1728950000,
  "pagination": {
    "total_items": 1,
    "total_pages": 1,
    "current_page": 1,
    "per_page": 5,
    "has_more": false
  },
  "entidades": [
    {
      "id": "ayun-bani-01",
      "nombre": "Ayuntamiento del Municipio de Baní",
      "tipo": "ayuntamiento",
      "tipo_label": "Ayuntamiento",
      "municipio": "Baní",
      "provincia_id": "17",
      "provincia_nombre": "Peravia",
      "ficha_url": "https://municipalidadentusmanos.gob.do/entidad/bani",
      "has_ficha": true
    }
  ]
}
```

- **Respuesta 503 Service Unavailable (Fallo de Origen sin Respaldo en Caché):**
```json
{
  "code": "lmd_directory_unavailable",
  "message": "El directorio municipal no está disponible en este momento.",
  "data": {
    "status": 503,
    "retry_after": 30,
    "portal_url": "https://municipalidadentusmanos.gob.do"
  }
}
```

- **Respuesta 400 Bad Request (Parámetros inválidos):**
```json
{
  "code": "lmd_directory_invalid_param",
  "message": "El término de búsqueda o la provincia contienen caracteres inválidos.",
  "data": {
    "status": 400
  }
}
```

### 4.2 Contrato del Proveedor Externo y Capa de Normalización

El servicio externo de *Municipalidad en tus Manos* puede variar según la entrega final del proveedor (`[Probable]`). Para aislar a LMD de divergencias de nomenclatura en el payload externo, el adaptador interno normaliza las propiedades de acuerdo a este contrato canónico:

```
+------------------------------------+          +------------------------------------+
| Payload Proveedor Externo (Crudo)  |  ----->  | Objeto Canónico Interno LMD        |
| - id / code                        |          | - id: string                       |
| - title / name                     |          | - nombre: string                   |
| - category / classification        |          | - tipo: 'ayuntamiento'|'junta_...' |
| - municipality_name / cabecera     |          | - tipo_label: string               |
| - province_id / cod_prov           |          | - municipio: string                |
| - province_name                    |          | - provincia_id: string             |
| - profile_url / link               |          | - provincia_nombre: string         |
|                                    |          | - ficha_url: string (esc_url_raw)  |
|                                    |          | - has_ficha: boolean               |
+------------------------------------+          +------------------------------------+
```

### 4.3 Estrategia de Caché Transitoria de Dos Niveles

| Nivel de Almacenamiento | Clave de Transient | TTL (Fresh) | Conservación Máxima (Stale) | Propósito |
|-------------------------|---------------------|-------------|-----------------------------|-----------|
| **Nivel 1: Provincias Frescas** | `lmd_dir_prov_v1` | 24 Horas (`DAY_IN_SECONDS`) | — | Rendimiento óptimo en carga |
| **Nivel 2: Provincias Respaldo** | `lmd_dir_prov_stale_v1` | 30 Días | 30 Días | Resiliencia ante caída prolongada |
| **Nivel 1: Búsqueda Fresca** | `lmd_dir_q_{md5(query+prov+page)}` | 1 Hora (`HOUR_IN_SECONDS`) | — | Evita llamadas repetidas al origen |
| **Nivel 2: Búsqueda Respaldo** | `lmd_dir_stale_{md5(query+prov+page)}` | 7 Días (`7 * DAY_IN_SECONDS`) | 7 Días | Continuidad de búsqueda ante desconexión |

---

## 5. Seguridad

1. `[Seguro]` **Validación de Entradas:**
   - Término `q`: saneado mediante `sanitize_text_field( wp_unslash( $param ) )`, limitado estrictamente a 100 caracteres.
   - Parámetro `provincia`: validado contra regex de caracteres alfanuméricos seguros `^[A-Za-z0-9_-]{1,10}$` o cotejado contra el catálogo de IDs conocidos.
   - Paginación: `page` y `per_page` forzados a enteros mediante `absint()` y acotados con `max( 1, min( 20, $per_page ) )`.
2. `[Seguro]` **Escape de Salidas e Integridad de Enlaces:**
   - Todos los campos de texto son escapados contextualmente (`esc_html` en plantillas, serialización JSON limpia en REST API).
   - Las URLs de fichas (`ficha_url`) son filtradas estrictamente con `esc_url_raw()`. Si el enlace no posee un esquema `http` o `https` válido o no pertenece a dominios gubernamentales autorizados (`.gob.do`), se purga a cadena vacía y se marca `has_ficha: false`.
3. `[Seguro]` **Protección del Servidor frente a Denegación de Servicio (DoS) y Latencia:**
   - Las llamadas salientes con `wp_remote_get()` tienen un tiempo límite estricto de `timeout => 4` segundos.
   - Se activa `reject_unsafe_urls => true` en los argumentos de transporte de WordPress para impedir ataques de Server-Side Request Forgery (SSRF) hacia IPs de la red local o metadatos de nube.
4. `[Seguro]` **Autenticación y Secretos:**
   - La consulta es pública de cara al ciudadano en la portada cívica.
   - Si el proveedor externo requiere una clave de API (*API Key / Bearer Token*), esta se gestionará a través de una constante en `wp-config.php` (`LMD_DIRECTORY_API_KEY`) o mediante una opción segura de WordPress (`get_option( 'lmd_directory_api_key' )`), nunca expuesta en el frontend ni guardada en repositorios públicos.
5. `[Seguro]` **Tokens de Protección REST:**
   - Se expone el nonce de WordPress REST (`wp_create_nonce( 'wp_rest' )`) en la cabecera `X-WP-Nonce` del cliente frontend para garantizar consistencia con las políticas de seguridad del tema.

---

## 6. Plan de Implementación

Tareas atómicas, secuenciales y ordenadas con asignación estricta de responsabilidades:

### Fase 1: Arquitectura de Datos y Backend (Asignado a `backend-dev`)
- [ ] **Tarea 1.1 (`backend-dev`):** Crear el archivo `liga-municipal-dominicana/inc/directory-api.php`.
  - Implementar la función `lmd_directory_fetch_upstream( $endpoint, $query_args )` con `wp_remote_get`, timeout de 4.0s y cabecera de agente `LMD-Portal/1.2`.
  - Implementar la orquestación de caché de dos niveles (*fresh transient* y *stale transient*).
- [ ] **Tarea 1.2 (`backend-dev`):** Registrar los endpoints REST oficiales en el hook `rest_api_init`:
  - `GET /wp-json/lmd/v1/directorio/provincias`
  - `GET /wp-json/lmd/v1/directorio/entidades`
  - Añadir sanitización y validación formal de argumentos en `args` de `register_rest_route`.
- [ ] **Tarea 1.3 (`backend-dev`):** Implementar la función normalizadora `lmd_directory_normalize_entity( $raw_item )` garantizando id, nombre, badge `tipo` (`ayuntamiento` vs `junta_distrito`), municipio, provincia y validación de `ficha_url`.
- [ ] **Tarea 1.4 (`backend-dev`):** Implementar el proveedor de respuestas controladas (*mock fixture provider*) filtrable vía `lmd_directory_upstream_response` para posibilitar el desarrollo local y las pruebas unitarias de QA con los casos de homónimos y fichas ausentes.
- [ ] **Tarea 1.5 (`backend-dev`):** Conectar `inc/directory-api.php` en `functions.php` y actualizar `inc/assets.php` para inyectar `lmdDirectoryConfig` (`restUrl`, `nonce`, `portalUrl`, etiquetas i18n) a `lmd-home-portal`.
- [ ] **Tarea 1.6 (`backend-dev`):** Actualizar `lmd_home_provinces()` en `inc/home.php` para retornar el catálogo cacheado del API cuando esté disponible, conservando el array inmutable de 32 demarcaciones como fallback de arranque.

### Fase 2: Interfaz, Mobile-First y Accesibilidad (Asignado a `frontend-dev`)
- [ ] **Tarea 2.1 (`frontend-dev`):** Modificar la plantilla `liga-municipal-dominicana/template-parts/home/section-directory-sig.php`:
  - Reemplazar el layout estático por la estructura mobile-first con labels de alto contraste.
  - Implementar los atributos WAI-ARIA Combobox 1.2 en el input: `role="combobox"`, `aria-autocomplete="list"`, `aria-expanded="false"`, `aria-controls="lmd-directory-listbox"`.
  - Incluir el nodo flotante `<div id="lmd-directory-listbox" role="listbox"></div>` y la región viva `<div id="lmd-directory-status" class="lmd-home-sr-only" aria-live="polite" aria-atomic="true"></div>`.
  - Preservar el fallback de formulario nativo `action="https://municipalidadentusmanos.gob.do"` y botón nativo para degradación elegante sin JS.
- [ ] **Tarea 2.2 (`frontend-dev`):** Actualizar `liga-municipal-dominicana/assets/css/home-portal.css`:
  - Definir estilos del combobox flotante (`position: absolute`, `z-index: 50`, `max-height: 280px`, `overflow-y: auto`, sombra institucional `--shadow-lg`).
  - Estilos de las opciones (`role="option"`): altura táctil mínima de 48px, hover, foco activo con teclado (`aria-selected="true"` con borde izquierdo `#002D5D` de 3px y fondo `#F0F3FF`).
  - Badges territoriales: `Ayuntamiento` (azul `#002D5D` sobre `#E7EEFF`) y `Junta D.M.` (gris `#334155` sobre `#F0F3FF`).
  - Estilos de los estados: Spinner SVG de carga, tarjeta de vacío, banner de alerta de indisponibilidad y banner ámbar de datos guardados (*stale notice*).
  - Asegurar que no exista desbordamiento horizontal a 320px de ancho (`overflow-x: hidden`).
- [ ] **Tarea 2.3 (`frontend-dev`):** Implementar la interactividad en `liga-municipal-dominicana/assets/js/home-portal.js`:
  - Configurar debounce de 250ms en el evento `input` del buscador.
  - Instanciar `AbortController` para abortar peticiones fetch en vuelo cuando el usuario sigue escribiendo o cambia de provincia (previniendo race conditions).
  - Gestionar navegación por teclado completa: `ArrowDown`, `ArrowUp`, `Enter`, `Escape` y `Tab` limpio.
  - Implementar el renderizado dinámico de los 5 estados de UI descritos en la especificación UX.
  - Conectar el botón de reintento en caliente (`Reintentar búsqueda`) para consultar el servicio nuevamente sin recargar la página.
  - Enlazar la apertura de la ficha externa en pestaña segura (`window.open(url, '_blank', 'noopener,noreferrer')`).

### Fase 3: Pruebas, Validación y Documentación (Asignado a `qa-engineer`)
- [ ] **Tarea 3.1 (`qa-engineer`):** Ejecutar validación de sintaxis estricta `php -l` sobre todos los archivos PHP creados y modificados.
- [ ] **Tarea 3.2 (`qa-engineer`):** Crear script de prueba de integración (`docs/qa/test-integracion-directorio-municipal.php`) para validar:
  - Consumo correcto del endpoint REST de provincias y entidades.
  - Desambiguación de homónimos territoriales con filtro de provincia activo.
  - Diferenciación visual y semántica entre Ayuntamientos y Juntas Distritales.
  - Tolerancia a respuestas tardías invertidas (simulación de concurrencia).
  - Comportamiento de resiliencia con caché stale cuando el upstream devuelve 500 o timeout.
- [ ] **Tarea 3.3 (`qa-engineer`):** Ejecutar auditoría de accesibilidad WCAG 2.1 AA:
  - Verificación de ratios de contraste cromático (fondo `#003660`, botón `#BB001E`, opciones `#111C2C`).
  - Prueba de navegación exclusiva por teclado en navegadores Chromium y Firefox.
  - Prueba de anuncios de tecnología asistiva con lector de pantalla (NVDA / VoiceOver) sobre la región `aria-live="polite"`.
  - Comprobación en viewport de 320px sin scroll horizontal.
- [ ] **Tarea 3.4 (`qa-engineer`):** Verificar degradación elegante deshabilitando JavaScript en el navegador y comprobando el envío nativo a `municipalidadentusmanos.gob.do`.
- [ ] **Tarea 3.5 (`qa-engineer`):** Generar informe formal de pruebas en `docs/qa/integracion-directorio-municipal.md` y actualizar la sección correspondiente del `README.md` del tema.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas
- `[Seguro]` **Rendimiento superior y protección de recursos:** La caché de WordPress minimiza el consumo de red hacia el servidor de *Municipalidad en tus Manos*, ofreciendo respuestas ultrarrápidas (< 50ms en caché).
- `[Seguro]` **Alta disponibilidad garantizada:** Si el servicio externo se interrumpe temporalmente, la ciudadanía continúa encontrando los municipios y juntas consultados recientemente gracias a la caché de contingencia (*stale data*).
- `[Seguro]` **Cumplimiento estricto de accesibilidad:** Interfaz 100% operable por teclado y compatible con lectores de pantalla, cumpliendo las normativas OGTIC NORTIC A2/A3 y WCAG 2.1 AA.
- `[Seguro]` **Desacoplamiento ante cambios de proveedor:** Si el proveedor externo modifica los nombres de atributos en su JSON, solo se ajusta la función normalizadora en `inc/directory-api.php` sin alterar los componentes visuales ni el cliente JS.

### Consecuencias Negativas y Mitigaciones
- `[Probable]` **Desfase temporal de datos en caché:** Durante el período de vigencia de la caché (hasta 1 hora en búsquedas y 24 horas en provincias), una actualización inmediata en el portal oficial podría tardar en reflejarse en LMD.  
  *Mitigación:* Se añade un filtro de WordPress `lmd_directory_cache_ttl` para permitir a los administradores reducir el TTL si se requiere, además del botón manual de reintento.
- `[Probable]` **Incertidumbre en la estructura definitiva del proveedor:** Si el proveedor introduce un esquema de autenticación complejo (OAuth2, firmas JWT rotativas) o formato XML.  
  *Mitigación:* El diseño utiliza una capa aislada (`lmd_directory_fetch_upstream`) que soporta inyección de cabeceras de autorización y middleware de transformación sin tocar el resto del sistema.
- `[Seguro]` **Dependencia de la disponibilidad de Municipalidad en tus Manos para fichas detalladas:** Si el portal externo elimina una ficha o altera su esquema de URLs, el enlace podría dar error 404 en el portal de destino.  
  *Mitigación:* Se valida la existencia del campo `ficha_url` y, ante su ausencia, se inhibe el botón roto ofreciendo únicamente el enlace general a la plataforma oficial.

---

ADR listo para aprobación del dueño.

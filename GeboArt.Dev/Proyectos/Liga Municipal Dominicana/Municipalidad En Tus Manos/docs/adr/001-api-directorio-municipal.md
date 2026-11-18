# ADR 001: API REST del Directorio Municipal para Consumo Externo (LMD)

- **Estado:** Propuesto para aprobación del dueño
- **Fecha:** 2026-10-16
- **Autor:** Arquitecto de Software (equipo-dev)
- **Feature:** `api-directorio-municipal`
- **Especificación de referencia:** `docs/specs/api-directorio-municipal.md`

---

## 1. Contexto y Problema

[Seguro] La Liga Municipal Dominicana (LMD) requiere consumir el directorio oficial de gobiernos locales gestionado en la plataforma "Municipalidad en tus Manos" (METM). Dicho consumo se realiza desde un formulario externo para seleccionar provincias, localizar ayuntamientos y juntas de distrito municipal, y enlazar a sus fichas institucionales.

[Seguro] La especificación aprobada define 7 historias de usuario (H1 a H7) con prioridad Must:
- **H1 (Administración y fidelidad):** Conservar la identidad de cada entidad ante cambios de nombre; entrega estricta de `null` en datos faltantes sin sustituciones arbitrarias.
- **H2 (Catálogo de provincias):** Exponer las 31 provincias y el Distrito Nacional (32 demarcaciones de primer nivel), sin duplicados, con identificadores estables y persistentes aunque una provincia no posea entidades publicadas.
- **H3 (Búsqueda y filtrado de entidades):** Búsqueda combinada por `provincia_id`, `tipo`, `search`, con paginación (`page`, `per_page`), insensibilidad a mayúsculas y acentos, orden estable y totalizadores de resultados y páginas.
- **H4 (Detalle de entidad por ID):** Ficha completa con relaciones territoriales oficiales, autoridad pública, contactos institucionales, coordenadas existentes y URL de ficha pública en METM.
- **H5 (Servicio, continuidad y frescura):** Servicio exclusivo de lectura por HTTPS, independiente del tema activo de WordPress (resistencia a cambio de tema), autenticación obligatoria sin privilegios de administrador de METM, y frescura de datos garantizada con ventana máxima de 5 minutos (300 segundos).
- **H6 (Entrega y documentación técnica):** Contratos estables, ejemplos reproducibles reales, guía editorial para validación del dueño y entrega segura de credenciales fuera del repositorio.
- **H7 (Coordenadas existentes):** Coordenadas geográficas existentes verificadas entregadas como `null` si no están registradas; prohibida la geocodificación o invención de ubicaciones.

[Seguro] La inspección estática del repositorio confirma que:
1. Las entidades territoriales se almacenan en WordPress como Custom Post Types (CPT): `ayuntamiento` (Ayuntamientos cabecera) y `junta-municipal` (Juntas de Distrito Municipal).
2. Las autoridades se almacenan en el CPT `autoridad` y se vinculan mediante el metadato ACF `autoridad` (post ID).
3. Las taxonomías territoriales asociadas son `provincia`, `municipio`, `distrito-municipal` y `region`.
4. El tema activo (`municipalidad`) concentra actualmente plantillas de visualización y funciones de búsqueda AJAX (`page-search-filter.php`), pero acoplar la API al tema provocaría la caída del servicio si se cambia o actualiza el tema.
5. El plugin vecino `municipalidad-en-tus-manos/metm.php` está enfocado en la importación por lotes de archivos Excel/CSV hacia ACF y no en servicios REST públicos M2M.

---

## 2. Decisión Arquitectónica

[Seguro] Se decide implementar la solución como un **Plugin de WordPress independiente del tema**, denominado **`metm-api-directorio`**, ubicado en `wp-content/plugins/metm-api-directorio/`.

### 2.1 Principios de diseño
1. **Desacoplamiento total del tema (H5):** El ciclo de vida de la API REST, sus rutas, controladores, esquemas y lógica de consulta residen exclusivamente en el plugin. Si el tema `municipalidad` es desactivado o reemplazado por un tema estándar (ej. `twentytwentyfour`), la API permanece 100% operativa.
2. **Registro resiliente de entidades:** El plugin verifica en el hook `init` si los post types (`ayuntamiento`, `junta-municipal`, `autoridad`) y taxonomías (`provincia`, `municipio`, `distrito-municipal`) están registrados. Si un cambio de tema desactivara su registro en el frontend, el plugin asegura su disponibilidad en la capa de datos de WordPress sin alterar la base de datos existente.
3. **Arquitectura modular orientada a objetos:** Separación estricta de responsabilidades en controladores REST (`WP_REST_Controller`), servicios de dominio, adaptadores de datos ACF y middleware de seguridad.
4. **Cero mutaciones (Read-Only):** La API solo registra métodos de lectura (`WP_REST_Server::READABLE` / `GET`). No existen rutas ni callbacks de escritura.

### 2.2 Estructura de archivos del plugin
```text
wp-content/plugins/metm-api-directorio/
├── metm-api-directorio.php              # Bootstrap del plugin, definición de constantes y lifecycle
├── README.md                            # Documentación técnica, setup y guía de integración para LMD
├── includes/
│   ├── class-plugin.php                 # Orquestador del ciclo de vida y hooks del plugin
│   ├── class-security.php               # Middleware de autenticación por Token M2M y control de acceso
│   ├── class-cache-manager.php          # Gestión de transient cache (TTL 300s) e invalidación reactiva
│   ├── class-fallback-schema.php        # Registro defensivo de CPTs/taxonomías ante cambio de tema
│   ├── controllers/
│   │   ├── class-rest-provincias-controller.php  # Controlador para /municipalidades/v1/provincias
│   │   └── class-rest-entidades-controller.php   # Controlador para /municipalidades/v1/entidades(/id)
│   ├── services/
│   │   ├── class-territorio-service.php          # Consultas del catálogo territorial y provincias
│   │   └── class-entidad-service.php             # Extracción, normalización y relaciones de entidades
│   └── dto/
│       ├── class-provincia-dto.php               # Serialización y tipado de provincia
│       └── class-entidad-dto.php                 # Serialización y formateo estricto con nulabilidad
└── tests/
    ├── bootstrap.php                    # Entorno de pruebas PHPUnit / WP_Mock
    ├── test-provincias-endpoint.php     # Tests unitarios e integración para catálogo de provincias
    ├── test-entidades-endpoint.php      # Tests de filtros, orden, acentos y paginación
    ├── test-entidad-detalle.php         # Tests de ficha completa, nulabilidad y 404
    ├── test-security.php                # Tests de autenticación (401, 403, tokens válidos/inválidos)
    └── test-cache-invalidation.php      # Tests de frescura (máx 5 min) e invalidación por hooks
```

### 2.3 Componentes afectados y archivos a crear/modificar
- **Archivos a crear (Plugin nuevo):** Todo el árbol de `wp-content/plugins/metm-api-directorio/`.
- **Archivos a modificar en el tema:** Ninguno. El tema permanece desacoplado.
- **Configuración del entorno (`wp-config.php`):** Definición de la constante de credencial segura `METM_API_DIRECTORIO_TOKEN`.

---

## 3. Alternativas Descartadas

| Alternativa | Descripción técnica | Justificación objetiva del descarte |
| --- | --- | --- |
| **Alt 1: Integración en `functions.php` o `inc/` del tema** | Registrar las rutas REST dentro del tema `municipalidad`. | **Descartada:** [Seguro] Viola el criterio de aceptación H5. Si el tema se actualiza, se desactiva o se sustituye por otro tema institucional, las rutas REST dejan de responder y LMD sufre una desconexión crítica inmediata. |
| **Alt 2: Application Passwords nativo vinculado a cuenta Administrador** | Usar HTTP Basic Auth con Application Passwords nativas de WordPress en un usuario de rol `administrator`. | **Descartada:** [Seguro] Viola el principio de mínimo privilegio y la decisión explícita del dueño (sección 7 de la spec). Exponer una credencial administrativa permitiría acceder a endpoints nativos de escritura del core (`/wp-json/wp/v2/users`, `/posts`). |
| **Alt 3: API abierta sin autenticación (Open REST)** | Permitir peticiones GET públicas anónimas sin cabeceras de autorización. | **Descartada:** [Seguro] El dueño ordenó expresamente autenticación obligatoria para lectura. Una API pública abierta expondría el servidor a scraping no controlado, sobrecarga de base de datos y riesgos de denegación de servicio. |
| **Alt 4: Ampliar el plugin vecino `municipalidad-en-tus-manos/metm.php`** | Incorporar los controladores REST en el plugin existente de automatizaciones. | **Descartada:** [Probable] `metm.php` está altamente acoplado a la importación masiva de archivos Excel/CSV para administradores, contiene funciones procedimentales y llamadas a `die()` incompatibles con respuestas JSON REST estructuradas. Mezclar ambas responsabilidades incrementa el riesgo de regresiones operativas en la administración de datos. |

---

## 4. Contratos de API Detallados

- **URL Base:** `https://<dominio-metm>/wp-json/municipalidades/v1`
- **Formato:** JSON (`Content-Type: application/json; charset=UTF-8`)
- **Zona Horaria:** Todas las fechas en formato ISO 8601 UTC (`YYYY-MM-DDTHH:MM:SSZ`).
- **Nulabilidad estricta:** Todo dato no disponible o no asignado se entrega obligatoriamente como `null`. Prohibido el uso de cadenas vacías (`""`), cadenas descriptivas inventadas (`"Sin teléfono"`, `"N/A"`), números ficticios o ubicaciones supuestas.

---

### 4.1 Endpoint 1: Catálogo de Provincias
- **Método:** `GET`
- **Ruta:** `/wp-json/municipalidades/v1/provincias`
- **Descripción:** Devuelve el catálogo completo de las 31 provincias y el Distrito Nacional (32 demarcaciones de primer nivel territorial).
- **Parámetros de consulta (Query Params):** Ninguno. El catálogo es fijo y determinista.
- **Criterio de frescura:** [Seguro] Se ejecuta con `hide_empty => false` para que las provincias sin entidades publicadas permanezcan siempre disponibles para el selector territorial de LMD.

#### Cabeceras de solicitud
```http
GET /wp-json/municipalidades/v1/provincias HTTP/1.1
Host: municipalidadentusmanos.gob.do
Authorization: Bearer <TOKEN_SECRETO>
Accept: application/json
```

#### Respuesta exitosa (200 OK)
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
      "id": 2,
      "nombre": "Azua",
      "slug": "azua",
      "codigo_oficial": "02"
    },
    {
      "id": 32,
      "nombre": "Santo Domingo",
      "slug": "santo-domingo",
      "codigo_oficial": "32"
    }
  ],
  "meta": {
    "total": 32
  }
}
```

---

### 4.2 Endpoint 2: Directorio de Entidades Filtradas
- **Método:** `GET`
- **Ruta:** `/wp-json/municipalidades/v1/entidades`
- **Descripción:** Consulta paginada y filtrada del directorio de ayuntamientos y juntas de distrito municipal publicadas.

#### Parámetros de consulta (Query Params)
| Parámetro | Tipo | Requerido | Predeterminado | Reglas de Validación |
| --- | --- | --- | --- | --- |
| `provincia_id` | Integer | No | `null` | Debe ser un entero positivo correspondiente a un término válido de la taxonomía `provincia`. |
| `tipo` | String | No | `null` | Valores admitidos: `ayuntamiento`, `junta_distrito_municipal` (también se admite slug técnico `junta-municipal`). Error 400 si se envía otro valor. |
| `search` | String | No | `null` | Texto de búsqueda (mínimo 1 carácter tras `trim`). Insensible a mayúsculas y acentos. Busca coincidencias en nombre de la entidad y territorio asociado. |
| `page` | Integer | No | `1` | Entero $\ge 1$. |
| `per_page` | Integer | No | `20` | Entero entre `1` y `100`. Rechazar con 400 si supera 100 o es $< 1$. |
| `orderby` | String | No | `nombre` | Valores admitidos: `nombre`, `id`, `fecha_modificacion`. |
| `order` | String | No | `asc` | Valores admitidos: `asc`, `desc` (case-insensitive). |

#### Cabeceras de respuesta de paginación
En cumplimiento con los estándares de WordPress REST API y para máxima compatibilidad con LMD:
- `X-WP-Total`: Total entero de entidades que cumplen los filtros.
- `X-WP-TotalPages`: Total entero de páginas disponibles.

#### Respuesta exitosa (200 OK)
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
        "telefono": "809-522-3456",
        "correo_institucional": "contacto@ayuntamientobani.gob.do",
        "direccion": "Calle Mella Esq. Sánchez, Baní, República Dominicana",
        "horario_atencion": "Lunes a Viernes 08:00 AM - 03:00 PM",
        "portal_web": "https://ayuntamientobani.gob.do"
      },
      "ficha_oficial_url": "https://municipalidadentusmanos.gob.do/ayuntamiento/ayuntamiento-de-bani/",
      "coordenadas": {
        "latitud": 18.27964,
        "longitud": -70.33185
      },
      "ultima_actualizacion": "2026-10-10T14:22:10Z"
    },
    {
      "id": 2599,
      "nombre": "Junta de Distrito Municipal de Villa Sombrero",
      "tipo": "junta_distrito_municipal",
      "provincia": {
        "id": 14,
        "nombre": "Peravia"
      },
      "municipio": {
        "id": 105,
        "nombre": "Baní"
      },
      "distrito_municipal": {
        "id": 312,
        "nombre": "Villa Sombrero"
      },
      "autoridad": {
        "nombre": "Yanadi Leyba",
        "cargo": "Directora Distrital"
      },
      "contactos": {
        "telefono": "809-522-9870",
        "correo_institucional": "juntavillasombrero@gmail.com",
        "direccion": "Av. Máximo Gómez #12, Villa Sombrero",
        "horario_atencion": "Lunes a Viernes 08:00 AM - 02:30 PM",
        "portal_web": null
      },
      "ficha_oficial_url": "https://municipalidadentusmanos.gob.do/junta-municipal/junta-de-distrito-municipal-de-villa-sombrero/",
      "coordenadas": {
        "latitud": 18.25412,
        "longitud": -70.38921
      },
      "ultima_actualizacion": "2026-09-28T09:15:00Z"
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

#### Caso sin coincidencias (200 OK con colección vacía)
[Seguro] Criterio H3: una búsqueda sin coincidencias debe retornar una colección vacía con total cero, nunca un error 404 o 500.
```json
{
  "data": [],
  "pagination": {
    "total": 0,
    "total_pages": 0,
    "page": 1,
    "per_page": 20
  }
}
```

---

### 4.3 Endpoint 3: Ficha Detallada de Entidad por ID
- **Método:** `GET`
- **Ruta:** `/wp-json/municipalidades/v1/entidades/{id}`
- **Descripción:** Retorna la ficha completa de una entidad identificada por su ID único de post (`post_id`), garantizando estabilidad ante renombrado del título.

#### Parámetros de ruta
- `id` (Integer): ID de WordPress de la entidad (debe pertenecer a post type `ayuntamiento` o `junta-municipal` con `post_status === 'publish'`).

#### Respuesta exitosa (200 OK)
[Seguro] Esquema idéntico al elemento individual de la colección, asegurando coherencia total entre lista y detalle.
```json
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
    "telefono": "809-522-3456",
    "correo_institucional": "contacto@ayuntamientobani.gob.do",
    "direccion": "Calle Mella Esq. Sánchez, Baní, República Dominicana",
    "horario_atencion": "Lunes a Viernes 08:00 AM - 03:00 PM",
    "portal_web": "https://ayuntamientobani.gob.do"
  },
  "ficha_oficial_url": "https://municipalidadentusmanos.gob.do/ayuntamiento/ayuntamiento-de-bani/",
  "coordenadas": {
    "latitud": 18.27964,
    "longitud": -70.33185
  },
  "ultima_actualizacion": "2026-10-10T14:22:10Z"
}
```

#### Caso de entidad con datos faltantes (Nulabilidad estricta)
[Seguro] Cumplimiento de H1 y H7: campos no configurados se devuelven como `null`.
```json
{
  "id": 3088,
  "nombre": "Junta de Distrito Municipal El Limón",
  "tipo": "junta_distrito_municipal",
  "provincia": {
    "id": 20,
    "nombre": "Samaná"
  },
  "municipio": {
    "id": 142,
    "nombre": "Santa Bárbara de Samaná"
  },
  "distrito_municipal": {
    "id": 401,
    "nombre": "El Limón"
  },
  "autoridad": null,
  "contactos": {
    "telefono": null,
    "correo_institucional": null,
    "direccion": null,
    "horario_atencion": null,
    "portal_web": null
  },
  "ficha_oficial_url": "https://municipalidadentusmanos.gob.do/junta-municipal/junta-de-distrito-municipal-el-limon/",
  "coordenadas": null,
  "ultima_actualizacion": "2026-08-12T11:00:00Z"
}
```

---

### 4.4 Respuestas de Error Estandarizadas

Todas las respuestas de error cumplen el formato nativo de `WP_Error` serializado por la REST API:
```json
{
  "code": "<codigo_error_tecnico>",
  "message": "<mensaje_legible_para_el_consumidor>",
  "data": {
    "status": <codigo_http>
  }
}
```

| Código HTTP | `code` | `message` | Condición de disparo |
| --- | --- | --- | --- |
| **400 Bad Request** | `rest_invalid_param` | "El parámetro 'per_page' debe estar entre 1 y 100." | Parámetro con tipo de dato inválido o fuera de rango permitido. |
| **400 Bad Request** | `rest_invalid_tipo` | "El tipo de entidad solicitado es inválido. Valores admitidos: 'ayuntamiento', 'junta_distrito_municipal'." | Filtro `tipo` con valor no reconocido. |
| **401 Unauthorized** | `rest_missing_token` | "Cabecera de autenticación requerida. Proporcione 'Authorization: Bearer <token>'." | Petición sin credencial de API. |
| **401 Unauthorized** | `rest_invalid_token` | "Credencial de autenticación inválida o revocada." | Token suministrado no coincide con el configurado. |
| **403 Forbidden** | `rest_forbidden_context` | "No posee autorización de lectura para el recurso solicitado." | Credencial válida pero alcance restringido o IP bloqueada. |
| **404 Not Found** | `rest_entity_not_found` | "No existe ninguna entidad pública con el identificador suministrado." | ID no existe, post no es entidad municipal o está en estado `draft`/`trash`. |
| **500 Internal Error**| `rest_server_error` | "Ocurrió un error inesperado al procesar la solicitud. Contacte al administrador." | Falla no recuperable de servidor (sin exponer trazas de SQL ni rutas de archivos). |

---

## 5. Estrategia de Autenticación y Seguridad

### 5.1 Mecanismo de autenticación elegido: API Token M2M
[Seguro] Tras evaluar Application Passwords frente a API Tokens dedicados, se selecciona **Token de Servicio M2M (Machine-to-Machine)**:
1. El token se define en el entorno mediante la constante en `wp-config.php`:
   ```php
   define('METM_API_DIRECTORIO_TOKEN', 'metm_live_sec_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
   ```
2. El consumidor LMD transmite el token en cada petición en una de dos cabeceras estándar (inspeccionadas en este orden de precedencia):
   - `Authorization: Bearer <token>`
   - `X-API-Key: <token>`
3. El validador en `class-security.php` ejecuta:
   - Extracción de la cabecera.
   - Verificación de existencia del token configurado en el servidor. Si no está definido en `wp-config.php` ni en `wp_options`, se aborta con error 500 informando al log del servidor que el servicio carece de secreto maestro.
   - Comparación en tiempo constante usando `hash_equals(METM_API_DIRECTORIO_TOKEN, $token_recibido)`. Esto mitiga de forma determinista ataques de temporización (*timing attacks*).
4. El token confiere **exclusivamente permisos de lectura** sobre el namespace `municipalidades/v1`. No confiere sesión de usuario en WordPress ni capacidades administrativas en el backoffice de METM.

### 5.2 Autorización y restricción de métodos HTTP
- Todas las rutas están registradas exclusivamente con `methods => WP_REST_Server::READABLE` (`GET`).
- Las peticiones con métodos `POST`, `PUT`, `DELETE` o `PATCH` son interceptadas por el servidor REST de WordPress y rechazadas con `405 Method Not Allowed`.

### 5.3 Validación y saneamiento de entradas
- Todos los parámetros query se declaran formalmente en el arreglo `args` del endpoint con:
  - `sanitize_callback`: `absint`, `sanitize_text_field`, `sanitize_key`.
  - `validate_callback`: validación de rangos numéricos y enumerados permitidos.
- Búsqueda insensible a mayúsculas y acentos:
  - Se utiliza `remove_accents()` y `sanitize_text_field()` para el término entrante.
  - La consulta SQL subyacente en WordPress utiliza collations estándar (`utf8mb4_unicode_ci` / `utf8mb4_general_ci`), las cuales son por definición *Case-Insensitive* y *Accent-Insensitive* (CI/AI). Se garantiza paridad estricta en las coincidencias de nombres con o sin tilde (ej. "Baní" vs "Bani").

### 5.4 Gestión de secretos
- Prohibido versionar tokens en Git o incluirlos en documentación pública o repositorios abiertos.
- Las credenciales se entregan al equipo de LMD por canal seguro independiente (H6).

---

## 6. Estrategia de Datos, Relaciones y Frescura de Caché

### 6.1 Mapeo de relaciones territoriales y entidades
```mermaid
flowchart TD
    subgraph Taxonomias [Taxonomías Territoriales Oficiales]
        Provincia["Taxonomía: provincia<br>(31 Provincias + Distrito Nacional)"]
        Municipio["Taxonomía: municipio<br>(Municipios Oficiales)"]
        DistritoMunicipal["Taxonomía: distrito-municipal<br>(Distritos Municipales)"]
    end

    subgraph Entidades [Custom Post Types]
        AytoPost["CPT: ayuntamiento<br>(Ayuntamientos Cabecera)"]
        JMPost["CPT: junta-municipal<br>(Juntas de Distrito)"]
        AutoridadPost["CPT: autoridad<br>(Alcalde / Director)"]
    end

    AytoPost -->|Asociado a término| Provincia
    AytoPost -->|Asociado a término| Municipio
    AytoPost -.->|distrito_municipal = null| DistritoMunicipal
    AytoPost -->|ACF meta: autoridad| AutoridadPost

    JMPost -->|Asociado a término| Provincia
    JMPost -->|Asociado a término| Municipio
    JMPost -->|Asociado a término| DistritoMunicipal
    JMPost -->|ACF meta: autoridad| AutoridadPost
```

1. **Ayuntamientos (`ayuntamiento`):**
   - Término de `provincia` $\rightarrow$ objeto `{ id, nombre }`.
   - Término de `municipio` $\rightarrow$ objeto `{ id, nombre }`.
   - `distrito_municipal` $\rightarrow$ siempre `null`.
2. **Juntas Municipales (`junta-municipal`):**
   - Término de `provincia` $\rightarrow$ objeto `{ id, nombre }`.
   - Término de `municipio` $\rightarrow$ objeto `{ id, nombre }` del municipio cabecera al que pertenece.
   - Término de `distrito-municipal` $\rightarrow$ objeto `{ id, nombre }` de su distrito municipal.
3. **Autoridades (`autoridad`):**
   - Obtenida mediante el metadato ACF `autoridad` en el post de la entidad.
   - Si existe: `nombre = get_the_title($autoridad_id)`.
   - `cargo`: Si la entidad es `ayuntamiento`, `"Alcalde"` o `"Alcaldesa"` según configuración; si es `junta-municipal`, `"Director Distrital"` o `"Directora Distrital"`. Si no existe relación, `autoridad = null`.
4. **Coordenadas geográficas (H7):**
   - Obtenidas del campo ACF `localizacion` (`lat`, `lng`).
   - Si `lat` y `lng` son numéricos y válidos: `{ "latitud": (float)$lat, "longitud": (float)$lng }`.
   - Si no existen o son cadenas vacías: `coordenadas = null`. Cero geocodificación automática.
5. **Contactos institucionales:**
   - Obtenidos del repeater ACF `informacion_de_contacto` (ayuntamientos) o `informacion_de_contacto_jm` (juntas) y metadatos complementarios (`enlace_portal`).
   - Se toma el primer registro institucional principal verificado. Campos vacíos devuelven `null`.
6. **URL oficial de ficha en METM:**
   - Obtenida mediante `get_permalink($entity_id)`. Diferenciada del portal web externo municipal.
7. **Fecha de última modificación:**
   - `get_post_modified_time('c', true, $post)` devolviendo fecha ISO 8601 UTC basada en `post_modified_gmt`.

### 6.2 Estrategia de Caché y Garantía de Frescura (Máximo 5 Minutos)
[Seguro] Criterio H5: ante cualquier cambio publicado o retiro de una entidad, la API debe reflejarlo en un máximo de 5 minutos (300 segundos).

1. **Capa de Transients de WordPress:**
   - Las respuestas JSON procesadas se almacenan en la tabla de transients de WordPress con clave prefijada y hash de parámetros:
     - Catálogo de provincias: `metm_api_cache_provincias` (TTL: 300 segundos).
     - Lista filtrada: `metm_api_cache_entidades_<md5_query_hash>` (TTL: 300 segundos).
     - Detalle de entidad: `metm_api_cache_entidad_<post_id>` (TTL: 300 segundos).
2. **Invalidación Reactiva Inmediata (Event-Driven):**
   - Para no esperar pasivamente a que expiren los 300 segundos cuando un editor publica un cambio, `class-cache-manager.php` escucha los hooks del ciclo de vida editorial:
     - `save_post_ayuntamiento`
     - `save_post_junta-municipal`
     - `save_post_autoridad`
     - `transition_post_status` (publicar $\rightarrow$ borrador, papelera, etc.)
     - `edited_provincia`, `edited_municipio`, `edited_distrito-municipal`
   - Al dispararse cualquiera de estos eventos, se borra el transient individual de la entidad y se incrementa una versión global de caché (`metm_api_cache_version`), invalidando en $O(1)$ todas las colecciones cacheadas.
   - **Resultado:** La frescura ante eventos editoriales es prácticamente instantánea (< 1 segundo), y en caso de escrituras directas externas en base de datos, el TTL estricto de 300 segundos garantiza el cumplimiento del límite de 5 minutos establecido en la spec.

---

## 7. Plan de Implementación y Asignación de Responsabilidades

El plan de implementación se desglosa en tareas atómicas, secuenciadas y asignadas con exclusividad de roles conforme a las reglas del equipo:

```mermaid
flowchart LR
    subgraph Backend ["backend-dev (Tareas 1 a 6)"]
        T1["T1: Estructura y Bootstrap del Plugin"] --> T2["T2: Middleware de Seguridad M2M"]
        T2 --> T3["T3: Fallback Schema CPT/Taxonomías"]
        T3 --> T4["T4: Servicio y Controlador de Provincias"]
        T4 --> T5["T5: Servicio y Controlador de Entidades"]
        T5 --> T6["T6: Cache Manager (300s + Invalidación)"]
    end

    subgraph Frontend ["frontend-dev (Tarea 7)"]
        T7["T7: Verificación de No-Afectación UI"]
    end

    subgraph QA ["qa-engineer (Tareas 8 a 11)"]
        T6 --> T8["T8: Pruebas Unitarias y de Integración"]
        T7 --> T8
        T8 --> T9["T9: Validación de las 32 Provincias"]
        T9 --> T10["T10: Validación de Cambio de Tema y Acentos"]
        T10 --> T11["T11: Guía Editorial y Doc Técnica (H6)"]
    end
```

### Bloque A: Backend & Infraestructura (Asignado a: `backend-dev`)

- [ ] **Tarea 1: Estructura del plugin e inicialización segura (`backend-dev`)**
  - Crear el directorio `wp-content/plugins/metm-api-directorio/` y el archivo principal `metm-api-directorio.php` con cabeceras estándar de WordPress.
  - Implementar `class-plugin.php` para registrar hooks en `rest_api_init`.
  - Definir constantes operativas (`METM_API_DIRECTORIO_VERSION`, `METM_API_DIRECTORIO_PATH`).

- [ ] **Tarea 2: Capa de Seguridad y Autenticación M2M (`backend-dev`)**
  - Implementar `includes/class-security.php`.
  - Configurar extracción de token desde cabeceras `Authorization: Bearer` o `X-API-Key`.
  - Comparación en tiempo constante con `hash_equals()` contra `METM_API_DIRECTORIO_TOKEN`.
  - Implementar respuestas HTTP 401 y 403 con esquema de error JSON estructurado.

- [ ] **Tarea 3: Registro defensivo de entidades y taxonomías (`backend-dev`)**
  - Implementar `includes/class-fallback-schema.php`.
  - En hook `init` (prioridad 20), verificar `post_type_exists('ayuntamiento')`, `post_type_exists('junta-municipal')`, `post_type_exists('autoridad')` y taxonomías `provincia`, `municipio`, `distrito-municipal`. Si no estuvieran registrados (ej. ante cambio de tema), registrarlos condicionalmente para garantizar continuidad del servicio.

- [ ] **Tarea 4: Servicio y Endpoint de Provincias (`backend-dev`)**
  - Implementar `includes/services/class-territorio-service.php` y `includes/dto/class-provincia-dto.php`.
  - Implementar `includes/controllers/class-rest-provincias-controller.php`.
  - Registrar ruta `GET /wp-json/municipalidades/v1/provincias` retornando las 32 demarcaciones territoriales con `hide_empty => false`.

- [ ] **Tarea 5: Servicio y Endpoints de Entidades (`backend-dev`)**
  - Implementar `includes/services/class-entidad-service.php` y `includes/dto/class-entidad-dto.php`.
  - Implementar `includes/controllers/class-rest-entidades-controller.php`.
  - Registrar ruta `GET /wp-json/municipalidades/v1/entidades` con soporte de filtros (`provincia_id`, `tipo`, `search`, `page`, `per_page`, `orderby`, `order`), headers de paginación y esquema de nulabilidad estricta.
  - Registrar ruta `GET /wp-json/municipalidades/v1/entidades/{id}` con respuesta individual detallada y manejo de 404 para entidades inexistentes o no publicadas.

- [ ] **Tarea 6: Gestor de Caché y Frescura de 5 minutos (`backend-dev`)**
  - Implementar `includes/class-cache-manager.php`.
  - Almacenar respuestas en transients de WordPress con TTL de 300 segundos.
  - Conectar hooks de invalidación en `save_post`, `transition_post_status` y `edited_term` para purgar caché ante modificaciones editoriales.

---

### Bloque B: Interfaz y Accesibilidad (Asignado a: `frontend-dev`)

- [x] **Tarea 7: Verificación de No-Afectación de Frontend (`frontend-dev`)**
  - [Seguro] Esta feature corresponde exclusivamente a un servicio de API REST M2M para consumo externo por LMD y no posee componentes visuales en METM.
  - Documentar explícitamente en el checklist de entrega que no hay componentes HTML, plantillas ni estilos afectados en el tema, garantizando que el diseño y la accesibilidad WCAG 2.1 AA del sitio público no sufren alteración.

---

### Bloque C: Pruebas, Calidad y Documentación (Asignado a: `qa-engineer`)

- [ ] **Tarea 8: Suite de Pruebas Unitarias y de Integración (`qa-engineer`)**
  - Configurar tests en `tests/` con casos para:
    - Autenticación: petición sin token (401), token inválido (401), token válido (200).
    - Métodos prohibidos: llamadas POST/PUT/DELETE deben retornar 405.
    - Manejo de errores 400 (per_page > 100, page < 1, tipo inválido) y 404 (ID inexistente o borrador).

- [ ] **Tarea 9: Verificación de Integridad Territorial y Nulabilidad (`qa-engineer`)**
  - Verificar que `GET /provincias` entregue exactamente 32 demarcaciones únicas sin duplicados.
  - Verificar los 3 casos mínimos obligatorios con datos reales autorizados:
    1. Un ayuntamiento cabecera completo.
    2. Una junta de distrito municipal con sus tres niveles territoriales (provincia, municipio, distrito).
    3. Una entidad con contactos o coordenadas faltantes, certificando que los campos ausentes retornen `null` y nunca cadenas vacías o datos ficticios.

- [ ] **Tarea 10: Pruebas de Normalización de Búsqueda y Continuidad (`qa-engineer`)**
  - Ejecutar búsquedas con variaciones de acentos y mayúsculas (ej. "Bonao" vs "bonao", "Baní" vs "Bani") y certificar igualdad de conjuntos de resultados.
  - Ejecutar recorrido completo de paginación para verificar totalizadores y ausencia de duplicados u omisiones.
  - Simular el cambio de tema de WordPress (activando temporalmente un tema estándar) y verificar que las 3 rutas REST y la consulta de entidades se mantengan 100% operativas.

- [ ] **Tarea 11: Documentación Técnica, Ejemplos cURL y Guía Editorial (`qa-engineer`)**
  - Redactar `wp-content/plugins/metm-api-directorio/README.md` con especificación de URLs, cabeceras, ejemplos de peticiones cURL y respuestas JSON.
  - Crear la Guía de Validación Editorial para el dueño de producto detallando qué registros comparar con la fuente oficial de METM y cómo certificar coordenadas y contactos sin alterar datos.

---

## 8. Riesgos y Consecuencias

### 8.1 Impactos Técnicos Positivos
- **Desacoplamiento institucional:** El equipo de desarrollo del tema METM puede evolucionar el diseño o cambiar componentes visuales sin riesgo alguno de romper la integración de LMD.
- **Rendimiento predecible:** El uso de transients con TTL de 300 segundos reduce la carga sobre la base de datos MySQL en un estimado de más del 90% para consultas frecuentes de provincias y listados.
- **Seguridad perimetral:** Al desacoplar la autenticación del rol de administrador de WordPress, se elimina cualquier riesgo de escalada de privilegios o mutación no autorizada desde la API.
- **Integridad de datos para LMD:** La política estricta de nulabilidad garantiza que LMD no presente en su formulario información engañosa o desactualizada.

### 8.2 Impactos Técnicos Negativos y Mitigaciones
- **Riesgo:** [Probable] Si un editor crea una nueva junta municipal en WordPress y olvida asociarla a su término de `municipio` o `provincia`, la respuesta JSON presentará `provincia: null` o `municipio: null`.
  - *Mitigación:* Se implementa en la API una detección de relaciones faltantes que no completa datos arbitrariamente, registrando una advertencia en el log de depuración de METM para subsanación editorial inmediata.
- **Riesgo:** [Probable] Consumo intensivo por parte del formulario de LMD que pudiera degradar el rendimiento del servidor compartido si concurren cientos de usuarios simultáneos.
  - *Mitigación:* La caché de 300 segundos absorbe el tráfico repetitivo. Adicionalmente, se recomienda en la documentación de entrega que LMD implemente en su propio formulario una caché local cliente (sessionStorage o transient local de 5 minutos).
- **Riesgo:** [Especulando] Falta de sincronización de coordenadas si los campos ACF existentes fueron guardados en formatos de texto libre en versiones históricas.
  - *Mitigación:* `class-entidad-service.php` valida estrictamente que la latitud esté en el rango $[-90, 90]$ y la longitud en $[-180, 180]$; de no cumplir el formato flotante numérico válido, se retorna `null` de forma segura.

---

ADR listo para aprobación del dueño.

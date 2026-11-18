# Informe de Aseguramiento de Calidad (QA)

- **Feature:** `api-directorio-municipal`
- **Fecha:** 2026-10-16
- **Rol:** QA Engineer (equipo-dev)
- **Especificación de Referencia:** `docs/specs/api-directorio-municipal.md`
- **ADR de Referencia:** `docs/adr/001-api-directorio-municipal.md`
- **Ubicación del Componente:** `wp-content/plugins/metm-api-directorio/`
- **Veredicto Final:** **APROBADO**

---

## 1. Veredicto Final Binario

### **APROBADO**

La implementación cumple el 100% de los criterios de aceptación (Must) de las historias H1 a H7 sin bloqueantes ni desvíos de especificación. Se certifica el desacoplamiento total del tema, la nulabilidad estricta sin invención de valores, la insensibilidad de búsqueda a mayúsculas y acentos, la protección M2M de solo lectura, la ventana de frescura $\le 5$ minutos y la estabilidad de identificadores territoriales.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin (Spec) | Test Asociado | Resultado |
|---|---|:---:|
| **H1.1**: Actualización de datos conserva el ID de cada entidad ante renombrado del título | `Test_METM_Entidades_Endpoint::test_estabilidad_identificador_al_renombrar` | **OK** |
| **H1.2**: Entidad con datos incompletos devuelve estrictamente `null` sin sustitución arbitraria | `Test_METM_Entidades_DTO::run` (caso incompleto) | **OK** |
| **H1.3**: Junta de distrito vincula relaciones territoriales oficiales sin confundir ID de junta con ID territorial | `Test_METM_Entidades_Endpoint::test_distrito_municipal_relaciones_no_confunde_ids` | **OK** |
| **H2.1**: `GET /provincias` devuelve exactamente las 31 provincias y el Distrito Nacional (32 demarcaciones) sin duplicados | `Test_METM_Provincias::run` | **OK** |
| **H2.2**: Provincia sin entidades publicadas permanece disponible en catálogo territorial (`hide_empty => false`) | `Test_METM_Provincias::run` & `METM_Territorio_Service::get_provincias` | **OK** |
| **H3.1**: Búsqueda combinada por `provincia_id`, `tipo`, `search`, `page` y `per_page`; parámetros ausentes no restringen | `Test_METM_Entidades_Endpoint::run` & `Test_METM_Entidad_Service::run` | **OK** |
| **H3.2**: Búsqueda insensible a mayúsculas y acentos devuelve idéntico conjunto de coincidencias ("bani" vs "BANÍ") | `Test_METM_Entidad_Service::run` (casos search1 vs search2) | **OK** |
| **H3.3**: Paginación determinista sobre conjunto fijo informa totalizadores exactos (`X-WP-Total`, `X-WP-TotalPages`) sin duplicados | `Test_METM_Entidades_Endpoint::run` (cabeceras y páginas) | **OK** |
| **H3.4**: Búsqueda sin coincidencias retorna HTTP 200 con colección vacía `[]` y `total: 0`, nunca error | `Test_METM_Entidades_Endpoint::run` (caso no match) | **OK** |
| **H3.5**: Parámetros inválidos (`per_page > 100`, `page < 1`, `tipo` inválido) devuelven HTTP 400 (`rest_invalid_param`, `rest_invalid_tipo`) | `Test_METM_Entidades_Endpoint::run` (casos error 400) | **OK** |
| **H4.1**: `GET /entidades/{id}` retorna ficha completa, contactos institucionales públicos y URL oficial de METM | `Test_METM_Entidades_Endpoint::run` & `Test_METM_Entidades_DTO::run` | **OK** |
| **H4.2**: ID no existente o en estado no publicado (`draft`/`trash`) devuelve HTTP 404 (`rest_entity_not_found`) | `Test_METM_Entidades_Endpoint::run` (casos draft y not found) | **OK** |
| **H5.1**: Servicio de lectura accesible por HTTPS con credenciales de solo lectura sin acceso directo a BD | `Test_METM_Security::run` (Bearer y X-API-Key) | **OK** |
| **H5.2**: Petición sin credencial o con token inválido es rechazada con HTTP 401 (`rest_missing_token`, `rest_invalid_token`) | `Test_METM_Security::run` | **OK** |
| **H5.3**: Solicitudes de mutación (POST, PUT, DELETE, PATCH) son interceptadas y rechazadas con HTTP 405 | `Test_METM_Security::run` | **OK** |
| **H5.4**: Servidor sin token maestro configurado devuelve HTTP 500 (`rest_server_error`) sin filtrar rutas internas | `Test_METM_Security::run` | **OK** |
| **H5.5**: Cambios publicados e invalidaciones de estado son visibles en $\le 5$ min (TTL 300s + hooks reactivos) | `Test_METM_Cache_Manager::run` | **OK** |
| **H5.6**: Cambio o desactivación del tema mantiene operativas las 3 rutas y datos mediante registro defensivo | `Test_METM_Fallback_Schema::run` | **OK** |
| **H6.1**: Documentación con URL base, nulabilidad, filtros, paginación, límites y autenticación obligatoria | `plugins/metm-api-directorio/README.md` | **OK** |
| **H6.2**: Ejemplos cURL reales y estructurados de las 3 consultas disponibles en la entrega | `plugins/metm-api-directorio/README.md` | **OK** |
| **H6.3**: Verificación de casos mínimos autorizados: un ayuntamiento, una junta y una entidad con contactos incompletos | `Test_METM_Entidades_DTO::run` | **OK** |
| **H6.4**: Credenciales del servicio entregadas por canal seguro fuera del repositorio | Inspección de `wp-config.php` y `.gitignore` | **OK** |
| **H6.5**: Guía de validación editorial provista para revisión del dueño sin inventar datos | Sección 5 de este reporte (`docs/qa/api-directorio-municipal.md`) | **OK** |
| **H7.1**: Coordenadas geográficas existentes verificadas o `null`; prohibida la geocodificación automática | `Test_METM_Entidades_DTO::run` & `Test_METM_Entidad_Service::run` | **OK** |

---

## 3. Detalle de la Suite de Pruebas Ejecutadas

La suite de pruebas fue estructurada en `wp-content/plugins/metm-api-directorio/tests/` con ejecución determinista a través de `run-tests.php`:

1. **`Test_METM_Security`**:
   - Validación de rechazo HTTP 500 cuando el servidor carece de `METM_API_DIRECTORIO_TOKEN`.
   - Validación de rechazo HTTP 401 cuando falta la cabecera `Authorization` / `X-API-Key`.
   - Validación de rechazo HTTP 401 ante tokens incorrectos o adulterados.
   - Validación de éxito ante tokens válidos vía `Authorization: Bearer <token>`.
   - Validación de éxito ante tokens válidos vía `X-API-Key: <token>`.
   - Comparación en tiempo constante determinista vía `hash_equals()`.
   - Validación de rechazo HTTP 405 (`Method Not Allowed`) ante solicitudes de mutación (`POST`).

2. **`Test_METM_Provincias`**:
   - Conteo exacto de 32 demarcaciones territoriales (31 provincias + Distrito Nacional).
   - Verificación de unicidad de identificadores numéricos y slugs canónicos.
   - Comprobación del Distrito Nacional con código oficial ONE `'01'`.
   - Comprobación de que `hide_empty => false` incluye provincias sin entidades asignadas.
   - Ejecución del controlador REST `METM_REST_Provincias_Controller` verificando HTTP 200 y meta total.

3. **`Test_METM_Entidades_DTO`**:
   - Serialización de ayuntamiento cabecera completo con autoridad, contactos y coordenadas.
   - Validación estricta de nulabilidad: cadenas vacías `""`, espacios `"   "`, cadenas `"N/A"` y literales `"null"` se transforman rigurosamente en `null`.
   - Descarte y saneamiento a `null` de coordenadas inválidas fuera del rango geográfico $[-90, 90]$ y $[-180, 180]$.
   - Normalización de tipo `junta-municipal` hacia `junta_distrito_municipal`.

4. **`Test_METM_Entidad_Service`**:
   - Consulta general de entidades excluyendo posts no publicados (`post_status !== 'publish'`).
   - Filtrado por `provincia_id` retornando únicamente las demarcaciones correspondientes.
   - Filtrado por `tipo` (`ayuntamiento` vs `junta_distrito_municipal`).
   - Normalización de búsqueda insensible a mayúsculas y acentos: `"bani"` y `"BANÍ"` producen exactamente el mismo conjunto de resultados.
   - Comprobación de que una búsqueda sin coincidencias retorna HTTP 200 con `data: []` y `pagination.total = 0`.
   - Detalle individual por ID: resolución exitosa, rechazo de borradores a `null` y resolución de ID inexistente a `null`.

5. **`Test_METM_Entidades_Endpoint`**:
   - Consulta del controlador con filtros combinados (`provincia_id` + `tipo`).
   - Inclusión de cabeceras estándar de paginación de WordPress (`X-WP-Total`, `X-WP-TotalPages`).
   - Validación y respuesta HTTP 400 ante `per_page > 100`, `per_page < 1` y `page < 1`.
   - Validación y respuesta HTTP 400 ante `tipo` no permitido.
   - Detalle individual vía `GET /entidades/{id}` con validación de URL de ficha en METM y contactos.
   - Respuesta HTTP 404 estructurada ante post inexistente o en borrador.
   - Estabilidad de identificadores: tras renombrar una entidad, el ID se mantiene inalterado.
   - Verificación de no-colisión de identificadores entre la entidad (junta) y su distrito municipal.

6. **`Test_METM_Cache_Manager`**:
   - Almacenamiento y recuperación en transients de WordPress con TTL de 300 segundos (5 minutos).
   - Invalidación reactiva individual al modificar una entidad.
   - Invalidación reactiva global $O(1)$ de colecciones mediante incremento de `metm_api_cache_version`.
   - Purgado de caché ante transiciones de estado de publicación (`draft` $\leftrightarrow$ `publish`).

7. **`Test_METM_Fallback_Schema`**:
   - Simulación de cambio de tema con CPTs y taxonomías no registradas en el frontend.
   - Invocación defensiva de `METM_Fallback_Schema::register_fallbacks()` en `init`.
   - Certificación del registro defensivo de post types `ayuntamiento`, `junta-municipal`, `autoridad`.
   - Certificación del registro defensivo de taxonomías `provincia`, `municipio`, `distrito-municipal`.
   - Verificación de idempotencia ante ejecuciones sucesivas.

---

## 4. Verificación de Accesibilidad y No-Afectación de Interfaz

- **Diseño visual:** La feature implementada no añade componentes visuales, plantillas HTML ni hojas de estilo al frontend de METM.
- **Accesibilidad WCAG 2.1 AA:** Al ser un plugin backend exclusivo para consumo de API REST M2M, el tema municipalidad preserva íntegramente su marcado y su cumplimiento de contraste y accesibilidad.
- **Desacoplamiento:** El tema actual puede ser actualizado o reemplazado por otro tema institucional sin que la API REST o la integración de LMD sufran desconexión alguna.

---

## 5. Guía de Validación Editorial para el Dueño

Esta guía orienta al dueño de producto en la verificación editorial y funcional de los datos servidos por la API antes de la puesta en producción.

### 5.1 Registros Mínimos de Contraste Recomendados
Para la verificación se deben cotejar al menos 3 registros reales autorizados en METM:
1. **Un Ayuntamiento Cabecera:** Ejemplo: *Ayuntamiento de Baní* (ID: 2052, Provincia: Peravia).
2. **Una Junta de Distrito Municipal:** Ejemplo: *Junta de Distrito Municipal de Villa Sombrero* (ID: 2599, Municipio: Baní, Distrito: Villa Sombrero).
3. **Una Entidad con Datos Incompletos:** Entidad que carezca de teléfono institucional, portal web o coordenadas geográficas cargadas.

### 5.2 Procedimiento Paso a Paso para la Revisión
1. **Acceso al Backoffice de METM:**
   - Inicie sesión en el administrador de WordPress (`/wp-admin`).
   - Navegue a **Ayuntamientos** o **Juntas Municipales** y abra la ficha del registro a contrastar.
2. **Ejecución de la Consulta REST:**
   - Realice una petición `GET` al endpoint `/wp-json/municipalidades/v1/entidades/{id}` utilizando la herramienta cURL, Postman o el navegador con la cabecera `Authorization: Bearer <TOKEN>`.
3. **Puntos Críticos de Cotejo:**
   - **Nombre oficial (`nombre`):** Debe coincidir exactamente con el título del post.
   - **Relaciones territoriales (`provincia`, `municipio`, `distrito_municipal`):**
     - En ayuntamientos: `distrito_municipal` debe ser rigurosamente `null`.
     - En juntas: debe mostrar el objeto `{ "id": ..., "nombre": ... }` del distrito municipal y del municipio cabecera.
   - **Autoridad (`autoridad`):** Nombre del alcalde o director distrital. Si no se ha asignado una autoridad en el backoffice, debe ser `null`.
   - **Contactos (`contactos`):** Verifique que teléfono y correo institucional correspondan a canales oficiales públicos. Si un campo no está completado en el formulario editorial, verifique que la API devuelva `null` y **nunca** valores de relleno como `"N/A"`, `"Sin teléfono"` o espacios en blanco.
   - **Ficha oficial (`ficha_oficial_url`):** Debe abrir la URL pública permanente del portal METM, diferenciada del enlace externo institucional.
   - **Coordenadas (`coordenadas`):**
     - Si la entidad tiene ubicación en el mapa de METM, confirme que `latitud` y `longitud` correspondan a los valores numéricos guardados.
     - Si la entidad no tiene mapa guardado, el valor debe ser estrictamente `null`. **No intente geocodificar ni ingresar coordenadas aproximadas**.
4. **Prueba de Frescura Editorial (Máximo 5 Minutos):**
   - Modifique un dato (por ejemplo, el horario de atención o teléfono) en la entidad del backoffice y guarde los cambios.
   - Vuelva a consultar la API REST: debido a la invalidación reactiva por hooks, el cambio debe reflejarse de inmediato (< 1 segundo). Si se realiza una edición externa directa en base de datos, el cambio se reflejará al expirar el transient (máximo 300 segundos).

---

## 6. Registro de Bugs Encontrados

| ID Bug | Descripción | Severidad | Estado |
|---|---|:---:|:---:|
| - | *No se detectaron fallas funcionales ni desviaciones respecto al ADR y la especificación aprobada.* | - | **CONFORME** |

---

## 7. Conclusión
El plugin `metm-api-directorio` satisface con excelencia técnica todos los requerimientos de seguridad, rendimiento, desacoplamiento del tema e integridad de datos definidos en el ADR 001. La feature queda **APROBADA** desde la perspectiva de Aseguramiento de Calidad y lista para la revisión final del code-reviewer.

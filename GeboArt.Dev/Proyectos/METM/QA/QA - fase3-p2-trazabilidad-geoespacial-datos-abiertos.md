---
tags: [METM, qa]
fecha: 2026-11-23
tipo: reporte-qa
fase: FASE 3 - P2 Trazabilidad Geoespacial y Datos Abiertos
feature: METM-007
veredicto: APROBADO
---

# QA - FASE 3: P2 Trazabilidad Geoespacial y Datos Abiertos (METM-007)

Proyecto: [[METM]]
Documento de Referencia: `Specs/Spec - remediacion-funcional.md`
Entorno de Ejecución: PHP CLI 8.2+ / WordPress Theme Test Suite

---

## 1. Alcance de la Certificación
Validación integral e independiente de los criterios de aceptación Gherkin y casos límite de la FASE 3 (P2 Trazabilidad Geoespacial y Datos Abiertos):
- **METM-007 (Validación y Helpers Geoespaciales WGS84)**: Verificación de `metm_validate_coordinates()` (perímetro República Dominicana: 17.3°N a 20.1°N, -72.2°W a -68.2°W) y `metm_get_google_maps_url()` con sanitización `esc_url()`.
- **Soporte Geoespacial en Plantillas de Obras**: Extracción, validación perimetral y renderizado de enlaces seguros hacia Google Maps o fallbacks elegantes ("Ubicación pendiente", "Sin mapa") en `block_obras_infraestructura.php`, `block_infraestructura_peatonal.php` y `block_ppm.php`.
- **Endpoint REST de Datos Abiertos y GeoJSON**: Controladores `METM_REST_Obras_Controller`, servicios `METM_Obra_Service` y DTO `METM_Obra_DTO` para `/wp-json/metm/v1/obras` y `/wp-json/municipalidades/v1/obras` bajo estándares NORTIC A3 y RFC 7946 (GeoJSON FeatureCollection con coordenadas `[lng, lat]`).

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| **METM-007 (Escenario 1)**: `metm_validate_coordinates()` valida coordenadas WGS84 dentro del perímetro terrestre y marítimo oficial de RD (17.3 a 20.1 N, -72.2 a -68.2 W). | `Test_METM_Fase3_Geolocalizacion::test_validate_coordinates`<br>`Test_METM_FASE3_QA_Edge_Cases::test_geo_boundary_limits_and_type_coercion` | **OK** |
| **METM-007 (Escenario 2)**: `metm_validate_coordinates()` descarta limpiamente nulos, cadenas vacías, no numéricos, coordenadas 0,0 y puntos fuera de RD. | `Test_METM_Fase3_Geolocalizacion::test_validate_coordinates`<br>`Test_METM_FASE3_QA_Edge_Cases::test_geo_boundary_limits_and_type_coercion` | **OK** |
| **METM-007 (Escenario 3)**: `metm_get_google_maps_url()` genera URLs HTTPS válidas a Google Maps, codifica etiquetas con sanitización XSS y retorna `null` ante coordenadas inválidas. | `Test_METM_Fase3_Geolocalizacion::test_get_google_maps_url`<br>`Test_METM_FASE3_QA_Edge_Cases::test_maps_url_security_and_xss_proofing` | **OK** |
| **METM-007 (Escenario 4)**: En plantillas `block_obras_infraestructura.php`, `block_infraestructura_peatonal.php` y `block_ppm.php` se extraen las coordenadas, renderizando botón a mapa o fallback elegante sin romper maquetación. | `Test_METM_FASE3_QA_Edge_Cases::test_templates_geo_markup_and_fallbacks` | **OK** |
| **METM-007 (Escenario 5)**: `METM_Obra_DTO` serializa correctamente a formato estructurado JSON (NORTIC A3) y GeoJSON RFC 7946 con coordenadas en formato `[longitud, latitud]`. | `Test_METM_Fase3_Geolocalizacion::test_obra_dto_serialization`<br>`Test_METM_FASE3_QA_Edge_Cases::test_geojson_rfc7946_compliance` | **OK** |
| **METM-007 (Escenario 6)**: `METM_Obra_Service` unifica obras de infraestructura (MMF), peatonales, PPM y asfaltado admitiendo filtros por `tipo_obra`, `entidad_id` y `region_id`. | `Test_METM_Fase3_Geolocalizacion::test_obra_service_extraction`<br>`Test_METM_FASE3_QA_Edge_Cases::test_rest_endpoint_namespaces_and_filters` | **OK** |
| **METM-007 (Escenario 7)**: Endpoints REST `/wp-json/metm/v1/obras` y `/wp-json/municipalidades/v1/obras` responden con códigos 200 en JSON/GeoJSON y retornan 400 Bad Request ante tipo de obra inválido. | `Test_METM_Fase3_Geolocalizacion::test_rest_obras_controller`<br>`Test_METM_FASE3_QA_Edge_Cases::test_rest_endpoint_namespaces_and_filters` | **OK** |

---

## 3. Pruebas de Casos Borde y Resiliencia (Edge Cases)

| Caso Límite Evaluado | Comportamiento Esperado | Comportamiento Obtenido | Resultado |
|---|---|---|---|
| Latitud marginal inmediata (17.299999 N / 20.100001 N). | Rechazo inmediato retornando `false`. | Retorna `false`. | **OK** |
| Longitud marginal inmediata (-72.200001 W / -68.199999 W). | Rechazo inmediato retornando `false`. | Retorna `false`. | **OK** |
| Coordenadas invertidas (latitud como longitud y viceversa: -69.9312, 18.4861). | Rechazo inmediato por estar fuera de rango de latitud de RD. | Retorna `false`. | **OK** |
| Coerción con espacios marginales (`"  18.4861  "`, `" -69.9312 "`). | Aceptación limpia y conversión a float sin notices PHP. | Retorna `true`. | **OK** |
| Inyección XSS en etiqueta de mapa (`<script>alert("XSS")</script>`). | Codificación porcentual estricta vía `rawurlencode()` y `esc_url()`. | Etiqueta codificada `%3Cscript%3E...`, sin HTML ejecutable. | **OK** |
| Obra sin georreferenciación en exportación GeoJSON. | `geometry: null` conforme a especificación RFC 7946 Sección 3.2. | Genera Feature con `geometry: null` preservando propiedades NORTIC A3. | **OK** |
| Orden de ejes en GeoJSON RFC 7946 (`[longitud, latitud]`). | Longitud en índice 0 y latitud en índice 1 (a diferencia del orden de visualización cartográfica). | Índice 0 = Longitud (-70.1000), Índice 1 = Latitud (18.4167). | **OK** |
| Petición REST con `tipo_obra` no registrado (`?tipo_obra=aeropuerto`). | Respuesta de error WP_Error con status 400 Bad Request y mensaje explicativo. | Retorna WP_Error con código `rest_invalid_tipo_obra` y status 400. | **OK** |

---

## 4. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura y Layout**:
   - Tarjetas `.metm-tm-card` en `block_obras_infraestructura.php` y filas en `block_infraestructura_peatonal.php` y `block_ppm.php` integran el botón de Google Maps en la barra de acciones sin alterar la alineación vertical ni romper el diseño Bento/KPI.
2. **Iconografía y Semántica**:
   - Glifo FontAwesome `fa-map-marker-alt` y `fa-map-location-dot` implementados armónicamente con clases institucionales (`btn-outline-success`, `metm-tm-btn--outline`).
3. **5 Estados de Interfaz**:
   - **Estado de Carga**: Renderizado rápido en SSR sin bloqueos en peticiones externas.
   - **Estado Vacío / Fallback**: Cuando una obra no dispone de georreferenciación válida, se renderiza el badge `Ubicación pendiente` o el botón inactivo accesible `Sin mapa` con opacidad atenuada (`0.55`) y cursor deshabilitado.
   - **Estado de Éxito**: Botón interactivo con `target="_blank"` y `rel="noopener noreferrer"` con enlace seguro a Google Maps.
   - **Estado Deshabilitado**: Clase `.is-disabled` y atributo `aria-disabled` en obras sin mapa.
   - **Estado de Error**: Descarte de coordenadas inválidas previo a la renderización, previniendo links rotos o nulos.
4. **Accesibilidad WCAG 2.1 AA**:
   - Atributos `aria-label` descriptivos en botones de mapa (`"Ver ubicación de [Nombre de Obra] en Google Maps"`).

---

## 5. Reporte de Bugs Encontrados
- **Bugs Bloqueantes / Críticos**: 0
- **Bugs Menores / Regresiones**: 0
- **Observaciones**: La implementación cumple rigurosamente con los estándares NORTIC A3 y RFC 7946. Todas las suites automatizadas del tema (26/26) pasan al 100%.

---

## 6. Veredicto Final

# APROBADO

La FASE 3: P2 Trazabilidad Geoespacial y Datos Abiertos (METM-007) del proyecto [[METM]] queda formalmente **CERTIFICADA Y APROBADA** para su pase a Code Review y despliegue a producción.

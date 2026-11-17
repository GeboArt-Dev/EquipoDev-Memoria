---
tags: [municipalidad, qa]
proyecto: "[[Municipalidad]]"
feature: "Integracion-Directorio-Municipal"
fecha: 2026-11-05
estado: con-observaciones-bloqueo-upstream
dictamen: CON OBSERVACIONES (CLIENTE LMD APROBADO / UPSTREAM METM PENDIENTE DESPLIEGUE)
---

# QA - Integración del Directorio Municipal con Municipalidad en tus Manos (METM)

- **Proyecto:** [[Municipalidad]] / [[Municipalidad En Tus Manos 1]]
- **Rol:** QA Engineer (`qa-engineer`)
- **Fecha:** 2026-11-05
- **ADR de Referencia:** [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/ADR/001-integracion-directorio-municipal|ADR 001]]
- **Entorno de Prueba:** Producción Directa METM (`https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`)
- **Suite de Pruebas Ejecutada:** `liga-municipal-dominicana/tests/test-live-metm-qa.php`

---

## 1. Resumen Ejecutivo y Veredicto Final

Se ha llevado a cabo la auditoría técnica y la batería de pruebas de integración en vivo contra el servicio remoto oficial de **Municipalidad en tus Manos (METM)** utilizando el token de autenticación configurado en `wp-config.php`:
`define( 'METM_API_DIRECTORIO_TOKEN', '21efc392a5122c76cc95d0fca6ec6a3905caebd9c1051fcc2a2bee3647acfd44' );`

### Hallazgo Crítico de Integración Upstream
1. El servidor de producción `municipalidadentusmanos.gob.do` se encuentra **en línea y accesible** (Cloudflare + WordPress 6.7 + PHP 8.4.27).
2. Sin embargo, las rutas oficiales acordadas:
   - `GET https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1/provincias`
   - `GET https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1/entidades?search=Bani`
   retornan **HTTP 404 Not Found** (`{"code":"rest_no_route","message":"No se ha encontrado ninguna ruta que coincida con la URL y el método de la solicitud.","data":{"status":404}}`).
3. Tras inspeccionar el índice raíz `/wp-json/`, se comprobó que el namespace `municipalidades/v1` **no está registrado en el WordPress remoto de METM**. El equipo técnico externo aún no ha desplegado ni activado en producción el plugin/módulo proveedor de la API.
4. **Comportamiento del Tema LMD (`inc/directory-api.php`):** Operó con **100% de resiliencia y tolerancia a fallos**:
   - Captura el 404 upstream y activa inmediatamente el *Fallback Canónico Institucional* de 32 provincias dominicanas sin romper la interfaz de usuario ni generar errores PHP.
   - Las búsquedas devuelven un error controlado `WP_Error 503` con estado de servicio no disponible y enlace de cortesía al portal general de METM.
   - El sistema de caché transitoria de dos niveles (*fresh* 24h/1h y *stale* 30d/7d) y la normalización de entidades (`lmd_directory_normalize_entity`) superaron el 100% de las pruebas unitarias y de integración.

### Veredicto Final
**CON OBSERVACIONES (BLOQUEO EXTERNO POR PENDIENTE DE DESPLIEGUE EN UPSTREAM METM)**  
*El código del tema institucional de LMD está **100% APROBADO y listo**. Se requiere que el equipo técnico externo de METM active el plugin con la ruta `/wp-json/municipalidades/v1`.*

---

## 2. Telemetría de Pruebas de Red en Vivo (METM Producción)

| Endpoint Remoto Evaluado | Método | Cabeceras de Autenticación | Código HTTP | Latencia | Diagnóstico QA |
|---|---|---|---|---|---|
| `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1/provincias` | `GET` | `Authorization: Bearer <TOKEN>`<br>`X-API-Key: <TOKEN>` | **404 Not Found** | 878 ms | **FALLA UPSTREAM**: `rest_no_route`. El plugin no está activo en producción. |
| `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1/entidades?search=Bani` | `GET` | `Authorization: Bearer <TOKEN>`<br>`X-API-Key: <TOKEN>` | **404 Not Found** | 731 ms | **FALLA UPSTREAM**: `rest_no_route`. Ruta no registrada en el core REST. |
| `https://municipalidadentusmanos.gob.do/wp-json/wp/v2/provincia` | `GET` | Ninguna (Pública) | **200 OK** | 412 ms | **OK**: Infraestructura base de WordPress activa en el servidor remoto. |
| `https://municipalidadentusmanos.gob.do/wp-json/custom-proxy/v1/overmenu-search` | `GET` | Ninguna (Pública) | **200 OK** | 430 ms | **OK**: Endpoint proxy propio de METM funcional en el host. |

---

## 3. Tabla de Verificación de Criterios de Aceptación (Gherkin vs. Tests)

| Criterio Gherkin / Funcional | Test Asociado | Resultado | Detalle de Ejecución |
|---|---|---|---|
| **Conectividad remota de provincias** | `T1.1: GET /provincias` | **FALLA (Upstream)** | HTTP 404 `rest_no_route`. Falta activación remota. |
| **Conectividad remota de entidades** | `T1.2: GET /entidades?search=Bani` | **FALLA (Upstream)** | HTTP 404 `rest_no_route`. Falta activación remota. |
| **Detección del host remoto METM** | `T1.3: Host activo en wp/v2/provincia` | **OK** | Host responde HTTP 200 en 412ms. |
| **Manejo de error upstream en fetch** | `T2.1: lmd_directory_fetch_upstream()` | **OK** | Captura 404 y genera `WP_Error('lmd_directory_upstream_error', status=404)`. |
| **H1.3: Fallback canónico de provincias** | `T2.2: lmd_directory_get_provincias()` | **OK** | Retorna las 32 provincias oficiales (IDs "01" a "32") ante caída o 404 de red. |
| **H4.3: Degradación controlada de entidades** | `T2.3: lmd_directory_search_entidades()` | **OK** | Retorna HTTP 503 (`lmd_directory_unavailable`) con enlace institucional. |
| **H5.1: Caché Nivel 1 (Fresh Provincias - 24h)** | `T3.1: Fresh cache 24h` | **OK** | Reutiliza transient de 24h con `data_source="cache"`. |
| **H5.2: Caché Nivel 2 (Stale Provincias - 30d)** | `T3.2: Stale cache 30d con aviso` | **OK** | Retorna datos guardados con `data_source="stale-cache"` y banner informativo. |
| **H5.1: Caché Nivel 1 (Fresh Entidades - 1h)** | `T3.3: Fresh cache entidades 1h` | **OK** | Reutiliza transient con `data_source="cache"`. |
| **H5.2: Caché Nivel 2 (Stale Entidades - 7d)** | `T3.4: Stale cache entidades 7d` | **OK** | Retorna contingencia con aviso ámbar ante caída del proveedor. |
| **H2.1: Normalización de contrato METM** | `T4.1: Objetos anidados municipio/provincia` | **OK** | Mapea id, nombre, ayuntamiento, municipio, provincia y ficha_oficial_url. |
| **H2.1: Normalización de Juntas D.M.** | `T4.2: Variantes tipológicas` | **OK** | Clasifica `junta_distrito` con badge "Junta D.M." y resuelve campos planos. |
| **H3.3: Saneamiento estricto de URLs (.gob.do)** | `T4.3: lmd_directory_validate_gov_url()` | **OK** | Valida 6 vectores de ataque (rechaza `javascript:`, spoofing, phish y dominios no gov). |
| **H3.2: Protección ante fichas ausentes o inválidas** | `T4.4: has_ficha=false` | **OK** | URL no gov resulta en `has_ficha=false` e inhibe botones rotos en la UI. |
| **H1.1: Estabilidad de catálogo oficial** | `H1.1: 32 demarcaciones` | **OK** | Catálogo canónico inmutable con IDs oficiales verificados. |
| **H2.2: Desambiguación de homónimos territoriales** | `H2.1: Barahona y San Cristóbal` | **OK** | Coexistencia de ayuntamientos y juntas en misma demarcación sin colisiones. |
| **H3.1: Ficha oficial en municipalidadentusmanos.gob.do** | `H3.1: Ficha oficial legítima` | **OK** | Apertura segura con `rel="noopener noreferrer"`. |
| **H5.3: Aislamiento criptográfico de transientes** | `H5.3: MD5 multidimensional` | **OK** | Hashes diferenciados por `(query, provincia, page, per_page)`. |

---

## 4. Defectos y Bloqueos Identificados

### BUG-EXT-001: Rutas de la API METM (`/wp-json/municipalidades/v1`) no registradas en Producción
- **Clasificación:** Bloqueo Externo / Dependencia de Terceros.
- **Severidad:** **ALTA** (Impide el flujo de datos dinámicos en vivo desde el servidor remoto).
- **Pasos para reproducir:**
  ```bash
  curl -i -H "Authorization: Bearer 21efc392a5122c76cc95d0fca6ec6a3905caebd9c1051fcc2a2bee3647acfd44" \
          -H "X-API-Key: 21efc392a5122c76cc95d0fca6ec6a3905caebd9c1051fcc2a2bee3647acfd44" \
          "https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1/provincias"
  ```
- **Resultado Obtenido:** `HTTP/1.1 404 Not Found` (`{"code":"rest_no_route","message":"No se ha encontrado ninguna ruta que coincida con la URL y el método de la solicitud.","data":{"status":404}}`).
- **Resultado Esperado:** `HTTP/1.1 200 OK` con array JSON de provincias según el contrato acordado en el ADR 001.
- **Mitigación local en LMD:** El tema activa automáticamente su capa de contingencia institucional (`lmd_directory_get_provincias` devuelve 32 provincias y `lmd_directory_search_entidades` orienta al usuario al portal sin emitir errores fatales).

---

## 5. Recomendaciones y Acciones Requeridas

1. **Notificación al Equipo Técnico de METM:**
   Informar formalmente al equipo de *Municipalidad en tus Manos* que el subdominio o instalación de producción `https://municipalidadentusmanos.gob.do` aún no tiene activo el plugin que expone la ruta `municipalidades/v1`. Deben registrar los endpoints:
   - `register_rest_route( 'municipalidades/v1', '/provincias', ... );`
   - `register_rest_route( 'municipalidades/v1', '/entidades', ... );`
2. **Validación Inmediata tras Despliegue:**
   En cuanto METM confirme la activación del plugin, reejecutar la suite automatizada del tema:
   ```bash
   php tests/test-live-metm-qa.php
   ```
3. **Pase a Producción de LMD:**
   La implementación de la Liga Municipal Dominicana se encuentra **completada, blindada y lista** para entrar en operación. En cuanto el upstream responda, el sistema comenzará a alimentar la caché fresca de forma transparente.


---
tipo: memoria-cuenta
proyecto: Municipalidad En Tus Manos (METM)
cliente_interinstitucional: Liga Municipal Dominicana (LMD)
etapa_respira: Medir / Descubrir
fecha: 2026-11-05
estado: incidencia-activa
responsable: Director de Gestión de Cuentas (Account Lead)
tags: [metm, lmd, cuenta, integracion-m2m, acuerdos, gobernanza, incidencia-dns]
---

# Memoria de Cuenta Interinstitucional: METM — LMD
## Integración M2M del Directorio Municipal en Portada Institucional LMD

### 1. Diagnóstico del Estado de la Cuenta
[Seguro] La cuenta METM — LMD presenta un **Bloqueo Operativo Transitorio en Fase 1** debido a la no resolución de DNS público (`NXDOMAIN`) en el subdominio de homologación (`staging.municipalidadentusmanos.gob.do`), lo que impide al equipo de LMD consumir la API en Staging. El núcleo técnico de software (`metm-api-directorio` v1.0.0) se mantiene validado y listo; la resolución depende estrictamente del aprovisionamiento de infraestructura/DNS en Cloudflare.

### 2. Contexto y Criticidad Cívica
- **Nivel de Criticidad:** Máxima (Nivel 1 — Portada Institucional de LMD). La búsqueda de gobiernos locales es el punto de contacto cívico principal entre la ciudadanía dominicana y los 393 territorios municipales (158 municipios y 235 distritos municipales).
- **Expectativa de LMD:** Conectar el selector interactivo combobox de su portada (`liga-municipal-dominicana`) directamente con la base de datos canónica de METM sin mantener un catálogo local manual ni duplicar tareas editoriales.
- **Riesgo Mitigado:** Disponibilidad continua y desacoplamiento. METM garantiza servicio de solo lectura independiente del tema activo de WordPress, y LMD implementa un proxy con caché *stale-while-revalidate* para tolerar indisponibilidades de red sin degradar la portada.

### 3. Bitácora de Incidencias y Gobernanza Operativa

#### Incidencia INC-20261105-01: Registro DNS Inexistente en Cloudflare (NXDOMAIN)
- **Fecha de Detección/Reporte:** 2026-11-05 (Comunicado formal por equipo técnico LMD).
- **Criticidad:** Alta / Bloqueante de Homologación (Impide validación de Fase 1).
- **Detalle Técnico:** Solicitud HTTP a `https://staging.municipalidadentusmanos.gob.do` retorna error `NXDOMAIN` (registro DNS A/CNAME no propagado o ausente en zona DNS gestionada en Cloudflare).
- **Estado Actual:** En proceso de escalamiento a SysAdmin / Infraestructura METM (Ticket `INFRA-METM-20261105-DNS`).
- **Plan de Mitigación Transitorio:** 
  1. Aprovisionar registro DNS público o CNAME con proxy Cloudflare.
  2. Proveer IP directa con header `Host` para pruebas locales `hosts` si se requiere prueba previa a propagación global.
- **Impacto en Cronograma:** Retraso potencial de 24 horas en Fase 1 de pruebas conjuntas si no se resuelve en la ventana SLA de 4 horas.

### 4. Matriz de Acuerdos y Compromisos Técnicos (4 Puntos LMD)

| # | Requerimiento Técnico LMD | Respuesta y Compromiso Formal METM | Nivel de Certeza |
|---|---|---|:---:|
| **1** | **Vigencia de datos y frescura de caché** | METM garantiza un TTL de transient cache de 300 segundos (5 minutos) con invalidación reactiva inmediata ($O(1)$) ante eventos editoriales (`save_post`, `transition_post_status`). LMD retiene en contingencia (*stale*) hasta 7 días si el upstream no responde. | `[Seguro]` |
| **2** | **Contratos de API, paginación y autenticación M2M** | Namespace oficial `/wp-json/municipalidades/v1` con 3 endpoints (`/provincias`, `/entidades`, `/entidades/{id}`). Paginación estandarizada ($1..100$) con cabeceras `X-WP-Total` y `X-WP-TotalPages`. Autenticación obligatoria vía `Authorization: Bearer` o `X-API-Key` validada en tiempo constante (`hash_equals`). Servicio exclusivo de lectura (HTTP GET/HEAD; mutaciones devuelven 405). | `[Seguro]` |
| **3** | **Insensibilidad a acentos y mayúsculas** | El endpoint de búsqueda `/entidades?search=...` procesa cadenas con normalización UTF-8 insensible a diacríticos y caja ("bani" equivale estrictamente a "BANÍ"). | `[Seguro]` |
| **4** | **Canal de soporte y entrega de credenciales** | Entrega de credenciales fuera de repositorios Git mediante canal cifrado institucional (gestor de secretos / enlace de un solo uso). Punto focal de soporte asignado con SLA de respuesta de 4 horas en incidentes de Staging y 1 hora en Producción. | `[Seguro]` |

### 5. Inventario de Ambientes y Endpoints

- **Ambiente Staging:**
  - Base URL: `https://staging.municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
  - Estado: Pendiente de resolución DNS pública en Cloudflare (Ticket `INFRA-METM-20261105-DNS`).
- **Ambiente Producción:**
  - Base URL: `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
  - Estado: Operativo y listo para activación del token maestro en `wp-config.php` (`METM_API_DIRECTORIO_TOKEN`).

### 6. Hoja de Ruta para Pruebas Conjuntas y Go-Live

1. **Fase 1 (Días 1-2):** Aprovisionamiento DNS Staging, entrega segura de token Staging y Smoke Test conjunto.
2. **Fase 2 (Días 3-4):** Validación editorial de 3 registros canónicos (Ayuntamiento cabecera, Junta de Distrito Municipal, y Entidad con datos incompletos).
3. **Fase 3 (Días 5-6):** Pruebas de resiliencia en proxy LMD (timeout 4.0s y degradación suave a Stale Cache).
4. **Fase 4 (Día 7):** Firma de acta de conformidad técnica y aprovisionamiento de credencial de producción.

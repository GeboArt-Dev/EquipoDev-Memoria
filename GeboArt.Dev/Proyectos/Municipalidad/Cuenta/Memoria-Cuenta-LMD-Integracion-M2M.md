---
tipo: memoria-cuenta
proyecto: Municipalidad En Tus Manos (METM)
cliente_interinstitucional: Liga Municipal Dominicana (LMD)
etapa_respira: Medir / Descubrir
fecha: 2026-11-04
estado: formalizado
responsable: Director de Gestión de Cuentas (Account Lead)
tags: [metm, lmd, cuenta, integracion-m2m, acuerdos, gobernanza]
---

# Memoria de Cuenta Interinstitucional: METM — LMD
## Integración M2M del Directorio Municipal en Portada Institucional LMD

### 1. Diagnóstico del Estado de la Cuenta
[Seguro] La relación técnica e interinstitucional entre METM y LMD se encuentra en estado **Operativo Activo con Hito Crítico de Integración**, habiéndose completado satisfactoriamente el desarrollo y aseguramiento de calidad (QA aprobado) del plugin desacoplado `metm-api-directorio` (v1.0.0), a la espera de la formalización del pase a pruebas conjuntas en Staging y emisión de credenciales seguras.

### 2. Contexto y Criticidad Cívica
- **Nivel de Criticidad:** Máxima (Nivel 1 — Portada Institucional de LMD). La búsqueda de gobiernos locales es el punto de contacto cívico principal entre la ciudadanía dominicana y los 393 territorios municipales (158 municipios y 235 distritos municipales).
- **Expectativa de LMD:** Conectar el selector interactivo combobox de su portada (`liga-municipal-dominicana`) directamente con la base de datos canónica de METM sin mantener un catálogo local manual ni duplicar tareas editoriales.
- **Riesgo Mitigado:** Disponibilidad continua y desacoplamiento. METM garantiza servicio de solo lectura independiente del tema activo de WordPress, y LMD implementa un proxy con caché *stale-while-revalidate* para tolerar indisponibilidades de red sin degradar la portada.

### 3. Matriz de Acuerdos y Compromisos Técnicos (4 Puntos LMD)

| # | Requerimiento Técnico LMD | Respuesta y Compromiso Formal METM | Nivel de Certeza |
|---|---|---|:---:|
| **1** | **Vigencia de datos y frescura de caché** | METM garantiza un TTL de transient cache de 300 segundos (5 minutos) con invalidación reactiva inmediata ($O(1)$) ante eventos editoriales (`save_post`, `transition_post_status`). LMD retiene en contingencia (*stale*) hasta 7 días si el upstream no responde. | `[Seguro]` |
| **2** | **Contratos de API, paginación y autenticación M2M** | Namespace oficial `/wp-json/municipalidades/v1` con 3 endpoints (`/provincias`, `/entidades`, `/entidades/{id}`). Paginación estandarizada ($1..100$) con cabeceras `X-WP-Total` y `X-WP-TotalPages`. Autenticación obligatoria vía `Authorization: Bearer` o `X-API-Key` validada en tiempo constante (`hash_equals`). Servicio exclusivo de lectura (HTTP GET/HEAD; mutaciones devuelven 405). | `[Seguro]` |
| **3** | **Insensibilidad a acentos y mayúsculas** | El endpoint de búsqueda `/entidades?search=...` procesa cadenas con normalización UTF-8 insensible a diacríticos y caja ("bani" equivale estrictamente a "BANÍ"). | `[Seguro]` |
| **4** | **Canal de soporte y entrega de credenciales** | Entrega de credenciales fuera de repositorios Git mediante canal cifrado institucional (gestor de secretos / enlace de un solo uso). Punto focal de soporte asignado con SLA de respuesta de 4 horas en incidentes de Staging y 1 hora en Producción. | `[Seguro]` |

### 4. Inventario de Ambientes y Endpoints

- **Ambiente Staging:**
  - Base URL: `https://staging.municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
  - Estado: Operativo con datos de prueba autorizados y catálogo territorial completo de 32 demarcaciones (31 provincias + DN).
- **Ambiente Producción:**
  - Base URL: `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
  - Estado: Listo para activación del token maestro en `wp-config.php` (`METM_API_DIRECTORIO_TOKEN`).

### 5. Hoja de Ruta para Pruebas Conjuntas y Go-Live

```
[Semana 1 / Día 1-2] Intercambio de Secretos Staging y Verificación de Conectividad (Smoke Test).
         │
         ▼
[Semana 1 / Día 3-4] Validación Editorial Conjunta (3 registros: Cabecera, Junta Municipal, Registro con nulos).
         │
         ▼
[Semana 2 / Día 1-2] Pruebas de Resiliencia en LMD (Timeout de 4.0s, Failover a Stale Cache, Simulación 401/405/404).
         │
         ▼
[Semana 2 / Día 3]   Firma de Acta de Aceptación Técnica METM — LMD.
         │
         ▼
[Semana 2 / Día 4]   Aprovisionamiento de Token de Producción y Lanzamiento Público en Portada LMD.
```

### 6. Custodia de Datos y Nulabilidad
[Seguro] Queda estrictamente prohibida la invención de datos de contacto o geográficos. Cualquier campo ausente en el origen se transmite como `null`.

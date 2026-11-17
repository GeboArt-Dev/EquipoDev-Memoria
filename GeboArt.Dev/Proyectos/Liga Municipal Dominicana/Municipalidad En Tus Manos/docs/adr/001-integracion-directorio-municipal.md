---
tipo: adr
proyecto: "Municipalidad"
estado: vigente
fecha: 2026-11-05
tags: [municipalidad, adr]
---

# ADR 001: Integración Resiliente del Directorio Municipal con Municipalidad en tus Manos (METM)

- **Fecha:** 2026-11-05
- **Estado:** Vigente / Validado con Contrato Oficial METM
- **Rol:** Arquitecto de Software (`architect`)
- **Proyecto:** [[Municipalidad]] / [[Municipalidad En Tus Manos 1]] / Liga Municipal Dominicana (LMD)
- **Nota Canónica:** [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/ADR/001-integracion-directorio-municipal|ADR 001 - Directorio Municipal]]

Consulte la versión consolidada y exhaustiva en [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/ADR/001-integracion-directorio-municipal]].

### Resumen del Dictamen Arquitectónico
`[Seguro]` **DICTAMEN: LISTO PARA PRUEBAS REALES EN STAGING.**
La implementación en `liga-municipal-dominicana/inc/directory-api.php` cumple al 100% con los contratos de METM para:
1. Extracción de `data`.
2. Normalización de `codigo_oficial` y `id`.
3. Normalización de `ayuntamiento` y `junta_distrito_municipal`.
4. Extracción de objetos anidados de `provincia` y `municipio`.
5. Autenticación M2M (`Authorization: Bearer` y `X-API-Key`) con `METM_API_DIRECTORIO_TOKEN`.
6. Tolerancia a Rate Limit (HTTP 429) y SLA < 400ms vía caché Stale-While-Revalidate.

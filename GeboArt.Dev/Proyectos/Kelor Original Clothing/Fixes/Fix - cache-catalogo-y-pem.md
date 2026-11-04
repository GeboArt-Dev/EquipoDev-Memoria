---
tags: [kelor-original-clothing, fix]
---

# Fix: Catálogo lento tras 2 minutos sin visitas y certificado versionado

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-catalogo-y-pem|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-cache-catalogo-y-pem|Revisión]] · Patrón: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - primera-carga-portada|Fix - primera-carga-portada]]

- **Fecha**: 2026-11-02
- **Tipo**: Remediación Rápida (Bugfix + higiene de seguridad)
- **Estado**: Resuelto y Verificado en local (efecto real del catálogo pendiente de medir en test)
- **Versión**: frontend 1.3.6, rama `fix/cache-catalogo-y-pem`, commits `7740e5c` (caché) y `243b560` (certificado), PR https://github.com/Kelor-Original-Clothing/frontend/pull/239. Flujo con subagentes `frontend-dev`, `qa-engineer` y `code-reviewer`.

## 1. Diagnóstico y Causa Raíz (RCA)
**Catálogo**: `catalogModelsMemoryCache` y `categoryProductsMemoryCache` (`productService.ts`) duraban 120 s sin copia servible ni refresco en segundo plano; el primer visitante tras 2 min esperaba toda la cadena del backend (hasta ~10 s). **Certificado**: `iis_express.pem` estaba versionado desde `747c691` (2026-09-17) y el trazado de Next lo arrastraba al standalone, así que el despliegue lo subía al servidor. El dueño confirmó que es solo un certificado público (sin clave privada).

## 2. Parche Aplicado
- **Archivos modificados (commit `7740e5c`, caché)**:
  - `src/services/productService.ts`: claves públicas servidas vencidas hasta 10 min con un refresco por clave; refresco colgado reemplazado a los 2 min; claves con sesión sin cambios; contador de generación frente a invalidaciones; modelos forzados solo si su copia no está fresca; la categoría hereda la antigüedad de los modelos.
  - `src/services/catalog-warmup.ts` (nuevo): `warmPublicCatalogContent`, 4 categorías con más productos, `es` y `en`, en secuencia.
  - `app/api/keepalive/route.ts`: portada y después catálogo en una sola cadena en segundo plano.
- **Archivos modificados (commit `243b560`, certificado y versión)**:
  - `iis_express.pem` fuera del índice (sigue en el disco del dueño); `.gitignore` con `*.pem`, `*.key`, `*.pfx`.
  - `.github/workflows/deploy.yml` y `scripts/prepare-deploy.ps1` (`-Force`): eliminan `*.pem`, `*.key`, `*.pfx` del paquete y del artefacto de rollback.
  - `scripts/dev-https.mjs` + `scripts/lib/dev-cert-core.cjs` (nuevo): certificado local desde `IIS_EXPRESS_CERT` o `certificates/iis_express.pem`, validado con `X509Certificate`; se omite con aviso si contiene clave privada o no es válido. `dev:stable` usa la nueva ruta.
  - `README.md` (v1.3.6), `README.TECNICO.md`, `package.json` / `package-lock.json` (1.3.6).

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `__tests__/services/catalog-stale-while-revalidate.test.ts`, `__tests__/services/catalog-warmup.test.ts`, `__tests__/api/keepalive.test.ts`, `__tests__/config/deploy-workflow.test.ts`, `__tests__/config/no-tracked-secrets.test.ts`, `__tests__/scripts/dev-cert-core.test.ts`.
- **Comprobación**: copia pública servida al instante y un solo refresco; espera al backend pasados 10 min; sesión sin copia vieja; invalidaciones que vacían la copia; un refresco en vuelo no reescribe tras vaciar; una sola descarga de modelos para `es` y `en`; keepalive en cadena sin esperar; el despliegue y el rollback filtran certificados; `git ls-files` sin `.pem`/`.key`/`.pfx` (sin distinguir mayúsculas); el script rechaza claves privadas. Los tests de la caché fallan con el código anterior; los de certificados, al reintroducir un `.pem` o quitar el filtro.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm run test:ci`; lint, typecheck, build, React Doctor y standalone local.
- **Resultado**: APROBADO (114 suites, 841 tests, 0 fallos). React Doctor 100/100.
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (ronda 2 APROBADO; Mayor y menores corregidos antes del commit).

## Pendiente
- Medir en test la primera visita a una categoría tras más de 2 min sin tráfico.
- El primer despliegue borrará `iis_express.pem` del servidor. En desarrollo local, mover el archivo a `certificates/iis_express.pem` o definir `IIS_EXPRESS_CERT`.
- El calentamiento solo cubre la moneda por defecto; las claves de caché dependen de cookies sin desalojo (previo, otro fix).
- Purga del historial del `.pem`: no recomendada (certificado público); procedimiento preparado en el informe del dev.
- Portada de clientes con sesión: sin copia; pendiente de decidir minutos aceptables de antigüedad del precio de nivel.

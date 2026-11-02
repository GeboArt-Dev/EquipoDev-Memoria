---
tags: [kelor-original-clothing, fix]
---

# Fix: Verificación TLS desactivada en el servidor Node de producción

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-tls-verificacion-produccion|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-tls-verificacion-produccion|Revisión]]

- **Fecha**: 2026-10-30
- **Tipo**: Remediación Rápida (Bugfix de seguridad)
- **Estado**: Resuelto y Verificado en local (datos reales del backend pendientes de confirmar en test)
- **Versión**: frontend 1.3.3, rama `fix/tls-verificacion-produccion` (desde `origin/development`), commit `1968194`, PR https://github.com/Kelor-Original-Clothing/frontend/pull/236

## 1. Diagnóstico y Causa Raíz (RCA)
`.env.production` está versionado y `deploy.yml` lo copia en cada despliegue. Desde el commit `d640a8a` (2026-06-18, Zero Trust y CORS) fijaba `NODE_TLS_REJECT_UNAUTHORIZED=0`, así que el servidor Next no verificaba el certificado de ninguna llamada saliente (backend incluido): riesgo de MITM. Se detectó por el aviso de Node en `node.log` de TiendaFrontendTest. En código solo se fija en desarrollo (`next.config.js:12-14`).

## 2. Parche Aplicado
- **Archivos modificados**:
  - `.env.production`: eliminada solo la línea de esa clave (edición dirigida, sin leer ni mostrar el resto del archivo).
  - `__tests__/config/env-production-tls.test.ts` (nuevo).
  - `README.md` (v1.3.3), `package.json` / `package-lock.json` (1.3.3).

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `__tests__/config/env-production-tls.test.ts`
- **Comprobación**: lee `.env.production` y falla si define `NODE_TLS_REJECT_UNAUTHORIZED` con un valor distinto de `1` (admite `export`, comillas y CRLF). Solo compara un recuento, sin mostrar valores. Falla con la línea antigua y pasa sin ella. Se omite si el archivo no existe.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm run test:ci`; typecheck, build y standalone local sin la variable.
- **Resultado**: APROBADO (105 suites, 756 tests, 0 fallos). Los 6 hosts del servidor tienen TLS válido (Let's Encrypt, curl sin `-k` y Node con verificación): `tiendabackendtest`, `tiendafrontendtest`, `www` y raíz de `kelororiginalclothing.com`, `delivery.kelororiginalclothing.com`, `kelor2023-001-site1.htempurl.com`. Standalone sin errores TLS ni aviso de Node.
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (2 menores en el test).

## Tras desplegar
- Revisar `node.log`: debe desaparecer el aviso de `NODE_TLS_REJECT_UNAUTHORIZED` y no deben aparecer `UNABLE_TO_VERIFY_LEAF_SIGNATURE`, `CERT_HAS_EXPIRED`, `unable to get local issuer certificate` ni `ERR_TLS_CERT_ALTNAME_INVALID`.
- Confirmar que la tienda muestra productos (en local no se pudo por Cloudflare Access).
- Si el aviso persiste, la variable está fijada en el pool o en el sistema, fuera del repo.
- Rollback: restaurar la línea y redesplegar.

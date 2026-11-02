---
tags: [kelor-original-clothing, revision]
fecha: 2026-10-30
---

# Revisión - fix-tls-verificacion-produccion (frontend v1.3.3)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]. QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-tls-verificacion-produccion]]. Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - tls-verificacion-produccion|Fix - tls-verificacion-produccion]]. Rama `fix/tls-verificacion-produccion` (desde `origin/development`), sin commit.

## Alcance
- `.env.production`: se elimina `NODE_TLS_REJECT_UNAUTHORIZED=0` (1 línea borrada y ninguna añadida; revisado sin volcar el contenido).
- `__tests__/config/env-production-tls.test.ts` (nuevo).
- `README.md`, `package.json` y `package-lock.json` pasan a 1.3.3.

## Comprobaciones
| Punto | Resultado |
|---|---|
| Diff de `.env.production` limitado a esa línea | OK (1 borrada, recuento `^-NODE_TLS` = 1) |
| Ningún otro sitio fija la variable en producción | OK: solo `next.config.js:12-14`, condicionado a `NODE_ENV === "development"` y sin `NODE_EXTRA_CA_CERTS`; `.env.example` sin la clave |
| El test no filtra valores | OK: solo afirma el recuento |
| El test pasa | OK (jest, 1/1) |
| OWASP / secretos | OK: corrige A02 y A05 (MITM); sin secretos en el diff |
| Versión y README | OK: 1.3.3 coherente en los tres archivos |

## Hallazgos
- Menor, `__tests__/config/env-production-tls.test.ts:15`: no detecta `KEY = 0` con espacios (dotenv sí lo admite). Propuesta: regex `/^(?:export\s+)?NODE_TLS_REJECT_UNAUTHORIZED\s*=/`.
- Menor, `__tests__/config/env-production-tls.test.ts:8`: el `describe.skip` cuando falta el archivo puede dejar CI en verde sin control. Propuesta: en CI, exigir que el archivo exista.

## Riesgo residual
- Datos reales del backend de test sin verificar (401 de Cloudflare Access en local). Tras desplegar, revisar `node.log` por `UNABLE_TO_VERIFY_LEAF_SIGNATURE`, `CERT_HAS_EXPIRED` o `unable to get local issuer certificate`.
- Host de `DOWNTIME_NOTIFICATION_WEBHOOK_URL` sin auditar (variable no definida).

## Veredicto
**APROBADO**: 0 hallazgos bloqueantes.

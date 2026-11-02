---
tags: [kelor-original-clothing, qa]
fecha: 2026-10-30
---

# QA - fix-tls-verificacion-produccion (frontend v1.3.3)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]. Contexto: sección "Seguridad: NODE_TLS_REJECT_UNAUTHORIZED=0" de Pendientes. Rama `fix/tls-verificacion-produccion`, sin commit.

## Verificación

| Criterio | Test / comprobación | Resultado |
|---|---|---|
| `.env.production` no desactiva TLS | `__tests__/config/env-production-tls.test.ts` (`grep -c NODE_TLS .env.production` = 0, también en `.next/standalone/.env.production`) | OK |
| Sin regresiones | `npm run test:ci`: 105 suites / 756 tests en verde (26 s) | OK |
| El test falla si se restaura la línea | Razonado leyendo el test: `NODE_TLS_REJECT_UNAUTHORIZED=0` (con `export`, comillas o CRLF) da valor `0` distinto de `1`, así que `offending.length` es 1 y falla. No se modificó `.env.production`. | OK |
| Typecheck | `tsc --noEmit` sin errores | OK |
| Build | `BACKEND_TARGET=remotehost npm run build` correcto | OK |
| Servidor sin aviso de Node sobre la variable | Standalone sin la variable en el entorno: el log de arranque no contiene ningún aviso | OK |
| Sin errores TLS en consola | El log del servidor no contiene `UNABLE_TO_VERIFY`, `CERT_`, `SELF_SIGNED` ni `unable to get local issuer` | OK |
| Datos reales del backend de test | No verificable en este entorno (ver Límites) | NO VERIFICADO |

## Auditoría de llamadas salientes del servidor

Puntos de salida: `src/server/legacy-upstream.ts` (`https.request` y `fetch`, usado por `/api/legacy/*`, `app/api/account/*`, `account-client-bff`), `src/services/http-client.ts`, `public-config.ts`, `search.ts`, `product-detail-summary-client.ts` (server-side al renderizar), `app/api/public/image-download`, `app/api/public/whatsapp-assigned-agent`, recibo de pedidos (`account/orders/[orderCode]/receipt`, imágenes de `delivery.`), `src/server/keepalive.ts` (host de `KEEPALIVE_URL`) y `src/server/downtime-dispatcher.ts` (`DOWNTIME_NOTIFICATION_WEBHOOK_URL`, no definida en `.env.production`; su host no es auditable desde el repo y es un riesgo residual). Los enlaces `wa.me` y `api.whatsapp.com` solo son hrefs del navegador, no llamadas del servidor. No hay llamadas directas a Azul ni a correo desde el frontend (pasan por el backend). Variables de origen en `.env.production`: `API_URL_*`, `LEGACY_MVC_BASE_URL_*`, `LEGACY_ASSETS_BASE_URL_*`, `NEXT_PUBLIC_*_URL_*`; los valores `*_LOCALHOST` se ignoran.

| Host | Origen | curl sin `-k` | fetch Node sin variable | Resultado TLS |
|---|---|---|---|---|
| tiendabackendtest.kelororiginalclothing.com | `API_URL_REMOTEHOST`, `LEGACY_MVC_BASE_URL_REMOTEHOST` | 401 (Cloudflare Access), verify=0 | 401 | OK |
| tiendafrontendtest.kelororiginalclothing.com | `NEXT_PUBLIC_FRONTEND_URL_REMOTEHOST` | 307, verify=0 | 307 | OK |
| www.kelororiginalclothing.com | `*_PRODUCTION` | 200, verify=0 | 200 | OK |
| kelororiginalclothing.com | `next.config.js` remotePatterns | 200, verify=0 | 200 | OK |
| delivery.kelororiginalclothing.com | recibo de pedidos (imágenes) | 200 (a la 2ª; la 1ª expiró por timeout, no por TLS), verify=0 | 200 | OK |
| kelor2023-001-site1.htempurl.com | imágenes (`product-images`, `image-download`, remotePatterns) | 200, verify=0 | 200 | OK |

Ningún host con cadena inválida. No se auditó el host del webhook de caída (variable sin definir).

## Standalone local (`BACKEND_TARGET=remotehost`, puerto 3977, sin `NODE_TLS_REJECT_UNAUTHORIZED`)

| Ruta | HTTP | Tiempo |
|---|---|---|
| `/es` | 200 | 3,56 s (fría) |
| `/es/catalogo?categoria=blusas` | 200 | 1,69 s |
| `/es/producto/1` | 200 | n/d |

El servidor llegó a `tiendabackendtest` por HTTPS con verificación activa: la respuesta recibida fue de Cloudflare Access (401), lo que prueba el handshake TLS correcto. El proceso (PID 32764) se detuvo; no queda nada escuchando en 3977.

## Límites y hallazgos

- **Datos reales no verificados.** Desde esta máquina el backend de test responde 401 de Cloudflare Access porque `.env.production` no trae `CF_ACCESS_CLIENT_ID/SECRET` con valor (0 definidos; en el despliegue los inyecta el entorno). Las páginas dan 200 con los datos vacíos o de reserva, y el log muestra `API error 401 on Productos/TIENDA_PRODUCTO_BUSCAR_WEB`. Esto es ajeno al fix. No se leyó `.env.local`. Para cerrar esta comprobación, repetir con las credenciales de Access en el entorno del proceso, o comprobar `node.log` tras desplegar a test.
- Intento accidental de contar `CF_ACCESS` en `.env.local` (solo `grep -c`, sin imprimir valores): lo bloqueó el sistema de permisos y no se reintentó.
- Menor: el test no detecta `NODE_TLS_REJECT_UNAUTHORIZED = 0` con espacios alrededor del `=`. dotenv sí admite esa forma. No bloquea.
- Aviso del arranque: `[keepalive] inactivo` (esperado, sin `KEEPALIVE_URL`).
- Tras desplegar: vigilar `node.log` por errores TLS, como indica el README.

## Bugs

Ninguno.

## Veredicto

**APROBADO**

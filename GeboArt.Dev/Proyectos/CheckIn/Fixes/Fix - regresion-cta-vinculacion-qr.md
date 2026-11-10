---
tags: [CheckIn, fix]
proyecto: CheckIn
fecha: 2026-11-09
estado: APROBADO
---
# Fix — Regresión de Botones CTA en Vinculación de Dispositivo tras Escanear QR (`/pair`)

- **Proyecto**: [[CheckIn]]
- **Certificación QA**: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Fix Regresion CTA Vinculacion QR|QA - Fix Regresión CTA en Vinculación QR]]
- **Veredicto Code Reviewer**: APROBADO / LISTO PARA MERGE (0 hallazgos bloqueantes)

## 1. Análisis de Causa Raíz (RCA)
Durante el `git stash`/`reset` previo al merge de `feature/flyonui-redesign` y el commit `a94638e` (que reescribió `next.config.ts`), se revirtieron los cambios no confirmados del fix previo de `/pair`. Como consecuencia: (1) Next.js 16 bloqueaba la hidratación de chunks JS cuando un móvil/tablet abría `/pair?token=...` mediante la IP LAN del servidor (al no figurar en `allowedDevOrigins`), dejando los botones CTA como HTML estático inerte; y (2) en `src/app/pair/pair-client.tsx` se perdieron el rescate diferido del token desde `window.location.search`, los manejadores `onKeyDown` (`Enter`), el campo `name` requerido por el esquema Zod en `POST /api/devices/pair` y los tokens de contraste (`bg-warning-bg`, `text-fg`, `bg-brand text-brand-contrast`).

## 2. Parche Mínimo Aplicado
- [`next.config.ts`](file:///d:/GeboArt.Dev/CheckIn/next.config.ts): Restaurada e integrada la función `getLocalDevOrigins()` en `allowedDevOrigins`, registrando de forma segura las IPs IPv4 LAN no internas activas del host junto con `localhost` y `127.0.0.1` sin comodines ni degradar las cabeceras de seguridad HTTP.
- [`src/app/pair/pair-client.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/pair/pair-client.tsx):
  - Recuperación diferida del token vía `queueMicrotask` desde `URLSearchParams` y `sessionStorage` sin `setState` sincrónico en `useEffect`.
  - Manejadores `onKeyDown` (`Enter`) en todos los campos de entrada (`#kiosk-name`, `#employee-code`, `#employee-pin`, `#device-name`, `#manual-token-input`) y botones con `type="button"`.
  - Envío de `name` y `deviceName` en el payload de vinculación BYOD.
  - Tokens semánticos `bg-brand text-brand-contrast` (contraste ≥ 7.2:1), `bg-warning-bg text-warning` y `text-fg` en pestañas de modo con área táctil `min-h-11`.

## 3. Pruebas de Regresión y Verificación
- **Suites de regresión**: `tests/regression-pair-lan-cta.test.ts` (5/5 tests OK) y `src/app/pair/pair-page.test.tsx` (8/8 tests OK).
- **Suite global**: 103/103 archivos superados (1.595/1.595 tests en verde, 0 fallos).

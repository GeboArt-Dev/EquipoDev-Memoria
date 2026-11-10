---
tags: [CheckIn, qa]
fecha: 2026-11-09
flujo: devfix
feature: Fix Regresion CTA Vinculacion QR
---

# QA - Fix Regresión CTA Vinculación QR (/pair)

Proyecto: [[CheckIn]] · Flujo `/devfix` · Bug: Regresión de botones CTA inertes en `/pair` tras escanear el código QR desde dispositivos móviles/tablets en red LAN.

## Resumen de RCA y Alcance Verificado
- **Causa raíz (RCA)**: Un `git stash`/`reset` previo al merge de `feature/flyonui-redesign` y el commit `a94638e` revirtieron `next.config.ts` (eliminando `getLocalDevOrigins()` de `allowedDevOrigins`, lo que provocaba que Next.js 16 bloqueara la descarga e hidratación de chunks JS en dispositivos móviles/tablets conectados por IP LAN al abrir `/pair`) y `src/app/pair/pair-client.tsx` (perdiendo la recuperación reactiva de token en cliente, el soporte de tecla `Enter`, el campo `name` en el payload BYOD y los tokens semánticos `bg-warning-bg` / `text-fg` / `bg-brand text-brand-contrast`).
- **Archivos auditados**: `next.config.ts`, `src/app/pair/pair-client.tsx`, `src/app/pair/pair-page.test.tsx`, `tests/regression-pair-lan-cta.test.ts` y `README.md`.

## Ejecución de suite
`npm test` (Vitest): **103 archivos / 1595 tests — 100 % OK, 0 fallos** (6,92 s).
- `tests/regression-pair-lan-cta.test.ts`: 5/5 tests OK.
- `src/app/pair/pair-page.test.tsx`: 8/8 tests OK.
- `tests/qa-dark-mode-theming.test.tsx`: 7/7 tests OK.

## Tabla de verificación

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| Dado un dispositivo móvil/tablet en LAN que escanea el QR de `/pair`, `next.config.ts` expone las IPs IPv4 LAN en `allowedDevOrigins` permitiendo hidratar los chunks JS y los botones CTA | `regression-pair-lan-cta › incluye la IP LAN del servidor para que el dispositivo que escanea el QR hidrate los botones CTA` + `pair-page.test › nextConfig define allowedDevOrigins…` | OK |
| Límite: `getLocalDevOrigins()` filtra IPv6, comodines e interfaces duplicadas sin abrir el dev server a orígenes arbitrarios | `regression-pair-lan-cta › no agrega comodines, IPv6 ni duplicados` | OK |
| Límite: Si `os.networkInterfaces()` lanza error (`EPERM`), `allowedDevOrigins` degrada de forma segura a `["localhost", "127.0.0.1"]` | `regression-pair-lan-cta › degrada a localhost si networkInterfaces falla` | OK |
| Dado un token en URL o `sessionStorage`, `PairClient` lo recupera con `queueMicrotask` sin `setState` sincrónico en efecto y habilita los modos Quiosco y BYOD | `pair-page.test › PairClient renderiza el formulario dinámicamente con el token resuelto en el servidor` | OK |
| Dados los formularios de Quiosco, BYOD e ingreso manual de token, todos los botones usan `type="button"` (cero `type="submit"`) y soportan envío con tecla `Enter` sin recarga GET nativa | `regression-pair-lan-cta › renderiza los botones CTA de /pair con tokens semánticos… y blindaje type=button` + `pair-page.test › permite interacción con Enter…` | OK |
| Calidad Visual y Contraste WCAG 2.1 AA: CTAs primarios con `bg-brand text-brand-contrast` (≥ 6.96:1 en dark y ≥ 7.2:1 en light) y vista sin token con `bg-warning-bg text-warning` sobre `bg-surface text-fg` | `regression-pair-lan-cta › renderiza los botones CTA de /pair con tokens semánticos de alto contraste` | OK |

## Verificación de Calidad Visual y Accesibilidad (WCAG 2.1 AA)
- **Tokens semánticos claro/oscuro**: `PairClient` utiliza `bg-bg text-fg`, tarjeta `bg-surface border-border shadow-card`, tabs accesibles (`role="tablist"`, `role="tab"`, `aria-selected`) con estado activo `border-brand bg-brand-soft text-brand ring-2 ring-brand` e inactivo `bg-surface-muted text-fg`.
- **Estados de interfaz**: Cubre estado de carga (`Suspense` fallback en `PairPage`), estado vacío/sin token ("Enlace Incompleto" con entrada manual), estado de error (`Alert tone="error"` + botón para limpiar `sessionStorage` y reintentar), estado de éxito (`Alert tone="success"` con redirección a `/kiosk` o `/marcar`) y estado deshabilitado (`disabled` + `loading={submitting}`).
- **Documentación**: `README.md` actualizado con la sección `### 📦 Nuevas Capacidades y Cambios (devfix-emparejar-dispositivo-cta)` y las entradas `PairClient` y `getLocalDevOrigins` en la tabla de referencia técnica.

## Bugs encontrados
Ninguno (0 bugs abiertos).

## Veredicto final
**APROBADO** — La regresión de hidratación LAN y de interactividad/contraste de los botones CTA en `/pair` está resuelta y cubierta con pruebas unitarias y de regresión.

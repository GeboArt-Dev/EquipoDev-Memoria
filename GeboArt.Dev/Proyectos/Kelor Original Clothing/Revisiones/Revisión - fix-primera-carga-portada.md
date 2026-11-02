---
tags: [kelor-original-clothing, revision]
---

# Revisión - fix-primera-carga-portada (frontend 1.3.5)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-primera-carga-portada|QA - fix-primera-carga-portada]]

- **Fecha**: 2026-11-01. Rama `fix/primera-carga-portada`, sin commit. Revisión en hilo único (flujo `/dev` sin subagentes disponibles).

## Ronda 1 — CAMBIOS REQUERIDOS
| Severidad | Hallazgo | Estado |
|---|---|---|
| Mayor | `app/[locale]/(home)/page.tsx`: las categorías iban en un `<Suspense fallback={null}>` bajo el banner, sin espacio reservado; al llegar empujaban el esqueleto visible (CLS, contra el CLS 0 del ADR 015). | Resuelto en ronda 2 |
| Menor | `lib/tour-dictionary.ts:72`: `resolveTourDictionary` ya solo se usa en sus tests. | Abierto (no bloquea) |

Verificado sin defectos: sin secretos; sesión y moneda siguen llegando a `getHomeContent`; redirecciones de activación antes del streaming; un fallo de datos llega al `error.tsx` de `[locale]` como antes; la validación del nombre del `node.log` (`^node\.log_\d+_\d{8,14}\.log$`) sigue impidiendo inyección en lftp.

## Ronda 2 — APROBADO
Categorías y secciones en un único `<Suspense>` con `HomeSectionsSkeleton`; test que lo exige. 0 bloqueantes.

## Ronda 3 — caché de la portada y keepalive (2026-11-02) — APROBADO
- Carga sobre el backend acotada: el calentamiento hereda el límite de 30 s por proceso de `/api/keepalive` y hay un solo refresco a la vez por idioma y moneda.
- Precios: solo la portada pública; sesión sin cambios; copia normalmente ≤ ~2 min y como máximo 10 min; el cobro recalcula en servidor (ADR 013) y el cambio de versión de precios vacía la caché.
- Robustez: refresco colgado reemplazado a los 2 min; errores del refresco no llegan al visitante ni al ping; memoria acotada.
- Menor de la ronda 1 (`resolveTourDictionary` sin uso) resuelto: función y test eliminados, tipos conservados.
- 0 hallazgos.

## React Doctor (PR #238, 2026-11-02)
- CI marcó `react-doctor/async-await-in-loop` (warning) en `warmPublicHomeContent` (`src/services/home.ts`).
- Decisión: falso positivo intencional. Los idiomas se calientan uno detrás de otro para no duplicar el pico de ~20 consultas lentas sobre el backend compartido cada ~2 min. Se documenta con `react-doctor-disable-next-line react-doctor/async-await-in-loop` y un comentario, como en `app/api/account/orders/[orderCode]/products/route.ts:194`.
- Local: `npx --offline react-doctor --scope changed --base development` → 100/100, sin avisos. Commit `6c594ac`.

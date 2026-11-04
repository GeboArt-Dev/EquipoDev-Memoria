---
tags: [kelor-original-clothing, revision]
---

# Revisión - fix-metadatos-portada (frontend 1.3.7)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - metadatos-portada|Fix - metadatos-portada]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-metadatos-portada|QA - fix-metadatos-portada]]

- **Fecha**: 2026-11-02.
- **Alcance**: worktree `frontend-metadatos`, rama `fix/metadatos-portada`, sin commit, comparado con `origin/development`. Revisión hecha por el subagente `code-reviewer`.
- **Evidencia**: test del fix 3/3 en verde y `tsc --noEmit` sin errores.

## Veredicto: APROBADO (0 bloqueantes, 0 mayores, 3 menores)

## Verificado sin defectos
- Sin sesión, `getHomeContent` devuelve `personalizedSection: null` sin hacer consultas. Los metadatos no reciben datos de sesión.
- El refresco es único por clave (`refreshPublicHomeContent`) y lo comparten los metadatos y la portada.
- ADR 013 V-2 sigue cumpliéndose: el refresco calcula la versión antes de pedir datos, un cambio de precios vacía la caché y sin copia la versión se sigue calculando. La ventana de copia vencida es la misma que ya se aceptó para la portada.
- `cache` de React: sin copia, deduplica con los mismos argumentos que antes.
- Test: sin falsos verdes; reloj y caché se aíslan en `beforeEach`.
- README y versión 1.3.7 correctos.
- OWASP: sin entradas nuevas, secretos ni exposición.

## Hallazgos
| # | Severidad | Archivo:línea | Hallazgo | Solución | Estado |
|---|---|---|---|---|---|
| 1 | Menor (previo) | `home.ts:1234-1237`, `1511-1516` | La caché de la portada no tiene contador de generación. Un refresco que esté en marcha cuando cambia la versión de precios vuelve a escribir datos viejos, y `clear` no vacía `publicHomeRefreshInFlight`. | Contador de generación como en `productService.ts` (1.3.6). | Pendiente (otro fix) |
| 2 | Menor | `home-seo-stale-while-revalidate.test.ts:89-92` | El caso 3 dice "o pasados 10 minutos", pero no prueba ese límite. | Añadir un caso con `now += 10 min + 1`. | Pendiente |
| 3 | Menor | `page.tsx:412-431` | Ningún test ejecuta `generateMetadata` con un producto real. | Test opcional con un destacado. | Pendiente |

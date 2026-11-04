---
tags: [kelor-original-clothing, qa]
---

# QA: fix-metadatos-portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]

- **Fecha**: 2026-11-02
- **Rama**: `fix/metadatos-portada` (worktree `frontend-metadatos`, base origin/development 2a6757e), sin commit, frontend 1.3.7
- **Patrón de referencia**: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-catalogo-y-pem]]

## Veredicto: APROBADO (con 1 hallazgo menor)

## Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Con copia vencida (<10 min) los metadatos no esperan al backend y hay un solo refresco compartido con la portada | `home-seo-stale-while-revalidate.test.ts` caso 1 (promesa que nunca resuelve, 2 llamadas al backend en total tras SEO + SEO + portada) | OK |
| 2a. Con copia fresca no hay llamada al backend | mismo archivo, caso 2 | OK |
| 2b. Sin copia (o pasados 10 min) se espera la carga normal | mismo archivo, caso 3 | OK |
| 3. Título (primer destacado), descripción y canonical no cambian | Revisión de `generateMetadata` (`page.tsx:412-431`): solo lee `seo.featured[0]?.name`; descripción y canonical no dependen de `getHomeSeoData` | OK, sin test directo (ver hallazgo) |
| 4. Sin sesión, `getPersonalizedSection` no hace llamadas | Casos 1-3: con `sessionCode` nulo devuelve `null` en la primera línea (`if (!sessionCode) return null`); `megustaApi.fetchItems` queda sin invocar | OK, sin aserción explícita |
| 5. El test de regresión falla con el código anterior | Ver evidencia 2 | OK |

## Mediciones y evidencias

1. **`npm run test:ci`**: 115 suites, 844 tests, 0 fallos (31 s).
   **`npm run lint`**: 0 errores, 2 avisos preexistentes (`MenuItemsNavRegression.test.tsx`, `CatalogPageServer.tsx`; archivos no tocados por el fix).
   **`npx tsc --noEmit`**: sin salida, sin errores.
   **`npx --offline react-doctor --scope changed --base development`**: "No issues found", puntuación 100.
   El junction de `node_modules` no dio problemas con ninguna herramienta.
2. **Regresión contra el código anterior**: se sustituyó `src/services/home.ts` por `git show origin/development:src/services/home.ts`. Resultado: 1 suite fallida, 1 test rojo (`responde sin esperar al backend y lanza un solo refresco`) y 2 en verde (fresca y sin copia, que fijan comportamiento que no cambia). Se restauró la versión del parche desde una copia y `cmp` confirma que es idéntica; `git diff --stat` vuelve a mostrar los 4 archivos del fix. Con el parche, los 3 casos pasan.
3. **Diff de producción**: `getHomeSeoData` pasa de `buildHomeDataVersionSeed + getPublicHomeContent` a `getHomeContent(locale, requestedCurrency, null)`; devuelve igual `{ featured: slice(0,8), selectedCurrency }`.
4. **Campos adicionales / riesgo de `personalizedSection`**: `getHomeContent` devuelve `...publicContent` más `personalizedSection`, pero `getHomeSeoData` solo extrae `featured` y `selectedCurrency`; el resto se descarta, por lo que el contrato no cambia. Con `sessionCode = null` (`isPublic`), la rama vencida/fresca devuelve `personalizedSection: null` sin llamadas, y la rama sin copia llama a `getPersonalizedSection(…, null)`, que retorna `null` antes de cualquier I/O. No hay riesgo de datos de sesión en metadatos ni de llamadas extra. Único cambio de comportamiento: la copia fresca ahora se sirve sin `buildHomeDataVersionSeed` (misma ruta que la portada), lo que es el objetivo del fix.
5. **Único consumidor**: `getHomeSeoData` solo se usa en `generateMetadata` y como tipo en `page.tsx:344`.

## Bugs

Ninguno bloqueante.

| # | Severidad | Descripción |
|---|---|---|
| 1 | Menor | Ningún test ejecuta `generateMetadata` con datos reales, así que el criterio 3 (título, descripción, canonical) se verifica solo por lectura de código. `home-page-streaming.test.tsx` mockea `getHomeSeoData`. Los casos del test nuevo comprueban `featured` vacío, no con productos. No bloquea porque la forma devuelta es idéntica. |

## Limitaciones de la verificación

- No se midió el tiempo real de cierre del HTML ni Lighthouse contra el backend: la mejora (escritorio 99→86, LCP 13,4 s) queda por confirmar en el entorno de test tras el despliegue.
- No se tocó el directorio `frontend` ni se leyó ningún `.env`.

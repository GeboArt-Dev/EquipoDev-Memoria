---
tags: [kelor-original-clothing, adr]
---
# ADR - Eliminar sección Recomendados superior

[[Kelor Original Clothing]]

- **Estado:** Aprobado (Listo para implementación)
- **Fecha:** 2026-11-22
- **Autor:** Architect (Equipo-Dev TÊTE 360)
- **Spec de referencia:** [[Spec - eliminar-seccion-recomendados-superior.md]]

---

## 1. Contexto y Problema

En la página principal de la tienda (`frontend/app/[locale]/(home)/page.tsx`), la secuencia actual de vitrinas de productos presentaba una duplicidad visual que deterioraba la jerarquía comercial y provocaba fatiga cognitiva a las clientas:
1. Vitrina "Más vendidos" (`BestSellersShowcase`).
2. **Primera sección "Recomendados"** (renderizada dinámicamente mediante el componente `<HomeSections sections={sectionListResolved} ... />` inmediatamente después de Más vendidos).
3. Vitrina de producto protagonista / editorial (`ExclusiveProductShowcase`).
4. **Segunda sección "Recomendados"** (renderizada a través de `<RecommendedShowcase recommendedProducts={recommendedProducts} ... />` con clasificación algorítmica por rating y reseñas).

La dueña del proyecto aprobó la especificación formal para **suprimir de manera estricta la primera sección "RECOMENDADOS"** ubicada inmediatamente debajo de "Más vendidos", manteniendo **completamente intacta y operativa la segunda vitrina "RECOMENDADOS"** antes de los beneficios de compra (`TrustShowcase`).

### Historias de usuario cubiertas:
- **Historia 1 (Navegación sin redundancia):** Transición limpia y directa desde "Más vendidos" (`BestSellersShowcase`) hacia el bloque editorial (`ExclusiveProductShowcase`).
- **Historia 2 (Preservación del showcase principal):** Retención íntegra de `<RecommendedShowcase>` con sus 10 productos calculados por rating/reseñas, filtros y CTA al catálogo.

---

## 2. Decisión Arquitectónica

`[Seguro]` La primera sección "Recomendados" es generada en tiempo de renderizado por el componente `<HomeSections />` en `frontend/app/[locale]/(home)/page.tsx` (líneas 534-539).
`[Seguro]` Dicho componente recibe `sectionListResolved`, el cual filtra las secciones de backend (`newArrivals`, `bestSellers`, `recommended`), pero descarta internamente `newArrivals` y `bestSellers` en su hook de memoización (`HomeSections.tsx` líneas 22-31), dejando exclusivamente activa la sección residual `recommended`/`recomendados`.
`[Seguro]` La segunda sección "Recomendados" es un componente independiente y desacoplado denominado `<RecommendedShowcase />` (`HomeShowcases.tsx`), alimentado por `prepared.recommendedProducts` mediante la función `prepareRecommendedData()`.

### Arquitectura de la Solución (Desacoplamiento Quirúrgico):
1. **Modificación en `frontend/app/[locale]/(home)/page.tsx`:**
   - Eliminar la invocación del componente JSX `<HomeSections locale={resolvedLocale} sections={sectionListResolved} ... />` del árbol de componentes en `HomeBodySections`.
   - Limpiar la importación no utilizada `import HomeSections from "@/components/home/HomeSections";`.
   - Retirar la desestructuración de `sectionListResolved` en `HomeBodySections` para evitar variables huérfanas en ESLint.
2. **Preservación de Lógica en `frontend/src/services/home-page-utils.ts`:**
   - Mantener el cálculo interno de `sectionListResolved` dentro de `prepareHomePageData()` debido a que actúa como fuente de reserva segura (fallback) para `newArrivalsSource`, `bestSellersSource` y para la función `prepareRecommendedData()`. Esto garantiza cero regresiones en la alimentación de datos de la vitrina conservada y del producto exclusivo.
3. **Preservación del componente `frontend/components/home/HomeSections.tsx`:**
   - Se mantiene el archivo en el repositorio como componente base modular para evitar romper suites de pruebas aisladas existentes, pero queda desacoplado del flujo activo de la portada.

```mermaid
flowchart TD
    subgraph Servidor Next.js
        A[loadHomePageData] --> B[prepareHomePageData]
        B --> C[prepared.bestSellersShowcaseProducts]
        B --> D[prepared.exclusiveProduct]
        B --> E[prepared.recommendedProducts]
    end

    subgraph Renderizado HomeBodySections
        F[CategoryShowcaseGrid]
        G[NewArrivalsShowcase]
        H[OverlapPromoShowcase]
        I[BestSellersShowcase]
        J[ExclusiveProductShowcase]
        K[RecommendedShowcase - PRESERVADO]
        L[TrustShowcase]

        F --> G
        G --> H
        H --> I
        I -->|Transición directa sin HomeSections| J
        J --> K
        K --> L
    end

    C --> I
    D --> J
    E --> K
```

---

## 3. Decisión de Stack Visual y UI

- **Framework y Runtime:** Next.js 16.2.7 (App Router, Server Components) sobre React 19.2.3.
- **Motor de Estilos:** Tailwind CSS v4 nativo.
- **Iconografía:** Lucide React / SVG inline nativos ya incorporados en el proyecto.
- **Transición de Layout:** El contenedor principal de `LocaleHome` gestiona el espaciado vertical mediante clases variables `[--section-gap:2.75rem] md:[--section-gap:3rem] lg:[--section-gap:3.5rem] [&>section]:pb-[var(--section-gap)]`. Al desacoplar `<HomeSections />`, la distancia entre `BestSellersShowcase` y `ExclusiveProductShowcase` se unifica con el estándar del resto de la página sin desbordamientos ni saltos visuales.
- **Autorización de dependencias:** `[Seguro]` No se requieren nuevas librerías de componentes ni dependencias npm adicionales. Se autoriza únicamente la refactorización a nivel de estructura JSX y limpieza de tipados.

---

## 4. Alternativas Descartadas

| Alternativa | Razón de Descarte Técnico |
| :--- | :--- |
| **Alternativa A: Ocultamiento vía CSS (`hidden` / `display:none`)** | `[Seguro]` Anti-patrón severo. El componente se mantendría en el árbol DOM del cliente, descargando datos innecesarios de productos, ejecutando hooks de memoización y penalizando la accesibilidad (árbol de accesibilidad confuso para lectores de pantalla) y el First Contentful Paint. |
| **Alternativa B: Mutar el array `sections` en el backend Go / API** | `[Seguro]` Ruptura de contratos hacia otros clientes o endpoints. Modificar la respuesta del backend impediría a `prepareRecommendedData` utilizar las secciones de catálogo como pool de reserva algorítmica. |
| **Alternativa C: Modificar el filtro interno de `HomeSections.tsx` para ocultar `recommended`** | `[Probable]` Dejaría un contenedor `div.space-y-14` vacío en el DOM de la página con espaciado vertical residual (margen fantasma) afectando el Cumulative Layout Shift (CLS). |

---

## 5. Contratos Técnicos de Componentes y Props

### Contrato de Composición en `frontend/app/[locale]/(home)/page.tsx`

#### Árbol de Renderizado de `HomeBodySections` (Especificación TypeScript):
```typescript
// Contrato de renderizado simplificado sin HomeSections
export type HomeBodySectionsContract = {
  dataPromise: Promise<HomePageData>;
  resolvedLocale: Locale;
};

// Secuencia JSX esperada en HomeBodySections:
// 1. AutoMaintenanceTrigger (si aplica)
// 2. script type="application/ld+json" (jsonLd)
// 3. <CategoryShowcaseGrid ... />
// 4. <NewArrivalsShowcase ... />
// 5. <OverlapPromoShowcase ... />
// 6. <BestSellersShowcase ... />
// 7. <ExclusiveProductShowcase ... />
// 8. <RecommendedShowcase ... />
// 9. <TrustShowcase ... />
```

#### Contrato de Datos Preservado en `prepareHomePageData`:
```typescript
export interface HomePagePreparedData {
  labels: Record<string, any>;
  categoryShowcase: CategoryItem[];
  jsonLd: Record<string, any>;
  sectionListResolved: HomeSection[]; // Preservado como fallback interno
  newArrivalsSource: HomeSection | null;
  newArrivalsShowcaseProducts: HomeProduct[];
  bestSellersSource: HomeSection | null;
  bestSellersShowcaseProducts: HomeProduct[];
  overlapPromoTiles: PromoTile[];
  overlapPromoCtaHref: string;
  overlapPromoSeals: any[];
  recommendedProducts: HomeProduct[]; // Alimenta a RecommendedShowcase (hasta 10 items)
  exclusiveProduct: HomeProduct | null;
  exclusiveProductHref: string;
  exclusiveProductSeal: any;
  exclusiveCopy: ExclusiveCopy;
}
```

---

## 6. Seguridad y Rendimiento

- **Autenticación y Autorización:** `[Seguro]` Ninguna mutación ni impacto en cookies de sesión o códigos de cliente (`sessionCode`, `resolveSessionClientCode`).
- **Validación de Entradas:** Ningún parámetro de query o entrada de usuario interviene en este cambio de layout.
- **Rendimiento DOM:** `[Seguro]` Reducción inmediata de entre 5 y 10 nodos de tarjetas de producto complejas en el DOM inicial, disminuyendo la huella de memoria del navegador y optimizando el tiempo de hidratación de React 19.
- **Estabilidad de Diseño (CLS):** `[Seguro]` Al retirar un contenedor que renderizaba elementos asíncronos en medio de la página, se mitiga el riesgo de saltos de contenido durante la resolución del streaming dentro del `<Suspense>`.

---

## 7. Plan de Implementación Quirúrgico

### Tarea 1 (`frontend-dev`): Refactorización de `frontend/app/[locale]/(home)/page.tsx`
- Remover la llamada JSX `<HomeSections ... />` ubicada entre `BestSellersShowcase` y `ExclusiveProductShowcase`.
- Remover `import HomeSections from "@/components/home/HomeSections";` en línea 9.
- Remover la variable `sectionListResolved` de la desestructuración de `prepared` en `HomeBodySections` (línea 478).
- Ejecutar verificación local de tipos: `npm run typecheck` en `frontend/`.

### Tarea 2 (`frontend-dev`): Validación de Linters y Estilos
- Ejecutar `npm run lint` para garantizar que no existan variables sin uso ni advertencias residuales.
- Verificar consistencia responsiva (360px móvil, 768px tablet, 1280px+ desktop) asegurando que la transición entre `BestSellersShowcase` y `ExclusiveProductShowcase` mantenga el gap estándar de Tailwind.

### Tarea 3 (`qa-engineer`): Verificación Funcional y Suites de Prueba
- Comprobar que en el DOM rendered exista **exactamente 1 elemento** con el título de Recomendados ("Recomendados" en `/es` y "Recommended" en `/en`).
- Validar que la sección conservada (`RecommendedShowcase`) contenga sus tarjetas de producto, botones de compra y enlace `?section=recommended` operativos.
- Ejecutar `npm run test` para asegurar que las pruebas unitarias y de integración pasen al 100%.

### Tarea 4 (`code-reviewer`): Aprobación Final
- Auditoría de diff git para certificar que ningún archivo ajeno al requerimiento fue modificado.
- Comprobación de ausencia de regresiones en SEO (`ItemList` / JSON-LD) y bilingüismo.

---

## 8. Riesgos y Consecuencias

### Consecuencias Positivas:
- `[Seguro]` Eliminación total de la redundancia visual de productos recomendados en la portada.
- `[Seguro]` Menor peso de transferencia HTML y menor cantidad de nodos DOM para hidratación.
- `[Seguro]` Cero impacto en el backend y cero riesgo de romper contratos de datos externos.

### Consecuencias Negativas y Mitigación:
- `[Probable]` *Riesgo:* Existencia de algún test E2E o unitario que busque el selector `#section-recommended` (propio de `HomeSections`).
  - *Mitigación:* La suite de verificación de `qa-engineer` validará y actualizará cualquier selector dependiente para que apunte a `RecommendedShowcase`.
- `[Seguro]` *Riesgo:* Inconsistencias de espaciado visual vertical.
  - *Mitigación:* La regla global de `LocaleHome` (`[&>section]:pb-[var(--section-gap)]`) asegura que ambos showcases adyacentes gestionen su propio padding vertical de forma uniforme y responsiva.

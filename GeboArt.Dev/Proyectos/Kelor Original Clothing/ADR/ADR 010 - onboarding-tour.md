---
tags: [kelor, adr]
origen: "docs/adr/010-onboarding-tour.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 010: Tour guiado de bienvenida unificado, traducido y con interruptor persistente

- Estado: Propuesto
- Fecha: 2026-10-22
- Spec: `docs/specs/onboarding-tour.md`
- UX: no existe `docs/ux/onboarding-tour.md`; la interfaz se deriva de la spec y de los patrones visuales actuales de `LocaleMenu.tsx`.

## 1. Contexto

Historias cubiertas: HU-1, HU-3, HU-4 y HU-5 (Must); HU-2, HU-6 y HU-7 (Should). Queda fuera la sincronización con la cuenta (Won't).

Estado actual verificado en el código:

- [Seguro] Hoy hay dos tours montados a la vez:
  - `frontend/components/GuidedTour.tsx`, cargado por `frontend/components/ui/LazyGuidedTour.tsx` desde `frontend/app/[locale]/layout.tsx`. Tiene un paso en inglés y la marca `kelor-tour-seen`.
  - `frontend/src/providers/TourProvider.tsx` + `frontend/components/ui/GuidedTour.tsx`, montado en `frontend/app/layout.tsx` (layout raíz, sin locale ni diccionario). Lo lanzan `LocaleMenu.tsx` y el FAB por inactividad, con textos fijos en español.
- [Seguro] La dependencia instalada es `react-joyride@3.2.0`. Su API v3 usa `onEvent`, `options` (`buttons`, `skipBeacon`, `closeButtonAction`, `dismissKeyAction`, `overlayClickAction`), `tooltipComponent`, `locale` y el hook `useJoyride` (ver `node_modules/react-joyride/dist/index.d.cts`). `components/ui/GuidedTour.tsx` pasa props de v2 (`callback`, `hideCloseButton`, `showSkipButton`) con un cast a `React.ElementType`. Esas props se ignoran, así que `onFinish` nunca se ejecuta y el tour manual no actualiza ningún estado al terminar.
- [Seguro] `id="tour-cart-icon"` aparece dos veces en `SiteHeader.tsx`: en `FloatingCart` (línea 515) y en `NavActions` (línea 569). `NavActions` se renderiza dos veces (escritorio `hidden sm:flex` y móvil `sm:hidden`), así que en el DOM hay hasta 3 nodos con ese id.
- [Seguro] Los ids `#tour-gallery`, `#tour-color-selector`, `#tour-size-selector` y `#tour-add-to-cart` no existen en ningún componente. La ficha real es `/{locale}/{producto|product}/{codigo}` (`app/[locale]/[slug]/[codigo]/page.tsx` y `productDetailSlugs` en `lib/routes.ts`), no `/product/`.
- [Seguro] `getDictionary` (`lib/dictionaries.ts`) devuelve el diccionario remoto completo si existe y no lo fusiona con el local. Si el remoto no trae una sección, esa sección queda `undefined`.
- [Probable] El backend no expone `api/public/i18n/{locale}`: no hay coincidencias de `i18n` en los `.cs` de `backend/` y `mapLegacyPublicPath` no lo mapea. En la práctica se usan los diccionarios locales. Aun así, el diseño protege la sección `tour` frente a un remoto incompleto (spec, pregunta 5).
- [Seguro] Las pruebas del frontend usan **Jest 30** (`jest.config.ts` con `next/jest`, `jest-environment-jsdom`) y **@testing-library/react 16**. Playwright 1.61 está instalado, pero `frontend/e2e/` no existe y su `webServer` necesita el backend.

## 2. Decisión

Habrá **un único tour**, gobernado por un `TourProvider` montado en `app/[locale]/layout.tsx`. El provider recibe `locale` y el diccionario `tour` resuelto en el servidor. El motor visual se carga bajo demanda y tiene tres partes:

1. **Preferencia persistida** (`kelor_tour_enabled`) con migración de las marcas antiguas y almacenamiento en memoria si `localStorage` falla.
2. **Pasos declarativos** que apuntan a anclas `data-tour="<clave>"`. Al iniciar el tour se resuelven al primer elemento visible y se descartan las anclas que no son visibles.
3. **Runner perezoso** (`next/dynamic`, `ssr:false`) que usa `useJoyride` de react-joyride v3 con un `tooltipComponent` propio. Así controlamos todos los textos, el progreso, el área táctil y la tecla Escape.

### 2.1 Semántica del interruptor (spec, pregunta 1)

| Estado `enabled` | Significado | Efecto |
|---|---|---|
| `true` | Tour pendiente | Se inicia solo en páginas elegibles. El FAB puede aparecer. |
| `false` | Tour desactivado | Nunca se inicia solo. El FAB no aparece. |

Transiciones:

- Activar el interruptor: `enabled=true`, `running=true` inmediatamente, empezando por el paso 1.
- Desactivar el interruptor: `enabled=false`, `running=false`.
- "Finalizar", "Omitir tour", "Cerrar" o Escape: `running=false`, `enabled=false`.
- Cambio de `pathname` con el tour en curso: `running=false` y `enabled` se mantiene. Si la nueva página es elegible, el auto-inicio vuelve a programarse.

### 2.2 Variante de tour por ruta

- `product`: `pathname` tiene 3 segmentos y el segundo pertenece a `Object.values(productDetailSlugs)`. Muestra los 5 pasos de HU-2.
- `general`: el resto de rutas. Muestra los 7 pasos de HU-1.
- [Probable] Interpretación: en la ficha de producto el tour es solo el de producto, como intentaba hacer el código anterior. Si el dueño prefiere 7 + 5 pasos en la ficha, basta con concatenar las listas en `buildTourSteps` sin tocar los contratos.

### 2.3 Elegibilidad de auto-inicio (HU-5)

No hay auto-inicio si se cumple alguna de estas condiciones:

- El segundo segmento del `pathname` pertenece a `Object.values(routeSlugs.cart)`. Cubre carrito y checkout, que comparten `CartCheckoutView`.
- `window.location.search` contiene `APRO` o `apro` (carrito compartido).

La búsqueda se lee de `window.location` dentro del efecto. No se usa `useSearchParams` para no obligar a añadir un límite de Suspense en el layout. El inicio manual (interruptor o FAB) está permitido en cualquier página.

### 2.4 Componentes y archivos

**Crear** (todo en `frontend/`):

| Archivo | Responsabilidad |
|---|---|
| `src/lib/tour-preference.ts` | Leer, escribir y migrar la preferencia; memoria si falla el storage; `subscribe` para `useSyncExternalStore`. |
| `src/lib/tour-routes.ts` | `getTourVariant(pathname)` y `isTourAutoStartAllowed(pathname, search)`. |
| `src/lib/tour-steps.ts` | Definición declarativa de los pasos, `resolveVisibleAnchor(key)` y `buildTourSteps(variant, dict)`. |
| `lib/tour-dictionary.ts` | Tipo `TourDictionary` y `resolveTourDictionary(remoteTour, locale)` con relleno clave a clave. |
| `components/tour/TourRunner.tsx` | Cliente, cargado con `dynamic`. Usa `useJoyride`, maneja Escape y traduce los eventos a `endTour`. |
| `components/tour/TourTooltip.tsx` | `tooltipComponent` propio: título, cuerpo, progreso y botones de al menos 44×44 px. |
| `components/tour/TourToggle.tsx` | Fila "Tour guiado" con `role="switch"` para `LocaleMenu`. |
| `components/tour/TourHelpFab.tsx` | Botón flotante "¿Cómo comprar?" por inactividad. |

**Modificar:**

| Archivo | Cambio |
|---|---|
| `src/providers/TourProvider.tsx` | Reescritura completa con el contrato de la sección 4.3. Sale `HelpCircleIcon`, que pasa a `components/icons`. |
| `app/layout.tsx` | Quitar `TourProvider`. |
| `app/[locale]/layout.tsx` | Quitar `LazyGuidedTour` y envolver el contenido en `<TourProvider locale={resolved.locale} dictionary={dictionary.tour}>`. |
| `lib/dictionaries.ts` | Añadir `tour: TourDictionary` al tipo `Dictionary` y aplicar `resolveTourDictionary` sobre el diccionario remoto antes de devolverlo. |
| `dictionaries/es.ts`, `dictionaries/en.ts` | Nueva sección `tour`. |
| `components/SiteHeader.tsx` | Eliminar los dos `id="tour-cart-icon"` y añadir `data-tour` (sección 4.4). |
| `components/AccountMenu.tsx` | `data-tour="account"` en el botón disparador. |
| `components/LocaleMenu.tsx` | `data-tour="preferences"` en el botón del globo y sustituir el bloque "Tour Guiado" por `<TourToggle>` (sección 4.5). |
| `components/product/ProductDetailView.tsx` | Anclas de producto (sección 4.4). |
| `components/home/AddToCartButton.tsx` | Prop opcional `dataTour?: string` que se vuelca en `data-tour`. |

**Borrar:**

- `frontend/components/GuidedTour.tsx`
- `frontend/components/ui/LazyGuidedTour.tsx`
- `frontend/components/ui/GuidedTour.tsx`
- `frontend/__tests__/components/LazyGuidedTour.test.tsx`: prueba un componente que deja de existir. Lo sustituyen las pruebas de la sección 6.

## 3. Alternativas descartadas

1. **Conservar `LazyGuidedTour` y ampliarlo con más pasos.** Mantiene dos fuentes de verdad, viola "máximo 1 popover" (HU-1) y deja el layout raíz sin `locale`, sin el cual no se cumple HU-3. Descartada.
2. **Usar el tooltip por defecto de react-joyride con `locale` y `showProgress`.** [Seguro] En v3 el progreso se pinta en el botón primario (`nextWithProgress`, "Next ({current} of {total})"), el área táctil no es configurable sin sobrescribir estilos y el beacon expone `open` ("Open the dialog"). Cumplir HU-3 (cero palabras en otro idioma) y HU-7 (44×44) exigiría sobrescribir estilos de forma frágil. Un `tooltipComponent` propio de unas 60 líneas es más simple y verificable.
3. **Usar selectores por id únicos (`#tour-cart-desktop`, `#tour-cart-mobile`) en lugar de `data-tour`.** `NavActions` y `SearchPanel` se renderizan dos veces por diseño responsive. Habría que duplicar los pasos por breakpoint o usar `matchMedia`. Con `data-tour` y una resolución por visibilidad, una sola definición sirve para todos los anchos y omite automáticamente lo que no se ve (HU-1, "Elemento no visible").
4. **Añadir la sección `tour` al diccionario del backend.** La spec deja fuera la edición de textos desde backend o admin y [Probable] el endpoint no existe. Basta con el relleno local por clave. No hay tareas de backend.
5. **Guardar la preferencia en cookie para leerla en SSR.** Evitaría leer en cliente, pero el tour solo se ejecuta en cliente y no hay contenido SSR que dependa de la preferencia. Además añadiría una cookie a todas las peticiones. Descartada.

## 4. Contratos

No hay endpoints HTTP nuevos ni migraciones de base de datos. Los contratos son de cliente.

### 4.1 Persistencia (`src/lib/tour-preference.ts`)

| Clave `localStorage` | Valores | Estado |
|---|---|---|
| `kelor_tour_enabled` | `"1"` (activado) / `"0"` (desactivado) | Nueva, fuente de verdad. |
| `kelor-tour-seen` | `"true"` | Antigua. Solo se lee para migrar y luego se elimina. |
| `kelor_guided_tour_dismissed` | `"true"` | Antigua. Solo se lee para migrar y luego se elimina. |

Algoritmo de lectura, que se ejecuta una vez por carga y guarda el resultado en un valor de módulo:

```text
v = storage.get("kelor_tour_enabled")
si v == "1" -> true ; si v == "0" -> false
si no (null o valor inválido):
  legacy = get("kelor-tour-seen") == "true" || get("kelor_guided_tour_dismissed") == "true"
  valor = !legacy
  set("kelor_tour_enabled", valor ? "1" : "0")
  si legacy: remove de ambas claves antiguas
cualquier excepción (SecurityError, QuotaExceeded, storage null) -> se usa memoryValue (por defecto true) sin relanzar
```

API pública:

```ts
export const TOUR_STORAGE_KEY = "kelor_tour_enabled";
export function readTourEnabled(): boolean;              // nunca lanza
export function writeTourEnabled(value: boolean): void;  // nunca lanza; actualiza memoria y notifica
export function subscribeTourEnabled(cb: () => void): () => void; // listeners internos + evento "storage"
export function getTourEnabledServerSnapshot(): null;    // estado aún desconocido en SSR
```

Con el storage bloqueado la preferencia vive en memoria durante la visita. Persiste entre navegaciones de cliente y se pierde al recargar. Esto cumple HU-4, "Navegador sin almacenamiento".

### 4.2 Diccionario (`lib/tour-dictionary.ts` + `dictionaries/{es,en}.ts`)

```ts
type TourStepCopy = { title: string; body: string };
export type TourDictionary = {
  back: string; next: string; finish: string; skip: string; close: string;
  progress: string;            // "Paso {current} de {total}" / "Step {current} of {total}"
  toggleTitle: string;         // "Tour guiado" / "Guided tour"
  toggleDescription: string;   // "Aprende a usar la tienda" / "Learn how to use the store"
  toggleAriaLabel: string;     // "Tour guiado" / "Guided tour" (role=switch expone el estado)
  stateOn: string;             // "Activado" / "On"
  stateOff: string;            // "Desactivado" / "Off"
  helpFab: string;             // "¿Cómo comprar?" / "How to shop?"
  helpFabAriaLabel: string;    // "Iniciar el tour guiado" / "Start the guided tour"
  dialogLabel: string;         // "Tour guiado de la tienda" / "Store guided tour"
  steps: {
    welcome: TourStepCopy; search: TourStepCopy; categories: TourStepCopy;
    favorites: TourStepCopy; account: TourStepCopy; cart: TourStepCopy;
    preferences: TourStepCopy;
    productGallery: TourStepCopy; productColors: TourStepCopy; productSizes: TourStepCopy;
    productAddToCart: TourStepCopy; productCart: TourStepCopy;
  };
};
```

Textos fijos de los botones, según los criterios de HU-3:

- ES: "Anterior", "Siguiente", "Omitir tour", "Cerrar", "Finalizar".
- EN: "Back", "Next", "Skip tour", "Close", "Finish".

Los textos de cada paso los redacta `frontend-dev` a partir de la columna "Mensaje (intención)" de la spec (pregunta 7).

Resolución con fallback (`resolveTourDictionary(remoteTour: unknown, locale: string): Promise<TourDictionary>`):

1. `base` = diccionario local de `locale` si es `es` o `en`. Para cualquier otro idioma activo se usa el de `defaultLocale` (`"es"`).
2. Para cada clave hoja, se usa el valor remoto solo si es `string`, `trim()` no está vacío y su longitud es de 500 caracteres o menos. Si no, se usa el valor de `base`.
3. Nunca se usa el texto local de **otro** idioma base para un locale base (spec, pregunta 5).

`getDictionary` aplica `dictionary.tour = await resolveTourDictionary(remote?.tour, normalized)` en la rama remota. La rama local ya trae `tour` completo. El `locale` que se pasa siempre es el **solicitado**, no el del diccionario de reserva remoto. Así `/en` nunca muestra el tour en español aunque el remoto `en` falle y se use el remoto `es`.

Interpolación del progreso: `progress.replace("{current}", String(i + 1)).replace("{total}", String(size))`. Todo se renderiza como texto React, sin `dangerouslySetInnerHTML`.

### 4.3 Provider y hook (`src/providers/TourProvider.tsx`)

```ts
type TourProviderProps = { locale: string; dictionary: TourDictionary; children: React.ReactNode };

type TourContextValue = {
  ready: boolean;     // preferencia ya leída en cliente (false en SSR y en el primer render)
  enabled: boolean;   // interruptor
  running: boolean;   // tour visible
  startTour: () => void;                 // enabled=true, running=true (desde el paso 1)
  setEnabled: (value: boolean) => void;  // true -> startTour(); false -> enabled=false, running=false
  endTour: () => void;                   // running=false, enabled=false (finalizar/omitir/cerrar/Escape)
  dictionary: TourDictionary;
};
export function useTour(): TourContextValue; // lanza Error si se usa fuera del provider (comportamiento actual)
export function preloadTourRunner(): void;  // import() del chunk del runner
```

Comportamiento interno:

- `enabled` sale de `useSyncExternalStore(subscribeTourEnabled, readTourEnabled, getTourEnabledServerSnapshot)`. Mientras el valor sea `null`, `ready=false` y no hay auto-inicio.
- **Auto-inicio.** Se dispara con este efecto y dependencias `[ready, enabled, running, pathname]`: si `enabled && !running && isTourAutoStartAllowed(pathname, location.search)`, programa `requestIdleCallback(start, { timeout: 2000 })`, con `setTimeout(start, 2000)` como alternativa, y lo cancela en la limpieza. Quedan unos 3 s para descargar el chunk dentro del límite de 5 s de HU-5. La página ya es visible antes, porque el tour no se renderiza en SSR.
- **Runner.** `{running && <TourRunner variant={getTourVariant(pathname)} dictionary={dictionary} onEnd={endTour} />}` con `TourRunner = dynamic(() => import("@/components/tour/TourRunner"), { ssr: false })`. Como hay un único montaje, solo puede existir un popover.
- **FAB (HU-6).** Temporizador de 120 000 ms reiniciado por `pointerdown`, `pointermove`, `keydown`, `wheel`, `touchstart` y `scroll` (listeners `passive` con `AbortController`). Se renderiza `<TourHelpFab>` solo si `ready && enabled && !running && idle`. Al pulsarlo se llama a `startTour()`.

### 4.4 Anclas estables (`data-tour`)

| Clave | Elemento | Archivo |
|---|---|---|
| `search` | `<form>` de `SearchPanel` (instancias de escritorio y móvil) | `SiteHeader.tsx` |
| `categories` | `<nav>` de `MenuItemsNav`, que no se renderiza si `menuItems` está vacío | `SiteHeader.tsx` |
| `favorites` | `Link` de favoritos en `NavActions` | `SiteHeader.tsx` |
| `account` | botón disparador de `AccountMenu` | `AccountMenu.tsx` |
| `cart` | botón de carrito en `NavActions`. **No** en `FloatingCart`. | `SiteHeader.tsx` |
| `preferences` | botón del globo | `LocaleMenu.tsx` |
| `product-gallery` | `div` contenedor de `ProductDetailGallery` (línea ~459) | `ProductDetailView.tsx` |
| `product-colors` | contenedor de botones de color, solo si `product.colors.length > 0` | `ProductDetailView.tsx` |
| `product-sizes` | rejilla de tallas, solo si `availableSizes.length > 0` | `ProductDetailView.tsx` |
| `product-add-to-cart` | `AddToCartButton` mediante `dataTour` | `ProductDetailView.tsx` |

Las claves pueden repetirse en el DOM, cosa que un id no permite. `resolveVisibleAnchor(key)` recorre `document.querySelectorAll('[data-tour="key"]')` y devuelve el primero que cumpla `el.getClientRects().length > 0` y `getComputedStyle(el).visibility !== "hidden"`. Si no encuentra ninguno, devuelve `null`.

Definición de los pasos:

```ts
type TourStepDef = { key: keyof TourDictionary["steps"]; anchor: string | null; placement?: "bottom" | "center" };
general: welcome(null, center), search, categories, favorites, account, cart, preferences
product: productGallery, productColors, productSizes, productAddToCart, productCart(anchor "cart")
```

`buildTourSteps` se ejecuta **al iniciar** el runner. Los pasos con `anchor` sin elemento visible se descartan. El progreso usa el `size` filtrado, así que se cumple "refleja solo los pasos mostrados". El `target` de cada paso que queda es una función `() => resolveVisibleAnchor(anchor)`, por si el nodo se vuelve a crear. El paso de bienvenida usa `target: "body"` y `placement: "center"`.

### 4.5 Runner y tooltip (`components/tour/TourRunner.tsx`, `TourTooltip.tsx`)

Opciones de `useJoyride` (v3):

```ts
{
  run: true, continuous: true, steps, tooltipComponent: TourTooltip,
  locale: { back, close, last: finish, next, skip, nextWithProgress: next, open: dialogLabel },
  options: {
    buttons: ["back", "close", "primary", "skip"],
    skipBeacon: true, closeButtonAction: "skip",
    dismissKeyAction: false,    // Escape lo gestiona el runner (ver abajo)
    overlayClickAction: false,  // evita cierres ambiguos; se cierra solo con los botones o Escape
    zIndex: 10000, width: "min(380px, calc(100vw - 32px))",
    primaryColor: "var(--accent)", backgroundColor: "var(--surface)", textColor: "var(--text-primary)"
  },
  onEvent: (data) => { if (data.status === STATUS.FINISHED || data.status === STATUS.SKIPPED) onEnd(); }
}
```

- **Escape.** `keydown` en `document`. Si `key === "Escape"`, llama a `controls.skip("button_close")`, que termina en `onEnd`. Esto da el mismo efecto que "Cerrar" (HU-7).
- **`TourTooltip`.** Recibe `TooltipRenderProps`. `tooltipProps` (`role`, `aria-modal`) se vuelca en el contenedor con `aria-labelledby` apuntando al título. Contenido:
  - `step.title`, `step.content` y la línea de progreso (`aria-live="polite"`).
  - Botón "Anterior" (`backProps`), solo si `index > 0`.
  - Botón primario (`primaryProps`), con `dictionary.finish` si `isLastStep` y `dictionary.next` en los demás pasos.
  - "Omitir tour" (`skipProps`), oculto en el último paso.
  - "Cerrar" (`closeProps`).
  - Todos los botones tienen las clases `min-h-11 min-w-11` (44 px) y anillo `focus-visible`.
  - El texto y el `aria-label` de cada botón salen del diccionario. Se sobrescribe el `aria-label`/`title` que pone joyride para garantizar el idioma.

### 4.6 Interruptor en `LocaleMenu` (`components/tour/TourToggle.tsx`)

- Quitar `useTour().setRunTour`, el import de `HelpCircleIcon` y el bloque fijo "Tour Guiado / Aprende cómo usar la tienda / Iniciar tour".
- Sustituirlos por una tarjeta con el mismo estilo que Tema, Idioma y Moneda. Texto: `toggleTitle`, y debajo `toggleDescription` · (`enabled ? stateOn : stateOff`).
- Control: `<button type="button" role="switch" aria-checked={enabled} aria-label={toggleAriaLabel} data-testid="tour-toggle">`. Visualmente es igual a `LanguageToggle` (pista `w-[64px]`, pulgar que se desplaza) con área mínima de 44×44 px.
- `onClick`: si `!enabled`, llama a `onRequestClose()` (cierra el menú) y luego a `setEnabled(true)`. Si `enabled`, llama a `setEnabled(false)` y el menú sigue abierto para que se vea el cambio.
- `disabled` mientras `!ready`.
- `LocaleMenu` llama a `preloadTourRunner()` al abrir el menú, para que el inicio tarde 1 s o menos (HU-4).
- El bloqueo de clics fantasma que ya existe (`handleMenuCapture`, 450 ms) protege también el interruptor.

## 5. Seguridad

- **Autenticación y autorización.** No aplican. La funcionalidad es pública, solo de cliente, y no llama a endpoints nuevos.
- **Validación de entradas.**
  - `localStorage` se trata como entrada no confiable: solo `"1"` o `"0"` son válidos y cualquier otro valor activa la migración o el valor por defecto.
  - Los textos remotos del diccionario se validan por tipo y longitud (500 caracteres o menos) y se renderizan como texto React escapado, nunca como HTML.
  - Los selectores usan claves `data-tour` constantes del código, sin interpolar datos externos en `querySelectorAll`.
  - `window.location.search` solo se lee con `URLSearchParams.has`.
- **Secretos.** No hay. No se tocan `CF_ACCESS_*` ni otras variables de entorno.
- **Privacidad.** La preferencia es local al navegador. No se envía al servidor ni se añaden cookies o analítica (spec, pregunta 6).

## 6. Plan de implementación

Las tareas están ordenadas. `backend-dev` no tiene tareas: [Probable] el endpoint de i18n remoto no existe y la spec excluye editar los textos desde backend.

### frontend-dev

1. **F1, diccionario.** Crear `lib/tour-dictionary.ts` (tipo + `resolveTourDictionary`). Añadir `tour` al tipo `Dictionary` y aplicar el resolver en la rama remota de `getDictionary`. Añadir la sección `tour` completa en `dictionaries/es.ts` y `dictionaries/en.ts` con los textos de la sección 4.2.
2. **F2, preferencia.** Crear `src/lib/tour-preference.ts` según la sección 4.1, con migración y memoria si falla el storage.
3. **F3, rutas.** Crear `src/lib/tour-routes.ts` (`getTourVariant`, `isTourAutoStartAllowed`) usando `productDetailSlugs` y `routeSlugs.cart`.
4. **F4, anclas.**
   - Quitar los dos `id="tour-cart-icon"`.
   - Añadir los `data-tour` de la sección 4.4 en `SiteHeader.tsx`, `AccountMenu.tsx`, `LocaleMenu.tsx` (botón del globo) y `ProductDetailView.tsx`.
   - Añadir la prop `dataTour` a `AddToCartButton`.
5. **F5, pasos.** Crear `src/lib/tour-steps.ts` (`resolveVisibleAnchor`, `buildTourSteps`).
6. **F6, runner y tooltip.** Crear `components/tour/TourRunner.tsx` y `components/tour/TourTooltip.tsx` según la sección 4.5, con layout mobile-first que quepa en 360 px y botones de 44×44 px.
7. **F7, provider.**
   - Reescribir `src/providers/TourProvider.tsx` según la sección 4.3, con auto-inicio, FAB y `preloadTourRunner`.
   - Crear `components/tour/TourHelpFab.tsx` con texto y `aria-label` del diccionario.
   - Mover `HelpCircleIcon` a `components/icons`.
8. **F8, montaje.** Quitar `TourProvider` de `app/layout.tsx`. En `app/[locale]/layout.tsx`, quitar `LazyGuidedTour` y su import, y envolver el contenido en `<TourProvider locale dictionary={dictionary.tour}>`.
9. **F9, interruptor.** Crear `components/tour/TourToggle.tsx` e integrarlo en `LocaleMenu.tsx` según la sección 4.6, accesible con teclado (Enter y Espacio nativos del `<button>`) y con contraste AA en ambos temas.
10. **F10, limpieza.** Borrar `components/GuidedTour.tsx`, `components/ui/LazyGuidedTour.tsx`, `components/ui/GuidedTour.tsx` y `__tests__/components/LazyGuidedTour.test.tsx`. Comprobar con Grep que no queda ninguna referencia a `kelor-tour-seen` fuera de la migración, ni a `tour-cart-icon` o `LazyGuidedTour`. Ejecutar `npm run lint` y `npm run build`.

### qa-engineer

Framework: Jest 30 + @testing-library/react 16 sobre jsdom (`npm test`). En jsdom, `getClientRects` devuelve una lista vacía, así que hay que simularlo por elemento para probar la visibilidad. `react-joyride` se simula con `jest.mock` en las pruebas del provider. El runner se prueba con un `useJoyride` simulado que expone `controls`.

11. **Q1, `__tests__/lib/tour-preference.test.ts`.**
    - Sin claves: devuelve `true`.
    - `"0"` y `"1"` se respetan.
    - Cada clave antigua por separado: devuelve `false`, escribe `"0"` y elimina las claves antiguas.
    - Valor inválido: se migra.
    - `Storage.prototype.getItem` y `setItem` lanzan: sin excepción, valor en memoria y `write` seguido de `read` coherentes.
12. **Q2, `__tests__/lib/tour-routes.test.ts`.**
    - `/es/producto/ABC` y `/en/product/ABC` dan `product`.
    - `/es/catalogo` y `/es` dan `general`.
    - `/es/carrito`, `/en/cart` y `?APRO=X` no se auto-inician.
    - `/es` sí se auto-inicia.
13. **Q3, `__tests__/lib/tour-dictionary.test.ts`.**
    - Sin remoto: diccionario local del mismo idioma.
    - Remoto parcial: relleno clave a clave.
    - Cadenas vacías o no-string: se descartan.
    - `fr`: textos en `es`.
    - `en` nunca recibe textos `es`.
    - Paridad de claves entre `es` y `en`, sin valores vacíos.
    - Los botones ES no contienen `Next|Back|Last|Skip|Close` y los EN no contienen `Siguiente|Anterior|Omitir|Cerrar|Finalizar`.
14. **Q4, `__tests__/lib/tour-steps.test.ts`.**
    - Con las 6 anclas visibles, `general` da 7 pasos en el orden de HU-1.
    - Si falta `categories` o es invisible, da 6 pasos.
    - Si hay dos `cart` y solo el segundo es visible, el `target` resuelve al segundo.
    - `product` sin `product-colors` da 4 pasos.
15. **Q5, `__tests__/components/TourTooltip.test.tsx`.**
    - Paso 1 sin "Anterior".
    - Último paso con "Finalizar"/"Finish".
    - Progreso "Paso 2 de 7"/"Step 2 of 7".
    - Botones con clases `min-h-11 min-w-11`.
    - En ES/EN no aparece ningún texto del otro idioma.
16. **Q6, `__tests__/components/TourProvider.test.tsx`** (con `jest.useFakeTimers`).
    - Primera visita en `/es`: el runner se monta antes de 5 s.
    - En `/es/carrito`: no se monta, y sí al cambiar `pathname` a `/es`.
    - Con `enabled=false`: no hay auto-inicio.
    - `endTour` persiste `"0"`.
    - `setEnabled(true)` monta el runner aunque existan las claves antiguas.
    - El FAB aparece a los 120 s solo con `enabled=true` y su texto es el del diccionario.
17. **Q7, `__tests__/components/LocaleMenuTourToggle.test.tsx`.**
    - Existe el switch con `aria-checked`.
    - La etiqueta está en `/es` y `/en`.
    - Activarlo cierra el menú y llama a `startTour`.
    - Desactivarlo cambia `aria-checked` a `false`.
18. **Q8, `__tests__/components/TourRunner.test.tsx`.**
    - Escape llama a `controls.skip`.
    - Los eventos con estado `finished` y `skipped` llaman a `onEnd`.
19. **Q9, QA manual en `docs/qa/onboarding-tour.md`.**
    - Chromium a 1280 px y 360 px, en `/es` y `/en`, recorriendo el 100 % de los pasos.
    - Activar el interruptor 10 veces (1 s o menos), también con las claves antiguas presentes.
    - 10 recargas para comprobar la persistencia.
    - Navegación privada con storage bloqueado.
    - axe en el menú del globo y en el tooltip.
    - Opcional: crear `frontend/e2e/onboarding-tour.spec.ts` con Playwright, si se dispone del backend local.
20. **Q10, README.** Sustituir la sección "Tour Guiado" de `frontend/README.md`, que hoy es incorrecta. Documentar:
    - Anclas `data-tour` y cómo añadir un paso.
    - Clave `kelor_tour_enabled` y la migración.
    - Sección `tour` del diccionario y su fallback.
    - JSDoc en `useTour`, `readTourEnabled`, `writeTourEnabled`, `resolveTourDictionary` y `buildTourSteps`.

## 7. Riesgos y consecuencias

**Positivas**

- [Seguro] Un único montaje del runner elimina la posibilidad de dos popovers y la duplicidad de ids.
- [Seguro] El chunk de react-joyride solo se descarga cuando el tour se ejecuta o al abrir el menú del globo. Se mantiene el objetivo de rendimiento del ADR 004.
- [Seguro] Al resolver la visibilidad en tiempo de ejecución, una sola definición de pasos sirve para escritorio y móvil.
- [Probable] El `tooltipComponent` propio facilita futuras traducciones y ajustes visuales sin depender de cambios de la librería.

**Negativas o riesgos**

- [Probable] Los visitantes con las claves antiguas no verán el tour nuevo salvo que lo activen. Es intencionado (spec, pregunta 4).
- [Probable] Si la ficha de producto muestra solo los 5 pasos de producto, alguien que entra por primera vez directamente a una ficha y la termina no verá el tour general. Mitigación: cambio de una línea en `buildTourSteps` si el dueño lo pide.
- [Probable] Con el storage bloqueado, el tour se auto-inicia en cada recarga completa, porque no hay dónde persistir que se cerró. Es el comportamiento aceptado por la spec ("durante la visita actual").
- [Especulando] En redes muy lentas, la primera descarga del chunk puede acercarse al límite de 5 s (HU-5) o de 1 s (HU-4). Mitigación: precarga al abrir el menú y `requestIdleCallback` con `timeout` de 2 s. QA lo mide en Q9.
- [Probable] Si la página cambia de layout mientras el tour está activo (por ejemplo, un header que se oculta al hacer scroll), Floating UI recoloca el tooltip. Si el ancla desaparece, joyride emite `error:target_not_found` y avanza.
- [Seguro] Hay que borrar `LazyGuidedTour.test.tsx`. La suite cambia de forma consciente y no por pérdida de cobertura, porque Q1 a Q8 la reemplazan.
- [Probable] El FAB puede aparecer en carrito o checkout si el interruptor sigue activado. Lo exige HU-6 tal como está escrita. Si molesta en la compra, se excluye con `isTourAutoStartAllowed`.

ADR listo para aprobación del dueño

---
Proyecto: [[KOC]]

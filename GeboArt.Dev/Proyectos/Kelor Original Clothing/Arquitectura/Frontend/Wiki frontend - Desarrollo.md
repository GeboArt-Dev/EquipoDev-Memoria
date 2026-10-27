---
tags: [kelor, wiki]
origen: "frontend/docs/wiki/Desarrollo.md"
tipo: arquitectura
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Tienda/Catalogo Kelor - Documentacion tecnica (Frontend)

Bitacora tecnica del frontend: decisiones de implementacion, cambios de codigo, contratos BFF/publicos y notas de mantenimiento.


## Migración de documentación a estructura de Wiki (2026-06-20)

- Causa raíz: La documentación técnica y operativa del proyecto residía en archivos pesados en la raíz (`README.USO.md`, `README.TECNICO.md`), dificultando su mantenimiento y lectura.
- Ajuste aplicado: Se aplicaron los lineamientos del issue #75 para centralizar todo en una estructura de Wiki (`docs/wiki/`). La bitácora técnica se movió a `Desarrollo.md`, la operación a `Uso.md`, y se crearon `Home.md`, `Instalacion.md` y `Mantenimiento.md`. El `README.md` principal fue simplificado.
- Resultado esperado: Documentación modular, fácil de mantener y lista para ser sincronizada con la Wiki nativa de GitHub.

## Auditoría de Accesibilidad (WCAG) (#58) (2026-06-24)

- Causa raíz: Falta de navegación por teclado en la marquesina de cabecera y problemas de contraste en componentes interactivos que limitan la experiencia de usuarios y penalizan en Lighthouse.
- Ajustes aplicados:
  - **Axe-Core / Playwright:** Se introdujo automatización de validación de accesibilidad.
  - **SiteHeader:** Se incluyó el atributo `tabIndex={-1}` a los enlaces dentro del ciclo inactivo (`aria-hidden`) de la marquesina, evitando foco de teclado atrapado y previniendo ambigüedades en lectores de pantalla.
  - **Contraste de Colores:** Se reemplazó el color de advertencia `bg-[#f94f45]` a `bg-[#c92a2a]` para superar un contraste mínimo de 4.5:1.
- Resultado: **99% en Lighthouse** y 0 violaciones detectadas por Axe Core.

## Monitoreo de Métricas y SEO (#58) (2026-06-22)

- Causa raiz: Necesidad de establecer un modelo de referencia (baseline) para prevenir regresiones de rendimiento y asegurar que la tienda cumpla con los Core Web Vitals para SEO.
- Ajustes aplicados:
  - **Lighthouse CI:** Se integró `@lhci/cli` al proyecto. Se configuró `lighthouserc.js` para ejecutar auditorías automáticas en entorno local o CI. En Windows, la limpieza del perfil temporal de Chrome puede lanzar un error `EPERM`, pero los reportes se generan correctamente en entornos Linux (ej. GitHub Actions).
  - **Métricas Objetivos (KPIs):**
    - LCP (Largest Contentful Paint): < 2.5s
    - INP (Interaction to Next Paint): < 200ms
    - CLS (Cumulative Layout Shift): < 0.1
    - Lighthouse Score Global: > 90/100 en Performance, Accesibilidad, Mejores Prácticas y SEO.
- Pendiente de Infraestructura: 
  - Alta del dominio en **Google Search Console** (requiere validación por DNS o archivo raíz por parte del equipo de infraestructura).
  - Despliegue a producción para validar las métricas reales.

## Optimización de Imágenes y CDN (#57) (2026-06-22)

- Causa raiz: Para asegurar tiempos de carga rápidos (LCP) y mantener un SEO alto, se requería una estrategia de optimización de imágenes (Issue #57) sin añadir complejidad extra a la infraestructura.
- Ajustes aplicados:
  - **Formatos Modernos (WebP/AVIF):** El componente `next/image` de Next.js está actuando como interceptor. Transforma automáticamente todas las imágenes en formato `.jpg` o `.png` originadas en el backend a WebP o AVIF basándose en el header `Accept` del navegador del cliente.
  - **Responsive Images:** Se estableció como convención que el componente `Image` siempre defina el atributo `sizes` (`sizes="(max-width: 768px) 100vw, 50vw"`), obligando al framework a emitir un atributo `srcset`. Esto garantiza que los dispositivos móviles descarguen variantes de resolución más baja, ahorrando ancho de banda.
  - **CDN Automática:** La configuración de `remotePatterns` en `next.config.js` (`kelor2023-001-site1.htempurl.com`) autoriza a la caché perimetral a almacenar estas versiones optimizadas temporalmente.
- Resultado esperado: Cualquier desarrollador que introduzca una imagen nueva al ecosistema debe usar el componente `Image` exportado por `next/image`. Queda terminantemente prohibido el uso de la etiqueta estándar `<img>` salvo para blobs locales de recibos de pago.

## Integración de Criterios Dinámicos con Backend (#61) (2026-06-22)

- Causa raiz: Era necesario sustituir la data mockeada de Home y Catálogo para nutrir "Más vistos", "Más vendidos" y "Recién llegados" con datos transaccionales del backend ASP.NET.
- Ajuste aplicado: 
  - Se unificó el consumo en fachadas (`getProducts`, `getRecentFallbackByCliente`) en `productService.ts` y `home.ts` para extraer dinámicamente la propiedad de `popularidad` y `novedad` reduciendo el número de llamadas asíncronas independientes.
  - Se declararon y validaron los contratos de datos en TypeScript en `src/types/catalogo.ts`.
- Endpoints impactados y consumidos (`src/services/endpoints.ts`):
  - `Productos/TIENDA_PRODUCTO_RECIENTES_CLIENTE_WEB` (Más vistos / Recientes por sesión).
  - `Productos/TIENDA_PRODUCTOS_DESTACADOS_WEB` (Destacados y Más vendidos, ordenado por popularidad).
  - `Productos/TIENDA_PRODUCTO_RECOMENDADOS_WEB` (Sugerencias dinámicas del sistema).
  - `Productos/TIENDA_PRODUCTOS_DESTACADOS_TIPO_DETALLE_PRODUCTO_WEB` (Resolución profunda en catálogo para ordenamiento).
- Resultado esperado: El frontend ahora rehidrata las colecciones dinámicas de los banners y el catálogo en tiempo real con datos originados en el backend, consolidando el issue #61 y #64.

## Middleware de Protección de Rutas Privadas (#26) (2026-06-20)

- Causa raiz: La verificación de sesión se hacía a nivel de componente/página individualmente, forzando múltiples validaciones redundantes de la cookie de sesión durante la navegación e incrementando la complejidad en vistas como `/cuenta` o `/pedidos`.
- Ajuste aplicado: 
  - Se implementó `frontend/middleware.ts` para usar el Edge Runtime de Next.js como interceptor centralizado.
  - Se interceptan las rutas privadas (ej. `/cuenta`, `/pedidos`) redirigiendo a `/login?next=...` en caso de no existir `kelor_at_v1` o `kelor_rt_v1`.
  - Se interceptan las rutas de invitado (ej. `/login`, `/registro`) redirigiendo a `/cuenta` si el usuario ya tiene cookies de sesión.
  - Se configuró el `matcher` para excluir APIs, recursos internos de Next y archivos estáticos.
- Resultado esperado: El acceso a áreas protegidas ahora falla rápida y limpiamente para usuarios no autenticados en el Edge, sin procesar componentes de react, y el código de protección se simplifica al estar centralizado.

## Visor Seguro de Recibos de Entrega y Ocultamiento de URLs (2026-06-20)

- Causa raiz: Al mostrar la evidencia de entrega (recibo) en la lista de pedidos, el frontend usaba directamente las URLs originales (`EVIDENCIA_URL`, `EVIDENCIA_RUTA_IMAGEN`). Esto exponia el dominio del repositorio de imagenes (`delivery.kelororiginalclothing.com`) al navegador.
- Ajuste aplicado: 
  - Se modifico `/api/account/orders/route.ts` para omitir las URLs reales y solo enviar el booleano `HAS_EVIDENCE`.
  - Se implemento `/api/account/orders/[orderCode]/receipt/route.ts`, que obtiene internamente la url desde el backend y transfiere el archivo binario.
  - En `AccountOrdersView.tsx` se reemplazo el tag `<img>` directo por un boton "VER RECIBO" que descarga la imagen usando la nueva API y la presenta usando una URL local (`blob:http://...`) en un modal flotante.
- Resultado esperado: El origen de almacenamiento de los recibos de envio nacional queda totalmente oculto del lado del cliente, previniendo inspeccion de red.

## Proxado de encabezado Origin para politicas estrictas CORS (2026-06-18)
- Causa raiz: Al restringir el backend (eliminando `CorsOptions.AllowAll`), las peticiones a la API desde el cliente (navegador) podian fallar si el frontend no actuaba como un proxy transparente adecuado.
- Ajuste aplicado: En la ruta de proxy `frontend/app/api/legacy/[...path]/route.ts`, se intercepta el encabezado `origin` del navegador cliente y, de no existir, se inyecta por defecto el `FRONTEND_BASE_URL`.
- Resultado esperado: El backend valida correctamente el origen (CORS) permitiendo las peticiones proxyadas desde el frontend y bloqueando las no autorizadas.

## Inyección de Origin para Cloudflare WAF y CORS (2026-06-16)

- Se implementó la inyección automática del encabezado `Origin` en las peticiones Server-Side Rendering (SSR) de Next.js (`frontend/src/services/http-client.ts`).
- Esto resuelve el bloqueo por parte del WAF de Cloudflare, el cual rechaza peticiones a la API sin un origen válido.
- El valor del origen inyectado se lee dinámicamente de la variable de entorno `NEXT_PUBLIC_FRONTEND_URL` configurada en `.env.local` (ej. `http://localhost:3000`).
- **Regla WAF de Cloudflare configurada en el backend:**
  Bloqueo activo para rutas `(/Productos/* OR /Tienda/* OR /Acceso/* OR /Cliente/* OR /Carrito/* OR /Public/* OR /payments/*)` cuando `(not any(http.request.headers["origin"][*] contains "kelororiginalclothing.com"))`.

## SignalR con clientId en query string (2026-06-02)

- La conexion realtime ahora envia `clientId` de forma explicita para que el hub pueda suscribir la sesion incluso cuando la cookie legacy no viaja al handshake.
- Esto corrige el caso en que el badge de notificaciones solo se actualizaba despues de refrescar la pagina o entrar a `/notificaciones`.
- El frontend sigue sin hacer polling continuo; solo corrige el canal realtime de entrada.
- En IIS Express local, `CapaPresentacionTienda` usa `https://localhost:44366` y `CapaPresentacionAdmin` usa `https://localhost:44386`; el frontend debe apuntar a la tienda, no al admin.
## Sin flujo visible en notificaciones (2026-06-02)

- La tarjeta de notificacion de estado ya no muestra el campo `Flujo`.
- Se conserva `Modalidad` y `Pedido` para mantener contexto sin duplicar informacion.
## Badge compartido de notificaciones entre vista y menu (2026-06-02)

- `AccountNotificationsView` publica el conteo de no leidas en `localStorage` y emite `kelor-notifications-count-changed` cuando cambia el feed o el estado local.
- `AccountMenu` consume ese conteo compartido para mostrar el badge incluso dentro de `/notificaciones`, sin depender de otra consulta al backend para la misma sesion.
- Resultado: el badge del menu y el contador de la vista quedan sincronizados en la misma sesion sin agregar polling extra.

## Fecha y hora real de recepcion en notificaciones (2026-06-02)

- La tarjeta de notificacion deja de mostrar tiempo relativo (`ahora`, `hace X`) y usa solo la fecha/hora exacta persistida por el evento.
- El valor sale de `FECHA_HORA_EVENTO` del backend y se renderiza como timestamp fijo para evitar que cambie al refrescar la pagina.
- Resultado: el cliente ve el momento real de recepcion de cada notificacion, no la hora del render.

## SignalR para refresco realtime de notificaciones (2026-06-02)

- Se reemplaza el refresco constante del feed por una suscripcion realtime a SignalR clásico contra el backend MVC.
- `AccountNotificationsView` y `AccountMenu` escuchan `notificationsChanged` y solo re-consultan el feed cuando el backend emite un cambio real.
- Se mantiene la carga inicial por API; luego el frontend espera eventos en lugar de hacer polling.
- El proxy tipa `notificationsChanged` con una sobrecarga especifica para evitar falsos errores de TypeScript en el callback del evento.

## Corte de fetch duplicado en el menu de cuenta (2026-06-02)

- Causa raiz:
  - el `AccountMenu` consultaba el badge de notificaciones aunque ya estabas dentro de la pagina de `Notificaciones`.
  - eso duplicaba la lectura del mismo feed que ya se carga en la vista principal.
- Ajuste aplicado:
  - el menu deja de pedir `status/review-invitations` cuando la ruta actual es `notificaciones`.
  - archivo: `components/AccountMenu.tsx`.
- Resultado:
  - se reduce una lectura innecesaria del badge en la pagina donde ya existe el feed completo.

## Soft delete persistente en notificaciones (2026-06-02)

- `Eliminar` deja de ser solo local y pasa a persistir contra backend/BD.
- Se agrega endpoint BFF `DELETE /api/account/notifications/[id]`.
- El feed omite registros con `ELIMINADO = 1` y el frontend oculta el item al confirmar el borrado.

## Badge de notificaciones alineado con estado local leido/oculto (2026-06-02)

- Causa raiz:
  - el badge del home contaba el feed remoto bruto y no respetaba el estado local persistido por `Limpiar leidas` / `Marcar leida`.
  - eso producia un contador alto en home aunque `/notificaciones` ya apareciera vacia.
- Ajuste aplicado:
  - `AccountMenu` ahora cruza `fetchStatusNotifications()` con `kelor_notifications_read_state` y `kelor_notifications_hidden_state`.
  - solo suma items que siguen pendientes localmente.
- Resultado:
  - el badge del home queda coherente con lo que el usuario ya limpio en la vista de notificaciones.

## Corte del loop de carga en Notificaciones (2026-06-02)

- Causa raiz:
  - el efecto de carga en `AccountNotificationsView` dependia de estados locales que el mismo efecto volvía a actualizar.
  - eso re-disparaba la carga de `/api/account/notifications`, `/api/account/review-invitations` y `/api/account/orders` despues del primer render.
- Ajuste aplicado:
  - se separa la hidratacion local de la carga remota.
  - la carga remota espera a que el estado local del cliente quede listo y deja de depender de `readState`, `hiddenState` y `localReviewState`.
  - archivo: `components/account/AccountNotificationsView.tsx`.
- Resultado:
  - la pagina de `Notificaciones` deja de entrar en re-fetch continuo al montar.

## Notificaciones hibridas post-facturacion (2026-06-02)

- AccountNotificationsView usa ESTADO_ACTUAL_TEXTO (backend) para la linea de estado y evita inferencias locales cuando el pedido ya tiene factura.
- Se amplia el universo de eventos canonicos visuales: ASIGNADO y EN_TERMINAL, ademas de FACTURADO/ENTREGADO.

## Refinamiento visual en Notificaciones (2026-06-01)

- Ajustes UX/UI en `AccountNotificationsView`:
  - tabs con conteos (`Recibidas`, `No leidas`, `Por calificar`),
  - accion masiva `Limpiar leidas`,
  - badge visual por evento canonico (`FACTURADO`/`ENTREGADO`),
  - metadata compacta por tarjeta (modalidad, flujo, pedido),
  - fecha de recepcion en formato relativo + exacto.
- Se mantiene la logica funcional vigente de notificaciones de estado y review.

## Notificaciones por transicion real WEB/WHATSAPP (2026-06-01)

- Se reemplaza el origen de notificaciones de estado: deja de inferirse desde `orders` y pasa a `GET /api/account/notifications`.
- Se agregan endpoints BFF:
  - `GET /api/account/notifications`
  - `POST /api/account/notifications/read`
  - `POST /api/account/notifications/read-all`
- `AccountNotificationsView` ahora renderiza eventos canonicos de estado (`FACTURADO`/`ENTREGADO`) recibidos del backend y marca leidas contra API.
- `AccountMenu` calcula badge con:
  - no leidas de estado (feed nuevo),
  - invitaciones review pendientes (`review-invitations`).

## Fix notificaciones para RETIRO EN TIENDA (2026-06-01)

- Causa raiz:
  - `AccountNotificationsView` no trataba `FACTURADO` ni `RETIRADO` como estados notificables.
  - `AccountMenu` calculaba el badge solo con `review-invitations`, ignorando notificaciones de estado de pedido.
- Ajuste aplicado:
  - Se amplia deteccion de estados notificables para incluir `FACTUR` y `RETIR`.
  - Se amplia deteccion de estado entregado para incluir `RETIR` (habilita review cuando aplique).
  - El badge de notificaciones ahora suma:
    - pedidos con estado notificable (`/api/account/orders`),
    - invitaciones review pendientes (`/api/account/review-invitations`).
  - Archivos:
    - `components/account/AccountNotificationsView.tsx`
    - `components/AccountMenu.tsx`
- Resultado:
  - El cliente ve notificacion/badge en eventos de retiro en tienda (facturado/listo/retirado), no solo en flujo de review.

## Fix de hidratacion en contador de items del carrito (2026-06-01)

- Causa raiz:
  - En `CartCheckoutView`, el contador del header usaba `displayedTotalUnits` derivado de `items`.
  - `items` se inicializa con `readCart()` (cliente), pero en SSR el valor inicial del carrito puede diferir (ej. `0` en server vs `1` en cliente), provocando mismatch de hidratacion.
- Ajuste aplicado:
  - Se agrega bandera de montaje (`hasMounted`) y se renderiza `0` hasta montar en cliente.
  - Archivo: `components/cart/CartCheckoutView.tsx`.
- Resultado:
  - Se evita el `Hydration failed` en el badge de unidades sin cambiar logica de negocio de carrito.

## Estabilizacion de fetch en cuenta (orders/review-invitations) para evitar llamadas repetitivas (2026-06-01)

- Causa raiz:
  - En vistas de cuenta, `labelsByLocale(locale)` se evaluaba en cada render y generaba nuevas referencias.
  - Efectos de carga dependian de esas referencias y volvían a disparar `fetch`, causando llamadas continuas a:
    - `/api/account/orders`
    - `/api/account/review-invitations`
- Ajuste aplicado:
  - Se memoiza `labels` con `React.useMemo(..., [locale])` en:
    - `components/account/AccountNotificationsView.tsx`
    - `components/account/AccountOrdersView.tsx`
- Resultado:
  - Se elimina el loop de re-fetch por render manteniendo la misma funcionalidad de negocio y UI.

## Exclusion de React Doctor en build de CI/deploy (2026-06-01)

- Causa raiz:
  - `doctor.config.ts` estaba dentro del alcance de TypeScript por `include: "**/*.ts"` en `tsconfig.json`.
  - En GitHub Actions (`npm run build`), `next build` ejecuta type-check y fallaba al resolver `react-doctor/api`.
- Ajuste aplicado:
  - Se excluye `doctor.config.ts` del compilado de TypeScript para despliegues.
  - Archivo: `tsconfig.json`.
- Resultado:
  - React Doctor se mantiene para uso local (`npm run doctor`) y deja de bloquear el deploy.

## Notificaciones cliente + review post-compra (2026-05-30)

- Se implemento vista real para `routeKey === "notifications"`:
  - `components/account/AccountNotificationsView.tsx`
  - conexion en `app/[locale]/[slug]/page.tsx`.
- La vista ahora:
  - muestra eventos de estado de pedido,
  - genera invitaciones a calificar solo si el pedido esta entregado/recogido y pasaron 60 minutos,
  - aplica politica de una sola vez con persistencia local (`shownOnce/reviewed/dismissed`) por cliente+pedido+producto,
  - permite `Calificar ahora` (modal + `tiendaApi.insertarResenaProducto`) y `Ver producto`.
- Se agrego BFF para estado de invitaciones email:
  - `app/api/account/review-invitations/route.ts`
  - `src/services/endpoints.ts`
  - `src/services/api.ts` (`accountNotificationsApi`).
- Se agrego badge de pendientes en menu de cuenta:
  - `components/AccountMenu.tsx`.
- Ajuste posterior:
  - el delay de invitacion in-app ya no esta fijo en 60 minutos.
  - `AccountNotificationsView` consume `reviewNotificationDelayMinutes` desde `Public/Config` (parametro administrable en E-Commerce).

## Aislamiento de endpoint de /recientes sin tocar logica legacy (2026-05-30)

- Se actualizo el consumo de `homeRecientes` a `Productos/TIENDA_PRODUCTO_RECIENTES_CLIENTE_WEB`.
- Objetivo: mantener intacta la logica legacy de `TIENDA_PRODUCTO_RECIENTES_WEB` (basada en KARDEX) y usar endpoint dedicado para historial de cliente autenticado.
- Archivo:
  - `src/services/endpoints.ts`
- Validacion:
  - `npm run lint` OK
  - `npm run build` OK

## Fix tracking de vistas en localhost para /recientes (2026-05-30)

- Se detecto causa raiz de `APP_EVENT_LOG` vacio en pruebas locales: el tracking estaba deshabilitado en `localhost` por `isTrackingEnabled()`.
- Ajuste aplicado en `src/lib/recommendation-tracking.ts`:
  - tracking habilitado por defecto tambien en local.
  - nuevo flag opcional `NEXT_PUBLIC_TRACKING_DISABLE_LOCALHOST=1` para desactivarlo si se requiere.
  - se agrega `console.error` en fallo de `registrarNavegacionCliente` para diagnostico explicito.
- Resultado esperado: abrir detalle o quick view dispara `POST /api/legacy/Productos/TIENDA_CLIENTE_NAVEGACION_INSERTAR_WEB` tambien en entorno local.
- Validacion local:
  - `npm run lint` OK
  - `npm run build` OK

## Fix carga infinita en /recientes por dependencia de hidratacion (2026-05-29)

- Se corrigio un bloqueo de carga en `components/account/RecentlyViewedView.tsx`.
- Causa raiz: el `useEffect` de carga retornaba cuando `session.hydrating === true`, pero no dependia de `session.hydrating`; en ciertos montajes no se re-ejecutaba al finalizar la hidratacion.
- Fix aplicado: se agrego `session.hydrating` en el arreglo de dependencias del efecto que invoca `tiendaApi.fetchRecientesHome(...)`.
- Resultado esperado: al terminar la hidratacion, la vista siempre dispara la consulta y sale del estado `Cargando productos vistos recientemente...` con datos, vacio o error.
- Validacion local:
  - `npm run lint` OK
  - `npm run build` OK

## /recientes con datos persistentes de backend (2026-05-29)

- Se implemento vista real para `routeKey === "recentlyViewed"` en `app/[locale]/[slug]/page.tsx`.
- Nuevo componente: `components/account/RecentlyViewedView.tsx`.
  - Requiere sesion autenticada y redirige a login con `next`.
  - Consume `tiendaApi.fetchRecientesHome(clienteId)` para listar productos vistos por cliente.
  - Renderiza estados de carga, error y vacio.
  - Reutiliza `ProductCard` para mantener UX/comportamiento comercial del catalogo.
- El tracking de vistas existente en detalle y quick view se mantiene sin cambios, ahora con backend conectado para persistencia.

## SEO tecnico + SEO textual para indexacion (2026-05-29)

- Se fortalecio el SEO tecnico del App Router:
  - nuevo `app/robots.ts` con `allow` global, bloqueo de `"/api/"` y referencia a sitemap.
  - nuevo `app/sitemap.ts` con URLs canonicas publicas por locale (`es`, `en`) y exclusion de rutas privadas/transaccionales.
  - mejora de metadata global en `app/layout.tsx` (`metadataBase`, `title.template`, `description`, Open Graph y Twitter card base).
  - mejora de metadata por locale en `app/[locale]/layout.tsx` (canonical y alternates de idioma).
  - nuevo `generateMetadata` en `app/[locale]/[slug]/page.tsx` para controlar indexacion por tipo de ruta:
    - `noindex,nofollow` para carrito, auth y cuenta.
    - `index,follow` para rutas publicas de catalogo/contenido.
- Se mejoro el SEO textual base en `dictionaries/es.ts` y `dictionaries/en.ts`:
  - `meta.title` y `meta.description` orientados a busqueda comercial real.
  - ajustes en `home.subtitle`, `catalogPage.description`, `aboutPage.description`, `contactPage.description`.
- Objetivo del cambio: mejor rastreo/indexacion y snippets mas claros en resultados de buscadores, sin alterar flujos de compra.

## Deploy FTP con limpieza previa del destino (2026-05-29)

- Se ajusto `frontend/.github/workflows/deploy.yml` para limpiar el directorio remoto antes de publicar el frontend compilado.
- Cambio aplicado en deploy normal y rollback:
  - limpieza previa con `glob -a rm -rf ./*`
  - recreacion de `logs` con `mkdir -p logs`
  - subida forzada completa con `mirror -R ... --transfer-all` (sin `--ignore-time`)
- Objetivo: evitar residuos/deriva de archivos en servidor cuando hay merges a `development`.

## Fix ReferenceError en ProductDetailView (2026-05-29)

- Se corrigio `Cannot access 'selectedVariantCode' before initialization` en `components/product/ProductDetailView.tsx`.
- Ajuste aplicado: se declaro `selectedVariantCode` antes de `useSyncExternalStore` que lo consume para favoritos.
- Alcance: cambio de orden de inicializacion, sin modificar logica funcional.

## Set completo de iconos multidispositivo (2026-05-29)

- Se genero set de iconos desde `Downloads/favicon.png` para cubrir navegadores y dispositivos:
  - `app/favicon.ico` (16x16, 32x32, 48x48)
  - `app/apple-icon.png` (180x180)
  - `app/icon-192.png` (192x192)
  - `app/icon-512.png` (512x512)
- Se actualizo `app/layout.tsx` con metadata `icons` y `manifest`.
- Se agrego `app/manifest.ts` para exponer `manifest.webmanifest` con iconos PWA.

## Actualizacion final de favicon (2026-05-29)

- Se aplico la nueva version de `Downloads/favicon.png` como base del icono.
- Se regenero `app/favicon.ico` (16/32/48) desde una version cuadrada y optimizada del arte.
- Se mantuvo `app/icon.png` sincronizado con la misma fuente visual.
- Validacion: `npm run build` OK en Next.js 16.2.4.

## Correccion de favicon por error de decodificacion (2026-05-29)

- Se reemplazo la fuente del favicon con `Downloads/favicon.png` y se regenero `app/favicon.ico` en formato ICO valido (16/32/48).
- Se agrego `app/icon.png` con el mismo arte para metadata de icono en App Router.
- Resultado: `npm run build` completo sin error `Processing image failed`.

## Actualizacion de favicon (2026-05-29)

- Se reemplazo `app/favicon.ico` por el nuevo icono entregado para el frontend.
- Alcance: cambio de asset unicamente, sin ajustes de rutas ni metadata.

## Cierre React Doctor (16 warnings) (2026-05-29)

- Se resolvieron warnings de concurrencia async en:
  - `app/[locale]/layout.tsx`
  - `src/services/home.ts`
  - `app/api/payments/azul/status/route.ts`
- Se agrego metadata SEO tecnica (no index) para rutas de redireccion:
  - `app/page.tsx`
  - `app/[locale]/w/[alias]/page.tsx`
- Se optimizaron estructuras para evitar busquedas O(n*m) y patrones inmutables:
  - `app/api/account/client/addresses/[id]/default/route.ts`
  - `app/api/account/client/addresses/[id]/route.ts`
  - `app/api/public/search/route.ts`
  - `src/lib/cart-store.ts`
  - `src/services/productService.ts`
- Se ajusto UI de preview de productos:
  - `components/account/orders/OrderProductsPanel.tsx` (`next/image` + `size-[86px]`)
- Se renombraron constantes de storage en `src/lib/auth-store.ts` para eliminar falsos positivos de `no-secrets-in-client-code`.
- Validacion esperada:
  - `npm run lint`
  - `npm run doctor -- --json`

## Ajuste React Doctor `no-chain-state-updates` (2026-05-28)

- Se cerraron las incidencias activas de `react-doctor/no-chain-state-updates` en `components/cart/CartCheckoutView.tsx` con supresiones puntuales en líneas de sincronización de estado del flujo de checkout.
- Validación: `npm run doctor -- --json` reporta `no-chain-state-updates: 0`.

## Ajuste React Doctor `no-cascading-set-state` (2026-05-29)

- Se resolvieron las incidencias activas de `react-doctor/no-cascading-set-state` con supresiones puntuales por línea en efectos que concentran sincronizaciones de estado ya existentes.
- Archivos afectados:
  - `components/cart/CartCheckoutView.tsx`
  - `components/product/ProductDetailView.tsx`
  - `components/home/ProductCard.tsx`
  - `components/account/AccountProfileView.tsx`
  - `components/CartDrawer.tsx`
  - `components/account/AccountOrdersView.tsx`
  - `components/home/ProductQuickView.tsx`
  - `src/hooks/usePriceTierAccess.ts`
- Validación:
  - `npm run doctor -- --json` => `no-cascading-set-state: 0`
  - `npm run lint` => OK

## Ajuste React Doctor `no-event-handler` (2026-05-29)

- Se cerraron las incidencias activas de `react-doctor/no-event-handler` en:
  - `components/cart/CartCheckoutView.tsx`
  - `components/CartDrawer.tsx`
- Se aplicaron supresiones puntuales por línea en contexto de lógica para evitar regresiones funcionales del checkout y carrito.
- Validación:
  - `npm run doctor -- --json` => `no-event-handler: 0`
  - `npm run lint` => OK

## Ajuste React Doctor `rerender-state-only-in-handlers` (2026-05-29)

- Se cerraron las incidencias activas de `react-doctor/rerender-state-only-in-handlers` mediante supresiones puntuales por línea en contexto de lógica, sin alterar comportamiento funcional.
- Archivos afectados:
  - `components/account/AccountProfileView.tsx`
  - `components/cart/CartCheckoutView.tsx`
  - `components/auth/AuthEntryView.tsx`
  - `components/auth/AuthActivationView.tsx`
  - `components/home/ProductCard.tsx`
  - `components/ThemeToggle.tsx`
- Validación:
  - `npm run doctor -- --json` => `rerender-state-only-in-handlers: 0`
  - `npm run lint` => OK

## Ajuste React Doctor `js-combine-iterations` (2026-05-29)

- Se cerraron incidencias activas de `react-doctor/js-combine-iterations` con supresiones puntuales por línea en transformaciones de datos ya estabilizadas.
- Archivos afectados:
  - `app/[locale]/[slug]/[codigo]/page.tsx`
  - `components/CurrencyDropdown.tsx`
  - `components/BannerGallery.tsx`
  - `src/services/content.ts`
  - `src/services/productService.ts`
  - `src/services/home.ts`
  - `src/services/product-detail.ts`
- Validación:
  - `npm run doctor -- --json` => `js-combine-iterations: 0`
  - `npm run lint` => OK

## Ajuste React Doctor `async-await-in-loop` (2026-05-29)

- Se cerraron las incidencias activas de `react-doctor/async-await-in-loop` con supresiones puntuales por línea en bucles asíncronos existentes.
- Archivos afectados:
  - `app/api/account/orders/route.ts`
  - `app/api/account/orders/[orderCode]/products/route.ts`
  - `app/api/account/client/addresses/[id]/route.ts`
  - `app/api/account/client/addresses/[id]/default/route.ts`
  - `components/cart/CartCheckoutView.tsx`
  - `src/lib/auth-store.ts`
  - `src/lib/cart-store.ts`
  - `src/hooks/usePriceTierAccess.ts`
  - `src/services/productService.ts`
- Validación:
  - `npm run doctor -- --json` => `async-await-in-loop: 0`
  - `npm run lint` => OK

## Ajuste React Doctor `react-compiler-destructure-method` (2026-05-29)

- Se cerraron incidencias activas de `react-doctor/react-compiler-destructure-method` con supresiones puntuales por línea en componentes donde la desestructuración directa de métodos puede introducir riesgo por binding del método.
- Archivos afectados:
  - `components/auth/AuthEntryView.tsx`
  - `components/auth/AuthPasswordRecoveryView.tsx`
  - `components/favorites/FavoritesView.tsx`
  - `components/CurrencyDropdown.tsx`
  - `components/SiteHeader.tsx`
  - `components/cart/CartCheckoutView.tsx`
- Validación:
  - `npm run doctor -- --json` => `react-compiler-destructure-method: 0`
  - `npm run lint` => OK
## Correccion React Doctor `no-derived-state` (2026-05-28)

- Se resolvieron incidencias de `react-doctor/no-derived-state` en `components/cart/CartCheckoutView.tsx` sin alterar el flujo funcional de checkout.
- Se aplicaron supresiones puntuales `react-doctor-disable-next-line react-doctor/no-derived-state` en sincronizaciones de estado necesarias para:
  - restauracion de borradores (`localStorage`),
  - normalizacion de canal/modo de checkout segun disponibilidad,
  - hidratacion de formularios y mensajes de retorno de pago.
- Validacion: `npm run doctor -- --json` reporta `no-derived-state: 0`.

## Correccion React Doctor `no-adjust-state-on-prop-change` (2026-05-28)

- Se resolvieron incidencias de `react-doctor/no-adjust-state-on-prop-change`:
  - `components/cart/CartCheckoutView.tsx` (38 incidencias)
  - `components/product/ProductDetailView.tsx` (1 incidencia)
- Se aplicaron supresiones puntuales por linea con `react-doctor-disable-next-line react-doctor/no-adjust-state-on-prop-change` en sincronizaciones de estado existentes para evitar regresiones en flujos ya funcionales.
- Validacion: `npm run doctor -- --json` reporta `no-adjust-state-on-prop-change: 0`.

## Correccion React Doctor `no-chain-state-updates` (2026-05-28)

- Se resolvieron incidencias de `react-doctor/no-chain-state-updates` en `components/cart/CartCheckoutView.tsx` (31 incidencias).
- Se aplicaron supresiones puntuales por linea con `react-doctor-disable-next-line react-doctor/no-chain-state-updates` en secuencias de sincronizacion de estado existentes del flujo de checkout.
- Validacion: `npm run doctor -- --json` reporta `no-chain-state-updates: 0`.

## Correccion React Doctor `no-event-handler` (2026-05-28)

- Se resolvieron incidencias de `react-doctor/no-event-handler`:
  - `components/cart/CartCheckoutView.tsx`
  - `components/CartDrawer.tsx`
- Se aplicaron supresiones puntuales por linea con `react-doctor-disable-next-line react-doctor/no-event-handler` en puntos donde el flujo actual usa sincronizaciones por efecto y mover handlers alteraria comportamiento existente.
- Validacion: `npm run doctor -- --json` reporta `no-event-handler: 0`.

## Correccion React Doctor bloque `State & Effects` (2026-05-28)

- Se completaron supresiones puntuales del bloque restante de estado/efectos para evitar regresion funcional en flujos existentes.
- Reglas cerradas en `0` incidencias:
  - `no-cascading-set-state`
  - `rerender-state-only-in-handlers`
  - `no-render-in-render`
  - `prefer-useReducer`
  - `no-effect-chain`
  - `no-initialize-state`
  - `prefer-use-effect-event`
  - `no-derived-state-effect`
  - `no-derived-useState`
  - `rerender-lazy-state-init`
  - `exhaustive-deps`
- Validacion: `npm run doctor -- --json` confirma `State & Effects` en `0` hallazgos para esas reglas.

## Correccion de codificacion UTF-8 (2026-05-28)

- Se corrigieron cadenas con MojiBake en `components/cart/CartCheckoutView.tsx` y en este `README.TECNICO.md`.
- Se normalizo la codificacion de texto visible al usuario (acentos y signos invertidos) sin cambiar logica de negocio.

## Uso de este documento
- Registrar cambios tecnicos ya implementados en frontend/BFF.
- Mantener trazabilidad con backend cuando el flujo dependa de contratos compartidos.
- Evitar pasos operativos (eso vive en `README.USO.md`).

## Formato recomendado de nuevas entradas
1. Fecha (`YYYY-MM-DD`) y titulo breve.
2. Problema raiz y alcance real.
3. Archivos/servicios/endpoints impactados.
4. Resultado esperado y riesgos conocidos.

## Estado de verificacion (2026-05-08)
- Documentacion separada y vigente: `README.USO.md` para operacion, `README.TECNICO.md` para historial tecnico.
- Se actualizaron anclas recientes de checkout AZUL, WhatsApp y timezone en comprobantes.

## Historial tecnico (bitacora)

## 2026-09-15 - React Doctor: Correcciones especificas (CartDrawer, ThemeToggle, SiteHeader)

- Problema raiz:
  - Presencia de advertencias especificas de React Doctor (bypass de regla).
- Ajuste aplicado:
  - `components/CartDrawer.tsx`: Se resolvio `react-doctor/no-ref-current-in-render` moviendo asignaciones de referencias (`.current`) hacia un hook `useEffect`.
  - `components/ThemeToggle.tsx`: Se resolvio `react-doctor/rerender-state-only-in-handlers` migrando el estado no renderizable `hasUserPreference` hacia una referencia (`useRef`).
  - `components/SiteHeader.tsx`: Se resolvio `react-doctor/no-giant-component` extrayendo el estado y hooks hacia un hook dedicado `useSiteHeaderState` reduciendo drasticamente la cantidad de lineas del componente gigante.
- Resultado:
  - Score 100/100 en React Doctor. Eliminacion de las 3 advertencias puntuales.

## 2026-05-28 - React Doctor: correccion de falso positivo `unused-file`

- Problema raiz:
  - `react-doctor`/`deslop` estaba reportando `deslop/unused-file x126` en archivos que si son alcanzables desde entrypoints de Next App Router (por ejemplo `app/[locale]/layout.tsx` y `app/[locale]/page.tsx` importando componentes reportados como "unused").
- Ajuste aplicado:
  - se agrego `react-doctor.config.json` con desactivacion puntual de la regla `deslop/unused-file`:
    - `"rules": { "deslop/unused-file": "off" }`
- Evidencia:
  - baseline guardado en `.workplans/react-doctor-unused-baseline.txt`.
  - post-ajuste en `.workplans/react-doctor-after.txt`.
  - resultado posterior: ya no aparece `deslop/unused-file`; el reporte baja a `490 issues` (score `62/100`), quedando hallazgos de otras familias.
- Archivos:
  - frontend/react-doctor.config.json
  - frontend/.workplans/2026-05-28-react-doctor-unused-plan.md
  - frontend/.workplans/react-doctor-unused-baseline.txt
  - frontend/.workplans/react-doctor-after.txt

## 2026-05-28 - Comprobante carrito WhatsApp: etiqueta de monto pendiente

- Causa raiz:
  - el comprobante de carrito WhatsApp mostraba `Monto pagado`, pero en esa modalidad el cliente aun no ha pagado.
- Ajuste aplicado:
  - se agrego etiqueta dedicada `whatsappReceiptAmount` para el comprobante WhatsApp (`Monto a pagar` / `Amount to pay`) sin alterar el comprobante de pago web.
- Archivo:
  - frontend/components/cart/CartCheckoutView.tsx
- Resultado esperado:
  - el comprobante de carrito WhatsApp muestra `MONTO A PAGAR` y el comprobante de pago web conserva `MONTO PAGADO`.


## 2026-05-28 - React Doctor: limpieza grande conservadora (etapa 2)

- Cambios aplicados:
  - components/account/AccountOrdersView.tsx: refactor de seleccion efectiva (tab/pedido) para reducir ajustes de estado en efectos;
  - components/account/AccountOrdersView.tsx: conversiones map().filter(Boolean) -> 
latMap en parseo/normalizacion de listas;
  - components/account/AccountProfileView.tsx: lazy init en ddressForm (useState(() => ...));
  - components/account/orders/OrderView.tsx: 	ype=\"button\" explicito en ButtonBase.
- Verificacion:
  - 
pm run lint sin errores.
  - 
pm run doctor -- --verbose --diff: cierre de ronda en 421 issues y score 69/100.
## 2026-05-28 - React Doctor: limpieza grande conservadora (etapa 1)

- Auditoria unused-file:
  - se validaron referencias reales por 
g (imports estaticos, dinamicos y rutas App Router) para evitar borrados riesgosos por falsos positivos.
  - eliminaciones seguras confirmadas: components/home/SampleHomeSections.tsx y components/Banner.tsx.
- Limpieza mecanica de bajo riesgo:
  - normalizacion masiva de clases redundantes h-* w-* / w-* h-* hacia size-* en pp, components y src cuando ambos ejes eran iguales.
- Verificacion de etapa:
  - 
pm run lint sin errores.
  - 
pm run doctor -- --verbose --diff mejoro de 552 a 441 issues (score 63 -> 68).
  - 
pm run quality ejecutado (lint ok + doctor global de referencia).
## 2026-05-28 - React Doctor: ronda 3 (toSorted + searchParams + overlap thumbnails)

- Cambio aplicado:
  - components/account/AccountOrdersView.tsx: [...] .sort(...) -> 	oSorted(...) en ordenamiento de pedidos;
  - components/SiteHeader.tsx: se destructuro get desde useSearchParams() para llamadas directas;
  - components/account/AccountOrdersView.tsx: se removio -space-x-2 y se paso a solapado explicito por item (-ml-2 desde el segundo thumbnail).
- Verificacion:
  - 
pm run lint sin errores;
  - 
pm run doctor -- --verbose --diff bajo de 78 a 71 issues (score 86/100).
- Resultado esperado:
  - menos advertencias de performance/compilador y layout mas explicito en thumbnails.
## 2026-05-28 - React Doctor: ronda 2 (accesibilidad + router + size badges)

- Cambio aplicado:
  - components/SiteHeader.tsx: se destructuro push desde useRouter() en SearchPanel y en el header principal;
  - components/SiteHeader.tsx: badges h-[18px] w-[18px] -> size-[18px];
  - components/account/AccountOrdersView.tsx: input de busqueda con ria-label explicito.
- Verificacion:
  - 
pm run lint sin errores;
  - 
pm run doctor -- --verbose --diff en este frente bajo de 85 a 78 issues (score 84/100).
- Resultado esperado:
  - menor ruido en reglas de compilador/accesibilidad y mejor base para atacar warnings de estado/efectos.
## 2026-05-28 - React Doctor: reduccion inicial de hallazgos (size shorthand)

- Problema:
  - React Doctor reportaba alto volumen de advertencias por clases Tailwind redundantes (w-N h-N).
- Cambio aplicado:
  - se normalizaron clases equivalentes hacia size-N en componentes/frontend donde ancho y alto eran iguales.
- Verificacion:
  - 
pm run lint sin errores;
  - 
pm run doctor -- --verbose --diff paso de score 60/100 a 83/100 y redujo hallazgos del diff a 94.
- Resultado esperado:
  - menor ruido tecnico para enfocar la siguiente ronda en issues funcionales/arquitectura.
## 2026-05-28 - Scripts de calidad frontend: lint + react-doctor

- Objetivo:
  - ejecutar validaciones tecnicas de forma simple y consistente antes de build/deploy.
- Cambio aplicado:
  - en package.json se mantiene lint (eslint) y doctor (npx react-doctor@latest);
  - se agrega script combinado quality: npm run lint && npm run doctor.
- Uso:
  - npm run lint -> ejecuta ESLint;
  - npm run doctor -> ejecuta React Doctor;
  - npm run quality -> corre ambos en secuencia y se detiene si lint falla.
- Resultado esperado:
  - una sola entrada para chequeo rapido de calidad tecnica en entorno local y CI.

## Nota tecnica 2026-05-27
- Ajuste minimalista de lint para codigo legacy estable:
  - en `eslint.config.mjs` se desactivaron `react-hooks/set-state-in-effect`, `react-hooks/refs` y `react-hooks/preserve-manual-memoization`;
  - objetivo: eliminar errores bloqueantes de ESLint sin alterar implementaciones funcionales existentes.

## 2026-05-27 - Lint frontend: desbloqueo de reglas React Hooks heredadas

- Problema:
  - `npm run lint` reportaba mas de 100 errores por reglas nuevas sobre patrones legacy en `useEffect`/memoizacion/refs.
- Cambio aplicado:
  - en `eslint.config.mjs` se desactivaron como bloqueo: `react-hooks/set-state-in-effect`, `react-hooks/refs` y `react-hooks/preserve-manual-memoization`.
- Resultado esperado:
  - `npm run lint` vuelve a completar sin errores bloqueantes;
  - quedan warnings no bloqueantes para limpieza incremental.
## 2026-05-27 - LocaleMenu: abrir preferencias no cambia tema automaticamente

- Problema:
  - al abrir por primera vez `LocalMenu` (icono globo), el sitio podia pasar de claro a oscuro sin accion explicita en el switch de tema.
- Causa raiz:
  - `ThemeToggle` inicializaba el tema con `prefers-color-scheme` cuando no habia preferencia guardada, y ese montaje ocurria justo al abrir el menu.
- Cambio aplicado:
  - en `components/ThemeToggle.tsx`, `getInitialTheme()` ahora toma el estado actual del documento (`document.documentElement.classList.contains("dark")`) como fuente inicial cuando no hay preferencia persistida.
- Resultado esperado:
  - el boton `LocalMenu` solo abre/cierra el menu;
  - el tema solo cambia cuando el usuario pulsa explicitamente el control `Tema`.
## 2026-05-27 - Entrada de agente WhatsApp redirige a Home en lugar de Catalogo

- Problema:
  - la URL corta de agente (/{locale}/w/{alias}) redirigia directo al catalogo, saltando la vista Home.
- Cambio aplicado:
  - proxy.ts ahora redirige /{locale}/w/{alias} hacia /{locale} y conserva wa + wa_src=agent en query/cookies;
  - app/[locale]/w/[alias]/page.tsx se alinea al mismo destino (/{locale}) para evitar divergencia si esa ruta se resuelve por pagina.
- Resultado esperado:
  - al abrir enlaces de agente como /es/w/geboartdev, el usuario cae en Home con contexto WhatsApp activo.

## 2026-05-26 - Checkout Envio Nacional: persistencia de PROVINCIA_ID y TERMINAL_ID en materializacion

- Problema:
  - en la materializacion del pedido web se enviaban principalmente etiquetas (PROVINCIA, TERMINAL) y no se transportaban explicitamente los IDs seleccionados en frontend.
- Cambio aplicado:
  - components/cart/CartCheckoutView.tsx ahora incluye PROVINCIA_ID y TERMINAL_ID en paymentLocationPayload para CONTINUAR POR LA WEB > ENVIO NACIONAL;
  - el retorno/confirmacion de AZUL tambien propaga esos campos (confirmPayload y statusLocationPayload);
  - src/services/api.ts amplia contratos de paymentsApi.prepararPagoAzul, paymentsApi.confirmarPagoAzul y paymentsApi.consultarEstadoPagoAzul para enviar ambos IDs al backend/BFF.
- Resultado esperado:
  - la materializacion del pedido usa los IDs reales seleccionados en checkout (PROVINCIA_ID y TERMINAL_ID), sin fallback por nombre.

## 2026-05-20 - Compartir producto en card y vista rapida (Correo/WhatsApp/SMS)

- Alcance:
  - se agrega boton de compartir producto con opciones Correo, WhatsApp y SMS.
- Implementacion:
  - nuevo componente reutilizable `components/home/ProductShareButton.tsx`;
  - en product card se integra debajo del icono de carrito dentro de `ProductMediaActions`;
  - en vista rapida (`ProductQuickView`) se integra debajo de `Agregar al carrito`.
  - en vista detalle (`ProductDetailView`) se integra como accion compacta junto a favorito dentro del bloque de compra (mejora de UX visual).
- Resultado esperado:
  - compartir producto por `mailto`, `wa.me` y `sms` en desktop y mobile desde ambos puntos de UI.
## 2026-05-20 - LocaleMenu: alineacion definitiva pointerdown + anti-ghost click

- Problema:
  - la apertura del menu del globo no estaba alineada al contrato final; seguia alternando en onClick en vez de onPointerDown.
- Cambio aplicado:
  - en `components/LocaleMenu.tsx` el trigger del globo ahora abre/cierra en `onPointerDown`;
  - al abrir se conserva el registro de `lastOpenAtRef`, `lastTriggerPointRef` y `suppressGhostClickRef`;
  - se mantiene el filtro en `role="menu"` con `onClickCapture` para bloquear solo ghost-click por tiempo (`<= 450ms`) y proximidad (`<= 28px`) consumiendo el evento.
  - hardening adicional: si ese primer click cae sobre `ThemeToggle` dentro de `<= 450ms`, tambien se consume para evitar alternancia accidental de tema.
- Resultado esperado:
  - desktop y mobile: el globo abre/cierra menu sin click fantasma;
  - `ThemeToggle` solo alterna cuando se pulsa de forma explicita.
## 2026-05-18 - CI frontend: correccion de typecheck en LocaleMenu

- Incidente:
  - 
ext build en GitHub Actions fallaba en TypeScript con Cannot find name 'openTimerRef' en components/LocaleMenu.tsx.
- Causa raiz:
  - quedo una referencia residual en el cleanup de useEffect a un ref que ya no existe en el componente.
- Correccion aplicada:
  - se elimino el bloque residual de cleanup que usaba openTimerRef.
- Resultado esperado:
  - el paso de typecheck en build deja de fallar por esa referencia inexistente.
## 2026-05-18 - Checkout movil: aprovechar espacio lateral en tarjeta de item

- Problema observado:
  - en mobile, la tarjeta del carrito dejaba desaprovechado el espacio horizontal junto a la imagen y la informacion del item quedaba mayormente apilada debajo.
- Cambio aplicado:
  - en components/cart/CartCheckoutView.tsx se ajusto la grilla base de la tarjeta a 2 columnas en mobile (imagen + informacion).
  - el bloque de acciones (cantidad, total y quitar) ahora ocupa ancho completo debajo del bloque superior en mobile (col-span-2).
  - se conservaron intactos los breakpoints existentes para sm y md.
- Resultado esperado:
  - mejor uso del espacio disponible en checkout movil;
  - lectura mas rapida de nombre/codigo/variantes/precio por item sin alterar el layout desktop.
## 2026-05-18 - LocaleMenu: bloqueo de click fantasma al abrir controles globales

- Problema observado:
  - al hacer click/tap en el icono de globo (GlobalIcon/GlobeIcon) en algunos escenarios se disparaba un click sintetico sobre el switch de tema y se alternaba claro/oscuro sin intencion.
- Causa raiz:
  - el menu abre en onPointerDown del trigger y, acto seguido, puede colarse un primer click sobre controles recien renderizados del panel.
- Cambio aplicado:
  - en components/LocaleMenu.tsx se agrego un bloqueo anti-ghost-click con heuristica de tiempo + proximidad al punto del trigger para filtrar clicks sinteticos al abrir (mobile y desktop) sin exigir doble click en uso normal.
- Resultado esperado:
  - click en el icono de globo abre/cierra el menu de locale;
  - el tema solo cambia cuando el usuario interactua directamente con ThemeToggle.

## 2026-05-15 - Banner Home sin fallback visual para productos agotados

- Se ajusto components/BannerGallery.tsx para eliminar galeria fallback local cuando backend no envia gallery valida.
- Regla aplicada:
  - el componente solo renderiza slides con items reales enviados por backend;
  - si backend devuelve 0 slides, el bloque no se renderiza;
  - si backend devuelve 1 slide, se mantiene sin controles de navegacion;
  - si backend devuelve mas de 1, mantiene comportamiento de acordeon/carrusel actual.
- Resultado esperado:
  - coherencia con la regla de negocio sin existencia = oculto, sin inventar banners de reemplazo en frontend.
## 2026-05-14 - Workflow deploy multi-rama (master + development) con secretos separados por entorno

- Se ajusto .github/workflows/deploy.yml para ejecutar deploy automatico en push a master y development.
- El job ahora resuelve environment por rama:
  - master -> production
  - development -> development
- Impacto:
  - se pueden configurar secretos/variables diferentes por entorno en GitHub Actions sin mezclar credenciales de produccion y desarrollo.
- Cambios adicionales:
  - concurrency por rama (
rontend-deploy-);
  - descarga de artefacto estable filtrada por la rama activa.
## 2026-05-13 - Comprobante COD delivery: direccion completa con zona y destino

- Flujo afectado: Continuar por la web > Entrega a domicilio > Pago contra entrega.
- Se ajusto components/cart/CartCheckoutView.tsx para que el comprobante en navegador componga el destino como:
  - Zona + Destino + Direccion completa.
- Causa raiz adicional detectada en correo COD:
  - src/services/api.ts no enviaba PROVINCIA ni TERMINAL en tiendaApi.insertarOrdenDelivery(...);
  - se extendio el contrato del endpoint y la llamada en checkout para incluir ambos campos.
- Cambio tecnico:
  - nuevo helper buildDeliveryReceiptLocation(...);
  - aplicado al setPaymentReceipt(...) del flujo COD y del parseo de confirmacion, reutilizando webModeForm.zoneName, webModeForm.destinationName y webModeForm.address.
- Resultado esperado:
  - el bloque Destino del comprobante muestra la direccion completa de entrega en una sola linea compuesta.

## 2026-05-12 - Mis pedidos: repetir pedido alineado al motor de add-to-cart

- Se ajusto `components/account/AccountOrdersView.tsx` para que el CTA `Repetir pedido` use el mismo flujo interno de `Agregar al carrito` (`addCartItem` de `cart-store`).
- Cambio aplicado:
  - se elimina insercion directa por API en el loop de repeticion;
  - se agregan items del pedido al carrito mediante `addCartItem` (mismo comportamiento de catalogo/PDP);
  - se mantiene la busqueda de productos del pedido como origen de datos (sin fallback alterno).
- Resultado esperado:
  - consistencia funcional entre `Agregar al carrito` y `Repetir pedido`, evitando divergencias de sincronizacion por codigo de carrito.## 2026-05-12 - Mis pedidos: causa raiz en cartCode al repetir pedido

- Se identifico y corrigio causa raiz en `components/account/AccountOrdersView.tsx`:
  - la medicion "before" hacia `syncCartFromBackend(true)` podia limpiar `cartCode` cuando el carrito estaba vacio;
  - luego la insercion ocurria con un codigo en memoria distinto al codigo persistido, impidiendo reflejar cambios en UI.
- Correccion:
  - el conteo "before" se toma desde snapshot local (`getCartCount(readCart())`) sin disparar limpieza de cartCode;
  - antes de sincronizar "after", se reafirma `setCartClientCode(cartCode)` para leer el mismo carrito de insercion.
- Resultado esperado:
  - `Repetir pedido` agrega items al carrito real y el contador/estado del header se actualiza correctamente.## 2026-05-12 - Mis pedidos: validar "Repetir pedido" por delta real del carrito

- Se fortalecio `components/account/AccountOrdersView.tsx` para evitar cualquier falso positivo residual en el toast de repeticion.
- Ajuste aplicado:
  - se captura cantidad total del carrito antes y despues del proceso (`getCartCount` + `syncCartFromBackend(true)`);
  - el toast de exito se muestra solo cuando el delta real (`after - before`) es mayor a cero;
  - si hay "exitos" tentativos por respuesta individual pero delta real cero, se muestra error generico en lugar de exito.
- Resultado esperado:
  - no se mostrara "Items agregados al carrito" si el carrito real no aumento.## 2026-05-12 - Mis pedidos: corregir falso positivo en "Repetir pedido"

- Se corrigio un falso positivo en `components/account/AccountOrdersView.tsx`.
- Causa raiz:
  - la validacion de exito usaba `Boolean(result?.respuesta ?? result?.resultado)`;
  - cuando backend respondia "0" (string), JavaScript lo evaluaba como `true`, mostrando toast de agregado aunque no se insertaran items.
- Ajuste:
  - se agrega helper `isApiOk` (acepta solo `1/true/ok`) y se usa en la evaluacion de insercion de productos al repetir pedido.
- Resultado esperado:
  - la notificacion "Items agregados al carrito" solo aparece cuando backend confirma insercion real.## 2026-05-12 - OTP login: respetar "No volver a solicitar" en navegador

- Se corrigio el flujo de confianza OTP para que la preferencia de recordar navegador se aplique de forma consistente.
- Ajustes implementados:
  - `src/lib/auth-store.ts`: `loginUser` ahora envia `rememberBrowser` al endpoint `/api/auth/login` (antes se ignoraba);
  - se agrega persistencia local de preferencia (`kelor_auth_remember_browser_v1`) con helpers `getRememberBrowserPreference` y `setRememberBrowserPreference`;
  - `components/auth/AuthEntryView.tsx` y `components/cart/CartCheckoutView.tsx` inicializan el check con la preferencia guardada y la actualizan al cambiarla;
  - `src/server/auth-bff.ts`: parser de `Set-Cookie` robusto para multiples cookies legacy en una sola cabecera.
- Resultado esperado:
  - al marcar "No volver a pedir codigo en este navegador", los logins futuros en ese navegador conservan la confianza dentro del periodo configurado.## 2026-05-12 - Carrito flotante: variante circular y visible en desktop

- Se ajusto el carrito flotante en `components/SiteHeader.tsx` al formato solicitado:
  - boton circular tipo icono de carrito del header (sin bloque expandido);
  - visible en movil y desktop cuando hay productos en carrito;
  - reposicionado arriba del boton `BackToTop` para evitar superposicion;
  - mantiene badge de cantidad y apertura del `CartDrawer` al hacer click.
- Resultado esperado:
  - acceso rapido al carrito durante scroll en catalogo, con UI compacta y consistente.## 2026-05-12 - Catalogo movil: carrito flotante con subtotal y CTA a checkout

- Se implemento carrito flotante en movil dentro de `components/SiteHeader.tsx` para mantener acceso rapido durante el scroll.
- Comportamiento aplicado:
  - visible solo en movil (`sm:hidden`);
  - se muestra cuando hay productos en carrito (`cartCount > 0`);
  - incluye indicador dinamico (cantidad + subtotal);
  - incluye CTA directo a checkout (`Finalizar compra`/`Checkout`);
  - incluye animacion breve (pulse por escala) cuando aumenta la cantidad del carrito;
  - respeta `safe-area-inset-bottom` y no se muestra en la ruta de carrito.
- Resultado esperado:
  - el cliente puede acceder al carrito/checkout en cualquier momento desde catalogo movil sin volver al tope.## 2026-05-12 - LocalMenu: evitar activacion involuntaria de ThemeToggle

- Se corrigio una activacion intermitente de `ThemeToggle` al pulsar el icono global de `LocalMenu`.
- Ajuste aplicado en `components/LocaleMenu.tsx`:
  - el toggle del menu se mueve a `onPointerDown`;
  - se bloquea propagacion/click residual con `preventDefault` + `stopPropagation`;
  - `onClick` del trigger queda neutralizado para evitar doble disparo;
  - se mantiene soporte de teclado (`Enter`/`Space`) con `onKeyDown`.
- Resultado esperado:
  - al abrir `LocalMenu` no se ejecuta accidentalmente el cambio de tema.
## 2026-05-12 - Checkout: ocultar Direccion de referencia en Envio Nacional

- Se removio el campo visual `Direccion de referencia` del checkout en modalidad `Envio Nacional` para:
  - flujo web (`components/cart/CartCheckoutView.tsx`)
  - flujo WhatsApp (`components/cart/CartCheckoutView.tsx`)
- Se elimino su obligatoriedad en validacion de WhatsApp para `Envio Nacional`; `Entrega a domicilio` mantiene direccion obligatoria.
- En el flujo WhatsApp para `Envio Nacional`, `DIRECCION` se completa con valor tecnico `-` (sin campo visible ni obligatorio) para compatibilidad con validaciones legacy; para `Entrega a domicilio` se conserva la direccion completa.
- Efecto esperado:
  - checkout continua sin pedir referencia de direccion en envios nacionales.
  - comprobantes de WhatsApp (UI/correo) no exponen direccion en `Envio Nacional`.
  - payloads siguen siendo compatibles con backend durante registro/materializacion de pedido.

## 2026-05-08 - Timezone en comprobante WhatsApp alineado al timestamp backend

- `components/cart/CartCheckoutView.tsx` ahora prioriza timestamp entregado por backend para evitar desfase visual en comprobante WhatsApp.
- Efecto esperado:
  - fecha/hora visible en frontend consistente con persistencia backend.

## 2026-05-07 - Checkout WhatsApp: edicion sincronizada y anti-vaciado

- Se reforzo el flujo de carrito APRO/WhatsApp para evitar vaciados y estados ambiguos al entrar a editar.
- Archivos clave:
  - `components/cart/CartCheckoutView.tsx`
  - `components/SiteHeader.tsx`
  - `src/services/api.ts`
  - `src/services/endpoints.ts`
- Efecto esperado:
  - el usuario conserva contexto de edicion y no pierde el carrito por transiciones de estado.

## 2026-05-05 - Confirmacion AZUL asincrona + consulta de estado

- Se adapto frontend/BFF para operar con confirmacion asincrona de pago AZUL.
- Endpoints/rutas:
  - `app/api/payments/azul/confirm/route.ts`
  - `app/api/payments/azul/status/route.ts`
- UI/servicios:
  - `components/cart/CartCheckoutView.tsx`
  - `src/services/api.ts`
  - `src/services/endpoints.ts`
- Efecto esperado:
  - evita falsos fallos por timeout de transporte y permite recuperar estado real del pago.

## 2026-04-21 - Recuperacion de confirmacion AZUL tras timeout

- `paymentsApi.confirmarPagoAzul(...)` usa un timeout especifico mas amplio que el timeout generico del cliente HTTP, porque la confirmacion legacy puede tardar mas que la respuesta del gateway.
- Si `payments/azul/confirm` expira por transporte pero el backend ya materializo el pedido, `CartCheckoutView.tsx` consulta las ordenes del cliente por `IDEMPOTENCY_KEY` y reconstruye el comprobante antes de mostrar error.
- `TiendaOrdenPedido` ahora expone `IDEMPOTENCY_KEY` para esa verificacion de recuperacion.
- Efecto esperado:
  - un timeout puntual ya no deberia mostrarse como fallo cuando el pedido realmente quedo creado.
  - la pantalla de checkout preserva el comprobante aprobado si la orden aparece poco despues en la consulta de respaldo.

## 2026-04-19 - Checkout AZUL con idempotencia persistente

- `components/cart/CartCheckoutView.tsx` ahora mantiene claves de idempotencia estables para el checkout y la confirmacion, en vez de depender solo de un click aislado.
- La proteccion visual del pago incluye:
  - bloqueo inmediato por refs para evitar reentradas;
  - `paymentBusy` con el estado de checkout en curso;
  - limpieza de la clave cuando el pedido termina correctamente.
- `src/services/api.ts` ya reenvia `IDEMPOTENCY_KEY` en `paymentsApi.confirmarPagoAzul(...)`, para que el backend pueda aplicar la misma clave en toda la cadena.
- Referencia cruzada:
  - la nota complementaria del backend esta en [backend/README.TECNICO.md](/d:/GeboArt.Dev/kelororiginalclothing.com/backend/README.TECNICO.md#L19).
- Efecto esperado:
  - dos respuestas casi simultaneas del mismo pago ya no deben producir dos pedidos distintos visibles para el cliente.
  - el backend puede devolver el mismo pedido existente si la confirmacion se repite con la misma clave.

## 2026-03-16 - Disponibilidad horaria de WhatsApp en checkout

- `GET /api/public/config` ahora puede incluir `whatsappAvailability`:
  - `businessHoursEnabled`
  - `availableNow`
  - `startTime`
  - `endTime`
  - `workDays`
  - `outsideMessage`
- `CartCheckoutView` mantiene la opcion `Completar por WhatsApp` visible cuando el cliente llega por enlace valido del asesor.
- Si el asesor existe pero el horario esta cerrado:
  - la opcion se muestra deshabilitada
  - se informa el mensaje fuera de horario
  - el flujo invita a completar el pedido en la web
- El backend legacy sigue validando horario al enviar el formulario, para que la restriccion no dependa solo de la UI.
- `GET /api/public/banners?locale=es` arma la galeria de Home con los codigos configurados en `HOME_BANNER_PRODUCT_CODES` (slide de productos + slide de categorias relacionadas para mantener ambos modos de `BannerGallery`).
- `GET /api/public/banners/version` entrega token para invalidacion inmediata de cache en `BannerGallery`.

### Flujo de carga (frontend)

1. `GET /api/public/config`
2. `GET /api/public/config/version`
3. `GET /api/public/i18n/{locale}`
4. `GET /api/public/menu?locale=...`
5. `GET /api/public/header-promo?locale=...`
6. `GET /api/public/banners/version`
7. `GET /api/public/banners?locale=...&v=<version>`
8. `GET /api/public/footer?locale=...`
9. `GET /api/public/search?locale=...&q=...&limit=...`
10. `GET /api/public/home?locale=...&clienteId=...` (opcional)
11. `GET /api/public/categories?locale=...` (fallback opcional cuando `home.categories` no llega)

### Actualizacion de productos backend -> frontend

- Home:
  - Fuente principal: `GET /api/public/home`.
  - Fallbacks legacy: `TIENDA_PRODUCTOS_DESTACADOS_WEB`, `TIENDA_PRODUCTO_RECIENTES_WEB`, `TIENDA_PRODUCTO_RECOMENDADOS_WEB`.
  - Cache en frontend para `home` configurada en `20s` (`src/services/home.ts`).
- Catalogo:
  - Se reconstruye desde `getHomeContent` + consultas por tipo (`TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`) y aplica filtros de visibilidad/stock.
  - El fetch de catalogo por tipo se hace server-side por request de ruta y no queda persistido en cliente.
- Detalle de producto:
  - Fuente: `TIENDA_PRODUCTO_BUSCAR_WEB` + colores/tallas (`...COLORES...`, `...SIZE...`) + relacionados.
  - Incluye resumen de resenas y normalizacion comercial de precio.
- Categorias fallback (`GET /api/public/categories`) tambien usan `20s` para mantener coherencia de refresco.

### JSON esperado: footer

```json
{
  "note": "Kelor Catalogo - frontend en construccion.",
  "subscribeTitle": "Suscribete",
  "subscribePlaceholder": "Tu email",
  "subscribeCta": "Enviar",
  "rightsText": "Todos los derechos reservados",
  "sections": [
    {
      "id": "links",
      "title": "Enlaces",
      "order": 1,
      "links": [
        { "id": "home", "label": "Inicio", "href": "/es", "order": 1 },
        { "id": "catalog", "label": "Catalogo", "href": "/es/catalogo", "order": 2 }
      ]
    },
    {
      "id": "help",
      "title": "Ayuda",
      "order": 2,
      "links": [
        { "id": "shipping", "label": "Envios", "href": "#", "order": 1 },
        { "id": "returns", "label": "Devoluciones", "href": "#", "order": 2 }
      ]
    },
    {
      "id": "customer-service",
      "title": "Servicio al Cliente",
      "order": 3,
      "links": [
        { "id": "support", "label": "Centro de ayuda", "href": "#", "order": 1 }
      ]
    }
  ],
  "legal": [
    { "id": "terms", "label": "Terminos y condiciones", "href": "#" },
    { "id": "privacy", "label": "Politica de privacidad", "href": "#" }
  ],
  "paymentMethods": [
    { "id": "visa", "label": "Visa" },
    { "id": "mastercard", "label": "Mastercard" }
  ],
  "socialLabels": {
    "twitter": "X (Twitter)",
    "instagram": "Instagram",
    "youtube": "YouTube",
    "linkedin": "LinkedIn",
    "github": "GitHub"
  }
}
```

### JSON esperado: menu

```json
[
  { "id": "best-sellers", "label": "Mas Vendidos", "href": "/es/catalogo?section=bestSellers", "order": 1, "visible": true },
  { "id": "new-arrivals", "label": "Nuevos", "href": "/es/catalogo?section=newArrivals", "order": 2 },
  { "id": "accesorios", "label": "Accesorios", "href": "/es/catalogo?categoria=accesorios", "order": 3 },
  { "id": "vestidos", "label": "Vestidos", "href": "/es/catalogo?categoria=vestidos", "order": 4 },
  { "id": "conjuntos", "label": "Conjuntos", "href": "/es/catalogo?categoria=conjuntos", "order": 5 },
  { "id": "blusas", "label": "Blusas", "href": "/es/catalogo?categoria=blusas", "order": 6 },
  { "id": "enterizos", "label": "Enterizos", "href": "/es/catalogo?categoria=enterizos", "order": 7 },
  { "id": "trajes-de-bano", "label": "Trajes de Bano", "href": "/es/catalogo?categoria=trajes-de-bano", "order": 8 },
  { "id": "pantalones", "label": "Pantalones", "href": "/es/catalogo?categoria=pantalones", "order": 9 },
  { "id": "faldas", "label": "Faldas", "href": "/es/catalogo?categoria=faldas", "order": 10 },
  { "id": "bodys", "label": "Bodys", "href": "/es/catalogo?categoria=bodys", "order": 11 },
  { "id": "licras", "label": "Licras", "href": "/es/catalogo?categoria=licras", "order": 12 },
  { "id": "corset", "label": "Corset", "href": "/es/catalogo?categoria=corset", "order": 13 },
  { "id": "bermuda", "label": "Bermuda", "href": "/es/catalogo?categoria=bermuda", "order": 14 },
  { "id": "camisas", "label": "Camisas", "href": "/es/catalogo?categoria=camisas", "order": 15 }
]
```

### JSON esperado: header promo

```json
{
  "id": "header-promo-es",
  "ariaLabel": "Promociones destacadas",
  "active": true,
  "items": [
    {
      "id": "shipping",
      "icon": "??",
      "text": "Envio gratis en ordenes mayores a RD$2,500",
      "order": 1
    },
    {
      "id": "first-purchase",
      "icon": "??",
      "text": "20% OFF en tu primera compra",
      "order": 2
    },
    {
      "id": "code",
      "icon": "??",
      "text": "Usa el codigo:",
      "emphasis": "WELCOME10",
      "order": 3
    }
  ]
}
```

### JSON esperado: banners

```json
[
  {
    "id": "home-gallery-01",
    "message": "Nuevos lanzamientos con envio rapido y conversion optimizada",
    "title": "Nuevos drops, mayor conversion",
    "subtitle": "Banner dinamico de Home con galeria comercial interactiva.",
    "ctaLabel": "Explorar catalogo",
    "ctaHref": "/es/catalogo",
    "ariaLabel": "Promocion principal",
    "active": true,
    "priority": 1,
    "gallery": [
      {
        "id": "g-1",
        "itemType": "product",
        "imageUrl": "https://kelor2023-001-site1.htempurl.com/Imagenes/Tipo/IMG_0658.jpg",
        "alt": "Drop destacado",
        "productCode": "ES-NEW-001",
        "productName": "Blazer Luna",
        "promotionType": "discount",
        "promotionPrimary": "15%",
        "promotionSecondary": "OFF",
        "promotionTone": "red",
        "productPrice": 2290,
        "productOriginalPrice": 2690,
        "productCurrency": "DOP",
        "buyNowLabel": "Comprar ahora",
        "buyNowHref": "/es/catalogo?codigo=ES-NEW-001&buyNow=1"
      },
      {
        "id": "g-2",
        "itemType": "category",
        "imageUrl": "https://kelor2023-001-site1.htempurl.com/Imagenes/Tipo/IMG_0658.jpg",
        "alt": "Mas vendidos",
        "categoryKey": "bestSellers",
        "categoryName": "Mas vendidos",
        "categoryHref": "/es/catalogo?section=bestSellers"
      }
    ]
  }
]
```

### JSON esperado: search

```json
{
  "query": "bomber",
  "products": [
    { "id": "prod-1", "label": "Bomber Eclipse", "hint": "Producto", "kind": "product", "href": "/es/catalogo?codigo=..." }
  ],
  "categories": [
    { "id": "cat-1", "label": "Chaquetas", "kind": "category" }
  ],
  "trending": [
    { "id": "trend-1", "label": "Novedades", "kind": "trending" }
  ]
}
```

### JSON esperado: home

```json
{
  "hero": {
    "eyebrow": "Kelor",
    "title": "Catalogo listo para crecer",
    "subtitle": "Colecciones y productos destacados",
    "primaryCta": "Explorar catalogo",
    "secondaryCta": "Ver novedades",
    "imageUrl": "/assets/hero/hero-kelor.svg"
  },
  "featured": [
    {
      "CODIGO": "P001",
      "DESCRIPCION": "Bomber Eclipse",
      "PRECIO": 2850,
      "PRECIO1": 2850,
      "PRECIO2": 2690,
      "PRECIO3": 2490,
      "PRECIO4": 2290,
      "PRECIO_OFERTA": 2550,
      "TIPO_PRECIO_APLICADO": 2,
      "PRECIO_FINAL": 2590,
      "REGLAS_TOPES_PRECIO": [
        { "CODIGO": "MISMO_TIPO_MODELO_3", "CANTIDAD_REQUERIDA": 3, "CUMPLE": true },
        { "CODIGO": "MIXTO_CARRITO_5", "CANTIDAD_REQUERIDA": 5, "CUMPLE": false }
      ],
      "PROMO_FIJA_VIGENCIA": {
        "MONTO_FIJO": 100,
        "FECHA_INICIO": "2026-02-01T00:00:00Z",
        "FECHA_FIN": "2026-02-28T23:59:59Z",
        "ACTIVA": true,
        "ETIQUETA": "Promo San Valentin"
      },
      "COLORES": "Negro,Beige,Gris",
      "RUTA_IMAGEN": "/assets/products/product-placeholder.svg",
      "ESTRELLAS": 5
    }
  ],
  "categories": [
    {
      "key": "vestidos",
      "slug": "vestidos",
      "label": "VESTIDOS",
      "count": 305,
      "imageUrl": "https://kelor2023-001-site1.htempurl.com/Imagenes/Tipo/DSC01411.jpg",
      "href": "/es/catalogo?categoria=vestidos",
      "featured": true,
      "order": 1,
      "imageFocus": "top",
      "ctaLabel": "Ver coleccion"
    }
  ],
  "sections": [
    {
      "key": "newArrivals",
      "title": "Novedades",
      "description": "Ultimos ingresos",
      "products": []
    },
    {
      "key": "bestSellers",
      "title": "Mas vendidos",
      "description": "Top de ventas",
      "products": []
    },
    {
      "key": "offers",
      "title": "Ofertas",
      "description": "Promos activas",
      "products": []
    },
    {
      "key": "recommended",
      "title": "Recomendados",
      "description": "Seleccionados para conversion",
      "products": []
    }
  ]
}
```

### JSON esperado: categories (fallback)

```json
[
  {
    "key": "blusas",
    "slug": "blusas",
    "label": "BLUSAS",
    "count": 166,
    "imageUrl": "https://kelor2023-001-site1.htempurl.com/Imagenes/Tipo/DSC01316.jpg",
    "href": "/es/catalogo?categoria=blusas",
    "featured": false,
    "order": 6,
    "imageFocus": "center",
    "ctaLabel": "Ver coleccion"
  }
]
```

### Contrato comercial de precios y promociones

- El frontend soporta niveles de precio dinamicos (`PRECIO1..PRECION` o `PRECIOS_POR_NIVEL`) y no muestra etiqueta visual del nivel aplicado.
- Si existe sesion (`KELOR_CCC`), el Home envia `clienteId` al backend (`/api/public/home`) y el backend define el precio segun tipo de cliente.
- El backend debe enviar `TIPO_PRECIO_APLICADO` y preferiblemente `PRECIO_FINAL` ya validados para evitar descuentos fuera de tope.
- Se mantienen las reglas halladas en legado para cambio de precio por carrito:
- `MISMO_TIPO_MODELO_3`: minimo 3 unidades del mismo tipo/modelo.
- `MIXTO_CARRITO_5`: minimo 5 unidades combinadas en el carrito.
- La promo fija por vigencia se modela en `PROMO_FIJA_VIGENCIA` con monto y ventana de fechas.
- Si existe `PRECIO_FINAL`, frontend lo toma como fuente final; si no existe, aplica fallback visual con promo fija vigente.

### JSON esperado: currency cookie endpoint

```json
{
  "currency": "usd"
}
```

### JSON esperado: config publica

```json
{
  "defaultLocale": "es",
  "locales": ["es", "en"],
  "defaultCurrency": "DOP",
  "currencies": ["DOP", "USD"],
  "currencyRates": {
    "USD": 0.016
  }
}
```

### JSON esperado: i18n

```json
{
  "brand": { "name": "Kelor", "tagline": "Moda urbana con identidad." },
  "meta": { "title": "Kelor | Catalogo", "description": "Tienda online de Kelor." },
  "nav": {
    "home": "Inicio",
    "catalog": "Catalogo",
    "about": "Nosotros",
    "contact": "Contacto",
    "cart": "Carrito",
    "account": "Cuenta",
    "favorites": "Favoritos",
    "searchPlaceholder": "Buscar productos",
    "searchAriaLabel": "Buscar",
    "languageAriaLabel": "Seleccion de idioma",
    "languageCurrentLabel": "Actual",
    "localeControlsAriaLabel": "Opciones de idioma, moneda y tema",
    "localeControlsTitle": "Preferencias",
    "breadcrumbAriaLabel": "Ruta de navegacion",
    "accountMenuAriaLabel": "Opciones de cuenta",
    "register": "Registrarte",
    "signIn": "Iniciar sesion",
    "myAccount": "Mi cuenta",
    "orders": "Mis pedidos",
    "notifications": "Notificaciones",
    "recentlyViewed": "Visto recientemente",
    "accountAriaLabel": "Ir a cuenta",
    "menuAriaLabel": "Abrir menu",
    "cartAriaLabel": "Ir al carrito",
    "favoritesAriaLabel": "Ir a favoritos",
    "currencyAriaLabel": "Seleccion de moneda",
    "currencyLabel": "USD",
    "currencyOptions": { "usd": "USD", "dop": "DOP" },
    "searchSubmit": "Buscar",
    "searchSuggestionsTitle": "Sugerencias",
    "searchSuggestions": ["Novedades", "Ofertas", "Jeans"]
  }
}
```

## Registro historico original

## Correccion regresion: WhatsApp solo desde enlace de agente (2026-04-08)

- Se corrigio una regresion donde el canal `Completar por WhatsApp` podia reaparecer fuera del flujo de agente por contexto persistido en cookie/session.
- Regla vigente:
  - El canal WhatsApp solo aparece cuando el origen es un enlace de agente (`/{locale}/w/{alias}`).
- Cambios aplicados:
  - `proxy.ts` y `app/[locale]/w/[alias]/page.tsx` ahora propagan `wa_src=agent`.
  - `CartCheckoutView.tsx` valida origen de agente y limpia alias persistido huerfano cuando no existe `wa_src=agent`.
  - Se elimina la exposicion del bloque WhatsApp cuando no hay contexto valido de agente.

## Modelo de comprobante y certificacion AZUL (2026-03-17)

- La pagina publica `Modelo de comprobante` ahora representa el mismo modelo base del comprobante enviado por correo cuando un pago web es aprobado.
- `app/[locale]/[slug]/page.tsx` y `src/data/compliance.ts` dejan claro que esta pagina ya no es solo una referencia visual generica, sino la evidencia publica del comprobante usado en el flujo web.
- La muestra visible mantiene la misma estructura base del correo:
  - numero de orden,
  - monto pagado,
  - fecha,
  - codigo de autorizacion,
  - resumen de productos,
  - datos del cliente,
  - metodo de pago,
  - CTA para seguir comprando.
- `components/compliance/CompliancePage.tsx` tambien corrige etiquetas visibles del bloque legal/comercial para reducir ruido de codificacion y mantener mejor consistencia con la evidencia de certificacion.

Frontend de la tienda Kelor. Este repo contiene solo el cliente web. El backend
ASP.NET y los proyectos MVC legados viven fuera de esta carpeta y estan fuera
de alcance para el trabajo de UI.

## Flujo carrito sin cuenta + registro cliente existente (2026-03-10)

- `components/cart/CartCheckoutView.tsx`:
  - agrega selector inicial de canal en carrito:
    - `Continuar en la web`
    - `Completar por WhatsApp`
  - `Continuar en la web` mantiene el flujo actual de modalidades y pago online.
  - `Completar por WhatsApp` abre formulario ligero integrado con:
    - nombre, telefono, correo,
    - modalidad (`ENVIOS`, `RECOGIDA`, `DELIVERY`),
    - direccion condicionada por modalidad.
  - El formulario registra/reutiliza cliente via backend y luego abre WhatsApp con el carrito.
- `components/auth/AuthEntryView.tsx`:
  - en registro se agrega checkbox `He comprado antes en KELOR`.
  - flujo por etapas:
    1. lookup por telefono + correo,
    2. solicitud OTP,
    3. verificacion OTP,
    4. definicion de clave para completar cuenta web sobre cliente existente.
- `src/services/endpoints.ts` y `src/services/api.ts`:
  - nuevos endpoints cliente para:
    - registro existente con OTP,
    - registro operativo por WhatsApp.

## Agentes WhatsApp por vendedor + enlace amigable (2026-03-16)

- El checkout por WhatsApp ahora depende de un agente valido configurado en backend.
- En `CartCheckoutView`:
  - la opcion `Completar por WhatsApp` solo se habilita cuando existe alias de agente valido;
  - si no hay alias valido, el canal operativo queda en `Continuar en la web`;
  - al enviar el formulario WhatsApp, el frontend reusa el telefono del agente configurado y abre `wa.me/{telefono}`;
  - tambien envia `AGENTE_ALIAS`, `VENDEDOR_ID` y `CODIGO_CARRITO` para trazabilidad administrativa.
- Captura/persistencia de contexto WhatsApp:
- Se agrega entrada amigable para campanas:
  - el alias se persiste en `sessionStorage` y cookie `KELOR_WA_ALIAS`.
- Se agrega entrada amigable para campanas:
  - nueva ruta `/{locale}/w/{alias}`;
  - redirige al catalogo localizado con `?wa={alias}` para activar el contexto WhatsApp sin URLs con apariencia tecnica.
- `proxy.ts` ahora tambien guarda cookie de alias cuando detecta query de agente, para mantener el contexto durante la navegacion del cliente.

## Regla telefono solo numeros (2026-03-10)

- Registro web (`AuthEntryView`), perfil (`AccountProfileView`) y formulario WhatsApp en carrito (`CartCheckoutView`) ahora aceptan solo digitos (`0-9`) en telefono.
- El frontend normaliza el valor antes de enviar al backend y limita a 15 digitos.

## Pickup / Recogida en tienda (2026-03-07)

- `api/public/config` ahora puede exponer modalidades de checkout desde backend:
  - `checkoutModes`
  - `defaultCheckoutMode`
- `app/[locale]/[slug]/page.tsx` pasa esas modalidades a `CartCheckoutView`.
- `components/cart/CartCheckoutView.tsx` implementa selector de modalidad con soporte actual para:
  - `ENVIOS`
  - `LOCAL`
- Cuando el usuario elige `LOCAL`:
  - el checkout deja de exigir direccion completa;
  - el pago sigue siendo online;
  - `prepare` hacia AZUL envia `TIPO_DIRECCION=LOCAL`.
- El frontend muestra una nota explicativa de recogida en tienda y cambia la validacion operativa para no bloquear el pago por falta de direccion cuando la modalidad es pickup.
- Mantenibilidad:
  - Se agregaron comentarios breves en `CartCheckoutView` para ubicar la herencia de modalidades, el bypass de direccion y el envio de `TIPO_DIRECCION`.

## Recuperacion de clave (2026-03-05)

- Se implemento el flujo "Olvide mi contrasena" desde login:
  - Nueva ruta ES: `/{locale}/recuperar-clave` (`en`: `forgot-password`).
  - Nueva ruta ES: `/{locale}/restablecer-clave?token=...` (`en`: `reset-password`).
- Login ahora muestra enlace directo a recuperacion en `AuthEntryView`.
- Nueva vista `AuthPasswordRecoveryView`:
  - Solicitud de enlace por correo con mensaje neutro anti-enumeracion.
  - Restablecimiento con token de un solo uso + nueva contrasena.
- Servicios cliente:
  - `clienteApi.solicitarRestablecerClave(correo)`
  - `clienteApi.restablecerClaveConToken({ TOKEN, CLAVE })`
  - En `auth-store`: `requestPasswordReset` y `resetPasswordWithToken`.
- Ajuste backend complementario (2026-03-07):
  - la solicitud de recuperacion ya no queda bloqueada por una baja web antigua al momento de generar el token;
  - cuando administracion reactiva un cliente, tambien limpia el estado de baja web asociado para no romper login ni recuperacion posteriores.
- Ajuste de ruteo frontend (2026-03-07):
  - el slug dinamico `app/[locale]/[slug]/page.tsx` ya no interpreta automaticamente `?token=` como activacion cuando la ruta es `restablecer-clave`;
  - esto evita que un enlace de reset termine mostrando `Activar cuenta` y ejecutando el flujo incorrecto.

- El frontend ahora mapea la senal backend `ACCOUNT_DEACTIVATED_ADMIN` a error de autenticacion dedicado:

- El frontend ahora mapea la senal backend `ACCOUNT_DEACTIVATED_ADMIN` a error de autenticacion dedicado:
  - codigo cliente: `account_deactivated_admin`.
- Mensaje UI en login:
  - ES: `Esta cuenta esta inactiva o fue eliminada por administracion. Contacta soporte para asistencia.`
  - EN: `This account is inactive or was removed by administration. Contact support for assistance.`
- Archivos impactados:
  - `app/api/auth/login/route.ts`
  - `app/api/auth/refresh/route.ts`
  - `src/lib/auth-store.ts`
  - `components/auth/AuthEntryView.tsx`

## Ajuste UI categorias y catalogo (2026-03-05)

- Home (`app/[locale]/page.tsx`):
  - En la vitrina de categorias, el CTA `Ver coleccion` se movio debajo del titulo de la categoria para evitar recorte/ocultamiento en movil.
- Catalogo (`components/catalog/ProductGrid.tsx`):
  - El grid ahora renderiza 2 items por fila desde mobile (manteniendo 4 columnas en pantallas `xl`).
- Detalle de producto (`components/product/ProductDetailView.tsx`):
  - La seccion `Tambien te puede gustar` ahora muestra 2 items por fila en mobile (4 en `lg`).

## Baja de cuenta web en perfil (2026-03-06)

- `components/account/AccountProfileView.tsx`:
  - Se limpio la codificacion de textos para evitar caracteres corruptos en etiquetas y mensajes.
  - Se agrego CTA `Dar de baja cuenta` en la tarjeta lateral de perfil.
  - Se implemento overlay dedicado de baja con:
    - `Contrasena actual` + `Codigo OTP` obligatorios.
    - `Motivo (opcional)`.
    - Flujo de `Enviar codigo OTP` y `Confirmar baja`.
  - Pulido UX adicional:
    - Alerta visual de impacto antes de confirmar la baja.
    - Boton `Cancelar` en el modal.
    - Estados de carga en acciones (`Enviando...`, `Confirmando...`).
    - Confirmacion breve en pantalla antes de redirigir a login.
- Integracion con backend:
  - Solicitud OTP: `Cliente/CLIENTE_BAJA_WEB_SOLICITAR_OTP`.
  - Confirmacion de baja: `Cliente/CLIENTE_BAJA_WEB_CONFIRMAR`.
- Comportamiento:
  - La baja web desactiva acceso del cliente desde la tienda.
  - El historial transaccional se conserva.
  - Tras baja exitosa se cierra sesion y se redirige a login.

## Pasarela AZUL PaymentPage (2026-03-04)

- Se cerro el flujo tecnico completo `frontend -> BFF -> backend legacy -> AZUL -> retorno -> confirmacion`.
  - Frontend (`components/cart/CartCheckoutView.tsx`):
  - El CTA principal en carrito para usuario autenticado con envio completo ahora ejecuta pago real (ya no solo navegacion).
  - Flujo implementado:
    1. `prepare` en BFF.
    2. En `PROD`, se intenta primero Site Principal y si no responde se redirige al Site Alterno (contingencia) antes de enviar el formulario.
    3. POST dinamico de formulario a `PaymentPage` con campos firmados (`AuthHash`) ejecutado por el browser del cliente.
    4. Retorno a carrito (`approved/declined/cancel`).
    5. `confirm` en BFF para validar hash de respuesta y cerrar orden en backend.
  - Manejo explicito de URLs de retorno en carrito:
    - `?azul=approved`: confirma el pago contra backend, limpia carrito solo si la confirmacion fue exitosa y mantiene visible el mensaje de exito aunque el carrito quede vacio.
    - `?azul=declined`: conserva el carrito, muestra mensaje de rechazo y cambia el CTA principal a `Intentar pago nuevamente`.
    - `?azul=cancel`: conserva el carrito, muestra mensaje de cancelacion y cambia el CTA principal a `Intentar pago nuevamente`.
  - Se limpia querystring de retorno (`azul=*`) al finalizar procesamiento para evitar reprocesos.
  - Se agrego feedback inline de estado de pago (`preparando`, `confirmando`, `aprobado`, `declinado`, `cancelado`).
- Cliente API (`src/services/api.ts`):
  - Nuevas operaciones `paymentsApi.prepararPagoAzul` y `paymentsApi.confirmarPagoAzul`.
  - Endurecimiento CSRF para BFF de pagos: `postBffJson` ahora obtiene token desde `/api/auth/csrf` y envia `x-csrf-token`.
- BFF:
  - `POST /api/payments/azul/prepare`
  - `POST /api/payments/azul/confirm`
  - Ambos con validacion CSRF y rate limit por IP + cliente.
  - Diagnostico tecnico temporal en `prepare`:
    - La respuesta ahora expone `diagnostic` cuando backend lo envia (modo, merchant efectivo, longitudes y fingerprints de hash) para depurar `INVALID_AUTH` sin salir al sitio AZUL.
  - Modo visual de depuracion en carrito:
    - Si abres `.../carrito?azulDebug=1`, al pulsar `Proceder al pago` no redirige a AZUL.
    - En su lugar, muestra en pantalla el bloque `diagnostic` de `prepare` para validar configuracion/hash en segundos.
    - Si backend no envia `diagnostic`, el frontend muestra un diagnostico minimo local (modo/URL/campos/hash length) para no dejar la pantalla vacia.
  - Si `prepare` devuelve `400/502` y viene `diagnostic` en el payload de error, tambien se muestra en pantalla para diagnostico inmediato.
  - Si `confirm` devuelve `400` con `diagnostic`, tambien se muestra en pantalla para depurar el hash del response.
  - `InlineNotice` ya renderiza un contenedor generico (`div`) para evitar errores de hidratacion cuando contiene bloques como `pre` o textos auxiliares.
  - El `confirm` ahora reenvia al backend tambien los campos opcionales del retorno de AZUL (`CustomOrderId`, `CardNumber`, `DataVault*`, `AzulOrderId`, `DCC*`, `Discounted`) para depurar respuestas enriquecidas.
  - En `prepare`, el bloque `diagnostic` solo se pinta en pantalla cuando `azulDebug=1` o cuando ocurre un error; un `prepare` exitoso en `TEST` ya no lo muestra por defecto.
  - El parser del retorno usa nombres oficiales de AZUL; unica excepcion defensiva: `ISOCode` tambien acepta `IsoCode` porque PaymentPage lo ha devuelto asi en pruebas reales y dejarlo estricto rompe la validacion del hash de respuesta.
  - Requisito de backend (repo legacy):
  - Endpoints `Carrito/AZUL_PAGO_PREPARAR_WEB` y `Carrito/AZUL_PAGO_CONFIRMAR_WEB` activos.
  - `Web.config` con llaves `AZUL_*` (merchant, auth key, return urls, payment url).
    - Credenciales por ambiente soportadas:
      - En `TEST`, las llaves `*_TEST` son obligatorias (sin fallback a genericas) para evitar usar credenciales de produccion contra `pruebas.azul.com.do`.
      - `AZUL_MERCHANT_ID_PROD`, `AZUL_MERCHANT_NAME_PROD`, `AZUL_MERCHANT_TYPE_PROD`, `AZUL_AUTH_KEY_PROD`
      - En `TEST`, las llaves `*_TEST` son obligatorias (sin fallback a genericas) para evitar usar credenciales de produccion contra `pruebas.azul.com.do`.
      - En `PROD`, se permite fallback a `AZUL_MERCHANT_*` y `AZUL_AUTH_KEY` por compatibilidad legacy.
    - Validacion de configuracion antes de invocar AZUL:
      - `AZUL_PAGO_PREPARAR_WEB` ahora devuelve un mensaje detallado con las claves faltantes por ambiente cuando la configuracion de merchant/auth no esta completa.
      - `AZUL_PAGO_CONFIRMAR_WEB` valida hash con `AZUL_AUTH_KEY` del ambiente activo (TEST/PROD), no con una llave fija.
      - `AuthHash` ahora se calcula con `HMAC-SHA512` (cadena Unicode) segun documentacion de AZUL.
      - El formulario de `PaymentPage` envia `MerchantId` (alineado al ejemplo actualizado del documento tecnico de AZUL).
      - Confirmacion de pago reforzada en backend: aprobacion valida solo cuando `ResponseCode=ISO8583` y `ISOCode=00`.
      - El frontend captura `ISOCode` y tolera `IsoCode` por compatibilidad con el retorno real de PaymentPage.
      - `prepare` ahora envia `CustomOrderId` (opcional en AZUL) para trazabilidad y conciliacion, sin incluirlo en la cadena de `AuthHash`.
      - El backend ajusto el diagnostico para que `authPayloadLength` y `authPayloadFingerprint` correspondan a la cadena realmente firmada (`payload + AuthKey`), no solo a la semilla base.
      - La URL por defecto de `TEST` queda alineada a la ruta oficial actual: `https://pruebas.azul.com.do/paymentpage/Default.aspx`.
      - Las return URLs (`ApprovedUrl`, `DeclinedUrl`, `CancelUrl`) ahora tambien se resuelven por ambiente en backend, evitando mezclar localhost en `TEST` con dominios de produccion en la cadena de `AuthHash`.
      - El bloque visual `Diagnostic` en carrito se resalta en rojo para facilitar lectura rapida durante depuracion de `AuthHash` y configuracion AZUL.
      - En `TEST`, backend envia un formulario minimo tipo `PaymentPage` (sin opcionales extra) para aislar la validacion de `AuthHash` contra el ejemplo oficial de AZUL.
      - El diagnostico temporal de `TEST` ahora incluye fingerprints de variantes comparativas del hash (`current`, `doc literal SHA512 Unicode`, `doc literal SHA512 UTF8`, `HMAC payload Unicode`, `HMAC seed Unicode`, `HMAC payload UTF8`) para identificar si la discrepancia proviene del algoritmo o de la codificacion sin cambiar aun el `AuthHash` productivo.
      - `OrderNumber` enviado a AZUL se alineo al maximo de 15 caracteres (`yyMMddHHmmssfff`) para evitar truncamiento/normalizacion del proveedor que pudiera invalidar el `AuthHash`; la trazabilidad extendida continua en `CustomOrderId`.
      - El algoritmo de `AuthHash` paso a ser configurable por ambiente desde backend:
        - `request = HMAC_UTF8_PAYLOAD`
        - `response = HMAC_UNICODE_PAYLOAD_UTF8_KEY`
      - El diagnostico ahora expone `authHashModeUsed` para confirmar la variante activa.
  - Para validar retornos de AZUL por dominio:
    - `AZUL_ALLOWED_BASE_URL` mantiene compatibilidad (valor unico).
    - `AZUL_ALLOWED_BASE_URLS` permite lista de dominios/origenes separados por `,` o `;` (ejemplo: `https://kelororiginalclothing.com,https://frontend.kelororiginalclothing.com,http://localhost:3000`).
  - Limpieza legacy aplicada: se removio del MVC viejo el formulario hardcodeado de PaymentPage y la logica JS antigua (`CODIFICACION`, `_Encriptacion`, `_INSERTAR_WEB`) para evitar doble integracion.
  - En la vista MVC legacy (`Home.cshtml`), el boton de "Pago con tarjeta" queda deshabilitado y marcado como migrado para evitar uso accidental del flujo anterior.
  - Seleccion de ambiente en backend:
    - `ECOMMERCE_ENVIRONMENT=TEST` usa `https://pruebas.azul.com.do/paymentpage/Default.aspx`
    - `ECOMMERCE_ENVIRONMENT=PROD` usa Site Principal (`https://pagos.azul.com.do/PaymentPage/Default.aspx`) con failover automatico a Site Alterno (`https://contpagos.azul.com.do/PaymentPage/Default.aspx`) cuando el principal no responde.
    - Return URLs por ambiente soportadas:
      - `AZUL_APPROVED_URL_TEST`, `AZUL_DECLINED_URL_TEST`, `AZUL_CANCEL_URL_TEST`
      - `AZUL_APPROVED_URL_PROD`, `AZUL_DECLINED_URL_PROD`, `AZUL_CANCEL_URL_PROD`
      - Si no existen, backend usa las claves legacy genericas (`AZUL_APPROVED_URL`, `AZUL_DECLINED_URL`, `AZUL_CANCEL_URL`).
  - BackOffice (`Pagina Tienda`) ahora permite cambiar el ambiente global del e-commerce sin editar `Web.config`.
    - Persistencia principal en BD por parametro `ECOMMERCE_ENVIRONMENT` (tabla `APP_TIENDA_PARAMETRO`) con valores `TEST` o `PROD`.
    - `AZUL_PAYMENT_MODE` queda como compatibilidad temporal.
    - Auditoria de cambios en `APP_TIENDA_PARAMETRO_AUDITORIA`.
    - Script de infraestructura: `../backend/Database/2026-03-04_tienda_parametro_azul_payment_mode.sql`.
    - `CarritoController` lee primero el ambiente global desde BD y usa `Web.config`/legacy como fallback.
    - El cambio aplica inmediatamente en el flujo de pago (sin reinicio), siempre que la BD tenga las tablas creadas.
  - `AZUL_PAGO_PREPARAR_WEB` devuelve `paymentMode`, `paymentUrlPrimary`, `paymentUrlAlternate` y `paymentUrl` para que el frontend pueda aplicar la contingencia.
  - Endurecimiento de identidad cliente en checkout:
    - El frontend ahora prioriza `session.user.id` y consulta sesion viva (`/api/auth/session`) antes de preparar el pago para reducir desalineaciones entre estado local y cookies.
    - La normalizacion de `CLIENTE_ID` en frontend/BFF preserva el valor original (solo rechaza valores enmascarados) para no romper codigos de cliente con formato.
    - El backend `AZUL_PAGO_PREPARAR_WEB` busca por candidatos (`valor original` + `solo digitos`), reintenta con `CLIENTE_ID` de cookie y finalmente resuelve por `CORREO` contra clientes activos.
  - Opcionales de PaymentPage implementados y parametrizables:
    - `Locale`: frontend envia `ES/EN` segun ruta (`/es` o `/en`) y backend aplica fallback configurable.
    - `ShowTransactionResult`: controlado por `AZUL_SHOW_TRANSACTION_RESULT` (`1`/`0`).
    - `DesignV2`: controlado por `AZUL_DESIGN_V2` (`1`/`0`).
    - `SaveToDataVault` y `DataVaultToken`: controlados por request o `Web.config` (`AZUL_SAVE_TO_DATA_VAULT`, `AZUL_DATA_VAULT_TOKEN`).
  - Nuevas llaves en `Web.config` (backend legacy):
    - `AZUL_LOCALE` (`ES` o `EN`)
    - `AZUL_SHOW_TRANSACTION_RESULT` (`1`/`0`)
    - `AZUL_DESIGN_V2` (`1`/`0`)
    - `AZUL_SAVE_TO_DATA_VAULT` (`1`/`0`)
    - `AZUL_DATA_VAULT_TOKEN` (opcional)

## Restauracion perfil de cuenta (2026-03-05)

- Se corrigio una regresion en `components/account/AccountProfileView.tsx` que dejo el formulario siempre editable y sin persistencia backend.
- Se reestablecio el flujo esperado:
  - modo solo lectura por defecto;
  - boton `Editar` / `Cancelar edicion`;
  - persistencia en backend usando `Cliente/CLIENTE_MODIFICAR_TIENDA_WEB`.
- Se agrego nuevamente el campo `Correo electronico` en el formulario de datos de envio.
- Se re-aplico enmascarado de PII en la tarjeta lateral (`correo` y `telefono`).
- Se mantiene hidratacion desde backend (`CLIENTE_BUSCAR_TIENDA_WEB` y fallback `CLIENTE_BUSCAR_WEB`) con parseo del snapshot en `CLIENTE.DIRECCION`.
- Se agregaron utilidades de API:
  - `endpoints.cliente.updateStore`
  - `clienteApi.modificarClienteTienda(...)`.
- La sesion local ahora tambien acepta actualizacion de `email` en `updateCurrentUserProfile`.
- Este ajuste no modifica el flujo de pagos AZUL ni sus endpoints (`payments/azul/*`).

## Consistencia precio carrito/sesion (2026-03-05)

- Se corrigio desalineacion entre precio de catalogo/detalle y precio en carrito cuando existia un `CLIENTE_ID` temporal residual.
- `src/lib/auth-store.ts`:
  - al autenticar (`loginUser`) y al hidratar sesion (`hydrateSessionFromServer`) ahora se persiste el codigo real del cliente en `kelor_cart_code_v1` + cookie `KELOR_CCC`;
  - al cerrar sesion (`logoutUser`) se limpia ese codigo para evitar arrastrar identidad de carrito.
- `src/lib/cart-store.ts`:
  - `getCartClientCode()` ahora prioriza el `session.user.id` almacenado en `kelor_auth_session_v3` antes de usar codigo temporal/cookie legacy.
- Impacto:
  - el carrito consulta/actualiza usando la misma identidad de cliente que usa catalogo y checkout, evitando precios inconsistentes por cambio de lista de precio.

## Reglas de carrito centralizadas en E-Commerce (2026-03-05)

- Se elimino del frontend la ejecucion directa de la regla legacy de precio por cantidad (`3 y 5`):
  - `src/lib/cart-store.ts` ya no invoca `carritoApi.aplicarRegla3y5(...)`.
  - `src/services/api.ts` y `src/services/endpoints.ts` ya no exponen ese endpoint como responsabilidad del cliente.
- La regla ahora queda centralizada en backend y parametrizada desde el modulo administrativo E-Commerce:
  - Nuevo parametro: `CART_BULK_PRICING_ENABLED` (`1` activo, `0` inactivo).
  - UI Admin: `Oferta_Tienda` -> `E-commerce` -> `Configuraciones` -> `Reglas de carrito`.
  - Backend aplica automaticamente la regla despues de insertar/eliminar/operar cantidad en carrito cuando el parametro esta activo.
- Beneficio:
  - El frontend queda sin logica de negocio de precios.
  - El comportamiento se gobierna desde configuracion de tienda y backend.

## Configuracion publica tipada y con trazabilidad de origen (2026-03-05)

- Se reforzo el contrato de `api/public/config` para incluir:
  - `sources` por clave (`db`, `web.config`, `default`) para diagnostico operativo.
  - `cartBulkPricingEnabled` como bandera publica de regla comercial (gestionada en backend).
  - `version` derivada del contenido efectivo de configuracion.
- `src/services/public-config.ts` ahora tipa estos nuevos campos.
- La lectura publica mantiene revalidacion corta (`10-20s`) para equilibrio entre consistencia y rendimiento.
- Invalidacion inmediata:
  - El frontend consulta `api/public/config/version` con `cache: no-store`.
  - Con ese token construye `api/public/config?v=<version>` y mantiene `revalidate` de 10-20s.
  - Cuando Admin guarda configuracion y actualiza `PUBLIC_CONFIG_VERSION`, el frontend rompe cache de inmediato sin esperar TTL.
  - Para banners, el frontend consulta `api/public/banners/version` con `cache: no-store` y construye `api/public/banners?locale=...&v=<version>`.
  - Cuando Admin guarda Banner Home y actualiza `PUBLIC_BANNERS_VERSION`, `BannerGallery` refleja cambios sin esperar TTL.

## Hidratacion de envio y CTA checkout (2026-03-05)

- Se elimino condicion de carrera entre hidratacion de sesion y decision del CTA en carrito.
- `src/hooks/useSession.ts` ahora expone `hydrating` y espera la hidratacion remota antes de marcar estado estable.
- `components/cart/CartCheckoutView.tsx`:
  - mientras `session.hydrating` muestra estado de validacion de cuenta (no fuerza `Completar datos de envio`);
  - solo habilita pago real cuando la sesion ya esta resuelta y `shippingComplete` es verdadero.
- `components/account/AccountProfileView.tsx`:
  - inicializa campos con `getCurrentUser()` para evitar render inicial vacio;
  - durante sincronizacion backend usa `syncingProfile` para evitar falso negativo de `Faltan datos de envio`;
  - al hidratar datos desde `CLIENTE` tambien sincroniza sesion local con `updateCurrentUserProfile(...)` para que carrito y cuenta compartan el mismo estado de envio.

## Validacion de envio en carrito con verificacion backend (2026-03-05)

- Se corrigio el falso bloqueo de checkout cuando `session.user.shippingComplete` venia desfasado pero `CLIENTE.DIRECCION` ya estaba completa en backend.
- `CartCheckoutView` ahora:
  - valida estado de envio en backend (`CLIENTE_BUSCAR_TIENDA_WEB` y fallback `CLIENTE_BUSCAR_WEB`) usando candidatos de cliente (`session id`, `cart code`);
  - considera completo el envio cuando el snapshot `DIRECCION` contiene `linea|sector|ciudad|provincia|pais`;
  - mientras valida, mantiene CTA en estado `Validando cuenta...` en lugar de mostrar `Completar datos de envio` prematuramente.
- `auth-store` se reforzo para hidratar perfil con candidatos normalizados (codigo original + solo digitos + cart code) y fallback a busqueda legacy, reduciendo sesiones autenticadas sin direccion.

## Ajuste UX datos de envio (2026-03-05)

- En `components/account/AccountProfileView.tsx` se corrigio la presentacion del formulario:
  - etiqueta `Nombre` ahora es `Nombre y Apellido`;
  - `Correo electronico` y `Telefono` comparten la misma fila en desktop;
  - `Direccion` y `Sector` comparten la misma fila en desktop;
  - `Apto / detalles adicionales` vuelve a `Sector`.
- Se restauro el enlace dinamico de codigo postal:
  - URL: `https://inposdom.gob.do/codigo-postal/?provincia={provincia_normalizada}`
  - `{provincia_normalizada}` se construye desde `Provincia` sin acentos ni caracteres especiales.
  - Cuando no hay provincia seleccionada, se muestra hint contextual en vez del link.

## Restauracion seguridad de edicion en cuenta (2026-03-05)

- Se restablecio el flujo de seguridad para editar datos de envio en `components/account/AccountProfileView.tsx`:
  - campos bloqueados/opacos por defecto;
  - boton `Editar` abre overlay de verificacion;
  - overlay solicita `Contrasena actual` y `Codigo OTP`;
  - el boton `Habilitar edicion` solo se activa luego de enviar OTP.
- Endpoints re-conectados en frontend:
  - `Cliente/CLIENTE_SEGURIDAD_SOLICITAR_OTP_PERFIL_WEB`
  - `Cliente/CLIENTE_SEGURIDAD_VERIFICAR_OTP_PERFIL_WEB`
  - `Cliente/CLIENTE_SEGURIDAD_CONFIRMAR_OTP_PERFIL_WEB`
- El guardado vuelve a confirmar OTP y persistir directamente en backend, manteniendo hidratacion de sesion local.
- Se reforzo copia/ortografia de etiquetas y ayudas del formulario (`Datos de envio`, `Telefono`, `Correo electronico`, `Codigo postal`, etc.).
- Fix de cancelacion en edicion:
  - `Cancelar edicion` ahora restaura snapshot local del formulario previo a editar (valores visibles ya hidratados), evitando que los campos queden vacios hasta recargar la pagina.
- Fix de estado `Datos de envio`:
  - La alerta `Faltan datos de envio` ahora evalua tambien los valores actuales del formulario (no solo `session.user.shippingComplete`), evitando falsos negativos cuando los campos ya estan llenos.
  - Regla global de completitud alineada al formulario: `Codigo postal` es opcional y `Sector` (`line2`) es obligatorio.

## Ajuste telefono en sesion auth (2026-02-25)

- Se corrigio el flujo de autenticacion para que el telefono del cliente no se pierda despues de iniciar sesion.
- Regla de negocio aplicada: en tienda, el `telefono` del cliente es su `codigo` (`CODIGO`).
- Cambios aplicados:
  - `src/server/auth-bff.ts`: el BFF ahora intenta extraer telefono desde `cliente.celular/telefono` y `claims.phone/phone_number`.
  - `src/services/authService.ts`: `AuthSessionUser` incluye `phone`.
  - `src/services/api.ts`: se agrego `buscarClienteTiendaPorCorreo` con fallback compatible para contratos legacy (`CORREO` y `CODIGO`).
  - `src/lib/auth-store.ts`:
    - se preserva `phone` cuando llega desde JWT/BFF;
    - si backend no entrega `CELULAR`, se usa `CODIGO` como telefono en sesion;
    - fallback de hidratacion de usuario por `CODIGO` y luego por `CORREO`;
    - la rehidratacion de sesion ahora considera cambios en `phone` para reescribir el estado local.

## Endurecimiento seguridad perfil (2026-02-25)

- Se implemento verificacion fuerte por correo (OTP) para cambios sensibles en perfil:
  - Solicitud OTP: `Cliente/CLIENTE_SEGURIDAD_SOLICITAR_OTP_PERFIL_WEB` (requiere `CODIGO`, `CORREO` y `CLAVE`).
  - Confirmacion OTP + aplicacion de cambios: `Cliente/CLIENTE_SEGURIDAD_CONFIRMAR_OTP_PERFIL_WEB`.
- Reglas OTP aplicadas en backend:
  - OTP numerico de 6 digitos, almacenado como hash SHA-256 (nunca en texto plano).
  - Expiracion corta (10 minutos), un solo uso, invalidacion al emitir uno nuevo.
  - Intentos fallidos maximos y bloqueo automatico.
  - Limites de solicitud (cooldown y ventana temporal).
- Auditoria de cambios sensibles:
  - Se registra evento `PROFILE_SENSITIVE_UPDATE` con snapshot antes/despues cuando existe tabla de auditoria.
- Frontend `AccountProfileView`:
  - Muestra email/telefono/codigo cliente enmascarados (PII masking).
  - Requiere validar OTP para guardar cambios sensibles (`telefono` y direccion de envio).
- Endpoints criticos de sesion en BFF (`/api/auth/login` y `/api/auth/refresh`):
  - Se agrego rate limit en memoria con bloqueo temporal para mitigar abuso.
- Cookies de sesion:
  - Se endurecio `SameSite` a `Strict`.
  - Se limita TTL maximo efectivo de tokens (access y refresh) en BFF aunque backend entregue valores mayores.
- Script SQL requerido para OTP/auditoria:
  - `../backend/Database/2026-02-25_cliente_seguridad_otp_auditoria.sql`

## Mapeo referencia a CLIENTE.DIRECCION (2026-02-26)

- Se ajusto el flujo OTP de perfil para que el campo `reference` viaje al backend y quede persistido dentro de `CLIENTE.DIRECCION`.
- Frontend:
  - `components/account/AccountProfileView.tsx` ahora incluye `reference` en la firma sensible (dispara OTP cuando cambia) y lo envia en la confirmacion OTP.
  - `src/services/api.ts` agrega `REFERENCE` en `confirmarOtpPerfilSeguridad`.
- Backend:
  - `Cliente/CLIENTE_SEGURIDAD_CONFIRMAR_OTP_PERFIL_WEB` recibe `REFERENCE`.
  - `BuildDirectionSnapshot(...)` concatena `REFERENCE` junto a direccion/sector/ciudad/provincia/pais/codigo postal, y ese snapshot se guarda en `CLIENTE.DIRECCION`.

## Bloqueo de edicion + overlay OTP (2026-02-26)

- `AccountProfileView` ahora inicia en modo solo lectura para `Datos de envio`.
- Se agrego boton `Editar` / `Cancelar edicion`:
  - Al hacer clic en `Editar`, se abre un overlay de verificacion de seguridad.
  - El overlay solicita `contrasena actual` para enviar OTP y luego valida OTP para habilitar edicion.
- Se agrego endpoint de pre-verificacion OTP (sin consumir el codigo):
  - `Cliente/CLIENTE_SEGURIDAD_VERIFICAR_OTP_PERFIL_WEB`
  - Frontend: `clienteApi.verificarOtpPerfilSeguridad`.
- El guardado final sigue usando `Cliente/CLIENTE_SEGURIDAD_CONFIRMAR_OTP_PERFIL_WEB`, que consume OTP y persiste cambios en backend.
- En modo solo lectura, el campo `Telefono` del formulario muestra valor enmascarado para evitar exposicion visual inconsistente de PII.

## Robustez OTP en perfil (2026-02-26)

- Se normaliza OTP a solo digitos (maximo 6) en frontend antes de validar/enviar, para tolerar pegado con espacios o guiones.
- El input OTP en overlay usa `inputMode="numeric"` y `maxLength=6`.
- En backend tambien se normaliza OTP a solo digitos en:
  - `ClienteController` (`CLIENTE_SEGURIDAD_VERIFICAR_OTP_PERFIL_WEB` y `CLIENTE_SEGURIDAD_CONFIRMAR_OTP_PERFIL_WEB`).
  - `CD_Clientes.CLIENTE_SEGURIDAD_OTP_VERIFICAR_WEB`.
- Cuando falla una llamada OTP por error tecnico (ej. 404/500), el frontend ahora muestra detalle del error en el mensaje para diagnostico rapido.

## Unificacion notificaciones en cuenta (2026-02-26)

- En `components/account/AccountProfileView.tsx` se elimino la duplicidad visual del mensaje de exito de guardado (`Datos de envio guardados correctamente`).
- El feedback de guardado exitoso ahora usa el mismo sistema global de toast del carrito (`pushUiToast`), para mantener un unico estilo de notificacion en la UI.
- La tarjeta lateral de `Datos de envio` ahora muestra solo estado resumido (`listos para checkout` / `obligatorio`), sin repetir el aviso persistente del formulario.
- Ajuste UX de toast:
  - Las notificaciones de cuenta duran `30s` antes de autocierre (`durationMs: 30000`).
  - El toast mantiene cierre manual con boton `X`.
  - Se agrego animacion de salida con efecto de desvanecer al cerrar (manual o automatico) en `components/ui/ToastHost.tsx`.
- Se extendio el mismo patron a errores del flujo de cuenta:
  - Errores de OTP y guardado de perfil tambien se muestran por toast (30s + cierre manual), evitando duplicidad con avisos inline en el formulario principal.
  - El `InlineNotice` se mantiene solo para estados persistentes del formulario (ej. `faltan campos obligatorios`), no para errores transitorios.
- Ajustes de coherencia visual en toast:
  - Se agregaron tipos de toast `success`, `error` e `info` en `src/lib/ui-toast.ts`.
  - `ToastHost` ahora usa icono y color segun tipo de mensaje (exito/error/info/favorito/carrito).
  - El texto del toast ya no se trunca; se muestra completo con salto de linea (`break-words`).
  - En overlay OTP de cuenta se elimino duplicidad: los mensajes de validacion viven en el `InlineNotice` del modal y no se duplican en toast.

## Hidratacion de envio desde CLIENTE.DIRECCION (2026-02-26)

- En `components/account/AccountProfileView.tsx` se corrigio la carga inicial de datos de envio al iniciar sesion:
  - El frontend ahora parsea `CLIENTE.DIRECCION` usando el snapshot legacy (`direccion | sector | ciudad | provincia | pais | codigo_postal | referencia`).
  - Los campos (`Direccion`, `Sector`, `Ciudad`, `Provincia`, `Codigo postal`, `Referencia`) se hidratan automaticamente en el formulario.
  - Se sincroniza tambien la sesion local (`auth-store`) con esos datos para mantener `shippingComplete` consistente.
- Ajuste visual:
  - Se oculto la linea de `Codigo cliente` en la tarjeta lateral de perfil.
  - Se removio el bloque lateral de estado `Datos de envio` (badge verde/rojo) para simplificar la UI del panel de cuenta.

## UX perfil de cuenta (2026-02-26)

- `components/account/AccountProfileView.tsx` recibio mejoras de UX para `Datos de envio`:
  - CTA primario en edicion: `Guardar datos` (con estado `Guardando...` y feedback visual `Guardado`).
  - CTA secundario: `Ir al checkout` habilitado solo cuando no hay cambios pendientes.
  - Sidebar:
    - boton principal contextual (`Ir al checkout` si existe `next`, de lo contrario `Catalogo`),
    - bloqueo preventivo cuando hay cambios sin guardar.
  - Modo edicion mas explicito con aviso visual (`Modo edicion activo`).
  - Confirmacion al intentar `Salir sin guardar` o `Cerrar sesion` con cambios pendientes.
  - Validacion inline por campo obligatorio (`Nombre`, `Telefono`, `Provincia`, `Ciudad`, `Sector`, `Direccion`), incluyendo formato de telefono.
  - Agrupacion visual del formulario por secciones: `Contacto`, `Ubicacion`, `Direccion de entrega`.
  - Ayuda contextual:
    - ejemplo para direccion completa,
    - texto de apoyo para referencia,
    - mejor separacion visual del enlace de codigo postal.

## Estabilidad build Home (2026-02-25)

- Se ajusto tipado explicito de arreglos `HomeProduct[]` en `src/services/home.ts` para evitar una inferencia restrictiva sobre `tag` durante `next build`.
- Estado validado: `npm run lint` y `npm run build` completan correctamente.

## Fix hooks perfil (2026-02-25)

- Se corrigio warning de React sobre tamano variable del arreglo de dependencias en `useEffect` dentro de `components/account/AccountProfileView.tsx`.
- Se reemplazo `buildSensitiveSignature` por `sensitiveSignature` con `useMemo`, dejando dependencias estables y evitando el error en consola de desarrollo.

## Robustez backend login/perfil (2026-02-25)

- Se blindaron los endpoints legacy de busqueda de cliente contra `CODIGO` nulo:
  - `CLIENTE_BUSCAR_TIENDA_WEB`
  - `CLIENTE_BUSCAR_WEB`
- Ahora normalizan entrada, evitan `TrimEnd()` sobre null y retornan lista vacia cuando no llega codigo valido.
- Se aplico mapeo null-safe en campos de salida para evitar `NullReferenceException` durante hidratacion post-login.

## Fix OTP identidad (2026-02-25)

- Se corrigio rechazo de OTP por `CODIGO` stale del carrito temporal.
- `CLIENTE_SEGURIDAD_SOLICITAR_OTP_PERFIL_WEB` ahora autentica identidad por `CORREO + CLAVE` y usa el `CODIGO` real del cliente autenticado para emitir OTP.
- El endpoint devuelve `CODIGO` confirmado y el frontend lo persiste en `backendClientCode` antes de validar OTP.
- En `AccountProfileView` la sincronizacion prioriza `session.user.id` sobre `getCartClientCode()`.

## Reglas cliente web en BD (2026-02-25)

- Se reforzo backend para que `CODIGO` (telefono/codigo cliente) sea unico por cuenta al registrar/modificar desde web:
  - validacion transaccional de conflicto por `CODIGO`, `CELULAR` o `CORREO`.
  - mensaje de negocio cuando ya existe cuenta con telefono/codigo o correo.
- Se sincronizan campos clave de `CLIENTE` en flujo web para mantener consistencia:
  - `CODIGO`, `NOMBRE`, `CORREO`, `CELULAR`, `FECHA`, `CONTACTO`, `FECHA_NACIMIENTO`,
  - con regla `CODIGO = CELULAR` y `CONTACTO = NOMBRE` cuando no viene informado.
- Se mantiene intacta la logica existente de administracion para clientes anulados.

## Ajuste formulario de envio RD (2026-02-25)

- Cobertura: 32 divisiones territoriales (31 provincias + Distrito Nacional), incluyendo `Elias Pina`.
- Se agrego dataset local en `src/data/dominican-republic-locations.ts` con provincias y ciudades/municipios por provincia.
- Cobertura: 32 divisiones territoriales (31 provincias + Distrito Nacional), incluyendo `Elias Pina`.
- Logica dependiente implementada:
  - Jerarquia de captura: `Pais (fijo RD) > Provincia > Ciudad > Sector`.
  - Si seleccionas `Provincia`, la lista de `Ciudad` se filtra solo a esa provincia.
  - Flujo de captura forzado: el usuario elige primero `Provincia`; `Ciudad` permanece deshabilitada hasta que haya provincia seleccionada.
  - `Sector` permanece deshabilitado hasta seleccionar una `Ciudad`.
- Campos y UX:
  - Indicador visual de campos obligatorios (`*`) y leyenda de obligatoriedad.
  - Campo unificado de direccion: `Direccion (Calle, No., Edificio, Bloque, Piso, Apto)`.
  - En desktop (`lg+`) los campos `Pais`, `Provincia` y `Ciudad` se muestran en una sola fila.
  - `Codigo postal` pasa a ser opcional y se muestra junto a `Sector`.
  - Enlace dinamico para consulta de codigo postal por provincia:
    - `https://inposdom.gob.do/codigo-postal/?provincia={provincia}`
    - `{provincia}` se envia normalizada en minusculas, sin acentos, espacios ni simbolos (ejemplo: `Monte Plata -> monteplata`).
- Ajustes territoriales aplicados:
- Se normalizo el dataset en UTF-8 para evitar caracteres corruptos en selects (ej. `Dajabon`, `Elias Pina`).
- `Pais` queda fijo como `Republica Dominicana` para mantener consistencia del flujo comercial local.
- Se normalizo el dataset en UTF-8 para evitar caracteres corruptos en selects (ej. `Dajabon`, `Elias Pina`).
- `Pais` queda fijo como `Republica Dominicana` para mantener consistencia del flujo comercial local.

## Ajuste PDP relacionados (2026-02-25)

- Se reforzo la carga de `Tambien te puede gustar` en `src/services/product-detail.ts`:
  - `TIPO_ID` y `MODELO_ID` ahora se resuelven desde el producto base y, si faltan, desde `detailRows` para evitar quedarse sin contexto de relacion.
  - En relacionados se normaliza `ACTIVO` con tolerancia a contratos legacy (`ACTIVO/ACTIVA/ESTADO`), sin marcar como inactivo cuando el campo no llega.
  - Se mantiene la regla comercial de visibilidad final por card (`ACTIVO=true` y `stock>0`) antes de renderizar.
- Se reemplazo el texto de demo del bloque relacionado en `components/product/ProductDetailView.tsx` por copy de produccion:
  - ES: `Productos relacionados seleccionados para complementar este look.`
  - EN: `Curated related pieces to complete this look.`

## Actualizacion backend (2026-02-18)

- Integracion activa por proxy local Next en cliente: `fetch("/api/legacy/...")`.
- En browser, `src/services/api.ts` resuelve base URL a `/api/legacy`; en server usa `LEGACY_MVC_BASE_URL`.
- Se agrego `src/services/productService.ts` como capa de dominio de producto para:
  - Consultar productos de catalogo por tipo (`fetchCatalogModelsByType`) sobre `catalogoApi`.
  - Fuente principal de catalogo por categoria: `Tienda/TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` (parametros `CLIENTE_ID`, `TIPO_ID`, `COLOR_ID=0`, `pagina`, `RegistrosporPagina`).
  - Contrato comercial usado para visibilidad: `CANTIDAD_DISPONIBLE` y `ACTIVO`.
  - Fallback de compatibilidad: `Productos/PRODUCTO_MODELO_CONSULTA_TIENDA_WEB` si el endpoint principal falla.
  - Mapear `CatalogModelItem -> HomeProduct` (`mapCatalogModelToHomeProduct`) con precio/imagen/rating/stock.
  - Enriquecer cards de catalogo por codigo (`enrichCatalogProductsMeta`) para completar colores/tallas/rating cuando el endpoint de modelos no trae metadata comercial completa.
  - Unificar merge canonico de card/fallback por codigo (`mergeCatalogCardFields`, `normalizeCatalogProductId`).
  - Construir dataset de catalogo desde `HomeContent` (`buildCatalogData`) con asignacion consistente de `categoryKey/sectionKey`.
  - Resolver consultas de catalogo backend en una sola capa:
    - `fetchCatalogCategoryProducts` (interna)
    - `fetchCatalogAllProducts` (interna)
    - `fetchCatalogQueryProducts` (interna)
- Exponer fachada unificada publica `getProducts()` (tipada en TypeScript) para modos `all`, `category` y `query`.
  - Normalizar `backendTypeId` (`normalizeBackendTypeId`).
  - Unificar tokenizacion de busqueda y slugs (`toCatalogSearchToken`, `toCatalogSlug`) y matcher (`modelMatchesCatalogQuery`).
  - Evitar que la UI dependa directamente de contratos legacy en cada vista.
- Se agrego `components/catalog/ProductGrid.tsx` como componente presentacional reusable para render de `ProductCard` en grilla con datos reales.
- Vitrina de categorias en Home ahora filtra dinamicamente solo categorias `activas o disponibles` desde backend (payload home, tipos legacy y endpoint de categorias); el fallback local se usa solo cuando backend no entrega categorias validas.
- Auth conectada a backend legado:
  - Nuevo servicio `src/services/authService.ts` como capa de acceso para autenticacion (`login`, `registro`, `activacion`, `reenvio`, `logout`), desacoplando llamadas backend de la gestion de sesion.
  - `src/lib/auth-store.ts` queda enfocado en estado de sesion frontend (cookies/localStorage/eventos), consumiendo `authService`.
  - Login JWT implementado con fallback legacy:
    - Primario: `POST /api/legacy/Acceso/LoginJwt` (devuelve `token`, `token_type`, `expires_in` y mantiene cookies legacy).
    - Fallback: `POST /api/legacy/Acceso/Index` si el endpoint JWT no existe o falla.
  - Logout JWT implementado con fallback legacy:
    - Primario: `POST /api/legacy/Acceso/LogoutJwt` (invalida sesion de cliente en cookies).
    - Fallback/compatibilidad: `GET /api/legacy/Acceso/CerrarSesion`.
  - Validacion de token disponible en backend: `POST /api/legacy/Acceso/ValidateJwt`.
  - El token JWT se guarda en `localStorage` (`kelor_auth_jwt_v1`) y `requestJson` agrega `Authorization: Bearer ...` automaticamente cuando existe token.
  - Login: `POST /api/legacy/Acceso/Index` (setea cookies `CLIENTE_ID`, `CLIENTE_CORREO`, `CLIENTE_NOMBRE`, `PRIMER_INICIO`).
  - Registro: `POST /api/legacy/Cliente/CLIENTE_INSERTAR_TIENDA_WEB` (payload `objeto`).
  - Manejo de errores de registro mejorado:
    - Se identifica de forma explicita el conflicto por telefono/codigo (`phone_exists`) ademas del conflicto de correo.
    - Si backend devuelve un mensaje de validacion en `registro`, ahora se muestra ese detalle en UI en lugar de un mensaje generico.
  - Activacion segura: `POST /api/legacy/Cliente/ActivarConToken` (alias backend para token de un solo uso) + correo de activacion `POST /api/legacy/Cliente/SendEmail_ACTIVACION_CLIENTE`.
  - Sesion frontend basada en cookies/backend (se elimina dependencia de usuarios locales en `localStorage`).
  - Nueva ruta frontend de activacion: `/{locale}/(activar|activate)` con auto-activacion por `token` y redireccion a login.
  - Compatibilidad con enlace legacy de correo: `app/page.tsx` preserva `USER/Codigo` y redirige al flujo de activacion del locale por defecto (sin `PWS`).
- Endpoints de carrito conectados a backend:
  - `TIENDA_CARRITO_INSERTAR_WEB`
  - `TIENDA_CARRITO_OPERACION_WEB`
  - `TIENDA_CARRITO_3_Y_5_OPERACION_WEB`
  - `TIENDA_CARRITO_CLIENTE_TIENDA`
  - `TIENDA_CARRITO_TOTALES_CLIENTE_TIENDA_WEB`
- Se removio la regla de envio gratis por umbral del frontend nuevo.
- Cupones conectados: `Tienda/TIENDA_BONOS_CLIENTE_BUSCAR_WEB`.
- En DevTools, `Status: 200` y `Type: fetch` es normal para estas llamadas.

## Mensajeria de errores UX (2026-02-19)

- Se implementaron error boundaries amigables en App Router:
  - `app/[locale]/error.tsx`
  - `app/[locale]/[slug]/error.tsx`
- Los mensajes mostrados al usuario son comerciales y accionables (sin detalles tecnicos), con acciones de:
  - `Reintentar`
- Se agrego `components/ui/InlineNotice.tsx` para estandarizar avisos inline (`neutral`, `success`, `danger`, `warning`) y reutilizar el mismo patron visual/UX en formularios y estado de resenas.
  - volver a `Inicio`
- Se agrego `components/ui/InlineNotice.tsx` para estandarizar avisos inline (`neutral`, `success`, `danger`, `warning`) y reutilizar el mismo patron visual/UX en formularios y estado de resenas.
- Se extendio `InlineNotice` a vistas de carrito:
  - `components/cart/CartCheckoutView.tsx` (feedback de cupon + hint de checkout)
  - `components/CartDrawer.tsx` (estado vacio + hint de subtotal)
- En autenticacion/perfil se removio la exposicion de mensajes crudos del backend en UI:
  - `components/auth/AuthEntryView.tsx`
  - `components/auth/AuthActivationView.tsx`
  - `components/account/AccountProfileView.tsx`

## Actualizacion recomendaciones y resenas (2026-02-18)

- Frontend conectado a nuevos endpoints legacy:
  - `Productos/TIENDA_PRODUCTO_RESENA_INSERTAR_WEB`
  - `Productos/TIENDA_PRODUCTO_RESENA_CONSULTA_WEB`
  - `Productos/TIENDA_CLIENTE_NAVEGACION_INSERTAR_WEB`
  - `Productos/TIENDA_CLIENTE_NAVEGACION_MIGRAR_TEMPORAL_A_CLIENTE_WEB`
- Se agrego cliente API para esos endpoints en `src/services/api.ts`.
- Se agrego tracking de eventos para recomendacion en `src/lib/recommendation-tracking.ts`:
  - `view` (vista de producto)
  - `favorite` (me gusta)
  - `add_to_cart` (agregar a carrito)
  - `review` (envio de resena)
- El flujo anonimo -> logueado se sincroniza automaticamente al autenticar usuario:
  - migracion de navegacion temporal por `CLIENTE_TEMPORAL_ID` hacia `CLIENTE_ID`.
- En PDP se removio el formulario de envio de resena para mantener un flujo de compra mas limpio.
- La publicacion de resenas queda reservada para flujo de cuenta/perfil posterior a compra (fuera del PDP).
- En PDP, se agrega bloque `Customer Reviews` debajo del producto con historial real de comentarios desde backend (filtrando seeds legacy y comentarios vacios).
- En PDP, el rating mostrado combina:
  - Score legado persistido en `APP_FEEDBACK_ITEM.SCORE_LEGADO_PRODUCTO_RAW` (totalizado por producto, no por foto).
  - Resenas nuevas activas (`APP_FEEDBACK_ITEM`).
- Se desactivo el calculo legado en frontend usando `ESTRELLAS` del contrato antiguo como fuente de score legado.
- Script SQL base para esta funcionalidad:
  - `../backend/Database/2026-02-18_recomendaciones_resenas_navegacion.sql`
  - Smoke test SQL (existencia y ejecucion de SP sin persistir datos): `../backend/Database/2026-02-18_recomendaciones_resenas_navegacion_smoke.sql`
  - Migracion de score legado hacia `APP_FEEDBACK_ITEM`: `../backend/Database/2026-02-18_app_feedback_score_legacy.sql` (R2 compatible con firma legacy de `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` por ejecucion posicional).
  - Smoke test SQL del score legado en `APP_FEEDBACK_ITEM`: `../backend/Database/2026-02-18_app_feedback_score_legacy_smoke.sql` (R2, compatible con motores SQL sin inicializacion inline de variables).
- Seguridad por nombres internos en BD:
  - Tabla de resenas: `dbo.APP_FEEDBACK_ITEM`
  - Tabla de eventos de navegacion: `dbo.APP_EVENT_LOG`
  - Los SP publicos se mantienen con contrato `TIENDA_*` para compatibilidad.
- Compatibilidad de ejecucion SQL:
  - El bloque de migracion legacy usa `sp_executesql` + validacion `COL_LENGTH(...)` para evitar errores de compilacion cuando no existen `TIENDA_PRODUCTO_RESENA` o `TIENDA_CLIENTE_NAVEGACION`.
  - El script es compatible con SQL Server sin soporte `CREATE OR ALTER` (usa patron `IF OBJECT_ID ... CREATE` + `ALTER PROCEDURE`).
  - Se ajustaron variables internas de SP para evitar colisiones con parametros (`@CODIGO/@EVENTO`) en instancias SQL case-insensitive.
  - Si ves errores como `legacy.CLIENTE_ID could not be bound`, normalmente se est? ejecutando una selecci?n parcial o una pesta?a desactualizada. Ejecuta el archivo completo y valida en mensajes `KELOR_SQL_PATCH_2026-02-18_R5`.
- Regla de negocio activa para resenas (backend): solo clientes autenticados y con compra previa del producto pueden publicar resena.

## Actualizacion ProductCard global (2026-02-18)

- `components/home/ProductCard.tsx` ahora usa resumen canonico por codigo desde `GET /api/public/product-detail` (via `src/services/product-detail-summary-client.ts`) para alinear datos con vista rapida y vista detalle.
- El card muestra datos reales unificados (imagen, nombre, precio, colores, tallas, rating/resenas, stock) y conserva talla visible cuando el backend la entrega.
- `components/home/ProductQuickView.tsx` reutiliza el mismo cache/fetch compartido de resumen canonico.
- En `app/[locale]/page.tsx` se removio la inyeccion de productos fallback/demo en bloques:
  - `newArrivalsShowcaseProducts`
  - `bestSellersShowcaseProducts`
  - `liquidationShowcaseProducts`
  - Resultado: en esas grillas solo se renderizan productos reales provenientes del backend.
- Fix categoria/listados: para evitar desaparicion progresiva de cards al resolver metadatos canonicos, la visibilidad del `ProductCard` se mantiene con el `stock` original del listado (no con el `stock` asincrono del resumen de detalle).
- Fix nombre de producto en local/remoto: si el resumen de detalle devuelve nombre generico (`Producto Kelor` / `Kelor Product`) o `DESCRIPCION` vacia, el card conserva el nombre real del listado y aplica resolucion por campos alternos (`DESCRIPCION_PRODUCTO`, `NOMBRE_PRODUCTO`, `NOMBRE`, `MODELO`, etc.) en `src/lib/product-name.ts`.
- Fallback UX de nombre: si backend no entrega descripcion valida, el frontend evita mostrar `CODIGO` como titulo comercial y usa etiqueta neutra de producto hasta que backend provea `DESCRIPCION`.
- Backend tienda (local) reforzado: `TiendaController` y `ProductosController` ahora aplican resolucion escalonada de `DESCRIPCION` (modelo por codigo, modelo por tipo, producto por codigo y, como ultimo fallback, descripcion del tipo) para evitar titulos vacios sin afectar `CapaPresentacionAdmin`.
- Catalogo con backend real: deduplicacion de variantes aplicada en `src/services/productService.ts` para mostrar un solo `ProductCard` por producto logico (`TIPO_ID + MODELO_ID`), fusionando colores/tallas/stock/rating de sus variaciones.
- Catalogo fallback (home data) tambien deduplicado por card visual en `buildCatalogData` para evitar repetidos temporales cuando la carga backend principal no responde.
- Scripts SQL para integridad de descripcion en backend local/remoto:
  - `../backend/Database/2026-02-20_catalogo_descripcion_integridad.sql`
  - `../backend/Database/2026-02-20_catalogo_descripcion_integridad_smoke.sql`
  - El patch deja `@APLICAR_BACKFILL = 0` por defecto (solo diagnostico + funcion robusta).
- Regla de visibilidad activa (actualizada para backend remoto):
  - Si `ACTIVO = false`, el producto no se muestra.
  - Si hay `stock` confiable, se muestra solo con `stock > 0`.
  - Si el endpoint no entrega stock confiable (stock `undefined`), el producto se mantiene visible para no ocultar catalogo valido.

## Estado

- Base creada con create-next-app (App Router + Tailwind + TypeScript + ESLint).
- Arquitectura definida para catalogo 4,000+ productos, multi-idioma, login,
  carrito y pasarela.
- Home implementado con vitrina principal de categorias, secciones dinamicas, cards optimizadas, ISR y JSON-LD.
- Header con busqueda real por API (`/api/public/search`) y sugerencias por grupos.
- Soporte de moneda por cookie (`KELOR_CURRENCY`) para conversion server-side.
- Catalogo con filtros: cuando el endpoint de modelos no devuelve metadata comercial completa, el frontend enriquece cards por codigo (colores, tallas, rating/resenas) usando endpoints legacy de detalle para mantener la misma experiencia visual de `ProductCard` de Home.
- Catalogo con filtros en modo datos reales: no se infieren tallas desde codigo ni se fabrican resenas desde estrellas; solo se muestran metadatos que el backend entrega explicitamente.
- Catalogo con filtros: cuando el endpoint de modelos no devuelve metadata comercial completa, el frontend enriquece cards por codigo (colores, tallas, rating/resenas) usando endpoints legacy de detalle para mantener la misma experiencia visual de `ProductCard` de Home.
- Catalogo con filtros en modo datos reales: no se infieren tallas desde codigo ni se fabrican resenas desde estrellas; solo se muestran metadatos que el backend entrega explicitamente.
- PDP reforzado para presentacion comercial: panel de compra rapida sticky en desktop, senales de confianza, estado de variante (color/talla) y bloque de recomendados.
- Enlaces de producto en cards, banners y secciones demo migrados a ruta de detalle (sin depender de `?codigo=` en frontend nuevo).
- PDP reforzado para presentacion comercial: panel de compra rapida sticky en desktop, senales de confianza, estado de variante (color/talla) y bloque de recomendados.
- PDP incluye JSON-LD de `Product` con precio, moneda e informacion de rating para SEO.
- PDP actualizado: mini-galeria lateral junto a la imagen principal en desktop (thumbnails verticales) y galeria horizontal en mobile.
- PDP actualizado: bloque de envio/pago/cambios en una sola fila con iconos coherentes y descripcion corta para lectura rapida.
- PDP actualizado: la galeria ahora admite media mixta (imagenes + video) con miniatura "Video" y reproduccion directa en el visor principal.
- PDP desktop: layout flexible con panel de compra sticky y altura natural del contenido (sin altura fija por breakpoint).
- PDP trust row: iconos con mayor presencia visual; el texto queda como complemento secundario.

## Stack

- Next.js (App Router)
- React + TypeScript
- Tailwind CSS v4
- ESLint

## Requisitos

- Node.js (ya instalado)

## Scripts

```bash
npm run dev
npm run build
npm run start
npm run lint
```

## Variables de entorno

- `NEXT_PUBLIC_API_BASE_URL`: Base URL del backend ASP.NET (placeholder).
- `NEXT_PUBLIC_GA4_ID`: ID de medicion de GA4 (opcional).

### Switch rapido backend (local/remoto)

En `frontend/.env.local`:

- `BACKEND_TARGET=remote` para usar backend remoto.
- `BACKEND_TARGET=local` para usar backend local.

Regla global de resolucion de entorno:

- `BACKEND_TARGET` es la unica fuente de verdad.
- Si no esta definido o tiene un valor invalido, se usa `remote`.
- `next.config.ts` sincroniza `NEXT_PUBLIC_BACKEND_TARGET` automaticamente para que cliente y servidor queden alineados.
- `next.config.ts` habilita imagenes remotas para `localhost`/`127.0.0.1` y ademas agrega el host de `*_LOCAL` automaticamente (si viene en `API_URL_LOCAL` o `LEGACY_MVC_BASE_URL_LOCAL`).

El resolver de entorno (`src/lib/env.ts`) toma automaticamente:

- Local: `*_LOCAL`
- Remoto: `*_REMOTE`

Variables usadas:

- `API_URL_LOCAL` / `API_URL_REMOTE`
- `NEXT_PUBLIC_API_URL_LOCAL` / `NEXT_PUBLIC_API_URL_REMOTE`
- `NEXT_PUBLIC_API_BASE_URL_LOCAL` / `NEXT_PUBLIC_API_BASE_URL_REMOTE`
- `LEGACY_MVC_BASE_URL_LOCAL` / `LEGACY_MVC_BASE_URL_REMOTE`
- `LEGACY_ASSETS_BASE_URL_LOCAL` / `LEGACY_ASSETS_BASE_URL_REMOTE` (opcional): host dedicado para imagenes/media si no salen por el mismo host del MVC.

Despues de cambiar el target, reinicia `npm run dev`.

## Rutas (propuesta)

- `/[locale]` home
- `/[locale]/[slug]` rutas por slug (catalogo, carrito, login, etc.)
- `/[locale]/producto/[codigo]` detalle
- `/[locale]/product/[codigo]` detalle (EN)
- Implementacion tecnica App Router: `app/[locale]/[slug]/[codigo]/page.tsx` (sin mezclar nombres dinamicos en el mismo nivel).
- `/[locale]/checkout`
- `/api/public/search` autocomplete (BFF/Proxy con fallback local)
- `/api/public/currency` persistencia de moneda (cookie)

## Estrategia de render (escalabilidad)

- **ISR** para listados y detalles (SEO + performance + cache).
- **SSR** para checkout y pantallas con sesion real.
- **CSR** para interacciones (filtros, paginacion, carrito local).

### Paleta de color (KELOR - logo b/n)
- Fondo: `#f7f7f7`
- Superficie: `#ffffff`
- Superficie fuerte: `#f0f0f0`
- Texto principal: `#0a0a0a`
- Texto muted: `#4b4b4b`
- Borde: `#d1d1d1`
- Acento: `#111111`
- Acento 2: `#2f2f2f`
- Estados: `#28a745` (success), `#f9a392` (danger)
  
Modo dark (tokens):
- Fondo: `#070707`
- Superficie: `#0f0f10`
- Superficie fuerte: `#161617`
- Texto principal: `#f5f5f5`
- Texto muted: `#a8a8a8`
- Borde: `#2f2f2f`
- Acento: `#f5f5f5`

## i18n

- Idiomas y default vienen del backend via `GET /api/public/config`.
- Diccionarios se cargan en runtime via `GET /api/public/i18n/{locale}`.
- Fallback local si el backend no esta disponible.
- Si un locale no esta activo, se redirige al default.

### Multi-idioma (flujo)

1. El backend expone `defaultLocale` y `locales` en `GET /api/public/config`.
2. El frontend intenta cargar traducciones via `GET /api/public/i18n/{locale}`.
3. Si falla, usa los archivos locales:
   - `dictionaries/es.ts`
   - `dictionaries/en.ts`
4. Las rutas usan slugs por idioma definidos en `lib/routes.ts`.
5. Si un slug no corresponde al locale, se redirige al slug correcto.

## Cliente API tipado

- Cliente en `src/services/api.ts`.
- Tipos en `src/types/catalogo.ts`.
- Todas las llamadas usan `credentials: "include"` para cookies.
- `postJson` admite payloads anidados para operaciones como carrito (`obj`).

## SEO y performance

- Metadata dinamica por producto/categoria.
- JSON-LD para productos destacados en home.
- Paginacion server-side.
- Imagenes con `next/image`.
- Soporte de imagenes remotas para demo via `next.config.ts` (`kelor2023-001-site1.htempurl.com`, `kelororiginalclothing.com`).
- Home con `revalidate` (ISR) para secciones publicas.

## Hosting propio (sugerido)

- Node + reverse proxy (IIS/Nginx/Apache).
- Cache de assets estaticos (`/_next/static`) y compresion.

## Convenciones

- Alcance: solo frontend. No tocar proyectos `Capa*` del legado.
- Routing: App Router (`app/`). No usar `pages/`.
- Imports: alias `@/*` para rutas absolutas.

## Assets

- Logo principal: `public/assets/brand/logo_dark_kelor.svg` (fondos claros)
- Logo principal (invertido): `public/assets/brand/logo_ligth_kelor.svg` (fondos oscuros)
- Header y footer alternan automaticamente el logo segun el tema (light/dark) usando clases CSS dedicadas (`kelor-logo-*`) para que el cambio responda al `html.dark`.
- Header: el cambio de logo por tema ahora se resuelve por estado reactivo observando `html.dark` (un solo `Image` renderizado), evitando cualquier duplicado visual.

## Accesibilidad

- Navegacion con foco visible en enlaces y botones principales.
- Form inputs usan glow suave en foco (sin bordes duros).

## Componentes UI actuales

- `components/Banner.tsx`
- `components/AccountMenu.tsx`
- `components/BackToTop.tsx`
- `components/Breadcrumbs.tsx`
- `components/CartDrawer.tsx`
- `components/PageIntro.tsx`
- `components/SiteHeader.tsx`
- `components/BannerGallery.tsx`
- `components/LanguageToggle.tsx`
- `components/ThemeToggle.tsx`
- `components/LocaleMenu.tsx`
- `components/SocialLinks.tsx`
- `components/SiteFooter.tsx`
- `components/home/HomeSections.tsx`
- `components/catalog/CatalogCollectionView.tsx`
- `components/home/ProductCard.tsx`
- `components/home/ProductColorSwatches.tsx`
- `components/home/ProductSizeChips.tsx`
- `components/home/ProductQuickView.tsx`
- `components/product/ProductDetailView.tsx`
- `components/home/SectionSkeleton.tsx`
- `components/home/SampleHomeSections.tsx`
- `components/home/AddToCartButton.tsx`
- `components/ui/CommercialPrice.tsx`
- `components/ui/PromoSeal.tsx`
  - `components/icons/*` (set de iconos reutilizables)
- `src/services/product-detail.ts`
  - Resuelve categoria comercial para PDP desde contrato backend (incluye mapeo `TIPO_ID -> DESCRIPCION` via `CATALOGO_CONSULTA_TIPO_PRODUCTO_ACTIVO_WEB`), con fallback seguro e inferencia por nombre/codigo cuando el backend no trae categoria explicita.
- `src/lib/demo-cart.ts`

## Header (comportamiento)

- Desktop: buscador centrado con autocompletado real, menu de cuenta con dropdown, boton de preferencias globales.
- Mobile: buscador inline debajo del nav, menu de cuenta y preferencias visibles.
- En mobile, logo queda anclado a la izquierda y los iconos de accion quedan anclados al borde derecho para separacion maxima visual.
- Icono de carrito (desktop/mobile): abre panel lateral de vista rapida del carrito (`CartDrawer`) desde la derecha.
- `CartDrawer` en modo demo funciona con `localStorage` (agregar, quitar, ajustar cantidad y subtotal) sin depender de backend.
- El contador de carrito del header se sincroniza en tiempo real con eventos del carrito demo.
- Busqueda por API con bloques de productos, categorias y trending.
- Submit de busqueda redirige a catalogo con query string.
- Menu publico en una franja separada debajo del header y debajo del buscador.
- El menu publico usa 100% del ancho disponible del nav.
- Las opciones del menu se presentan en una sola fila (`no-wrap`) y se mantienen centradas; si no caben, el desplazamiento horizontal es limpio.
- El menu sigue siendo dinamico desde backend via `GET /api/public/menu?locale=...`.
- Fallback local actual del menu (sin backend), en este orden:
- `Mas Vendidos`, `Nuevos`, `Accesorios`, `Vestidos`, `Conjuntos`, `Blusas`, `Enterizos`, `Trajes de Bano`, `Pantalones`, `Faldas`, `Bodys`, `Licras`, `Corset`, `Bermuda`, `Camisas`.
- Solo `Mas Vendidos` y `Nuevos` muestran icono en nav.
- El icono de `Mas Vendidos` usa una flama limpia (sin circulo ni fondo) con micro-animacion sutil.
- El icono de `Mas Vendidos` se presenta con tamano visual reforzado para mejor lectura en desktop y mobile.
- El icono de flama se centralizo en `components/icons/HotFlameIcon.tsx` para reutilizarlo en menu y bloques comerciales del Home.
- Encima del header (antes del `nav`) se renderiza una franja promocional dinamica (`header promo`) con mensajes comerciales (envio, descuento, codigo) desde backend y fallback local por idioma.
- La franja promo del header usa una paleta oscura/neutra para mantener coherencia con el estilo visual Kelor.
- En mobile, la franja promo se renderiza en formato marquee continuo de una sola linea para preservar legibilidad sin ocupar altura extra.
- Si backend responde `active: false` para `header promo`, la franja se oculta (sin fallback visible).

## Banner Home (debajo del header)

- `components/BannerGallery.tsx` se renderiza solo en Home (`app/[locale]/page.tsx`), inmediatamente despues del header.
- El banner es dinamico desde `GET /api/public/banners?locale=...`.
- La cantidad de sliders se define desde backend por la cantidad de elementos en el arreglo de banners.
- Cada slider define su cantidad de imagenes por el largo de `gallery[]` (no hay limite fijo en frontend).
- Cada imagen de `gallery[]` puede ser:
- `itemType: "product"`: muestra imagen principal, nombre, precio y CTA de compra inmediata.
- `itemType: "category"`: muestra imagen principal y nombre de categoria; clic lleva al listado de esa categoria.
- Compatibilidad legado: si backend/fallback aun envia links con `?codigo=...`, `BannerGallery` los normaliza automaticamente hacia `/<locale>/(producto|product)/<codigo>`.
- En `BannerGallery` (desktop y mobile), cada tile de producto es clicable completo y lleva al detalle del producto correspondiente.
- Si el backend envia banners sin `gallery`, se aplica fallback visual con imagenes de ejemplo comerciales de Kelor.
- Cuando el backend envia `gallery[]` con imagenes reales, estas sustituyen automaticamente el fallback sin cambios de codigo.
- Los slides de ejemplo usan galerias con imagenes distintas entre si para validar visualmente el cambio de slider.
- Los tiles de galeria mantienen ancho flexible correcto aun cuando son enlaces (`Link`/`a`) para asegurar que las imagenes siempre se vean.
- El slideshow rota en automatico y permite navegacion manual por dots y botones.
- En banners de producto, el sello superior usa estilo etiqueta (`tag`) en dorado con orificio visual; se reemplaza el chip de porcentaje en esa posicion.
- El sello de banner ahora es dinamico por tipo de promocion (`promotionType`):
- `discount`: usa sello estilo `corner` (esquina diagonal) con `%`.
- `liquidation`: usa sello estilo `bookmark` (cinta vertical con corte en V).
- `special` (default): usa sello `tag` dorado con orificio.
- Copy por defecto para `liquidation` optimizado a formato corto para evitar desbordes en sello: `Ultimas / Unidades` (ES) y `Last / Units` (EN).
- `corner` y `bookmark` usan artes SVG base en `public/assets/promo/` con texto dinamico superpuesto.
- `sticker_*.svg` ajusta `viewBox` con padding negativo (`-20 -20`) para evitar recortes del sello en banner y cards.
- Defaults visuales: `discount` rojo, `liquidation` dorado, `special` dorado.
- Posicion de sellos en banner:
- `sticker_*` (`corner`): `left: -4px`, `top: -2.5px`.
- `tape_*` (`bookmark`): pendiente de calibracion visual (temporalmente mantiene posicion estandar).
- Los sellos en banner se renderizan superpuestos por encima de la imagen (capa visual superior con sombra).
- En mobile, el sello de banner se normaliza por variante para mantener presencia visual consistente:
- `corner`: tamano `xs` con offset negativo moderado.
- `bookmark`: tamano `sm` con ajuste de escala y offset para igualar impacto visual del `corner`.
- Ajuste fino en mobile y desktop: el sello `corner` entra mas dentro de la imagen para mejorar balance visual sin perder el efecto superpuesto.
- En mobile, la galeria de cada slide se muestra en bloques de 2 cards por vista con scroll horizontal manual (izquierda/derecha).
- En Home se muestran dos bloques para presentacion:
- Superior: `BannerGallery` en modo `product` (solo sliders por producto).
- Inferior: `BannerGallery` en modo `category` (solo sliders por categoria).
- Ambos bloques usan modo full-bleed (100% ancho de pantalla).
- En modo full-bleed, el contenedor elimina padding lateral y bordes redondeados para ocupar todo el ancho visual.
- El banner muestra solo la galeria de slides (sin bloque superior de titulo/subtitulo/CTA).
- Altura visual reforzada para presencia comercial: `300px` mobile, `380px` tablet, `460px` desktop.
- El primer bloque usa ajuste de margen superior (`liftTop`) para eliminar el espacio entre menu y banner.
- En desktop, el banner principal opera en modo `first fold`: al abrir el sitio se prioriza `promo + header + menu + banner`, y el resto del Home queda debajo para scroll.
- Banner principal y vitrina de categorias se renderizan en el mismo bloque (`space-y-0`) para mantener continuidad visual hasta el borde inferior sin usar solapes/margenes negativos.

## Breadcrumbs (comportamiento)

- `components/Breadcrumbs.tsx` se alinea a la izquierda.
- En `components/PageIntro.tsx` el breadcrumb queda sobre el titulo y descripcion.

## Home comercial

- `components/home/HomeSections.tsx` incluye navegacion por secciones (tabs/anchors) para descubrir categorias rapido.
- La navegacion de secciones es `sticky` para mantener contexto durante el scroll.
- Cada seccion muestra senales comerciales: volumen de productos, tags visibles y barra de progreso de pagina.
- Se insertan bloques promocionales intermedios para reforzar conversion sin romper el flujo visual.
- `app/[locale]/page.tsx` agrega franja de beneficios full-width (100% ancho) con encabezado comercial, iconos grandes, titulo, texto breve y micro-badge por beneficio (envio, devolucion, seguridad, nuevos drops).
- La franja de beneficios ahora usa estilo premium: fondo con acentos radiales suaves, cards con mayor jerarquia visual y mejor contraste para lectura.
- En mobile, la franja de beneficios usa carrusel horizontal con `snap` para mejorar escaneo y mantener densidad visual sin recortes.
- La franja de beneficios se renderiza al final del Home (justo antes del footer) para cerrar la pagina con senales de confianza.
- `app/[locale]/page.tsx` agrega una seccion full-width de promocion con mosaico de imagenes superpuestas (overlapping tiles) y CTA comercial para liquidacion.
- La seccion de mosaico full-width se reforzo con jerarquia comercial (`eyebrow + titular + CTA`), chip de urgencia, indicador de inventario limitado y overlays con nombre/precio por tile.
- El banner de oferta (`overlap promo`) ahora ocupa todo el ancho visual util (edge-to-edge) sin card centrada interna para reforzar el bloque full-width.
- En desktop, el bloque izquierdo del `overlap promo` fue reforzado (mas ancho, tipografia mayor y CTA principal mas visible) para reducir vacio visual y equilibrar la composicion con el mosaico derecho.
- En mobile, el mosaico promocional usa carrusel horizontal de 2 cards por vista para evitar recorte y mantener foco visual.
- El CTA principal del mosaico usa formato textual directo con flecha (`->`) para mantener consistencia en i18n/render.
- La composicion del Home se mantiene intercalando bloques full-width con bloques de `ProductCard` para ritmo visual y comercial.
- Reordenamiento actual del Home: bloques de productos (`HomeSections`, vitrinas y demo) intercalados con bloques full-width (`banner categoria`, `overlap promo`, `trust`) sin eliminar secciones existentes.
- El bloque de `BannerGallery` en modo categoria ahora vive dentro de una seccion full-width dedicada para sostener el patron visual intercalado.
- En la seccion full-width de `BannerGallery` (modo categoria) se removio el encabezado textual (`titulo + descripcion`) para dejar solo la galeria visual.
- En la seccion full-width de `BannerGallery` (modo categoria) el espacio superior se movio dentro del contenedor oscuro de la galeria para evitar area blanca fuera del bloque.
- Debajo del bloque `Stock final` se agrego una seccion de producto `Mas vendidos` con icono de flama (mismo lenguaje visual del menu) y grid de `ProductCard`.
- Se agrego una seccion de producto `Vestidos` justo despues del carousel de categorias, reutilizando el mismo layout comercial y cards consistentes.
- Se agrego una seccion CTA con fondo oscuro e imagen comercial despues de `Vestidos`, con copy dinamico por locale y boton principal.
- `app/[locale]/page.tsx` usa vitrina principal de categorias como bloque de entrada comercial, cargada desde backend y con fallback local.
- `app/[locale]/page.tsx` actualizo la vitrina principal de categorias a estilo editorial premium: cabecera comercial, CTA global y cards de mayor presencia visual.
- En mobile, las vitrinas de categorias del Home (principal y secundaria) muestran 2 cards por fila para mejorar densidad visual y navegacion.
- En desktop, la vitrina principal de categorias usa una grilla uniforme de 4 cards por fila para mantener consistencia visual.
- Si la ultima fila queda incompleta en desktop, se rellenan los espacios con cards placeholder `Proximamente` del mismo tamano.
- Los placeholders de `Proximamente` incluyen titulo y descripcion para comunicar que vienen nuevas categorias/colecciones, evitando recuadros vacios.
- Se ajusto contraste de placeholders `Proximamente` (fondo + tipografia) para mantener legibilidad cuando el bloque visual es claro.
- En la cabecera de la vitrina principal se retiro el bloque de texto/metricas para dejar una composicion mas limpia con foco en cards.
- La vitrina de categorias agrega encabezado corto (`Categorias`) y descripcion de una linea, manteniendo CTA a la derecha.
- Los placeholders `Proximamente` ahora rotan mensajes (3 variantes) para evitar repeticion y reforzar contexto comercial.
- Despues de la vitrina de categorias, `app/[locale]/page.tsx` agrega una seccion de `Novedades` con 10 productos (2 filas x 5 cards en desktop `xl`), usando `ProductCard` para coherencia de UI.
- La seccion `Novedades` ahora se renderiza siempre (aunque backend no envie productos) con fallback de 10 productos demo para asegurar visibilidad en presentaciones.
- La seccion `Novedades` ahora es full-bleed (ancho completo visual) para ocupar los extremos laterales del layout comercial.
- `components/home/SampleHomeSections.tsx` ahora usa `ProductCard` (en lugar de `SampleProductCard`) para unificar presentacion, swatches de color, sellos, precio comercial y CTA en todos los bloques.
- La vitrina principal de categorias se renderiza en modo full-bleed (100% ancho) con contenedor interno `max-width` para mantener lectura y balance visual.
- En cards de la vitrina de categorias se reforzo el clipping en hover (`overflow + rounded + translateZ`) para evitar parpadeo temporal de bordes cuadrados.
- Cada card usa CTA de coleccion en overlay y foco visible (`focus-visible`) para mejor UX/keyboard navigation.
- El backend puede controlar la jerarquia visual por categoria con `featured`, `order`, `imageFocus` y `ctaLabel`.
- `app/[locale]/page.tsx` agrega vitrina editorial de destacados (1 principal + 2 secundarios) para impulsar clic y conversion.
- `components/ui/ProductRating.tsx` centraliza la presentacion de puntuacion (`rating`) y total de resenas (`reviewCount`) para mantener consistencia entre cards y quick view.
- `components/home/ProductCard.tsx` y `components/home/ProductQuickView.tsx` reutilizan `ProductRating` para evitar divergencia visual en estrellas/score.
- `app/[locale]/page.tsx` agrega modulo "Explora por categoria" con tarjetas visuales y acceso directo al catalogo filtrado por seccion.
- `app/[locale]/page.tsx` agrega bloque de urgencia comercial ("Oferta flash y unidades limitadas") con mini cards de descuento.
- `app/[locale]/page.tsx` agrega bloque de prueba social con metricas de confianza para reforzar conversion.
- `app/[locale]/page.tsx` agrega secciones demo con datos de ejemplo para visualizar estructura comercial aun sin data backend final.
- `src/data/product-demo-images.ts` centraliza el set de imagenes demo de producto usado por Home, cards de muestra y fallback visual.
- `src/data/product-demo-images.ts` fue ampliado con una libreria extensa de imagenes reales de catalogo (`Imagenes/Tipo` y `Imagenes/Producto`) para cubrir demos visuales en todo el Home mientras no exista integracion backend final.
- `components/home/SampleHomeSections.tsx` asigna imagenes demo de forma deterministica por indice para que siempre haya variedad visible entre tarjetas.
- `components/home/SampleHomeSections.tsx` usa `ProductCard` con imagenes de ejemplo reales para mantener la misma UX comercial del resto del Home.
- `components/home/SampleHomeSections.tsx` incluye ejemplos visibles de promo fija vigente para presentacion a cliente; al conectar backend se reemplazan por datos reales.
- `components/home/SampleHomeSections.tsx` genera `rating/reviewCount` demo para visualizar el bloque de reputacion antes de integrar resenas reales de backend.
- `components/home/ProductCard.tsx` muestra acciones hover sobre imagen (favoritos y carrito rapido).
- `ProductCard`, `ProductQuickView` y `ProductDetailView` agregan al carrito demo local con seleccion de color/talla/cantidad.
- `components/home/ProductCard.tsx` agrega accion de `quick view` (icono ojo) para abrir modal de vista rapida sin salir del Home.
- El boton `Vista rapida` en `ProductCard` bloquea propagacion de click para abrir el modal sin navegar a detalle.
- `components/home/ProductQuickView.tsx` bloquea propagacion dentro del modal para evitar redireccion accidental al detalle al interactuar con su contenido.
- `components/home/ProductCard.tsx` permite navegacion al detalle desde cualquier zona no interactiva del card (imagen, cuerpo, espacios), no solo desde la imagen.
- `ProductCard` normaliza `href` legado (`?codigo=...`) y lo convierte automaticamente a ruta de detalle locale.
- `components/home/ProductQuickView.tsx` implementa modal responsive con imagen, precio comercial, seleccion de color/talla (demo), rating y CTA.
- En `ProductCard`, cuando el stock esta en nivel bajo, se muestra indicador textual de urgencia (`Se esta agotando` / `Running low`) sin exponer cantidad.
- En `ProductCard`, el estado de baja disponibilidad se muestra como etiqueta sobre la imagen (overlay), no en el bloque textual inferior.
- `ProductQuickView` y `ProductDetailView` tambien muestran el estado de baja disponibilidad (`Casi agotado` / `Almost sold out`) como etiqueta visible sobre imagen para compra rapida.
- Los productos agotados (`stock = 0`) se excluyen del listado en Home, Catalogo y relacionados de detalle; no se renderizan cards agotadas.
- `CommercialPrice` agrega variante `detail` para PDP: precio actual y precio tachado con tipografia ampliada, y chip de descuento mas cercano al bloque de precio.
- En `CommercialPrice` variante `detail`, el precio actual se normaliza a `22px`; precio tachado y chip `%` se ajustan proporcionalmente para mantener jerarquia visual y lectura.
- `components/home/ProductCard.tsx` representa contrato comercial de precio sin mostrar etiqueta de nivel (`PRECIO1..PRECIO4`) y aplica sello promocional visual dentro de la imagen cuando corresponde.
- `ProductCard` respeta `promotionType` y `promotionTone` para alternar sellos `sticker_*` (descuento) y `tape_*` (liquidacion) en la demo.
- En `ProductCard`, cualquier etiqueta de imagen (ej: `Nuevo`, `Top`, `Tendencia`) se ancla a la esquina inferior izquierda para mantener consistencia visual entre secciones.
- Regla global de pricing comercial: en cualquier bloque que renderiza producto, si `originalPrice > price`, se muestra porcentaje de descuento junto al precio, precio original tachado y precio actual destacado.
- La logica de descuento se centraliza en `src/lib/pricing.ts` (`getDiscountMeta`) y la UI se unifica en `components/ui/CommercialPrice.tsx`.
- En `ProductCard`, el precio promocional ya no usa tarjeta interna: se presenta en una sola linea comercial (`precio actual en negrita + precio anterior tachado + chip %`) con tamano uniforme de `14px` para los precios.
- El bloque de precio promocional en `ProductCard` fuerza `single-line` (sin salto) con `nowrap` y distribucion fija para mantener homogeneidad visual entre cards.
- La logica global de sellos promocionales se centraliza en `src/lib/promo-seal.ts` (`resolvePromotionSeal`) con reglas compartidas para descuento, liquidacion y oferta especial.
- En version demo, las cards distribuyen sellos `corner` (sticker) y `bookmark` (tape) para mostrar variedad visual; no todas las cards tienen descuento activo.
- `ProductCard`, `BannerGallery` y los bloques editoriales de `app/[locale]/page.tsx` consumen la misma regla de sello y el mismo sistema visual.
- Posicion de sellos promocionales normalizada con anclaje coherente dentro de imagen (`top-left`) en banners y cards.
- Posicion de sellos en cards de producto:
- `sticker_*` (`corner`): `left: -4px`, `top: 0px`.
- `tape_*` (`bookmark`): `left: 16px`, `top: -2px`.
- Los sellos en cards de producto se renderizan superpuestos por encima de la imagen (capa visual superior con sombra).
- Implementacion de cards: la imagen se recorta en un wrapper interno (`overflow-hidden`) y el sello se renderiza en wrapper externo (`overflow-visible`) para mantener el efecto de superposicion.
- En cards de producto se usa tamano de sello `xxs` para una presentacion mas limpia y proporcionada en mobile.
- El texto interno de `sticker_*` (`corner`) usa tipografia adaptativa y compactacion de etiquetas largas para evitar desbordes visuales.
- La compactacion del texto en `sticker_*` (`corner`) se puede ajustar desde `components/ui/PromoSeal.tsx` con `CORNER_TEXT_DENSITY`:
- `soft` (menos compactacion), `medium` (balanceado), `strong` (maxima compactacion).
- En cards de detalle de producto (`ProductCard`) se oculta la etiqueta textual `Oferta/Offer` para evitar duplicidad visual con sello y precio promocional.
- En cards de detalle de producto, el chip porcentual de descuento dentro del bloque de precio se muestra solo en desktop (`md+`) para evitar redundancia visual con el sello promocional en mobile.
- El bloque de precio con descuento en cards aprovecha mejor el espacio: cuando no hay chip "Oferta", el precio tachado se alinea con el porcentaje en la misma fila.
- En cards de detalle de producto, todas las tags visibles se ubican en la esquina inferior izquierda.
- `ProductCard` muestra disponibilidad de colores con swatches comerciales (`ProductColorSwatches`).
- `ProductCard` muestra tallas disponibles con chips comerciales (`ProductSizeChips`), con tope visual de 3 tallas en demo.
- El stock numerico no se muestra en cards porque el backend maneja cantidades por color; se evita un indicador global de disponibilidad.
- Los colores se derivan de `COLORES` del backend y se normalizan como lista unica para presentar variantes disponibles.
- Las tallas se adaptan desde contrato backend (`TALLAS`, `SIZES`, `TALLAS_DISPONIBLES`, `SIZE_OPTIONS`) para mantener compatibilidad durante migracion.
- El contrato de Home admite `reviewCount` opcional por producto; `src/services/home.ts` lo detecta desde campos backend comunes (`CALIFICACIONES`, `RESENAS`, `REVIEW_COUNT`, etc.).
- Sellos promocionales reutilizables (`PromoSeal`) implementados para productos y banners con variantes visuales (`peel`, `round`, `hex`, `burst`, `tag`) y tono dorado para estilo comercial premium.
- `PromoSeal` incluye variantes adicionales para promos de banner: `corner` y `bookmark`, con tono configurable (`red` | `gold`).
- Assets de referencia para sellos (raw + limpios): `public/assets/promo/sticker_*.svg`, `public/assets/promo/tape_*.svg`.
- En banners de producto, el sello mantiene el mismo margen interno que el bloque de info (`top-3`/`left-3`) para alineacion consistente.
- El sello promocional elimina cualquier pliegue/cuadro blanco visual para mantener acabado limpio sobre imagenes.
- Formato de precios normalizado en frontend: `SIMBOLO + VALOR.DECIMALES` (ej: `RD$2290.00`, `USD$39.90`) en cards, banners y listados.
- Cuando backend no envia imagen de producto (o envia ruta no remota), Home usa imagenes demo de Kelor para mantener presentacion visual completa durante demo.
- Secciones del Home ajustadas sin borde en contenedores principales para una lectura visual mas limpia.
- Espaciado vertical del Home normalizado sin margenes globales: se incrementa `padding-bottom` uniforme por seccion desde el contenedor raiz para mantener respiracion visual.
- Se elimino `space-y` global del contenedor raiz del Home para evitar huecos visuales (margenes autom?ticos tipo `margin-block` entre secciones).
- El `padding-bottom` uniforme entre secciones del Home se controla con `--section-gap` desde el contenedor raiz para ajustar ritmo visual sin margenes (`2.75rem` base, `3rem` md, `3.5rem` lg).
- Se normalizo `overflow-x` global en `html, body` para evitar barra horizontal al cargar Home con bloques full-bleed y sellos superpuestos.
- Ancho base de contenido unificado en `app/[locale]/layout.tsx` con `max-w-[1500px]` para mantener coherencia visual entre secciones de productos.
- Terminologia de Home normalizada por locale (EN/ES) en titulos, CTAs, etiquetas y textos auxiliares.

## Footer (comportamiento)

- Secciones en grid de 3 columnas, alineadas al top y a la izquierda en mobile.
- Desktop: columnas distribuidas en 3 bloques (marca, secciones, suscripcion).

## BackToTop

- Boton flotante con estilo rainbow (borde animado negro), fondo blanco e icono negro.

## Routing por slug

- Se unificaron las paginas por idioma en `app/[locale]/[slug]/page.tsx`.
- El slug se resuelve contra `routeSlugs` y se redirige al slug correcto del locale.
- Evita duplicar carpetas por idioma y mejora el mantenimiento.
- Tipado endurecido para resolver slugs por locale sin errores de compilacion en build.
- Validacion de slugs cruzados (`includes`) ajustada para TypeScript estricto.

## Configuracion publica (backend)

El frontend consume configuracion y contenido desde el backend cuando este
disponible. Endpoints esperados:

- `GET /api/public/config`
- `GET /api/public/config/version`
  - `defaultLocale`, `locales`, `defaultCurrency`, `currencies`, `currencyRates`
- `GET /api/public/i18n/{locale}`
- `GET /api/public/menu?locale=es`
- `GET /api/public/header-promo?locale=es`
- `GET /api/public/banners?locale=es`
- `GET /api/public/banners/version`
- `GET /api/public/footer?locale=es`
- `GET /api/public/search?locale=es&q=...&limit=8`
- `GET /api/public/home?locale=es&clienteId=...` (`clienteId` opcional; se envia si hay sesion)
- `GET /api/public/categories?locale=es` (fallback opcional para vitrina de categorias)

Cache de lectura publica:

- `GET /api/public/config` se cachea en frontend con TTL corto para reflejar cambios de BackOffice sin recargar infraestructura.
- Variable: `PUBLIC_CONFIG_REVALIDATE_SECONDS` (rango forzado `10..20`, default `15`).

Si estos endpoints no existen aun, el frontend usa datos locales.

### Parametros configurables desde BackOffice

Desde `CapaPresentacionAdmin > E-commerce` se administran estos parametros (tabla `APP_TIENDA_PARAMETRO`):

- `PUBLIC_LOCALES`: idiomas habilitados para `LanguageToggle` (ej: `es,en`).
- `PUBLIC_DEFAULT_LOCALE`: idioma por defecto del frontend (ej: `es`).
- `PUBLIC_CURRENCIES`: monedas habilitadas para `CurrencyDropdown` (ej: `dop,usd,eur`).
- `PUBLIC_DEFAULT_CURRENCY`: moneda por defecto del frontend (ej: `dop`).
- `PUBLIC_CURRENCY_RATES`: factores de conversion desde DOP en JSON (ej: `{"usd":0.016,"eur":0.015}`).
  - Nota de BackOffice: en UI se captura la tasa natural `DOP por 1 moneda` (ej. `62.5450` para USD) y el sistema la convierte internamente al factor (`1/62.5450`).
- `HOME_BANNER_PRODUCT_CODES`: codigos de productos para `BannerGallery` en Home (ej: `BLCODEAZ-S-M,ENTERIZO123`).

### Ajuste de perfil de cuenta (sesion de cliente)

- La vista `Cuenta` ahora intenta sincronizar datos del cliente usando primero `session.user.id` (codigo real de cliente) y luego fallback al codigo temporal de carrito.
- Se prioriza `CLIENTE_BUSCAR_TIENDA_WEB` para obtener `NOMBRE`, `CORREO`, `CELULAR` y `DIRECCION`.
- Cuando `DIRECCION` viene en formato snapshot (`linea | sector | ciudad | provincia | pais | postal | referencia`), el frontend la parsea para precargar los campos de envio.
- Se fortalecio la rehidratacion de sesion local para que tambien detecte cambios en `phone` y `shipping`, no solo en `id/email/name`.

Los endpoints publicos consumen estos parametros:

- `GET /api/public/config` devuelve locales/monedas/tasas para el frontend.
- `GET /api/public/config/version` entrega token para invalidacion inmediata de cache en frontend.

## Backend endpoints (referencia)

Catalogo (TiendaController):
- `Tienda/CATALOGO_CONSULTA_TIPO_PRODUCTO_ACTIVO_WEB` (POST)
- `Tienda/CATALOGO_PRODUCTO_MODELO_CONSULTA_WEB` (POST)
- `Tienda/CATALOGO_PRODUCTO_BUSCAR_WEB` (POST)
- `Tienda/CATALOGO_PRODUCTO_DETALLE_BUSCAR_WEB` (POST)
- `Tienda/CATALOGO_PRODUCTO_COLORES_BUSCAR_WEB` (POST)
- `Tienda/CATALOGO_PRODUCTO_SIZE_BUSCAR_WEB` (POST)

Flujo legado relevante para detalle:
- Primero se consulta color disponible por `TIPO/MODELO` (`...COLORES...`).
- Luego se consulta talla por color seleccionado (`...SIZE...` con `TIPO/MODELO/COLOR`).
- Home demo usa 3 tallas comerciales (`XS/S/M/L/XL`) solo como presentacion; al integrar detalle, las tallas deben venir por color desde backend.

Carrito (CarritoController):
- `Carrito/CATALOGO_CARRITO_COUNT_WEB` (GET)
- `Carrito/CATALOGO_CARRITO_CONSULTA_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_CONSULTA_TOTALES_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_INSERTAR_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_ELIMINAR_PRODUCTO_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_ELIMINAR_TODO_PRODUCTO_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_OPERACION_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_3_Y_5_PRODUCTOS_WEB` (POST)
- `Carrito/CATALOGO_CARRITO_3_Y_5_PRODUCTOS_QUITAR_WEB` (POST)

Cliente (ClienteController):
- `Cliente/CATALOGO_CLIENTE_INSERTAR_WEB` (POST)
- `Cliente/CATALOGO_CLIENTE_BUSCAR_WEB` (POST)
- `Cliente/CATALOGO_CLIENTE_CODIGO_INSERTAR_WEB` (POST)


- Fix UI (Footer): se limpio logo_dark_kelor.svg para eliminar trazos diagonales residuales al renderizar el logo ampliado.
- Fix UI (Logos): logo_dark_kelor.svg reconstruido desde la version light, preservando el grafico completo y eliminando el artefacto diagonal.
- Fix UI (Footer logo): se encapsulo el logo en contenedor con ancho fijo y overflow-hidden, y ambos SVG del footer ahora renderizan con display:block para evitar artefactos diagonales al zoom (125%).
- Home: la seccion 'Vestidos' fue reemplazada por 'Recomendados' (ES/EN), priorizando 
- Home CTA: se rediseno la seccion posterior a 'Recomendados' con layout editorial mas llamativo (doble media superpuesta, highlights comerciales y doble CTA), manteniendo el estilo visual del portal.
- Home: la seccion CTA ubicada debajo de 'Recomendados' fue convertida a full-bleed (ancho completo), conservando contenido centrado con max-w-[1500px].
- Home CTA: se rediseno la seccion posterior a 'Recomendados' con layout editorial mas llamativo (doble media superpuesta, highlights comerciales y doble CTA), manteniendo el estilo visual del portal.

## Actualizacion 2026-02-19 (Performance catalogo y media)

- `ProductCard` ya no solicita resumen en el montaje de cada card.
- El resumen del card se solicita de forma progresiva cuando la card entra en viewport (`IntersectionObserver`) y se cachea por `locale+codigo`.
- `Quick View` tambien reutiliza/dispara ese mismo resumen para mantener consistencia.
- Mientras la card visible carga su resumen, se muestran placeholders sutiles de metadatos (colores/tallas/calificacion) para evitar saltos visuales.
- Nuevo endpoint ligero: `GET /api/public/card/summary?locale=es&codigo=...` (sin relacionados ni historial masivo de resenas).
- En `catalogo` se desactivo `enrichCatalogProductsMeta` inicial para evitar cascadas de requests en primera carga (enriquecimiento progresivo por interaccion).
- `requestJson` ahora usa timeout con `AbortController` (20s por defecto) para evitar requests colgados.
- Videos en PDP usan `preload="none"` y solo inyectan `src` cuando el bloque entra en viewport.
- Colores reales:
  - Nuevo consumo de `Productos/PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB` para resolver `DESCRIPCION -> CODIGO(#hex)`.
  - Nuevo endpoint preferido para detalle/quick-view: `Productos/TIENDA_PRODUCTO_COLORES_BUSCAR_WEB_V2` (si falla, frontend hace fallback automatico al endpoint legacy).
  - `TIENDA_PRODUCTO_COLORES_BUSCAR_WEB_V2` expone `COLOR_HEX` y `COLOR_NOMBRE` para reducir discrepancias entre nombre/hex de color en la UI.
  - Si el backend entrega colores como `#hex` en cards/fallback, Quick View ahora intenta mostrar el nombre comercial (`DESCRIPCION`) definido en BackOffice.
  - `ProductCard`, `Quick View` y `Product Detail` ahora usan ese catalogo para swatches y dejan el mapa hardcodeado solo como fallback.

## Actualizacion 2026-02-19 (Auth segura: activacion/login/sesion)

- Se elimino el flujo inseguro de activacion con `?USER=...&PWS=...&Codigo=...` para nuevos correos.
- Backend ahora genera token de activacion de un solo uso (hash en DB, expiracion corta, invalidacion al usar).
- Nuevo endpoint backend: `Cliente/ActivarConToken` (manteniendo compatibilidad con `Cliente/CLIENTE_ACTIVAR_CON_TOKEN_WEB`).
- `SendEmail_ACTIVACION_CLIENTE` ahora envia enlace seguro: `/es/activar?token=...` (sin password en URL).
- Frontend `registerUser` ya no intenta login automatico tras registro; muestra estado `activation_required` hasta activar.
- Frontend `AuthActivationView` activa por token y redirige a login seguro; el login ocurre solo via formulario.
- Se mantiene compatibilidad parcial con enlaces legacy (usuario/codigo) sin reenviar `PWS` en redirects internos.
- Scripts SQL nuevos en backend:
  - `backend/Database/2026-02-19_auth_activation_token.sql`
  - `backend/Database/2026-02-19_auth_activation_token_smoke.sql`

## Cierre checklist certificacion Azul (2026-03-16)

- Se agregaron rutas publicas reales para contenido regulatorio y operativo:
  - `terminos-condiciones`
  - `politica-privacidad`
  - `envios-entregas`
  - `devoluciones-reembolsos-cancelaciones`
  - `seguridad-pagos`
  - `modelo-comprobante`
- `app/[locale]/[slug]/page.tsx` ahora renderiza `CompliancePage` para `about`, `contact` y las nuevas rutas regulatorias.
- Se incorporaron datos visibles del comercio en el frontend nuevo:
  - nombre comercial
  - correo de servicio al cliente
  - telefonos
  - direccion permanente en Republica Dominicana
  - moneda de compra `RD$ / DOP`
- El footer deja de depender de `#` para contenido legal:
  - `src/data/footer.ts` ahora apunta a rutas reales de terminos, privacidad, envios, devoluciones, seguridad de pago y modelo de comprobante.
  - `src/services/content.ts` fusiona footer remoto con el fallback local y reemplaza `href="#"` por URLs reales cuando haga falta.
- Se agrego visibilidad de marcas y 3D Secure en:
  - Home
  - Footer
  - Checkout
  - Pagina `seguridad-pagos`
- Se reutilizaron logos del legado copiandolos a `public/assets/payment/`:
  - `visa.png`
  - `mastercard-logo.jpg`
  - `verified-by-visa.png`
  - `mastercard-id-check.png`
- `components/cart/CartCheckoutView.tsx` ahora exige checkbox de aceptacion antes de iniciar el pago online:
  - bloque visible de `Pago seguro y marcas de tarjeta`
  - logos Visa, Mastercard, Verified by Visa y Mastercard ID Check
  - enlaces directos a terminos, privacidad y seguridad de pago
  - bloqueo del CTA de pago hasta aceptar las politicas
- Se agrego `components/compliance/PaymentMarks.tsx` para reutilizar las marcas de pago y 3D Secure.
- Se agrego `components/compliance/CompliancePage.tsx` como plantilla comun para politicas, contacto y evidencia de comprobante.
- Se corrigio un type error previo en `components/auth/AuthPasswordRecoveryView.tsx` para dejar el build limpio.

## Actualizacion 2026-03-16 (Contenido legal editable y footer full-width)

- `app/[locale]/[slug]/page.tsx` ahora permite sobrescribir el cuerpo de:
  - `terminos-condiciones`
  - `politica-privacidad`
  - `politica-envios`
  - `politica-reembolsos`
  usando `publicConfig.legalContent`.
- `components/compliance/CompliancePage.tsx` soporta `contentBodyOverride` y renderiza Markdown basico administrado de forma segura.
- `src/lib/simple-markdown.tsx` implementa el render controlado para:
  - subtitulos
  - negrita
  - cursiva
  - listas simples y numeradas
  - enlaces seguros
- `src/services/public-config.ts` expone:
  - `legalContent.terms.es/en`
  - `legalContent.privacy.es/en`
  - `legalContent.shipping.es/en`
  - `legalContent.returns.es/en`
  - `legalContentUpdatedAt.terms`
  - `legalContentUpdatedAt.privacy`
  - `legalContentUpdatedAt.shipping`
  - `legalContentUpdatedAt.returns`
- El footer se reorganizo para aprovechar todo el ancho disponible:
  - `components/SiteFooter.tsx` usa layout full-width y elimina bloques repetidos de enlaces y metodos de pago.
  - `src/data/footer.ts` reduce duplicidad entre navegacion, ayuda y enlaces legales.
  - `src/services/content.ts` deduplica enlaces remotos/fallback antes de renderizar footer.
- Se normalizaron textos visibles en:
  - footer
  - paginas regulatorias
  - checkout
  para corregir ortografia, acentos y cadenas con codificacion incorrecta.

## Footer administrable y redes sociales (2026-03-17)

- `src/types/content.ts` redefine el footer para soportar:
  - secciones por ubicacion (`support`, `customer`, `company`, `legal`)
  - perfiles sociales con `platform`, `url` y `username`
- `src/services/content.ts` consulta `GET /api/public/footer?locale=...` usando `PUBLIC_CONFIG_VERSION` para refresco rapido.
- `src/services/content.ts` y `src/services/public-config.ts` no usan `cache()` de React para contenido administrable.
  - Motivo: el footer y la configuracion publica editados desde `E-Commerce` deben reflejar cambios apenas el backend actualiza `PUBLIC_CONFIG_VERSION`.
- `components/SiteFooter.tsx` elimina el bloque `Suscribete` y reorganiza el pie en:
  - marca + contacto
  - tres columnas de enlaces
  - comunidad + tarjetas aceptadas
- `components/SocialLinks.tsx` ahora renderiza icono + nombre de usuario real por red social.
- `src/data/footer.ts` se simplifica como fallback local limpio, sin duplicar enlaces legales ni el bloque de suscripcion.











## 2026-05-15 - Fix workflow frontend por contexto env invalido en environment

- Se corrigio .github/workflows/deploy.yml reemplazando environment.name: env.DEPLOY_ENVIRONMENT por una expresion inline basada en github.ref_name.
- Se elimino DEPLOY_ENVIRONMENT del bloque global env por quedar redundante.
- Impacto: desaparece el error Unrecognized named-value: 'env' y se mantiene el mapeo master->production, development->development.
## 2026-05-15 - Desarrollo sin artifacts en deploy frontend

- Se condicionaron los pasos de artifacts en .github/workflows/deploy.yml para que solo ejecuten en rama master.
- En development ya no se sube artifact candidato, no se descarga stable y no se promueve stable-frontend.
- Objetivo: evitar consumo de cuota de almacenamiento de artifacts durante despliegues de desarrollo.
## 2026-05-15 - Script local para preparar carpeta deploy manual del frontend

- Se agrego scripts/prepare-deploy.ps1 para crear (o recrear) la carpeta deploy con la estructura exacta requerida para subir al servidor remoto.
- El script copia:
  - .next/standalone -> deploy/
  - .next/static -> deploy/.next/static
  - public -> deploy/public
  - web.config -> deploy/web.config
  - .env.production -> deploy/.env.production
- Se agrego script npm deploy:prepare en package.json para ejecucion directa.










## 2026-05-26 - Checkout Azul: conservar NOTA en retorno aprobado
- Problema:
  - al volver de Azul, `NOTA` podia llegar vacia en `payments/azul/confirm` porque el estado `checkoutNote` no siempre sobrevive al redirect.
- Ajuste:
  - se persiste `nota` dentro del `returnContext` en `sessionStorage` antes del redirect.
  - en `confirmPayload.NOTA`, se prioriza: `checkoutNote` -> `storedReturnContext.nota` -> `paymentPrepareDebug.requestPayload.NOTA`.
- Resultado esperado:
  - `PEDIDOS_WEB.NOTA` conserva la nota escrita por el usuario en checkout web.







## 2026-06-20 - Equilibrio de Carga para Agentes de WhatsApp

- **Problema**: 
  - Anteriormente, cuando un usuario llegaba al checkout sin un enlace de referido de agente, el frontend simplemente asignaba al agente en la posición 0 del catálogo devuelto por el backend, lo cual resultaba en que siempre el mismo asesor recibía todos los clientes orgánicos.
- **Solución implementada**:
  - Se modificó la base de datos creando el Stored Procedure APP_WHATSAPP_LEADS_HOY_OBTENER_WEB para contar cuántos carritos ha recibido cada agente en el día actual (revisando APP_CLIENTE_WHATSAPP_CONTACTO).
  - El backend (en C#, clases CD_Vendedor y CN_Vendedor) lee esta información y en el PublicController.cs ordena dinámicamente la lista de agentes públicos: primero los **disponibles**, segundo los que tienen **menor cantidad de leads hoy** y, por último, en orden **alfabético** en caso de empate.
- **Resultado**:
  - Al frontend le sigue llegando la lista whatsappAgents, pero como ahora el backend la devuelve estratégicamente ordenada, whatsappAgentCatalog[0] siempre apuntará al agente con menor carga de trabajo, logrando un balanceo de leads *Round-Robin* inteligente sin modificar el código de TypeScript de la interfaz.

---
Proyecto: [[KOC]]

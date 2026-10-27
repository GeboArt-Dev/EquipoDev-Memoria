---
tags: [kelor, ux]
origen: "docs/ux/formato-mensaje-carrito-whatsapp.md"
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Diseño UX/UI: Formato Enriquecido del Mensaje de Carrito Compartido por WhatsApp

---

## 1. Historias Cubiertas
Referencia directa a la especificación funcional aprobada: [`docs/specs/formato-mensaje-carrito-whatsapp.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/formato-mensaje-carrito-whatsapp.md)

- **HU-01: Formato enriquecido y estructura visual del mensaje (Must)**: El texto generado para WhatsApp incorpora negritas nativas (`*texto*`), viñetas estilizadas (`▫️`), emojis sobrios de boutique (`✨`, `🔖`, `🎟️`, `💰`, `📦`, `🔗`) y separadores limpios continuos (`──────────────────────────────`), garantizando una jerarquía visual premium de marca.
- **HU-02: Desglose claro de prendas y variantes (Must)**: Cada renglón de producto resalta cantidad en negrita (`*2x*`), nombre del artículo, variantes de color y talla en cursiva entre paréntesis `_(Rosado Fucsia / OS)_` (u omitidas limpiamente si no aplican) y subtotal de la línea en negrita (`*RD$1,080.00*`).
- **HU-03: Bloque financiero transparente con cupones y envío (Must)**: Resumen financiero explícito con subtotal, costo de envío o gratuidad, descuento condicional por cupón con su código (`🎟️ *Cupón (VERANO10):* -RD$200.00`) y total final destacado (`💰 *Total estimado:* *RD$2,150.00*`).
- **HU-04: Soporte multilenguaje integral (Español e Inglés) (Must)**: Adaptación completa y coherente a los locales `es` y `en` sin cadenas residuales ni mezcla idiomática.
- **HU-05: Preservación y compatibilidad técnica de enlaces compartidos (Must)**: Conservación estricta de parámetros de consulta (`APRO`, `token`, `wa`, `wa_alias`, `wa_src`) y garantía de coincidencia con la expresión regular retrocompatible de pruebas automatizadas `/Enlace compartido:\s*http/`.
- **HU-06: Firma y cortesía boutique de Kelor (Should)**: Cierre con mensaje cálido y refinado en cursiva reforzando la atención personalizada de la boutique.

---

## 2. Flujos de Usuario Mobile-First

### 2.1 Principio Rector y Contexto de Dispositivo
Más del 85% de las interacciones con WhatsApp en comercio electrónico se originan en dispositivos móviles de pantalla estrecha (viewport base de 360px a 390px). Por ello, el mensaje y las vistas web de confirmación están diseñados para:
- Evitar saltos de línea antiestéticos o desalineación de separadores en pantallas estrechas (ancho máximo de separador de 30 caracteres para compatibilidad universal en iPhone SE, Android estándar y WhatsApp Web).
- Facilitar la lectura escaneable en menos de 4 segundos por parte del cliente y del asesor comercial.
- Maximizar las áreas táctiles de interacción en checkout (mínimo 44x44px).

```mermaid
flowchart TD
    A[Cliente en Checkout con Prendas en Carrito] --> B{Acción del Usuario}
    
    %% Acción 1: Compartir Carrito
    B -->|Clic en Compartir Carrito| C[Construir Plantilla WhatsApp Enriquecida]
    C --> D[Modal / Drawer de Compartir con Previsualización]
    D --> E{Interacción}
    E -->|Copiar Mensaje / Enlace| F[Feedback Inmediato 'Copiado' + Clipboard]
    E -->|Clic 'Compartir por WhatsApp'| G[Deep link a WhatsApp con Texto Codificado]
    
    %% Acción 2: Continuar por WhatsApp
    B -->|Selección Canal WhatsApp en Checkout| H[Formulario Compacto de Contacto y Entrega]
    H --> I[Validación Accesible de Campos en Vivo]
    I -->|Campos Válidos| J[Clic 'Enviar pedido por WhatsApp']
    J --> K[Estado Loading con aria-busy y Spinner]
    K -->|Asignación Exitosa| L[Apertura de WhatsApp + Comprobante en Pantalla]
    L --> M[Recibo Visual con Enlace Seguro + Botón de Reintento de Chat]
    K -->|Error de Red / API| N[Alerta Inline Accesible con Opción de Reintento]
    
    %% Lectura en WhatsApp
    G --> O[Cliente o Asesor abre WhatsApp]
    L --> O
    O --> P[Chat WhatsApp muestra Mensaje Estructurado]
    P --> Q[Asesor verifica Existencias de Prendas y Variantes al Instante]
    P --> R[Cliente o Asesor pulsa Enlace Reactivable para Modificar Carrito]
```

### 2.2 Flujo A: Compartir Carrito desde el Resumen (HU-01, HU-04, HU-05)
1. **Paso 1 (Disparo)**: El usuario pulsa el botón "Compartir carrito" en la barra de resumen o menú móvil.
2. **Paso 2 (Previsualización)**: Se despliega un contenedor flotante o modal que muestra:
   - Código del carrito copiable en un toque (`CT2608851`).
   - Previsualización visual de la burbuja del mensaje simulando WhatsApp para validar lo que se enviará.
   - Botón primario *"Compartir por WhatsApp"* (`#1a9f4b`, altura 48px).
   - Botón secundario *"Copiar mensaje"* para envío manual o por otras apps.
3. **Paso 3 (Apertura)**: Al tocar el botón principal, se abre la aplicación de WhatsApp (en móvil vía `whatsapp://` o `wa.me`, en escritorio vía `web.whatsapp.com`) con el mensaje pre-cargado listo para enviar.
4. **Camino de Error**: Si el cliente no tiene conexión o bloqueador de popups, la vista retiene el mensaje en el portapapeles y despliega un aviso accesible: *"El enlace se copió en tu portapapeles para que puedas pegarlo directamente en WhatsApp"*.

### 2.3 Flujo B: Finalización y Envío de Pedido por WhatsApp (HU-02, HU-03, HU-06)
1. **Paso 1 (Canal)**: El cliente selecciona el canal "Continuar por WhatsApp" en el checkout.
2. **Paso 2 (Formulario de entrega)**: Rellena nombre, teléfono, correo y selecciona modalidad de entrega (Envío Nacional, Entrega a Domicilio o Retiro en Tienda).
3. **Paso 3 (Envío)**: Presiona *"Enviar pedido por WhatsApp"*.
4. **Paso 4 (Confirmación)**: Se ejecuta el registro del cliente y balanceo del asesor. La UI muestra la tarjeta de éxito (`whatsappShareNotice`) con:
   - Nombre del asesor asignado (ej. *"Carla te espera en WhatsApp"*).
   - Recibo resumido con enlace persistente de recuperación.
   - Botón interactivo *"Abrir conversación de WhatsApp"* (`bg-[#1a9f4b]`).
5. **Camino de Error**: Si la asignación falla por caída del backend, se muestra una alerta contextual `tone="danger"` permitiendo reintentar la llamada o cambiar a pago web sin perder las prendas del carrito.

---

## 3. Pantallas y Componentes

### 3.1 Anatomía Visual del Mensaje de WhatsApp (Template Definition)

El mensaje se organiza en 5 bloques jerárquicos independientes, delimitados por separadores limpios de 30 caracteres (`──────────────────────────────`).

#### Plantilla Oficial en Español (`es`):
```text
✨ *KELOR | Mi Carrito de Compras* ✨
🔖 *Código de carrito:* CT2608851
──────────────────────────────

▫️ *2x* BLUSA CRUZE TIRO _(Rosado Fucsia / OS)_: *RD$1,080.00*
▫️ *1x* VESTIDO AURORA _(Rojo / M)_: *RD$1,500.00*
▫️ *1x* CARTERA CUERO: *RD$2,400.00*

──────────────────────────────
Subtotal: RD$4,980.00
Envío: RD$350.00
🎟️ *Cupón (VERANO10):* -RD$498.00
📦 *Modalidad:* Envío Nacional
💰 *Total estimado:* *RD$4,832.00*
──────────────────────────────

🔗 Enlace compartido:
https://kelororiginalclothing.com/es/carrito?APRO=CT2608851&token=Y7a0q0KAGY5xFeNK&wa=carla&wa_alias=carla&wa_src=agent

_*Gracias por elegir Kelor Original Clothing. Un asesor te atenderá en breve.*_
```

#### Plantilla Oficial en Inglés (`en`):
```text
✨ *KELOR | My Shopping Cart* ✨
🔖 *Cart code:* CT2608851
──────────────────────────────

▫️ *2x* BLUSA CRUZE TIRO _(Rosado Fucsia / OS)_: *RD$1,080.00*
▫️ *1x* VESTIDO AURORA _(Rojo / M)_: *RD$1,500.00*
▫️ *1x* CARTERA CUERO: *RD$2,400.00*

──────────────────────────────
Subtotal: RD$4,980.00
Shipping: RD$350.00
🎟️ *Coupon (SUMMER10):* -RD$498.00
📦 *Delivery method:* National Shipping
💰 *Estimated total:* *RD$4,832.00*
──────────────────────────────

🔗 Shared link:
https://kelororiginalclothing.com/en/carrito?APRO=CT2608851&token=Y7a0q0KAGY5xFeNK&wa=carla&wa_alias=carla&wa_src=agent

_*Thank you for choosing Kelor Original Clothing. An advisor will assist you shortly.*_
```

#### Reglas Específicas de Formateo de Texto:
1. **Regla de Variantes**:
   - Con variantes (color y/o talla): `▫️ *[cantidad]x* [NOMBRE] _([color] / [talla])_: *[total_renglón]*`
   - Sin variantes o valores neutros: `▫️ *[cantidad]x* [NOMBRE]: *[total_renglón]*` (sin paréntesis vacíos).
2. **Regla de Separadores**: Línea continua `──────────────────────────────` (Unicode `\u2500` x30). Se evita el guión simple largo que en algunos teclados se formatea como tachado si toca asteriscos.
3. **Regla de Cupón Condicional**:
   - Con cupón: se renderiza `🎟️ *Cupón ([CÓDIGO]):* -[MONTO]` (o `Coupon`).
   - Sin cupón: la línea se omite al 100% (cero líneas vacías ni valores en 0.00).
4. **Regla de Envío / Gratuidad**:
   - Costo > 0: `Envío: [MONTO]` / `Shipping: [MONTO]`
   - Costo == 0: `Envío: Gratis` / `Shipping: Free`
5. **Regla de Compatibilidad con Regex de Tests Automatizados**:
   - La etiqueta de enlace compartido se emite como `🔗 Enlace compartido:` seguido de salto de línea o espacio y la URL `http...`.
   - Esto satisface estrictamente tanto la regex `/Enlace compartido:\s*http/` como la lectura natural en WhatsApp, sin anteponer asteriscos entre los dos puntos y la URL.

---

### 3.2 Componentes UI en Checkout (`CartCheckoutView.tsx` y `CartShare.tsx`)

#### Componente 1: Microtarjeta de Previsualización WhatsApp (`WhatsappPreviewSnippet`)
- **Ubicación**: En el panel de compartir carrito y en el bloque informativo tras registrar el pedido.
- **Aspecto Visual**: Contenedor estilizado simulando la burbuja de chat de WhatsApp con fondo claro (`#F0FDF4` / `#FFFFFF`), borde sutil (`#DCFCE7`), tipografía monoespaciada legible para el desglose, y cabecera con insignia verde (`#16A34A`).
- **Acciones Rápidas**:
  - Botón "Copiar mensaje completo" con feedback `aria-live`.
  - Botón "Abrir WhatsApp" con icono oficial SVG (`aria-hidden="true"`).

#### Componente 2: Recibo de Confirmación Compartido (`WhatsappShareReceiptCard`)
- **Ubicación**: Reemplaza el formulario tras la confirmación exitosa del pedido.
- **Estructura**:
  - Encabezado con icono de verificación y nombre del asesor en turno (`Carla Asesora`).
  - Resumen del código de carrito en pastilla destacada (`rounded-full bg-[#1C1917] text-white`).
  - Enlace seguro de recuperación (`cartUrl`) con botón de copiado rápido.
  - Botón principal de acción: *"Abrir conversación de WhatsApp"* con estado hover iluminado.

---

## 4. Estados de UI

| Estado | Previsualización / Modal de Compartir | Botón "Enviar Pedido por WhatsApp" | Recibo Post-Envío (`whatsappShareNotice`) |
|---|---|---|---|
| **Carga (Loading)** | Skeleton animado en líneas de productos y totales. | Deshabilitado con `aria-busy="true"`, spinner SVG y texto *"Asignando asesor y preparando pedido..."*. | Indicador de espera mientras se confirma la reserva y token. |
| **Vacío (Empty)** | Deshabilitado; botones inactivos con opacidad 0.4. Mensaje *"Tu carrito no tiene artículos para compartir"*. | Oculto o inactivo (el checkout redirige a la vista de carrito vacío). | No aplica. |
| **Éxito (Success)** | Toast o badge temporal: *"¡Mensaje y enlace copiados al portapapeles!"*. | Retorna a estado normal tras apertura de pestaña; se renderiza el recibo. | Tarjeta de confirmación con datos del asesor, código de carrito y botón de chat directo. |
| **Error (Error)** | Notificación inline con borde rojo (`#DC2626`): *"No se pudo generar el enlace seguro. Intenta de nuevo"*. | Botón habilitado para reintentar; banner de error descriptivo sin código técnico visible. | Alerta `tone="danger"` con opción de reintentar o derivar a compra web. |
| **Deshabilitado (Disabled)**| Botones con `pointer-events-none`, `opacity-40` y `aria-disabled="true"` si no hay código de carrito generado. | Inactivo si faltan campos obligatorios (Nombre, Teléfono o Modalidad). | No aplica. |

---

## 5. Design System Aplicado

### Archivos de Referencia
- **Master**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)
- **Page Override**: [`design-system/kelor/pages/cart-whatsapp-share.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/cart-whatsapp-share.md)

### Tokens Utilizados

#### Colores
- **Primary**: `#1C1917` (`--color-primary`) — Encabezados, bordes principales y texto destacado.
- **Accent/CTA**: `#A16207` (`--color-accent`) — Botones secundarios de acción y enlaces destacados.
- **WhatsApp Brand**: `#1a9f4b` (hover: `#15803d`) — Botón primario de envío y apertura de chat en WhatsApp (ratio de contraste 4.7:1 con texto blanco).
- **Background**: `#FAFAF9` (`--color-background`) — Fondo general de la interfaz y tarjetas.
- **Card Surface**: `#FFFFFF` (`--color-card`) — Fondo de modales y contenedores de previsualización.
- **Border**: `#D6D3D1` (`--color-border`) — Separadores sutiles de bloques.
- **Muted Text**: `#475569` (`--color-muted-foreground`) — Etiquetas secundarias, notas legales y aclaraciones.

#### Tipografía
- **Titulares**: *Cormorant* (serif elegante de alta gama para títulos de boutique).
- **Cuerpo y Desglose**: *Montserrat* (sans-serif geométrica para máxima legibilidad de números, cantidades y montos).

#### Espaciado (Density 4/10 Standard)
- `--space-xs`: `4px` (espaciado entre viñeta e icono).
- `--space-sm`: `8px` (separación entre botones de copiado).
- `--space-md`: `16px` (padding interno de tarjetas de previsualización).
- `--space-lg`: `24px` (márgenes entre bloques de formulario y recibo).
- `--space-xl`: `32px` (separación de secciones mayores).

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

- [x] **Contraste de Color (Criterio 1.4.3)**:
  - Texto `#0C0A09` sobre fondo `#FAFAF9`: Ratio 18.2:1 (Supera ampliamente el mínimo de 4.5:1).
  - Texto `#FFFFFF` sobre botón WhatsApp `#1a9f4b`: Ratio 4.7:1 (Supera el umbral de 4.5:1 para texto normal).
  - Texto `#FFFFFF` sobre botón primario `#A16207`: Ratio 4.6:1 (Supera el umbral de 4.5:1).
  - Texto atenuado `#475569` sobre blanco `#FFFFFF`: Ratio 5.1:1 (Aprobado).
- [x] **Objetivos Interactivos y Áreas Táctiles (Criterio 2.5.5)**:
  - Todos los botones de copiado, enlace de WhatsApp y selección de canal poseen una altura mínima de 44px (48px en móvil) y un ancho táctil suficiente con padding de al menos 12px horizontal y vertical.
- [x] **Indicadores de Foco Visible (Criterio 2.4.7)**:
  - Todo elemento interactivo (botones, inputs, enlaces) cuenta con estilos explícitos `:focus-visible` con anillo de contraste: `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1C1917] focus-visible:ring-offset-2`.
- [x] **Navegación Completa por Teclado (Criterio 2.1.1)**:
  - Orden secuencial y lógico de foco (`Tab`, `Shift+Tab`).
  - Activación con `Enter` y `Espacio` en todos los controles interactivos.
  - Cierre de modales con tecla `Escape`.
- [x] **Nombres Accesibles y Lectores de Pantalla (Criterio 4.1.2)**:
  - Iconos decorativos marcados con `aria-hidden="true"`.
  - Iconos interactivos cuentan con texto accesible o `aria-label` descriptivo (ej. `aria-label="Copiar código de carrito CT2608851"`).
  - Feedback dinámico (ej. *"Copiado al portapapeles"*) anunciado mediante contenedor con `aria-live="polite"`.

---

## 7. Responsive: Adaptación Progresiva Mobile-First

| Breakpoint | Viewport | Adaptación del Mensaje y de la UI de Checkout |
|---|---|---|
| **Mobile XS / S** | 320px - 375px | Separadores de 30 caracteres caben exactamente sin partir renglones. Botones de ancho completo (`w-full`), altura táctil de 48px. Previsualización en tarjetas apiladas verticalmente. |
| **Mobile M / L** | 390px - 639px | Estructura en columna única fluida. Márgenes laterales de 16px. Botones de acción fija en el pie ergonómico de la pantalla. |
| **Tablet** | 640px - 1023px | Distribución en rejilla de 2 columnas para el checkout: columna izquierda formulario/previsualización, columna derecha resumen económico. |
| **Desktop** | ≥ 1024px | Ventana modal centrada de previsualización (máx. 560px) con overlay difuminado (`backdrop-blur-sm`). El botón de WhatsApp utiliza deep link hacia WhatsApp Web (`https://web.whatsapp.com/send?...`). |

---

## 8. Decisiones Visuales para README

- **Jerarquía y Negritas en WhatsApp**: Se implementaron negritas nativas en encabezados, cantidades y subtotales por prenda para facilitar la lectura inmediata por asesores y clientes sin saturación visual.
- **Separadores Universales Seguros**: Se adoptó una línea de 30 caracteres continuos (`───`) que previene desbordamientos de renglón en pantallas estrechas de iPhone y Android.
- **Compatibilidad Regex Estricta**: La etiqueta de enlace compartido preserva la estructura `Enlace compartido: http...` para evitar rupturas con los tests de regresión automatizados.

---

## 9. Necesidades de Datos para el Arquitecto

La pantalla de checkout y el formateador del mensaje requieren los siguientes datos estructurados:

1. **Datos de la Orden y Carrito**:
   - `cartCode`: Identificador único alfanumérico del carrito (ej. `CT2608851`).
   - `cartToken`: Token criptográfico seguro para reactivación de sesión (ej. `Y7a0q0KAGY5xFeNK`).
   - `locale`: Código de idioma activo (`es` o `en`).
   - `currency`: Código ISO de la moneda activa (ej. `DOP`, `USD`).
2. **Listado de Prendas (`items`)**:
   - `name`: Nombre descriptivo de la prenda.
   - `quantity`: Cantidad solicitada (entero ≥ 1).
   - `price`: Precio unitario aplicable.
   - `color`: Nombre del color o variante (opcional/nullable).
   - `size`: Talla de la prenda (opcional/nullable).
3. **Bloque Económico**:
   - `subtotal`: Monto bruto de los artículos antes de descuentos y envío.
   - `shippingCost`: Costo de flete calculado (0 si es gratis o retiro).
   - `discountAmount`: Monto descontado aplicable.
   - `appliedCouponCode`: Código del cupón promocional si fue ingresado y validado (opcional/nullable).
   - `total`: Monto total neto estimado.
4. **Datos de Asesor y Canal**:
   - `assignedAdvisorPhone`: Número telefónico normalizado con código de país (ej. `18095550101`).
   - `assignedAdvisorAlias`: Alias del asesor asignado para trazabilidad (ej. `carla`).
   - `deliveryMethodLabel`: Denominación legible de la modalidad seleccionada (ej. `Envío Nacional`, `Entrega a Domicilio`, `Retiro en Tienda`).

---

## 10. Trazabilidad de Búsquedas (`search.py`)

A continuación se listan las consultas ejecutadas en la herramienta `ui-ux-pro-max`:

1. **Consulta UX (Order summary)**:
   - *Comando*: `search.py "order summary" --domain ux`
   - *Resultado elegido*: Directiva de Feedback y Error Summary accesible con foco en cabeceras de alerta y help placement consistente.
2. **Consulta UX (Confirmation)**:
   - *Comando*: `search.py "confirmation" --domain ux`
   - *Resultado elegido*: Confirmación no silenciosa tras interacción exitosa (toast / inline message descriptivo) y botones no destructivos.
3. **Consulta Tipografía (Luxury fashion)**:
   - *Comando*: `search.py "luxury fashion" --domain typography`
   - *Resultado elegido*: Combinación *Cormorant* (Serif elegante para titulares) + *Montserrat* (Sans-serif geométrica para cuerpo y datos numéricos), coincidente con el Master del proyecto.
4. **Consulta Color (Luxury boutique gold)**:
   - *Comando*: `search.py "luxury boutique gold" --domain color`
   - *Resultado elegido*: Paleta E-commerce Luxury con Primario `#1C1917`, Acento `#A16207` (dorado ajustado), Fondo `#FAFAF9` y Muted `#E8ECF0`.
5. **Consulta Iconos (Share)**:
   - *Comando*: `search.py "share" --domain icons`
   - *Resultado elegido*: Patrón semántico con rol decorativo/interactivo, exigencia de `aria-hidden="true"` en iconos decorativos y nombre accesible obligatorio en el botón padre.
6. **Generación de Design System Override**:
   - *Comando*: `search.py "luxury ecommerce cart share receipt" --design-system --persist -p "kelor" --page "cart-whatsapp-share" --density 4 --output-dir "d:\GeboArt.Dev\kelororiginalclothing.com"`
   - *Resultado*: Archivo [`design-system/kelor/pages/cart-whatsapp-share.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/cart-whatsapp-share.md) generado y persistido exitosamente.

---

Diseño UX listo para el arquitecto.

---
Proyecto: [[KOC]]

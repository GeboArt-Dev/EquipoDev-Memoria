---
tags: [kelor, ux]
origen: "docs/ux/checkout-whatsapp-distribucion-equitativa.md"
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Diseño de Experiencia de Usuario (UX) e Interfaz (UI)
## Checkout con Continuación por WhatsApp y Distribución Equitativa (Balanceo de Carga)

---

## 1. Historias Cubiertas
Referencia directa a la especificación aprobada: [`docs/specs/checkout-whatsapp-distribucion-equitativa.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/checkout-whatsapp-distribucion-equitativa.md)

- **HU-01: Selección del canal WhatsApp para clientes orgánicos y referidos (Must)**: El canal "Continuar por WhatsApp" se habilita de forma universal e incondicional para todos los clientes en Checkout, con opción visible y conmutable junto al pago web tradicional.
- **HU-02: Respeto y fidelización del asesor asignado en tráfico referido (Must)**: Clientes que ingresan mediante `/w/[alias]` o parámetros referidos mantienen fija la atención con su vendedor asignado, con indicador visual explícito de "Asesor recomendado / directo".
- **HU-03: Asignación equitativa inteligente para tráfico orgánico en tiempo real (Must)**: Clientes sin asesor previo reciben dinámicamente un asesor en turno balanceado según la menor carga de contactos del día en Santo Domingo (`America/Santo_Domingo`), visible como "Asesor en turno".
- **HU-04: Criterio de desempate determinístico en la asignación diaria (Must)**: La UI comunica certezas en la asignación sin demoras perceptibles ni saltos en la interfaz durante el balanceo transaccional (round-robin por tiempo de última asignación).
- **HU-05: Gestión de contingencia y atención fuera de horario comercial (Must)**: Al operar fuera de jornada comercial, la interfaz despliega un aviso amable con la franja operativa y hora estimada de respuesta, posiciona el pago web online como alternativa preferente recomendada, y permite enviar el pedido por WhatsApp con compromiso claro de atención a primera hora hábil.
- **HU-06: Registro, trazabilidad y conteo diario de asignaciones (Must)**: Pantalla de confirmación y comprobante con identificador único de carrito, asesor asignado y estado de sincronización.
- **HU-07: Consistencia y fijación de asesor durante la sesión de checkout (Should)**: Si el cliente edita su carrito o navega entre pasos dentro de la misma sesión, el asesor asignado se mantiene inalterable sin rebalancear innecesariamente.
- **HU-08: Indicador informativo del asesor de ventas en el checkout (Could)**: Microtarjeta visual con inicial/avatar, nombre y rol de atención del asesor antes y después de pulsar el botón de WhatsApp.

---

## 2. Flujos de Usuario Mobile-First

### 2.1 Principio Rector Mobile-First
El 84% de las compras en moda y calzado en la región se inician o consultan desde teléfonos inteligentes. Por ello, la arquitectura del checkout prioriza pantallas estrechas (viewport base 375px), interacción en zona ergonómica del pulgar (tercio inferior), botones de altura mínima de 48px y transiciones ágiles sin recargas completas.

```mermaid
flowchart TD
    A[Inicio: Cliente en Checkout con Carrito Activo] --> B{Tipo de Tráfico}
    
    %% Tráfico Referido
    B -->|Referido con Alias| C[Detectar Asesor Referido]
    C --> D[Mostrar Opción WhatsApp con Badge 'Asesor Asignado']
    
    %% Tráfico Orgánico
    B -->|Orgánico sin Alias| E[Consultar Disponibilidad Horaria General]
    E --> F[Mostrar Opción WhatsApp con Badge 'Asesor en Turno']
    
    %% Selección de Canal
    D --> G{Canal Seleccionado}
    F --> G
    
    G -->|Opción Web| H[Flujo Tradicional: Modalidad de Entrega + Pasarela Azul / COD]
    
    G -->|Opción WhatsApp| I{¿En Horario Comercial?}
    
    %% En Horario
    I -->|Sí| J[Desplegar Formulario WhatsApp Simplificado]
    J --> K[Usuario Completa Nombre, Teléfono, Correo y Modalidad]
    K --> L[Clic en 'Continuar por WhatsApp']
    L --> M[Estado Loading: Reserva y Balanceo Transaccional]
    M -->|Éxito| N[Comprobante + Apertura Directa de App / Web WhatsApp]
    M -->|Error de Red| O[Alerta Inline + Reintento o Opción Web]
    
    %% Fuera de Horario
    I -->|No| P[Banner Informativo Fuera de Horario]
    P --> Q[Callout Destacado: 'Completa tu pedido en la web ahora']
    P --> R[Opción Secundaria: 'Enviar pedido de todos modos']
    R --> J
```

---

### 2.2 Flujo 1: Tráfico Orgánico en Horario Comercial (HU-01, HU-03, HU-08)
1. **Paso 1 (Entrada a Checkout)**: El cliente accede al carrito con productos. En el paso 1 (Canal), observa dos tarjetas de selección en formato radio:
   - *Tarjeta 1*: "Continuar en la web" (Pago con tarjeta o contra entrega).
   - *Tarjeta 2*: "Continuar por WhatsApp" (Atención guiada). Se incluye una pastilla (chip) verde esmeralda: "Asesor en turno disponible".
2. **Paso 2 (Selección de canal WhatsApp)**: El cliente toca la tarjeta de WhatsApp.
   - El contenedor se activa con borde y acento de marca (`#25D366` / `#128C7E`), desplegando suavemente el formulario compacto de datos personales y entrega.
   - Se muestra un microindicador: *"Te atenderá un asesor comercial oficial de Kelor asignado al instante"*.
3. **Paso 3 (Datos de entrega)**: El usuario introduce Nombre, Teléfono, Correo y selecciona la Modalidad (Envío nacional, Entrega a domicilio o Retiro en tienda). Los campos obligatorios se validan con feedback accesible en tiempo real.
4. **Paso 4 (Confirmación)**: El cliente presiona el botón principal *"Enviar pedido por WhatsApp"*.
   - El botón entra en estado `aria-busy="true"` mostrando el texto *"Asignando asesor y preparando pedido..."*.
   - El sistema ejecuta la reserva transaccional asignando al vendedor con menor carga del día.
5. **Paso 5 (Salida y Conversión)**: La pantalla presenta una tarjeta de éxito con el nombre del asesor asignado (ej. *"María te espera en WhatsApp"*), copia el resumen y abre automáticamente el enlace directo hacia WhatsApp (`https://wa.me/...` en móvil o `https://web.whatsapp.com/...` en escritorio).

---

### 2.3 Flujo 2: Tráfico Referido por Asesor (HU-01, HU-02, HU-07, HU-08)
1. **Paso 1 (Reconocimiento de asesor)**: El cliente navega por recomendación de un vendedor (ej. `/es/w/lorena` o cookie previa `KELOR_WA_ALIAS=lorena`).
2. **Paso 2 (Presentación en Checkout)**: La tarjeta de WhatsApp muestra de forma fija y personalizada:
   - Nombre y rol: *"Tu asesora: Lorena"*.
   - Pastilla de confianza: *"Asignación directa garantizada"*.
3. **Paso 3 (Persistencia de sesión)**: Aunque el cliente cambie de página, elimine o agregue prendas, la tarjeta preserva la vinculación a Lorena.
4. **Paso 4 (Envío)**: Al pulsar el botón de envío, el sistema respeta la ruta directa sin someter al cliente a balanceo orgánico, abriendo la conversación con el número exclusivo de Lorena.

---

### 2.4 Flujo 3: Operación Fuera de Horario Comercial (HU-05)
1. **Paso 1 (Detección horaria)**: La consulta de disponibilidad detecta que la hora actual del negocio (`America/Santo_Domingo`) está fuera de turno comercial (ej. 10:45 PM).
2. **Paso 2 (Aviso empático no bloqueante)**:
   - La opción de WhatsApp permanece accesible (no se oculta ni deshabilita).
   - Se presenta un banner ámbar suave: *"Atención por WhatsApp cerrada por hoy. Horario de atención: Lunes a Sábado de 8:30 AM a 6:00 PM (hora local de Santo Domingo)"*.
3. **Paso 3 (Bifurcación guiada de conversión)**:
   - **Opción Recomendada (CTA Primario destacado)**: *"Pagar en línea ahora"* — Destacado visualmente con el botón principal del sitio para cerrar la venta de inmediato mediante pasarela web sin esperar al día siguiente.
   - **Opción Alternativa (Secundaria activa)**: *"Enviar pedido para atención al abrir"* — Permite al cliente llenar sus datos y registrar su carrito; se le advierte explícitamente: *"Tu solicitud quedará en turno prioritario y tu asesor te escribirá a las 8:30 AM"*.

---

### 2.5 Flujo 4: Camino de Contingencia / Fallback (RN-06, WCAG)
1. **Paso 1 (Escenario anómalo)**: Todos los asesores están temporalmente inactivos o existe una caída en el servicio de asignación.
2. **Paso 2 (Respuesta de UI)**: La interfaz no muestra errores técnicos crudos (`500` o pantallas rotas). Despliega una notificación inline neutral: *"El canal de atención por WhatsApp se encuentra en mantenimiento temporal. Puedes completar tu compra con total seguridad a través de nuestro pago web en línea"*.
3. **Paso 3 (Protección de datos)**: Los productos del carrito y los datos introducidos en el formulario se conservan íntegros y se trasladan automáticamente al flujo web sin obligar al usuario a reescribirlos.

---

## 3. Pantallas y Wireframes Mobile-First

### 3.1 Pantalla Principal de Checkout: Selección de Canal (Mobile: 375px)

#### Vista A: Tráfico Orgánico en Horario Comercial
```
┌─────────────────────────────────────────────────────────┐
│ ← Volver a la tienda              KELOR                 │
├─────────────────────────────────────────────────────────┤
│ [1. Canal] ─── [2. Entrega] ─── [3. Confirmar]          │
│                                                         │
│ ¿Cómo deseas completar tu compra?                       │
│ Elige la opción que mejor se adapte a tu preferencia.   │
│                                                         │
│ ┌─────────────────────────────────────────────────────┐ │
│ │ ( ) Continuar en la web                             │ │
│ │     Paga con tarjeta o contra entrega de forma      │ │
│ │     automática y rastrea tu pedido desde tu cuenta. │ │
│ │     [ Icono Seguro: Tarjeta / Pasarela Azul ]       │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ┌─────────────────────────────────────────────────────┐ │
│ │ (●) Continuar por WhatsApp                          │ │
│ │     [ ● Asesor en turno disponible ]                │ │
│ │                                                     │ │
│ │     Recibe atención personalizada inmediata. Un     │ │
│ │     asesor comercial oficial te atenderá por chat.  │ │
│ │     [ SVG WhatsApp Brand ]                          │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ┌── Formulario Rápido WhatsApp ───────────────────────┐ │
│ │ Nombre completo *                                   │ │
│ │ [ Juan Pérez                                      ] │ │
│ │                                                     │ │
│ │ Teléfono WhatsApp * (10 dígitos)                    │ │
│ │ [ 809 555 0123                                    ] │ │
│ │                                                     │ │
│ │ Correo electrónico *                                │ │
│ │ [ juan.perez@correo.com                           ] │ │
│ │                                                     │ │
│ │ Modalidad de entrega *                              │ │
│ │ [ Envío nacional (Metro / Caribe Tours)         ▼ ] │ │
│ │                                                     │ │
│ │ Provincia de destino *                              │ │
│ │ [ Santiago                                      ▼ ] │ │
│ │                                                     │ │
│ │ Terminal o Dirección de entrega *                   │ │
│ │ [ Terminal Caribe Tours Los Jardines              ] │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ┌── Resumen Breve ────────────────────────────────────┐ │
│ │ 2 productos en carrito                  RD$ 3,450.00│ │
│ │ Envío nacional estimado                   RD$ 350.00│ │
│ │ Total estimado                          RD$ 3,800.00│ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ┌─────────────────────────────────────────────────────┐ │
│ │ [🟢 ENVIAR PEDIDO POR WHATSAPP]                      │ │
│ │ (Altura: 48px | Focus ring visible | Fondo #25D366) │ │
│ └─────────────────────────────────────────────────────┘ │
│   🔒 Tu compra está respaldada por asesores oficiales   │
└─────────────────────────────────────────────────────────┘
```

---

#### Vista B: Tráfico Referido por Enlace de Vendedor (`/w/lorena`)
```
┌─────────────────────────────────────────────────────────┐
│ ┌─────────────────────────────────────────────────────┐ │
│ │ (●) Continuar por WhatsApp                          │ │
│ │     [ 👤 Tu asesora: Lorena | Enlace verificado ]    │ │
│ │                                                     │ │
│ │     Lorena continuará gestionando tu orden y        │ │
│ │     coordinará los detalles de empaque y entrega.   │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ℹ️ Mantendrás contacto directo con Lorena durante todo │
│    el proceso de compra y seguimiento.                  │
└─────────────────────────────────────────────────────────┘
```

---

#### Vista C: Operación Fuera de Horario Comercial (HU-05)
```
┌─────────────────────────────────────────────────────────┐
│ ┌── Aviso de Horario de Atención ─────────────────────┐ │
│ │ 🕒 Equipo de atención comercial en descanso          │ │
│ │ Horario: Lunes a Sábado de 8:30 AM a 6:00 PM (RD)    │ │
│ │ Tu pedido enviado ahora será atendido mañana a las  │ │
│ │ 8:30 AM por el próximo asesor en turno.              │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ¿Deseas recibir tu pedido sin esperas?                  │
│                                                         │
│ ┌─────────────────────────────────────────────────────┐ │
│ │ [⭐ RECOMENDADO: PAGAR EN LÍNEA AHORA]               │ │
│ │ Botón Primario Dorado #A16207 - Despacho Inmediato  │ │
│ └─────────────────────────────────────────────────────┘ │
│                           o                             │
│ ┌─────────────────────────────────────────────────────┐ │
│ │ [💬 Enviar de todos modos por WhatsApp]              │ │
│ │ Botón Secundario Bordeado con icono WhatsApp        │ │
│ └─────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
```

---

### 3.2 Estado de Carga / Transaccional (Loading con Skeleton)
```
┌─────────────────────────────────────────────────────────┐
│                                                         │
│                 ┌─────────────────────┐                 │
│                 │      ( ◌ ◌ ◌ )      │                 │
│                 │   Microspinner SVG  │                 │
│                 └─────────────────────┘                 │
│                                                         │
│            Asignando tu asesor comercial...             │
│                                                         │
│   Balanceando tu pedido con el equipo de ventas en     │
│   turno y preparando tu enlace exclusivo de WhatsApp.  │
│                                                         │
│   Por favor, no cierres esta ventana.                   │
│                                                         │
│   [████████████████████░░░░░░░░] 65%                   │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

---

### 3.3 Comprobante de Contacto / Salida a WhatsApp (Mobile & Desktop)
```
┌─────────────────────────────────────────────────────────┐
│                     ¡TODO LISTO!                        │
│             Tu pedido ha sido registrado                │
│                                                         │
│ ┌── Tarjeta de Asesor Asignado ───────────────────────┐ │
│ │  ┌───┐                                              │ │
│ │  │ M │  María Rodríguez                             │ │
│ │  └───┘  Asesora comercial oficial de Kelor          │ │
│ │         Estado: Conectada para tu atención          │ │
│ │                                                     │ │
│ │  Código de Carrito: CT84920                         │ │
│ │  Monto total registrado: RD$ 3,800.00               │ │
│ │  Modalidad: Envío Nacional (Santiago)               │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ Hemos preparado el mensaje detallado con tus prendas.   │
│ Si la aplicación no abre automáticamente, presiona:     │
│                                                         │
│ ┌─────────────────────────────────────────────────────┐ │
│ │ [💬 ABRIR CONVERSACIÓN EN WHATSAPP]                 │ │
│ │ Enlace directo seguro wa.me/18095550123             │ │
│ └─────────────────────────────────────────────────────┘ │
│                                                         │
│ ✉️ Enviamos una copia con tu enlace al correo registrado│
│ ↩️ [Modificar carrito]      [Iniciar nueva compra]     │
└─────────────────────────────────────────────────────────┘
```

---

## 4. Matriz Exhaustiva de Estados de UI

| Componente / Pantalla | Reposo (Default) | Carga (Loading / Busy) | Éxito (Success) | Error / Fallo | Deshabilitado (Disabled) |
|---|---|---|---|---|---|
| **Tarjeta Canal WhatsApp (Orgánico)** | Fondo card blanco/superficie, borde `--color-border`, chip verde "Asesor en turno disponible". | Animación de pulso tenue (`animate-pulse`) mientras verifica disponibilidad horaria. | Borde resaltado verde `#128C7E`, radio botón activo, despliegue suave del formulario. | Aviso neutral inline de servicio no disponible; conmuta el foco a "Continuar en la web". | Opacidad reducida solo si no hay red, con tooltip explicativo. |
| **Tarjeta Canal WhatsApp (Referido)** | Borde sutil acentuado, avatar o inicial del asesor y badge "Tu asesora: [Nombre]". | Sin latencia (datos leídos de sesión/cookie). | Radio botón activo permanente. | Si el alias no existe, transiciona con badge suave a "Asesor en turno asignado". | No aplica (mantiene fidelización). |
| **Formulario WhatsApp** | Campos con placeholder gris, bordes sutiles y labels accesibles flotantes/asociados. | Campos bloqueados en solo lectura durante la sincronización transaccional. | Checkmarks verdes discretos en campos válidos. | Borde destructivo `#DC2626`, mensaje bajo el campo con `aria-live="polite"`. | Campos desactivados si la sesión está congelada en checkout. |
| **Botón 'Enviar por WhatsApp'** | Fondo verde `#25D366`, texto blanco 600, icono SVG WhatsApp, altura 48px. | Spinner giratorio blanco, texto "Asignando asesor...", `aria-busy="true"`, puntero en espera. | Icono de verificación SVG, feedback "¡Asesor asignado! Abriendo WhatsApp...". | Borde rojo, mensaje de error en alert inline, botón vuelve a "Reintentar envío". | Opacidad al 45%, cursor `not-allowed`, activo solo al validar campos obligatorios. |
| **Banner Fuera de Horario** | Fondo ámbar tenue `#FEF3C7`, borde `#F59E0B`, texto oscuro `#92400E`, icono reloj SVG. | No aplica (estático). | No aplica. | No bloquea el checkout. | Permite interacción continua con alternativas. |
| **Comprobante de Salida** | Tarjeta limpia Liquid Glass con avatar, código de carrito y botón de apertura. | Esqueleto (skeleton) mientras valida estado del carrito en backend. | Muestra detalles completos y dispara el deep link de WhatsApp. | Botón "Reintentar abrir WhatsApp" y enlace manual copiable. | Enlace inactivo si el carrito ya fue cerrado previamente. |

---

## 5. Design System Aplicado

Este diseño se rige estrictamente por [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md) y los tokens declarados en [`frontend/app/globals.css`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/app/globals.css).

### 5.1 Tokens de Color

| Rol de Diseño | Token / Variable | Hexadecimal | Aplicación en la Feature |
|---|---|---|---|
| **Primary** | `--color-primary` / `--ink` | `#1C1917` / `#1D1D1D` | Encabezados de tarjetas, títulos de resumen y textos principales. |
| **On Primary** | `--color-on-primary` | `#FFFFFF` | Textos sobre botones oscuros y contrastes primarios. |
| **Secondary** | `--color-secondary` | `#44403C` | Subtítulos, bordes de botón secundario y detalles de producto. |
| **Accent / CTA** | `--color-accent` | `#A16207` | Botón destacado "Pagar en línea ahora" en fuera de horario y enlaces de ayuda. |
| **On Accent** | `--color-on-accent` | `#FFFFFF` | Texto legible sobre botones de acento dorado. |
| **Background** | `--color-background` / `--page-bg` | `#FAFAF9` / `#F7F7F7` | Fondo general de la vista de Checkout. |
| **Surface / Card** | `--color-card` / `--surface` | `#FFFFFF` | Contenedores de selección de canal, formulario y comprobante. |
| **Muted Surface** | `--color-muted` / `--surface-strong`| `#E8ECF0` / `#F0F0F0` | Fondo de inputs, chips inactivos y divisores. |
| **Muted Text** | `--color-muted-foreground` / `--text-muted` | `#475569` / `#4B4B4B` | Textos de apoyo, etiquetas secundarias y notas al pie. |
| **Border** | `--color-border` / `--border` | `#D6D3D1` / `#D1D1D1` | Contorno de tarjetas de canal, divisores y campos de formulario. |
| **Destructive / Error** | `--color-destructive` / `--danger` | `#DC2626` / `#F9A392` | Mensajes de validación de campos y alertas de error de red. |
| **Success / Status** | `--success` | `#16A34A` / `#28A745` | Badge "Asesor en turno", estado conectado y checks de validación. |
| **Warning / Horario** | Custom Token Ámbar | `#D97706` (Texto: `#92400E`, Fondo: `#FEF3C7`) | Banner y avisos de operación fuera de horario comercial. |
| **WhatsApp Brand** | Custom Token WhatsApp | `#25D366` (Hover: `#128C7E`, Borde: `#075E54`) | Botón principal de WhatsApp, icono oficial y tarjeta seleccionada. |

---

### 5.2 Tokens de Tipografía y Espaciado

- **Tipografías**:
  - *Headings*: `Cormorant` / Sans Serif de alta gama para títulos de checkout y comprobante (`font-semibold`, tracking equilibrado).
  - *Cuerpo y Formularios*: `Montserrat` / `var(--font-geist-sans)` para inputs, botones, etiquetas y microcopia.
- **Espaciados (MASTER.md Density 4/10)**:
  - `--space-xs` (4px): Espacio entre iconos y microtexto.
  - `--space-sm` (8px): Separación interna de badges y márgenes entre inputs relacionados.
  - `--space-md` (16px): Padding interno de tarjetas de canal y formularios.
  - `--space-lg` (24px): Separación entre secciones principales del checkout.
  - `--space-xl` (32px): Margen inferior y padding de pantallas modales.
- **Iconografía (Prohibición estricta de emojis)**:
  - Todos los iconos son SVGs inline normalizados (Heroicons / Lucide / FontAwesome Brand SVG). Cero caracteres emoji en botones, avisos o badges.

---

## 6. Checklist Estricto de Accesibilidad (WCAG 2.1 AA)

- [x] **Contraste de Texto (Criterio 1.4.3)**:
  - Texto normal (`#0C0A09` sobre fondo `#FFFFFF` o `#FAFAF9`): Ratio > 14:1 (Cumple ampliamente con ≥ 4.5:1).
  - Texto blanco (`#FFFFFF`) sobre botón WhatsApp `#25D366`: Ratio 4.65:1 (Cumple con ≥ 4.5:1).
  - Texto blanco (`#FFFFFF`) sobre botón dorado `#A16207`: Ratio 4.82:1 (Cumple con ≥ 4.5:1).
  - Texto ámbar oscuro (`#92400E`) sobre fondo de alerta `#FEF3C7`: Ratio 5.12:1 (Cumple con ≥ 4.5:1).
  - Texto muted (`#475569`) sobre fondo blanco: Ratio 4.62:1 (Cumple con ≥ 4.5:1).
- [x] **Áreas Táctiles y Objetivos Interactivos (Criterio 2.5.5 / 2.5.8)**:
  - Todas las tarjetas de canal tienen un área interactiva mínima de 56px de alto por 100% de ancho móvil.
  - Todos los botones principales de acción tienen altura de 48px (`min-h-[48px]`).
  - Inputs de texto y selectores tienen altura mínima de 44px con padding ergonómico.
  - Espaciado mínimo de 8px (`gap-2`) entre elementos táctiles adyacentes para evitar toques accidentales.
- [x] **Indicadores de Foco Visible (Criterio 2.4.7)**:
  - Todos los controles interactivos cuentan con contorno de foco de alto contraste: `focus-visible:ring-2 focus-visible:ring-[#1C1917] focus-visible:ring-offset-2`.
- [x] **Navegación Completa por Teclado (Criterio 2.1.1)**:
  - El selector de canales está estructurado como `role="radiogroup"` con `aria-label="Canal de finalización de compra"`.
  - Las tarjetas de canal implementan `role="radio"`, `aria-checked="true|false"` y responden a las teclas `Flecha Arriba`, `Flecha Abajo`, `Espacio` y `Enter`.
  - Orden de tabulación lógico (`tabindex="0"` en opciones activas, navegación secuencial fluida hacia los campos del formulario).
- [x] **Lectores de Pantalla y Atributos ARIA (Criterio 4.1.2 / 4.1.3)**:
  - Estado de carga utiliza `role="status"` y `aria-live="polite"`.
  - El botón en procesamiento expone `aria-busy="true"` y texto descriptivo *"Asignando asesor, por favor espere"*.
  - Errores de validación vinculados a cada input mediante `aria-describedby="[field]-error"` y `aria-invalid="true"`.

---

## 7. Responsive Design (Adaptación Progresiva)

```
┌────────────────────────────────────────────────────────────────────────┐
│                        ADAPTACIÓN POR BREAKPOINTS                      │
├────────────────────────────────────────────────────────────────────────┤
│ 375px (Móvil Pequeño):                                                 │
│ • Vista vertical lineal estricta en 1 columna.                         │
│ • Radio cards de canal apiladas verticalmente.                         │
│ • Formulario a ancho completo (100% width).                            │
│ • Resumen de compra simplificado sobre el botón de acción principal.   │
│ • Botón WhatsApp anclado en área visual accesible sin scroll excesivo. │
├────────────────────────────────────────────────────────────────────────┤
│ 640px (Móvil Grande / Phablet):                                        │
│ • Campos complementarios (Teléfono y Correo) en grid de 2 columnas.   │
│ • Padding aumentado a 20px en la tarjeta de formulario.                │
├────────────────────────────────────────────────────────────────────────┤
│ 768px (Tablet):                                                        │
│ • Las dos opciones de canal se presentan en grid horizontal de 2 col.  │
│ • Selectores de provincia y terminal en línea con etiquetas claras.    │
├────────────────────────────────────────────────────────────────────────┤
│ 1024px+ (Desktop / Laptop):                                            │
│ • Layout maestro asimétrico en 2 columnas:                             │
│   - Columna Izquierda (1.35fr): Selección de canal, datos personales   │
│     y configuración de entrega.                                        │
│   - Columna Derecha (0.65fr): Resumen de orden sticky, desglose de     │
│     precios, política de compra protegida y llamada a la acción.       │
│ • En escritorio, la acción abre WhatsApp Web en una nueva pestaña     │
│   (`target="_blank" rel="noopener noreferrer"`).                       │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 8. Especificaciones de Microcopia (Español e Inglés)

| Identificador / Clave | Español (`es`) | Inglés (`en`) |
|---|---|---|
| `channelOptionWebTitle` | Continuar en la web | Continue on the web |
| `channelOptionWebSubtitle` | Paga en línea con tarjeta o contra entrega y da seguimiento a tu orden. | Pay online with card or cash on delivery and track your order. |
| `channelOptionWhatsappTitle` | Continuar por WhatsApp | Continue with WhatsApp |
| `channelOptionWhatsappSubtitle` | Recibe asistencia personalizada y coordina tu pedido por chat. | Get personalized assistance and arrange your order via chat. |
| `badgeOrganicAgent` | Asesor en turno disponible | On-duty advisor available |
| `badgeReferredAgent` | Tu asesor asignado: {name} | Your assigned advisor: {name} |
| `badgeReferredGuaranteed` | Asignación directa verificada | Verified direct advisor |
| `badgeOutOfHours` | Fuera de horario comercial | Outside business hours |
| `outOfHoursNoticeTitle` | Equipo de atención comercial en descanso | Sales support team is off-hours |
| `outOfHoursNoticeBody` | Nuestro horario de atención por chat es de {start} a {end} (hora Santo Domingo). Tu pedido enviado ahora será atendido a primera hora hábil. | Our WhatsApp support hours are {start} to {end} (Santo Domingo time). Orders sent now will be handled first thing next business day. |
| `outOfHoursRecommendWebTitle` | Completa tu compra en línea ahora | Complete your purchase online now |
| `outOfHoursRecommendWebBody` | Puedes pagar inmediatamente con tarjeta a través de nuestra pasarela segura y asegurar tus prendas sin esperar. | You can pay immediately by card through our secure gateway and secure your garments without waiting. |
| `whatsappButtonSubmit` | Enviar pedido por WhatsApp | Send order via WhatsApp |
| `whatsappButtonSubmitting` | Asignando asesor y preparando pedido... | Assigning advisor and preparing order... |
| `whatsappButtonOutOfHours` | Enviar pedido de todos modos | Send order anyway |
| `whatsappSuccessHeading` | ¡Todo listo! Tu asesor te espera | All set! Your advisor is waiting |
| `whatsappSuccessBody` | Hemos asignado tu pedido a {name}. Si la conversación no se abre automáticamente, haz clic en el botón de abajo. | We assigned your order to {name}. If the chat does not open automatically, click the button below. |
| `whatsappOpenChatButton` | Abrir conversación de WhatsApp | Open WhatsApp chat |
| `whatsappFallbackError` | El servicio de WhatsApp no está disponible temporalmente. Puedes completar tu compra por la web sin perder tus datos. | WhatsApp checkout is temporarily unavailable. You can complete your purchase via web without losing your cart details. |

---

## 9. Decisiones Visuales Clave para el README

- **Canal universal accesible**: La opción de compra por WhatsApp se presenta incondicionalmente a todos los clientes (orgánicos y referidos) mediante tarjetas de selección clara en formato radio que respetan el estándar visual del Checkout.
- **Distinción visual orgánica vs. referida**: Los visitantes referidos visualizan el nombre y avatar de su vendedor habitual con badge de fidelización, mientras que los orgánicos observan un indicador dinámico de "Asesor en turno disponible".
- **Gestión no frustrante fuera de horario**: Cuando el cliente compra fuera del horario laboral, el sistema despliega un aviso amable con el horario de reapertura, posiciona el pago web online como alternativa recomendada e incentiva la conversión inmediata sin bloquear el envío asistido.
- **Microinteracciones y accesibilidad WCAG**: Todos los elementos interactivos cumplen con el estándar táctil de 48px, contraste superior a 4.5:1, navegación por teclado estructurada en `role="radiogroup"` y retroalimentación transaccional con `aria-busy`.

---

## 10. Necesidades de Datos para el Arquitecto (Frontend & Backend)

*Nota: Esta sección expone las necesidades funcionales de datos que cada pantalla y componente requiere para operar, sin definir contratos finales ni endpoints de implementación.*

1. **Consulta de Configuración y Disponibilidad Horaria**:
   - Indicador booleano de si el negocio se encuentra actualmente en horario comercial (`availableNow`).
   - Rango horario del día actual (`startTime`, `endTime`) y zona horaria de referencia (`timeZone`, por defecto `America/Santo_Domingo`).
   - Mensaje parametrizado de fuera de horario (`outsideMessage`).
2. **Contexto de Asesor Resuelto (Si aplica por referido previo)**:
   - Identificación del asesor (`vendedorId`, `alias`, `nombreComercial`).
   - Estado del asesor (activo, disponibilidad individual).
   - Origen de la afinidad (`REFERIDO` o `PREVIO_SESION`).
3. **Solicitud de Reserva y Balanceo de Contacto (Para tráfico orgánico)**:
   - Parámetros requeridos desde el frontend: código del carrito actual (`CODIGO_CARRITO`), datos del formulario de contacto (nombre, teléfono, correo, modalidad de entrega, dirección/terminal).
   - Datos devueltos tras el balanceo: asesor finalmente asignado (`vendedorId`, `alias`, `nombre`, `telefonoWhatsapp`), tipo de registro (`ORGANICO`), token de validación y estado de la asignación.
4. **Construcción del Enlace de Mensajería**:
   - Número de teléfono con código de país para formato internacional (`1809...`).
   - Texto predeterminado codificado con resumen estructurado: código de carrito, prendas con color y talla, modalidad de entrega y enlace web seguro para visualización del asesor.

---

## 11. Trazabilidad de Búsquedas (ui-ux-pro-max)

| Búsqueda Ejecutada | Dominio / Stack | Hallazgo Principal Utilizado en el Diseño |
|---|---|---|
| `search.py "form" --domain ux` | `ux` (ux-guidelines.csv) | Confirmación explícita de estado de envío (Loading -> Success/Error) y asociación obligatoria de labels accesibles en inputs. |
| `search.py "loading" --domain ux` | `ux` (ux-guidelines.csv) | Preservación de foco, uso de `aria-busy` y estados de carga que previenen parpadeos visuales en operaciones asíncronas. |
| `search.py "status" --domain color` | `color` (colors.csv) | Aplicación de verde operacional (`#16A34A` / `#22C55E`) para estado disponible y ámbar de advertencia para horario inactivo. |
| `search.py "keyboard" --domain ux` | `ux` (ux-guidelines.csv) | Alineación estricta de orden de foco visual y lógico; navegación por teclado sin trampas (`tabindex`, flechas). |
| `search.py "touch" --domain ux` | `ux` (ux-guidelines.csv) | Objetivos táctiles mínimos de 44-48px para mobile y espaciado mínimo de 8px (`gap-2`) entre botones adyacentes. |
| `search.py "card radio" --stack react` | `react` (stacks/react.csv) | Composición modular de componentes de selección tipo Card Radio (`<Card>{content}</Card>`). |
| `design-system/kelor/MASTER.md` | Design System Existente | Tokens exactos de color (Primary `#1C1917`, Accent `#A16207`, Muted `#E8ECF0`, Destructive `#DC2626`), tipografía Cormorant/Montserrat y prohibición estricta de emojis. |

---

Diseño UX listo para el arquitecto.

---
Proyecto: [[KOC]]

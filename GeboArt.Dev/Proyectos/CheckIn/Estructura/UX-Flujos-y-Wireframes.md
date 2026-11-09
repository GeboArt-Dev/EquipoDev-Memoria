---
tipo: especificacion-ux
proyecto: "CheckIn"
etapa_respira: "Estructura"
estado: "completado"
fecha: "2026-11-08"
autor: "Diseñador UX/UI - TÊTE 360"
benchmark: "Agendrix (Modern Corporate Utility & Swiss Minimalism)"
accesibilidad: "WCAG 2.1 AA / WCAG 2.2 AA"
tags: ["CheckIn", "estructura", "ux-flows", "wireframes", "onboarding-ocr", "colaboradores", "expediente-rrhh", "kiosk-otp"]
---

# Arquitectura de Flujos UX, Wireframes y Sistema de Estados — CheckIn

## 1. Resumen Ejecutivo y Filosofía de Diseño

CheckIn evoluciona su interfaz hacia un estándar de clase mundial que supera a referentes como **Agendrix**, integrando las particularidades legales y operativas de la República Dominicana (Cédula de Identidad y Electoral con formato `000-0000000-0`, Ley 172-13 sobre Protección de Datos Personales, y fuerza laboral con preferencia por WhatsApp/SMS sobre correo electrónico) `[Seguro]`.

### Principios Rectores de UX/UI
1. **Fricción Cero en Móvil (Mobile-First 360)**: El colaborador completa su registro en menos de 3.5 minutos desde un enlace efímero, sin instalar apps nativas ni teclear datos ya presentes en su cédula física.
2. **Claridad y Confianza Visual (Swiss Minimalism & Modern Utility)**: Tipografía Hanken Grotesk con cifras en `tabular-nums`, paleta sobria con contraste estricto (WCAG AA ≥ 4.5:1), ausencia de ornamentos superfluos y jerarquía de información orientada a la acción.
3. **Feedback Continuo y Guiado Asistido**: La cámara no es una caja negra; comunica en tiempo real luz, encuadre, estabilidad y progreso del OCR con microinteracciones sutiles.
4. **Resiliencia Operativa y Fallback Humano**: Cuando la cédula física presente desgaste o reflejos, el sistema no bloquea el proceso: asiste con corrección en un toque y permite captura manual o carga de archivos.

---

## 2. Mapa Global de Flujos e Interacciones

```mermaid
flowchart TD
    subgraph Flujo_A ["Flujo A: Auto-Onboarding Colaborador"]
        A1["1. Enlace Mágico WhatsApp/SMS"] --> A2["2. Bienvenida e Instrucciones"]
        A2 --> A3["3. Escaneo Cédula Frontal"]
        A3 --> A4["4. Escaneo Cédula Reverso"]
        A4 --> A5["5. Validación Asistida OCR"]
        A5 --> A6["6. Selfie Facial + Ley 172-13"]
        A6 --> A7["7. PIN Personal & Éxito"]
    end

    subgraph Flujo_B ["Flujo B: Módulo Colaboradores"]
        B1["/admin/colaboradores"] --> B2["Filtros & Búsqueda Instantánea"]
        B1 --> B3["+ Nuevo Colaborador (Modal Invitar)"]
        B1 --> B4["Click en Fila / Tarjeta"]
    end

    subgraph Flujo_C ["Flujo C: Expediente Digital RRHH"]
        B4 --> C1["Drawer Lateral / Expediente"]
        C1 --> C2["Tab 1: Perfil General"]
        C1 --> C3["Tab 2: Documentos Cédula Visor"]
        C1 --> C4["Tab 3: Historial Biometría"]
        C1 --> C5["Tab 4: Dispositivos & Revocación"]
    end

    subgraph Flujo_D ["Flujo D: Enrolamiento Quiosco"]
        D1["Tablet: /kiosk/enrolar"] --> D2["Solicitud / Envío de OTP"]
        D2 --> D3["Ingreso 6 Dígitos OTP"]
        D3 --> D4["Fingerprinting & Vinculación"]
        D4 --> D5["Terminal Activa /kiosk"]
    end

    A7 -.->|Actualiza Estado a ACTIVO| B1
    D5 -.->|Registra Terminal en Inventario| C5
```

---

## 3. Especificación Detallada de Flujos y Wireframes ASCII

---

### Flujo A: Auto-Onboarding Guiado del Colaborador (Mobile-First Web)

**URL**: `https://checkin.geboart.dev/onboarding/[token]`  
**Contexto**: El colaborador pulsa el enlace recibido por WhatsApp o SMS. Se ejecuta en el navegador nativo del móvil (Safari / Chrome) con diseño responsive adaptado a 360px - 430px de ancho.

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA A.1: BIENVENIDA E INSTRUCCIONES                                          │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [Logo CheckIn]        🇩🇴 Seguridad Ley  │   Topbar sobria: 56px             │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ¡Hola, Carlos! 👋                                                              │
│   Bienvenido a Grupo Ramos                                                       │
│   Vamos a completar tu registro oficial en 3 pasos rápidos.                      │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ ⏱️ Tiempo estimado: ~3 minutos           │   Card informativa                │
│   │ 📶 Solo necesitas buena luz e internet    │   bg-surface-muted, p-4           │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   PASOS A COMPLETAR:                                                             │
│                                                                                  │
│   ┌───┐                                                                          │
│   │ 1 │  Cédula de Identidad                                                     │
│   └───┘  Foto frontal y reverso con buena iluminación.                           │
│                                                                                  │
│   ┌───┐                                                                          │
│   │ 2 │  Confirmación de Datos                                                   │
│   └───┘  Verificación rápida de tu nombre y datos básicos.                       │
│                                                                                  │
│   ┌───┐                                                                          │
│   │ 3 │  Foto de Seguridad y PIN                                                 │
│   └───┘  Selfie para validar tu asistencia y tu PIN de 4 dígitos.                │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ 🔒 Tus datos están protegidos por la     │   Nota legal resumida             │
│   │    Ley 172-13 de República Dominicana.   │   text-xs text-muted              │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │        [ COMENZAR REGISTRO ➔ ]           │   Botón Primario Brand            │
│   └──────────────────────────────────────────┘   h-12 (48px) w-full rounded-md   │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

#### Notas UX Pantalla A.1:
- **Jerarquía**: Encabezado claro con nombre del colaborador y nombre de la empresa empleadora para generar confianza inmediata.
- **Microinteracción**: El botón `Comenzar Registro` activa la solicitud anticipada de permiso de cámara con un diálogo educativo previo para minimizar rechazos en iOS/Android.

---

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA A.2: ESCANEO DE CÉDULA - CARA FRONTAL                                    │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [✕ Cancelar]     Paso 1 de 3     [💡]   │   Topbar: Salir, paso, ayuda flash│
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Escanea el frente de tu Cédula                                                 │
│   Coloca el documento dentro del marco guía                                      │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │   [🟢 Iluminación óptima · Mantén quieto]│   Chip de feedback dinámico       │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ ┌──────────────────────────────────────┐ │                                   │
│   │ │ ┌───┐                          ┌───┐ │ │   Guía SVG con ratio ID-1         │
│   │ │ │   │                          │   │ │ │   Esquinas redondeadas            │
│   │ │ └───┘                          └───┘ │ │   Grosor 2px, brand/success       │
│   │ │                                      │ │                                   │
│   │ │       [ FOTO ]      REPÚBLICA DOM.   │ │   Overlay semitransparente        │
│   │ │       ┌──────┐      CEDULA IDENTIDAD │ │   exterior                        │
│   │ │       │ (•)  │      001-0000000-0    │ │                                   │
│   │ │       └──────┘      NOMBRE APELLIDO  │ │                                   │
│   │ │                                      │ │                                   │
│   │ │ ┌───┐                          ┌───┐ │ │                                   │
│   │ │ │   │                          │   │ │ │                                   │
│   │ │ └───┘                          └───┘ │ │                                   │
│   │ └──────────────────────────────────────┘ │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Evita reflejos de luz y sombras sobre el texto.                                │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │                  ( ⚪ )                  │   Botón Obturador manual (64px)   │
│   │                 Capturar                 │   Auto-disparo si estable 1.5s    │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   [ 📁 ¿No funciona tu cámara? Subir imagen ]     Fallback accesible             │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

#### Notas UX Pantalla A.2:
- **Detección Dinámica de Luz y Encuadre**: Mediante `requestAnimationFrame` y muestreo de histograma en Canvas (luma promedio):
  - Luma < 40: `[🟡 Muy oscuro · Busca más luz]`.
  - Desviación de brillo > 220 en área central: `[🟡 Reflejo detectado · Inclina levemente]`.
  - Estabilidad y bordes detectados: `[🟢 Perfecto · Capturando...]` (borde SVG se ilumina en `--color-success`).
- **Respaldo Accesible**: Si la cámara es denegada, se ofrece inmediatamente el selector de archivo nativo del SO (`<input type="file" accept="image/*" capture="environment">`).

---

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA A.3: ESCANEO DE CÉDULA - REVERSO                                         │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [← Frente OK]    Paso 1 de 3     [💡]   │   Regresar al frente si fue borroso│
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Gira tu Cédula y escanea el Reverso                                            │
│   Necesitamos el código de barras y datos posteriores                            │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ ┌──────────────────────────────────────┐ │                                   │
│   │ │ ┌───┐                          ┌───┐ │ │   Guía SVG con destaque en la     │
│   │ │ │   │                          │   │ │ │   zona inferior del código        │
│   │ │ └───┘                          └───┘ │ │                                   │
│   │ │   LUGAR DE NACIMIENTO: DISTRITO NAC. │ │                                   │
│   │ │   ESTADO CIVIL: SOLTERO  SANGRE: O+  │ │                                   │
│   │ │                                      │ │                                   │
│   │ │   ║▌║█║▌│║▌║▌█║ 00100000000 ║▌║▌     │ │                                   │
│   │ │   ┌──────────────────────────────┐   │ │                                   │
│   │ │   │   Zona Código de Barras      │   │ │                                   │
│   │ │   └──────────────────────────────┘   │ │                                   │
│   │ │ ┌───┐                          ┌───┐ │ │                                   │
│   │ │ │   │                          │   │ │ │                                   │
│   │ │ └───┘                          └───┘ │ │                                   │
│   │ └──────────────────────────────────────┘ │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │                  ( ⚪ )                  │   Obturador con microvibración    │
│   │                 Capturar                 │   háptica al completar            │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

---

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA A.4: VALIDACIÓN ASISTIDA DE DATOS EXTRAÍDOS POR OCR                      │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [← Repetir fotos]        Paso 2 de 3    │   Navegación clara                │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Revisa y confirma tus datos                                                    │
│   Hemos extraído la información de tu cédula. Si notas algún error,              │
│   puedes corregirlo tocando el campo.                                            │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ Miniatura Cédula:  [Frontal]  [Reverso]  │   Miniaturas inspeccionables con  │
│   │                    (Ver foto completa ↗) │   un toque                        │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   NÚMERO DE CÉDULA *                                                             │
│   ┌──────────────────────────────────────────┐                                   │
│   │ 001-1845923-4                🟢 Validada │   Máscara automática              │
│   └──────────────────────────────────────────┘   Módulo 10 correcto              │
│                                                                                  │
│   NOMBRES *                                                                      │
│   ┌──────────────────────────────────────────┐                                   │
│   │ Carlos Manuel                 🟢 99%     │   Input text editable             │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   APELLIDOS *                                                                    │
│   ┌──────────────────────────────────────────┐                                   │
│   │ Rosario Santana               🟢 98%     │   Input text editable             │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   FECHA DE NACIMIENTO *                                                          │
│   ┌──────────────────────────────────────────┐                                   │
│   │ 14/05/1992                  📅           │   tabular-nums DD/MM/AAAA         │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   SEXO                      NACIONALIDAD                                         │
│   ┌────────────────────┐   ┌─────────────────┐                                   │
│   │ Masculino        ▾ │   │ Dominicana    ▾ │   Selectores nativos              │
│   └────────────────────┘   └─────────────────┘                                   │
│                                                                                  │
│   TELÉFONO MÓVIL (WHATSAPP) *                                                    │
│   ┌──────────────────────────────────────────┐                                   │
│   │ (809) 555-0192                           │   Prefill del token o editable    │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │        [ CONFIRMAR Y CONTINUAR ➔ ]       │   Botón Primario Brand            │
│   └──────────────────────────────────────────┘   h-12 w-full                     │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

#### Notas UX Pantalla A.4:
- **Validación Sintáctica Inmediata**: La cédula se formatea con máscara reactiva `###-#######-#`. Si el dígito verificador Módulo 10 no coincide, el borde cambia a `--color-warning` con el mensaje: *"Verifica el último dígito de tu cédula"*.
- **Confidence Chips**: Campos con certeza OCR < 85% muestran un indicador sutil `[🟡 Revisa este dato]` para que el usuario preste atención sin alarmarse.

---

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA A.5: SELFIE FACIAL Y CONSENTIMIENTO LEY 172-13                           │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [← Volver]               Paso 3 de 3    │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Foto de Perfil y Verificación                                                  │
│   Servirá para identificarte en el quiosco de asistencia.                        │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │               . - ~ ~ ~ - .              │   Guía Ovalada SVG (Rostro)       │
│   │           .-'               '-.          │   Proporción áurea                │
│   │          /     (•)     (•)     \         │   Borde dinámico verde            │
│   │         |           │           |        │                                   │
│   │         |         \___/         |        │                                   │
│   │          \                     /         │                                   │
│   │           '-.               .-'          │                                   │
│   │               ' - ~ ~ ~ - '              │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [🟢 Rostro centrado · Mira a la cámara] │   Feedback de posición            │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │                  ( 📸 )                  │   Disparo / Captura               │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ────────────────────────────────────────────                                   │
│   CONSENTIMIENTO INFORMADO BIOMÉTRICO (LEY 172-13)                               │
│                                                                                  │
│   [☑] Autorizo de manera libre, previa e informada a GRUPO RAMOS y a CheckIn      │
│       el tratamiento de mi fotografía y vector biométrico exclusivamente         │
│       para el registro de asistencia laboral, conforme a la Ley 172-13 de        │
│       República Dominicana. Mis datos están cifrados y no serán cedidos          │
│       a terceros. [Leer términos completos ↗]                                    │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │        [ GUARDAR Y CREAR MI PIN ➔ ]      │   Habilitado solo al marcar check │
│   └──────────────────────────────────────────┘   y tener selfie válida           │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

#### Notas UX Pantalla A.5:
- **Cumplimiento Legal Dominicana**: El checkbox no viene pre-marcado (consentimiento explícito positivo según Art. 5 Ley 172-13). El modal secundario muestra las políticas de retención, cifrado AES-256-GCM y derecho de supresión.
- **Optimización de Imagen**: La foto se comprime localmente a WebP 800×800px (< 150 KB) antes de subir a Supabase Storage privado.

---

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA A.6: CREACIÓN DE PIN Y CONFIRMACIÓN DE ÉXITO                             │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌────────────────────────────────────────────────────────┐                     │
│   │                   CREA TU PIN DE ASISTENCIA            │                     │
│   │  Ingresa un código de 4 dígitos para marcar en quiosco │                     │
│   │                                                        │                     │
│   │                      ●   ●   ●   ○                     │ 4 círculos PIN      │
│   │                                                        │                     │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │                     │
│   │               │  1  │   │  2  │   │  3  │              │ Teclado numérico    │
│   │               └─────┘   └─────┘   └─────┘              │ grande (≥ 56px)     │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │ Alto contraste      │
│   │               │  4  │   │  5  │   │  6  │              │                     │
│   │               └─────┘   └─────┘   └─────┘              │                     │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │                     │
│   │               │  7  │   │  8  │   │  9  │              │                     │
│   │               └─────┘   └─────┘   └─────┘              │                     │
│   │                         ┌─────┐   ┌─────┐              │                     │
│   │                         │  0  │   │  ⌫  │              │                     │
│   │                         └─────┘   └─────┘              │                     │
│   └────────────────────────────────────────────────────────┘                     │
│                                                                                  │
│   ════════════════════════════════════════════════════════════════════════════    │
│   ESTADO DE ÉXITO (TRAS CONFIRMAR PIN):                                          │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │                  ( 🟢 )                  │   Ícono de check animado          │
│   │          ¡Todo listo, Carlos!            │   text-2xl font-extrabold         │
│   │    Tu registro fue completado con éxito  │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ RESUMEN DE TU CUENTA                     │   Tarjeta de confirmación         │
│   │                                          │                                   │
│   │ Nombre: Carlos Manuel Rosario Santana    │                                   │
│   │ Cédula: 001-1845923-4                    │                                   │
│   │ Empresa: Grupo Ramos (Sucursal Churchill)│                                   │
│   │ Estado: Activo para marcar               │   Badge verde: Activo             │
│   │ Biometría: Facial + PIN configurado      │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Ya puedes marcar tu entrada en la tablet de tu sucursal o desde tu móvil.      │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │       [ DESCARGAR COMPROBANTE PDF ]      │   Botón Secundario                │
│   └──────────────────────────────────────────┘                                   │
│   ┌──────────────────────────────────────────┐                                   │
│   │           [ FINALIZAR Y SALIR ]          │   Botón Primario Brand            │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

---

### Flujo B: Rediseño del Módulo 'Colaboradores' (`/admin/colaboradores`)

**Benchmark**: Inspirado en la densidad limpia, usabilidad y escaneabilidad de **Agendrix**.  
**Dispositivos**: Desktop (≥ 1024px con Sidebar de 240px) y Mobile (< 1024px con Bottom Navigation).

```
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ VISTA ESCRITORIO (≥ 1024px): /admin/colaboradores                                                                      │
├─────────────────┬──────────────────────────────────────────────────────────────────────────────────────────────────────┤
│ SIDEBAR (240px) │ TOPBAR: Grupo Ramos › Colaboradores               [🔔 0]  [☀️ Tema]  [ Carlos Admin (Avatar) ▾]       │
├─────────────────┼──────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                 │                                                                                                      │
│  📊 Dashboard   │  Colaboradores                                                       [📥 Exportar]  [+ Nuevo Colab.] │
│  👥 Colaborad.  │  Gestiona el personal, invitaciones y expedientes digitales          (Secundario)   (Brand Primario) │
│  ⏰ Turnos      │                                                                                                      │
│  📅 Asistencia  │  ┌────────────────────────────────────────────────────────────────────────────────────────────────┐  │
│  💰 Nómina      │  │ [ 34 Activos ]   [ 2 Invitados ]   [ 1 Inactivo ]   [ Total: 37 ]                             │  │
│  🏢 Sucursales  │  └────────────────────────────────────────────────────────────────────────────────────────────────┘  │
│  📱 Dispositivos│                                                                                                      │
│  ⚙️ Ajustes     │  BARRA DE FILTROS Y BÚSQUEDA RÁPIDA:                                                                 │
│                 │  ┌─────────────────────────────────┐ ┌───────────────┐ ┌───────────────┐ ┌───────────┐ ┌─────────┐   │
│                 │  │ 🔍 Buscar por nombre o cédula...│ │ Sucursal: Tod▾│ │ Cargo: Todos▾ │ │ Estado: T▾│ │ ⊞ ≡     │   │
│                 │  └─────────────────────────────────┘ └───────────────┘ └───────────────┘ └───────────┘ └─────────┘   │
│                 │                                                                                                      │
│                 │  TABLA DE COLABORADORES:                                                                             │
│                 │  ┌────────────────────────────────────────────────────────────────────────────────────────────────┐  │
│                 │  │ [ ] COLABORADOR             CÉDULA         CARGO         SUCURSAL     ÚLTIMO MARC.  ESTADO ACCIONES│  │
│                 │  ├────────────────────────────────────────────────────────────────────────────────────────────────┤  │
│                 │  │ [ ] (Foto) Carlos Rosario   001-1845923-4  Cajero Líder  Churchill    Hoy 08:02 AM  🟢Activo [ ··· ]│  │
│                 │  │     carlos@ramos.com.do                                                                        │  │
│                 │  │ [ ] (Foto) Ana Mercedes     402-9912831-2  Supervisora   Piantini     Hoy 07:55 AM  🟢Activo [ ··· ]│  │
│                 │  │     ana.m@ramos.com.do                                                                         │  │
│                 │  │ [ ] (Init) Jorge Almonte    001-5523194-0  Reponedor     Churchill    Pendiente     🟡Invit. [ ··· ]│  │
│                 │  │     Inv. WhatsApp enviada hace 2h · Expira en 46h                                              │  │
│                 │  │ [ ] (Foto) Luisa Taveras    002-4410982-1  Seguridad     Santiago     02/11/2026    ⚪Inact. [ ··· ]│  │
│                 │  │     Baja temporal solicitada                                                                   │  │
│                 │  └────────────────────────────────────────────────────────────────────────────────────────────────┘  │
│                 │  Paginación: Mostrando 1-4 de 37 colaboradores           [← Anterior]  Página 1 de 10  [Siguiente →]  │
│                 │                                                                                                      │
└─────────────────┴──────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

#### Modal de Acción Rápida: "+ Nuevo Colaborador"
Al pulsar `+ Nuevo Colaborador`, se abre un modal accesible (`<dialog>` con foco atrapado y backdrop oscuro):
1. **Pestaña 1: Invitación Mágica Digital (Recomendada)**:
   - Campos: Nombres y Apellidos, Teléfono Móvil (WhatsApp preferente), Correo (opcional), Sucursal, Cargo.
   - Botón: `[ 🚀 Enviar Invitación WhatsApp / SMS ]`.
   - Genera token `EmployeeInvitation` de 48h con pre-llenado en un solo paso.
2. **Pestaña 2: Alta Manual de RRHH (Tradicional)**:
   - Para casos sin smartphone donde el oficial de RRHH toma la foto con la webcam de oficina y asigna PIN inicial.

---

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ VISTA MÓVIL (< 640px): /admin/colaboradores (Tarjetas Condensadas)               │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ [≡] CheckIn Admin      [🔍]  [+ Invitar] │   Topbar compacta (56px)          │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Colaboradores (37)                                                             │
│   34 activos · 2 invitados · 1 inactivo                                          │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ 🔍 Buscar por nombre o cédula...         │   Barra de búsqueda accesible     │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   TARJETA 1 (COLABORADOR ACTIVO):                                                │
│   ┌──────────────────────────────────────────┐                                   │
│   │ ┌──────┐  Carlos Manuel Rosario          │   Avatar con foto real            │
│   │ │ (•)  │  Cajero Líder · Churchill       │   Badge verde en esquina          │
│   │ └──────┘  Cédula: 001-1845923-4          │                                   │
│   │                                          │                                   │
│   │  Último marcaje: Hoy 08:02 AM (Churchill)│   Detalle operativo               │
│   │  Estado: 🟢 Activo                       │                                   │
│   │                                          │                                   │
│   │  [ Ver Expediente ]           [ ··· Más] │   Acciones directas táctiles      │
│   └──────────────────────────────────────────┘   ≥ 44px de alto                  │
│                                                                                  │
│   TARJETA 2 (INVITACIÓN PENDIENTE):                                              │
│   ┌──────────────────────────────────────────┐                                   │
│   │ ┌──────┐  Jorge Almonte                  │   Avatar con iniciales            │
│   │ │ [JA] │  Reponedor · Churchill          │   Badge amarillo                  │
│   │ └──────┘  Invitación WhatsApp            │                                   │
│   │                                          │                                   │
│   │  Estado: 🟡 Invitado (Expira en 46h)     │                                   │
│   │                                          │                                   │
│   │  [ Reenviar WhatsApp ]        [ Cancelar]│                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  📊 Inicio  ·  👥 Colabs  ·  ⏰ Turnos  · ≡│  Bottom Nav fija (56px)          │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

---

### Flujo C: Drawer / Vista de Expediente Digital de RRHH

**Patrón**: Sheet modal deslizable lateralmente desde la derecha en Desktop (ancho `560px`), y pantalla completa con cabecera fija en Móvil. Se abre al hacer click en cualquier fila o pulsar "Ver Expediente".

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ DRAWER DE EXPEDIENTE DIGITAL (560px Desktop / Fullscreen Mobile)                 │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────────────────────────────────────┐   │
│   │  EXPEDIENTE DE COLABORADOR                           [✕ Cerrar (Esc)]    │   │
│   └──────────────────────────────────────────────────────────────────────────┘   │
│                                                                                  │
│   CABECERA DE IDENTIDAD:                                                         │
│   ┌──────────────────────────────────────────────────────────────────────────┐   │
│   │ ┌──────────┐  Carlos Manuel Rosario Santana                              │   │
│   │ │          │  Cédula: 001-1845923-4                                      │   │
│   │ │  (FOTO   │  Cargo: Cajero Líder | Sucursal: Churchill                  │   │
│   │ │  SELFIE) │  Estatus: 🟢 Activo  ·  Enrolado: 08/11/2026               │   │
│   │ │          │  Biometría: 🛡️ Vector Facial AES-256-GCM Activo            │   │
│   │ └──────────┘                                                             │   │
│   └──────────────────────────────────────────────────────────────────────────┘   │
│                                                                                  │
│   PESTAÑAS DEL EXPEDIENTE (Tabs con role="tablist"):                             │
│   ┌──────────────────────────────────────────────────────────────────────────┐   │
│   │ [ PERFIL ]   [ DOCUMENTOS (2) ]   [ HISTORIAL & BIO ]   [ DISPOSITIVOS ] │   │
│   └──────────────────────────────────────────────────────────────────────────┘   │
│                                                                                  │
│   CONTENIDO SEGÚN PESTAÑA ACTIVA:                                                │
│                                                                                  │
│   ── [SI PESTAÑA ACTIVA: DOCUMENTOS] ────────────────────────────────────────    │
│   DOCUMENTO NACIONAL DE IDENTIDAD (CÉDULA DOMINICANA)                            │
│   Estado de Validación: 🟢 Verificado por OCR (08/11/2026 10:14 AM)              │
│                                                                                  │
│   ┌─────────────────────────────────┐   ┌─────────────────────────────────┐      │
│   │  FRENTE DE CÉDULA               │   │  REVERSO DE CÉDULA              │      │
│   │  ┌───────────────────────────┐  │   │  ┌───────────────────────────┐  │      │
│   │  │ [Miniatura Frontal HD]    │  │   │  │ [Miniatura Reverso HD]    │  │      │
│   │  │                           │  │   │  │                           │  │      │
│   │  │ (🔒 Signed URL TTL 15m)   │  │   │  │ (🔒 Signed URL TTL 15m)   │  │      │
│   │  └───────────────────────────┘  │   │  └───────────────────────────┘  │      │
│   │  [ 🔍 Ampliar con Visor ]       │   │  [ 🔍 Ampliar con Visor ]       │      │
│   └─────────────────────────────────┘   └─────────────────────────────────┘      │
│                                                                                  │
│   DATOS DE LA VALIDACIÓN OCR:                                                    │
│   - Coincidencia Facial Cédula vs Selfie: 98.4% (Aprobado)                       │
│   - Hash de integridad de archivo: sha256:e3b0c44298fc1...                       │
│   - Descarga autorizada: Solo administradores con rol `COMPANY_ADMIN` / `HR`.    │
│                                                                                  │
│   ── [SI PESTAÑA ACTIVA: DISPOSITIVOS] ──────────────────────────────────────    │
│   DISPOSITIVOS AUTORIZADOS PARA MARCAJE BYOD:                                    │
│   ┌──────────────────────────────────────────────────────────────────────────┐   │
│   │ 📱 iPhone 13 (Safari 17.4) - Personal BYOD                              │   │
│   │    Fingerprint: fp_a8f93bc2 · Vinculado: 08/11/2026                      │   │
│   │    Último marcaje: Hoy 08:02 AM (Sucursal Churchill)                     │   │
│   │    Estado: 🟢 Activo                             [ Desvincular Dispos. ] │   │
│   └──────────────────────────────────────────────────────────────────────────┘   │
│                                                                                  │
│   PIE DEL DRAWER:                                                                │
│   ┌──────────────────────────────────────────────────────────────────────────┐   │
│   │ [ 📄 Descargar Expediente PDF ]            [ ⚙️ Gestionar Credenciales ] │   │
│   └──────────────────────────────────────────────────────────────────────────┘   │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

---

### Flujo D: Enrolamiento Seguro de Dispositivo Kiosco por Código OTP

**Contexto**: El instalador o encargado de sucursal coloca una tablet en la pared y entra a `https://checkin.geboart.dev/kiosk/enrolar`.  
**Objetivo de Seguridad**: No escribir contraseñas corporativas ni API keys en la tablet táctil de uso público. En su lugar, se usa un **código numérico OTP de 6 dígitos** enviado al correo corporativo autorizado de la empresa/sucursal con TTL de 10 minutos.

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA D.1: ACTIVACIÓN DE TERMINAL QUIOSCO                                     │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ [Logo CheckIn]       Modo Terminal Kiosk │   Topbar de quiosco               │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Activación de Nueva Terminal de Sucursal                                       │
│   Para autorizar esta tablet como quiosco de asistencia,                         │
│   ingresa el código de 6 dígitos enviado al correo corporativo.                  │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ Sucursal: [ Sucursal Churchill - Mostrador Principal ▾ ]                    │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │ Correo autorizado: admin***@ramos.com.do │   Enmascarado por seguridad       │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │    [ ENVIAR CÓDIGO DE ACTIVACIÓN ✉️ ]     │   Botón Primario Brand            │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   ¿Prefieres emparejar con la cámara?                                            │
│   [ 📷 Escanear Código QR desde el móvil del Gerente ]                           │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA D.2: INGRESO DE OTP NUMÉRICO (TABLET QUIOSCO)                           │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │  [← Cambiar correo / sucursal]           │                                   │
│   └──────────────────────────────────────────┘                                   │
│                                                                                  │
│   Introduce el código de activación                                              │
│   Enviado a admin***@ramos.com.do · Expira en 09:45                              │
│                                                                                  │
│   ┌────────────────────────────────────────────────────────┐                     │
│   │                                                        │                     │
│   │    ┌───┐    ┌───┐    ┌───┐      ┌───┐    ┌───┐    ┌───┐    │  6 Casillas OTP     │
│   │    │ 8 │    │ 4 │    │ 2 │   -  │ 1 │    │ 9 │    │ 5 │    │  Grandes (≥ 60px)   │
│   │    └───┘    └───┘    └───┘      └───┘    └───┘    └───┘    │  tabular-nums       │
│   │                                                        │                     │
│   └────────────────────────────────────────────────────────┘                     │
│                                                                                  │
│   ┌──────────────────────────────────────────┐                                   │
│   │   [🟢 Validando terminal y huella...]     │   Feedback de validación         │
│   └──────────────────────────────────────────┘   atómica y fingerprinting        │
│                                                                                  │
│   ¿No recibiste el correo? [ Reenviar código (espera 45s) ]                      │
│                                                                                  │
│   TECLADO NUMÉRICO EN PANTALLA TÁCTIL (KIOSK):                                   │
│   ┌────────────────────────────────────────────────────────┐                     │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │                     │
│   │               │  1  │   │  2  │   │  3  │              │ Teclas táctiles     │
│   │               └─────┘   └─────┘   └─────┘              │ 72 × 64 px          │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │ Borde contrastado   │
│   │               │  4  │   │  5  │   │  6  │              │ Sonido sutil click  │
│   │               └─────┘   └─────┘   └─────┘              │                     │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │                     │
│   │               │  7  │   │  8  │   │  9  │              │                     │
│   │               └─────┘   └─────┘   └─────┘              │                     │
│   │               ┌─────┐   ┌─────┐   ┌─────┐              │                     │
│   │               │  C  │   │  0  │   │  ⌫  │              │                     │
│   │               └─────┘   └─────┘   └─────┘              │                     │
│   └────────────────────────────────────────────────────────┘                     │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PANTALLA D.3: TERMINAL ACTIVADA CON ÉXITO Y MODO MARCAJE LISTO                    │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│   ┌────────────────────────────────────────────────────────┐                     │
│   │                  ( 🟢 TERMINAL ACTIVA )                 │                     │
│   │               Sucursal Churchill · Quiosco 01          │                     │
│   │          ID de Dispositivo: dev_kiosk_9921ba           │                     │
│   └────────────────────────────────────────────────────────┘                     │
│                                                                                  │
│   Esta tablet ha quedado emparejada de forma segura.                             │
│   Las credenciales administrativas están bloqueadas.                             │
│                                                                                  │
│   [ ENTRAR AL MODO DE MARCAJE CONTINUO ➔ ]                                       │
│   (Transición automática en 5 segundos...)                                       │
│                                                                                  │
└──────────────────────────────────────────────────────────────────────────────────┘
```

---

## 4. Matriz de Estados de Componentes Críticos

Cada componente interactivo de los flujos anteriores debe contemplar y gestionar de forma determinista los 6 estados del ciclo de vida UX:

| Componente | `Initial` (Reposo) | `Loading` (Cargando) | `Capture-Success` (Éxito Parcial) | `OCR-Correction` (Asistencia) | `Error-Fallback` (Fallo) | `Complete` (Fin) |
|---|---|---|---|---|---|---|
| **Cámara y Guía de Cédula** | Stream de video activo, guía SVG en `--color-brand`, chip *"Centra la cédula"*. | Obturador bloqueado, spinner en botón, marco pulsando suavemente. | Borde verde `--color-success`, vibración háptica corta, miniatura congelada. | N/A (Pasa a formulario). | *"Cámara bloqueada o sin luz"*. Botón para subir archivo desde galería. | Transición fluida hacia el reverso o confirmación. |
| **Formulario de Cédula OCR** | Campos vacíos o en espera del análisis OCR. | Skeletons con shimmer en campos de texto, spinner de progreso. | Campos pre-llenados, chip verde `[🟢 Validada]` en Cédula. | Resaltado amarillo `[🟡 Revisa este dato]`, foco en campo ambiguo, teclado contextual abierto. | *"No pudimos leer la cédula"*. Campos editables manualmente en blanco. | Todos los campos requeridos válidos, botón *"Continuar"* activo. |
| **Selfie Biométrico** | Guía ovalada centrada, video frontal, chip *"Mira al centro"*. | Detección facial analizando encuadre y estabilidad (0.8s). | Checkmark verde sobre óvalo, foto capturada congelada en preview. | *"Acércate más"* o *"Inclina menos la cabeza"*. Guía cambia a amarillo. | *"No se detectó rostro nítido"*. Botón *"Reintentar foto"*. | Foto validada, vector generado, listo para checkbox Ley 172-13. |
| **Teclado OTP / PIN** | 4 ó 6 casillas vacías con cursor titilante en la primera posición. | Casillas deshabilitadas, spinner centrado, `aria-busy="true"`. | N/A (Validación atómica). | Si PIN de confirmación no coincide: borde rojo y vibración shake (150ms). | *"Código incorrecto o expirado"*. Opción *"Reenviar código"*. | Animación de éxito verde, persistencia de cookie segura. |
| **Tabla / Lista de Colaboradores** | Lista limpia con avatares, chips de estado y acciones rápidas. | Skeleton loader en 5 filas simulando avatares y textos. | N/A | Resaltado de cambios tras edición en drawer. | EmptyState ilustrado: *"No se encontraron colaboradores con este filtro"*. | Datos cargados y paginación actualizada. |
| **Drawer de Expediente** | Cerrado / oculto fuera de pantalla (`translate-x-full`). | Spinner en visor de documentos mientras firma Supabase URL. | Documento renderizado en alta resolución con zoom activo. | N/A | *"Error al cargar documento. Token expirado"*. Botón *"Reintentar"*. | Drawer visible con foco accesible atrapado en su interior. |

---

## 5. Especificaciones de Tokens y Estilos de Interfaz (Design Tokens)

Se emplean de forma estricta los tokens existentes del Design System Master (`MASTER.md`):

```css
/* Paleta Semántica CheckIn */
--bg: #F7F7FA;              /* Fondo de pantalla en Claro */
--surface: #FFFFFF;         /* Tarjetas, modales, campos */
--surface-muted: #EEF0F4;   /* Encabezados, fondos neutros */
--fg: #16181D;              /* Texto principal */
--muted: #5B6070;           /* Texto secundario y etiquetas */
--border: #E3E5EB;          /* Bordes de tarjetas y divisores */
--input: #7D8294;           /* Bordes de campos y botones secundarios (≥ 3:1) */

/* Brand & Acciones */
--brand: #4C3BCF;           /* Violeta CheckIn corporativo */
--brand-hover: #3D2EB0;     /* Estado hover / active */
--brand-soft: #EDEBFB;      /* Resaltes suaves y selecciones */
--brand-contrast: #FFFFFF;  /* Texto sobre botón primario */
--ring: #4C3BCF;            /* Anillo de foco accesible :focus-visible */

/* Estados Operativos */
--color-success: #146C3A;   /* Texto / ícono aprobado, activo */
--bg-success: #E6F4EA;      /* Fondo badge éxito */
--color-warning: #8A4B00;   /* Texto advertencia, pendiente, invitado */
--bg-warning: #FDF1DC;      /* Fondo badge advertencia */
--color-error: #B42318;     /* Texto error, rechazado, cédula inválida */
--bg-error: #FDECEA;        /* Fondo badge error */
```

### Tipografía y Espaciado
- **Fuente**: `Hanken Grotesk` (`next/font/google`, `--font-hanken`).
- **Números tabulares obligatorios**: Clase CSS `tabular-nums` en cédulas (`001-1845923-4`), fechas, horas de marcaje y códigos OTP.
- **Radios de curvatura**:
  - `rounded-md` (10px): Botones, campos de formulario, casillas OTP.
  - `rounded-lg` (16px): Tarjetas de colaboradores, modales, drawers.
  - `rounded-full`: Avatares, badges de estado y botones circulares de obturador.

---

## 6. Guía de Accesibilidad WCAG 2.1 / 2.2 AA

1. **Relación de Contraste**:
   - Todo texto sobre su fondo supera la razón **4.5:1** (Texto normal `#16181D` sobre `#FFFFFF` = 16.2:1; Texto atenuado `#5B6070` sobre `#FFFFFF` = 6.4:1; Brand `#4C3BCF` sobre `#FFFFFF` = 7.1:1).
   - Los bordes interactivos de campos e inputs (`--input` `#7D8294`) tienen una razón de **3.4:1** contra el fondo blanco, cumpliendo la pauta WCAG 1.4.11 de contraste no textual (≥ 3:1).
2. **Navegación y Foco por Teclado**:
   - Indicador de foco visible de 2px con contorno `--ring` y offset de 2px en todos los elementos interactivos.
   - En el Drawer de Expediente y Modales, el foco queda atrapado (`focus trap`) mediante el elemento nativo `<dialog>` de HTML5 con `showModal()`, permitiendo cerrar con la tecla `Escape`.
3. **Objetivos Táctiles (Target Size)**:
   - Todo botón y control interactivo en pantalla móvil mide como mínimo **48 × 48 px** (superando la pauta mínima de 44 × 44 px).
   - Los botones de teclado OTP miden **72 × 64 px** para garantizar marcaje sin errores en quioscos táctiles.
4. **Semántica y Lectores de Pantalla (ARIA)**:
   - Los chips de feedback de la cámara utilizan `role="status"` y `aria-live="polite"` para que personas con visión reducida escuchen *"Iluminación óptima"* o *"Centra la cédula"*.
   - Los campos de texto integran `aria-describedby` apuntando a los textos de ayuda o mensajes de error, y `aria-invalid="true"` en caso de error.
   - Las pestañas del Drawer implementan `role="tablist"`, `role="tab"`, `aria-selected="true|false"` y `aria-controls`.

---

## 7. Próximos Pasos de Implementación y Transferencia Técnica

1. **Arquitectura y Backend (Etapa S - Sistema)**:
   - Implementar endpoints para `EmployeeInvitation` con token hashing SHA-256.
   - Integrar proxy cloud para OCR de Cédula Dominicana con validación Módulo 10.
   - Endpoint de enrolamiento de dispositivo quiosco por OTP (`POST /api/kiosk/enroll-otp`).
2. **Frontend e Ingeniería (Etapa I - Implementación)**:
   - Construir componentes en `src/components/onboarding/` (`CameraScanner`, `OcrReviewForm`, `LivenessSelfie`, `KioskKeypad`).
   - Actualizar `/admin/colaboradores` reemplazando la vista previa de empleados con los nuevos tokens y drawer de expediente.
3. **Certificación QA (Doble QA Vinculante)**:
   - Pruebas en dispositivos móviles reales (iOS Safari, Android Chrome).
   - Auditoría automatizada con axe-core para confirmar 0 violaciones WCAG AA.

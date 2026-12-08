---
tipo: estructura
proyecto: CheckIn
etapa_respira: Estructura
estado: completado
fecha: 2026-11-08
referencia_revelacion: "[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]"
tags:
  - CheckIn
  - estructura
  - branding
  - ux
  - colaboradores
  - agendrix-benchmark
  - onboarding-ocr
---

# Estructura Estratégica y UX: CheckIn

## 1. Posicionamiento Estratégico y Propuesta de Valor Única (UVP)

### Posicionamiento de Mercado
CheckIn trasciende el paradigma tradicional del "reloj ponchador punitivo" para consolidarse como la **suite integral de operaciones de personal y experiencia del colaborador** más ágil, transparente y accesible de la República Dominicana `[Seguro]`. 

Frente a soluciones genéricas internacionales como Agendrix, CheckIn ofrece una estética y usabilidad de clase mundial (Swiss Minimalism & Clean Utility) combinada con una hiperlocalización legal insustituible:
1. **Cero Inversión en Hardware (Hardware-Agnostic)**: Opera sobre cualquier tablet, laptop o smartphone con cámara, eliminando el CAPEX de terminales biométricos propietarios `[Seguro]`.
2. **Cumplimiento Normativo Dominicano Nativo**: Integración directa del Código de Trabajo (Ley 16-92: horas extras 35%/100%, recargo nocturno 15%, feriados) y de la Ley 172-13 sobre protección de datos biométricos y personales `[Seguro]`.
3. **Validación de Identidad Asistida con Cédula**: Extracción instantánea por OCR adaptada al formato oficial (`000-0000000-0`) y verificación Módulo 10 `[Seguro]`.

### Declaración de UVP (Unique Value Proposition)
> *"Para empresas y organizaciones multisucursal que buscan erradicar el trabajo manual de RRHH y el fraude de asistencia, CheckIn es la plataforma de operaciones de personal que permite incorporar colaboradores en 3 minutos desde el móvil con escaneo de cédula y selfie biométrica, garantizando registros transparentes y nómina exacta sin comprar relojes físicos."*

---

## 2. Narrativa de Marca, Tono de Voz y Pilares de Contenido

### Tono de Voz y Nomenclatura Humanizada
- **Matriz de Tono**: Empático, sereno, moderno, transparente y profesional.
- **Deconstrucción Semántica Obligatoria**:
  - *Proscrito*: "Empleados", "Ponchador", "Falta", "Vigilancia".
  - *Canónico*: **"Colaboradores"**, **"Terminal / Quiosco CheckIn"**, **"Incidencia"**, **"Transparencia Horaria"**.
- **Canal de Contacto Principal**: **WhatsApp / SMS** como canal prioritario para la fuerza laboral operativa dominicana (>85% adopción), complementado con correo electrónico para perfiles gerenciales y administrativos.

### Pilares de Contenido y Comunicación
1. **Educación y Transparencia**: Explicación clara al colaborador de que su registro asegura el pago justo y puntual de cada hora regular y nocturna según el Código de Trabajo.
2. **Confianza y Privacidad**: Comunicación explícita de que sus datos y vectores faciales están encriptados bajo la Ley 172-13 y no se comparten con terceros.
3. **Simplicidad Operativa**: Guías paso a paso de 3 pantallas que eliminan el temor a la tecnología.
4. **Eficiencia Empresarial**: Reducción del 98.8% en el tiempo de alta y ahorro de horas administrativas a gerentes de tienda y RRHH.

---

## 3. Big Idea y Concepto de Campaña

### Big Idea
> **"Tu equipo en sintonía: presencia transparente, cero trámites."**

### Eje Conceptual
La transición del "control burocrático" a la "conexión fluida". El proceso de bienvenida de un colaborador ya no es una pila de formularios impresos ni una fila frente a una oficina de RRHH, sino un apretón de manos digital guiado desde su propio smartphone antes de su primer turno.

---

## 4. Arquitectura de Experiencia de Usuario (Flujos Mobile-First)

### Flujo A: Auto-Onboarding Guiado de Colaborador (`/onboarding/[token]`)
```
[Enlace WhatsApp/Email]
         │
         ▼
[Pantalla A.1: Bienvenida e Instrucciones] (3 pasos explicados, permiso de cámara)
         │
         ▼
[Pantalla A.2: Escaneo Cédula Frontal] (Guía SVG ratio 1.586, feedback luminosidad, auto-captura)
         │
         ▼
[Pantalla A.3: Escaneo Cédula Reverso] (Guía para código de barras/MRZ, háptico de captura)
         │
         ▼
[Pantalla A.4: Validación Asistida OCR] (Máscara 000-0000000-0, validación Módulo 10, corrección en 1 toque)
         │
         ▼
[Pantalla A.5: Selfie Facial & Consentimiento Ley 172-13] (Óvalo facial, liveness pasivo, toggle legal explícito)
         │
         ▼
[Pantalla A.6: Creación de PIN y Confirmación] (PIN numérico de 4 dígitos, resumen de alta completada)
```

### Flujo B: Módulo de "Colaboradores" en Panel Administrativo (`/admin/colaboradores`)
- **Cabecera Dinámica**: Contadores vivos de colaboradores (`34 activos · 2 invitados · 1 inactivo`), buscador instantáneo con atajo `/`, filtros rápidos por Sucursal, Departamento y Estado.
- **Acción Primaria**: Botón prominente `+ Nuevo colaborador` con selector modal:
  1. *Invitación Digital Guiada*: Envío de enlace de un solo uso por WhatsApp/SMS o Email.
  2. *Alta Directa*: Para personal sin dispositivo o casos especiales.
- **Lista Visual Estilo Agendrix**:
  - Desktop: Tabla de alta densidad con avatar fotográfico, dot-badge de estado, sucursal, cargo, último acceso y menú contextual de 3 puntos (`...`).
  - Mobile: Tarjetas compactas adaptativas con accesibilidad táctil $\ge 48\text{ px}$.

### Flujo C: Drawer de Expediente Digital de RRHH
- Hoja lateral deslizante (ancho 560px en escritorio / pantalla completa en móvil) con foco atrapado y 4 pestañas:
  - **Perfil**: Datos personales, código de colaborador, cargo, sucursal, fecha de ingreso.
  - **Documentos**: Visor de cédula frontal y reverso sustentado en URLs firmadas de Supabase Storage (TTL 15 min).
  - **Historial & Biometría**: Estado del vector biométrico facial (AES-256-GCM), fecha de enrolamiento y registro inmutable del consentimiento Ley 172-13.
  - **Dispositivos**: Terminales BYOD o fijas asignadas con opción de desvinculación inmediata.

### Flujo D: Enrolamiento Seguro de Terminal Kiosco por OTP
- Activación de tablets y pantallas de sucursal sin ingresar credenciales maestras:
  1. Admin solicita nuevo dispositivo en `/admin/dispositivos`.
  2. Sistema genera desafío OTP numérico de 6 dígitos con expiración de 10 min enviado al correo corporativo autorizado.
  3. En la tablet de sucursal (`/pair` o `/kiosk`), el supervisor ingresa el OTP en un teclado táctil accesible de 72 × 64 px.
  4. La terminal queda vinculada con huella de hardware/navegador y `deviceId` firmado.

---

## 5. Wireframes de Pantallas Críticas y Design Tokens

### Design Tokens Semánticos (Tailwind v4 — `@theme inline`)
- **Superficies**: `--bg` (`#F7F7FA` / `#101218`), `--surface` (`#FFFFFF` / `#1A1D26`), `--surface-muted` (`#EEF0F4` / `#232733`).
- **Estados Semánticos**:
  - *Activo*: `--status-active` (`#146C3A` / bg `#E6F4EA`, dark: `#6EDB95` / `#10301D`).
  - *Invitado / En registro*: `--status-invited` (`#1F5FA8` / bg `#E8F1FB`, dark: `#7CB8FF` / `#0F2740`).
  - *Validación / Alerta*: `--status-warning` (`#8A4B00` / bg `#FDF1DC`, dark: `#F5B84A` / `#3A2A0C`).
  - *Inactivo*: `--status-inactive` (`#5B6070` / bg `#EEF0F4`, dark: `#A3A8B8` / `#232733`).
  - *Error*: `--status-error` (`#B42318` / bg `#FDECEA`, dark: `#FF8A80` / `#3D1715`).
- **Tipografía**: Hanken Grotesk con `tabular-nums` obligatorio en cédulas, horas y cifras.
- **Accesibilidad**: Contraste estricto WCAG 2.1 AA $\ge 4.5:1$ en texto y $\ge 3:1$ en bordes y guías interactivas.

### Wireframe ASCII: Validación Asistida OCR (Pantalla A.4)
```text
┌──────────────────────────────────────────────┐
│  ← Paso 3 de 4                      Ayuda ❓ │
├──────────────────────────────────────────────┤
│  Revisa tus datos extraídos                  │
│  Comprueba que la información coincida con   │
│  tu cédula. Toca cualquier campo si deseas   │
│  corregirlo.                                 │
│                                              │
│  ┌─ Cédula (Anverso) ──┐ ┌─ Cédula (Reverso) ┐│
│  │ [ Miniatura Cédula ]│ │ [ Miniatura Cód. ]││
│  │ 🔍 Toca para ampliar│ │ 🔍 Toca p/ ampliar││
│  └─────────────────────┘ └───────────────────┘│
│                                              │
│  CÉDULA DE IDENTIDAD Y ELECTORAL             │
│  ┌────────────────────────────────────────┐  │
│  │ 402-2345678-9              [🟢 Válida] │  │
│  └────────────────────────────────────────┘  │
│                                              │
│  NOMBRES                                     │
│  ┌────────────────────────────────────────┐  │
│  │ Juan Alberto                           │  │
│  └────────────────────────────────────────┘  │
│                                              │
│  APELLIDOS                                   │
│  ┌────────────────────────────────────────┐  │
│  │ Pérez Rosario                          │  │
│  └────────────────────────────────────────┘  │
│                                              │
│  FECHA DE NACIMIENTO                         │
│  ┌────────────────────────────────────────┐  │
│  │ 14 / 08 / 1994                         │  │
│  └────────────────────────────────────────┘  │
│                                              │
│  [  Confirmar datos y continuar →  ]         │
└──────────────────────────────────────────────┘
```

### Wireframe ASCII: Módulo Colaboradores (`/admin/colaboradores`)
```text
┌────────────────────────────────────────────────────────────────────────┐
│  CheckIn   Colaboradores  Turnos  Marcajes  Nómina  Ajustes   Admin 👤 │
├────────────────────────────────────────────────────────────────────────┤
│  Colaboradores                              [ + Nuevo colaborador ]   │
│  34 activos · 2 invitados · 1 inactivo                                 │
│                                                                        │
│  [ 🔍 Buscar por nombre, cédula... (Presiona /) ]  [ Sucursal: Todas ▾]│
├────────────────────────────────────────────────────────────────────────┤
│  COLABORADOR              SUCURSAL      CARGO      ESTADO     ACCIONES │
├────────────────────────────────────────────────────────────────────────┤
│  (👤) Juan Pérez          Piantini      Cajero     ● Activo     [···]  │
│       402-2345678-9                                                    │
│                                                                        │
│  (👤) María Gómez         Santiago      Supervisor ● Activo     [···]  │
│       001-9876543-2                                                    │
│                                                                        │
│  (✉️) Carlos Díaz          Bella Vista   Repartidor ○ Invitado   [···]  │
│       Invitación enviada por WhatsApp (Expira en 36h)                  │
└────────────────────────────────────────────────────────────────────────┘
```

---

## Trazabilidad y Memoria Colectiva
- Diagnóstico de Revelación: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]
- Flujos UX y Wireframes Completos: [[Estructura/UX-Flujos-y-Wireframes]]
- Dirección de Arte y Design Tokens: [[Estructura/Direccion-Arte-Tokens]]
- Narrativa de Marca y Microcopy: [[Estructura/Narrativa-y-Microcopy]]
- Índice Maestro: [[Inicio]]

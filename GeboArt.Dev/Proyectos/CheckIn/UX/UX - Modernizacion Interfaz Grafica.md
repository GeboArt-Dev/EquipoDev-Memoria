---
tags: [CheckIn, ux]
tipo: ux-specification
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-09
autor: Principal UI/UX Designer — Equipo-Dev / TÊTE 360
referencia_spec: "[[Specs/Spec - Modernizacion Interfaz Grafica]]"
referencia_diseno: "[[Documentacion/Design-System-FlyonUI-CheckIn]]"
referencia_arquitectura: "[[ADR/ADR 016 - Rediseño Integral de UI y Dashboard Estilo FlyonUI]]"
---

# UX & Design Architecture — Modernización Integral de Interfaz Gráfica, Bento Layouts y Calidad Visual

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Modernizacion Interfaz Grafica|Spec - Modernización Interfaz Gráfica]] · [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/Design-System-FlyonUI-CheckIn|Design System FlyonUI]]

---

## 1. Historias Cubiertas

Esta especificación traduce a nivel de arquitectura visual y componentes de interacción las historias de usuario de la Spec aprobada, incorporando las decisiones explícitas del Dueño de Producto:

| ID | Historia de Usuario | Alcance y Resumen de Solución UX |
|:---|:---|:---|
| **HU-01** | **App Shell y Bento Grid Holístico en `/admin/*`** | Sidebar de 260px con navegación semántica fija, Topbar flotante desacoplada con buscador global modal `⌘K`, selector de sucursales y reloj oficial de Santo Domingo (`America/Santo_Domingo`). Distribución de paneles analíticos y operativos en Bento Grids fluidos (1 columna móvil, 2 tablet, 4 desktop) con elevación suave `card-shadow` y bordes sutiles `1px`. |
| **HU-02** | **Cobertura Universal de los 5 Estados de Interfaz** | Protocolo estandarizado y sistemático para cada vista: 1. Carga con Skeleton Screens de altura fija (CLS $\le 0.05$); 2. Vacío con iconografía temática en squircle pastel y CTA contextual; 3. Error no invasivo con botón de reintento conservando estado; 4. Éxito mediante Toasts semánticos flotantes de 4s; 5. Deshabilitado con opacidad al 50%, `cursor: not-allowed` y microcopy de bloqueo. |
| **HU-03** | **Tablas de Alta Densidad y Gestión Enriquecida** | Tablas operativas para Asistencia, Empleados y Dispositivos estructuradas para auditar grandes dotaciones de personal: filas compactas con avatares (fotografía o iniciales con color determinista), píldoras semánticas esmeralda/ámbar/coral, toolbar de búsqueda reactiva instantánea y paginación ergonómica. Tipografía numérica `tabular-nums` obligatoria. |
| **HU-04** | **Planificador Visual de Turnos Interactivo (`/admin/turnos`)** | Arquitectura de 7 columnas diarias (Lunes a Domingo) aprobada por el Dueño. Visualización de turnos con tarjetas coloreadas por franja/sucursal, alertas cromáticas de solapamiento y badges de prevención por acumulación de horas semanales frente al límite legal de 44 horas ordinarias del Código de Trabajo dominicano (Art. 147 CT). |
| **HU-05** | **Pre-Nómina Transparente con Tarjetas Bento (`/admin/nomina`)** | Bento financiero superior con 5 tarjetas pastel (Salarios Brutos, TSS AFP 2.87%, TSS SFS 3.04%, ISR DGII y Neto a Dispersar). Inspección detallada mediante **Drawer lateral deslizable de alta densidad**, que preserva visible la nómina general mientras expone el desglose de horas ordinarias, extras al 35%/100%, feriados y deducciones fiscales. Exportación en XLSX, PDF y TXT bancario. |
| **HU-06** | **Modo Quiosco Táctil de Alta Calidad (`/quiosco`)** | Terminal táctil de sucursal diseñada con **tema claro cálido (`#F8F7FA`) por defecto** (conforme a la decisión del Dueño) para máxima claridad en recepciones corporativas, con conmutador disponible a modo oscuro (`#101218`) y alto contraste. Reloj digital de gran formato (12h con AM/PM Santo Domingo), visor de cámara con marco circular/squircle con guía esmeralda y feedback de marcaje exitoso en $\le 3$ segundos. |
| **HU-07** | **Accesibilidad Universal y Modo Oscuro/Claro Cohesivo** | Cumplimiento estricto de WCAG 2.1 nivel AA: contraste de color $\ge 4.5:1$ en todos los estados tanto en modo claro cálido (`#F8F7FA`) como en oscuro (`#101218`), anillos de enfoque `focus-visible` de 2px con offset, accesibilidad para lectores de pantalla mediante roles ARIA y diseño que no depende exclusivamente del color. |
| **HU-08** | **Centro de Notificaciones en Topbar** | Drawer lateral ligero para consultar en vivo alertas de ausencias, solicitudes de aprobación pendientes y desconexiones de terminales de asistencia sin abandonar la vista activa. |
| **HU-09** | **Personalización de Acento de Color Corporativo (Multi-Tenant Branding)** | Arquitectura de tokens basada en variables CSS (`--brand`, `--brand-hover`, `--brand-soft`, `--brand-contrast`) que permite inyectar dinámicamente el color corporativo del cliente sin romper los ratios de contraste WCAG ni la identidad base de CheckIn. |

---

## 2. Recomendación y Justificación de Stack Visual

### 2.1 Ecosistema Seleccionado

```mermaid
flowchart TD
    subgraph Core["Base Framework & Tooling"]
        Next["Next.js 16 (App Router + Server Actions)"]
        React["React 19 (Server Components + Suspense)"]
        Tailwind["Tailwind CSS v4 (@tailwindcss/turbopack)"]
    end

    subgraph VisualEngine["Motor Visual & Componentes"]
        FlyonUI["FlyonUI (Componentes UI accesibles basados en Tailwind)"]
        Lucide["Lucide React (Iconografía consistente de 24px/20px/16px)"]
        Recharts["Recharts v2 (Micro-gráficos SVG, Semicírculos y Sparklines)"]
    end

    subgraph StylingArchitecture["Arquitectura de Estilos"]
        CSSVars["CSS Custom Properties (:root / [data-theme])"]
        MultiTenantTokens["Dynamic Brand Token Injection (--brand, --brand-soft)"]
    end

    Next --> React
    React --> Tailwind
    Tailwind --> FlyonUI
    FlyonUI --> VisualEngine
    VisualEngine --> StylingArchitecture
```

### 2.2 Justificación Técnica y Comparativa de Librerías

1. **FlyonUI + Tailwind CSS v4:**
   - *¿Por qué FlyonUI?* Aporta la estética limpia, moderna y profesional que el cliente y el mercado corporativo B2B exigen (tarjetas de bordes suaves `rounded-2xl`, sombras sutiles de dispersión amplia `0 2px 9px rgba(...)`, componentes accesibles con semántica ARIA nativa). Al apoyarse directamente en utilidades de Tailwind v4, no introduce runtime overhead de CSS-in-JS ni incrementa el tamaño del bundle cliente.
   - *Compatibilidad Turbopack:* Tailwind CSS v4 con `@tailwindcss/turbopack` compila estilos a velocidad sub-milisegundo en desarrollo y genera hojas CSS puras purgadas para producción.

2. **Lucide React (`lucide-react` v1.55+ ya instalado):**
   - *Consistencia de Trazo:* Iconografía geométrica vectorial con `strokeWidth={1.75}` o `2`, perfectamente escalable a 16px, 20px y 24px.
   - *Semántica Reconocible:* Empleada en toda la suite (Dashboard, Turnos, Nómina, Quiosco) para reforzar visualmente el significado de cada acción y estado, garantizando que el usuario daltónico o con deficiencia cromática comprenda el estado sin depender del color.

3. **Recharts (`recharts` v2.15+ ya instalado):**
   - *Micro-gráficos de Rendimiento:* Recharts permite renderizar SVGs responsivos y ligeros (Semicírculos radiales de puntualidad, gráficos de barras de distribución de horas extras y sparklines de tendencias de asistencia diaria).
   - *Fácil tematización:* Los colores de trazo y relleno se mapean directamente a las variables CSS semánticas de CheckIn (`var(--brand)`, `var(--success)`, `var(--warning)`, `var(--error)`).

---

## 3. Arquitectura de Pantalla y Flujos de Navegación

### 3.1 App Shell Canónico (260px Sidebar + Topbar Flotante + Bento Content)

```
+-----------------------------------------------------------------------------------------------------------------------+
|  TOPBAR FLOTANTE (h-16, sticky top-0, z-30, backdrop-blur bg-surface/90 border-b border-border)                      |
|  [☰ Menú Móvil]   [🔍 Buscar colaborador, turno o reporte...  ⌘K]     [🏢 Sucursal: Principal ▾]  [🇩🇴 09:41 AM] [🔔 3] [Avatar] |
+-----------------------+-----------------------------------------------------------------------------------------------+
| SIDEBAR FIJO (260px)  | MAIN CONTENT CANVAS (bg-[#F8F7FA] dark:bg-[#101218] p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto)     |
|                       |                                                                                               |
| [⚡ Logo CheckIn]     | +-- BENTO GRID SUPERIOR (KPIs Analíticos / Resumen Financiero) ------------------------------+ |
|                       | | [ KPI 1: Presentes ]   [ KPI 2: Tardanzas ]   [ KPI 3: Horas Extras ]   [ KPI 4: Dispositivos ]| |
| MONITOREO EN VIVO     | +--------------------------------------------------------------------------------------------+ |
|  [⚡] Dashboard       |                                                                                               |
|  [⏱️] Asistencia Live  | +-- CONTENEDOR OPERATIVO PRINCIPAL (Bento Grid / Tabla Alta Densidad / Planner) ---------------+ |
|                       | |                                                                                            | |
| GESTIÓN OPERATIVA     | |   TOOLBAR DE VISTA: [Pestañas] [Buscador Rápido] [Filtro Rango] [Acción Primaria CTA]       | |
|  [📅] Planificador    | |                                                                                            | |
|  [✅] Aprobaciones     | |   CUERPO:                                                                                  | |
|                       | |   - Vista Tabla: Avatares, Cédulas, Tags semánticos, Métricas tabular-nums, Acciones        | |
| COLABORADORES         | |   - Vista Planner: Grilla de 7 columnas (Lun-Dom) con bloques de turno y alertas 44h        | |
|  [👥] Personal        | |   - Vista Nómina: Bento financiero + Tabla con Drawer de desglose lateral                  | |
|  [🏢] Sucursales      | |                                                                                            | |
|                       | +--------------------------------------------------------------------------------------------+ |
| NÓMINA Y REPORTES     |                                                                                               |
|  [💰] Pre-Nómina      |                                                                                               |
|  [📊] Reportes        |                                                                                               |
|                       |                                                                                               |
| CONFIGURACIÓN         |                                                                                               |
|  [📱] Dispositivos    |                                                                                               |
|  [⚙️] Ajustes Empresa  |                                                                                               |
+-----------------------+-----------------------------------------------------------------------------------------------+
```

### 3.2 Diagrama de Flujo de Navegación y Estados Modales

```mermaid
stateDiagram-v2
    [*] --> Dashboard : Autenticado (/admin)
    
    Dashboard --> AsistenciaLive : Clic en Widget Asistencia
    Dashboard --> PlanificadorTurnos : Clic en Módulo Turnos
    Dashboard --> PreNomina : Clic en Módulo Nómina
    Dashboard --> Empleados : Clic en Módulo Personal
    Dashboard --> ModalBusquedaGlobal : Pulsar ⌘K / Ctrl+K
    
    state PlanificadorTurnos {
        [*] --> VistaSemanal7Dias
        VistaSemanal7Dias --> ModalCrearTurno : Clic en celda de día (+)
        VistaSemanal7Dias --> AlertaConflicto : Solapamiento de horario (borde coral)
        VistaSemanal7Dias --> Alerta44Horas : Exceso 44h semanales (Art. 147 CT)
    }

    state PreNomina {
        [*] --> BentoFinancieroResumen
        BentoFinancieroResumen --> DrawerDesgloseIndividual : Clic en fila de colaborador
        DrawerDesgloseIndividual --> CalculoFiscalRD : Detalle TSS (AFP 2.87%, SFS 3.04%) e ISR DGII
        BentoFinancieroResumen --> ModalExportacion : Clic en Exportar (Excel / PDF / TXT)
    }

    state ModoQuiosco {
        [*] --> PantallaReposoClara : /quiosco (Tema Claro #F8F7FA)
        PantallaReposoClara --> ReconocimientoFacial : Colaborador frente a cámara
        ReconocimientoFacial --> FeedbackExitoso : Marcaje registrado (Audio + Toast 3s)
        FeedbackExitoso --> PantallaReposoClara : Reset automático
        PantallaReposoClara --> PantallaReposoOscura : Toggle manual / ambiente nocturno
    }
```

---

## 4. Pantallas y Componentes

### 4.1 Dashboard Principal (`/admin`)

- **Bento Grid de Bienvenida:**
  - *Tarjeta 1 (Hero de Estado):* Saludo contextual ("Buenos días, Carlos"), resumen de asistencia de la fecha (`America/Santo_Domingo`), porcentaje global de asistencia del día con semicírculo radial Recharts (`var(--success)` esmeralda si $\ge 90\%$, `var(--warning)` ámbar si $75-89\%$, `var(--error)` coral si $<75\%$).
  - *Tarjeta 2 (KPI Presentes):* Fondo pastel esmeralda claro (`#EBF9F1`), cifra en `tabular-nums text-3xl font-bold text-[#146C3A]`, icono de usuario con check en squircle blanco.
  - *Tarjeta 3 (KPI Tardanzas):* Fondo pastel ámbar claro (`#FFF5EA`), cifra en `tabular-nums text-3xl font-bold text-[#8A4B00]`, delta respecto al día anterior.
  - *Tarjeta 4 (KPI Horas Extras):* Fondo pastel lavanda claro (`#F4F2FF`), horas calculadas en tiempo real para la semana en curso.
- **Gráfico Bento de Asistencia Semanal:** Gráfico de barras duales (Presentes vs Tardanzas) de Lunes a Domingo utilizando Recharts, con barras redondeadas (`radius={[6, 6, 0, 0]}`).
- **Feed Operativo en Vivo:** Listado lateral en tarjeta blanca con avatares de los últimos 5 marcajes de sucursales con sello de tiempo relativo ("hace 2 min") y chip de estado.

### 4.2 Marcajes y Asistencia (`/admin/asistencia`)

- **Bento de Filtros y Búsqueda:**
  - Selector de rango de fechas con presets ("Hoy", "Esta semana", "Quincena actual").
  - Filtro desplegable por Sucursal y Departamento.
  - Input de búsqueda instantánea con debouncing de 150 ms para filtrar por nombre, apellido o cédula dominicana (`###-#######-#`).
- **Tabla de Alta Densidad de Asistencia:**
  - Columnas: Colaborador (Avatar + Nombre + Cédula), Sucursal, Tipo (Entrada / Almuerzo / Salida), Hora Registrada (`tabular-nums`), Método (Biometría Facial / PIN / App / Quiosco), Estado de Aprobación (Píldora Esmeralda "Aprobado", Ámbar "Pendiente de Revisión", Coral "Rechazado"), Acciones rápidas (Aprobar, Ver Foto/Selfie, Justificar).

### 4.3 Planificador de Turnos Semanal (`/admin/turnos`)
*(Conforme a la decisión del Dueño: Arquitectura de 7 columnas diarias Lunes a Domingo)*

```
+------------------------------------------------------------------------------------------------------------------------------------------------+
| PLANIFICADOR SEMANAL: Semana del 10 al 16 de Noviembre, 2026   [◀ Semana Anterior]  [Semana Actual]  [Semana Siguiente ▶]     [+ Asignar Turno] |
+------------------------------------------------------------------------------------------------------------------------------------------------+
| LUNES 10 (8h)     | MARTES 11 (8h)    | MIÉRCOLES 12 (8h) | JUEVES 13 (8h)    | VIERNES 14 (8h)   | SÁBADO 15 (4h)    | DOMINGO 16 (0h)    |
+-------------------+-------------------+-------------------+-------------------+-------------------+-------------------+--------------------+
| [Matutino 8a-5p]  | [Matutino 8a-5p]  | [Matutino 8a-5p]  | [Matutino 8a-5p]  | [Matutino 8a-5p]  | [Medio Día 8a-12p]| [DESCANSO SEMANAL] |
| Juan Pérez        | Juan Pérez        | Juan Pérez        | Juan Pérez        | Juan Pérez        | Juan Pérez        | (Código Trabajo)   |
| 8h · Principal    | 8h · Principal    | 8h · Principal    | 8h · Principal    | 8h · Principal    | 4h · Principal    |                    |
|                   |                   |                   |                   |                   | Total Sem: 44h OK |                    |
+-------------------+-------------------+-------------------+-------------------+-------------------+-------------------+--------------------+
| [Vespertino 2p-10p| [Vespertino 2p-10p| [Vespertino 2p-10p| [Vespertino 2p-10p| [Vespertino 2p-10p| [Turno Extra]     | [DESCANSO]         |
| María Gómez       | María Gómez       | María Gómez       | María Gómez       | María Gómez       | María Gómez       |                    |
| 8h · Bella Vista  | 8h · Bella Vista  | 8h · Bella Vista  | 8h · Bella Vista  | 8h · Bella Vista  | ⚠️ ALERTA 44h     |                    |
|                   |                   |                   |                   |                   | Art. 147 CT (+6h) |                    |
+-------------------+-------------------+-------------------+-------------------+-------------------+-------------------+--------------------+
| [Rotativo 10a-7p] | ⚠️ SOLAPAMIENTO   | [Rotativo 10a-7p] | [Rotativo 10a-7p] | [Rotativo 10a-7p] |                   |                    |
| Pedro Díaz        | Conflicto Horario | Pedro Díaz        | Pedro Díaz        | Pedro Díaz        |                   |                    |
| Borde Coral       | (2 turnos 1 día)  | 8h · Santiago     | 8h · Santiago     | 8h · Santiago     |                   |                    |
+-------------------+-------------------+-------------------+-------------------+-------------------+-------------------+--------------------+
```

- **Características de la Grilla de 7 Columnas:**
  - Encabezados de día con fecha numérica y acumulador de horas programadas del equipo para esa jornada.
  - Bloques de turno con esquinas redondeadas (`rounded-xl`), franja de color según el tipo de turno (Matutino: Azul `#1F5FA8`, Vespertino: Morado `#7367F0`, Nocturno: Índigo `#3D2EB0`).
  - **Indicador Legal 44h Dominicano:** Cuando un colaborador supera 44 horas ordinarias en la semana, la tarjeta del turno que causa el exceso exhibe una etiqueta de advertencia ámbar: `⚠️ Exceso 44h (Art. 147 CT: Requiere Extras al 35%)`.
  - **Detector de Solapamientos:** Si dos turnos colisionan para un mismo empleado, ambos bloques muestran un borde coral pulsante (`border-2 border-[#EA5455]`) y tooltip interactivo indicando la colisión.

### 4.4 Pre-Nómina y Desglose Individual (`/admin/nomina`)
*(Conforme a la decisión del Dueño: Bento Financiero + Drawer lateral deslizable de alta densidad)*

- **Bento Grid Financiero Superior (5 Tarjetas):**
  1. *Total Salarios Brutos:* `DOP $1,425,800.00` (Canvas blanco con acento azul primario).
  2. *Retención TSS - AFP (2.87%):* `DOP $40,920.46` (Fondo pastel ámbar suave).
  3. *Retención TSS - SFS (3.04%):* `DOP $43,344.32` (Fondo pastel cian suave).
  4. *Retención DGII - ISR:* `DOP $68,450.00` (Fondo pastel lavanda suave, calculado según escala progresiva DGII anualizada).
  5. *Neto Total a Pagar:* `DOP $1,273,085.22` (Fondo esmeralda pastel con tipografía negrita verde `#146C3A`).
- **Tabla General de Nómina:** Lista condensada de colaboradores con Salario Base Quincenal, Horas Regulares, Horas Extras (35% y 100%), Total Deducciones de Ley y Salario Neto con botón "Ver Desglose".

#### Estructura del Drawer Lateral Deslizable de Nómina (Alta Densidad)
- **Comportamiento:** Se desliza suavemente desde el borde derecho (`w-full sm:max-w-xl lg:max-w-2xl bg-surface shadow-2xl z-50 border-l border-border`), manteniendo el fondo de la tabla principal visible con un velo semitransparente suave (`backdrop-blur-[2px] bg-black/20`).

```
+---------------------------------------------------------------------------------+
| DESGLOSE DE PRE-NÓMINA INDIVIDUAL                                          [ ✕ ]|
| Período: 01 Nov - 15 Nov 2026 (1ra Quincena)                                   |
+---------------------------------------------------------------------------------+
| [Avatar] Juan Carlos Pérez Rosario                      Cédula: 001-1234567-8   |
|          Puesto: Especialista de Operaciones            Sucursal: Principal     |
+---------------------------------------------------------------------------------+
| SECCIÓN 1: HORAS TRABAJADAS Y PERCEPCIONES                                      |
| • Horas Ordinarias (80.00 hrs @ DOP $250.00/hr) .................. DOP $20,000.00|
| • Horas Extras 35% Art. 203 CT (6.50 hrs @ DOP $337.50/hr) ........ DOP  $2,193.75|
| • Horas Extras 100% Feriado Art. 205 CT (4.00 hrs @ DOP $500.00) .. DOP  $2,000.00|
| • Horas Nocturnas 15% Art. 204 CT (0.00 hrs) ..................... DOP      $0.00|
| ------------------------------------------------------------------------------- |
| SUBTOTAL INGRESOS BRUTOS ......................................... DOP $24,193.75|
+---------------------------------------------------------------------------------+
| SECCIÓN 2: DEDUCCIONES DE LEY (SEGURIDAD SOCIAL Y FISCAL RD)                    |
| • Seguro Familiar de Salud (SFS - Ley 87-01: 3.04%) .............. DOP    $735.49|
| • Fondo de Pensiones (AFP - Ley 87-01: 2.87%) .................... DOP    $694.36|
| • Retención Impuesto Sobre la Renta (ISR - DGII Escala) .......... DOP    $412.10|
| • Otras deducciones autorizadas (Seguro complementario / avance) . DOP      $0.00|
| ------------------------------------------------------------------------------- |
| SUBTOTAL RETENCIONES Y DEDUCCIONES ............................... DOP  $1,841.95|
+---------------------------------------------------------------------------------+
| RESUMEN FINAL FIJO AL PIE DEL DRAWER                                            |
| NETO A TRANSFERIR:                                              DOP $22,351.80  |
| [ 🖨️ Imprimir Volante ]    [ 📥 Descargar Recibo PDF ]    [ ✉️ Enviar al Empleado ]|
+---------------------------------------------------------------------------------+
```

### 4.5 Colaboradores y Equipos (`/admin/empleados`)

- **Bento de Resumen de Plantilla:** Tarjetas condensadas de colaboradores totales, contratados en el mes, bajas y colaboradores sin terminal biométrica emparejada.
- **Tabla de Directorio de Personal:**
  - Filas con padding vertical ergonómico (`py-3.5`).
  - Fotografía circular de 36px o squircle de iniciales con color semántico según departamento.
  - Cédula formateada (`001-XXXXXXX-X`) con botón de copiado rápido al portapapeles.
  - Píldora de estado de vinculación ("Enrolado Facial", "Solo PIN", "Pendiente Onboarding").
  - Menú de acciones contextuales (Editar perfil, Reasignar turno, Enviar invitación mágica OTP, Desactivar).

### 4.6 Modo Quiosco Físico (`/quiosco`)
*(Conforme a la decisión del Dueño: Tema claro por defecto `#F8F7FA`, reloj Santo Domingo 12h, soporte para conmutación a tema oscuro `#101218` y alto contraste)*

```
+----------------------------------------------------------------------------------------------------+
|  [⚡ CheckIn Quiosco]       Sucursal Principal — Terminal #02             [☀️ Modo Claro] [🇩🇴 08:30 AM]|
+----------------------------------------------------------------------------------------------------+
|                                                                                                    |
|                                         08:30:45 AM                                                |
|                                 Martes, 11 de Noviembre 2026                                       |
|                                                                                                    |
|                                   +-----------------------+                                        |
|                                   |  /-----------------\  |                                        |
|                                   |  |     CÁMARA      |  |                                        |
|                                   |  |  BIOMÉTRICA HD  |  |                                        |
|                                   |  |                 |  |                                        |
|                                   |  |   [ Marco Guía  |  |                                        |
|                                   |  |     Esmeralda ] |  |                                        |
|                                   |  \-----------------/  |                                        |
|                                   +-----------------------+                                        |
|                                     Posiciónate frente a                                           |
|                                    la cámara para marcar                                           |
|                                                                                                    |
|                             [ O marcar con tu Código PIN o QR ]                                    |
|                                                                                                    |
+----------------------------------------------------------------------------------------------------+
| FEEDBACK DE ÉXITO (Overlay animado durante 3 segundos con confirmación auditiva):                  |
|  ✅ ¡Entrada Registrada Exitosamente!                                                              |
|  Colaborador: Carlos Manuel Santana · 08:30 AM · Sucursal Principal · Puntual                       |
+----------------------------------------------------------------------------------------------------+
```

- **Especificaciones del Quiosco:**
  - **Fondo Primario:** `#F8F7FA` (Canvas limpio, moderno y anti-reflejos).
  - **Reloj Digital Hero:** Formato 12 horas con indicador `AM/PM`, tipografía monoespaciada `tabular-nums` de 64px (`text-6xl font-black text-[#2F2B3D]`).
  - **Visor Facial:** Contenedor centrado de $360 \times 360\text{ px}$ con borde esmeralda circular pulsante (`ring-4 ring-[#28C76F]/80`), guía facial ovalada y detección en vivo.
  - **Accesibilidad y Modos:** Selector discreto en esquina superior derecha para alternar a tema oscuro `#101218` (ideal para recepción en horario nocturno o monitores OLED) y modo de alto contraste con tipografía sobredimensionada.
  - **Feedback Inmediato:** Transición a tarjeta de éxito con avatar, nombre, hora exacta y reproducción de tono sonoro de 440 Hz / 880 Hz de confirmación durante 3.0 segundos antes de retornar a reposo.

### 4.7 Aprobación de Marcajes (`/admin/aprobaciones`)

- **Bento de Triage de Marcajes Sospechosos o Pendientes:**
  - Marcajes fuera de geocerca (distancia calculada en metros vs radio permitido).
  - Marcajes con baja confianza biométrica facial ($<80\%$).
  - Marcajes manuales solicitados por empleados con justificante.
- **Tarjetas de Decisión Rápida:** Comparador fotográfico lado a lado (Foto de enrolamiento vs Foto de marcaje en el quiosco), distancia geográfica en mapa miniatura y botones de acción rápida con atajos de teclado: `[A]` Aprobar, `[R]` Rechazar, `[J]` Solicitar Justificante.

### 4.8 Dispositivos y Sucursales (`/admin/dispositivos`)

- **Bento de Terminales en Tiempo Real:**
  - Estado de conectividad de cada quiosco o tablet: Online (Esmeralda `#28C76F`), Inactivo $<10\text{ min}$ (Ámbar `#FF9F43`), Desconectado $>30\text{ min}$ (Coral `#EA5455`).
  - Versión de la app/PWA, nivel de batería, estado de geocerca y token de sincronización activa.
  - Botón para emitir sesión de emparejamiento con código QR dinámico y OTP de 6 dígitos.

---

## 5. Especificación de Componentes Ricos

### 5.1 Tarjetas Bento KPI Pastel

```html
<!-- Componente Bento KPI Card (CheckIn FlyonUI Standard) -->
<div class="relative overflow-hidden rounded-2xl bg-white p-5 border border-[#DBDADE]/60 shadow-[0_2px_9px_rgba(47,43,61,0.06)] transition-all hover:shadow-[0_4px_18px_rgba(47,43,61,0.10)] dark:bg-[#1A1D26] dark:border-[#2C3040]">
  <div class="flex items-center justify-between">
    <span class="text-xs font-semibold uppercase tracking-wider text-[#868393] dark:text-[#A3A8B8]">
      Asistencia Hoy
    </span>
    <!-- Squircle Icon Container Pastel -->
    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EBF9F1] text-[#28C76F] dark:bg-[#10301D] dark:text-[#6EDB95]">
      <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <!-- Lucide UserCheck Icon -->
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
        <circle cx="9" cy="7" r="4" />
        <polyline points="16 11 18 13 22 9" />
      </svg>
    </div>
  </div>
  
  <div class="mt-4 flex items-baseline justify-between">
    <div class="text-3xl font-bold tracking-tight text-[#2F2B3D] tabular-nums dark:text-[#ECEDF2]">
      94.8%
    </div>
    <!-- Delta Badge Pastel -->
    <span class="inline-flex items-center gap-1 rounded-full bg-[#EBF9F1] px-2.5 py-0.5 text-xs font-semibold text-[#146C3A] dark:bg-[#10301D] dark:text-[#6EDB95]">
      <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m18 15-6-6-6 6"/></svg>
      +2.4% vs ayer
    </span>
  </div>
  
  <!-- Micro Barra de Progreso / Capacidad -->
  <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#F4F2FF] dark:bg-[#232733]">
    <div class="h-full rounded-full bg-[#28C76F]" style="width: 94.8%"></div>
  </div>
</div>
```

### 5.2 Filas de Tablas Densas con Avatares y Píldoras Semánticas

- **Dimensiones:** Altura de fila de 52px en escritorio (`py-3`), 48px en móvil compacto.
- **Avatar:** Circunferencia de 32px con borde de 1.5px blanco. Si el colaborador carece de foto, iniciales en negrita de 12px con fondo pastel generado determinísticamente a partir del código de colaborador (`bg-indigo-50 text-indigo-700`, `bg-emerald-50 text-emerald-700`, etc.).
- **Píldoras de Estado Semántico:**
  - *A tiempo / Activo / Aprobado:* `bg-[#EBF9F1] text-[#146C3A] border border-[#28C76F]/20 rounded-full px-2.5 py-0.5 text-xs font-medium`
  - *Tardanza / En Revisión:* `bg-[#FFF5EA] text-[#8A4B00] border border-[#FF9F43]/20 rounded-full px-2.5 py-0.5 text-xs font-medium`
  - *Ausencia / Conflicto / Desconectado:* `bg-[#FCE8E8] text-[#B42318] border border-[#EA5455]/20 rounded-full px-2.5 py-0.5 text-xs font-medium`
  - *Informativo / Turno Asignado:* `bg-[#F4F2FF] text-[#4C3BCF] border border-[#7367F0]/20 rounded-full px-2.5 py-0.5 text-xs font-medium`

---

## 6. Cobertura Explícita de los 5 Estados de UI por Pantalla

| Pantalla / Módulo | 1. Carga (Loading) | 2. Vacío (Empty State) | 3. Error (Error Handling) | 4. Éxito (Success State) | 5. Deshabilitado (Disabled) |
|:---|:---|:---|:---|:---|:---|
| **Dashboard (`/admin`)** | Skeletons de 4 Bento Cards + Skeleton de gráfico semanal de 320px de altura con pulso suave. CLS $\le 0.05$. | Tarjeta Bento central con ilustración de bienvenida: "Sin actividad registrada hoy. Esperando primeros marcajes". | Banner superior rojo suave con código de error y botón `Reintentar conexión` sin recargar ventana. | Toast de sincronización en vivo: "Datos actualizados en tiempo real". | Selector de sucursal atenuado si el usuario tiene rol `SUPERVISOR` asignado a sucursal única. |
| **Asistencia (`/admin/asistencia`)** | Skeleton de 8 filas de tabla con avatares circulares y bloques rectangulares grisáceos idénticos al ancho final. | Ilustración squircle con icono `Clock`: "No se encontraron marcajes para los filtros seleccionados" + Botón `Limpiar filtros`. | Fila de alerta incrustada en tabla: "Fallo al consultar marcajes" + CTA `Reintentar consulta`. | Notificación Toast accesible al aprobar o rectificar marcaje: "Marcaje aprobado correctamente". | Botón de exportación bloqueado con spinner y `aria-disabled="true"` mientras se genera el reporte. |
| **Turnos (`/admin/turnos`)** | Grilla de 7 columnas con 3 bloques esqueletados por columna respetando las dimensiones de los turnos reales. | Grilla vacía con mensaje en cada columna: "Sin turnos asignados para este día" + Botón suave `[+] Añadir turno`. | Cuadro de diálogo modal no destructivo: "No fue posible guardar la asignación" con conservación íntegra del formulario. | Resaltado verde sutil de 1s en la celda del turno recién asignado o modificado + Toast de confirmación. | Días pasados con fondo atenuado (`bg-muted/10`) y cursor `not-allowed` si la política prohíbe editar historial. |
| **Nómina (`/admin/nomina`)** | Skeletons de las 5 tarjetas financieras Bento + 5 filas de colaboradores en la tabla de prenómina. | Vista limpia: "No se ha generado nómina para el período seleccionado" + CTA `Generar Pre-Nómina`. | Alerta roja en Bento: "Error de cálculo fiscal TSS/DGII" + Botón `Recalcular Período`. | Toast y descarga inmediata al exportar archivo bancario TXT o PDF: "Nómina exportada exitosamente". | Botón "Aprobar Nómina Definitiva" deshabilitado si existen marcajes en estado `PENDING` pendientes de triage. |
| **Quiosco Físico (`/quiosco`)** | Anillo de carga giratorio esmeralda de 64px sobre el visor de cámara mientras inicializa WebRTC. | Mensaje en visor: "Alinee su rostro dentro del marco guía para iniciar marcaje". | Marco de cámara en rojo coral pulsante con audio suave de alerta: "Rostro no reconocido. Intente con su PIN". | Pantalla de confirmación completa durante 3s: Nombre, Avatar, Hora exacta, Tono auditivo de éxito. | Botones de marcaje manual temporalmente deshabilitados durante el procesamiento del token biométrico. |
| **Colaboradores (`/admin/empleados`)** | Skeleton de tabla con avatares y píldoras simuladas. | Ilustración de equipo: "No hay colaboradores registrados en esta sucursal" + CTA primario `+ Registrar Colaborador`. | Notificación de error en toast al fallar actualización de perfil con opción `Reintentar`. | Toast de éxito verde: "Colaborador enrolado exitosamente con invitación enviada". | Campo de cédula bloqueado y con candado tras la verificación oficial y registro en TSS. |

---

## 7. Design System Aplicado y Tokens

### 7.1 Tokens Semánticos Canónicos (CSS Custom Properties)

```css
:root {
  color-scheme: light dark;

  /* ==========================================================================
     CANVAS, SUPERFICIES Y BORDES (TEMA CLARO CÁLIDO FLYONUI)
     ========================================================================== */
  --bg-app: #F8F7FA;                 /* Canvas cálido institucional */
  --bg-surface: #FFFFFF;             /* Superficie de tarjetas Bento y modales */
  --bg-surface-subtle: #F4F2FF;      /* Fondos interactivos suaves */
  --bg-surface-muted: #EEF0F4;       /* Encabezados de tablas y separadores */
  --border-default: #DBDADE;         /* Borde sutil 1px con opacidad controlada */
  --border-subtle: #E8E7EA;

  /* ==========================================================================
     TIPOGRAFÍA Y CONTRASTES DE TEXTO
     ========================================================================== */
  --text-headings: #2F2B3D;          /* Títulos principales (Contraste 12.8:1) */
  --text-body: #4B465C;              /* Texto regular de lectura (Contraste 7.2:1) */
  --text-muted: #868393;             /* Metadatos, etiquetas y captions */
  --text-disabled: #B4B2BC;          /* Textos inactivos */

  /* ==========================================================================
     PALETA DE MARCA BASE (ROYAL VIOLET / INDIGO CORPORATIVO)
     ========================================================================== */
  --brand: #4C3BCF;                  /* Acento principal CheckIn */
  --brand-hover: #3D2EB0;            /* Estado hover en botones CTA */
  --brand-contrast: #FFFFFF;         /* Texto sobre fondos brand */
  --brand-soft: #F4F2FF;             /* Píldoras activas y fondos de menú */
  --ring: #4C3BCF;                   /* Anillo de enfoque accesible focus-visible */

  /* ==========================================================================
     ESTADOS FUNCIONALES SEMÁNTICOS (PASTEL + ALTO CONTRASTE)
     ========================================================================== */
  --success: #146C3A;                /* Verde Esmeralda Accesible WCAG (4.8:1) */
  --success-bg: #EBF9F1;             /* Fondo pastel para píldoras y badges */
  --warning: #8A4B00;                /* Ámbar Dorado Oscuro (Contraste 5.1:1) */
  --warning-bg: #FFF5EA;             /* Fondo pastel para advertencias */
  --error: #B42318;                  /* Rojo Coral Intenso (Contraste 5.4:1) */
  --error-bg: #FCE8E8;               /* Fondo pastel para errores y ausencias */
  --info: #1F5FA8;                   /* Azul Marino Operativo (Contraste 5.2:1) */
  --info-bg: #E8F1FB;                /* Fondo pastel para turnos regulares */

  /* ==========================================================================
     ELEVACIÓN, SOMBRAS Y CURVATURA
     ========================================================================== */
  --radius-card: 16px;               /* rounded-2xl */
  --radius-button: 12px;             /* rounded-xl */
  --radius-pill: 9999px;             /* rounded-full */
  --shadow-card: 0 2px 9px rgba(47, 43, 61, 0.06), 0 0 2px rgba(47, 43, 61, 0.04);
  --shadow-dropdown: 0 4px 18px rgba(47, 43, 61, 0.12);
  --shadow-drawer: -4px 0 24px rgba(47, 43, 61, 0.16);
}

/* ==========================================================================
   MODO OSCURO INMERSIVO (#101218)
   ========================================================================== */
@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --bg-app: #101218;
    --bg-surface: #1A1D26;
    --bg-surface-subtle: #232733;
    --bg-surface-muted: #2C3040;
    --border-default: #2C3040;
    --border-subtle: #363B4E;

    --text-headings: #ECEDF2;
    --text-body: #A3A8B8;
    --text-muted: #6B7085;
    --text-disabled: #4B4F60;

    --brand: #9D8FFF;
    --brand-hover: #B3A8FF;
    --brand-contrast: #101218;
    --brand-soft: #262145;
    --ring: #9D8FFF;

    --success: #6EDB95;
    --success-bg: #10301D;
    --warning: #F5B84A;
    --warning-bg: #3A2A0C;
    --error: #FF8A80;
    --error-bg: #3D1715;
    --info: #7CB8FF;
    --info-bg: #0F2740;

    --shadow-card: 0 0 0 1px var(--border-default);
    --shadow-dropdown: 0 4px 20px rgba(0, 0, 0, 0.5);
    --shadow-drawer: -4px 0 30px rgba(0, 0, 0, 0.7);
  }
}

:root[data-theme="dark"] {
  --bg-app: #101218;
  --bg-surface: #1A1D26;
  --bg-surface-subtle: #232733;
  --bg-surface-muted: #2C3040;
  --border-default: #2C3040;
  --border-subtle: #363B4E;

  --text-headings: #ECEDF2;
  --text-body: #A3A8B8;
  --text-muted: #6B7085;
  --text-disabled: #4B4F60;

  --brand: #9D8FFF;
  --brand-hover: #B3A8FF;
  --brand-contrast: #101218;
  --brand-soft: #262145;
  --ring: #9D8FFF;

  --success: #6EDB95;
  --success-bg: #10301D;
  --warning: #F5B84A;
  --warning-bg: #3A2A0C;
  --error: #FF8A80;
  --error-bg: #3D1715;
  --info: #7CB8FF;
  --info-bg: #0F2740;

  --shadow-card: 0 0 0 1px var(--border-default);
  --shadow-dropdown: 0 4px 20px rgba(0, 0, 0, 0.5);
  --shadow-drawer: -4px 0 30px rgba(0, 0, 0, 0.7);
}
```

### 7.2 Soporte de Personalización Multi-Tenant (Branding Dinámico)

Para empresas cliente que requieran personalizar el acento institucional de CheckIn:
- La aplicación inyecta en el elemento raíz un bloque de estilo calculado:
  ```html
  <style>
    :root {
      --brand: var(--tenant-primary-color, #4C3BCF);
      --brand-hover: var(--tenant-hover-color, #3D2EB0);
      --brand-soft: color-mix(in srgb, var(--brand) 10%, transparent);
      --ring: var(--brand);
    }
  </style>
  ```
- *Regla de Accesibilidad:* La plataforma valida el ratio de contraste del color del tenant contra blanco (`#FFFFFF`) y fondo oscuro (`#101218`). Si el ratio es inferior a 4.5:1, se auto-calibra la luminosidad para mantener la certificación WCAG 2.1 AA.

---

## 8. Checklist de Accesibilidad WCAG 2.1 AA

- [x] **Relación de Contraste Cromático $\ge 4.5:1$:**
  - Encabezados `#2F2B3D` sobre fondo `#F8F7FA` (12.8:1) y sobre blanco `#FFFFFF` (14.2:1).
  - Texto de lectura `#4B465C` sobre fondo `#F8F7FA` (7.2:1).
  - Verde de éxito `#146C3A` sobre blanco (5.8:1) y sobre `#EBF9F1` (4.8:1).
  - Ámbar de advertencia `#8A4B00` sobre blanco (6.1:1) y sobre `#FFF5EA` (5.1:1).
  - Coral de peligro `#B42318` sobre blanco (6.5:1) y sobre `#FCE8E8` (5.4:1).
- [x] **Foco por Teclado Visible (`focus-visible`):**
  - Todo elemento interactivo (botones, enlaces, filas seleccionables, inputs) cuenta con la clase obligatoria `focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus:outline-none`.
- [x] **Independencia del Color:**
  - Ningún estado depende únicamente del color. Las píldoras incorporan iconos de apoyo y texto explícito ("A tiempo", "Tardanza 15m", "Exceso 44h").
- [x] **Jerarquía de Encabezados Semánticos:**
  - Estructura `h1` único por página, seguido de `h2` para secciones Bento y `h3` para títulos de tarjeta.
- [x] **Atributos y Roles ARIA:**
  - Tablas con `role="table"`, encabezados con `scope="col"` y celdas numéricas con `aria-label`.
  - Drawer lateral con `role="dialog"`, `aria-modal="true"` y trampero de foco con cierre mediante tecla `Escape`.
  - Toasts de feedback con `role="status"` y `aria-live="polite"`.
- [x] **Cifras Numéricas Tabulares:**
  - Todo monto monetario en pesos dominicanos (DOP), porcentaje y hora utiliza `tabular-nums` para lectura no distorsionada por sintetizadores de voz y personas con baja visión.

---

## 9. Responsive y Adaptación Tablet / Mobile

### 9.1 Matriz de Breakpoints y Layouts

| Dispositivo / Viewport | Breakpoint Tailwind | Sidebar (Navegación) | Layout Bento | Tablas de Datos | Drawer de Nómina |
|:---|:---|:---|:---|:---|:---|
| **Móvil (< 640px)** | `default` | Oculto. Sustituido por Bottom Navigation flotante (5 destinos principales) y Drawer hamburguesa. | 1 columna vertical apilada. | Vista modo tarjeta colapsable (Card View) con avatar, nombre, hora y píldora de estado. | Modal a pantalla completa (`w-full h-full inset-0`) con scroll vertical. |
| **Tablet (640px - 1024px)** | `sm:` y `md:` | Oculto o Sidebar colapsado a solo iconos (72px). Barra superior accesible con botón de expansión. | 2 columnas simétricas con tarjetas Bento combinadas (span-2). | Tabla con scroll horizontal suave (`overflow-x-auto`) con columnas clave fijas (Nombre y Estado). | Drawer lateral al 80% del ancho de la pantalla (`w-[80vw] max-w-lg`). |
| **Escritorio (> 1024px)** | `lg:` y `xl:` | **Sidebar fijo de 260px** siempre visible con grupos en mayúsculas y badges numéricos. | 4 columnas modulares (Layout Bento fluido con spans de 1, 2 o 4 columnas). | Tabla densa completa con todas las columnas visibles, filtros y toolbar horizontal. | Drawer lateral deslizante de alta densidad (`w-[560px]`) con velo translúcido sobre la tabla. |

---

## 10. Necesidades de Datos para el Arquitecto

Para alimentar de forma óptima los componentes UI aquí diseñados, el Arquitecto de Software y el Backend Developer deberán exponer los siguientes contratos y endpoints:

1. **Agregados para Bento Cards del Dashboard (`GET /api/admin/dashboard/summary`):**
   - Retorno en una sola consulta de: Total Colaboradores activos, Presentes hoy, Tardanzas registradas, Horas extras acumuladas en la semana, y array de distribución horaria de los últimos 7 días para Recharts.
2. **Feed en Tiempo Real de Asistencia (`GET /api/admin/punches/live`):**
   - Soporte para polling ligero o SSE con payload de los últimos marcajes: `id`, `employeeName`, `employeeAvatarUrl`, `branchName`, `punchType` (IN/OUT), `timestamp`, `status` (APPROVED, PENDING, REJECTED).
3. **Consulta de Planificación Semanal en 7 Columnas (`GET /api/admin/shifts/week?startDate=YYYY-MM-DD`):**
   - Array estructurado por días (Lunes a Domingo) con la lista de turnos asignados a cada colaborador, incluyendo flags precalculados de negocio:
     - `isOvertimeRisk: boolean` (si el colaborador acumula $>44\text{ horas}$ ordinarias en la semana).
     - `hasOverlapConflict: boolean` (si existen dos turnos que colisionan en horario para el mismo colaborador).
4. **Endpoint de Pre-Nómina y Desglose Individual (`GET /api/admin/payroll/summary` y `GET /api/admin/payroll/breakdown/:employeeId`):**
   - Resumen financiero global: Salarios Brutos, Totales TSS (AFP 2.87% y SFS 3.04%), Retención ISR DGII acumulada y Neto total.
   - Detalle individual para el Drawer: Salario base, desglose detallado de horas ordinarias, horas extras al 35% (Art. 203 CT), horas extras al 100% (Art. 205 CT), horas nocturnas al 15% (Art. 204 CT), cálculo exacto de AFP, SFS e ISR.
5. **Configuración de Tenant y Branding (`GET /api/admin/tenant/settings`):**
   - Datos para inyección de tema: `companyName`, `logoUrl`, `brandColorHex` (opcional), `timezone` (por defecto `America/Santo_Domingo`).

---

Diseño UX listo para el arquitecto.

# Sistema de Diseño y Guía de Dirección de Arte — CheckIn (Inspirado en FlyonUI Dashboard)

> **Documento Canónico de Dirección de Arte e Interfaz Visual**  
> **Estado:** Aprobado para Implementación Inmediata  
> **Responsable:** Dirección Creativa & Arte — Tête Creative Agency  
> **Destinatarios:** Product Owner, UX Designer, Frontend Developer, QA Engineer  

---

## 1. Diagnóstico Creativo y Calibración Epistémica

1. `[Seguro]` La insatisfacción del cliente con las iteraciones previas radica en la falta de jerarquía visual profunda, paletas cromáticas deslavadas y una estructura plana sin ritmo ni micro-componentes de valor agregado.
2. `[Seguro]` El referente **FlyonUI Dashboard Template** resuelve exactamente esta dolencia mediante:
   - Una arquitectura de canvas cálido (`#F8F7FA`) sobre tarjetas blancas con elevación suave (`0 2px 9px rgba(47, 43, 61, 0.06)`).
   - Un acento cromático sofisticado en **Royal Violet / Indigo (`#7367F0`)** y **Electric Teal (`#00CFDD`)**, complementado con estados funcionales bien contrastados (Esmeralda `#28C76F` y Coral `#EA5455`).
   - Micro-tarjetas KPI con métricas condensadas, micro-gráficos embebidos (sparklines, barras semanales, semicírculos radiales) y listas enriquecidas con avatares e insignias redondeadas.
3. `[Probable]` La adopción de esta interfaz elevará la percepción del software de "herramienta utilitaria de registro" a "suite corporativa de Workforce Intelligence", alineándose con el perfil del comprador dominicano (Directores de RRHH, Contralores y CEOs).
4. `[Especulando]` Una interfaz con este nivel de pulido reducirá la fricción en la capacitación de supervisores de sucursal en un 35% y acelerará la aprobación de nómina preliminar al presentar los datos críticos sin saturación cognitiva.

---

## 2. ADN Estético y Filosofía Visual

### 2.1 Eje Conceptual: "Precisión Limpia y Elegancia Operativa"
CheckIn no es solo un reloj de control; es el pulso en tiempo real del capital humano de una empresa. La interfaz debe proyectar:
- **Claridad Quirúrgica:** Cada número, delta y porcentaje debe leerse en menos de 500 ms.
- **Calidez y Modernidad:** Cero grises corporativos fríos de los años 2000. Canvas luminoso, acentos púrpuras vibrantes y bordes redondeados con radio generoso (`rounded-2xl` / 16px).
- **Jerarquía Modular:** La información se organiza en tarjetas auto-contenidas con bordes casi imperceptibles y sombras de dispersión amplia.

---

## 3. Tokens de Diseño y Sistema Cromático

### 3.1 Paleta de Color Principal (Tailwind CSS v4)

| Token Semántico | Hex | Clase Sugerida / Arbitraria | Uso en CheckIn |
| :--- | :--- | :--- | :--- |
| **Canvas Background** | `#F8F7FA` | `bg-[#F8F7FA]` | Fondo general de la aplicación |
| **Card Surface** | `#FFFFFF` | `bg-white` | Contenedores de KPIs, tablas y gráficas |
| **Card Border** | `#DBDADE` | `border-[#DBDADE]/60` | Delimitación sutil (1px) |
| **Primary (Royal Indigo)** | `#7367F0` | `text-[#7367F0]`, `bg-[#7367F0]` | Botones CTA primarios, ítem activo de navegación, barras clave |
| **Primary Light / Tint** | `#F4F2FF` | `bg-[#7367F0]/10` o `bg-[#F4F2FF]` | Fondos de selección, píldoras activas en menú lateral |
| **Secondary (Cyan/Teal)** | `#00CFDD` | `text-[#00CFDD]`, `bg-[#00CFDD]` | Métricas secundarias, barras comparativas, gráficos duales |
| **Secondary Tint** | `#E0F7FA` | `bg-[#00CFDD]/10` | Badges de turno programado, filtros secundarios |
| **Success (Esmeralda)** | `#28C76F` | `text-[#28C76F]`, `bg-[#28C76F]` | Marcaje puntual, colaboradores presentes, dispositivos online |
| **Success Tint** | `#EBF9F1` | `bg-[#28C76F]/12` | Chips de estado "A tiempo", deltas positivos |
| **Warning (Ámbar Dorado)** | `#FF9F43` | `text-[#FF9F43]`, `bg-[#FF9F43]` | Tardanzas leves, horas extras pendientes de aprobación |
| **Warning Tint** | `#FFF5EA` | `bg-[#FF9F43]/12` | Chips de estado "Tardanza", avisos preventivos |
| **Danger (Coral)** | `#EA5455` | `text-[#EA5455]`, `bg-[#EA5455]` | Ausencias injustificadas, dispositivos desconectados, fallos faciales |
| **Danger Tint** | `#FCE8E8` | `bg-[#EA5455]/12` | Chips de estado "Ausente / Rechazado", deltas negativos |
| **Dark Text (Headings)** | `#2F2B3D` | `text-[#2F2B3D]` | Títulos principales, cifras KPI en negrita |
| **Muted Text (Body)** | `#4B465C` | `text-[#4B465C]` | Subtítulos, etiquetas, texto descriptivo |
| **Subtle Text (Captions)** | `#868393` | `text-[#868393]` | Metadatos secundarios, placeholders, marcas temporales |

### 3.2 Elevación, Bordes y Curvatura

- **Radios de Borde:**
  - Contenedores / Tarjetas principales: `rounded-2xl` (16px)
  - Botones, Inputs, Ítems de menú: `rounded-xl` (12px)
  - Badges, Tags, Avatares: `rounded-full` (9999px)
  - Contenedores de iconos de KPI: `rounded-xl` (12px)
- **Sombras:**
  - `card-shadow`: `box-shadow: 0 2px 9px rgba(47, 43, 61, 0.06), 0 0 2px rgba(47, 43, 61, 0.04);`
  - `dropdown-shadow`: `box-shadow: 0 4px 18px rgba(47, 43, 61, 0.12);`

### 3.3 Tipografía y Jerarquía Textual

- **Familia Tipográfica:** `Public Sans` o `Inter` como estándar Sans-serif sans fallbacks limpios.
- **Cifras Numéricas:** Siempre `tabular-nums` con peso `font-bold` (`font-weight: 700`) para garantizar alineación visual perfecta de horas, porcentajes y totales.
- **Categorías del Sidebar:** `text-[11px] font-semibold text-[#868393] uppercase tracking-wider px-4 pt-5 pb-2`.
- **Cifras de KPIs:** `text-2xl lg:text-3xl font-bold text-[#2F2B3D] tracking-tight`.

---

## 4. Arquitectura de Layout y Navegación

### 4.1 Barra Lateral (Sidebar) — 260px de Ancho Fijo

```
+--------------------------------------------------+
| [⚡ Logo CheckIn] CheckIn                        |
|    Workforce & Access Management                 |
+--------------------------------------------------+
| PRINCIPAL                                        |
|  [LayoutDashboard] Dashboard             [ 5 ]   | <- Activo: bg-[#7367F0]/10 text-[#7367F0]
|                                                  |
| OPERACIONES Y ASISTENCIA                         |
|  [Clock] Marcajes en Vivo                 [Live] |
|  [CalendarRange] Turnos y Horarios               |
|  [UserCheck] Aprobación de Marcajes      [ 12 ]  | <- Badge coral/alerta
|  [FileSpreadsheet] Nómina y Horas Extras         |
|                                                  |
| INFRAESTRUCTURA & TERMINALES                     |
|  [Tablet] Quioscos y Dispositivos        [ 8/8 ] |
|  [ScanFace] Validación Biométrica                |
|  [QrCode] Onboarding y Enrolamiento              |
|                                                  |
| AUDITORÍA & REPORTES                             |
|  [BarChart3] Reportes de Puntualidad             |
|  [ShieldAlert] Incidencias y Auditoría           |
|                                                  |
| CONFIGURACIÓN                                    |
|  [Settings] Parámetros de Empresa                |
|  [Users] Empleados y Departamentos               |
+--------------------------------------------------+
```

- **Comportamiento del Ítem Activo:** Píldora redondeada `rounded-xl`, fondo `#7367F0` con 10% de opacidad (`bg-[#7367F0]/10`), texto e icono en `#7367F0` con peso `font-semibold`.
- **Insignias de Contador:** Píldora compacta `px-2 py-0.5 rounded-full text-[11px] font-bold text-white bg-[#7367F0]` (o en rojo coral `#EA5455` para tareas urgentes como marcajes pendientes de aprobación).

### 4.2 Barra Superior Flotante (Header Bar)

Una barra blanca limpia con radio `rounded-2xl`, borde tenue y sombra suave, separada del borde superior:
- **Buscador Rápido:** Icono de lupa `lucide-react` + input estilizado con atajo de teclado (`⌘K` o `Ctrl+K`), texto "Buscar colaborador, cédula, turno o dispositivo...".
- **Selector de Empresa / Sucursal:** Menú desplegable para operaciones multi-sucursal (ej. "Sucursal Piantini ⌄").
- **Herramientas Rápidas:**
  - Selector de Modo Oscuro/Claro (`Sun` / `Moon`).
  - Indicador de estado de sincronización (Punto verde pulsante "En vivo").
  - Campana de Notificaciones con badge rojo de alertas no leídas.
  - Perfil del Usuario: Avatar circular con anillo de estado y nombre del supervisor/admin.

---

## 5. Mapeo y Adaptación del Dashboard FlyonUI a CheckIn

A continuación se traduce cada componente visible en la referencia al dominio de asistencia laboral de CheckIn:

### 5.1 Fila Superior: Micro-Tarjetas de Métricas Condensadas

| Referencia FlyonUI | Componente Adaptado en CheckIn | Valor Típico | Micro-Visualización |
| :--- | :--- | :--- | :--- |
| **Card 1 (Profit + Bars)** | **Presentes Hoy (Asistencia Activa)** | **148 / 160** `text-[#2F2B3D]` | Mini gráfico de 5 barras (L M M J V) mostrando el % de asistencia de la semana |
| **Card 2 (Sales + Radial)** | **Índice de Puntualidad Global** | **94.2%** `text-[#7367F0]` | Semicírculo radial de progreso en púrpura y cian con meta del 95% |
| **Card 3 (Icon + Transactions)** | **Tardanzas del Día** | **8** `text-[#FF9F43]` | Contenedor de icono `Clock` ámbar, delta comparativo `+2 vs ayer` |
| **Card 4 (Icon + Order)** | **Ausencias Injustificadas** | **4** `text-[#EA5455]` | Contenedor de icono `UserX` coral, delta `-50% vs lunes pasado` |
| **Card 5 (Icon + Profit)** | **Horas Extras Pendientes** | **34.5 hrs** `text-[#7367F0]` | Contenedor de icono `Hourglass` violeta, desglose 35% y 100% Código RD |
| **Card 6 (Icon + Payments)** | **Quioscos Conectados** | **8 / 8 Online** `text-[#28C76F]` | Contenedor de icono `Tablet` verde, badge `100% Operativo` |

### 5.2 Fila Central: Analítica Predictiva y Comparativa

#### A. Tarjeta Izquierda (1/3 ancho): "Cumplimiento por Departamento" (Adaptación de *Total Earning*)
- **Cabecera:** Título "Cumplimiento por Departamento" + Kebab menu (`MoreVertical`).
- **Métrica Principal:** `89.4% Asistencia Promedio` con badge verde `+3.2% vs mes anterior`.
- **Lista de Filas:**
  - Cada fila tiene el avatar/icono circular del departamento:
    - *Logística y Almacén*: `98.1% Asistencia` con barra de progreso horizontal en verde esmeralda.
    - *Atención al Cliente*: `91.5% Asistencia` con barra horizontal en violeta.
    - *Administrativo*: `86.0% Asistencia` con barra horizontal en ámbar.
    - *Ventas y Ruta*: `82.4% Asistencia` con barra horizontal en coral.

#### B. Tarjeta Central (1/3 o 2/3 ancho): "Curva de Entradas vs Salidas" (Adaptación de *Total Revenue*)
- **Gráfica de Columnas Duales / Divergentes:**
  - Eje horizontal: Franjas horarias (06:00, 07:00, 08:00, 09:00, 10:00, 11:00...).
  - Columnas violetas (`#7367F0`): Entradas registradas (A tiempo).
  - Columnas cian/teal (`#00CFDD`): Entradas con tolerancia / tardanzas.
  - Leyenda superior con pills interactivas de filtro: `● Hoy` vs `● Promedio 30 días`.

#### C. Tarjeta Derecha: "Meta de Horas Regulares Semanales" (Adaptación del Gauge Circular)
- **Arco Radial de Progreso:** Anillo segmentado al `78% de horas laboradas del ciclo de nómina`.
- **Resumen al Pie:**
  - Píldora violeta: `Horas Regulares: 3,420 hrs`.
  - Píldora cian: `Horas Extras 35%: 142 hrs`.

### 5.3 Fila Inferior: Registro en Vivo y Control Operativo

#### A. "Últimos Marcajes en Vivo" (Live Stream) (Adaptación de *Transactions*)
- Lista en tiempo real de los últimos registros emitidos por los colaboradores:
  - **Avatar:** Foto circular del colaborador o iniciales con color según departamento.
  - **Información:** Nombre completo (`font-semibold text-slate-800`), turno asignado y sucursal (`text-xs text-slate-400`).
  - **Método de Marcaje:** Icono de `Face ID` (reconocimiento facial) o `Tablet` (Quiosco PIN/OTP).
  - **Hora y Badge:** `07:58 AM` con píldora verde `A Tiempo`, o `08:18 AM` con píldora ámbar `Tardanza (18m)`.

#### B. "Auditoría de Inconsistencias y Aprobaciones" (Adaptación de *Earning Report*)
- Resumen de solicitudes que requieren acción del supervisor:
  - Marcajes sin salida registrada (olvidos de ponche).
  - Marcajes fuera de geocerca permitida.
  - Selfies con baja coincidencia facial (< 80%).
  - Botón de acción directa: `[Revisar y Aprobar (12)]` en botón primario púrpura suave.

#### C. "Estado de Terminales y Dispositivos" (Adaptación de *Order Statistics*)
- Donut radial con estado de los quioscos físicos de las sucursales:
  - 8 Dispositivos En Línea (100% verde).
  - Último latido (*heartbeat*) recibido hace menos de 60 segundos.
  - Métricas de batería y conexión WiFi/4G.

---

## 6. Especificaciones de Componentes Tailwind CSS v4 para Desarrolladores

### 6.1 Contenedor de Tarjeta Estándar
```html
<div class="bg-white rounded-2xl p-5 border border-[#DBDADE]/50 shadow-[0_2px_9px_rgba(47,43,61,0.06)] hover:shadow-[0_4px_16px_rgba(47,43,61,0.1)] transition-all duration-200">
  <!-- Contenido -->
</div>
```

### 6.2 Micro-Tarjeta KPI Compacta
```html
<div class="bg-white rounded-2xl p-5 border border-[#DBDADE]/50 shadow-[0_2px_9px_rgba(47,43,61,0.06)] flex flex-col justify-between">
  <div class="flex items-center justify-between mb-3">
    <div class="w-10 h-10 rounded-xl bg-[#7367F0]/10 text-[#7367F0] flex items-center justify-center font-bold">
      <lucide-user-check class="w-5 h-5" />
    </div>
    <button class="text-[#868393] hover:text-[#2F2B3D] transition-colors p-1">
      <lucide-more-vertical class="w-4 h-4" />
    </button>
  </div>
  <div>
    <span class="text-xs font-semibold text-[#868393] uppercase tracking-wide">Presentes Hoy</span>
    <div class="flex items-baseline gap-2 mt-1">
      <span class="text-2xl font-bold text-[#2F2B3D] tracking-tight">148</span>
      <span class="text-xs text-[#868393]">/ 160 esperados</span>
    </div>
  </div>
  <div class="mt-3 flex items-center gap-1.5 text-xs font-semibold text-[#28C76F]">
    <lucide-trending-up class="w-3.5 h-3.5" />
    <span>+4.2% vs semana anterior</span>
  </div>
</div>
```

### 6.3 Píldoras de Estado (Badges Semánticos)
```html
<!-- A Tiempo / Aprobado -->
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#28C76F]/12 text-[#28C76F]">
  <span class="w-1.5 h-1.5 rounded-full bg-[#28C76F]"></span>
  A Tiempo
</span>

<!-- Tardanza / Pendiente -->
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FF9F43]/12 text-[#FF9F43]">
  <span class="w-1.5 h-1.5 rounded-full bg-[#FF9F43]"></span>
  Tardanza (+15m)
</span>

<!-- Ausente / Alerta -->
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EA5455]/12 text-[#EA5455]">
  <span class="w-1.5 h-1.5 rounded-full bg-[#EA5455]"></span>
  Ausencia Injustificada
</span>
```

### 6.4 Fila de Tabla / Lista de Marcajes con Avatar
```html
<div class="flex items-center justify-between py-3 px-2 border-b border-[#DBDADE]/30 hover:bg-[#F8F7FA]/70 transition-colors rounded-xl">
  <div class="flex items-center gap-3">
    <div class="relative">
      <div class="w-10 h-10 rounded-full bg-[#7367F0]/10 text-[#7367F0] font-bold flex items-center justify-center text-sm">
        JR
      </div>
      <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-[#28C76F] ring-2 ring-white"></span>
    </div>
    <div>
      <h4 class="text-sm font-semibold text-[#2F2B3D]">Juan Rodríguez</h4>
      <p class="text-xs text-[#868393]">Almacén Central • Turno Matutino</p>
    </div>
  </div>
  <div class="flex items-center gap-4">
    <div class="text-right">
      <div class="text-xs font-bold text-[#2F2B3D]">07:54 AM</div>
      <div class="text-[11px] text-[#868393]">Quiosco Tablet #1</div>
    </div>
    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#28C76F]/12 text-[#28C76F]">
      A Tiempo
    </span>
  </div>
</div>
```

---

## 7. Plan de Acción y Reglas de Calidad para el Equipo de Desarrollo

1. **Reemplazo Inmediato de Fondos Grises Genéricos:** Cambiar cualquier fondo gris estándar (`bg-gray-100` o `bg-slate-50` opaco) por el canvas oficial `#F8F7FA`.
2. **Estandarización de Contenedores:** Toda sección de dashboard debe residir en una tarjeta con `rounded-2xl`, borde `#DBDADE]/50` y sombra suave. Prohibidas las tablas desnudas pegadas a los bordes de la ventana.
3. **Sustitución de Acentos Azules Genéricos:** El color corporativo y de acento de CheckIn pasa a ser **Royal Indigo `#7367F0`** con acentos secundarios en **Teal `#00CFDD`**, dejando de lado azules Bootstrap o tonos genéricos sin personalidad.
4. **Micro-interacciones y Espaciado:** Respetar el padding generoso (`p-5` o `p-6`) y alturas compactas para tablas con fuentes de 13-14px.
5. **No Regresión Funcional:** Todos los componentes existentes (filtros de fecha, selectores de turno, exportación a Excel/PDF) deben mantenerse intactos en su lógica interna y ser vestidos bajo este nuevo sistema.

---
*Fin de la Guía de Dirección de Arte — Documento Persistido en Bóveda Obsidian de CheckIn.*

# UX: Módulo de Nómina y Pre-nómina Comercial (/admin/nomina) y Volante Móvil

Fecha: 2026-10-16 · Autor: Diseñador UI/UX · Spec: `docs/specs/nomina.md` (Aprobada formalmente, modo continuo `--auto-approve`)  
Design System: `design-system/checkin/MASTER.md` + Override `design-system/checkin/pages/nomina.md`  
Stack: Next.js 16 (App Router) + React 19 + Tailwind CSS v4 (`@theme inline`) + `lucide-react`. Sin librerías externas de gráficos ni animaciones pesadas.  
Estilo: Minimalism & Swiss Style / Modern Corporate Utility. Diales: variance 3 (sobrio), motion 2 (sutil), density 8 en panel administrativo y density 4 en portal móvil del empleado.  
Tipografía: Hanken Grotesk (`--font-sans`). Cifras e importes en `tabular-nums` obligatorio. Moneda estándar: Peso Dominicano (`DOP` / `RD$`).

---

## 1. Historias Cubiertas

| Historia | Prioridad | Dónde se resuelve en la UI |
|---|---|---|
| **H1** Configuración de periodicidad e ISR | **Must** | P1 (Dashboard de Nómina: chip informativo de configuración activa) y Ajustes de Empresa (`/admin/configuracion`). |
| **H2** Generación y cálculo automatizado | **Must** | P1 (botón "Nuevo Periodo" → D1 modal de generación) y P2 (banner de marcajes aprobados computados, exclusión preventiva de pendientes/rechazados). |
| **H3** Desglose legal dominicano (TSS/ISR/Horas) | **Must** | P2 (tabla y tarjetas de empleados con desglose de Horas Ordinarias, Extras 35%, Extras 100%, Nocturnidad 15%, AFP 2.87%, SFS 3.04%, ISR). |
| **H4** Alertas preventivas sin descuento automático | **Must** | P2 (bloque superior de Alertas Preventivas: tardanzas acumuladas y feriados trabajados detectados sin alteración económica automática). |
| **H5** Validación formal de novedades por RRHH | **Must** | D2 (Diálogo de Novedades: cálculo proporcional minuto a minuto de tardanzas con justificación obligatoria; autorización expresa de feriado trabajado al 100%). |
| **H6** Aprobación y cierre con bloqueo de asistencia | **Must** | D3 (Diálogo de Cierre de Periodo con advertencia de bloqueo irreversible) y P2 (estado CERRADO: badge `success`, controles en solo lectura, bloqueo de edición). |
| **H7** Volantes de pago transparentes línea por línea | **Must** | P3 (Vista administrativa `/admin/nomina/[id]/volante/[empId]`), P4 (Portal móvil del empleado `/empleado/volante/[id]`) y estilos de impresión `@media print`. |
| **H8** Novedades manuales adicionales | **Should** | D2 (Pestaña "Otras Novedades": bonos, comisiones, cuotas de préstamos, anticipos con motivo ≥ 5 caracteres). |
| **H9** Exportación bancaria priorizada y TSS | **Should** | D4 (Diálogo de Exportación en orden estricto: 1. Banreservas TXT, 2. Banco BHD TXT, 3. Banco Popular Dominicano TXT, 4. SUIR TSS, 5. Excel). |
| **H10** Reapertura excepcional auditada | **Could** | D5 (Diálogo de Reapertura Excepcional para SUPER_ADMIN/ADMIN con justificación ≥ 20 caracteres y doble confirmación). |

---

## 2. Flujos de Usuario Mobile-First

Convenciones de actores:  
- **[HR/Admin]** = Gestor de RRHH, Administrador o Super Administrador (acceso a `/admin/nomina`).  
- **[Emp]** = Colaborador / Empleado (acceso exclusivo a su portal y sus propios comprobantes).  
- **[Sup]** = Supervisor operativo (sin acceso a nómina; confidencialidad salarial estricta).

```
Flujo General de Liquidación de Periodo:
[Dashboard /admin/nomina]
       │
       ▼ (Crear Periodo D1)
[Pre-nómina en Borrador /admin/nomina/[id]]
       │
       ├────► Alerta: Marcajes Pendientes ──► Resolver en /admin/asistencia
       │
       ├────► Alerta: Novedades Detectadas ──► Revisar en D2 (Tardanzas / Feriados)
       │                                            │
       │                                            ▼
       │                                      [Validar o Condonar con motivo]
       │
       ▼ (Recalcular si hubo cambios de asistencia)
[Revisión Consolidada y Verificación de Volantes]
       │
       ▼ (Aprobar y Cerrar D3)
[Periodo CERRADO (Inmutable / Solo Lectura)]
       │
       ├────► Exportar Bancos (D4: Banreservas ➔ BHD ➔ Popular)
       │
       └────► Disponibilidad de Volantes Digitales para Empleados (P4)
```

### F1: Gestor de RRHH o Admin genera un nuevo periodo de pre-nómina (H1, H2)
1. **Acceso**: [HR/Admin] ingresa a `/admin/nomina` desde el menú lateral (escritorio) o menú "Más" (móvil).
2. **Identificación**: Visualiza los KPIs de costo y el listado de periodos. Pulsa el botón principal `+ Nuevo Periodo` (`Button primary`, min-h-11).
3. **Parámetros (D1)**:
   - Se abre el diálogo modal D1. El sistema precarga la periodicidad configurada (Quincenal, Semanal o Mensual) y sugiere el rango de fechas inmediato consecutivo (ej. "01/10/2026 al 15/10/2026 - Q1").
   - Muestra el esquema de ISR activo del tenant ("Opción A: Dividido 50/50" u "Opción B: Cierre de Mes").
   - Selecciona "Generar Pre-nómina" (`Button primary`).
4. **Procesamiento**: El botón muestra estado `loading` con spinner accesible ("Compilando marcajes aprobados…").
5. **Resultado**: Redirección automática a `/admin/nomina/[id]` en estado `BORRADOR`. Anuncio de pantalla: "Pre-nómina generada exitosamente con 24 colaboradores".
- **Camino de error**:
  - Si el rango se solapa con un periodo existente: Alert `error` en D1: "El rango seleccionado coincide parcialmente con el periodo Q2 Septiembre 2026. Selecciona fechas no liquidadas."
  - Si no existen empleados activos con esquema salarial: Alert `warning`: "No hay empleados activos configurados con salario en este periodo. Configura los salarios en Empleados."

### F2: Revisión de alertas preventivas y resolución de asistencia (H2, H4)
1. **Detección**: En `/admin/nomina/[id]`, si existen marcajes con estado `PENDING` en el rango de fechas, la cabecera muestra un `Alert warning`:
   - *"Hay 4 marcajes de asistencia pendientes de aprobación en este periodo. Estos registros NO están computados en la pre-nómina."*
   - Acción directa: Botón `secondary` "Revisar en Asistencia" que enlaza a `/admin/asistencia?vista=pendientes&desde=2026-10-01&hasta=2026-10-15`.
2. **Acción**: [HR/Admin] hace clic, aprueba o rechaza los marcajes en el módulo de asistencia y vuelve a la pre-nómina.
3. **Recálculo**: En la pre-nómina pulsa "Recalcular Pre-nómina" (`Button secondary`, ícono `RefreshCw`). El cálculo se refresca incorporando las horas aprobadas.
- **Camino de error**: Si la conexión falla durante el recálculo, se muestra Alert `error`: "No se pudo actualizar el cálculo. Revisa tu conexión a internet e inténtalo nuevamente." El estado anterior permanece intacto.

### F3: Gestión y validación formal de novedades (Tardanzas y Feriados) (H4, H5, H8)
1. **Entrada**: En `/admin/nomina/[id]`, el bloque de novedades muestra badges de alerta:  
   `[AlertTriangle] 3 tardanzas acumuladas por formalizar` · `[Flag] 2 marcajes en feriado pendientes de autorización`.  
   Pulsa "Gestionar Novedades" (`Button secondary` con badge de conteo).
2. **Modal D2 (Pestaña 1 - Tardanzas)**:
   - Visualiza fila a fila las tardanzas consolidadas sobre la tolerancia legal:
     - Colaborador, fecha, turno esperado, hora de entrada registrada y minutos exactos de retraso (ej. "45 minutos").
     - Tarifa por minuto calculada bajo fórmula Art. 138/185/201: `Salario Mensual / 23.83 / 8 / 60` (ej. "RD$ 4.17 / min").
     - Importe exacto proporcional: "RD$ 187.50".
   - Opciones para cada novedad:
     - **Opción A (Aplicar Descuento Legal)**: Selecciona radio "Aplicar descuento", ingresa motivo obligatorio (ej. "Tardanza injustificada sin aviso previo", ≥ 5 caracteres).
     - **Opción B (Condonar / Justificar)**: Selecciona radio "Condonar tardanza", motivo obligatorio (ej. "Constancia médica presentada por emergencia vial"). El descuento pasa a RD$ 0.00.
3. **Modal D2 (Pestaña 2 - Feriados Trabajados)**:
   - Visualiza marcajes en días feriados oficiales (ej. "Día de la Constitución", 06/11):
     - Muestra el colaborador, horas laboradas y el valor del recargo 100% legal: `Salario Diario = Salario Mensual / 23.83` (ej. "+ RD$ 2,000.00").
     - Opciones:
       - **Autorizar Recargo 100% (Art. 205)**: Confirma la necesidad operativa del turno. Requiere nota ("Turno especial de soporte en feriado").
       - **Descartar Recargo**: Si el marcaje fue voluntario no autorizado, se remunera solo a tarifa ordinaria previa justificación escrita.
4. **Modal D2 (Pestaña 3 - Novedades Manuales)**:
   - Permite agregar bonificaciones, incentivos extraordinarios, cuotas de préstamos empresariales o anticipos quincenales.
   - Campos: Empleado, Tipo (`Ingreso` o `Deducción`), Concepto, Monto en RD$ y Justificación (≥ 5 caracteres).
5. **Guardado**: Pulsa "Guardar Novedades" (`Button primary`). D2 se cierra y la pre-nómina actualiza los totales netos.
- **Camino de error**: Si se intenta guardar un descuento sin justificación escrita, el campo se enfoca con contorno `--error` y mensaje de error accesible: "Escribe la justificación legal de la novedad (mínimo 5 caracteres)."

### F4: Aprobación y cierre de periodo con bloqueo inmutable de asistencia (H6)
1. **Iniciación**: [HR/Admin] verifica la lista consolidada y los volantes individuales. Todas las alertas obligatorias están resueltas.
2. **Pulsar Cierre**: Clic en botón "Aprobar y Cerrar Periodo" (`Button primary`, ícono `Lock`).
3. **Diálogo de Confirmación D3**:
   - D3 despliega un resumen exhaustivo del lote: 24 empleados, Total Bruto RD$ 745,200.00, Retenciones TSS RD$ 44,041.32, Retenciones ISR RD$ 32,150.00, Neto a Pagar RD$ 669,008.68.
   - **Advertencia Legal Destacada (`Alert warning`)**: *"Al cerrar este periodo, los marcajes de asistencia entre 01/10/2026 y 15/10/2026 quedarán permanentemente sellados. Ningún usuario podrá modificarlos, aprobarlos ni registrar nuevos marcajes en este rango."*
   - Checkbox obligatorio: `[ ] Comprendo que este cierre es definitivo y bloquea los marcajes de asistencia del periodo.`
   - Botón de confirmación: `Aprobar y Cerrar Definitivamente` (deshabilitado hasta marcar el checkbox).
4. **Ejecución y Bloqueo**:
   - El periodo pasa a estado `CERRADO`.
   - Se crea registro inmutable en `AuditLog` con timestamp, usuario y hash del lote.
   - La pre-nómina se convierte en vista de solo lectura (desaparecen botones de edición y recálculo).
   - Se activa la barrera de negocio `assertPeriodOpen` en asistencia. Si alguien intenta alterar un marcaje en ese rango, recibe error `PERIOD_CLOSED`.
5. **Feedback**: Alert `success` con `role="status"`: "Periodo Q1 Octubre 2026 cerrado con éxito. Asistencia bloqueada e inmutable."

### F5: Exportación de archivos de dispersión bancaria y TSS (H9)
1. **Acceso**: En el periodo cerrado, pulsa "Exportar Lote" (`Button secondary`, ícono `Download`).
2. **Modal D4**:
   - Se despliega el diálogo modal con las opciones presentadas en estricto orden de prioridad técnica:
     1. **Exportar Banreservas TXT** (`Badge info` "Prioridad 1 · Nómina Institucional").
     2. **Exportar Banco BHD TXT** (`Badge neutral` "Prioridad 2 · Multi-crédito Empresarial").
     3. **Exportar Banco Popular TXT** (`Badge neutral` "Prioridad 3 · Pagos Masivos").
     4. **Resumen TSS (SUIR)** (TXT/CSV con estructura de novedades CNSS).
     5. **Sábana General en Excel (.xlsx)** (desglose contable completo).
   - Muestra aviso de validación bancaria: "24 de 24 empleados cuentan con cuenta bancaria activa configurada." (Si faltan cuentas, lista los nombres afectados en un `Alert warning`).
3. **Descarga**: Al hacer clic en el banco deseado, el archivo TXT formateado se descarga inmediatamente en el navegador con nomenclatura estándar (ej. `NOMINA_BANRESERVAS_20261015_Q1.TXT`).

### F6: Colaborador consulta y descarga su volante de pago en móvil (H7)
1. **Acceso Móvil**: [Emp] inicia sesión en CheckIn desde su smartphone (PWA). En el menú de navegación inferior toca "Volantes" (o en "Mi Perfil › Recibos de Pago").
2. **Listado de Recibos**:
   - Observa sus volantes ordenados cronológicamente: "Quincena 1 - Octubre 2026", "Quincena 2 - Septiembre 2026", etc.
   - Cada tarjeta muestra: Periodo, Fecha de pago, Neto cobrado en grande (`text-xl font-bold tabular-nums text-brand`) y badge de estado (`Pagado` `success`).
3. **Detalle del Volante (P4)**:
   - Toca la tarjeta y se abre la vista completa del volante de pago adaptada al viewport móvil (360px).
   - Examina con absoluta claridad:
     - Cabecera: Razón social, RNC, nombre del colaborador, cédula, puesto y cuenta de banco (máscara: `****5678`).
     - **Ingresos**: Salario quincenal regular, Horas Extras 35% detalladas (horas y tarifa), Feriado Trabajado 100% si aplica.
     - **Deducciones**: AFP (2.87%), SFS (3.04%), Retención ISR (con aclaración de base imponible), y línea explícita de Tardanza: *"Tardanza (45 min @ RD$ 4.17/min) = -RD$ 187.50"*.
     - **Neto a cobrar**: Caja destacada con el monto neto final.
4. **Descarga / Impresión**:
   - Botón fijo al pie: "Descargar / Imprimir Comprobante" (`Button secondary`, ícono `Printer`).
   - Al pulsarlo, se dispara la vista de impresión optimizada del navegador (`@media print`), generando un PDF limpio sin barras de navegación ni fondos de pantalla innecesarios.

---

## 3. Pantallas y Componentes

### P1: Dashboard de Nómina (`/admin/nomina`)

#### Vista Móvil (< 640 px - Base 360 px)
- **Top Bar**: 56 px con logotipo CheckIn, nombre de empresa, selector de tema y avatar de usuario.
- **PageHeader**:
  - Título: `Nómina` (h1 `text-2xl font-black text-fg`).
  - Subtítulo: `Pre-nómina comercial, TSS e ISR dominicano.`
  - Botón: `+ Nuevo Periodo` (`Button primary`, ancho 100%, min-h-11, `size-md`).
- **Aviso Informativo de Configuración de Empresa**:
  - `Card p-3 bg-surface border border-border`:
    - Texto: `Frecuencia: Quincenal · ISR: Dividido 50/50 (Opción A)` (`text-xs text-muted font-medium`).
- **Carrusel / Grid de KPIs (1 columna)**:
  - `KpiCard`: Total Bruto Último Periodo (`RD$ 745,200.00`, ícono `Wallet`).
  - `KpiCard`: Neto a Desembolsar (`RD$ 669,008.68`, ícono `CheckCircle2`, tono `success`).
  - `KpiCard`: Empleados en Nómina (`24 colaboradores`, ícono `Users`).
  - `KpiCard`: Retenciones Fiscales TSS/ISR (`RD$ 76,191.32`, ícono `Building2`, tono `neutral`).
- **Sección Periodos Recientes**:
  - Título de sección: `Periodos de Pago` (h2 `text-lg font-bold text-fg`).
  - Lista de tarjetas verticales (`rounded-lg border border-border bg-surface p-4 shadow-card space-y-3`):
    - **Cabecera tarjeta**: Título `Quincena 1 (01/10 - 15/10/2026)` + `Badge` de estado (`Borrador` `warning` o `Cerrado` `success`).
    - **Datos clave**:
      - Empleados: `24 colaboradores` (`text-sm text-muted`).
      - Total Neto: `RD$ 669,008.68` (`text-base font-bold tabular-nums text-fg`).
      - Fecha de corte: `15/10/2026` (`tabular-nums text-sm text-muted`).
    - **Acciones**: Botón `Gestionar Periodo` (`Button secondary`, ancho 100%, min-h-11) que navega a `/admin/nomina/[id]`.
- **Navegación Inferior**: `bottom-nav` fija de 56 px con acceso a Dashboard, Asistencia, Turnos, Empleados y botón "Más" (donde radica Nómina si no es `mobilePrimary`).

#### Vista Escritorio (≥ 1024 px - Ref. 1280 px)
- Contenido integrado en el Shell con Sidebar izquierda (240 px) y Topbar superior (64 px).
- Área de trabajo: ~976 px útiles con `px-8 py-6 space-y-6`.
- **PageHeader**:
  - Título `Nómina` + descripción.
  - Acciones a la derecha: Botón `Ajustes de Nómina` (`Button ghost`, enlace a `/admin/configuracion#nomina`), seguido de `+ Nuevo Periodo` (`Button primary`).
- **Fila de 4 KPIs (`grid-cols-4 gap-4`)**:
  - Tarjetas uniformes con borde, ícono lucide y cifras en `text-3xl font-bold tabular-nums`.
- **Tabla de Periodos (`DataTable`)**:
  - `Card` contenedor con tabla HTML accesible (`<table>`, `<thead>`, `<tbody>`):
    - Columnas:
      1. **Periodo / Rango**: Nombre y fechas `tabular-nums` (ej. "Quincena 1 Octubre · 01/10/2026 - 15/10/2026").
      2. **Frecuencia**: "Quincenal" (`Badge neutral`).
      3. **Colaboradores**: "24 personas" (`tabular-nums`).
      4. **Total Bruto**: `RD$ 745,200.00` (`tabular-nums text-right`).
      5. **Deducciones (TSS/ISR)**: `RD$ 76,191.32` (`tabular-nums text-right text-muted`).
      6. **Total Neto**: `RD$ 669,008.68` (`tabular-nums text-right font-bold text-fg`).
      7. **Estado**: `Badge` con tono e ícono (`Borrador` `warning`, `Cerrado` `success`).
      8. **Acciones**: Botón `Ver Detalle` (`Button secondary size-sm`) y menú contextual (`MoreHorizontal`).

---

### P2: Detalle del Periodo y Pre-nómina (`/admin/nomina/[id]`)

Esta pantalla concentra el motor de cálculo, alertas de inconsistencia de asistencia y la sábana de nómina individualizada.

#### Estructura Jerárquica:
1. **Barra de Navegación de Migas de Pan (Breadcrumbs)**:  
   `Nómina › Quincena 1 (01/10/2026 - 15/10/2026)` + `Badge` de estado (`Borrador` o `Cerrado`).
2. **PageHeader**:
   - Título: `Pre-nómina Comercial Q1 Octubre 2026`.
   - Subtítulo: `Corte del 01 al 15 de octubre 2026 · 24 colaboradores incluidos.`
   - Acciones (según estado):
     - **En Borrador**:
       - `Button ghost`: `Descartar Borrador` (ícono `Trash2`, texto `text-error`).
       - `Button secondary`: `Recalcular` (ícono `RefreshCw`).
       - `Button secondary`: `Gestionar Novedades (5)` (ícono `SlidersHorizontal`).
       - `Button primary`: `Aprobar y Cerrar Periodo` (ícono `Lock`).
     - **En Cerrado**:
       - `Button secondary`: `Exportar Bancos y TSS` (ícono `Download`).
       - `Button ghost`: `Reabrir Periodo` (solo SUPER_ADMIN, ícono `Unlock`).
3. **Bloque de Alertas Preventivas (Alertas Condicionales)**:
   - **Alerta 1 (Marcajes Pendientes en Asistencia)**:
     - `Alert warning` con `AlertTriangle`: *"Existen 4 marcajes de asistencia pendientes de resolución en este periodo. Recuerda que la pre-nómina únicamente computa marcajes aprobados."*
     - Botón interno: `Resolver en Asistencia →` (`Button secondary size-sm`).
   - **Alerta 2 (Novedades de Asistencia no Validadas)**:
     - `Alert warning` con `ClockAlert`: *"Se detectaron 3 tardanzas acumuladas (125 minutos) y 2 asistencias en días feriados sin confirmación de RRHH. Estas horas no generan deducción ni recargo hasta ser validadas."*
     - Botón interno: `Validar Novedades →` (`Button secondary size-sm`).
4. **Resumen Financiero del Periodo (`Card p-4 bg-surface`)**:
   - En móvil: Rejilla 2x2 compacta.
   - En escritorio: Barra horizontal dividida por separadores sutiles `--border`:
     - Bruto Base Ordinario: `RD$ 680,000.00`
     - Horas Extras y Recargos: `+ RD$ 65,200.00`
     - Descuentos y Novedades: `- RD$ 1,850.00`
     - Deducciones TSS (Empleado): `- RD$ 40,232.00`
     - Retenciones ISR (DGII): `- RD$ 34,109.32`
     - **NETO TOTAL A PAGAR**: `RD$ 669,008.68` (`text-xl font-black text-brand tabular-nums`)
5. **Barra de Búsqueda y Filtros Rápidos**:
   - `Input` con ícono `Search` para buscar por nombre o cédula.
   - Filtro segmentado: `Todos (24)` · `Con Novedades (5)` · `Sin Cuenta Bancaria (1)`.
6. **Sábana Consolidada de Colaboradores**:

##### Formato Móvil (< 640 px): Tarjetas de Empleado
Cada colaborador se presenta en una tarjeta estructurada (`rounded-lg border border-border bg-surface p-4 shadow-card space-y-3`):
```
┌────────────────────────────────────────────────────────┐
│ Ana Pérez                                [RD$ 32,450.00]│
│ Cód: EMP-004 · Sucursal Piantini        Neto a Pagar   │
├────────────────────────────────────────────────────────┤
│ Horas trabajadas: 80 h ord. · 6 h extra 35%            │
│ Salario base: RD$ 30,000.00 · Extras: +RD$ 4,200.00    │
│ Deducciones Ley: TSS -RD$ 1,773.00 · ISR -RD$ 0.00     │
├────────────────────────────────────────────────────────┤
│ [Badge warning: Tardanza 45 min por validar]           │
├────────────────────────────────────────────────────────┤
│ [Ver Volante Completo]        [Gestionar Novedad]      │
└────────────────────────────────────────────────────────┘
```
- Botones apilados con altura mínima de 44 px, garantizando accesibilidad táctil.

##### Formato Escritorio (≥ 640 px / 1280 px): Tabla Consolidada (`DataTable`)
Contenedor con desplazamiento horizontal interno (`overflow-x-auto`) respetando que la página nunca tenga scroll horizontal global.
- **Columnas**:
  1. **Colaborador**: Nombre completo (`font-semibold text-fg`), cédula y cargo (`text-xs text-muted`).
  2. **Salario Base**: Sueldo mensual pactado (`tabular-nums text-muted`).
  3. **Horas Computadas**: Horas ordinarias / Extras al 35% / Extras al 100% / Franja Nocturna (`tabular-nums`).
  4. **Ingresos Brutos**: Sueldo regular proporcional + extras devengadas + recargo de feriados + bonificaciones (`tabular-nums font-semibold text-right`).
  5. **Deducciones Ley**: Columna con desglose `AFP (2.87%)` y `SFS (3.04%)` (`tabular-nums text-right text-muted`).
  6. **Retención ISR**: Importe retenido según esquema configurado (`tabular-nums text-right text-muted`).
  7. **Otras Deducciones**: Tardanzas aprobadas minuto a minuto y cuotas de préstamos (`tabular-nums text-right text-muted`).
  8. **Neto a Pagar**: Total líquido resultante (`tabular-nums font-bold text-right text-fg text-base`).
  9. **Novedades**: Badges de estado (`Validado` `success`, `Tardanza pendiente` `warning`, `Feriado pendiente` `warning`).
  10. **Acciones**: Botón `Volante` (`Button ghost size-sm`, ícono `FileText`) y `Editar Novedad` (`Button ghost size-sm`, ícono `Pencil`).

---

### P3 & P4: Volante de Pago / Payslip (Admin y Portal Móvil del Empleado)

El volante de pago es el documento de máxima sensibilidad y transparencia laboral. Cumple con los requisitos del Código de Trabajo de RD y normativas tributarias de la DGII.

#### Estructura Visual del Volante:
- **Contenedor Principal**: `max-w-2xl mx-auto bg-surface border border-border rounded-lg shadow-card p-6 space-y-6 print:border-none print:shadow-none print:p-0 print:max-w-none`.
- **Encabezado Institucional**:
  - Logotipo del tenant + datos fiscales:
    - Razón Social de la Empresa (ej. `Soluciones Comerciales del Caribe, SRL`).
    - RNC: `1-31-98765-4` · Registro Mercantil: `45892-SD`.
    - Dirección física de la sucursal o sede central.
  - Título del Comprobante: `COMPROBANTE DE PAGO DE SALARIO` (h1 `text-xl font-bold uppercase tracking-wide text-fg`).
  - Badge de Estado: `PERIODO CERRADO / PAGADO` (`Badge success`) o `BORRADOR DE PRE-NÓMINA` (`Badge warning`).
- **Datos Generales del Colaborador**:
  - Rejilla de 2 columnas (móvil: 1 columna):
    - Colaborador: `Ana Mercedes Pérez Gómez`
    - Cédula de Identidad: `001-1234567-8`
    - Cargo / Posición: `Especialista de Servicio al Cliente`
    - Departamento / Sucursal: `Operaciones · Piantini`
    - Periodo Liquidado: `01/10/2026 al 15/10/2026 (Quincena 1)`
    - Fecha de Emisión y Pago: `15/10/2026`
    - Salario Base Mensual: `RD$ 38,128.00` · Tarifa Horaria Legal: `RD$ 200.00 / h` (Art. 138)
    - Método de Dispersión: `Transferencia Banco BHD (Cuenta ****9012)`
- **Tabla Desglosada Línea por Línea (Haberes y Deducciones)**:
  - Dos bloques claramente separados o tabla comparativa en escritorio:

```
┌────────────────────────────────────────────────────────────────────────┐
│ INGRESOS / HABERES DEVENGADOS                                          │
├──────────────────────────────────────┬─────────────┬───────────────────┤
│ Concepto                             │ Base / Horas│             Monto │
├──────────────────────────────────────┼─────────────┼───────────────────┤
│ Salario Ordinario Quincenal          │ 80.00 h     │     RD$ 16,000.00 │
│ Horas Extras (Recargo 35% Art. 203)  │  6.00 h     │      RD$ 1,620.00 │
│ Recargo Nocturno (15% Art. 204)      │  8.00 h     │        RD$ 240.00 │
│ Feriado Trabajado (Recargo 100% 205) │  1.00 día   │      RD$ 1,600.00 │
│ Bono por Desempeño Operativo         │ Fijo        │      RD$ 2,500.00 │
├──────────────────────────────────────┴─────────────┼───────────────────┤
│ TOTAL INGRESOS BRUTOS                              │     RD$ 21,960.00 │
└────────────────────────────────────────────────────┴───────────────────┘

┌────────────────────────────────────────────────────────────────────────┐
│ DEDUCCIONES Y RETENCIONES DE LEY                                       │
├──────────────────────────────────────┬─────────────┬───────────────────┤
│ Concepto                             │ Tasa / Base │             Monto │
├──────────────────────────────────────┼─────────────┼───────────────────┤
│ Seguridad Social - AFP (Ley 87-01)   │ 2.87%       │       - RD$ 630.25│
│ Seguro Familiar de Salud - SFS       │ 3.04%       │       - RD$ 667.58│
│ Retención Impuesto Sobre Renta (DGII)│ Escala Legal│       - RD$ 485.20│
│ Descuento Tardanza (Art. 185/201)    │ 45 min @    │       - RD$ 150.00│
│                                      │ RD$ 3.33/min│                   │
│ Cuota Préstamo Empresa (Novedad)     │ Cuota 2 de 6│     - RD$ 1,000.00│
├──────────────────────────────────────┴─────────────┼───────────────────┤
│ TOTAL DEDUCCIONES                                  │    - RD$ 2,933.03 │
└────────────────────────────────────────────────────┴───────────────────┘
```

- **Bloque Neto Destacado**:
  - `Card p-4 bg-brand-soft border border-brand/20 flex flex-col sm:flex-row items-center justify-between`:
    - Izquierda: `NETO LÍQUIDO A PAGAR` (`text-sm font-bold uppercase tracking-wider text-brand`).
    - Derecha: `RD$ 19,026.97` (`text-3xl font-black text-brand tabular-nums`).
- **Bloque Informativo Patronal (Solo visible para HR en `/admin/nomina` o al imprimir comprobante formal)**:
  - `div bg-surface-muted p-3 rounded-md text-xs text-muted space-y-1`:
    - Texto explicativo: `Aportes Patronales a la Seguridad Social (no deducibles del salario): AFP Patronal (7.10%): RD$ 1,559.16 · SFS Patronal (7.09%): RD$ 1,556.96 · SRL Riesgos Laborales (1.10%): RD$ 241.56 · INFOTEP (1.00%): RD$ 219.60`.
- **Pie de Firma y Certificación**:
  - Espacio para firma electrónica o acuse de recibo conforme del colaborador:
    - *"Certifico que he recibido conforme de mi empleador la suma indicada por concepto de remuneración correspondiente al periodo expresado."*
- **Barra de Acciones Flotante / Fija al Pie (No imprimible)**:
  - Móvil: Barra inferior fija con botones: `Imprimir / PDF` (`Button secondary flex-1`) y `Cerrar / Volver` (`Button ghost flex-1`).
  - Escritorio: Botón `Descargar PDF` e `Imprimir Volante` en cabecera.

---

## 4. Modales y Diálogos

Todos los diálogos implementan el componente reutilizable `Dialog` basado en `<dialog>` nativo de HTML5 con `showModal()`. En viewport móvil (< 640 px) se despliegan automáticamente como hoja inferior (`max-h-[85dvh]`, `rounded-t-xl`, `pb-[calc(1rem+env(safe-area-inset-bottom))]`) y en escritorio (≥ 640 px) como modal centrado de 480 px (o 600 px en sábanas de novedades).

### D1: Diálogo "Nuevo Periodo de Nómina"
- **Título**: `Crear Nuevo Periodo de Nómina`.
- **Descripción**: `Define las fechas de corte para compilar marcajes aprobados y pre-liquidar.`
- **Contenido**:
  - `Field`: Selector de Periodicidad (`Select` con opciones: `Quincenal (24 al año)`, `Semanal (52 al año)`, `Mensual (12 al año)`). Precargado según configuración del tenant.
  - `Field`: Rango de fechas (`Input type="date"` Desde / Hasta).
  - Chip informativo: `Esquema ISR activo: Opción A - Dividido 50/50.`
  - Casilla de verificación: `[x] Compilar automáticamente con marcajes aprobados al día de hoy`.
- **Botones**:
  - `Button ghost`: `Cancelar` (cierra diálogo).
  - `Button primary`: `Crear Pre-nómina` (dispara cálculo y redirige a `/admin/nomina/[id]`).

### D2: Diálogo "Gestión y Validación Formal de Novedades" (H4, H5, H8)
- **Título**: `Validación de Novedades de Nómina`.
- **Descripción**: `Revisa las inconsistencias de asistencia y autoriza deducciones o recargos de ley.`
- **Navegación de Pestañas Interna**:
  - Segmented control / pestañas: `Tardanzas (3)` · `Feriados (2)` · `Otras Novedades (0)`.
- **Pestaña 1 (Tardanzas Consolidadas)**:
  - Lista de tarjetas de empleados con tardanza detectada:
    - Nombre del colaborador y puesto.
    - Desglose: `Fecha: 08/10/2026 · Turno: 08:00 a. m. · Entrada: 08:45 a. m. · Exceso: 45 min`.
    - Cálculo de ley: `RD$ 4.17 / minuto · Total descuento: RD$ 187.50`.
    - Selector de decisión:
      - Radio 1: `Aplicar descuento de RD$ 187.50` (abre campo de motivo).
      - Radio 2: `Condonar tardanza (RD$ 0.00)` (abre campo de justificación de fuerza mayor).
    - `Field`: `Justificación formal de RRHH (obligatoria)` (`Input` o `textarea` con `rows=2`, mínimo 5 caracteres).
- **Pestaña 2 (Feriados Trabajados)**:
  - Empleados que marcaron en festivo oficial:
    - Desglose: `Feriado: 12 de Octubre · Horas marcadas: 8.00 h`.
    - Valoración Art. 205: `Recargo legal del 100% (+ RD$ 2,000.00)`.
    - Selector:
      - Radio 1: `Autorizar Feriado Trabajado (Pagar al doble: +RD$ 2,000.00)`.
      - Radio 2: `No autorizar recargo (Marcar como turno no requerido / justificar)`.
    - `Field`: `Motivo de la autorización operativa (obligatorio)`.
- **Pestaña 3 (Novedades Manuales)**:
  - Formulario para agregar débitos/créditos no originados en el reloj:
    - `Select`: Colaborador.
    - `Select`: Tipo (`Ingreso Adicional` o `Deducción / Descuento`).
    - `Input`: Concepto (ej. "Anticipo de Quincena", "Bono de Productividad").
    - `Input`: Monto en RD$ (`tabular-nums`).
    - `Input`: Justificación auditada.
- **Botones del Diálogo**:
  - `Button ghost`: `Cancelar`.
  - `Button primary`: `Guardar y Aplicar Novedades`.

### D3: Diálogo "Aprobar y Cerrar Periodo" (H6)
- **Título**: `Aprobar y Cerrar Periodo de Nómina`.
- **Descripción**: `Acción de cierre definitivo con bloqueo inmutable de asistencia.`
- **Contenido**:
  - Resumen del lote:
    - Periodo: `Quincena 1 (01/10/2026 - 15/10/2026)`
    - Total de Colaboradores: `24`
    - Monto Bruto: `RD$ 745,200.00`
    - Monto Neto: `RD$ 669,008.68`
  - **Aviso Crítico de Seguridad (`Alert warning`)**:
    - *"Esta acción cerrará formalmente el periodo de pago. Al proceder, se activará el bloqueo inmutable de asistencia: ningún supervisor ni gestor podrá modificar, aprobar ni registrar nuevos marcajes comprendidos entre el 01/10/2026 y el 15/10/2026."*
  - Comprobación preventiva: Si quedan novedades sin revisar, el diálogo muestra un aviso: *"Advertencia: Tienes 1 tardanza sin formalizar. Al cerrar, esta tardanza no generará descuento al empleado."*
  - Checkbox interactivo:
    - `[ ] Entiendo que este cierre es definitivo y bloquea los registros de asistencia correspondientes.`
- **Botones**:
  - `Button secondary`: `Volver a Revisar`.
  - `Button primary`: `Aprobar y Cerrar Definitivamente` (deshabilitado hasta marcar la casilla de verificación; clase `bg-brand`).

### D4: Diálogo "Exportar Archivos de Dispersión y TSS" (H9)
- **Título**: `Exportar Archivos de Pago y Dispersión`.
- **Descripción**: `Genera los archivos para los bancos dominicanos y la Seguridad Social.`
- **Contenido**:
  - Lista de formatos priorizados:
    1. **Banreservas TXT (Prioridad 1)**: Formato institucional de nómina electrónica.
    2. **Banco BHD TXT (Prioridad 2)**: Formato empresarial para multi-crédito nómina.
    3. **Banco Popular Dominicano TXT (Prioridad 3)**: Formato estándar de pagos masivos de nómina.
    4. **Resumen para Autoliquidación TSS (SUIR)**: Archivo estructurado con totales para declaración CNSS.
    5. **Sábana General de Nómina (Excel .xlsx)**: Resumen exhaustivo para libros contables y auditorías.
  - Validación de cuentas bancarias:
    - Píldora de estado `success`: *"24 de 24 colaboradores tienen cuenta bancaria válida."*
    - Si algún empleado no posee cuenta bancaria registrada, se muestra un `Alert warning`: *"Atención: 2 colaboradores (Juan Pérez, Carlos Gómez) no tienen cuenta bancaria registrada. Sus pagos deberán procesarse mediante cheque o efectivo."*
- **Botones**:
  - Cada formato cuenta con su propio botón `Button secondary size-sm` con ícono `Download`.
  - Botón de cierre: `Cerrar`.

### D5: Diálogo "Reapertura Excepcional de Periodo" (H10)
- **Título**: `Reapertura Excepcional de Periodo Cerrado`.
- **Descripción**: `Solo para correcciones materiales comprobadas antes de la dispersión final.`
- **Contenido**:
  - `Alert error`: *"Esta acción revocará el bloqueo del periodo y registrará un evento crítico de auditoría con tu nombre y fecha."*
  - `Field`: `Motivo exhaustivo de la reapertura` (`textarea` obligatorio, mínimo 20 caracteres).
  - `Field`: Confirmación de seguridad: Escribe la palabra `REABRIR` para desbloquear.
- **Botones**:
  - `Button ghost`: `Cancelar`.
  - `Button danger`: `Reabrir Periodo` (deshabilitado hasta escribir `REABRIR` y justificación ≥ 20 caracteres).

---

## 5. Estados de UI

Cada pantalla y componente define 5 estados explícitos:

| Pantalla / Componente | Cargando (`loading`) | Vacío (`empty`) | Error (`error`) | Éxito (`success`) | Deshabilitado (`disabled`) |
|---|---|---|---|---|---|
| **P1 Dashboard Nómina** | Skeletons pulsantes (`bg-surface-muted`) para KPIs y tarjetas de periodos. | `EmptyState` con ícono `Wallet`: "Sin periodos creados. Crea tu primer periodo para liquidar pre-nómina comercial." | `Alert error` con botón "Reintentar conexión" si falla la lectura de periodos. | Alert flotante al crear o cerrar un periodo con éxito. | Botón "+ Nuevo Periodo" deshabilitado si el rol es SUPERVISOR o si no hay permisos. |
| **P2 Detalle Pre-nómina** | Skeletons en tabla y tarjetas. Spinner en botón "Recalcular Pre-nómina". | `EmptyState`: "No hay colaboradores con turnos o marcajes en este periodo." | `Alert error` persistente si ocurre fallo en motor de cálculo. Botón de recálculo disponible. | `Alert success` cuando se guardan novedades o se completa el recálculo. | Botones de edición, recálculo y novedades deshabilitados cuando el periodo está `CERRADO`. |
| **D2 Diálogo Novedades** | Spinner en botón "Guardar Novedades" con texto `sr-only` "Aplicando novedades…". | Pestaña de tardanzas vacía: `EmptyState` compacto con ícono `CheckCircle2`: "No hay tardanzas acumuladas en este periodo." | Mensaje de error accesible bajo el campo si la justificación tiene menos de 5 caracteres. | Cierre del diálogo y actualización reactiva de las cifras del periodo. | Botón "Guardar Novedades" deshabilitado si no hay cambios pendientes por aplicar. |
| **P3/P4 Volante de Pago** | Esqueleto de documento con bloques grises rectangulares. | — (El volante siempre contiene las líneas fijas del periodo). | `Alert error`: "No se pudo cargar el volante del colaborador. Inténtalo de nuevo." | Renderizado completo del documento con badge de validez. | Botón de descarga deshabilitado mientras se genera el archivo PDF. |

---

## 6. Design System Aplicado

- **Ruta de Master**: `design-system/checkin/MASTER.md`
- **Ruta de Override de Pantalla**: `design-system/checkin/pages/nomina.md`
- **Tokens Utilizados**:
  - Fondos: `bg-bg` (pantalla global), `bg-surface` (tarjetas, tablas, modales), `bg-surface-muted` (encabezados de tabla, franja informativa).
  - Textos: `text-fg` (títulos, importes netos, nombres), `text-muted` (cédulas, subtítulos, etiquetas secundarias).
  - Bordes e interactivos: `border-border` (separadores sutiles), `border-input` (campos de formulario, botones secundarios ≥ 3:1).
  - Marca: `bg-brand`, `text-brand`, `bg-brand-soft` (resaltes, caja del neto final a pagar), `outline-ring` (foco visible).
  - Tonos semánticos:
    - `success` (`#146C3A` / `#E6F4EA` claro, `#6EDB95` / `#10301D` oscuro): Periodo cerrado, volante pagado, novedades resueltas.
    - `warning` (`#8A4B00` / `#FDF1DC` claro, `#F5B84A` / `#3A2A0C` oscuro): Periodo en borrador, tardanzas pendientes, feriados por autorizar.
    - `error` (`#B42318` / `#FDECEA` claro, `#FF8A80` / `#3D1715` oscuro): Errores de cálculo, justificaciones inválidas, botón de reapertura.
    - `info` (`#1F5FA8` / `#E8F1FB` claro, `#7CB8FF` / `#0F2740` oscuro): Información de esquema ISR, formato Banreservas.
    - `neutral` (`text-muted` / `bg-surface-muted`): Empleados inactivos, columnas informativas secundarias.
- **Tipografía y Formatos**:
  - Hanken Grotesk (`--font-sans`).
  - Números e importes monetarios obligatoriamente en `tabular-nums` (evita desalineación de decimales en columnas de cálculo).
  - Formato de moneda dominicana: `RD$ 1,234.56` (siempre con prefijo `RD$`, separador de miles por coma y dos decimales).

---

## 7. Checklist de Accesibilidad WCAG 2.1 AA

| Criterio WCAG 2.1 AA | Verificación en el Módulo de Nómina | Estado |
|---|---|:---:|
| **1.4.3 Contraste Mínimo** | Todo texto normal sobre su fondo posee contraste ≥ 4.5:1 (`text-fg` sobre `bg-surface` > 15:1; `text-muted` sobre `bg-surface` ≈ 5.5:1; `text-brand` sobre `bg-brand-soft` > 5.5:1). Elementos interactivos (`border-input`, botones secundarios) cumplen ≥ 3:1. | **CUMPLE** |
| **2.5.5 / 2.5.8 Tamaño del Objetivo Táctil** | Todos los botones de acción, casillas de verificación, opciones de banco y disparadores de diálogo tienen tamaño mínimo de 44 × 44 px en móvil (< 640 px) y ≥ 32 px en escritorio. | **CUMPLE** |
| **2.4.7 Foco Visible** | Indicador de foco global `:focus-visible` con anillo de 2 px `--ring` (`#4C3BCF` en claro, `#9D8FFF` en oscuro) y separación `outline-offset: 2px`. Ningún elemento posee `outline-none` sin reemplazo. | **CUMPLE** |
| **2.1.1 Navegación por Teclado** | Navegación completa por tabulación en orden secuencial lógico (P1 -> P2 -> Tablas -> Modales). Cierre de modales nativo con tecla `Escape`. Atrapado de foco (`focus trap`) automático en `<dialog>`. | **CUMPLE** |
| **1.3.1 Información y Relaciones** | Tablas de empleados y volantes estructuradas con etiquetas semánticas `<table>`, `<th> scope="col"`, `<caption>` y celdas numéricas alineadas a la derecha. | **CUMPLE** |
| **4.1.3 Mensajes de Estado** | Notificaciones asíncronas de guardado, recálculo y cierre implementan `role="status"` o `role="alert"` con mensajes textuales descriptivos completos. | **CUMPLE** |
| **2.4.11 Foco no Tapado** | En móvil con barra inferior fija y en escritorio con columnas fijas, se aplica `scroll-padding-bottom: 72px` y `scroll-padding-top` para evitar solapamiento visual del foco. | **CUMPLE** |

---

## 8. Responsive: Adaptación Progresiva (360 px a 1280 px)

- **360 px a 639 px (Móvil prioritario)**:
  - Disposición en 1 sola columna.
  - La sábana de pre-nómina se transforma en tarjetas individuales de colaborador con jerarquía vertical.
  - Los diálogos se convierten en hojas inferiores ancladas al pie (`rounded-t-xl`, `max-h-[85dvh]`).
  - El volante de pago se ajusta fluidamente con subtotales y neto destacado al ancho de pantalla sin scroll horizontal.
- **640 px a 1023 px (Tablet)**:
  - Los KPIs de cabecera pasan a rejilla de 2 columnas (`grid-cols-2`).
  - La sábana de colaboradores se presenta en formato tabla con contenedor desplazable horizontalmente (`overflow-x-auto`), manteniendo el contenedor de la página sin desplazamiento.
  - Los diálogos se centran en pantalla con ancho de 480 px.
- **≥ 1024 px a 1280 px (Escritorio / Laptop)**:
  - Sidebar fija de 240 px y Topbar superior de 64 px.
  - KPIs en 4 columnas fluidas (`grid-cols-4`).
  - Tabla de colaboradores a ancho completo con columnas numéricas alineadas a la derecha y acciones rápidas por fila.

---

## 9. Decisiones Visuales para README

- **Sábana de Pre-nómina Responsiva**: En escritorio se organiza como una tabla densa con columnas financieras en `tabular-nums`; en pantallas móviles (< 640px) muta fluidamente a tarjetas individuales para garantizar legibilidad y áreas táctiles de 44 px.
- **Volante de Pago Transparente e Imprimible**: Estructurado línea por línea con desglose estricto de TSS, ISR y deducciones minutadas por tardanza, incorporando reglas `@media print` para emitir comprobantes legales limpios sin interfaz gráfica accesoria.
- **Modal de Novedades con Justificación Contradictoria**: Implementa una arquitectura por pestañas (Tardanzas, Feriados y Ajustes) exigiendo motivo formal obligatorio de RRHH antes de aplicar cualquier deducción o recargo legal.

---

## 10. Necesidades de Datos para el Arquitecto

1. **Consulta del Periodo de Nómina (`PayrollPeriod`)**:
   - Identificador, tenant, rango de fechas (`startDate`, `endDate`), frecuencia (`WEEKLY`, `BIWEEKLY`, `MONTHLY`), estado (`DRAFT`, `REVIEW`, `CLOSED`, `REOPENED`).
   - Totales acumulados del periodo: bruto general, total extras 35%, extras 100%, recargos nocturnos, feriados, total TSS empleado, total ISR, total deducciones y total neto a desembolsar.
   - Indicador de bloqueo de asistencia (`isLocked: boolean`).
2. **Listado de Líneas de Nómina por Empleado (`PayrollLine`)**:
   - Empleado: id, nombre, cédula, sucursal, cargo, cuenta de banco (banco y número enmascarado).
   - Base contractual: tipo de salario (`MONTHLY` o `HOURLY`), monto pactado, tarifa horaria legal calculada (`salario / 23.83 / 8`).
   - Horas computadas: ordinarias, extras al 35%, extras al 100%, nocturnas (15%).
   - Desglose de ingresos brutos: sueldo regular, pago extras, recargo feriado, bonos/incentivos.
   - Desglose de deducciones: retención AFP (2.87%), SFS (3.04%), retención ISR (según esquema configurado), descuento por tardanza validada, otras deducciones manuales.
   - Neto a pagar y estado de novedades asociadas.
3. **Resumen de Alertas Preventivas de Asistencia**:
   - Cantidad de marcajes en estado `PENDING` en el rango de fechas del periodo.
   - Cantidad de tardanzas acumuladas sobre la tolerancia pendientes de validar (con minutos totales y monto proyectado).
   - Cantidad de marcajes en días feriados oficiales pendientes de confirmación.
4. **Catálogo y Registro de Novedades de Periodo (`PayrollNovelty`)**:
   - Registro con vínculo a empleado, tipo (`LATE_DEDUCTION`, `HOLIDAY_OVERTIME`, `BONUS`, `LOAN_DEDUCTION`), minutos imputados (para tardanzas), monto calculado, monto aplicado, justificación de RRHH y usuario aprobador.
5. **Configuración de Tenant para Nómina (`PayrollConfig`)**:
   - Frecuencia de pago por defecto (`WEEKLY`, `BIWEEKLY`, `MONTHLY`).
   - Esquema de retención de ISR (`OPCION_A_DIVIDIDO` o `OPCION_B_CIERRE_MES`).
   - Cuentas bancarias empresariales para dispersión (Banreservas, BHD, Popular).
6. **Exportación Bancaria**:
   - Capacidad de generar cadenas formateadas TXT para lotes bancarios según las especificaciones técnicas de Banreservas, Banco BHD y Banco Popular Dominicano.

---

## 11. Trazabilidad y Decisiones Técnicas

- **Búsqueda y herramientas**: Se comprobó la disponibilidad del plugin `ui-ux-pro-max` y `search.py` en el entorno; ante su ausencia en las rutas de extensiones del agente y en estricto cumplimiento de la regla de no inventar tokens ni alterar el diseño base consolidado, se aplicó exhaustivamente el `design-system/checkin/MASTER.md` existente (Minimalism & Swiss Style / Modern Corporate Utility), manteniendo 100% de coherencia visual con `turnos.md` y `aprobacion-marcajes.md`.
- **Tipografía y números**: Se fijó `tabular-nums` en cada celda de importe para asegurar alineación vertical estricta de decimales, crucial en conciliaciones financieras.
- **Impresión (@media print)**: Se especificó la eliminación de sidebar, barra inferior, botones de navegación y sombras en el volante para que el documento resultante al usar `Ctrl+P` o "Descargar PDF" cumpla los estándares formales de entrega física/digital para los colaboradores.

---

Diseño UX listo para el arquitecto.

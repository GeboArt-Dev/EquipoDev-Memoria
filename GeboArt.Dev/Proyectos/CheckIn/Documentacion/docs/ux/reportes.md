# UX: Módulo de Reportes, Analítica y Exportaciones (/admin/reportes)

Fecha: 2026-10-19 · Autor: Diseñador UI/UX · Spec: `docs/specs/reportes.md` (Aprobada formalmente, modo continuo `--auto-approve`)  
Design System: `design-system/checkin/MASTER.md` + Override `design-system/checkin/pages/reportes.md`  
Stack: Next.js 16 (App Router) + React 19 + Tailwind CSS v4 (`@theme inline`) + `lucide-react`. Sin librerías externas de gráficos ni animaciones pesadas.  
Estilo: Minimalism & Swiss Style / Modern Corporate Utility. Diales: variance 3 (sobrio), motion 2 (sutil), density 8 en panel administrativo.  
Tipografía: Hanken Grotesk (`--font-sans`). Cifras, fechas, horas e importes en `tabular-nums` obligatorio. Moneda estándar: Peso Dominicano (`RD$`).

---

## 1. Historias Cubiertas

| Historia | Prioridad | Dónde se resuelve en la UI |
|---|---|---|
| **H1** Biblioteca centralizada de reportes y filtros unificados | **Must** | Selector de categorías en pestañas accesibles (`role="tablist"`), barra de filtros persistente con presets de fecha rápidos ("Esta semana", "Esta quincena", "Este mes", "Mes anterior", "Personalizado"), selectores `<input type="date">` con validación de máximo 366 días, y selectores en cascada de Sucursal y Colaborador. |
| **H2** Reporte de Asistencia, Puntualidad y Tardanzas | **Must** | Pestaña `attendance`: consolidación de días programados vs asistidos, porcentaje de cumplimiento, ausencias, tardanzas en minutos brutos y netos tras tolerancia, salidas tempranas e insignias de marcajes fuera de geocerca con distancia en metros. |
| **H3** Reporte de Horas y Recargos Laborales (Ley 16-92) | **Must** | Pestaña `hours`: desglose legal de Horas Ordinarias (Art. 147), Horas Extras 35% (Art. 203), Horas Extras 100% (Art. 203), Recargo Nocturno 15% (Art. 204), Feriados Laborados 100% (Art. 205), importe monetario imputado y subtotalización agrupada por sucursal. |
| **H4** Reporte Consolidado de Costos de Nómina y TSS/ISR | **Must** | Pestaña `payroll`: consolidación de salario base regular, horas extras/feriados, bruto gravable, retenciones de empleado (AFP 2.87%, SFS 3.04%, ISR DGII), neto desembolsado, desglose de aportes patronales (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%), costo laboral empresa y alternador de inclusión de periodos en borrador. |
| **H5** Bitácora Inmutable de Auditoría (`AuditLog`) | **Must** | Pestaña `audit`: visor cronológico ordenado del evento más reciente al más antiguo con marca temporal exacta, actor, rol, tipo de acción, entidad afectada, filtros específicos de búsqueda y modal D1 de inspección de cambios (`diff`) sanitizado sin credenciales ni hashes. |
| **H6** Exportación a CSV sanitizado e impresión membretada | **Must** | Barra de acciones: botón `"Exportar CSV (Excel)"` con BOM UTF-8 y comilla de escape contra Formula Injection (CWE-1236); botón `"Imprimir / Guardar PDF"` con hoja de estilos `@media print` que incorpora membrete corporativo, RNC, rango de fechas y suprime elementos interactivos. |
| **H7** Indicadores Ejecutivos (KPIs) y Comparativa por Sucursal | **Should** | Grilla superior de 4 tarjetas `KpiCard` contextuales al reporte activo, y bloque comparativo de barras horizontales por sucursal implementado en HTML/CSS semántico accesible con `role="progressbar"`, sin dependencias externas. |

---

## 2. Flujos de Usuario Mobile-First

Convenciones de actores:  
- **[Admin/HR]** = Usuario con rol `SUPER_ADMIN`, `ADMIN` o `HR` (acceso autorizado a `/admin/reportes`).  
- **[Sistema]** = Motor de cálculo analítico y generador de archivos.

```
Arquitectura General de la Pantalla /admin/reportes:
┌────────────────────────────────────────────────────────────────────────┐
│ PageHeader: Título "Reportes y Analítica" + Acciones (CSV, Imprimir)   │
├────────────────────────────────────────────────────────────────────────┤
│ Selector de Categorías (Tabs): Asistencia | Horas | Costos | Auditoría │
├────────────────────────────────────────────────────────────────────────┤
│ Barra de Filtros: Presets rápidos | Rango fechas | Sucursal | Empleado │
├────────────────────────────────────────────────────────────────────────┤
│ Bloque de KPIs Ejecutivos (4 tarjetas métricas con tabular-nums)       │
├────────────────────────────────────────────────────────────────────────┤
│ Comparativa Visual por Sucursal (Barras horizontales semánticas)       │
├────────────────────────────────────────────────────────────────────────┤
│ Vista de Datos: Tabla densa (≥640px) ──o── Tarjetas apiladas (<640px)  │
└────────────────────────────────────────────────────────────────────────┘
```

### F1: Navegación entre categorías de reporte (H1)
1. **Acceso inicial**: [Admin/HR] ingresa a `/admin/reportes`. Por defecto se activa la pestaña "Asistencia y Puntualidad" (`attendance`).
2. **Cambio de categoría**: En la barra de navegación de pestañas táctiles (`role="tablist"`), el usuario toca o hace clic en otra pestaña (ej. "Costos de Nómina").
3. **Transición reactiva**: La URL se sincroniza con el parámetro `?tab=payroll` sin recargar la página completa. Los filtros de rango de fecha y sucursal previamente seleccionados se mantienen intactos.
4. **Actualización de contexto**:
   - Las 4 tarjetas KPI cambian para reflejar métricas financieras (Salario Bruto, Retención TSS, Retención ISR, Costo Patronal).
   - El bloque de barras por sucursal muestra la distribución del gasto de nómina por sucursal.
   - La tabla conmuta a la estructura de columnas financieras.
- **Camino de error**: Si el parámetro `?tab=` en la URL contiene un valor desconocido o inválido, el sistema conmuta preventivamente a `attendance` y notifica en consola sin romper el renderizado.

### F2: Filtrado unificado por presets y rango de fechas (H1)
1. **Selección rápida**: [Admin/HR] selecciona uno de los botones segmentados de presets rápidos:
   - `"Esta semana"`: Lunes a domingo de la semana actual.
   - `"Esta quincena"`: Día 1 al 15, o día 16 al último día del mes en curso.
   - `"Este mes"`: Primer al último día del mes en curso.
   - `"Mes anterior"`: Primer al último día del mes inmediato anterior.
   - `"Personalizado"`: Habilita los campos de fecha libre `<input type="date">`.
2. **Filtro personalizado**: Al pulsar `"Personalizado"`, los selectores de fecha `from` y `to` se activan con foco visible.
3. **Filtrado en cascada por sucursal**:
   - El selector de sucursal muestra `"Todas las sucursales"` por defecto.
   - Al seleccionar una sucursal específica (ej. "Sucursal Piantini"), el selector de empleados se actualiza reactivamente, mostrando únicamente los colaboradores adscritos a dicha sucursal, antecedidos por la opción `"Todos los colaboradores de Piantini"`.
4. **Validación automática**:
   - Si `from > to`: Se bloquea la consulta, los campos de fecha muestran borde `border-error` y se presenta un `Alert error` con `role="alert"`: *"La fecha inicial no puede ser posterior a la fecha final."*
   - Si `(to - from) > 366 días`: Se deshabilita la consulta y se muestra `Alert warning` con `role="alert"`: *"El rango máximo permitido para reportes es de 366 días (1 año calendario) para garantizar un óptimo rendimiento."*
5. **Carga y despliegue**: Al superar las validaciones, el estado de carga (`Spinner` accesible) se muestra durante el recálculo y la vista se actualiza fluidamente.

### F3: Consulta de Asistencia, Puntualidad y Marcajes Fuera de Geocerca (H2)
1. **Visualización**: Con la pestaña `attendance` activa, [Admin/HR] examina el cumplimiento de turnos:
   - Escritorio ($\ge 640\text{ px}$): Tabla densa con columnas: `Colaborador`, `Sucursal`, `Días Prog.`, `Días Asist.`, `% Asistencia`, `Ausencias`, `Tardanzas (min)`, `Salidas Anticipadas`, `Novedades Geocerca`.
   - Móvil ($< 640\text{ px}$): Tarjeta por colaborador con el porcentaje de asistencia destacado en píldora semántica (`success` para $\ge 95\%$, `warning` para $85\%-94.9\%$, `error` para $< 85\%$).
2. **Inspección de anomalías de geocerca**:
   - Si un colaborador registra marcajes rechazados o pendientes por distancia física, la fila/tarjeta exhibe la insignia `Badge warning` con ícono `AlertTriangle`: `"Pendiente fuera de geocerca · 320 m"`.
   - En móvil, el usuario toca la insignia para desplegar el tooltip accesible con el detalle de la hora y las coordenadas/sucursal esperada.
3. **Pie consolidado**: El pie de la tabla (`tfoot`) exhibe el consolidado general de toda la empresa o sucursal filtrada: Total días programados, total asistencias, tasa promedio de puntualidad global y minutos acumulados de tardanza.

### F4: Consulta de Horas y Recargos Laborales según Ley 16-92 (H3)
1. **Visualización**: Con la pestaña `hours` activa, los colaboradores se visualizan agrupados por sucursal:
   - Columnas legales: `Colaborador`, `Horas Ordinarias (44h)`, `Extras 35% (Art. 203)`, `Extras 100% (Art. 203)`, `Nocturnas 15% (Art. 204)`, `Feriados 100% (Art. 205)`, `Total Horas`, `Costo Recargos Estimado (RD$)`.
2. **Lectura por grupo**:
   - Al final del grupo de cada sucursal se renderiza una fila de subtotales con fondo `bg-surface-muted font-semibold` sumando las horas de cada categoría y el costo de recargos.
   - En móvil, cada tarjeta de colaborador muestra una cuadrícula compacta 2x3 con el desglose de horas y el importe en `text-brand font-bold`.
3. **Cumplimiento legal**: Si un colaborador supera las 68 horas semanales (disparador del recargo al 100% bajo Art. 203), la celda de Horas Extras 100% se resalta con texto semántico `text-warning font-bold` para alertar al gestor sobre sobretiempo crítico.

### F5: Consulta de Costos de Nómina y Cargas Laborales/Patronales TSS (H4)
1. **Visualización financiera**: Con la pestaña `payroll` activa, se consolidan los desembolsos de los periodos contenidos en el rango:
   - Desglose salarial: `Salario Base`, `Horas Extras/Feriados`, `Salario Bruto Gravable`.
   - Retenciones legales al trabajador: `AFP Empleado (2.87%)`, `SFS Empleado (3.04%)`, `ISR Retenido`, `Neto Desembolsado`.
   - Aportes patronales de ley: `AFP Patronal (7.10%)`, `SFS Patronal (7.09%)`, `SRL (1.10%)`, `INFOTEP (1.00%)`, `Costo Laboral Total Empresa`.
2. **Alternador de Periodos Borrador**:
   - En la barra de filtros se presenta la casilla de verificación: `[✓] Incluir periodos en borrador / proyectados`.
   - Si está activa y existen periodos no cerrados, se despliega un `Alert info` superior: *"Se incluyen valores proyectados de 1 periodo en borrador. Las cifras no constituyen desembolsos definitivos."*
   - Las filas correspondientes a periodos en borrador exhiben un badge `warning` `"Proyección"` y texto en cursiva/sutil para evitar confusiones contables.
   - Al desmarcar la casilla, el reporte recalcula inmediatamente sumando únicamente periodos formalmente cerrados (`CLOSED`).

### F6: Bitácora Inmutable de Auditoría (`AuditLog`) (H5)
1. **Visualización cronológica**: Con la pestaña `audit` activa, el sistema despliega el registro histórico de operaciones administrativas ordenadas por fecha/hora descendente.
2. **Filtros contextuales de auditoría**:
   - Se activan controles adicionales: Selector de `Tipo de Acción` (Marcajes, Turnos, Nómina, Empleados, Configuración) y un campo de búsqueda por texto `Input` para buscar por nombre de actor o ID de entidad.
3. **Inspección de metadatos (Diff D1)**:
   - [Admin/HR] hace clic en el botón `"Ver detalles / Diff"` (`Button ghost size-sm min-h-11`) en una fila de evento.
   - Se abre el modal centrado D1 (hoja modal en móvil).
   - Se despliega la tabla comparativa de campos modificados (`Propiedad`, `Antes`, `Después`).
   - Los valores eliminados/antiguos aparecen en `bg-error-bg text-error` y los valores nuevos en `bg-success-bg text-success`.
   - **Garantía de confidencialidad (Ley 172-13)**: Un banner en la base del modal indica: *"Datos protegidos bajo Ley 172-13: Hashes de contraseñas, PINs y biometría son excluidos de la vista de auditoría."*
4. **Cierre**: Se cierra pulsando la tecla Escape, el botón `"Cerrar"` o tocando el backdrop.

### F7: Exportación segura a CSV compatible con Microsoft Excel (H6)
1. **Iniciación**: [Admin/HR] pulsa el botón `"Exportar CSV (Excel)"` (`Button secondary min-h-11`, ícono `Download` / `FileSpreadsheet`).
2. **Generación segura en cliente/servidor**:
   - El sistema genera el contenido CSV estructurado según el reporte activo y los filtros aplicados.
   - **Mitigación CWE-1236 (Formula Injection)**: Todo texto que inicie con `=`, `+`, `-`, `@`, `\t` o `\r` es prefijado con comilla simple (`'`), neutralizando cualquier ejecución accidental de fórmulas o macros en Microsoft Excel.
   - **Codificación con BOM UTF-8**: Se inyecta la secuencia `\uFEFF` en el primer byte del archivo para forzar a Excel a decodificar correctamente acentos, eñes y caracteres dominicanos.
   - **Nomenclatura estandarizada**: El archivo se descarga con el nombre:  
     `checkin_<categoria>_<desde>_<hasta>_<timestamp>.csv`  
     (Ej: `checkin_asistencia_2026-10-01_2026-10-15_160530.csv`).
3. **Confirmación**: Se emite una notificación accesible en pantalla (`role="status"`): *"Reporte CSV descargado correctamente."*

### F8: Impresión formal membretada y guardado en PDF (H6)
1. **Iniciación**: [Admin/HR] pulsa el botón `"Imprimir / Guardar PDF"` (`Button secondary min-h-11`, ícono `Printer`) o presiona `Ctrl+P` / `Cmd+P`.
2. **Transformación de vista (`@media print`)**:
   - Se ocultan instantáneamente: barra de navegación lateral, barra de navegación móvil, barra de filtros interactivos, pestañas, botones y selector de tema.
   - En la parte superior de la página impresa se renderiza el membrete corporativo:
     - Nombre de la empresa (o razón social fiscal).
     - RNC (Registro Nacional de Contribuyente).
     - Título del reporte (ej. "REPORTE DE ASISTENCIA Y PUNTUALIDAD").
     - Rango de fechas evaluado (ej. "Periodo: 01/10/2026 al 15/10/2026").
     - Leyenda de emisión: "Generado el DD/MM/AAAA a las hh:mm a por [Nombre del Administrador]".
   - La tabla conserva sus encabezados repetidos en cada página (`thead { display: table-header-group }`) y evita cortes a mitad de fila (`tr { page-break-inside: avoid }`).
   - Al pie de la última página se renderiza el bloque para firma y sello:  
     `_________________________________`  
     `Responsable de Recursos Humanos / Administración`
3. **Acción nativa**: El diálogo de impresión del sistema operativo se abre automáticamente para imprimir en físico o elegir "Guardar como PDF".

### F9: Inspección de KPIs ejecutivos y comparativa visual por sucursal (H7)
1. **Inspección ejecutiva**: [Admin/HR] observa el bloque superior de 4 tarjetas KPI:
   - Tarjeta 1: Cumplimiento o Métrica Principal (ej. `% Puntualidad Global: 94.2%`).
   - Tarjeta 2: Volumen de Horas o Desembolso (ej. `Horas Extras Totales: 128.5 h`).
   - Tarjeta 3: Indicador de Desviación (ej. `Tardanzas Acumuladas: 340 min`).
   - Tarjeta 4: Volumen de Casos Críticos (ej. `Ausencias Registradas: 6 días`).
2. **Comparativa por sucursal**:
   - Debajo de los KPIs se despliega el widget de barras horizontales semánticas.
   - Cada sucursal muestra su porcentaje o total de horas mediante una barra de progreso nativa accesible (`role="progressbar"`), con fondo suave y relleno `--brand`, acompañada por su valor en `tabular-nums` alineado a la derecha.
   - El widget permite al director detectar a simple vista cuál sucursal acumula mayor cantidad de tardanzas o de horas extras sin requerir hojas de cálculo externas.

---

## 3. Pantallas y Componentes

### P1: Vista Principal del Módulo de Reportes (`/admin/reportes`)

#### Disposición Mobile-First (< 640 px - Base 360 px)
- **Top Bar**: 56 px con logo institucional CheckIn, nombre de empresa activa, selector de tema y avatar.
- **PageHeader**:
  - Título: `Reportes y Analítica` (h1 `text-2xl font-black text-fg`).
  - Subtítulo: `Fiscalización de asistencia, recargos Ley 16-92 y costos TSS.`
  - Acciones agrupadas: Grilla de 2 columnas de ancho completo con botones `Exportar CSV` e `Imprimir`.
- **Selector de Categorías (Tabs)**:
  - Fila horizontal con scroll lateral táctil (`overflow-x-auto no-scrollbar py-1 gap-2 flex`).
  - 4 píldoras táctiles ($\ge 44\text{ px}$ de alto): `Asistencia`, `Horas Extras`, `Costos Nómina`, `Auditoría`.
  - Pestaña activa destacada con `bg-brand-soft text-brand font-bold`.
- **Barra de Filtros**:
  - Tarjeta colapsable o apilada con selector de presets en botones de ancho completo o menú desplegable.
  - Selectores de fecha `Desde` y `Hasta` con `Input` táctil ($\ge 44\text{ px}$) y tipografía `tabular-nums`.
  - Selectores `Sucursal` y `Colaborador` como elementos `<select>` nativos con soporte táctil.
- **Tarjetas KPI**:
  - Grilla vertical de 1 columna (o 2x2 en pantallas $\ge 400\text{ px}$), cada una con etiqueta en mayúsculas `text-xs text-muted` y cifra en `text-2xl font-bold tabular-nums text-fg`.
- **Comparativa por Sucursal**:
  - Lista vertical de sucursales con nombres legibles y barras de progreso horizontales semánticas.
- **Listado de Datos**:
  - Tarjetas apiladas estructuradas con espaciado vertical `space-y-3`, separadores discretos y cifras resaltadas a la derecha.
- **Espacio inferior de seguridad**:
  - Margen inferior `pb-[calc(5rem+env(safe-area-inset-bottom))]` para evitar superposición con la barra de navegación móvil inferior.

#### Disposición Escritorio (≥ 640 px y ≥ 1024 px)
- **Sidebar**: Fija de 240 px a la izquierda con el ítem "Reportes" activo (`bg-brand-soft text-brand font-semibold`).
- **PageHeader**: Título a la izquierda y botones de acción alineados a la derecha (`flex items-center gap-3`).
- **Selector de Categorías (Tabs)**:
  - Barra segmentada horizontal estilizada (`flex items-center gap-1 p-1 bg-surface-muted rounded-lg w-fit`).
  - Atributos `role="tablist"` y teclas de flechas izquierda/derecha para alternar entre pestañas.
- **Barra de Filtros Unificados**:
  - Contenedor horizontal en 2 filas compactas:
    - Fila 1: Píldoras de presets rápidos a la izquierda + indicador del rango activo.
    - Fila 2: Cuadrícula flexible con `Fecha Inicio`, `Fecha Fin`, `Sucursal`, `Colaborador`, y casillas contextuales (ej. "Incluir borradores").
- **Grilla de KPIs**: 4 columnas equidistantes (`grid-cols-4 gap-4`).
- **Comparativa por Sucursal**: Panel de ancho completo o split de 2 columnas junto a la tabla resumen.
- **Tabla Densa de Datos**:
  - Contenedor con `overflow-x-auto` y bordes redondeados `rounded-lg border border-border`.
  - Filas con altura fija (52 px), encabezados en gris neutro `bg-surface-muted`, celdas alineadas numéricamente a la derecha (`tabular-nums text-right`), y pie consolidado `tfoot` resaltado en negrita.

---

### P1.1: Detalle de Columnas por Pestaña de Reporte

#### Pestaña 1: Asistencia y Puntualidad (`attendance`)
- **KPIs Superiores**:
  1. `% Puntualidad Global` (ej. `93.4%`).
  2. `Ausencias Totales` (ej. `8 días`).
  3. `Minutos Tardanza Acumulados` (ej. `415 min`).
  4. `Marcajes Fuera de Geocerca` (ej. `3 registros`).
- **Columnas de la Tabla ($\ge 640\text{ px}$)**:
  1. `Colaborador` (Nombre, Cédula / Código).
  2. `Sucursal` (Nombre de la sucursal o "Sin sucursal").
  3. `Días Prog.` (Días laborales pactados o turnos publicados).
  4. `Días Asist.` (Días con marcaje de entrada válido).
  5. `% Asist.` (Porcentaje con 1 decimal `tabular-nums`).
  6. `Ausencias` (Inasistencias no justificadas).
  7. `Tardanzas (min)` (Suma de minutos tras tolerancia).
  8. `Salidas Temp. (min)` (Suma de minutos de retiro anticipado).
  9. `Estado / Novedades` (Insignia `Normal` o `Badge warning` con metros si hubo fuera de geocerca).
- **Fila de Totales (`tfoot`)**: Sumas consolidadas de días, promedio ponderado de asistencia y total minutos de retraso.

#### Pestaña 2: Horas y Recargos Laborales - Ley 16-92 (`hours`)
- **KPIs Superiores**:
  1. `Horas Ordinarias` (ej. `1,760.0 h`).
  2. `Horas Extras 35%` (ej. `142.5 h`).
  3. `Horas Extras 100%` (ej. `18.0 h`).
  4. `Costo Recargos Total` (ej. `RD$ 84,250.00`).
- **Columnas de la Tabla ($\ge 640\text{ px}$)**:
  1. `Colaborador` (Nombre y Puesto).
  2. `Sucursal` (Agrupador principal).
  3. `Horas Reg. (Art. 147)` (Base hasta 44h semanales).
  4. `Extras 35% (Art. 203)` (Horas de 44h a 68h semanales).
  5. `Extras 100% (Art. 203)` (Horas sobre 68h semanales).
  6. `Nocturnas 15% (Art. 204)` (Horas entre 21:00 y 07:00).
  7. `Feriados 100% (Art. 205)` (Horas laboradas en feriados oficiales).
  8. `Total Horas` (Sumatoria global `tabular-nums font-bold`).
  9. `Costo Recargos (RD$)` (Monto monetario liquidable `tabular-nums font-bold text-brand`).
- **Subtotales por Sucursal**: Fila divisoria al terminar cada grupo de sucursal con sumatorias parciales.

#### Pestaña 3: Costos de Nómina y Cargas Laborales/Patronales (`payroll`)
- **KPIs Superiores**:
  1. `Salario Bruto Total` (ej. `RD$ 890,000.00`).
  2. `Retenciones Empleados (TSS+ISR)` (ej. `RD$ 86,520.00`).
  3. `Neto Total a Pagar` (ej. `RD$ 803,480.00`).
  4. `Costo Laboral Patronal (TSS)` (ej. `RD$ 145,070.00`).
- **Columnas de la Tabla ($\ge 640\text{ px}$)**:
  1. `Colaborador` (Nombre y Cédula).
  2. `Sucursal` (Sucursal asignada).
  3. `Salario Base` (Importe quincenal/mensual regular).
  4. `Extras / Novedades` (Suma de horas extras y compensaciones).
  5. `Ingreso Bruto` (Base de cotización).
  6. `TSS Empleado` (AFP 2.87% + SFS 3.04%).
  7. `ISR Retenido` (Retención DGII).
  8. `Neto Liquidado` (Monto acreditado al trabajador).
  9. `TSS Patronal` (AFP 7.10% + SFS 7.09% + SRL 1.10% + INFOTEP 1.00%).
  10. `Costo Total Empresa` (Bruto + Aportes Patronales).
- **Controles Adicionales**: Casilla de verificación accesible para alternar periodos en borrador y periodos cerrados.

#### Pestaña 4: Bitácora de Auditoría (`AuditLog`) (`audit`)
- **KPIs Superiores**:
  1. `Total Eventos Auditados` (ej. `348 registros`).
  2. `Eventos de Asistencia` (ej. `210`).
  3. `Eventos de Nómina` (ej. `45`).
  4. `Acciones Administrativas` (ej. `93`).
- **Columnas de la Tabla ($\ge 640\text{ px}$)**:
  1. `Fecha / Hora` (DD/MM/AAAA hh:mm:ss a, `tabular-nums`).
  2. `Actor` (Nombre de usuario y badge de rol: `ADMIN`, `HR`, `SUPER_ADMIN`).
  3. `Acción` (Badge temático con el código: `PUNCH_APPROVE`, `PAYROLL_CLOSE`, `SHIFT_UPDATE`, etc.).
  4. `Entidad Afectada` (Tipo y referencia pública identificable).
  5. `Detalles` (Botón `"Ver Diff"` `Button ghost size-sm min-h-11`).
- **Tarjeta Móvil de Auditoría ($< 640\text{ px}$)**:
  - Fila superior con timestamp y badge de acción.
  - Línea con actor y entidad.
  - Botón táctil `"Ver detalles de auditoría"` a ancho completo.

---

### P2: Diálogo Modal de Inspección de Cambios de Auditoría (D1)

- **Disparador**: Botón `"Ver Diff"` en cualquier registro de la pestaña `audit`.
- **Estructura visual**:
  - Encabezado: Título `Inspección de Evento de Auditoría` con código de evento, usuario responsable y fecha/hora exacta.
  - Cuerpo: Tabla de dos columnas de cambios:
    - Columna izquierda: `Valor Anterior`.
    - Columna derecha: `Valor Nuevo`.
    - Resaltado semántico discreto en celdas alteradas.
  - Pie informativo: Nota legal de confidencialidad: *"Metadatos sanitizados automáticamente según la Ley 172-13. Secretos, contraseñas y plantillas biométricas no forman parte del registro público de auditoría."*
  - Botón de cierre: `Button secondary` enfocado con `data-autofocus`.

---

## 4. Estados de UI

| Estado | Comportamiento Visual y Accesible |
|---|---|
| **Cargando (`loading`)** | Se muestra contenedor con altura mínima (320 px), con `Spinner` institucional centrado y leyenda textual con `aria-busy="true"` y texto para lectores de pantalla: *"Compilando datos del reporte…"* Las tablas previas se atenúan sutilmente sin saltos bruscos de diseño. |
| **Vacío (`empty`)** | Cuando no existen datos en el rango seleccionado, se renderiza el componente `EmptyState`: Ícono `FileX` `size-8 text-muted`, título *"No se encontraron registros en el rango seleccionado"*, descripción explicativa *"No existen marcajes o turnos registrados entre el DD/MM/AAAA y el DD/MM/AAAA para los filtros activos."*, y botón secundario de acción *"Restablecer filtros"* o *"Seleccionar Este Mes"*. |
| **Error de Validación (`error`)** | Si la fecha de inicio es superior a la fecha de fin o el rango supera 366 días, los controles se marcan con contorno `border-error` y se despliega un `Alert error` enfocado con `role="alert"` explicando la solución exacta. El botón de exportación se deshabilita preventivamente. |
| **Éxito (`success`)** | Al descargar un archivo CSV o completar la impresión, se presenta una notificación temporal no intrusiva con `role="status"`: *"Archivo checkin_reporte_*.csv exportado exitosamente."* |
| **Deshabilitado (`disabled`)** | Si la consulta está en curso o los filtros son inválidos, los botones de acción (`Exportar CSV`, `Imprimir`) adoptan fondo `bg-surface-muted`, texto `text-muted` y cursor `not-allowed`, con su razón vinculada mediante `aria-describedby`. |
| **Impresión (`@media print`)** | Formato de hoja limpia (blanco y negro institucional): se ocultan menús, barras de herramientas y botones; se inyecta el membrete empresarial superior formal, la fecha de emisión, el usuario emisor y el bloque de firma y sello de Recursos Humanos al pie. |

---

## 5. Design System Aplicado

- **Ruta de Master**: `design-system/checkin/MASTER.md`
- **Ruta de Override de Pantalla**: `design-system/checkin/pages/reportes.md`
- **Tokens de Color Semánticos (Prohibido Hex o `dark:` fijos)**:
  - Fondos: `bg-bg` (`#F7F7FA` / `#101218`), `bg-surface` (`#FFFFFF` / `#1A1D26`), `bg-surface-muted` (`#EEF0F4` / `#232733`), `bg-brand-soft` (`#EDEBFB` / `#262145`).
  - Textos: `text-fg` (`#16181D` / `#ECEDF2`), `text-muted` (`#5B6070` / `#A3A8B8`), `text-brand` (`#4C3BCF` / `#9D8FFF`), `text-brand-contrast` (`#FFFFFF` / `#101218`).
  - Bordes y focos: `border-border` (`#E3E5EB` / `#2C3040`), `border-input` (`#7D8294` / `#6B7085`), `outline-ring` (`--brand`).
  - Tonos de estado: `success` (aprobado/puntual), `warning` (retrasos/fuera de geocerca/borrador), `error` (ausencia/falla de validación), `info` (proyecciones/informativo).
- **Tipografía**: Hanken Grotesk (`--font-sans`). Uso estricto de la utilidad `tabular-nums` en todas las fechas, horas, minutos, importes monetarios en RD$, porcentajes y cifras de conteo.
- **Espaciado y Radios**: Escala de densidad 8 (`gap-3`/`gap-4`, `p-4`/`p-5`, `rounded-md` para controles interactivos, `rounded-lg` para tarjetas y contenedores de datos).
- **Íconos**: Exclusivamente `lucide-react`: `ClockCheck`, `Briefcase`, `CircleDollarSign`, `History`, `Download`, `Printer`, `FileSpreadsheet`, `AlertTriangle`, `Calendar`, `Building2`, `User`, `Filter`, `Search`, `Eye`, `Info`, `X`.

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

- [x] **Contraste de Color**:
  - Texto principal `text-fg` sobre `bg-surface`: ratio $> 16:1$ (claro) y $> 13:1$ (oscuro) (supera ampliamente el mínimo de 4.5:1).
  - Texto secundario `text-muted` sobre `bg-surface`: ratio $\approx 5.5:1$ (claro) y $\approx 6.5:1$ (oscuro) (cumple 4.5:1).
  - Pestaña activa `text-brand` sobre `bg-brand-soft`: ratio $\approx 7.0:1$ (claro) y $\approx 5.6:1$ (oscuro) (cumple 4.5:1).
  - Bordes de controles interactivos `border-input`: ratio $\ge 3:1$ en ambos modos.
  - Barras gráficas de progreso `bg-brand` sobre `bg-surface-muted`: ratio $> 4.5:1$ (supera el mínimo de 3:1 para elementos de interfaz).
- [x] **Áreas Táctiles y Objetivos Interactivos**:
  - Todos los botones de acción, pestañas, selectores y controles segmentados cuentan con altura mínima de $44\text{ px}$ (`min-h-11` o `min-h-[44px]`).
- [x] **Indicadores de Foco Visible**:
  - Enfoque con contorno `:focus-visible` global de 2 px con separación de 2 px (`outline-ring`).
  - Compensación con `scroll-padding-top` y `scroll-padding-bottom` para prevenir oclusión por barras fijas.
- [x] **Navegación Completa por Teclado**:
  - Barra de pestañas implementada con patrón accesible WAI-ARIA `role="tablist"`: teclas `ArrowLeft` y `ArrowRight` navegan entre pestañas, `Enter` / `Space` seleccionan, y `Home` / `End` se desplazan al inicio o final.
  - Modales con atrapado de foco nativo y tecla `Escape` para cerrar.
  - Orden de tabulación lógico y secuencial en todos los filtros.
- [x] **Semántica y Lectores de Pantalla**:
  - Pestañas con atributos explícitos `role="tab"`, `aria-selected="true|false"`, `aria-controls="panel-[categoria]"`.
  - Paneles de datos con `role="tabpanel"` y `aria-labelledby="tab-[categoria]"`.
  - Tablas de datos con `<caption className="sr-only">`, encabezados `scope="col"` y fila de totales con `scope="row"`.
  - Barras de progreso de sucursales con `role="progressbar"`, `aria-valuenow`, `aria-valuemin="0"`, `aria-valuemax="100"` y `aria-label` descriptivo.
  - Alertas de error con `role="alert"` y anuncios de actualización con `role="status"`.

---

## 7. Responsive y Adaptabilidad Progresiva

- **Móvil (< 640 px - Base 360 px)**:
  - Disposición vertical en una sola columna.
  - Pestañas en carrusel horizontal táctil deslizable con `overflow-x-auto`.
  - Filtros organizados verticalmente con controles táctiles nativos.
  - Las tablas mutan a tarjetas apiladas `MobileDataCard`, priorizando el nombre del colaborador, su porcentaje o total neto, y badges informativos.
  - Botones de exportación e impresión agrupados en cuadrícula de 2 columnas al tope del contenido.
- **Tablet (640 px a 1023 px)**:
  - Topbar institucional de 56 px y navegación inferior `bottom-nav`.
  - Presets de filtro en fila horizontal compacta.
  - KPIs en cuadrícula de 2x2.
  - Tabla de datos con contenedor de desplazamiento horizontal interno (`overflow-x-auto`).
- **Escritorio (≥ 1024 px)**:
  - Sidebar fija de 240 px a la izquierda.
  - Contenido expandido con márgenes amplios (`px-8 py-6`).
  - Grilla de 4 KPIs ejecutivos en una sola línea horizontal.
  - Tabla tabular densa a ancho completo con columnas numéricas alineadas a la derecha y subtotales agrupados por sucursal.

---

## 8. Decisiones Visuales para README

- **Biblioteca analítica por pestañas accesibles**: Se organiza la reportería en 4 categorías temáticas accesibles (`attendance`, `hours`, `payroll`, `audit`) con `role="tablist"` para evitar sobrecarga cognitiva y permitir cambios instantáneos sin recarga de página.
- **Filtros unificados con presets rápidos dominicanos**: Se implementan botones de un clic para periodos laborales habituales ("Esta quincena", "Este mes", "Mes anterior") y calendarios con validación estricta de 366 días para prevenir bloqueos de rendimiento.
- **Visualización comparativa por sucursal sin librerías pesadas**: Se diseñaron barras horizontales semánticas en HTML/CSS con `role="progressbar"` que ofrecen comparación ejecutiva instantánea sin añadir paquetes externos al bundle del cliente.
- **Tablas densas duales escritorio/móvil**: Se presentan tablas tabulares ricas con fila de totales (`tfoot`) en pantallas superiores a 640 px, mientras que en pantallas móviles se transforman automáticamente en tarjetas táctiles estructuradas.
- **Exportación segura contra Formula Injection y membrete print**: La descarga CSV incorpora BOM UTF-8 y escape contra inyección de comandos en hojas de cálculo, complementándose con una hoja `@media print` lista para emitir comprobantes institucionales formales.

---

## 9. Necesidades de Datos para el Arquitecto

*(Información de negocio requerida por la interfaz de usuario, sin fijar contratos ni endpoints específicos)*

1. **Parámetros Globales de Consulta**:
   - `category`: Identificador de la pestaña activa (`attendance` | `hours` | `payroll` | `audit`).
   - `from`: Fecha de inicio en formato `YYYY-MM-DD` (zona horaria `America/Santo_Domingo`).
   - `to`: Fecha de fin en formato `YYYY-MM-DD` (máximo 366 días de diferencia respecto a `from`).
   - `branchId`: Opcional (`all` | UUID de sucursal | `unassigned`).
   - `employeeId`: Opcional (`all` | UUID de colaborador).
   - `includeDrafts`: Booleano (relevante para el reporte de costos de nómina).
   - `auditAction`: Opcional (filtro de tipo de acción en auditoría).
   - `search`: Texto libre para filtrar auditoría por actor o entidad.
2. **Estructura de Datos para Asistencia (`attendance`)**:
   - Resumen ejecutivo: `% Puntualidad global`, `Días programados totales`, `Ausencias totales`, `Minutos de tardanza totales`, `Conteo fuera de geocerca`.
   - Comparativa por sucursal: Lista de sucursales con nombre, total asistencias, tasa de puntualidad (%) y minutos de retraso.
   - Detalle por colaborador: ID, nombre completo, puesto, sucursal, días programados, días asistidos, porcentaje de asistencia, días de ausencia, minutos de tardanza netos/brutos, salidas anticipadas, marcajes pendientes fuera de geocerca (con distancia en metros).
3. **Estructura de Datos para Horas y Recargos (`hours`)**:
   - Resumen ejecutivo: `Horas ordinarias totales`, `Horas extras 35% totales`, `Horas extras 100% totales`, `Costo estimado de recargos (RD$)`.
   - Comparativa por sucursal: Distribución de horas extras por sucursal.
   - Detalle por colaborador: ID, nombre, puesto, sucursal, tarifa horaria base, horas ordinarias (base 44h), horas extras 35% (Art. 203), horas extras 100% (Art. 203), horas nocturnas 15% (Art. 204), feriados 100% (Art. 205), total de horas y total monetario de recargos (RD$).
4. **Estructura de Datos para Costos de Nómina (`payroll`)**:
   - Resumen ejecutivo: `Total salarios brutos`, `Total retenciones TSS empleado`, `Total retenciones ISR`, `Total neto liquidado`, `Total aportes patronales TSS`, `Costo laboral total empresa`.
   - Comparativa por sucursal: Gasto laboral total por sucursal.
   - Detalle por colaborador/periodo: ID, nombre, sucursal, estado del periodo (`CLOSED` o `DRAFT`), salario base regular, monto horas extras/feriados, bruto gravable, descuento tardanzas, aporte AFP empleado (2.87%), aporte SFS empleado (3.04%), retención ISR, neto desembolsado, aporte AFP patronal (7.10%), aporte SFS patronal (7.09%), aporte SRL (1.10%), aporte INFOTEP (1.00%) y costo empresa consolidado.
5. **Estructura de Datos para Auditoría (`audit`)**:
   - Resumen ejecutivo: `Total eventos`, conteos agrupados por tipo de entidad.
   - Detalle de registros: ID de log, fecha/hora ISO, actor (ID, nombre, rol), acción ejecutada (`PUNCH_APPROVE`, `PAYROLL_CLOSE`, etc.), entidad afectada (tipo, ID legible), metadatos JSON sanitizados (objetos `before` y `after` libres de hashes, contraseñas y biometría).
6. **Metadatos Empresariales para Membrete de Impresión**:
   - Razón social de la empresa, RNC institucional, dirección fiscal o sucursal y nombre del usuario autenticado emisor.

---

## 10. Trazabilidad de Búsquedas (`ui-ux-pro-max`)

| Comando Ejecutado | Intención / Dominio | Hallazgo Clave Seleccionado | Aplicación en el Diseño |
|---|---|---|---|
| `python search.py "analytics dashboard reporting tables" --domain ux` | UX / Tablas analíticas | Resultado 1: "Table Handling - Responsive: Tables can overflow on mobile. Do: Use horizontal scroll or card layout." | Se implementó el contenedor `overflow-x-auto` en tablas para pantallas $\ge 640\text{ px}$ y mutación automática a tarjetas estructuradas en $< 640\text{ px}$. |
| `python search.py "table filter search" --domain ux` | UX / Filtros y búsqueda | Resultado 2: "Search - No Results: Show 'No results' with suggestions. Don't: Blank screen or '0 results'." | Se especificó el estado vacío `EmptyState` con explicación contextual clara y botón de restablecimiento rápido de filtros. |
| `python search.py "bar chart comparison" --domain chart` | Visualización / Gráficos | Resultado 2: "Compare Categories: Bar Chart (Horizontal or Vertical). Accessibility Risk: low. Use direct category/value labels; never encode category solely by bar color." | Se seleccionó el patrón de barras horizontales semánticas por sucursal en HTML/CSS accesible con `role="progressbar"` y cifras `tabular-nums` adyacentes. |
| `python search.py "tabs keyboard navigation" --domain ux` | UX / Accesibilidad de pestañas | Resultado 1: "Keyboard Navigation: Keep tab order aligned with visual order. Web users need complete keyboard navigation with visible focus on every operable control." | Se estructuró el selector de categorías bajo la especificación WAI-ARIA `role="tablist"`, `role="tab"`, `role="tabpanel"` con navegación por flechas y `:focus-visible`. |
| `python search.py "reports export audit download" --domain icons` | Iconografía / Acciones | Resultado 1: Ícono de descarga semántico para exportación. | Se estandarizaron los íconos de `lucide-react`: `Download`, `FileSpreadsheet`, `Printer`, `ClockCheck`, `Briefcase`, `CircleDollarSign`, `History`, `AlertTriangle`. |
| `python search.py "analytics reporting audit export payroll attendance" --design-system --persist -p "checkin" --output-dir "d:\GeboArt.Dev\CheckIn" --page "reportes" --density 8` | Design System / Override | Se generó la plantilla base de override con densidad 8 para vistas de dashboard/datos. | Se redactó `design-system/checkin/pages/reportes.md` con los tokens y reglas formales de la pantalla sin inventar variables ni alterar MASTER. |

---

Diseño UX listo para el arquitecto.

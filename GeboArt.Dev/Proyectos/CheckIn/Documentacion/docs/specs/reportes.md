# Spec: Módulo de Reportes, Analítica y Exportaciones (/admin/reportes)

Fecha: 2026-10-19 · Estado: Propuesta para aprobación del dueño · Versión: 1.0.0  
Fuentes y referencias normativas:
- Código de Trabajo de la República Dominicana (Ley 16-92: Arts. 138, 147, 156, 185, 201, 203, 204, 205) [Seguro].
- Ley del Sistema Dominicano de Seguridad Social (Ley 87-01 y resoluciones CNSS sobre AFP, SFS, SRL, INFOTEP) [Seguro].
- Código Tributario de la República Dominicana (Ley 11-92 y normas de retención de asalariados DGII) [Seguro].
- Ley 172-13 sobre Protección de Datos de Carácter Personal en República Dominicana [Seguro].
- Estándares OWASP Top 10: Mitigación de CSV Formula Injection (CWE-1236) [Seguro].
- Módulo de Nómina (`docs/specs/nomina.md`) y Turnos (`docs/specs/turnos-recurrencia.md`) [Seguro].

---

## 1. Objetivo

Las pequeñas y medianas empresas dominicanas carecen de una herramienta unificada para fiscalizar la asistencia, conciliar horas extras con base en la Ley 16-92, auditar costos de nómina e inspeccionar la trazabilidad de cambios administrativos, dependiendo de hojas de cálculo dispersas que generan errores de liquidación y vulnerabilidad ante inspecciones laborales del Ministerio de Trabajo [Seguro].

Esta funcionalidad dota a CheckIn de un centro de reportería y analítica comercial integral en `/admin/reportes`: permite a directores y gestores de recursos humanos consultar datos operacionales y financieros consolidados, aplicar filtros por rango de fechas, sucursal y empleado, visualizar indicadores ejecutivos interactivos, exportar datos en CSV sanitizado compatible con Excel y emitir comprobantes impresos o en PDF con membrete institucional formal [Seguro].

Beneficiarios directos:
1. **Dueños y Directores Generales (`SUPER_ADMIN`, `ADMIN`)**: control de horas extras acumuladas, ausentismo laboral, costo total de la nómina y supervisión inmutable de acciones administrativas mediante `AuditLog` [Seguro].
2. **Gestores de Nómina y Recursos Humanos (`HR`)**: generación ágil de planillas de asistencia, reportes de recargos laborales para contabilidad y fiscalización de tardanzas minuto a minuto [Seguro].

---

## 2. Alcance y Matriz de Roles

El acceso al centro de reportes y a cada categoría analítica se rige por el principio de mínimo privilegio y confidencialidad salarial:

| Rol | Biblioteca y Filtros | Reporte Asistencia y Tardanzas | Reporte Horas Extras Ley 16-92 | Reporte Costos Nómina / TSS | Bitácora Auditoría (`AuditLog`) | Exportar CSV / Imprimir PDF |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| **SUPER_ADMIN** | Sí | Sí | Sí | Sí | Sí | Sí |
| **ADMIN** | Sí | Sí | Sí | Sí | Sí | Sí |
| **HR** | Sí | Sí | Sí | Sí | Sí | Sí |
| **SUPERVISOR** | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] |
| **EMPLOYEE** | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] |

> [!IMPORTANT]
> **Confidencialidad salarial y auditoría**: El rol `SUPERVISOR` tiene restringido el acceso a `/admin/reportes` (`requireManager()`). Los supervisores operan exclusivamente en `/admin/asistencia` y `/admin/turnos` dentro de su sucursal asignada, impidiendo la exposición de remuneraciones, costos TSS o bitácoras del sistema [Seguro].

---

## 3. Historias de Usuario

| # | MoSCoW | Historia |
|---|---|---|
| **H1** | **Must** | Como Admin o HR, quiero acceder a una biblioteca centralizada de reportes organizada por categorías temáticas con filtros unificados (rango de fechas predefinido o personalizado, sucursal y empleado), para localizar rápidamente la información requerida sin reconfigurar parámetros en cada vista. |
| **H2** | **Must** | Como Admin o HR, quiero consultar el Reporte de Asistencia, Puntualidad y Tardanzas, visualizando días laborados vs programados, ausencias, minutos de tardanza acumulados, salidas tempranas y marcajes fuera de geocerca, para evaluar el cumplimiento del horario laboral. |
| **H3** | **Must** | Como Admin o HR, quiero generar el Reporte de Horas Trabajadas, Extras (35% y 100%), Recargo Nocturno (15%) y Feriados Laborados desglosado por empleado y sucursal según la Ley 16-92, para alimentar la contabilidad y certificar las jornadas ante el Ministerio de Trabajo. |
| **H4** | **Must** | Como Admin o HR, quiero consultar el Reporte Consolidado de Costos de Nómina y Cargas Sociales (TSS: AFP, SFS, SRL, INFOTEP e ISR de asalariados), para fiscalizar los desembolsos netos y las obligaciones patronales y laborales en periodos cerrados o en borrador. |
| **H5** | **Must** | Como Admin o HR, quiero explorar la Bitácora de Auditoría Inmutable (`AuditLog`) aplicando filtros por fecha, tipo de acción, actor y entidad afectada, visualizando marcas de tiempo exactas y metadatos sanitizados sin hashes ni secretos, para garantizar la trazabilidad de cualquier cambio operativo o administrativo. |
| **H6** | **Must** | Como Admin o HR, quiero exportar cualquier reporte generado a formato CSV sanitizado (compatible con Microsoft Excel mediante BOM UTF-8) e imprimirlo en vista limpia (`@media print` / PDF) con membrete corporativo, RNC y rango de consulta, para respaldar trámites bancarios, auditorías fiscales o archivos físicos. |
| **H7** | **Should** | Como Admin o HR, quiero visualizar tarjetas de indicadores ejecutivos (KPIs) en la cabecera de cada reporte y gráficos comparativos de barras de asistencia y horas extras por sucursal, para identificar patrones operativos y desviaciones de forma visual antes de profundizar en la tabla. |
| **H8** | **Won't (esta entrega)** | Como Admin, programar el envío recurrente automatizado de reportes por correo electrónico mediante cron externo (pospuesto para evitar dependencias directas de pasarelas SMTP en esta fase). |

---

## 4. Criterios de Aceptación Detallados (Gherkin)

### H1. Biblioteca Centralizada de Reportes y Filtros Unificados (Must)

```gherkin
Escenario: Acceso al centro de reportes y catálogo de categorías
  Dado que un usuario autenticado con rol "ADMIN" o "HR" ingresa a "/admin/reportes"
  Cuando la página carga
  Entonces se despliega la biblioteca de reportes clasificada en cuatro pestañas o categorías:
    | Categoría | Reportes Incluidos |
    | Operativos | Asistencia y Puntualidad, Novedades de Marcaje (Fuera de Geocerca / Rechazados) |
    | Laborales | Horas Ordinarias, Horas Extras (35% y 100%), Nocturnidad (15%) y Feriados (Art. 205) |
    | Financieros | Costos de Nómina, Resumen de Cargas Sociales TSS (Laboral / Patronal) e ISR DGII |
    | Auditoría | Bitácora Inmutable del Sistema (AuditLog) |
  Y se muestra la barra de filtros unificada en la parte superior

Escenario: Aplicación de selectores de rango de fecha predeterminados y personalizados
  Dado que el gestor de HR está en la biblioteca de reportes
  Cuando interactúa con el selector de fechas
  Entonces el sistema ofrece los siguientes presets rápidos:
    | Preset | Rango Computado (Zona horaria America/Santo_Domingo) |
    | "Esta semana" | Desde el lunes actual a las 00:00:00 hasta el domingo actual a las 23:59:59 |
    | "Esta quincena" | Día 1 al 15 del mes actual, o día 16 al último día del mes según la fecha de hoy |
    | "Este mes" | Día 1 al último día del mes calendario actual |
    | "Mes anterior" | Día 1 al último día del mes calendario inmediatamente precedente |
    | "Personalizado" | Permite seleccionar fecha inicio y fecha fin mediante calendarios de fecha |
  Y al cambiar el preset, la consulta actualiza los datos automáticamente sin recargar la página completa

Escenario: Validación de rango máximo de fechas (prevención DoS / desbordamiento)
  Dado que el usuario selecciona el modo "Personalizado"
  Cuando ingresa un rango superior a 366 días naturales (ej. 400 días)
  Entonces el sistema deshabilita la consulta
  Y muestra un mensaje de advertencia: "El rango máximo de consulta para reportes es de 366 días (1 año calendario)" [Seguro]
  Y cuando la fecha de inicio es posterior a la fecha de fin, se muestra el error: "La fecha inicial no puede ser mayor que la fecha final"

Escenario: Filtro de alcance por sucursal y empleado
  Dado un tenant con 3 sucursales ("Principal", "Santiago", "Zona Oriental") y 50 colaboradores
  Cuando el usuario filtra por Sucursal = "Santiago"
  Entonces el selector de empleados se actualiza mostrando únicamente los colaboradores vinculados a "Santiago"
  Y la tabla del reporte filtra automáticamente los registros correspondientes a esa sucursal
  Y al seleccionar "Todas las sucursales" y "Todos los empleados", se restablece la visión global de la empresa
```

---

### H2. Reporte de Asistencia, Puntualidad y Tardanzas (Must)

```gherkin
Escenario: Consolidación de asistencia contra turnos programados
  Dado un empleado con 20 turnos publicados en el mes de octubre de 2026
  Y registra 18 días con marcaje de entrada aprobado, 2 días de ausencia no justificada y 4 días con llegadas tarde
  Cuando el usuario ejecuta el "Reporte de Asistencia y Puntualidad" para dicho mes
  Entonces la fila del empleado detalla exactamente:
    | Métrica | Valor Computado |
    | Días Programados | 20 |
    | Días Asistidos | 18 |
    | Ausencias | 2 |
    | Tardanzas (veces) | 4 |
    | Porcentaje de Asistencia | 90.0% (18 asistidos / 20 programados) |
  Y los días libres contratados o feriados sin turno no se contabilizan como ausencias [Seguro]

Escenario: Desglose de minutos de tardanza y salidas tempranas
  Dado que un colaborador registra en un turno de entrada a las 08:00 un marcaje a las 08:25 (tolerancia: 10 min)
  Y en su turno de salida programada a las 17:00 registra su salida a las 16:40
  Cuando se emite el reporte de asistencia detallado
  Entonces el sistema computa 25 minutos brutos de retraso (o 15 minutos netos tras tolerancia según regla de empresa)
  Y computa 20 minutos de salida anticipada
  Y acumula ambos indicadores en el totalizador individual del reporte

Escenario: Identificación de marcajes fuera de geocerca y pendientes
  Dado un rango de fechas con 100 marcajes totales en la empresa
  Y 3 marcajes fueron registrados con la bandera "OUT_OF_GEOFENCE" y estado "PENDING"
  Cuando se consulta el reporte de asistencia
  Entonces dichos marcajes se muestran destacados con una insignia visual "Pendiente (Fuera de Geocerca)"
  Y se incluye la distancia en metros registrada en el momento del marcaje (ej. "a 320 m de la sucursal")
```

---

### H3. Reporte de Horas Trabajadas, Horas Extras y Feriados (Ley 16-92) (Must)

```gherkin
Escenario: Desglose laboral conforme a límites legales dominicanos
  Dado que un empleado acumula en una semana laboral 54 horas aprobadas de labor efectiva
  Y 6 de esas horas fueron realizadas en jornada nocturna (entre 21:00 y 07:00)
  Y laboró 1 jornada completa en día feriado nacional con autorización de RRHH
  Cuando se genera el "Reporte de Horas y Recargos Laborales"
  Entonces las horas se clasifican de forma exacta:
    | Concepto Legal | Horas Computadas | Base de Compensación |
    | Horas Ordinarias (Art. 147) | 44.00 h | Tarifa regular 100% |
    | Horas Extras al 35% (Art. 203) | 10.00 h | Tarifa regular × 1.35 (semana >44 h y <=68 h) |
    | Horas Extras al 100% (Art. 203) | 0.00 h | Tarifa regular × 2.00 (sobre 68 h) |
    | Horas Nocturnas (Art. 204) | 6.00 h | Recargo adicional del 15% sobre horas ordinarias |
    | Horas en Feriado (Art. 205) | 8.00 h | Salario ordinario + 100% de recargo legal |
  Y el sistema calcula el importe monetario estimado multiplicando cada categoría por la tarifa horaria del empleado [Seguro]

Escenario: Agrupación y subtotalización por sucursal
  Dado un tenant con empleados distribuidos en "Sucursal Bella Vista" y "Sucursal Piantini"
  Cuando se consulta el reporte de horas trabajadas
  Entonces la vista agrupa las filas por sucursal
  Y presenta al pie de cada grupo una fila de subtotales con:
    - Sumatoria de Horas Ordinarias
    - Sumatoria de Horas Extras 35% y 100%
    - Sumatoria de Horas Nocturnas y Feriados
    - Costo total de recargos laborales por sucursal
```

---

### H4. Reporte Consolidado de Costos de Nómina y Cargas Laborales/Patronales (TSS/DGII) (Must)

```gherkin
Escenario: Consolidación de periodos de nómina por rango de fechas
  Dado que existen 2 periodos de nómina en estado "CLOSED" en el mes de septiembre de 2026
  Cuando el usuario genera el "Reporte de Costos de Nómina y Cargas Sociales" para septiembre
  Entonces el sistema suma los valores exactos de los items de nómina asociados:
    | Rubro Financiero | Composición de la Sumatoria |
    | Total Salarios Base | Suma de `regularAmount` de todos los colaboradores |
    | Total Horas Extras y Feriados | Suma de `overtime35Amount` + `overtime100Amount` + `holidayAmount` |
    | Total Ingresos Brutos | Suma de `grossAmount` de los periodos computados |
    | Retención TSS Empleado | Suma de `afpEmployee` (2.87%) + `sfsEmployee` (3.04%) |
    | Retención ISR Asalariados | Suma de `isrAmount` retenido conforme DGII |
    | Total Descuentos Tardanzas | Suma de `lateDeduction` aplicada formalmente |
    | Salario Neto Desembolsado | Suma de `netAmount` liquidado |
  Y desglosa en una sección informativa las Cargas Patronales de Ley:
    - Aporte Patronal AFP (7.10%)
    - Aporte Patronal SFS (7.09%)
    - Seguro de Riesgos Laborales SRL (1.10%)
    - Aporte Técnico Profesional INFOTEP (1.00%)
    - Costo Total Empresa = Ingresos Brutos + Total Aportes Patronales [Seguro]

Escenario: Inclusión transparente de periodos en estado borrador o revisión
  Dado que existe un periodo quincenal en estado "DRAFT" dentro del rango seleccionado
  Cuando se visualiza el reporte de costos
  Entonces los valores proyectados del periodo en borrador se presentan diferenciados con una etiqueta "Proyección (Borrador)"
  Y el usuario dispone de una casilla de verificación "Incluir periodos no cerrados" para alternar entre costos reales cerrados y proyectados
```

---

### H5. Explorador de Bitácora de Auditoría Inmutable (`AuditLog`) (Must)

```gherkin
Escenario: Filtrado y visualización cronológica de eventos de auditoría
  Dado que se han producido 150 modificaciones administrativas en la empresa en los últimos 30 días
  Cuando el usuario accede al "Reporte de Auditoría del Sistema"
  Entonces los registros se presentan ordenados cronológicamente del más reciente al más antiguo
  Y cada fila detalla:
    - Fecha y hora exacta (formato local DD/MM/YYYY hh:mm a)
    - Actor responsable (Nombre y rol del usuario, o "Sistema")
    - Acción ejecutada (ej. "PUNCH_APPROVE", "PAYROLL_CLOSE", "SHIFT_UPDATE", "EMPLOYEE_CREATE")
    - Entidad afectada y su identificador público (ej. "Marcaje #cl78...", "Nómina #Q1-Oct-2026")
  Y el usuario puede filtrar específicamente por tipo de acción, actor o entidad

Escenario: Protección de datos sensibles y sanitización de diff (Ley 172-13)
  Dado un evento de auditoría correspondiente a la modificación de un empleado o usuario
  Cuando el administrador pulsa "Ver detalles / Diff" para inspeccionar los estados "before" y "after"
  Entonces el sistema muestra los campos de negocio modificados (ej. `salaryAmount`: "35000" -> "40000", `branchId`: "Sucursal A" -> "Sucursal B")
  Y excluye categóricamente o censura con `[REDACTED]` cualquier propiedad que contenga:
    - `passwordHash`
    - `pinHash`
    - `faceTemplateEnc`
    - `kioskSecret`
  Y ningún secreto criptográfico o dato biométrico es jamás renderizado en pantalla ni exportado [Seguro]
```

---

### H6. Exportación Segura a CSV e Impresión Formato Membretado `@media print` / PDF (Must)

```gherkin
Escenario: Exportación a CSV compatible con Excel y sanitizado contra Formula Injection
  Dado cualquier reporte generado en pantalla con 40 filas
  Y el apellido de un colaborador registrado es "=HYPERLINK(\"http://malicious.site\")" o "+1234"
  Cuando el usuario hace clic en el botón "Exportar a CSV"
  Entonces el navegador descarga un archivo nombrado con la convención:
    `checkin_<tipo-reporte>_<rango-fechas>_<timestamp>.csv`
  Y el contenido del archivo incluye el Byte Order Mark UTF-8 (`\uFEFF`) al inicio para garantizar que tildes y caracteres especiales se abran correctamente en Microsoft Excel
  Y el campo malicioso es sanitizado anteponiendo una comilla simple (`'`) de escape, quedando `"'=HYPERLINK(...)"`
  Y los valores numéricos con comas decimales se formatean o entrecomillan según RFC 4180 evitando desfasar columnas [Seguro]

Escenario: Generación de vista imprimible y PDF formal (@media print)
  Dado un reporte de asistencia o de costos de nómina cargado en pantalla
  Cuando el usuario hace clic en "Imprimir / Guardar PDF" o activa el atajo del navegador (Ctrl+P / Cmd+P)
  Entonces el diseño de impresión (`@media print`):
    - Oculta la barra de navegación lateral, el menú superior, botones de acción y paginadores
    - Renderiza un membrete superior formal con el Nombre de la Empresa, RNC, Dirección/Sucursal y Logo si está configurado
    - Imprime el título del reporte, el rango de fechas analizado y la leyenda: "Generado por [Usuario] el DD/MM/YYYY a las hh:mm a"
    - Mantiene los encabezados de tabla repetidos en cada página impresa (`thead { display: table-header-group }`)
    - Evita quiebres de página huérfanos dentro de las filas de datos (`tr { page-break-inside: avoid }`)
    - Incluye al pie un bloque formal para firma y sello de "Responsable de Recursos Humanos" y número de página
```

---

### H7. Indicadores Ejecutivos (KPIs) y Comparativa Visual por Sucursal (Should)

```gherkin
Escenario: Visualización de tarjetas métricas en cabecera de reporte
  Dado que se consulta el Reporte de Asistencia para la última quincena
  Cuando finaliza la carga de datos
  Entonces en la parte superior se despliegan 4 tarjetas métricas ejecutivas:
    | Tarjeta KPI | Definición y Cálculo |
    | % Puntualidad Global | Marcajes a tiempo / Total marcajes requeridos × 100 |
    | Horas Extras Totales | Sumatoria de horas extras al 35% y al 100% en el periodo |
    | Minutos Tardanza Acumulados | Suma total de minutos sobre tolerancia en el tenant |
    | Ausencias Totales | Días programados sin ningún marcaje registrado |
  Y cada tarjeta indica la variación porcentual con respecto al periodo equivalente inmediato anterior [Probable]

Escenario: Gráfica comparativa de asistencia y horas extras por sucursal
  Dado un tenant multi-sucursal con reportes consolidados
  Cuando el usuario activa la pestaña "Vista Gráfica"
  Entonces se renderiza un gráfico de barras comparando la distribución de horas extras y puntualidad por sucursal
  Y al pasar el cursor o hacer clic sobre una barra, un tooltip accesible desglosa el valor exacto y el porcentaje
```

---

## 5. Casos Borde y Reglas de Negocio Dominicanas

### 5.1. Consulta de Rangos Temporales sin Datos
- Si en el rango seleccionado no existen turnos ni marcajes (ej. empresa de reciente creación o sucursal sin operaciones), la pantalla debe mostrar un estado vacío explicativo: *"No se encontraron registros de [Reporte] para los filtros seleccionados"*.
- Las métricas de promedio y porcentaje deben mostrar `0.0%` o `N/A`, quedando estrictamente prohibidas excepciones por división entre cero (`NaN` o `Infinity`) [Seguro].

### 5.2. Empleados Inactivos o Desvinculados con Histórico en el Rango
- Si un colaborador fue marcado como `active: false` pero registra turnos o marcajes dentro del rango consultado, **debe ser incluido en el reporte** para garantizar la integridad histórica y contable de los periodos pasados [Seguro].
- Su nombre se identificará claramente con la etiqueta o sufijo `(Inactivo)` y no aparecerá en el selector para periodos futuros donde no haya tenido actividad.

### 5.3. Prevalencia de Excepciones sobre Horario Base Contractual
- Al computar los días programados y ausencias en el Reporte de Asistencia:
  1. Si un colaborador tiene una excepción puntual en `PublishedShift` (ej. día libre otorgado `isFreeDay: true`), prevalece sobre su contrato base y no computa como día programado laborable [Seguro].
  2. Si tiene turno publicado regular, ese turno define la hora de inicio y fin esperada.
  3. Si no existe excepción en `PublishedShift` pero su contrato (`Employee.shiftTemplateId`) tiene vigencia activa en la fecha y el día de la semana coincide con los días laborales pactados, se computa como día programado [Seguro].

### 5.4. Prevención Estricta de CSV Formula Injection (CWE-1236)
- Todo campo de tipo texto (nombre, apellido, notas de revisión, concepto de ajustes) susceptible de contener caracteres de control debe ser sanitizado antes de la serialización CSV.
- Si el primer carácter de cualquier celda es `=`, `+`, `-`, `@`, `\t` (tabulación) o `\r` (retorno de carro), el exportador debe anteponer obligatoriamente una comilla simple (`'`) para forzar a Excel y hojas de cálculo a interpretarlo como texto plano y bloquear la ejecución de macros o comandos DDE [Seguro].

### 5.5. Límite de Rango de Consulta y Paginación
- Para prevenir desbordamiento de memoria o agotamiento de CPU en el servidor ante consultas masivas, el rango máximo admitido por consulta es de **366 días (1 año calendario)** [Seguro].
- En la interfaz web, las tablas de detalle paginan los resultados en bloques de 50 registros, mientras que la exportación CSV emite el dataset completo del rango filtrado (respetando el límite anual).

### 5.6. Sanitización Inmutable en la Bitácora de Auditoría
- La consulta de `AuditLog` debe garantizar la protección de la intimidad y seguridad del tenant conforme a la Ley 172-13.
- Los campos JSON `before` y `after` deben ser filtrados en capa de servicio antes de su entrega al cliente, eliminando de raíz las claves `passwordHash`, `pinHash`, `faceTemplateEnc`, `biometricConsentText` y `kioskSecret` [Seguro].

---

## 6. Fuera de Alcance (Exclusiones de esta Fase)

1. **Envío programado automatizado por correo electrónico**: El despacho recurrente de reportes mediante cron jobs y plantillas HTML vía SMTP/Resend queda pospuesto para una fase posterior con infraestructura dedicada [Seguro].
2. **Generación directa de archivos binarios propietarios `.xlsx` nativos**: Se estandariza en exportaciones CSV bajo estándar RFC 4180 con BOM UTF-8, garantizando máxima compatibilidad con Microsoft Excel y Google Sheets sin sobrecargar el bundle del cliente con dependencias pesadas [Seguro].
3. **Generación y firma digital telemática de planillas DGT-3 y DGT-4 ante el Ministerio de Trabajo (SIRLA)**: El reporte laboral provee las columnas y datos requeridos, pero la carga telemática al portal gubernamental no está automatizada en esta fase [Seguro].
4. **Conexión mediante Webhooks o API de Business Intelligence externa**: No se contemplan conectores directos hacia PowerBI, Tableau o Looker en esta entrega [Seguro].
5. **Modificación interactiva de datos desde el reporte**: Las pantallas de reporte son estrictamente de solo lectura analítica; cualquier corrección debe ejecutarse en los módulos origen (`/admin/asistencia`, `/admin/turnos`, `/admin/nomina`) [Seguro].

---

## 7. Métricas de Éxito del Módulo

| Métrica | Objetivo Medible | Método de Verificación |
|---|---|---|
| **Tiempo de Carga de Reportes** | < 2.0 segundos (p95) para consultas de hasta 1 mes en empresas de 200 colaboradores | Medición en servidor y navegación cliente con dataset seed completo |
| **Tiempo de Exportación CSV** | < 1.5 segundos para datasets de hasta 10,000 filas filtradas | Descarga de archivo en entorno de staging |
| **Exactitud Contable y Fiscal** | 100% de coincidencia numérica (0 centavos de desviación) entre el reporte de costos y las tablas `PayrollPeriod` / `PayrollItem` | Suite de pruebas unitarias automatizadas y validación cruzada |
| **Compatibilidad con Microsoft Excel** | 0 quejas o errores de renderizado de caracteres especiales (tildes, `ñ`) al abrir CSVs generados | Verificación de apertura con UTF-8 BOM en Microsoft Excel para Windows/Mac |
| **Mitigación de Inyección de Fórmulas** | 100% de celdas con caracteres de comando (`=`, `+`, `-`, `@`) neutralizadas | Pruebas de seguridad automatizadas con payloads de inyección CSV |
| **Seguridad de Datos en Auditoría** | 0 apariciones de `pinHash`, `passwordHash` o datos biométricos en las respuestas JSON o vistas de `AuditLog` | Pruebas de regresión y análisis estático de serialización |
| **Calidad de Impresión Formal** | Cero desbordamientos de página y legibilidad completa de membrete y firmas en `@media print` | Inspección visual en modo print preview a resolución A4 y Carta |

---

## 8. Preguntas Abiertas

*No existen preguntas abiertas de negocio pendientes en esta iteración*:  
1. El acceso ha quedado formalmente restringido a `SUPER_ADMIN`, `ADMIN` y `HR` por mandato de confidencialidad salarial [Seguro].  
2. Los límites de recargos laborales aplican estrictamente la normativa de los Arts. 147, 203, 204 y 205 del Código de Trabajo Dominicano [Seguro].  
3. El formato de exportación inmediato adoptado es CSV con BOM UTF-8 y sanitización OWASP, complementado por vista de impresión limpia `@media print` para soporte de PDF nativo del navegador [Seguro].

---

Spec lista para aprobación del dueño.

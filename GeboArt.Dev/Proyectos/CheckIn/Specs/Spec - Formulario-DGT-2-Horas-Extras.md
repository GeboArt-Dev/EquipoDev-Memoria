---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p1_backlog: 7
modulo: "Formulario DGT-2 Horas Extraordinarias"
---

# Spec - Formulario DGT-2: Cartel Mensual de Horas Extraordinarias (Arts. 203, 204 y 205 del Código de Trabajo RD)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]]

## 1. Objetivo
Automatizar la generación, auditoría interactiva y exportación dual (CSV estandarizado para SIRLA/DGT y PDF institucional imprimible) del Formulario DGT-2 "Cartel Mensual de Horas Extraordinarias" conforme a los Arts. 203, 204 y 205 del Código de Trabajo de la República Dominicana (Ley 16-92) y su Reglamento de Aplicación 258-93 `[Seguro]`. Resuelve la dispersión de registros manuales y el riesgo de sanciones administrativas ante el Ministerio de Trabajo al consolidar con precisión matemática las horas suplementarias al 35% y horas extraordinarias/feriados al 100% devengadas a partir de la asistencia fáctica (`Punch`) y la liquidación salarial (`PayrollItem`) `[Seguro]`. Beneficia a Encargados de Recursos Humanos, Contadores, Administradores y Oficiales de Cumplimiento Laboral.

## 2. Historias de Usuario

- **HU-01 (Módulo Central DGT y Selector de Período para Formulario DGT-2)**: Como Encargado de RRHH o Administrador, quiero acceder a la pestaña o selector "DGT-2: Horas Extras" dentro de `/admin/reportes/dgt`, indicando el mes, año y sucursal de corte, para consultar de manera centralizada la relación mensual de horas suplementarias y extraordinarias de la organización `[Seguro]`.
- **HU-02 (Previsualización Tabular y Bento Grid de Horas Extras del Período)**: Como Analista de Nómina o Auditor Interno, quiero inspeccionar un resumen Bento Grid responsivo con Container Queries (`@container`) y una tabla analítica con desglose por colaborador (Cédula, Nombres y Apellidos, Cargo/Puesto, Salario Mensual Ordinario, Horas Extras 35%, Monto 35% en RD$, Horas Extras 100%, Monto 100% en RD$, Total Importe Horas Extras y Sucursal), para auditar la veracidad de los cálculos antes de su remisión formal `[Seguro]`.
- **HU-03 (Exportación de Archivo CSV Delimitado Compatible con DGT / SIRLA)**: Como Encargado de RRHH o Contador, quiero descargar la relación mensual en un archivo de texto delimitado (.csv) bajo la estructura exigida por la Dirección General de Trabajo (DGT) y el portal SIRLA, para realizar la declaración ministerial sin transcripciones manuales ni errores de formato `[Seguro]`.
- **HU-04 (Emisión de Reporte Oficial Imprimible en PDF con Casilla Ministerial y Sello)**: Como Gerente General o Representante Legal patronal, quiero generar un documento PDF en tamaño Carta (Letter) con membrete institucional, RNC, No. de Registro Patronal DGT, desglose de colaboradores, huella digital SHA-256 y casilla reglamentaria para firma patronal y sello de recepción de la DGT, para cumplir con la obligación de depósito físico, exhibición y archivo patronal `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Módulo Central DGT y Selector de Período para Formulario DGT-2

```gherkin
Escenario: Acceso al selector del Formulario DGT-2 en el módulo ministerial
  Dado que el usuario autenticado posee rol "ADMIN" o "HR"
  Cuando ingresa a la vista "/admin/reportes/dgt"
  Entonces la interfaz presenta un selector unificado de planillas con tres opciones claramente identificadas:
    | Opción | Descripción |
    | DGT-3 | Personal Fijo (Anual / Inicial) |
    | DGT-4 | Cambios en Planilla (Novedades Mensuales) |
    | DGT-2 | Cartel Mensual de Horas Extraordinarias (Arts. 203-205 CT) |
  Y al seleccionar "DGT-2", se despliegan los controles de filtro:
    - Selector de Año (por defecto el año en curso)
    - Selector de Mes calendario (Enero a Diciembre, por defecto el mes anterior cerrado o mes en curso)
    - Selector opcional de Sucursal ("Todas las Sucursales" o una sucursal específica).

Escenario: Control de acceso por roles en reportes DGT
  Dado que un usuario con rol operativo ("COLABORADOR" o "SUPERVISOR") intenta acceder a "/admin/reportes/dgt"
  Cuando el servidor evalúa la sesión activa
  Entonces deniega el acceso con código HTTP 403 y redirige al usuario a su panel operativo predeterminado.

Escenario: Consulta de período sin horas extraordinarias registradas
  Dado que en el mes y año seleccionados ningún colaborador devengó horas suplementarias ni extraordinarias
  Cuando el usuario ejecuta la consulta de "DGT-2"
  Entonces la interfaz muestra un estado vacío accesible (empty state) indicando: "No se registran horas extraordinarias ni suplementarias en el período seleccionado"
  Y los botones de exportación "Descargar CSV (SIRLA)" y "Descargar Resumen PDF" permanecen inhabilitados.
```

### HU-02: Previsualización Tabular y Bento Grid de Horas Extras del Período

```gherkin
Escenario: Visualización del resumen Bento Grid con Container Queries (@container)
  Dado que en el mes de "Octubre 2026" se liquidaron horas extras para la empresa
  Cuando el usuario consulta el Formulario DGT-2 de dicho período
  Entonces el sistema renderiza un Bento Grid responsivo (@container) compuesto por cuatro tarjetas métricas:
    | Tarjeta Métrica | Formato / Valor |
    | Colaboradores con Horas Extras | Cantidad entera de empleados únicos con horas extras > 0 |
    | Total Horas Suplementarias (35%) | Sumatoria en horas con 2 decimales (ej: 145.50 h) |
    | Total Horas Extraordinarias (100%) | Sumatoria en horas con 2 decimales (ej: 32.00 h) |
    | Masa Salarial Horas Extras | Monto acumulado total en RD$ (ej: RD$ 48,250.75) |
  Y las tarjetas adaptan su disposición visual de 1 a 4 columnas según el ancho del contenedor.

Escenario: Detalle tabular por colaborador y aplicación de factores legales
  Dado que un colaborador con Salario Ordinario Mensual de RD$ 30,000.00 acumuló:
    - 10.00 horas suplementarias diurnas (Art. 203 CT)
    - 4.00 horas extraordinarias en feriado o descanso (Arts. 204 y 205 CT)
  Cuando se visualiza la fila correspondiente en la tabla del DGT-2
  Entonces el sistema aplica estrictamente el factor divisor legal de 190.64 horas/mes (Art. 147 y 203 CT):
    - Salario por hora ordinario base: RD$ 30,000.00 / 190.64 = RD$ 157.36
    - Recargo 35% (Art. 203 CT): RD$ 157.36 * 1.35 = RD$ 212.44 por hora -> Monto 35%: RD$ 2,124.40
    - Recargo 100% (Arts. 204/205 CT): RD$ 157.36 * 2.00 = RD$ 314.72 por hora -> Monto 100%: RD$ 1,258.88
    - Total Importe Horas Extras: RD$ 3,383.28
  Y la fila expone las columnas en el siguiente orden:
    | Columna | Valor esperado |
    | Cédula | 11 dígitos formateados (XXX-XXXXXXX-X) |
    | Nombres y Apellidos | Nombre completo en mayúsculas |
    | Cargo / Puesto | Puesto oficial asignado |
    | Salario Ordinario | RD$ 30,000.00 |
    | Horas 35% | 10.00 |
    | Importe 35% | RD$ 2,124.40 |
    | Horas 100% | 4.00 |
    | Importe 100% | RD$ 1,258.88 |
    | Total Horas Extras | RD$ 3,383.28 |
    | Sucursal | Nombre de la sucursal asignada |

Escenario: Búsqueda reactiva y filtrado en tabla
  Dado que la consulta arroja 120 colaboradores con horas extras
  Cuando el usuario escribe en la casilla de búsqueda el número de cédula o apellido de un colaborador
  Entonces la tabla filtra inmediatamente las filas en pantalla sin recargar la página en tiempo menor a 100 ms.
```

### HU-03: Exportación de Archivo CSV Delimitado Compatible con DGT / SIRLA

```gherkin
Escenario: Descarga del archivo DGT-2 delimitado con sanitización antiexploit
  Dado que el usuario visualiza los datos del DGT-2 del período "2026-10" con 0 inconsistencias
  Cuando presiona el botón "Descargar CSV (SIRLA)"
  Entonces el sistema genera y descarga un archivo plano con codificación UTF-8 sin BOM
  Y el archivo se nombra bajo el estándar: "DGT2_[RNC]_[AÑO][MES].csv"
  Y el delimitador utilizado es coma (,) o punto y coma (;) respetando la configuración patronal
  Y cualquier campo de texto que inicie con caracteres ejecutables ("=", "+", "-", "@") se escapa anteponiendo comilla simple (') para mitigar inyección de fórmulas CSV
  Y las columnas del archivo estructurado corresponden a:
    1. Cedula (11 dígitos continuos sin guiones)
    2. Nombres
    3. Apellidos
    4. Cargo
    5. SalarioMensualOrdinario (numérico con 2 decimales y punto decimal)
    6. HorasExtras35 (numérico con 2 decimales)
    7. MontoExtras35 (numérico con 2 decimales)
    8. HorasExtras100 (numérico con 2 decimales)
    9. MontoExtras100 (numérico con 2 decimales)
    10. TotalPagarHorasExtras (numérico con 2 decimales)
    11. Sucursal
  Y el tiempo de compilación y descarga para 1,000 registros no supera los 1,500 ms.
```

### HU-04: Emisión de Reporte Oficial Imprimible en PDF con Casilla Ministerial y Sello

```gherkin
Escenario: Generación de reporte formal PDF para depósito físico ante la DGT
  Dado que el usuario consulta el DGT-2 de un mes concluido
  Cuando presiona el botón "Descargar Resumen PDF"
  Entonces el sistema compila un documento vectorial en PDF tamaño Carta (Letter, 8.5 x 11 pulgadas) con orientación vertical u horizontal según la densidad de columnas
  Y el encabezado del documento consigna:
    - Razón Social de la Empresa
    - Registro Nacional de Contribuyentes (RNC)
    - Número de Registro Patronal ante la DGT (No. DGT)
    - Título: "FORMULARIO DGT-2: CARTEL MENSUAL DE HORAS EXTRAORDINARIAS"
    - Período declarado: Mes y Año calendario
  Y el cuerpo contiene la tabla formalmente paginada con desglose por colaborador y fila de totales generales al pie
  Y el pie de página de la última hoja incluye:
    - Fecha, hora exacta de emisión y usuario emisor
    - Hash criptográfico de inmutabilidad (SHA-256) generado sobre el conjunto de datos
    - Espacio reglamentario con dos bloques simétricos:
      * Bloque Izquierdo: "Firma y Sello del Empleador o Representante Legal"
      * Bloque Derecho: "Casilla para Sello y Acuse de Recibo — Dirección General de Trabajo (DGT) / SIRLA"
  Y el archivo se descarga bajo el nombre: "DGT2_[RNC]_[AÑO][MES].pdf".
```

## 4. Prioridad MoSCoW por Historia

| Historia | Descripción | Prioridad MoSCoW | Justificación |
|---|---|:---:|---|
| **HU-01** | Selector unificado DGT-2 y filtros de período en `/admin/reportes/dgt` | **Must** | Punto de entrada y contextualización obligatoria del reporte. |
| **HU-02** | Previsualización tabular detallada y Bento Grid reactivo (`@container`) | **Must** | Base de auditoría y conciliación previa a la declaración formal. |
| **HU-03** | Exportación de archivo CSV compatible con especificación SIRLA/DGT | **Must** | Entregable técnico indispensable para el depósito electrónico masivo. |
| **HU-04** | Emisión de reporte imprimible oficial en PDF con casilla ministerial y SHA-256 | **Must** | Requisito formal probatorio ante inspecciones de la DGT (Arts. 203-205 CT). |
| **HU-05** | Filtro avanzado por departamento o centro de costo | **Could** | Optimización para corporaciones multi-departamentales. |
| **HU-06** | Envío telemático bidireccional por API REST a SIRLA | **Won't** | Inviable: el Ministerio de Trabajo no ofrece API pública para DGT-2. |

## 5. Fuera de Alcance

- Modificación manual directa de horas o tarifas en la grilla del DGT-2 (las correcciones de asistencia o nómina deben procesarse en `/admin/asistencia` o recálculo de nómina).
- Trámites directos de recepción o timbrado electrónico ante servidores del Ministerio de Trabajo sin intervención de usuario.
- Integración de otros formularios ministeriales como DGT-5 (Personal Móvil) o DGT-11 (Trabajadores de Temporada) en esta iteración.
- Cómputo de horas extras en nóminas abiertas cuando no existan ponches registrados o cuando las horas extras no hayan sido aprobadas por el flujo de supervisión.

## 6. Métricas de Éxito

- **Exactitud Contable Laboral**: $100\%$ de correspondencia aritmética entre los importes calculados en el DGT-2 y los rubros de horas extras de las nóminas del mes `[Seguro]`.
- **Rendimiento de Consulta y Renderizado**: Tiempo de respuesta de previsualización en UI $\le 1,200\text{ ms}$ para lotes de hasta 500 colaboradores con horas extraordinarias `[Seguro]`.
- **Eficacia de Exportación**: $0$ rechazos de formato en la importación de archivos CSV en la plataforma SIRLA atribuibles a estructura o delimitadores `[Probable]`.
- **Reducción de Tiempo de Gestión**: Disminución de $\ge 95\%$ en el tiempo de preparación del cartel de horas extras de la empresa (de 2-4 horas mensuales en Excel a $\le 1$ minuto en CheckIn) `[Probable]`.

## 7. Preguntas Abiertas

1. **Tratamiento de semanas partidas en corte mensual (Week-Spanning)**: ¿Las horas suplementarias al 35% generadas en semanas que inician en un mes y culminan en el siguiente deben computarse en el DGT-2 por la fecha exacta en que ocurrió la jornada excedente (corte diario fáctico) o por la fecha de pago de la nómina? `[Probable]` *(Recomendación PO: Imputar al DGT-2 del mes fáctico en que se prestaron los servicios bajo el principio de devengo laboral del Código de Trabajo).*
2. **Corte con nóminas en estado Borrador (`DRAFT`)**: ¿Se debe permitir la generación del DGT-2 si la nómina de la segunda quincena está en borrador pero con ponches ya auditados? `[Probable]` *(Recomendación PO: Permitir previsualización y exportación con un banner informativo indicando "Datos preliminares: nómina en borrador").*
3. **Manejo de colaboradores que desempeñaron más de un puesto en el mes**: ¿Se reporta el puesto vigente al cierre del período mensual o el puesto donde devengó la mayor proporción de horas extras? `[Probable]` *(Práctica habitual ministerial: último cargo o puesto activo del colaborador al corte del mes).*

---

Spec lista para aprobación del dueño.

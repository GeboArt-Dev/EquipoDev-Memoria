---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p0_backlog: 1
modulo: "Planillas DGT-3 y DGT-4 SIRLA"
---

# Spec - Generación Automatizada de Planillas DGT-3 y DGT-4 para SIRLA (Ministerio de Trabajo RD)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro P0]]

## 1. Objetivo
Automatizar la generación, validación pre-vuelo y exportación de las planillas oficiales DGT-3 (Personal Fijo) y DGT-4 (Cambios Mensuales de Personal) en formatos compatibles con la plataforma SIRLA del Ministerio de Trabajo de la República Dominicana `[Seguro]`. La funcionalidad erradica la transcripción manual de datos laborales, previene sanciones por presentación extemporánea o defectuosa bajo el Código de Trabajo `[Seguro]` y provee reportes ejecutivos sellados en PDF para archivo patronal. Beneficia a Encargados de Gestión Humana, Contadores, Administradores y Oficiales de Cumplimiento Laboral.

## 2. Historias de Usuario

- **HU-01 (Módulo Central de Reportes DGT y Selección de Planillas)**: Como Encargado de RRHH o Administrador, quiero acceder a una sección especializada de reportes DGT en `/admin/reportes/dgt` con selector intuitivo entre DGT-3 y DGT-4, para centralizar las obligaciones ministeriales de la empresa en una sola pantalla `[Seguro]`.
- **HU-02 (Generación y Previsualización de Planilla DGT-3 de Personal Fijo)**: Como Encargado de RRHH, quiero seleccionar un año fiscal o fecha de corte (por defecto el año en curso) y visualizar el listado completo de colaboradores activos con relación laboral vigente, para validar la nómina fija anual antes de su remisión formal al Ministerio de Trabajo `[Seguro]`.
- **HU-03 (Generación y Previsualización Clasificada de Planilla DGT-4 de Cambios Mensuales)**: Como Encargado de RRHH, quiero seleccionar un mes y año calendario para visualizar y filtrar por pestañas o badges los movimientos laborales del período (Altas, Bajas, Modificaciones Salariales y Cambios de Puesto), para auditar las novedades ocurridas previo a su reporte ministerial `[Seguro]`.
- **HU-04 (Validaciones Previas al Depósito / Pre-flight Validation)**: Como Administrador de RRHH, quiero que el sistema ejecute un análisis automático de integridad sobre los registros a reportar (cédula con Módulo 10, salarios no nulos, puestos asignados y fechas coherentes) señalando advertencias y bloqueando la descarga si existen inconsistencias críticas, para evitar el rechazo de la carga en el portal SIRLA `[Seguro]`.
- **HU-05 (Exportación de Archivo Delimitado Compatible con SIRLA)**: Como Encargado de RRHH o Contador, quiero descargar el archivo de datos estructurado en formato delimitado (.csv / .txt) bajo la disposición y sintaxis exigida por SIRLA, para realizar la carga masiva en el portal ministerial sin manipulación manual de columnas `[Seguro]`.
- **HU-06 (Generación de Comprobante / Resumen Ejecutivo en PDF con Metadatos Patronales)**: Como Director de RRHH o Gerente Legal, quiero generar un resumen impreso en PDF con RNC, Razón Social, No. DGT de registro patronal, fecha/hora de emisión, desglose de totales y casilla formal de acuse de radicación, para salvaguardar el archivo físico y evidencias de auditoría interna `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Módulo Central de Reportes DGT y Selección de Planillas

```gherkin
Escenario: Acceso al módulo DGT desde el panel administrativo
  Dado que el usuario autenticado tiene rol "ADMIN" o "RRHH"
  Cuando navega a la ruta "/admin/reportes/dgt" o hace clic en la pestaña "DGT (SIRLA)" dentro de "/admin/reportes"
  Entonces el sistema presenta el encabezado "Planillas Oficiales DGT / SIRLA"
  Y muestra un selector con dos opciones claramente diferenciadas: "DGT-3: Personal Fijo (Anual / Inicial)" y "DGT-4: Cambios en Planilla (Mensual)"
  Y el selector muestra por defecto seleccionada la planilla DGT-3 con el año en curso.

Escenario: Restricción de acceso para roles no autorizados
  Dado que un usuario autenticado con rol operativo ("COLABORADOR" o "SUPERVISOR") intenta acceder a "/admin/reportes/dgt"
  Cuando se evalúan los permisos de navegación
  Entonces el sistema deniega el acceso con código HTTP 403 y redirige al panel correspondiente a su rol.
```

### HU-02: Generación y Previsualización de Planilla DGT-3 de Personal Fijo

```gherkin
Escenario: Previsualización exitosa de colaboradores fijos al corte
  Dado que la empresa tiene 45 colaboradores con contrato activo y 5 colaboradores en estado inactivo o terminado
  Cuando el usuario selecciona "DGT-3" y el año fiscal "2027" con corte al 15 de enero
  Y presiona "Generar Vista Previa"
  Entonces la tabla de previsualización despliega exactamente los 45 colaboradores activos
  Y para cada registro se visualizan en columnas:
    | Columna | Requisito de Datos |
    | Cédula | 11 dígitos numéricos sin guiones |
    | Nombres y Apellidos | Texto completo en mayúsculas |
    | Sexo | 'M' o 'F' |
    | Nacionalidad | Denominación o código correspondiente |
    | Fecha de Ingreso | Formato estándar DD/MM/YYYY |
    | Cargo / Puesto | Nombre de la posición asignada (JobPosition) |
    | Salario Ordinario Mensual | Importe numérico en RD$ con 2 decimales |
    | Jornada / Horario | Descripción del turno asignado |
    | Sucursal | Nombre de la sucursal o establecimiento asignado |
  Y al pie de tabla se indica: "Total de trabajadores fijos: 45 | Masa salarial mensual: RD$ X,XXX,XXX.XX".

Escenario: Exclusión de colaboradores desvinculados previo al corte
  Dado que un colaborador causó baja definitiva con fecha anterior al período de corte seleccionado
  Cuando se consulta la planilla DGT-3
  Entonces el colaborador desvinculado no aparece en el listado de personal fijo.
```

### HU-03: Generación y Previsualización Clasificada de Planilla DGT-4 de Cambios Mensuales

```gherkin
Escenario: Previsualización de movimientos mensuales clasificados por tipo de novedad
  Dado que en el mes de "Octubre 2026" ocurrieron:
    - 3 Altas de colaboradores nuevos
    - 2 Bajas definitivas por terminación laboral
    - 4 Modificaciones de salario ordinario
    - 1 Cambio de puesto de trabajo
  Cuando el usuario selecciona el formulario "DGT-4", mes "Octubre" y año "2026"
  Y presiona "Consultar Movimientos"
  Entonces el sistema presenta 4 pestañas de navegación con contadores en badges:
    | Pestaña | Badge |
    | Altas | 3 |
    | Bajas | 2 |
    | Cambios de Salario | 4 |
    | Cambios de Puesto | 1 |
  Y una pestaña resumen "Todos los Movimientos (10)".

Escenario: Detalle de causa de ruptura en pestaña de Bajas
  Dado que se inspecciona la pestaña "Bajas" del formulario DGT-4
  Cuando se visualizan los 2 colaboradores desvinculados
  Entonces cada registro detalla la fecha de salida y el tipo de ruptura legal:
    - Desahucio Patronal (Art. 75 CT)
    - Despido Justificado (Art. 88 CT)
    - Dimisión Justificada (Art. 96 CT)
    - Mutuo Acuerdo (Art. 68 ord. 4 CT)
    - Desahucio del Trabajador (Renuncia / Art. 75 CT).
```

### HU-04: Validaciones Previas al Depósito (Pre-flight Validation)

```gherkin
Escenario: Detección y bloqueo por inconsistencias críticas en datos maestros
  Dado que en la nómina activa para DGT-3 o en los movimientos para DGT-4 existen:
    - 1 colaborador con cédula inválida según algoritmo Módulo 10
    - 1 colaborador sin salario ordinario asignado (valor null o 0.00)
    - 1 colaborador sin puesto asignado
  Cuando el sistema ejecuta la validación pre-vuelo
  Entonces se muestra un panel de alerta superior en color rojo: "Se encontraron 3 inconsistencias críticas que impiden la exportación"
  Y se listan los colaboradores afectados con enlace directo para corregir su ficha
  Y el botón "Descargar Archivo SIRLA (.csv)" permanece inhabilitado hasta que las inconsistencias críticas se resuelvan a cero.

Escenario: Advertencias no bloqueantes en validación previa
  Dado que todos los datos maestros obligatorios son válidos
  Pero existen 2 colaboradores sin horario semanal definido formalmente
  Cuando se ejecuta la validación pre-vuelo
  Entonces el sistema emite una advertencia ámbar: "2 colaboradores con horario por defecto"
  Y permite al usuario proceder con la descarga del archivo habilitando el botón.
```

### HU-05: Exportación de Archivo Delimitado Compatible con SIRLA

```gherkin
Escenario: Descarga del archivo DGT-3 delimitado según layout SIRLA
  Dado que la validación pre-vuelo concluyó con 0 errores críticos para DGT-3
  Cuando el usuario presiona "Descargar Archivo SIRLA (.csv)"
  Entonces el sistema genera y descarga un archivo plano con codificación UTF-8 sin BOM
  Y el nombre del archivo sigue el estándar: "DGT3_[RNC]_[AÑO].csv"
  Y el delimitador entre campos es coma (,) o punto y coma (;) según la parametrización de la empresa
  Y la estructura de datos respeta:
    | Campo | Formato | Regla de Negocio |
    | Cedula | Numérico de 11 dígitos | Sin guiones ni espacios (ej: 00112345678) |
    | Nombres | Alfanumérico | Mayúsculas, sin tildes ni caracteres especiales incompatibles |
    | Apellidos | Alfanumérico | Mayúsculas, sin tildes ni caracteres especiales incompatibles |
    | Sexo | Texto (1 carácter) | 'M' para masculino, 'F' para femenino |
    | Nacionalidad | Alfanumérico | Denominación legal de nacionalidad |
    | FechaIngreso | Fecha DD/MM/YYYY | Fecha de inicio de relación laboral |
    | Cargo | Alfanumérico | Denominación del puesto |
    | Salario | Decimal (12,2) | Punto como separador decimal, sin comas de miles (ej: 35000.00) |
    | Horario | Alfanumérico | Detalle de jornada o turno |
    | Sucursal | Alfanumérico | Identificador o nombre del centro de trabajo |
  Y el tiempo de compilación y descarga para una nómina de hasta 1,000 registros no excede 2,000 ms.

Escenario: Descarga del archivo DGT-4 con layout específico de novedades
  Dado que se genera el archivo DGT-4 de "Octubre 2026"
  Cuando el usuario presiona "Descargar Archivo SIRLA (.csv)"
  Entonces el archivo se nombra "DGT4_[RNC]_[AÑO][MES].csv"
  Y cada fila incluye el código de tipo de movimiento ('A' = Alta, 'B' = Baja, 'S' = Modificación Salarial, 'P' = Cambio de Puesto)
  Y los campos específicos del movimiento (fecha del cambio, salario anterior, nuevo salario, puesto anterior, nuevo puesto, o causa de baja).
```

### HU-06: Generación de Comprobante / Resumen Ejecutivo en PDF

```gherkin
Escenario: Generación de reporte imprimible de constancia patronal
  Dado que el usuario visualiza los datos consolidados de DGT-3 o DGT-4
  Cuando presiona "Descargar Resumen PDF"
  Entonces el sistema compila un documento PDF tamaño carta institucional
  Y el documento contiene:
    | Elemento | Detalle |
    | Encabezado | Logo empresarial, Razón Social, RNC y Número de Registro DGT patronal |
    | Título | "Planilla DGT-3 - Relación de Personal Fijo" o "Planilla DGT-4 - Relación de Cambios" |
    | Período | Año fiscal (DGT-3) o Mes y Año calendario (DGT-4) |
    | Resumen Cuantitativo | Total colaboradores, altas, bajas, modificaciones y total masa salarial |
    | Tabla Sintética | Listado paginado de los colaboradores y sus movimientos principales |
    | Bloque de Cierre | Fecha/hora exacta de generación, usuario generador, hash criptográfico de integridad (SHA-256) |
    | Área de Sello | Casilla formal enmarcada: "Espacio para Sello y Fecha de Recepción Ministerial DGT / SIRLA" |
  Y el archivo se descarga con el nombre "Resumen_[DGT3_o_DGT4]_[RNC]_[PERIODO].pdf".
```

## 4. Prioridad MoSCoW por Historia

| Historia | Descripción | Prioridad MoSCoW | Justificación |
|---|---|:---:|---|
| **HU-01** | Módulo Central de Reportes DGT en `/admin/reportes/dgt` con selector DGT-3 / DGT-4 | **Must** | Punto de entrada indispensable para la gestión de ambas planillas. |
| **HU-02** | Generación y Previsualización de Planilla DGT-3 de Personal Fijo | **Must** | Obligación legal crítica anual (hasta 15 de enero) y al inicio de actividades. |
| **HU-03** | Generación y Previsualización Clasificada de Planilla DGT-4 de Cambios Mensuales | **Must** | Obligación legal mensual (primeros 5 días hábiles de cada mes). |
| **HU-04** | Validaciones Previas al Depósito (Pre-flight Validation con Módulo 10) | **Must** | Bloquea la generación de archivos corruptos que causan rechazos ministeriales. |
| **HU-05** | Exportación de Archivo Delimitado (.csv/.txt) compatible con SIRLA | **Must** | Entregable técnico requerido para la carga en el portal del Ministerio de Trabajo. |
| **HU-06** | Generación de Comprobante / Resumen Ejecutivo en PDF con Metadatos Patronales | **Should** | Requerido para archivo documental, inspecciones de trabajo in situ y auditorías legales. |
| **HU-07** | Historial de Archivos DGT Generados y Descargados con Registro de Auditoría | **Could** | Trazabilidad histórica de descargas por usuario y fecha dentro de la aplicación. |
| **HU-08** | Conexión directa por API / WebService bidireccional con el portal SIRLA | **Won't** | Fuera de alcance: SIRLA no dispone de API REST pública documentada para terceros; el flujo opera por carga de archivo en el portal. |

## 5. Fuera de Alcance
- Integración directa vía API / Webhook con la plataforma SIRLA (no existe servicio web público provisto por el Ministerio de Trabajo).
- Trámites de pago de tasas o sellos ministeriales del Ministerio de Trabajo.
- Formularios DGT-1, DGT-2, DGT-5, DGT-11 o DGT-12 en esta iteración.
- Modificación directa de salarios o contratos desde la pantalla de previsualización DGT (las modificaciones deben originarse en sus respectivos módulos de Nómina o Colaboradores).

## 6. Métrica de Éxito
- **Tasa de Carga Exitosa en SIRLA**: $\ge 99.0\%$ de archivos delimitados generados por CheckIn aceptados en el primer intento por el validador del portal SIRLA sin errores de sintaxis de formato `[Seguro]`.
- **Eficacia de Validación Pre-vuelo**: $100\%$ de los registros con cédula errónea, salario ausente o puesto nulo detectados y bloqueados antes de permitir la descarga `[Seguro]`.
- **Tiempo de Reducción Operativa en RRHH**: Disminución de $\ge 90\%$ del tiempo invertido por los equipos de nómina y RRHH en la preparación y conciliación de las planillas DGT-3 y DGT-4 (de ~4-8 horas manuales por mes a $\le 5$ minutos en CheckIn) `[Probable]`.
- **Tiempo de Respuesta en UI**: Generación y renderizado de la previsualización en pantalla en $\le 1,500\text{ ms}$ para plantillas de hasta 1,000 colaboradores `[Seguro]`.

## 7. Preguntas Abiertas
1. ¿El portal SIRLA activo en las empresas cliente utiliza de forma estándar el delimitador por comas (`,`) o delimitador por punto y coma (`;`) / pipe (`|`) para las cargas masivas de DGT-3 y DGT-4? `[Especulando]` *(Se recomienda parametrizar el delimitador en la configuración de la empresa con coma por defecto).*
2. Para el campo Nacionalidad en la carga masiva SIRLA: ¿el validador ministerial exige el nombre del país en texto (ej. "DOMINICANA"), el código ISO alfa-3 (ej. "DOM") o un código numérico interno del catálogo SIRLA? `[Especulando]`
3. Para colaboradores extranjeros que laboran legalmente con Pasaporte o Permiso de Residencia sin Cédula de Identidad y Electoral: ¿cuál es el prefijo o formato que admite SIRLA para identificarlos en la planilla DGT-3/4? `[Especulando]`
4. En el DGT-4 mensual: ¿se reportan exclusivamente variaciones del salario ordinario básico o también deben reflejarse aumentos derivados de promociones temporales o comisiones recurrentes? `[Probable]` *(Práctica habitual: salario ordinario fijo mensual).*

---

Spec lista para aprobación del dueño.

---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p1_backlog: 1
modulo: "Certificado Laboral de Salida (Art. 70 del Código de Trabajo)"
---

# Spec - Certificado Laboral de Salida (Art. 70 del Código de Trabajo)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]]

## 1. Objetivo
Automatizar la generación y emisión oficial del Certificado Laboral de Salida en estricto cumplimiento del Artículo 70 del Código de Trabajo de la República Dominicana (Ley 16-92) `[Seguro]`. Resuelve el riesgo legal patronal y la fricción operativa al desvincular un colaborador, garantizando que todo trabajador saliente reciba en 1 clic un documento formal membretado con certificación exclusivamente fáctica de su tiempo laborado, puesto y último salario devengado, con prohibición absoluta de incluir apreciaciones subjetivas o causales de despido `[Seguro]`. Beneficia a Colaboradores Desvinculados, Encargados de Recursos Humanos, Auditores Laborales y Representantes Legales de la empresa `[Seguro]`.

## 2. Historias de Usuario

- **HU-01 (Descarga desde la Ficha del Colaborador Desvinculado)**: Como Administrador o Encargado de Recursos Humanos, quiero disponer del botón de acción "Descargar Certificado Art. 70 CT" en el perfil del colaborador (`/admin/colaboradores/[id]`), para emitir la certificación legal inmediata al tramitar o auditar la salida del empleado `[Seguro]`.
- **HU-02 (Emisión desde el Módulo de Novedades de Terminación)**: Como Encargado de Recursos Humanos, quiero generar el Certificado Laboral de Salida directamente desde la fila de novedades de terminación en `/admin/novedades`, para entregar la constancia en el mismo instante procesal en que se formaliza el cese laboral `[Seguro]`.
- **HU-03 (Garantía Legal de Pureza Fáctica e Inmutabilidad de Contenido)**: Como Representante Legal y Oficial de Cumplimiento, quiero que el sistema restrinja el contenido del certificado de forma estricta a los cuatro (4) literales taxativos del Art. 70 CT (fecha de entrada, fecha de salida, puesto ejecutado y último salario ordinario), para garantizar impunidad probatoria y evitar demandas por menciones lesivas, causales de terminación o juicios sobre la conducta del colaborador `[Seguro]`.
- **HU-04 (Compilación Vectorial PDF Membretada con Casillas de Firma y Huella SHA-256)**: Como Trabajador Saliente y Encargado de RRHH, quiero descargar un documento PDF tamaño Carta membretado institucionalmente con RNC de la empresa, texto en español jurídico dominicano estandarizado, casilla para firma y sello de Recursos Humanos, y huella criptográfica SHA-256 de verificación, para contar con un documento fehaciente ante nuevos empleadores e instituciones financieras `[Seguro]`.
- **HU-05 (Modal Accesible de Validación Previa y Asignación del Firmante)**: Como Encargado de Recursos Humanos, quiero visualizar un modal interactivo accesible antes de la descarga donde se consoliden los datos de salida del colaborador y se permita confirmar el nombre y cargo del representante patronal firmante, para emitir un documento completo y libre de inconsistencias `[Probable]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Descarga desde la Ficha del Colaborador Desvinculado

```gherkin
Escenario: Visualización del botón de certificado en colaborador con estado inactivo o con terminación
  Dado que el usuario autenticado posee rol "ADMIN" o "HR"
  Y navega a la ficha del colaborador en "/admin/colaboradores/[id]"
  Cuando el colaborador se encuentra en estado inactivo ("active = false") o posee un período de servicio concluido ("ServicePeriod.endDate" no nulo)
  Entonces la cabecera de acciones de la ficha muestra visible el botón primario o secundario: "Certificado Art. 70 CT"
  Y el botón cuenta con un indicador accesible "Descargar constancia laboral de terminación según Art. 70 CT".

Escenario: Ocultación preventiva del botón en colaborador activo regular
  Dado que el usuario autenticado posee rol "ADMIN" o "HR"
  Y visualiza la ficha de un colaborador en estado activo regular ("active = true") sin registro de terminación efectiva
  Cuando la interfaz renderiza las acciones disponibles
  Entonces la acción "Certificado Art. 70 CT" se muestra deshabilitada con un tooltip explicativo: "Disponible únicamente al finalizar la relación laboral" o no se renderiza.

Escenario: Bloqueo de acceso no autorizado
  Dado que un usuario con rol "EMPLOYEE" o sesión sin privilegios intenta acceder a la descarga del certificado de otro colaborador
  Cuando envía la solicitud al endpoint de generación
  Entonces el sistema responde con código HTTP 403 Forbidden
  Y ningún archivo o dato confidencial es transmitido.
```

### HU-02: Emisión desde el Módulo de Novedades de Terminación

```gherkin
Escenario: Acción disponible en la tabla de Novedades de Terminación
  Dado que el usuario con permisos de RRHH ingresa a "/admin/novedades" o la pestaña de desvinculaciones
  Cuando la tabla lista un registro de terminación laboral procesado ("TerminationNovedad")
  Entonces el menú de acciones de la fila presenta la opción explícita "Certificado Art. 70 CT"
  Y al pulsar dicha acción se activa el flujo de emisión para el colaborador y fecha de cese vinculada.

Escenario: Novedad de terminación con fecha efectiva futura
  Dado que existe una novedad de terminación registrada por preaviso con fecha efectiva posterior al día actual
  Cuando el usuario solicita el Certificado Art. 70 CT
  Entonces el sistema presenta una advertencia informativa indicando que la relación laboral se encuentra en curso hasta la fecha estipulada
  Y permite generar el documento consignando exactamente la fecha programada de egreso.
```

### HU-03: Garantía Legal de Pureza Fáctica e Inmutabilidad de Contenido (Art. 70 CT)

```gherkin
Escenario: Inclusión taxativa y excluyente de los 4 literales legales
  Dado que se compila el Certificado Laboral de Salida bajo el Artículo 70 del Código de Trabajo
  Cuando se genera el contenido textual del documento
  Entonces el cuerpo del certificado contiene de forma fáctica y obligatoria:
    | Literal Legal Art. 70 CT | Campo / Valor de Origen |
    | 1. Fecha de entrada | Fecha de inicio del último período laboral ("ServicePeriod.startDate") en formato dominicano (DD/MM/AAAA y texto extendido) |
    | 2. Fecha de salida | Fecha de terminación efectiva ("ServicePeriod.endDate" o "TerminationNovedad.effectiveDate") |
    | 3. Clase de trabajo ejecutado | Denominación exacta del puesto o cargo ("JobPosition.title" o "Employee.jobTitle") |
    | 4. Último salario devengado | Monto del salario ordinario en el último período de pago, expresado en cifras (RD$ #,###.##) y en letras mayúsculas, indicando la periodicidad pactada |

Escenario: Invariante legal de exclusión de causales y juicios de valor
  Dado que el colaborador fue desvinculado por despido justificado (Art. 88 CT), desahucio patronal (Art. 75 CT), dimisión (Art. 96 CT) o mutuo acuerdo
  Cuando se compila el Certificado Art. 70 CT
  Entonces el documento NO contiene ninguna mención a la causa de terminación
  Y el documento NO contiene ordinales del Art. 88, Art. 97 ni calificativos sobre el desempeño o la conducta del colaborador
  Y el pie del documento incluye la leyenda formal: "La presente certificación se expide a solicitud de la parte interesada, en estricto cumplimiento y bajo los términos fácticos ordenados por el Artículo 70 del Código de Trabajo de la República Dominicana, sin que constituya juicio de valor ni mención perjudicial alguna".
```

### HU-04: Compilación Vectorial PDF Membretada con Firma y SHA-256

```gherkin
Escenario: Estructura visual y metadatos del documento PDF
  Dado que se procesa la solicitud de generación del Certificado Art. 70 CT
  Cuando se compila el archivo final
  Entonces el archivo es un documento PDF vectorial de una sola página en tamaño Carta (Letter: 8.5 x 11 pulgadas)
  Y el membrete superior exhibe: Razón Social, Nombre Comercial, RNC formal dominicano y Domicilio Legal de la Empresa
  Y el título central destaca en mayúsculas: "CERTIFICADO LABORAL DE SALIDA (ARTÍCULO 70 DEL CÓDIGO DE TRABAJO)"
  Y contiene una casilla inferior formal de firma con líneas para: "Nombre del Representante", "Cargo", "Firma Autorizada" y "Sello Social de la Empresa"
  Y el pie de página imprime la huella criptográfica SHA-256 calculada sobre los datos del documento y la fecha/hora UTC-4 de expedición.

Escenario: Rendimiento de generación y entrega del PDF
  Dado que el usuario solicita la descarga del certificado
  Cuando el servidor procesa y compila el documento en memoria
  Entonces el tiempo de respuesta total hasta el inicio de la descarga es menor a 800 milisegundos en el percentil 95 (p95)
  Y la cabecera HTTP "Content-Disposition" incluye el nombre de archivo normalizado: "Certificado_Art70_[Cedula]_[FechaSalida].pdf".
```

### HU-05: Modal Accesible de Validación Previa y Asignación del Firmante

```gherkin
Escenario: Despliegue de modal con datos precargados
  Dado que el usuario pulsa "Certificado Art. 70 CT" en la interfaz administrativa
  Cuando se renderiza el modal interactivo
  Entonces el modal presenta los datos verificados del colaborador: Nombre completo, Cédula dominicana, Cargo, Fechas de entrada y salida, y Último salario registrado
  Y ofrece un campo de texto para "Nombre del Representante Firmante" precargado con el usuario actual o el Encargado de RRHH
  Y ofrece un campo de texto para "Cargo del Firmante" precargado con "Representante de Gestión Humana" o cargo de la empresa
  Y un botón de confirmación "Descargar Certificado PDF" con tamaño mínimo de toque de 44x44 px.

Escenario: Validación de colaborador sin salario registrado
  Dado que el colaborador a certificar presenta un salario registrado en cero o nulo en su historial
  Cuando se abre el modal de validación
  Entonces el sistema emite una advertencia visual de bloqueo
  Y exige ingresar o ratificar el último salario ordinario devengado antes de autorizar la emisión del certificado oficial.
```

## 4. Prioridad MoSCoW por Historia

| Historia | Descripción | Prioridad MoSCoW | Justificación de Negocio |
|---|---|:---:|---|
| **HU-01** | Botón de acción en la ficha del colaborador (`/admin/colaboradores/[id]`) | **Must Have** | Punto de acceso operativo prioritario para RRHH al consultar un empleado saliente. |
| **HU-02** | Botón de acción en la lista de Novedades de Terminación (`/admin/novedades`) | **Must Have** | Permite despachar la certificación en el mismo flujo en que se formaliza la baja. |
| **HU-03** | Pureza fáctica e inhibición legal de causales / apreciaciones (Art. 70 CT) | **Must Have** | Blindaje legal de orden público; violar este criterio acarrea multas y responsabilidad laboral. |
| **HU-04** | Documento PDF tamaño Carta con membrete, casillas de firma y SHA-256 | **Must Have** | Formato documental estandarizado exigido para validez probatoria ante terceros. |
| **HU-05** | Modal de confirmación con asignación de firmante y fecha | **Should Have** | Agiliza la personalización del firmante sin recurrir a configuraciones rígidas de empresa. |

## 5. Fuera de Alcance

- **Exclusión de Cartas de Recomendación o Referencias Personales**: El módulo no elabora cartas subjetivas de recomendación ("buen empleado", "conducta intachable"); tales instrumentos no forman parte de la obligación del Art. 70 CT `[Seguro]`.
- **Exclusión de Finiquito o Liquidación de Prestaciones**: El Certificado Art. 70 no calcula ni detalla montos de preaviso, cesantía, regalía pascual ni vacaciones pendientes (calculados en el módulo de Novedades y Finiquito) `[Seguro]`.
- **Exclusión de Envío Automático por WhatsApp o Correo Masivo en esta Iteración**: La entrega se realiza mediante descarga directa de PDF para firma física o digital por parte de RRHH `[Probable]`.
- **Exclusión de Firma Electrónica Cualificada con Token Criptográfico (Ley 126-02)**: Se provee la casilla de firma y sello físico más la huella digital SHA-256; la integración de certificados digitales de firma avanzada queda diferida a fases Enterprise `[Seguro]`.

## 6. Métricas de Éxito

1. **Cumplimiento Normativo Fáctico (100%)**: Cero (0%) emisiones de certificados que contengan causales de desahucio/despido o menciones desfavorables (`[Seguro]`).
2. **Tiempo de Generación en Servidor**: Generación y streaming del documento PDF en $\le 800\text{ ms}$ en percentil 95 (p95) `[Seguro]`.
3. **Eficiencia Operativa**: Reducción del tiempo de elaboración de certificaciones de salida de 20 minutos manuales a $\le 5\text{ segundos}$ en 1 clic `[Probable]`.
4. **Tasa de Error 5xx en Generación**: 0.00% errores de compilación o datos truncados en la suite de pruebas unitarias e integración `[Seguro]`.
5. **Alineación de Integridad**: 100% de los documentos PDF emitidos cuentan con hash criptográfico SHA-256 generado y verificable `[Seguro]`.

## 7. Preguntas Abiertas

1. **¿Qué criterio se aplica si el colaborador tuvo variaciones salariales recientes por comisiones o salario variable?** `[Especulando]`: El Art. 70 estipula "el salario devengado en el último período de pago"; se asume el salario ordinario base de la última nómina quincenal/mensual cerrada. Requiere ratificación con el consultor laboral sobre si debe incluirse el promedio de comisiones de los últimos 12 meses o el nominal pactado.
2. **¿Debe registrarse una entrada en la tabla de Auditoría (`AuditLog`) cada vez que se emite o descarga el certificado?** `[Probable]`: Recomendado registrar `CERTIFICATE_ART70_GENERATED` con ID del colaborador, usuario solicitante y timestamp para trazabilidad legal ante inspecciones de trabajo.

---
Spec lista para aprobación del dueño.

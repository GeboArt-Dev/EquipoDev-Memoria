---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-17
p0_backlog: 1
normativa_laboral: "Codigo de Trabajo RD (Art. 222, 203), Ley 87-01 (TSS), Ley 172-13 (Datos Personales)"
---

# Spec - Recibo de Pago Oficial Dominicano con Impresión en 2 Copias

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog P0]]

## 1. Objetivo
Garantizar el cumplimiento legal vinculante del Artículo 222 del Código de Trabajo de la República Dominicana y la Ley 87-01 de Seguridad Social mediante la generación y emisión física/digital del recibo oficial de nómina quincenal `[Seguro]`, integrando de forma automatizada la grilla diaria de asistencia (15 días), parámetros salariales oficiales (`÷ 23.83`, `÷ 190.64`), desglose tributario/seguridad social, aportes patronales informativos y modalidad obligatoria de doble copia rotulada ("COPIA EMPRESA" y "COPIA COLABORADOR") `[Seguro]`. Beneficia a encargados de nómina, administradores de RRHH, directores de operaciones y a la totalidad de colaboradores vinculados contractualmente a la empresa.

## 2. Historias de Usuario

- **HU-01 (Encabezado Corporativo y Datos Contractuales del Colaborador)**: Como Encargado de Nómina o Supervisor de RRHH, quiero que el recibo de pago presente con precisión la identidad formal de la empresa (RNC, Razón Social, Registro Mercantil, Domicilio Legal) y los datos laborales del colaborador con Cédula protegida bajo Ley 172-13, para validar la legitimidad probatoria del comprobante ante inspecciones del Ministerio de Trabajo `[Seguro]`.
- **HU-02 (Parámetros Salariales y Base Diaria/Horaria Dominicana)**: Como Colaborador o Auditor Laboral, quiero auditar en el encabezado financiero mi sueldo mensual pactado, sueldo quincenal base, valor día oficial (`sueldo / 23.83`) y valor hora normal (`sueldo / 190.64`), para comprender con exactitud la base de liquidación de horas regulares y suplementarias `[Seguro]`.
- **HU-03 (Grilla Detallada de Asistencia Diaria de la Quincena)**: Como Colaborador y como Supervisor Operativo, quiero inspeccionar la grilla cronológica de los 15 días del período con horas exactas de entrada, salida a comer, regreso de descanso, salida final, tardanzas, excesos de almuerzo, salidas anticipadas, tiempo post-jornada y observaciones formales (Libre, Feriado, Marcaje Regular), para eliminar cualquier discrepancia sobre el tiempo efectivamente laborado `[Seguro]`.
- **HU-04 (Resumen Consolidado de Jornadas, Horas Extras y Percepciones)**: Como Administrador de Nómina, quiero que el recibo compute y consolide las horas regulares, horas extras al 35% (Art. 203 CT) y descanso semanal/feriados trabajados al 100% con su equivalencia monetaria en ingresos brutos, para asegurar una compensación transparente y apegada a la ley dominicana `[Seguro]`.
- **HU-05 (Deducciones Legales TSS/ISR y Descuentos Autorizados)**: Como Colaborador, quiero verificar el desglose individualizado de mis retenciones de ley (AFP 2.87%, SFS 3.04%, ISR DGII según escala vigente) y deducciones autorizadas, para constatar que las retenciones aplicadas respetan estrictamente los topes legales de la TSS `[Seguro]`.
- **HU-06 (Aportes Patronales Informativos de la Empresa)**: Como Colaborador, quiero visualizar en un bloque informativo los costos asumidos por el empleador por mi posición (AFP Patronal 7.10%, SFS Patronal 7.09%, SRL 1.10%-1.15%, INFOTEP 1.00%), para conocer el valor total de mi paquete de compensación laboral `[Seguro]`.
- **HU-07 (Importe Neto en Número, Letras Mayúsculas y Bloque Doble de Firmas)**: Como Representante de la Empresa y Colaborador, quiero disponer del importe neto a pagar destacado en formato numérico y escrito formalmente en letras completas con centavos ("CON XX/100 PESOS DOMINICANOS"), acompañado de líneas formales de firma de recepción conforme y entrega patronal con fecha, para suscribir el acto de pago sin vicios de nulidad `[Seguro]`.
- **HU-08 (Generación y Descarga en 2 Copias Rotuladas: Empresa y Colaborador)**: Como Encargado de Nómina, quiero generar el recibo individual o la nómina quincenal completa en PDF con un selector de duplicado formal que produzca automáticamente dos hojas o juegos rotulados de forma diferenciada ("COPIA EMPRESA" y "COPIA COLABORADOR"), para archivar físicamente en RRHH el comprobante firmado y entregar su copia de ley al trabajador `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

```gherkin
Escenario: Renderizado del encabezado legal y protección de identidad
  Dado que un usuario con rol "ADMIN" o "HR" visualiza o genera el recibo de pago de una nómina quincenal cerrada
  Cuando se renderiza el comprobante
  Entonces muestra centrado en la cabecera el membrete/logo, la razón social de la empresa, RNC con guiones, número de Registro Mercantil y dirección de la sucursal
  Y detalla la ciudad y fecha de emisión formal en formato dominicano ("Santo Domingo Este, República Dominicana, DD de mes de AAAA")
  Y especifica el período quincenal ("Período DD de mes de AAAA al DD de mes de AAAA")
  Y en los datos del empleado muestra: Nombre Completo, Cargo, Código de Empleado, Departamento, Fecha de Ingreso, Fecha de Pago y Número de Seguridad Social (NSS)
  Y el número de cédula en la visualización general y copia física cumple con la máscara de privacidad Ley 172-13 ("***-****NNN-C") salvo que el exportador administrativo cuente con permiso explícito de auditoría de cédula completa.

Escenario: Verificación de parámetros salariales base según Código de Trabajo
  Dado un colaborador con sueldo bruto mensual registrado de "RD$ 17,000.00"
  Cuando se calcula y emite el recibo de pago
  Entonces el sistema fija el valor diario exactamente en "RD$ 713.39" aplicando la fórmula oficial legal "Sueldo Bruto / 23.83" redondeado a 2 decimales
  Y fija el valor hora normal exactamente en "RD$ 89.17" aplicando la fórmula oficial "Sueldo Bruto / 190.64" (o "Valor Diario / 8")
  Y en una quincena regular completa sin ausencias injustificadas, fija el "Salario del período" base en "RD$ 8,500.00" ("Sueldo Bruto / 2").

Escenario: Auditoría completa de la grilla de asistencia de los 15 días del período
  Dado un período de nómina quincenal que abarca 15 días calendario (ej: del 16 al 30 de noviembre)
  Cuando se despliega la tabla diaria de asistencia
  Entonces la grilla contiene exactamente 15 filas correspondientes a cada día del período ordenados cronológicamente
  Y cada fila presenta 10 columnas obligatorias: "Fecha (DD/MM)", "Entrada", "Salida a comer", "Regreso", "Salida", "Tardanza", "Exceso almuerzo", "Salida temprano", "Después salida" y "Observación"
  Y las marcas vacías o días no laborados muestran un guión largo visible ("—")
  Y los días de descanso contractual o feriados muestran en la columna Observación el texto "Libre" o "Feriado"
  Y si existió una justificación o retraso en la apertura de sucursal aprobado por supervisión, refleja el comentario explícito en "Observación" (ej: "Tienda abrió tarde (8:49)").

Escenario: Liquidación y desglose de horas suplementarias y descansos trabajados
  Dado que el colaborador registró jornadas extraordinarias o laboró durante su día libre contractual
  Cuando el motor de nómina consolida las horas del período
  Entonces liquida las horas extras ordinarias por encima de la jornada legal aplicando el recargo del 35% ("Horas Extras × Valor Hora × 1.35") según Art. 203 CT
  Y liquida las horas laboradas en día feriado o descanso semanal con recargo del 100% ("Horas × Valor Hora × 2") identificando en el recibo "Feriado / descanso trabajado (100%)" con el conteo de tiempo y fórmula aplicada
  Y el bloque resumen de tiempos contabiliza: "Tiempo debido", "Extra trabajado", "Tiempo repuesto", "Extra pagado 35%", "Extra pagado 100%", "Tiempo no trabajado", "Permisos no pagados", "Ausencias injustificadas" y "Horas trabajadas".

Escenario: Cálculo de retenciones de ley TSS e ISR con topes legales
  Dado el total de ingresos cotizables del colaborador en el período
  Cuando se liquidan los descuentos de ley
  Entonces aplica la deducción de AFP del 2.87% sujeta al tope legal vigente de 20 salarios mínimos cotizables
  Y aplica la deducción de SFS del 3.04% sujeta al tope legal vigente de 10 salarios mínimos cotizables
  Y aplica la retención de ISR mensual prorrateada quincenalmente calculada según la tabla de escalas progresivas de la DGII vigente
  Y totaliza la suma exacta de descuentos reflejándola en la columna "Total descuentos".

Escenario: Presentación de aportes patronales informativos de la empresa
  Dado el recibo liquidado de un colaborador que cotiza en la seguridad social
  Cuando se renderiza el bloque "Aportes del empleador (informativo)"
  Entonces presenta los montos no deducibles asumidos por la empresa calculados sobre el salario cotizable:
    | Concepto Patronal | Porcentaje Legal |
    | AFP Patronal      | 7.10%            |
    | SFS Patronal      | 7.09%            |
    | Riesgos Laborales | 1.10% a 1.15%    |
    | INFOTEP           | 1.00%            |
  Y añade la leyenda obligatoria: "Reposición por período: primero extra 35%, después 100%. Valor hora = sueldo ÷ 23.83 ÷ 8. Días incluidos: [Fecha Inicio] al [Fecha Fin]."

Escenario: Total neto a pagar en cifras y en letras mayúsculas con bloque de firmas
  Dado un monto neto final resultante (ej: "RD$ 8,938.55")
  Cuando se procesa el bloque final de cierre del recibo
  Entonces muestra la etiqueta destacada "NETO A PAGAR: RD$ 8,938.55"
  Y genera de manera automatizada y sin abreviaturas el texto completo en mayúsculas: "OCHO MIL NOVECIENTOS TREINTA Y OCHO PESOS DOMINICANOS CON 55/100 (RD$8,938.55)"
  Y despliega horizontalmente dos bloques de suscripción:
    1. Bloque izquierdo "Por la empresa": espacio para rúbrica, nombre preimpreso del Gerente/Representante legal, cargo y razón social.
    2. Bloque derecho "Recibido conforme": espacio para rúbrica del colaborador, nombre preimpreso, Cédula de Identidad y Electoral y casillas vacías para fecha manuscrita ("Fecha: ____ / ____ / ________").

Escenario: Impresión y exportación con modalidad de doble copia rotulada
  Dado que el usuario solicita la exportación o impresión del recibo de un colaborador o el lote quincenal completo
  Cuando activa la opción "Imprimir 2 copias por juego" o ejecuta la emisión regular
  Entonces el motor de documentos genera dos ejemplares idénticos en datos pero con un rótulo superior/marca de agua unívoca:
    - Ejemplar 1: Rotulado como "COPIA EMPRESA"
    - Ejemplar 2: Rotulado como "COPIA COLABORADOR"
  Y el formato garantiza ajuste vertical completo en 1 página por copia (o 2 páginas por colaborador en caso de impresión a doble cara) sin desbordes huérfanos de las líneas de firmas.
```

## 4. Prioridad MoSCoW por Historia

| Historia de Usuario | Descripción Resumida | Clasificación MoSCoW | Justificación de Negocio |
|---|---|:---:|---|
| **HU-01** | Encabezado legal, RNC y datos contractuales con cédula protegida | **Must** | Requisito formal del Art. 222 CT y Ley 172-13. |
| **HU-02** | Parámetros salariales oficiales (`÷ 23.83` y `÷ 190.64`) | **Must** | Base legal de liquidación de horas en República Dominicana. |
| **HU-03** | Grilla de asistencia diaria de los 15 días de la quincena | **Must** | Respaldo probatorio irrefutable frente a inspecciones y reclamos. |
| **HU-04** | Resumen de horas, extras al 35% y descansos al 100% | **Must** | Liquidación transparente de recargos laborales obligatorios. |
| **HU-05** | Deducciones de ley TSS (AFP 2.87%, SFS 3.04%) e ISR DGII | **Must** | Retenciones tributarias y de seguridad social obligatorias. |
| **HU-06** | Aportes patronales informativos (AFP, SFS, SRL, INFOTEP) | **Must** | Transparencia de costos laborales y modelo canónico Kelor. |
| **HU-07** | Neto en cifras, letras completas y bloque doble de firmas | **Must** | Cierre de validez del pago y confirmación de recepción conforme. |
| **HU-08** | Emisión en 2 copias rotuladas (Empresa y Colaborador) individual y lote | **Must** | Soporte para archivo físico de RRHH y entrega al empleado. |
| **HU-09** | Firma digital / aceptación en pantalla desde el portal móvil del colaborador | **Could** | Digitalización futura de acuse de recibo sin impresión física. |
| **HU-10** | Envío automático de copia colaborador por correo electrónico o WhatsApp | **Could** | Optimización de dispersión digital posterior a la impresión. |

## 5. Fuera de Alcance (Exclusiones de esta Iteración)
- Dispersión bancaria automatizada directa vía API ACH bancaria (los archivos TXT Banreservas/BHD/Popular forman parte de otra épica P1) `[Seguro]`.
- Firma digital criptográfica avanzada PKI con certificado calificado emitido por INDOTEL `[Seguro]`.
- Liquidación de prestaciones laborales de terminación (preaviso, cesantía, regalía pascual proporcional) las cuales corresponden al módulo legal de terminaciones y novedades `[Seguro]`.
- Descuentos salariales punitivos arbitrarios por tardanzas (prohibidos expresamente por el Código de Trabajo RD y jurisprudencia) `[Seguro]`.

## 6. Métricas de Éxito
- **100% de cumplimiento legal en auditorías de comprobantes**: Cero observaciones o multas del Ministerio de Trabajo o TSS por omisión de datos obligatorios en inspecciones físicas `[Seguro]`.
- **0% de discrepancias en cálculo de valor diario y hora**: Precisión matemática absoluta en las fórmulas `sueldo / 23.83` y `sueldo / 190.64` contrastada contra liquidaciones contables `[Seguro]`.
- **100% de cobertura en la grilla de asistencia**: Cada recibo quincenal emitido incluye exactamente los 15 días del período con marcas y estados auditados `[Seguro]`.
- **≤ 2 segundos de tiempo de generación**: Tiempo de compilación y renderizado de un recibo individual en PDF en menos de 2,000 ms; y lote de 50 colaboradores en menos de 15 segundos `[Probable]`.
- **100% de consistencia en conversión a letras**: Cero errores de sintaxis o centavos faltantes en la conversión numérica a texto en mayúsculas `[Seguro]`.

## 7. Preguntas Abiertas
1. ¿El representante de la empresa que firma en el bloque izquierdo debe configurarse como un valor único por empresa en la configuración general (`/admin/configuracion`), o debe poder asignarse dinámicamente según el Gerente o Supervisor asignado a la sucursal de pertenencia del empleado? `[Probable]`
2. En meses con 31 días o en el mes de febrero (28 o 29 días), ¿la grilla de la segunda quincena se expande dinámicamente a 16 días (del 16 al 31) o se contrae a 13/14 días (del 16 al 28/29) manteniendo el divisor fijo legal mensual de 23.83? `[Seguro]`
3. Para la impresión en lote masivo quincenal, ¿el dueño prefiere que el archivo PDF resultante ordene los colaboradores de forma intercalada (Colaborador 1 Empresa, Colaborador 1 Colaborador, Colaborador 2 Empresa, Colaborador 2 Colaborador) para facilitar la impresión dúplex, o en dos secciones separadas (todo el bloque de Empresa primero y luego todo el bloque de Colaborador)? `[Especulando]`
4. ¿Se requiere almacenar en la base de datos la fecha y hora exacta en que se imprimió o entregó físicamente el recibo al colaborador para fines de trazabilidad de auditoría interna? `[Probable]`

---
Spec lista para aprobación del dueño.

---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p0_backlog: 1
normativa_laboral: "Codigo de Trabajo RD (Art. 32), Ley 87-01 (TSS / SUIR), Resoluciones CNSS"
---

# Spec - Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta de Cotización (`noCotizaTss`)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro P0]]

## 1. Objetivo
El sistema carece de un mecanismo formal para controlar el período legal de prueba de 3 meses (90 días calendario) establecido por el Art. 32 del Código de Trabajo Dominicano `[Seguro]`, provocando omisiones involuntarias en la afiliación a la Tesorería de la Seguridad Social (TSS) o deducciones indebidas de AFP/SFS en colaboradores recién ingresados bajo condición de prueba pactada `[Seguro]`. La funcionalidad implementa la gestión de la bandera `noCotizaTss`, el cómputo exacto de los 90 días desde el ingreso, alertas proactivas visuales de vencimiento con acción de formalización en 1 clic y el recálculo instantáneo y exclusivo de nóminas abiertas sin alterar períodos cerrados `[Seguro]`. Beneficia a Oficiales de Nómina, Encargados de Gestión Humana y a los Colaboradores de nuevo ingreso en la República Dominicana.

## 2. Historias de Usuario

- **HU-01 (Configuración de Bandera de Exención TSS en Ficha de Colaborador)**: Como Encargado de Gestión Humana, quiero disponer de un interruptor formal rotulado "Exento de cotización TSS (Período de prueba)" tanto en el alta de nuevo colaborador como en la edición de su perfil (`/admin/empleados` y `/admin/empleados/[id]`), para consignar explícitamente si el colaborador se encuentra en período de prueba contractual exento de aportes a la seguridad social `[Seguro]`.
- **HU-02 (Cómputo Automático de Antigüedad y Sugerencia Preventiva de 90 Días)**: Como Encargado de Nómina o Reclutamiento, quiero que al registrar o evaluar a un colaborador con menos de 90 días naturales transcurridos desde su fecha de inicio laboral (`hireDate` o inicio de `ServicePeriod`), el sistema sugiera o pre-marque el interruptor `noCotizaTss`, para prevenir retenciones imprevistas durante los tres meses iniciales de evaluación `[Probable]`.
- **HU-03 (Semáforo de Seguimiento y Chip de Días Restantes de Período de Prueba)**: Como Supervisor de RRHH o Administrador, quiero visualizar en el padrón de colaboradores (`/admin/empleados`) y en la pre-nómina quincenal un chip informativo con los días restantes del período de prueba (ej. "Período de prueba TSS: 35 días restantes"), para mantener visibilidad continua del plazo fatal de evaluación patronal `[Seguro]`.
- **HU-04 (Alerta de Vencimiento de Plazo y Formalización de Cotización en 1 Clic)**: Como Encargado de Nómina, quiero que al cumplirse o superarse los 90 días calendario de un colaborador con `noCotizaTss = true`, el sistema emita un badge de alerta crítica ("Período de prueba vencido hace Y días — Formalizar cotización TSS") acompañado de un botón de acción rápida de 1 clic "Activar cotización TSS", para transferir al colaborador al régimen general de cotización sin fricción administrativa `[Seguro]`.
- **HU-05 (Liquidación de Nómina con Exención y Recálculo Inmediato en Períodos Abiertos)**: Como Administrador de Nómina, quiero que el motor de nómina liquide en 0.00 RD$ las deducciones de empleado (AFP 2.87% y SFS 3.04%) y las contribuciones patronales (AFP 7.10%, SFS 7.09%, SRL 1.10%-1.15%, INFOTEP 1.00%) cuando `noCotizaTss` sea verdadero, y recalcule automáticamente los valores en la nómina abierta tan pronto se desactive la bandera, para reflejar fielmente los descuentos de ley vigentes `[Seguro]`.
- **HU-06 (Inmutabilidad Estricta de Historiales de Nómina Cerrada)**: Como Auditor Financiero y de Cumplimiento Legal, quiero garantizar que la activación de cotización TSS, el cambio manual de la bandera o la expiración de los 90 días jamás altere, recalcule ni afecte los comprobantes ni los totales de períodos de nómina con estado `CLOSED`, para salvaguardar la intangibilidad de la contabilidad histórica y los recibos ya entregados `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Configuración de Bandera de Exención TSS en Ficha de Colaborador

```gherkin
Escenario: Visualización y control del interruptor noCotizaTss en el formulario de colaborador
  Dado que un usuario con rol "ADMIN" o "HR" accede a la pantalla de creación o edición de un colaborador en "/admin/empleados"
  Cuando se despliega la sección de "Información Laboral / Compensación"
  Entonces se visualiza un control de selección o interruptor rotulado "Exento de cotización TSS (Período de prueba)"
  Y el control cuenta con un texto de ayuda visible: "Conforme al Art. 32 del Código de Trabajo RD, exonera temporalmente deducciones de AFP, SFS y aportes patronales durante el período de prueba de 90 días"
  Y el usuario puede marcar o desmarcar la casilla guardando el estado con confirmación inmediata en pantalla en menos de 1 segundo.

Escenario: Persistencia del valor de la bandera noCotizaTss
  Dado que el usuario activa el interruptor "Exento de cotización TSS (Período de prueba)" para un colaborador
  Cuando presiona el botón "Guardar cambios"
  Entonces el sistema registra el estado "noCotizaTss = true" en el perfil laboral del colaborador
  Y al recargar la página o volver a consultar su ficha, el interruptor refleja con precisión el estado activado.
```

### HU-02: Cómputo Automático de Antigüedad y Sugerencia Preventiva de 90 Días

```gherkin
Escenario: Sugerencia automática al dar de alta un colaborador de nuevo ingreso
  Dado que el usuario registra un nuevo colaborador especificando una fecha de inicio ("hireDate") igual a la fecha del día o con menos de 90 días naturales de antigüedad
  Cuando se inicializan los parámetros contractuales del formulario
  Entonces el sistema pre-marca automáticamente el interruptor "Exento de cotización TSS (Período de prueba)" en valor activo ("true")
  Y muestra un mensaje contextual indicando: "Nuevo ingreso: Período de prueba sugerido de 90 días calendario (Art. 32 CT)".

Escenario: Colaborador con antigüedad mayor o igual a 90 días al momento del alta
  Dado que el usuario registra o edita un colaborador cuya fecha de inicio es anterior a 90 días naturales respecto a la fecha actual
  Cuando se evalúan los valores por defecto
  Entonces el sistema mantiene el interruptor "Exento de cotización TSS" desmarcado por defecto ("false")
  Y si el usuario intenta marcarlo manualmente, muestra una advertencia informativa de confirmación: "El colaborador ya supera los 90 días de antigüedad legal. ¿Desea aplicar exención extraordinaria?".
```

### HU-03: Semáforo de Seguimiento y Chip de Días Restantes

```gherkin
Escenario: Colaborador dentro del período de prueba con exención activa
  Dado un colaborador activo que posee "noCotizaTss = true" y cuya antigüedad calculada es de 40 días calendario desde su fecha de inicio
  Cuando el usuario visualiza la tabla en "/admin/empleados" o el detalle de una nómina abierta
  Entonces se muestra junto al nombre o estado del colaborador un chip con fondo neutro/azul rotulado "Prueba TSS: 50 días restantes"
  Y al colocar el cursor sobre el chip (hover o tooltip), despliega: "Fecha límite de prueba: DD/MM/AAAA (90 días calendario según Art. 32 CT)".

Escenario: Conteo regresivo exacto por días calendario
  Dado un colaborador cuya fecha de inicio laboral fue registrada el "01 de octubre de 2026"
  Cuando el sistema consulta el estado al "20 de noviembre de 2026" (día 50 transcurrido)
  Entonces el conteo de días restantes se fija exactamente en "40 días restantes" (90 - 50 = 40).
```

### HU-04: Alerta de Vencimiento de Plazo y Formalización de Cotización en 1 Clic

```gherkin
Escenario: Período de prueba vencido con bandera noCotizaTss aún activa
  Dado un colaborador con "noCotizaTss = true" cuyos días de servicio han alcanzado o superado 90 días calendario (ej. 92 días)
  Cuando el usuario accede al padrón de "/admin/empleados" o a la pantalla de nómina quincenal abierta
  Entonces el sistema destaca la fila con un badge de advertencia ámbar/rojo rotulado "Período de prueba vencido (hace 2 días) — Formalizar cotización TSS"
  Y presenta de forma visible y accesible un botón de acción rápida "Activar cotización TSS".

Escenario: Activación de cotización TSS en 1 clic
  Dado que el usuario visualiza el badge de alerta de período de prueba vencido para un colaborador
  Cuando hace clic en el botón "Activar cotización TSS"
  Entonces el sistema solicita una confirmación concisa modal: "¿Desea dar de alta la cotización en TSS para [Nombre Colaborador]? Esta acción habilitará los descuentos legales de AFP/SFS en las nóminas abiertas"
  Y al confirmar, el sistema actualiza la bandera a "noCotizaTss = false", registra la fecha de activación formal en el historial de auditoría y remueve inmediatamente el badge de advertencia
  Y si existe una nómina en estado "OPEN", dispara el recálculo automático de la nómina en segundo plano.
```

### HU-05: Liquidación de Nómina con Exención y Recálculo Inmediato en Períodos Abiertos

```gherkin
Escenario: Cálculo de nómina para colaborador exento de TSS
  Dado un período de nómina quincenal en estado "OPEN" que incluye a un colaborador con sueldo quincenal base de "RD$ 15,000.00" y "noCotizaTss = true"
  Cuando el motor de nómina procesa la pre-nómina
  Entonces la deducción de empleado por AFP (2.87%) se fija exactamente en "RD$ 0.00"
  Y la deducción de empleado por SFS (3.04%) se fija exactamente en "RD$ 0.00"
  Y los aportes patronales calculados (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%) se fijan exactamente en "RD$ 0.00"
  Y la deducción de Impuesto Sobre la Renta (ISR) se liquida considerando el ingreso bruto aplicable conforme a la tabla DGII
  Y en el desglose de nómina se visualiza una etiqueta informativa: "Exento TSS (Prueba)".

Escenario: Recálculo inmediato de nómina abierta al cambiar noCotizaTss a false
  Dado que la nómina de la quincena actual se encuentra en estado "OPEN" y el colaborador tenía "noCotizaTss = true"
  Cuando el usuario desmarca la exención o hace clic en "Activar cotización TSS" pasando la bandera a "false"
  Entonces el sistema recalcula en tiempo real el ítem de nómina del colaborador
  Y descuenta automáticamente el 2.87% de AFP ("RD$ 430.50") y el 3.04% de SFS ("RD$ 456.00") sobre los ingresos cotizables
  Y registra los aportes patronales correspondientes (AFP 7.10%, SFS 7.09%, SRL e INFOTEP 1.00%)
  Y el importe neto a pagar se reduce en el monto exacto de las nuevas retenciones legales en menos de 2 segundos.
```

### HU-06: Inmutabilidad Estricta de Historiales de Nómina Cerrada

```gherkin
Escenario: Intangibilidad absoluta de nóminas históricas cerradas
  Dado un período de nómina quincenal anterior que se encuentra en estado "CLOSED"
  Cuando un usuario modifica la bandera "noCotizaTss", activa la cotización TSS o se cumplen los 90 días de antigüedad de un colaborador incluido en dicho período
  Entonces los valores almacenados de percepciones, deducciones de AFP/SFS, aportes patronales y sueldo neto de la nómina "CLOSED" permanecen exactamente inalterados
  Y los recibos de pago históricos emitidos bajo estado cerrado no sufren modificación alguna en sus cifras ni en su huella de seguridad.
```

## 4. Prioridad MoSCoW por Historia de Usuario

| Historia | Prioridad MoSCoW | Justificación de Negocio |
|---|:---:|---|
| **HU-01** (Bandera `noCotizaTss` en Ficha de Colaborador) | **Must Have** | Requisito fundamental para registrar contractualmente la exención transitoria de aportes `[Seguro]`. |
| **HU-04** (Alerta de Vencimiento y Formalización en 1 Clic) | **Must Have** | Evita la contingencia laboral y multas de la TSS por no dar de alta al trabajador al expirar los 90 días `[Seguro]`. |
| **HU-05** (Liquidación a 0.00 y Recálculo en Nómina Abierta) | **Must Have** | Integridad financiera indispensable en la generación de nómina quincenal dominicana `[Seguro]`. |
| **HU-06** (Inmutabilidad de Nóminas Cerradas) | **Must Have** | Principio contable no negociable; prohibición estricta de drift retrospectivo `[Seguro]`. |
| **HU-03** (Chip con Conteo Regresivo de Días Restantes) | **Should Have** | Facilita la planificación preventiva de Gestión Humana antes de alcanzar el día 90 `[Probable]`. |
| **HU-02** (Pre-marcado Sugerido en Nuevos Ingresos < 90 Días) | **Should Have** | Reduce la carga cognitiva y errores operativos en el enrolamiento inicial `[Probable]`. |

## 5. Fuera de Alcance (Exclusiones de la Iteración)

1. **Interconexión directa o transmisión telemática por API con el SUIR (TSS)**: La plataforma no enviará peticiones telemáticas directas a la TSS; el alta definitiva ante el SUIR la realiza el oficial de nómina en el portal estatal externo `[Seguro]`.
2. **Generación automatizada del archivo de novedades TXT de autodeterminación TSS**: La generación y exportación masiva del archivo de novedades mensual para el SUIR pertenece a una especificación independiente de integración TSS `[Seguro]`.
3. **Prorrateo de deducción de TSS fraccionada por día en quincenas intermedias**: Si el día 90 se cumple a mitad de una quincena, no se calcularán fracciones de cotización por día individual; la cotización aplica de forma unificada sobre la nómina del período abierto conforme a la norma general de TSS `[Probable]`.
4. **Modificación de contratos ni firmas digitales de adendas**: No se generarán documentos contractuales nuevos al activar la bandera en esta iteración `[Seguro]`.

## 6. Métricas de Éxito

1. **100% de retención 0.00 RD$ verificada**: Cero deducciones indebidas de AFP/SFS en recibos y pre-nóminas de colaboradores con bandera activa `[Seguro]`.
2. **0 incidentes de alteración retrospectiva**: Cero diferencias en importes netos o deducciones de nóminas en estado `CLOSED` ante cambios de configuración o vencimiento de plazos `[Seguro]`.
3. **Tiempo de formalización ≤ 3 segundos**: El oficial de RRHH formaliza el fin del período de prueba y activa la cotización mediante un único clic y confirmación modal en un tiempo total menor a 3 segundos `[Seguro]`.
4. **Visibilidad proactiva del 100% de casos vencidos**: La totalidad de colaboradores que superen los 90 días calendario con bandera activa son presentados en el panel de advertencia sin omisiones `[Seguro]`.

## 7. Preguntas Abiertas

1. **Tratamiento de Reingresos de Personal**: Si un colaborador fue liquidado formalmente y es recontratado bajo un nuevo período de servicio (`ServicePeriod`), ¿se debe considerar automáticamente un nuevo período de prueba de 90 días, o debe bloquearse la sugerencia automática si el colaborador ya laboró previamente en la misma empresa y puesto (conforme a los límites del Art. 32 CT que impiden períodos de prueba sucesivos sobre idénticas funciones)? `[Especulando]`.
2. **Activación a Mitad de Período Quincenal**: Si la activación en 1 clic se realiza cuando la quincena ya se encuentra en curso (ej. día 10 de un período del 1 al 15), ¿el cálculo de TSS debe retener el porcentaje íntegro sobre todo el salario de la quincena (práctica estándar del SUIR) o existe requerimiento de deducir solo la proporción de días posteriores al día 90? `[Especulando]`.
3. **Notificación Proactiva por Correo Electrónico**: ¿Se requiere enviar un correo electrónico o notificación push al Encargado de RRHH cuando falten 15 y 5 días para el vencimiento de los 90 días, o es suficiente la alerta visual reactiva en `/admin/empleados` y en el módulo de nómina para esta primera versión? `[Especulando]`.

---

Spec lista para aprobación del dueño.

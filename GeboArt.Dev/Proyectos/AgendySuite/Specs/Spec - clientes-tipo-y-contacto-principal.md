---
tags: [AgendySuite, spec]
fecha: 2026-11-24
autor: Product Owner
estado: Pendiente de Aprobacion
---

# Spec - Diferenciación de Tipo de Cliente (Persona Física vs Empresa) y Persistencia de Contacto Principal

Proyecto: [[AgendySuite]]

## 1. Objetivo
Garantizar la diferenciación funcional entre clientes clasificados como "Persona Física" y "Empresa / Jurídica" en sus flujos de creación, consulta y edición dentro de AgendySuite, asegurando la captura y persistencia íntegra del Contacto Principal sin pérdidas de información, normalizaciones destructivas ni sobrescrituras erróneas. Beneficiarios directos: usuarios emisores de comprobantes y administradores de facturación.

## 2. Historias de Usuario

### Historia 1: Selección explícita del Tipo de Cliente (Must Have)
- **Como** usuario emisor/administrador de facturación,
- **quiero** seleccionar de forma explícita si el cliente a registrar es "Persona Física" o "Empresa / Jurídica",
- **para** que el formulario presente únicamente la terminología, validaciones y campos pertinentes a su naturaleza fiscal y comercial.

### Historia 2: Captura y persistencia de datos para Empresa / Jurídica (Must Have)
- **Como** usuario emisor,
- **quiero** registrar una Empresa ingresando Razón Social/Nombre Comercial, RNC, Dirección, Contacto Principal (persona de enlace), Correo y Teléfono,
- **para** mantener formalmente identificada a la entidad corporativa junto al enlace humano responsable de compras y pagos.

### Historia 3: Captura y simplificación de datos para Persona Física (Must Have)
- **Como** usuario emisor,
- **quiero** registrar una Persona Física ingresando su Nombre Completo y Documento de Identidad (Cédula/Pasaporte) sin la exigencia ni duplicidad de un campo de contacto corporativo separado,
- **para** agilizar el alta de clientes particulares donde el cliente y el contacto son la misma persona.

### Historia 4: Consulta DGII contextual sin sobreescritura destructiva (Should Have)
- **Como** usuario emisor,
- **quiero** que al consultar el RNC/Cédula en el padrón DGII se completen los datos fiscales oficiales sin borrar ni sobrescribir el valor ingresado en Contacto Principal,
- **para** evitar la pérdida de los datos de contacto introducidos manualmente durante el alta corporativa.

### Historia 5: Edición y persistencia sin pérdidas del Contacto Principal (Must Have)
- **Como** usuario administrador,
- **quiero** editar clientes existentes modificando o manteniendo su Contacto Principal,
- **para** que el dato persista fielmente en la base de datos y se visualice siempre al consultar la ficha del cliente.

### Historia 6: Retrocompatibilidad e inferencia de clientes preexistentes (Must Have)
- **Como** administrador del sistema,
- **quiero** que los clientes previamente registrados conserven su integridad operativa y se clasifiquen coherentemente en el nuevo esquema,
- **para** evitar inconsistencias visuales o errores en cotizaciones y comprobantes fiscales históricos.

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Alternancia dinámica de campos según selector de tipo
- **Dado** que el usuario se encuentra en el formulario de "Nuevo Cliente",
- **Cuando** selecciona el tipo "Empresa / Jurídica",
- **Entonces** el formulario etiqueta el identificador como "RNC", el nombre principal como "Razón Social / Nombre Comercial", y expone explícitamente el campo "Contacto Principal (Representante/Enlace)".
- **Cuando** el usuario conmuta al tipo "Persona Física",
- **Entonces** el formulario etiqueta el identificador como "Cédula / Documento", el nombre principal como "Nombre Completo (Nombres y Apellidos)", y el campo "Contacto Principal" se oculta o se sincroniza automáticamente con el nombre del cliente.

### Escenario 2: Persistencia garantizada del Contacto Principal en Empresas
- **Dado** que el usuario completa el registro de una Empresa con Razón Social "Servicios Caribe SRL" y Contacto Principal "Lic. Marcos Santana",
- **Cuando** presiona el botón "Guardar Cliente",
- **Entonces** el sistema almacena el registro y, al abrir el directorio o la pantalla de edición, el campo "Contacto Principal" presenta exactamente "Lic. Marcos Santana".

### Escenario 3: Consulta DGII preservando el Contacto Principal
- **Dado** que el usuario ingresó manualmente en el formulario de Empresa el contacto "Ing. Roberto Peña",
- **Cuando** introduce el RNC y pulsa "Buscar RNC",
- **Entonces** el sistema actualiza la Razón Social y el Régimen Fiscal devueltos por la DGII, pero mantiene inalterado el texto "Ing. Roberto Peña" en el campo de Contacto Principal.

### Escenario 4: Edición de cliente sin degradación ni vaciado de datos
- **Dado** un cliente existente de tipo Empresa con Contacto Principal guardado,
- **Cuando** el usuario edita la dirección o el correo y presiona "Actualizar Cliente",
- **Entonces** el Contacto Principal no se borra, no se reemplaza por números de teléfono y permanece idéntico en la base de datos.

### Escenario 5: Identificación visual en el Directorio de Clientes
- **Dado** que existen clientes registrados tanto de tipo Persona Física como de tipo Empresa,
- **Cuando** el usuario ingresa al Directorio de Clientes (`/clientes`),
- **Entonces** la tabla incluye un indicador visual o columna distintiva para el Tipo de Cliente, mostrando el Contacto Principal en clientes Empresa y simplificando el dato en Personas Físicas.

## 4. Prioridad MoSCoW por Historia
- **Must Have**:
  - H1: Selector explícito de Tipo de Cliente (Persona Física vs Empresa).
  - H2: Captura y almacenamiento íntegro de Empresa con Razón Social y Contacto Principal.
  - H3: Captura simplificada de Persona Física sin contacto redundante.
  - H5: Persistencia bidireccional no destructiva del Contacto Principal en Crear y Editar.
  - H6: Retrocompatibilidad total con clientes existentes.
- **Should Have**:
  - H4: Consulta DGII sin colisión sobre los campos de contacto manuales.
  - Distintivo visual del tipo de cliente en la tabla del directorio.
- **Could Have**:
  - Subselector de documento para personas físicas (Cédula Dominicana vs Pasaporte Extranjero).
  - Campo opcional de Cargo/Puesto del Contacto Principal en empresas.
- **Won't Have (esta iteración)**:
  - Gestión de múltiples contactos o libreta de direcciones por empresa (relación 1:N).
  - Validación biométrica o conexión con padrones externos distintos a la DGII.

## 5. Fuera de Alcance
- Esquemas de comprobantes fiscales e-CF ante la DGII: la estructura de comprobantes (e-CF 31 Factura de Crédito Fiscal vs e-CF 32 Consumo) continuará utilizando los campos tributarios de RNC/Cédula y Nombre/Razón Social según la normativa vigente sin alteraciones en sus esquemas XML.
- Soporte multiextensión de múltiples personas de contacto por cliente corporativo en esta versión.

## 6. Métricas de Éxito
- **Tasa de persistencia de Contacto Principal**: 100% de los clientes creados o editados con Contacto Principal preservan el valor exacto tras recargar la pantalla o consultar la base de datos.
- **Reducción de ambigüedad en alta de clientes**: 100% de los flujos de creación presentan el selector de tipo de cliente activo y predeterminado.
- **Integridad y retrocompatibilidad**: 0% de errores o regresiones en clientes preexistentes en cotizaciones o facturas emitidas.

## 7. Preguntas Abiertas
1. ¿Los clientes ya existentes sin tipo definido deben catalogarse automáticamente por longitud del RNC (9 dígitos = Empresa, 11 dígitos = Persona Física) o mediante un valor por defecto configurable?
2. Para personas físicas, ¿se requiere capturar un teléfono de contacto secundario o únicamente el teléfono directo personal?
3. ¿El Contacto Principal de la empresa debe ser visible en el PDF impreso de cotizaciones/facturas, o es estrictamente para uso administrativo interno?

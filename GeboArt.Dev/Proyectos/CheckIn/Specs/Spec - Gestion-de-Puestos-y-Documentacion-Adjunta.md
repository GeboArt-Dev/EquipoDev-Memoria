---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p0_backlog: 1
modulo: "Puestos y Documentacion Operativa"
---

# Spec - Gestión de Puestos / Posiciones con Documentación Operativa Adjunta

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro P0]]

## 1. Objetivo
Centralizar y estandarizar la estructura de cargos laborales de la organización mediante un catálogo administrativo de puestos (`JobPosition`) y un repositorio de documentación operativa adjunta (`PositionDocument`) `[Seguro]`, permitiendo adjuntar descripciones de cargo, manuales de procesos, protocolos de seguridad y políticas internas a cada posición para que todos los colaboradores asignados hereden y consulten centralizadamente la documentación operativa de sus funciones `[Seguro]`. Beneficia a directores de operaciones, gerentes de RRHH, supervisores de área y colaboradores operativos en sucursal.

## 2. Historias de Usuario

- **HU-01 (Catálogo y Directorio Centralizado de Puestos)**: Como Gerente de RRHH o Administrador, quiero visualizar una tabla centralizada en `/admin/puestos` con el listado de cargos de la empresa, su departamento, cantidad de colaboradores activos y documentos asociados, para mantener organizada la estructura ocupacional de la organización `[Seguro]`.
- **HU-02 (Creación y Edición de Puestos con Perfil de Cargo)**: Como Encargado de RRHH, quiero registrar y actualizar puestos de trabajo detallando su denominación formal, código interno, departamento, responsabilidades principales y perfil requerido, para clarificar el alcance y competencias de cada posición `[Seguro]`.
- **HU-03 (Gestión de Documentación Operativa Adjunta)**: Como Administrador o Encargado de Procesos, quiero adjuntar manuales, perfiles de cargo y protocolos operativos en formatos PDF, Word o imágenes (hasta 15 MB) con metadatos de categoría y versión, para mantener centralizada y actualizada la documentación oficial del puesto `[Seguro]`.
- **HU-04 (Consulta, Previsualización y Descarga Segura de Documentos)**: Como Supervisor o Administrador, quiero descargar o previsualizar de forma protegida los documentos operativos asociados a un puesto, para verificar su vigencia técnica y compartirlos en inducciones y auditorías `[Seguro]`.
- **HU-05 (Asignación de Puesto a Colaboradores y Retrocompatibilidad)**: Como Administrador de Personal en `/admin/colaboradores`, quiero seleccionar el puesto del colaborador desde el catálogo oficial garantizando la migración y coexistencia con registros de texto históricos, para vincular unívocamente al trabajador con su posición formal `[Seguro]`.
- **HU-06 (Herencia y Consulta de Manuales por el Colaborador)**: Como Colaborador activo, quiero acceder desde mi perfil o portal a la sección "Documentos y Procesos de mi Puesto", para consultar directamente los manuales y políticas de mi cargo sin solicitarlos físicamente a RRHH `[Seguro]`.
- **HU-07 (Integridad Operativa, Bloqueo de Eliminación y Desactivación)**: Como Sistema y Oficial de Cumplimiento, quiero impedir la eliminación física de cualquier puesto que mantenga colaboradores activos asociados y permitir su desactivación lógica, para preservar la integridad histórica laboral y contractual `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Catálogo y Directorio Centralizado de Puestos (`/admin/puestos`)

```gherkin
Escenario: Acceso y visualización del catálogo de puestos por tenant
  Dado que un usuario con rol "ADMIN" o "HR" inicia sesión en la empresa "Empresa A"
  Cuando navega a la ruta "/admin/puestos" a través de la barra de navegación administrativa
  Entonces el sistema renderiza la tabla de puestos filtrada estrictamente por "companyId" de la "Empresa A"
  Y cada fila presenta las siguientes columnas:
    | Columna | Descripción |
    | Nombre del puesto | Título oficial de la posición |
    | Código | Identificador alfanumérico interno (o "—" si no aplica) |
    | Departamento / Área | Unidad organizativa asignada |
    | Colaboradores | Contador numérico de empleados activos actualmente asignados |
    | Documentos | Contador numérico de manuales y archivos vigentes adjuntos |
    | Estado | Badge visual "Activo" (verde) o "Inactivo" (gris/ámbar) |
    | Acciones | Botones o menú contextual: "Editar", "Documentos", "Desactivar/Activar" |
  Y muestra un botón primario visible "Nuevo Puesto" en la cabecera.

Escenario: Búsqueda y filtrado dinámico de puestos
  Dado que existen 25 puestos registrados en la empresa
  Cuando el usuario introduce un término de búsqueda en la barra de filtro (ej: "Cajera")
  Entonces la tabla filtra en tiempo real en ≤ 200 ms mostrando únicamente las posiciones cuyo nombre, código o departamento coincidan con el término.
```

### HU-02: Creación y Edición de Puestos con Perfil de Cargo

```gherkin
Escenario: Creación exitosa de un nuevo puesto de trabajo
  Dado que el usuario abre el modal o formulario de "Nuevo Puesto"
  Cuando ingresa los campos:
    | Campo | Valor | Requerido |
    | Nombre del puesto | "Cajero Polivalente" | Sí |
    | Código | "POS-001" | No |
    | Departamento / Área | "Operaciones de Tienda" | No |
    | Descripción y funciones | "Responsable del cobro en punto de venta, cuadre de caja y atención al cliente." | No |
    | Requisitos mínimos | "Bachiller graduado, experiencia mínima de 6 meses en caja, manejo de POS." | No |
  Y presiona "Guardar Puesto"
  Entonces el sistema valida que no exista otro puesto activo con el mismo nombre en la misma empresa
  Y persiste el nuevo registro con estado activo (`active = true`)
  Y cierra el modal, refresca la tabla y emite una notificación de éxito: "Puesto creado correctamente".

Escenario: Validación de unicidad de nombre de puesto dentro de la misma empresa
  Dado que ya existe un puesto activo con nombre "Gerente de Sucursal" en la empresa
  Cuando el usuario intenta crear o renombrar otro puesto como "Gerente de Sucursal" (sin distinción de mayúsculas/minúsculas)
  Entonces el sistema rechaza la solicitud antes de persistir
  Y muestra un mensaje de error en el campo de nombre: "Ya existe un puesto registrado con este nombre en su empresa".
```

### HU-03: Gestión de Documentación Operativa Adjunta (`PositionDocument`)

```gherkin
Escenario: Carga exitosa de manual operativo con metadatos completos
  Dado que el administrador accede a la sección o pestaña "Documentos" del puesto "Cajero Polivalente"
  Cuando selecciona un archivo "Manual_Caja_v2.pdf" con tamaño de "4.2 MB"
  Y completa los metadatos requeridos:
    | Campo | Selección / Entrada |
    | Título | "Manual de Procedimientos de Caja y Cuadre" |
    | Tipo de documento | "Manual de Procesos" (opciones: Manual de Procesos, Descripción de Puesto, Política Interna, Protocolo de Seguridad, Otro) |
    | Versión | "v2.0" |
  Y confirma la subida mediante "Subir Documento"
  Entonces el sistema valida que el tipo MIME sea admitido (application/pdf, application/msword, application/vnd.openxmlformats-officedocument.wordprocessingml.document, image/png, image/jpeg)
  Y valida que el tamaño sea estrictamente inferior o igual a 15 MB
  Y almacena el archivo en almacenamiento seguro aislado por empresa
  Y registra el metadato con fecha de carga, tamaño formateado (ej: "4.2 MB"), usuario creador y puesto asociado
  Y el contador de documentos del puesto se incrementa en +1.

Escenario: Rechazo de archivo por formato no permitido o exceso de peso
  Dado un archivo ejecutable "Script.exe" o un PDF de "18.5 MB"
  Cuando el usuario intenta adjuntarlo a un puesto
  Entonces el sistema bloquea la carga en el cliente y en la API
  Y muestra un mensaje de error explícito: "Formato no permitido. Solo se admiten archivos PDF, Word (.doc, .docx) e imágenes (.png, .jpg) de hasta 15 MB".
```

### HU-04: Consulta, Previsualización y Descarga Segura de Documentos

```gherkin
Escenario: Descarga autorizada y segura de un documento de puesto
  Dado que un usuario autenticado con permisos consulta la lista de documentos de una posición
  Cuando presiona "Descargar" en el archivo "Politica_Seguridad.pdf"
  Entonces el sistema genera un enlace seguro temporal firmado con expiración de 15 minutos
  Y entrega el archivo con sus encabezados de contenido correctos
  Y registra en la bitácora de auditoría la acción de descarga indicando usuario, fecha, puesto y documento consultado.

Escenario: Aislamiento estricto multi-tenant de documentos
  Dado un documento perteneciente al puesto "Supervisor" de la "Empresa A"
  Cuando un usuario autenticado perteneciente a la "Empresa B" intenta acceder a la URL directa del documento
  Entonces el sistema deniega el acceso con código HTTP 404 o 403
  Y no expone ninguna información ni metadatos del archivo.
```

### HU-05: Asignación de Puesto en Colaboradores (`/admin/colaboradores`)

```gherkin
Escenario: Asignación de puesto desde el catálogo en alta o edición de colaborador
  Dado que el encargado de RRHH edita la ficha del colaborador "Juan Pérez" en "/admin/colaboradores"
  Cuando despliega el selector "Puesto / Cargo"
  Entonces el selector lista todos los puestos activos registrados en el catálogo de la empresa
  Y al seleccionar "Cajero Polivalente" y guardar el perfil:
    - El colaborador queda formalmente vinculado al registro `JobPosition` correspondiente.
    - Se actualiza el campo de visualización general manteniendo sincronía.
  Y en la tabla de "/admin/puestos", el contador de colaboradores activos del puesto "Cajero Polivalente" se actualiza automáticamente.

Escenario: Retrocompatibilidad con colaboradores preexistentes con texto libre
  Dado un colaborador registrado con anterioridad cuyo cargo se almacenó únicamente como texto libre ("Cajera Bilingüe")
  Cuando se visualiza la ficha del colaborador
  Entonces el sistema muestra dicho cargo como texto histórico
  Y permite al administrador homologar o seleccionar un puesto oficial del nuevo catálogo sin interrumpir sus accesos ni historial de nómina `[Seguro]`.
```

### HU-06: Consulta de Documentación por el Colaborador en su Perfil/Portal

```gherkin
Escenario: Colaborador consulta manuales heredados de su posición
  Dado que el colaborador "Juan Pérez" está asignado al puesto "Cajero Polivalente"
  Cuando ingresa a su portal de empleado o perfil personal y pulsa en "Documentos y Procesos de mi Puesto"
  Entonces el sistema despliega el listado de documentos vigentes asociados a "Cajero Polivalente":
    | Título | Tipo | Versión | Fecha Actualización | Tamaño | Acción |
  Y permite al colaborador previsualizar o descargar los documentos en modo solo lectura
  Y no presenta opciones de edición, carga ni eliminación de documentos.

Escenario: Colaborador sin puesto asignado o sin documentos vinculados
  Dado un colaborador que no tiene puesto formal asociado o cuyo puesto carece de documentos adjuntos
  Cuando ingresa a la sección de documentación de puesto
  Entonces el sistema muestra un estado informativo vacío: "Su posición no cuenta con documentos o manuales operativos asignados actualmente".
```

### HU-07: Integridad Operativa, Bloqueo de Eliminación y Desactivación

```gherkin
Escenario: Intento de eliminación física de un puesto con colaboradores activos
  Dado un puesto "Cajero Polivalente" que tiene 3 colaboradores activos asignados
  Cuando el administrador intenta eliminar el puesto
  Entonces el sistema bloquea la acción
  Y presenta una alerta modal de integridad: "No es posible eliminar este puesto porque tiene 3 colaborador(es) activo(s) asignado(s). Para darlo de baja, reasigne a los colaboradores o desactive el puesto."
  Y el registro permanece intacto en la base de datos `[Seguro]`.

Escenario: Desactivación lógica de un puesto sin colaboradores activos
  Dado un puesto "Auxiliar Temporal" con 0 colaboradores activos asignados
  Cuando el administrador selecciona la acción "Desactivar"
  Entonces el sistema actualiza el estado a inactivo (`active = false`)
  Y el puesto deja de aparecer en los selectores de asignación para nuevos colaboradores
  Y los colaboradores inactivos históricos vinculados conservan su relación referencial para reportes y auditoría.
```

## 4. Prioridad MoSCoW

| Historia / Requerimiento | Prioridad | Justificación de Negocio |
|---|:---:|---|
| **HU-01: Catálogo y Directorio Centralizado de Puestos** | **Must** | Base estructural para organizar los cargos y sustituir el campo de texto libre `[Seguro]`. |
| **HU-02: Creación y Edición de Puestos con Perfil** | **Must** | Requerido para definir funciones, departamentos y responsabilidades formales. |
| **HU-03: Gestión de Documentación Adjunta (Upload/Metadata)** | **Must** | Núcleo de la necesidad de centralizar manuales de procesos por posición `[Seguro]`. |
| **HU-04: Consulta y Descarga Segura Multi-tenant** | **Must** | Control de acceso y privacidad de políticas empresariales sin fugas entre inquilinos. |
| **HU-05: Asignación a Colaboradores y Retrocompatibilidad** | **Must** | Permite enlazar a los empleados al catálogo sin romper datos históricos. |
| **HU-06: Consulta de Manuales por el Colaborador** | **Must** | Otorga el valor de autoservicio para que el personal conozca sus procesos operativos. |
| **HU-07: Integridad y Bloqueo de Eliminación** | **Must** | Previene inconsistencias referenciales y pérdida de trazabilidad laboral. |
| **Versionado con diff comparativo de contenido de documentos** | **Could** | Útil en organizaciones maduras, pero no indispensable en la fase inicial. |
| **Firma digital de acuse de recibo de manuales** | **Won't** | Aplica a un módulo legal independiente de consentimientos y acuses de recibo. |

## 5. Fuera de Alcance (Iteración Actual)

1. **Editor de texto enriquecido (WYSIWYG) en plataforma**: Los manuales y políticas se redactan externamente y se adjuntan en formatos estándar (PDF, Word, imagen); no se incluye creación ni edición de documentos dentro del navegador `[Seguro]`.
2. **Firma electrónica vinculante de recepción de manuales**: El registro de lectura obligatoria o firma de acuse de recibo legal forma parte del módulo de contratos y novedades legales `[Seguro]`.
3. **Búsqueda por contenido interno (Full-Text Search / OCR)**: La indexación de texto dentro del cuerpo de los PDFs adjuntos queda fuera; las búsquedas se realizan sobre el título, tipo y metadatos del documento `[Seguro]`.
4. **Organigrama gráfico interactivo multinivel**: La representación en árbol visual de dependencias jerárquicas directas e indirectas pertenece a una fase posterior de Workforce Management `[Seguro]`.

## 6. Métricas de Éxito

- **100% de aislamiento multi-tenant**: Cero (0) incidencias de acceso cruzado a puestos o archivos adjuntos entre diferentes empresas `[Seguro]`.
- **Tiempo de carga y registro de documentos $\le 3$ segundos**: Procesamiento y disponibilidad de archivos de hasta 15 MB en condiciones normales de conectividad ($\ge 10\text{ Mbps}$) `[Seguro]`.
- **Disponibilidad inmediata de manuales**: 0 segundos de retraso en la herencia de documentos al asignar o cambiar de puesto a un colaborador `[Seguro]`.
- **Integridad referencial absoluta (100%)**: Cero registros de empleados huérfanos o errores de clave foránea mediante validación de negocio y restricciones relacionales `[Seguro]`.

## 7. Preguntas Abiertas

1. ¿El catálogo de "Departamento / Área" debe manejarse como entidad normalizada propia (`Department`) con su propio CRUD administrativo, o se implementará inicialmente como texto libre con autocompletado en esta entrega? `[Especulando]`
2. ¿Se requerirá notificar por correo electrónico o alerta al colaborador cada vez que se suba una nueva versión de un manual operativo de su puesto? `[Probable]`
3. Cuando un colaborador sea transferido de puesto, ¿debe mantener acceso histórico a los manuales de su puesto anterior o únicamente a los de su puesto vigente actual? `[Probable]`

---
Spec lista para aprobación del dueño.

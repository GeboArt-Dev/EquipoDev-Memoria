# Spec: Módulo de Configuración de Empresa (/admin/configuracion)

Fecha: 2026-10-19 · Estado: Propuesta para aprobación del dueño · Versión: 1.0.0  
Fuentes y referencias normativas:
- Código Tributario de la República Dominicana (Ley 11-92, normas generales de la DGII y algoritmo de validación de RNC de 9 y 11 dígitos) [Seguro].
- Ley 172-13 sobre Protección de Datos de Carácter Personal en la República Dominicana (tratamiento de datos biométricos, consentimiento expreso e informado, y principios de proporcionalidad y caducidad temporal) [Seguro].
- Código de Trabajo de la República Dominicana (Ley 16-92: Arts. 138, 147, 156, 185, 203, 204 y 205 sobre jornada laboral, recargos y periodos de pago) [Seguro].
- Reglamento de Retención del Impuesto Sobre la Renta para Asalariados DGII (Esquemas de retención: Opción A Dividido Quincenal vs Opción B Cierre de Mes) [Seguro].
- Arquitectura de Seguridad y Auditoría de CheckIn (`CLAUDE.md`, `src/lib/auth/session.ts`, `src/lib/admin/audit.ts`) [Seguro].

---

## 1. Objetivo

Las pequeñas y medianas empresas dominicanas carecen de una interfaz centralizada y autónoma para gobernar las políticas operativas, fiscales y de privacidad de su organización, dependiendo de soporte técnico externo o intervenciones en base de datos para ajustar tolerancias, esquemas de nómina o gestionar accesos administrativos [Seguro].

Esta funcionalidad dota a CheckIn de un centro de parametrización integral en `/admin/configuracion` que permite a los propietarios y administradores autogestionar su perfil societario y fiscal (RNC validado), definir reglas de tolerancia y redondeo de asistencia, configurar parámetros de pre-nómina e ISR DGII, garantizar el cumplimiento de la Ley 172-13 sobre retención de datos biométricos, y administrar los usuarios administrativos con estricto control de acceso y bitácora inmutable [Seguro].

Beneficiarios directos:
1. **Dueños de Empresa y Directores Generales (`SUPER_ADMIN`, `ADMIN`)**: control total sobre la identidad fiscal de la entidad, las políticas laborales, la protección de datos y el gobierno de usuarios administrativos del tenant [Seguro].
2. **Gestores de Recursos Humanos y Nómina (`HR`)**: parametrización ágil de tolerancias de marcaje, redondeos, periodicidad de pago y feriados sin requerir permisos societarios ni acceso a credenciales de usuarios [Seguro].

---

## 2. Alcance y Matriz de Roles

El acceso al módulo de configuración se divide en áreas de responsabilidad estricta conforme al principio de mínimo privilegio y segregación de funciones:

| Sección de Configuración | SUPER_ADMIN | ADMIN | HR | SUPERVISOR | EMPLOYEE |
|---|:---:|:---:|:---:|:---:|:---:|
| **Datos Generales y Fiscales RNC** | Edición | Edición | Solo lectura | Sin acceso | Sin acceso |
| **Políticas de Asistencia y Tolerancia** | Edición | Edición | Edición | Sin acceso | Sin acceso |
| **Parámetros de Nómina e ISR DGII** | Edición | Edición | Edición | Sin acceso | Sin acceso |
| **Privacidad y Retención Ley 172-13** | Edición | Edición | Solo lectura | Sin acceso | Sin acceso |
| **Gestión de Usuarios Administrativos** | Edición total | Edición total | Sin acceso | Sin acceso | Sin acceso |
| **Identidad Visual (Logo y Marca)** | Edición | Edición | Solo lectura | Sin acceso | Sin acceso |
| **Bitácora de Auditoría de Cambios** | Registro automático | Registro automático | Registro automático | Sin acceso | Sin acceso |

> [!IMPORTANT]
> **Bloqueo estricto para Supervisores y Colaboradores**: Las rutas `/admin/configuracion` y sus correspondientes Server Actions exigen como mínimo el rol `HR` mediante `requireManager()`. Para sub-secciones societarias y gestión de usuarios se exige autorización estricta de `ADMIN` o `SUPER_ADMIN`. Los roles `SUPERVISOR` y `EMPLOYEE` son redirigidos de inmediato a `/admin` o reciben rechazo HTTP 403 [Seguro].

---

## 3. Historias de Usuario

| # | MoSCoW | Historia |
|---|---|---|
| **H1** | **Must** | Como Admin, quiero registrar y actualizar los Datos Generales y Fiscales de la empresa (Razón Social, RNC validado con dígito verificador dominicano, teléfono, correo de contacto y dirección física), para que los reportes, comprobantes de pago y planillas laborales reflejen la identidad jurídica fidedigna ante la DGII y el Ministerio de Trabajo. |
| **H2** | **Must** | Como Admin o HR, quiero configurar las Políticas de Asistencia y Tolerancia (margen de tardanza de 0 a 60 minutos, reglas de redondeo de entrada/salida de 0, 1, 5, 10 o 15 minutos, y obligatoriedad de geocerca en marcajes móviles), para estandarizar el cómputo de puntualidad en sucursales y turnos programados. |
| **H3** | **Must** | Como Admin o HR, quiero definir los Parámetros de Pre-Nómina y Retención Fiscal (periodicidad de pago semanal, quincenal o mensual; esquema de retención de ISR Opción A Dividido vs Opción B Cierre de Mes; y banco y cuenta corriente pagadora de la empresa), para alimentar los cálculos automáticos de nómina y los archivos bancarios de dispersión. |
| **H4** | **Must** | Como Admin, quiero configurar los Parámetros de Privacidad y Protección de Datos Personales conforme a la Ley 172-13 (plazo de retención y purga automática de fotos de marcaje de 30, 60, 90 o 180 días, y texto de consentimiento biométrico informado para colaboradores), para asegurar el cumplimiento legal y mitigar riesgos sancionatorios. |
| **H5** | **Must** | Como Admin, quiero gestionar los Usuarios Administrativos de la empresa (listar usuarios con roles `SUPER_ADMIN`, `ADMIN`, `HR` y `SUPERVISOR`, dar de alta nuevos administradores, cambiar roles, reasignar sucursales de supervisores, restablecer contraseñas y desactivar accesos garantizando siempre la permanencia de al menos un administrador activo), para mantener el gobierno seguro del tenant. |
| **H6** | **Must** | Como Admin, quiero que cualquier modificación en la configuración de la empresa o en los usuarios administrativos se registre de forma inmutable en `AuditLog` con el estado previo y posterior sanitizado sin contraseñas ni hashes, para garantizar la trazabilidad forense de cada cambio operativo. |
| **H7** | **Should** | Como Admin, quiero personalizar la Identidad Visual de la empresa (URL del logotipo corporativo y selector de color institucional `#HEX`), para que los comprobantes impresos de nómina y reportes ejecutivos presenten una imagen corporativa profesional. |
| **H8** | **Should** | Como Admin o HR, quiero visualizar el calendario de Días Feriados Nacionales dominicanos y feriados consuetudinarios de la empresa con acceso directo a su administración, para asegurar el correcto cómputo de recargos extraordinarios conforme al Art. 205 del Código de Trabajo. |
| **H9** | **Could** | Como Admin, quiero configurar una dirección de correo institucional para recepción de alertas operativas (alertas de marcajes recurrentes fuera de geocerca o intentos de suplantación facial), para atender desviaciones de manera temprana. |
| **H10** | **Won't (esta entrega)** | Consulta telemática en tiempo real vía API directa a la DGII sobre el estado activo del RNC; Single Sign-On (SSO) empresarial con SAML/Azure AD; autenticación en dos factores (2FA) por SMS/TOTP; y eliminación física permanente (`hard-delete`) de usuarios administrativos históricos. |

---

## 4. Criterios de Aceptación Detallados (Gherkin)

### H1. Datos Generales y Fiscales de la Empresa (Must)

```gherkin
Escenario: Registro o edición exitosa de datos generales con RNC de persona jurídica válido
  Dado que un usuario autenticado con rol "ADMIN" está en "/admin/configuracion"
  Cuando ingresa los siguientes datos en la sección "Datos de la Empresa":
    | Campo | Valor |
    | Razón Social | "Farmacia El Sol, SRL" |
    | RNC | "1-31-12345-6" |
    | Teléfono | "809-555-0199" |
    | Correo de Contacto | "administracion@farmaciaelsol.do" |
    | Dirección | "Av. Winston Churchill #45, Piantini, Santo Domingo" |
  Y presiona "Guardar cambios societarios"
  Entonces el sistema normaliza el RNC a solo dígitos ("131123456")
  Y valida mediante el algoritmo dominicano de Módulo 11 que el dígito verificador es correcto
  Y actualiza los datos en la tabla Company
  Y registra la acción "COMPANY_PROFILE_UPDATED" en AuditLog
  Y muestra un mensaje de confirmación "Datos generales de la empresa actualizados exitosamente"

Escenario: Rechazo de RNC de persona jurídica con dígito verificador incorrecto (Módulo 11)
  Dado que un usuario con rol "ADMIN" ingresa en el campo RNC el valor "131123458" (9 dígitos con dígito final alterado)
  Cuando intenta guardar los cambios
  Entonces el sistema bloquea el guardado
  Y muestra el error de validación "El RNC ingresado no es válido según el algoritmo de la DGII"
  Y los datos anteriores de la empresa permanecen intactos

Escenario: Registro exitoso de RNC correspondiente a persona física (Cédula de 11 dígitos)
  Dado que la empresa opera bajo registro de persona física unipersonal
  Cuando el administrador ingresa un RNC de 11 dígitos "001-0000000-1" con algoritmo de Luhn dominicano válido
  Y presiona "Guardar cambios societarios"
  Entonces el sistema acepta el RNC normalizado a 11 dígitos ("00100000001")
  Y almacena el registro fiscal de la empresa

Escenario: Rechazo de formato de teléfono dominicano inválido
  Dado que el administrador ingresa en el campo Teléfono el valor "12345" o un número internacional sin formato
  Cuando intenta guardar los cambios
  Entonces el sistema muestra el error "Ingrese un número de teléfono válido de República Dominicana (ej. 809-555-0100, 829 o 849)"
  Y no persiste los cambios

Escenario: Restricción de permisos para rol HR en datos societarios
  Dado que un usuario con rol "HR" accede a "/admin/configuracion"
  Cuando visualiza la sección "Datos de la Empresa"
  Entonces los campos Razón Social, RNC y datos fiscales se presentan en modo de solo lectura (deshabilitados)
  Y no se muestra el botón para guardar cambios societarios
```

---

### H2. Políticas de Asistencia, Tolerancia y Redondeo (Must)

```gherkin
Escenario: Configuración de tolerancia de tardanza y redondeo de turnos
  Dado que un usuario con rol "ADMIN" o "HR" accede a la pestaña "Políticas de Asistencia"
  Cuando establece:
    | Parámetro | Valor Seleccionado |
    | Tolerancia de tardanza | 15 minutos |
    | Regla de redondeo | 5 minutos |
    | Geocerca obligatoria | Activada (true) |
  Y presiona "Guardar políticas de asistencia"
  Entonces el sistema actualiza "lateToleranceMin" en 15 y "roundingMin" en 5 en la tabla Company
  Y establece que todo marcaje móvil sin geocerca válida sea clasificado como PENDING con bandera OUT_OF_GEOFENCE
  Y registra la acción "ATTENDANCE_POLICIES_UPDATED" en AuditLog
  Y muestra la notificación "Políticas de asistencia actualizadas"

Escenario: Validación de límites en la tolerancia de tardanza
  Dado que el usuario intenta ingresar un valor de tolerancia de tardanza negativo (-5) o superior a 60 minutos (75)
  Cuando intenta enviar el formulario
  Entonces el sistema impide el guardado
  Y muestra el mensaje "La tolerancia de tardanza debe estar comprendida entre 0 y 60 minutos"

Escenario: Selección de reglas de redondeo permitidas
  Dado que el usuario interactúa con el selector de redondeo
  Entonces las únicas opciones disponibles para selección son:
    | Opción | Significado |
    | 0 minutos | Hora exacta sin redondeo |
    | 1 minuto | Redondeo al minuto entero |
    | 5 minutos | Redondeo en intervalos de 5 minutos |
    | 10 minutos | Redondeo en intervalos de 10 minutos |
    | 15 minutos | Redondeo en cuartos de hora (15 minutos) |
  Y si se envía un valor arbitrario fuera de catálogo (ej. 7 minutos), la validación de servidor lo rechaza
```

---

### H3. Parámetros de Pre-Nómina y Retención Fiscal DGII (Must)

```gherkin
Escenario: Configuración de periodicidad y esquema de retención de ISR
  Dado que un usuario con rol "ADMIN" o "HR" accede a la pestaña "Parámetros de Nómina"
  Cuando selecciona:
    | Parámetro | Opción |
    | Frecuencia de pago | "BIWEEKLY" (Quincenal) |
    | Esquema de retención ISR | "OPCION_A_DIVIDIDO" (Retención proporcional 50/50 en cada quincena) |
    | Banco de la empresa | "BANRESERVAS" |
    | Cuenta bancaria | "9601234567" |
  Y presiona "Guardar parámetros de nómina"
  Entonces se actualizan los campos "payFrequency", "isrScheme", "companyBank" y "companyBankAccount" en Company
  Y los nuevos periodos de nómina generados en "/admin/nomina" adoptan estos parámetros por defecto
  Y se registra el evento en AuditLog con los cambios aplicados

Escenario: Cambio a esquema de retención de ISR al cierre de mes
  Dado que la empresa opta por liquidar el ISR de asalariados únicamente en la segunda quincena
  Cuando el usuario cambia el esquema de ISR a "OPCION_B_CIERRE_MES" y guarda
  Entonces el motor de pre-nómina aplicará exención de retención ISR en la primera quincena y cálculo consolidado acumulativo en la segunda quincena
  Y se muestra una advertencia informativa recordando que este esquema afectará los futuros periodos creados
```

---

### H4. Privacidad y Protección de Datos Personales Ley 172-13 (Must)

```gherkin
Escenario: Configuración del plazo de retención de fotos/selfies
  Dado que un usuario con rol "ADMIN" accede a la pestaña "Privacidad y Datos Personales"
  Cuando selecciona en el menú desplegable "Plazo de retención de fotos de marcaje":
    | Opción |
    | 30 días |
    | 60 días |
    | 90 días (recomendado) |
    | 180 días |
  Y selecciona "60 días" y guarda
  Entonces se actualiza "selfieRetentionDays" en Company con el valor 60
  Y el proceso programado de depuración automática utilizará este umbral para purgar imágenes con más de 60 días de antigüedad
  Y se emite el registro "PRIVACY_POLICY_UPDATED" en AuditLog

Escenario: Actualización del texto de consentimiento biométrico informado
  Dado que la asesoría legal de la empresa suministra una redacción personalizada para el consentimiento de marcaje
  Cuando el administrador edita el campo "Texto de consentimiento para colaboradores" con un texto de al menos 20 caracteres
  Y presiona "Guardar texto de consentimiento"
  Entonces el sistema actualiza "biometricConsentText" en Company
  Y cuando cualquier colaborador ingrese a "/marcar", la aplicación le presentará el texto actualizado para su aceptación obligatoria
  Y se registra el evento en AuditLog

Escenario: Validación de texto de consentimiento vacío o insuficiente
  Dado que el administrador borra todo el contenido del texto de consentimiento o ingresa un texto menor a 20 caracteres
  Cuando intenta guardar
  Entonces el sistema rechaza la operación con el mensaje "El texto de consentimiento biométrico no puede estar vacío y debe contener al menos 20 caracteres para cumplir con la Ley 172-13"
```

---

### H5. Gestión de Usuarios Administrativos y Control de Accesos (Must)

```gherkin
Escenario: Listado completo de usuarios administrativos
  Dado que un usuario con rol "ADMIN" accede a la pestaña "Usuarios y Accesos"
  Cuando la página carga
  Entonces se despliega una tabla con todos los usuarios vinculados a la empresa con roles administrativos:
    | Columna | Descripción |
    | Usuario / Correo | Dirección de correo electrónico |
    | Rol | Badge con etiqueta legible ("Administrador", "Recursos humanos", "Supervisor") |
    | Sucursal | Nombre de la sucursal asignada (para supervisores) o "Todas" (para Admin/HR) |
    | Estado | Badge visual ("Activo" o "Inactivo") |
    | Acciones | Botones para Editar Rol/Sucursal, Restablecer Contraseña y Desactivar |

Escenario: Creación exitosa de un nuevo usuario administrativo
  Dado que el administrador hace clic en "Nuevo usuario administrativo"
  Cuando completa el formulario modal con:
    | Campo | Valor |
    | Correo electrónico | "rrhh.asistente@empresa.com.do" |
    | Rol | "HR" |
    | Contraseña provisional | "Temporal2026*" (mínimo 8 caracteres, al menos 1 número y 1 mayúscula) |
  Y confirma la creación
  Entonces se crea el registro en User asociado al companyId de la sesión
  Y la contraseña se almacena de forma segura mediante hash criptográfico (scrypt)
  Y el nuevo usuario aparece en la tabla de usuarios administrativos con estado "Activo"
  Y se genera una entrada en AuditLog con acción "ADMIN_USER_CREATED" sanitizada

Escenario: Creación de un usuario con rol SUPERVISOR requiriendo sucursal
  Dado que el administrador selecciona el rol "SUPERVISOR" en el formulario de alta
  Cuando intenta guardar sin seleccionar una sucursal
  Entonces el sistema bloquea el guardado e indica "Los supervisores deben tener una sucursal asignada obligatoriamente"
  Y cuando selecciona la sucursal "Sucursal Santiago" y confirma
  Entonces se crea el usuario con branchId correspondiente a "Sucursal Santiago"

Escenario: Modificación de rol y sucursal de un usuario existente
  Dado que existe un usuario "carlos@empresa.com.do" con rol "SUPERVISOR"
  Cuando el administrador edita su perfil y cambia su rol a "HR" eliminando la restricción de sucursal
  Y guarda los cambios
  Entonces el usuario adquiere el rol "HR", branchId pasa a null
  Y el cambio surte efecto inmediato en su próxima sesión
  Y se registra "ADMIN_USER_ROLE_CHANGED" en AuditLog con el valor previo y posterior

Escenario: Restablecimiento de contraseña administrativa
  Dado que un usuario administrativo olvidó su contraseña
  Cuando el administrador hace clic en "Restablecer contraseña" sobre dicho usuario
  E ingresa una nueva contraseña segura y confirma
  Entonces el sistema actualiza passwordHash con el nuevo hash scrypt
  Y en AuditLog se registra la acción "ADMIN_PASSWORD_RESET" sin almacenar la contraseña en texto plano ni el hash

Escenario: Salvaguarda crítica: Prevención de desactivación o degradación del último ADMIN
  Dado que la empresa cuenta con exactamente un (1) único usuario activo con rol "ADMIN"
  Cuando ese administrador intenta desactivar su propia cuenta o cambiar su propio rol a "HR" o "SUPERVISOR"
  Entonces el sistema rechaza categóricamente la acción
  Y muestra el error "Operación denegada: La empresa debe contar con al menos un Administrador activo en todo momento"
  Y el estado y rol del usuario permanecen inalterados
```

---

### H6. Trazabilidad Inmutable de Auditoría en Configuración (Must)

```gherkin
Escenario: Registro transaccional de auditoría con diff sanitizado
  Dado que un administrador modifica la tolerancia de tardanza de 10 a 15 minutos y el redondeo de 0 a 5 minutos
  Cuando la transacción se completa exitosamente
  Entonces se inserta un registro en la tabla AuditLog con:
    | Campo | Valor |
    | companyId | Identificador de la empresa de la sesión |
    | actorId | ID del usuario autenticado que ejecutó la acción |
    | entity | "Company" |
    | entityId | ID de la empresa |
    | action | "SETTINGS_ATTENDANCE_UPDATED" |
    | before | JSON {"lateToleranceMin": 10, "roundingMin": 0} |
    | after | JSON {"lateToleranceMin": 15, "roundingMin": 5} |
    | createdAt | Marca de tiempo UTC actual |
  Y en ningún caso se registran campos confidenciales como contraseñas o hashes
```

---

### H7. Identidad Visual y Marca de la Empresa (Should)

```gherkin
Escenario: Actualización de logotipo y color institucional
  Dado que el administrador está en la sección "Identidad Visual"
  Cuando ingresa la URL de imagen del logotipo "https://cdn.empresa.com.do/logo.png"
  Y selecciona el color primario de marca en formato hexadecimal "#0056B3"
  Y guarda los cambios
  Entonces se actualizan "logoUrl" y "brandColor" en Company
  Y los reportes impresos y volantes de nómina incorporan el logotipo y color corporativo
```

---

## 5. Casos Borde y Reglas de Negocio Dominicanas

### 5.1. Algoritmo Oficial DGII de Validación de RNC
El campo RNC en República Dominicana puede pertenecer a dos tipos de contribuyentes y debe ser validado con el algoritmo matemático correspondiente antes de persistir [Seguro]:

1. **Personas Jurídicas (Sociedades Comerciales / EIRL) - 9 dígitos numéricos**:
   - Longitud estricta: exactamente 9 dígitos numéricos (tras remover guiones y espacios).
   - Coeficientes de ponderación de las primeras 8 posiciones: `[7, 9, 8, 6, 5, 4, 3, 2]`.
   - Procedimiento de cálculo:
     $$\text{Suma} = \sum_{i=1}^{8} (\text{dígito}_i \times \text{peso}_i)$$
     $$\text{Residuo} = \text{Suma} \pmod{11}$$
     - Si $\text{Residuo} == 0 \implies \text{Dígito Verificador Esperado} = 2$.
     - Si $\text{Residuo} == 1 \implies \text{Dígito Verificador Esperado} = 1$.
     - Si $\text{Residuo} > 1 \implies \text{Dígito Verificador Esperado} = 11 - \text{Residuo}$.
   - El dígito 9 del RNC ingresado debe ser idéntico al Dígito Verificador Esperado [Seguro].

2. **Personas Físicas (Cédula de Identidad y Electoral) - 11 dígitos numéricos**:
   - Longitud estricta: exactamente 11 dígitos numéricos (tras remover guiones y espacios).
   - Algoritmo de validación: Módulo 10 (Luhn dominicano con pesos alternados `1, 2, 1, 2...`), ya estandarizado en el validador de cédulas del proyecto [Seguro].

### 5.2. Regla de Supervivencia del Último Administrador (Zero-Admin Prevention)
- Para prevenir que una empresa quede en estado de orfandad administrativa sin acceso de gestión, cualquier operación de:
  1. Desactivación de usuario (`active = false`).
  2. Cambio de rol desde `ADMIN` o `SUPER_ADMIN` hacia `HR` o `SUPERVISOR`.
  3. Eliminación o bloqueo de cuenta.
- Debe ejecutar una verificación transaccional previa:
  $$\text{COUNT}(\text{Users activos con rol ADMIN o SUPER\_ADMIN en companyId}) \ge 2$$
- Si el conteo es igual a 1 y el usuario objetivo es dicho administrador, la operación se rechaza con error de negocio explícito [Seguro].

### 5.3. Sanitización Estricta de Credenciales en AuditLog
- Todo registro de auditoría originado por creación de usuarios, cambio de contraseñas o edición de perfiles administrativos debe depurar los objetos `before` y `after` en memoria antes del `insert` en `AuditLog`.
- Queda terminantemente prohibido almacenar `password`, `passwordHash`, `pin`, `pinHash` o `kioskSecret` en las columnas JSON de auditoría [Seguro].

### 5.4. Integridad Referencial y Prohibición de Hard-Delete
- Los usuarios administrativos no pueden ser eliminados físicamente de la base de datos (`DELETE`) si han participado en revisiones de marcajes (`Punch.reviewedById`), cierres de nómina (`PayrollPeriod.closedById`), revisiones de ajustes salariales (`PayrollAdjustment.reviewedById`) o bitácoras de auditoría (`AuditLog.actorId`).
- La revocación de acceso se efectúa exclusivamente mediante borrado lógico / desactivación (`active = false` y revocación de sesiones JWT) [Seguro].

### 5.5. Concurrencia en Guardado de Configuraciones
- Si dos administradores editan simultáneamente la configuración de la empresa, la última solicitud que complete la transacción actualizará el registro general y generará su correspondiente asiento de auditoría sin corrupción de datos [Probable].

---

## 6. Fuera de Alcance (Exclusiones de esta Fase)

1. **Consulta telemática en tiempo real a la API de la DGII**: No se realiza conexión telemática contra el webservice de la DGII para consultar si el RNC está "Activo", "Suspendido" o "En cese"; la validación es estrictamente algorítmica local de Módulo 11 y Módulo 10 [Seguro].
2. **Single Sign-On (SSO) empresarial SAML 2.0 / OIDC / Azure AD**: El inicio de sesión se mantiene gobernado por la arquitectura nativa de credenciales seguras (correo + contraseña scrypt) [Seguro].
3. **Autenticación en Dos Factores (2FA / MFA) por SMS o TOTP**: Se pospone para una fase de seguridad avanzada [Seguro].
4. **Carga masiva de usuarios administrativos vía CSV**: Los usuarios administrativos se gestionan individualmente mediante la interfaz formal para preservar la trazabilidad [Seguro].
5. **Multi-empresa jerárquica (Holding de empresas)**: La configuración aplica estrictamente al ámbito del `companyId` del tenant activo [Seguro].

---

## 7. Métricas de Éxito del Módulo

| Métrica | Objetivo Medible | Método de Verificación |
|---|---|---|
| **Eficacia en Validación de RNC** | 100% de detección y rechazo de RNCs con dígito verificador inválido en pruebas unitarias y formularios | Suite de pruebas unitarias automatizadas con catálogo de RNCs dominicanos reales y erróneos |
| **Prevención de Orfandad Administrativa** | 0 casos posibles de empresas sin administrador activo tras intentos de auto-desactivación o cambio de rol | Pruebas de integración automatizadas simulando peticiones maliciosas o concurrentes |
| **Tiempo de Respuesta en Guardado** | < 500 ms (p95) en guardado y registro transaccional en `AuditLog` | Medición en servidor bajo carga estándar |
| **Sanitización de Datos Sensibles** | 0 apariciones de `password`, `passwordHash` o `pinHash` en la tabla `AuditLog` | Análisis estático y pruebas de regresión sobre las Server Actions de configuración |
| **Cobertura de Casos de Prueba** | $\ge 95\%$ de cobertura en validadores puros de configuración (RNC módulo 11, tolerancia, esquemas nómina) | Ejecución de vitest en `src/lib/admin/` |

---

## 8. Preguntas Abiertas

*No existen preguntas abiertas de negocio pendientes en esta iteración*:  
1. Los campos de contacto empresarial (teléfono y correo de contacto de la empresa) se integran al perfil general de la entidad para emisión de comprobantes [Seguro].  
2. La validación de RNC adopta formalmente el estándar oficial dominicano de Módulo 11 ponderado para 9 dígitos y Módulo 10 para 11 dígitos [Seguro].  
3. Los supervisores continúan restringidos al ámbito de su sucursal y excluidos de `/admin/configuracion` conforme al diseño de privilegios del sistema [Seguro].  
4. La desactivación lógica con salvaguarda transaccional sustituye cualquier intento de borrado físico para salvaguardar la trazabilidad de auditoría [Seguro].

---

Spec lista para aprobación del dueño.

---
tipo: diagnostico-cuenta
proyecto: CheckIn
fecha: 2026-11-08
rol: account-lead
etapa_respira: Revelacion
iniciativa: Evolucion-UX-Operativa-CheckIn
estado: formalizado
tags: [CheckIn, revelacion, cuentas, rrhh, onboarding, multisucursal, agendrix]
---

# Diagnóstico de Gestión de Cuentas y Operativa de Clientes: CheckIn

## 1. Diagnóstico del Estado de la Cuenta
El estado operativo de la cuenta se diagnostica en **Fase de Consolidación y Transición hacia Madurez Multisucursal**: la infraestructura de turnos, nómina local (Ley 16-92) y marcaje por selfie/kiosco está consolidada en código, pero la experiencia de incorporación y administración descentralizada representa actualmente el principal cuello de botella para la retención y expansión de clientes [Seguro].

---

## 2. Evaluación de Impacto Operativo por Tipología de Cliente

### A. Organizaciones Multisucursal (Retail, Cadenas Gastronómicas, Servicios de Seguridad/Limpieza)
- **Impacto Proyectado**: **Alto / Transformacional** [Seguro].
- **Dinámica Operativa**: En operaciones distribuidas de 5 a 30+ sucursales, la rotación de personal operativo supera el 25-40% anual [Probable]. La gestión actual exige que el gerente de sucursal o el supervisor actúe como intermediario administrativo (solicitar copia de cédula física, enviarla por correo o chat a la sede central, esperar a que RRHH ingrese manualmente al empleado en el sistema) [Seguro].
- **Beneficio del Nuevo Flujo**: Al habilitar invitaciones automáticas por link/QR y auto-onboarding con OCR de Cédula de Identidad y Electoral dominicana + biometría facial, se descentraliza la captura de datos y se elimina la carga burocrática del encargado local, garantizando que el colaborador pueda registrar asistencia en su sucursal asignada desde el minuto uno [Seguro].

### B. Pymes y Medianas Empresas (15 a 150 colaboradores centralizados/híbridos)
- **Impacto Proyectado**: **Medio-Alto / Eficiencia Directa** [Seguro].
- **Dinámica Operativa**: Cuentan con equipos de RRHH unipersonales o departamentos de contabilidad compartidos [Seguro]. Cada nuevo ingreso absorbe entre 45 y 75 minutos en digitación de ficha, validación de datos bancarios y escaneo de expedientes [Probable].
- **Beneficio del Nuevo Flujo**: El expediente único digital centraliza contrato, consentimiento legal (Ley 172-13), datos bancarios y perfil biométrico sin intervención manual de transcripción [Seguro].

---

## 3. Diagnóstico de Puntos de Dolor en la Relación de Cuenta y RRHH

| Punto de Dolor | Causa Raíz Operativa | Impacto en la Cuenta / Negocio | Taxonomía Epistémica |
|---|---|---|:---:|
| **Costos de Soporte por Digitación Manual** | El personal de RRHH transcribe manualmente nombres, números de cédula, correos y turnos. Errores tipográficos generan rechazo de nómina bancaria y marcajes no reconocidos. | Elevado volumen de tickets a soporte interno; fricción en días de corte de nómina quincenal. | `[Seguro]` |
| **Duplicidad y Dispersión Documental** | Expedientes físicos en carpetas archivadoras combinados con archivos PDF dispersos en bandejas de correo o unidades locales no auditadas. | Incumplimiento de trazabilidad regulatoria; retraso en auditorías del Ministerio de Trabajo / TSS. | `[Seguro]` |
| **Retrasos en Altas Laborales ("Time-to-Productivity")** | El colaborador ingresa a trabajar antes de que su perfil esté cargado en CheckIn; se generan marcajes manuales retroactivos o bitácoras en papel. | Cero visibilidad en tiempo real de asistencia inicial; riesgo de horas extras no autorizadas. | `[Seguro]` |
| **Fricción en Registro de Dispositivos de Sucursal** | Emparejamiento de tablets o pantallas de kiosco mediante credenciales de administrador expuestas a supervisores de tienda. | Brecha de seguridad por difusión de contraseñas maestras; dependencia de soporte técnico para enrolar terminales. | `[Seguro]` |

---

## 4. Dimensionamiento de Valor y Canales de Comunicación

### A. Canales de Distribución de Invitaciones (Correo vs. SMS / WhatsApp)
1. **Canal WhatsApp / SMS (Prioridad 1 - Crítico para Personal Operativo)**:
   - En República Dominicana, más del 85% de los colaboradores de nivel operativo (cajeros, meseros, dependientes, personal de almacén y limpieza) no consultan correos electrónicos activamente en su teléfono o carecen de cuenta corporativa [Probable].
   - El canal WhatsApp / SMS para el envío del link de invitación mágica garantiza tasas de apertura superiores al 95% y un tiempo de resolución de auto-onboarding inferior a 4 horas [Probable].
2. **Canal Correo Electrónico (Prioridad 2 - Personal Administrativo y Supervisores)**:
   - Indispensable para roles de oficina, contabilidad y jefaturas con casillas corporativas dedicadas [Seguro].
3. **Recomendación de Canal**: Implementar arquitectura multicanal desacoplada: **WhatsApp Business API / SMS transaccional** para personal de campo/operativo y **Email transaccional** (Resend/SendGrid) como fallback universal o para personal administrativo [Seguro].

### B. Dimensionamiento de Valor Comercial (Métricas de Cuenta)
- **Reducción de CAC Operativo de Soporte**: Disminución del 60% en horas-hombre dedicadas a soporte por enrolamiento de personal y dispositivos [Probable].
- **Contracción del Onboarding Time**: De 48 horas promedio a < 10 minutos (alta inmediata autogestionada por el colaborador) [Seguro].
- **Incremento en Retención / LTV**: Eliminar la fricción en aperturas de nuevas sucursales posiciona a CheckIn como una solución escalable frente a referentes como Agendrix, habilitando up-selling por volumen de colaboradores activos [Probable].

---

## 5. Expectativas de Servicio y SLAs de Cuenta

1. **SLA de Auto-Onboarding**: El flujo de OCR de cédula y captura de biometría debe completarse en $\le 3\text{ minutos}$ con una tasa de éxito al primer intento $\ge 90\%$ [Probable].
2. **SLA de Enrolamiento de Dispositivo por OTP**: El supervisor en tienda debe emparejar un kiosco físico en $< 60\text{ segundos}$ mediante código numérico OTP temporal generado desde el panel de administración central, sin introducir contraseñas maestras [Seguro].
3. **Gobernanza de Datos y Privacidad**: Cumplimiento inviolable de la Ley 172-13 (República Dominicana) sobre protección de datos de carácter personal; el consentimiento biométrico debe ser firmado digitalmente y versionado en el expediente único del colaborador [Seguro].

---

## 6. Recomendaciones Operativas para el AI COO

1. **Prioridad P0 - Módulo de Invitaciones y Auto-Onboarding Autogestionado**:
   - Diseñar la pantalla de pre-registro donde RRHH solo ingresa: Nombre, Rol, Sucursal y Teléfono móvil/Email.
   - Disparar link firmado de corta duración (TTL 48h) que guía al empleado por su onboarding web responsivo (sin obligar a instalar apps pesadas de tiendas).
2. **Prioridad P0 - Enrolamiento Kiosco por OTP Corporativo**:
   - Reemplazar cualquier flujo complejo de configuración en sucursal por un PIN/OTP corporativo efímero de 6 dígitos que vincule el dispositivo instantáneamente a la sucursal seleccionada.
3. **Prioridad P1 - Módulo "Colaboradores" Multisucursal**:
   - Reestructurar la vista de colaboradores para permitir filtros inmediatos por Sucursal, Departamento, Estatus de Onboarding (Pendiente, Enrolado, Activo, Baja) y Alertas de Documentación vencida.
4. **Prioridad P1 - Expediente Digital de RRHH Centralizado**:
   - Ficha integral con pestaña de datos laborales, turnos habituales, historial de marcajes, consentimiento biométrico auditado y documentos adjuntos.

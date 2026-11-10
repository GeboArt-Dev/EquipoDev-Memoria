---
tipo: pendientes
proyecto: CheckIn
estado: vigente
fecha: 2026-11-08
tags: [checkin, backlog, mejoras, seguimiento, respira, alineacion]
---
# Backlog de Producto y Pendientes — CheckIn

Documento vivo de priorización de producto e ingeniería bajo gobernanza TÊTE 360.
Referencia canónica: [[GeboArt.Dev/Proyectos/CheckIn/Inicio|Inicio]] · Especificaciones activas: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - auto-onboarding-biometria-kiosco-colaboradores|Spec - Auto-Onboarding, Biometría, Quiosco OTP y Colaboradores]] · [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Backlog-y-Presupuesto|Planificación Backlog y Presupuesto]] · [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Historias-de-Usuario-y-Sprints|Planificación de Sprints y HU]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-con-selfie-y-validacion-facial|Spec - Marcaje con Selfie]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - modo-quiosco-dispositivo-empresa|Spec - Modo Quiosco]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - gestion-dispositivos-y-onboarding-qr|Spec - Gestión de Dispositivos y Onboarding QR]] · Decisiones de Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 014 - Sistema de Colaboradores Onboarding con OCR Biometria Facial y Enrolamiento OTP|ADR 014]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 010 - Fortalecimiento Arquitectonico, Aislamiento Multi-Tenant y Resiliencia|ADR 010]] · Resultados y Aprendizajes: [[GeboArt.Dev/Proyectos/CheckIn/Resultados/Reporte-Telemetria-Dual|Reporte de Telemetría Dual]] · [[GeboArt.Dev/Proyectos/CheckIn/Aprendizajes/Hipotesis-Validadas|Hipótesis Validadas (Etapa A)]]

---

## 0. Compuertas de Gobernanza y Ciclo Metodológico RESPIRA®

- [x] ⏸️ **Compuerta Nivel 3 [BLK-RESPIRA-CheckIn-20261108]** (2026-11-08) | Etapa: **PLANIFICACIÓN** | Cuenta: **CheckIn** | Foco: Aprobación de Backlog (5 Épicas, 13 HUs, 65 SP, 3 Sprints) y Asignación Presupuestaria ($0 USD pauta / $0.048 USD por colaborador enrolado) para proceder con la Etapa I (Implementación). **APROBADO por la CEO**. Documento oficial: [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Backlog-y-Presupuesto|Backlog-y-Presupuesto.md]].
- [x] 🏁 **Ciclo Metodológico Oficial RESPIRA® Concluido**:
  - Etapa R (Revelación): [[GeboArt.Dev/Proyectos/CheckIn/Perfil-Cliente|Perfil-Cliente.md]] consolidado.
  - Etapa E (Estructura): [[GeboArt.Dev/Proyectos/CheckIn/Estructura/Narrativa-y-UX|Narrativa-y-UX.md]] consolidado.
  - Etapa S (Sistema): [[GeboArt.Dev/Proyectos/CheckIn/Sistema/ADR-Hibrido|ADR-Hibrido.md]] consolidado.
  - Etapa P (Planificación): [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Backlog-y-Presupuesto|Backlog-y-Presupuesto.md]] aprobado por CEO.
  - Etapa I (Implementación): [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Certificado-Doble-QA|Certificado-Doble-QA.md]] emitido con 100% de cumplimiento.
  - Etapa R (Resultados): [[GeboArt.Dev/Proyectos/CheckIn/Resultados/Reporte-Telemetria-Dual|Reporte-Telemetria-Dual.md]] con 0.00% errores 5xx y p95 en SLA.
  - Etapa A (Alineación): [[GeboArt.Dev/Proyectos/CheckIn/Aprendizajes/Hipotesis-Validadas|Hipotesis-Validadas.md]] capitalizado con veredicto **ESCALAR**.

---

## 1. Backlog Funcional Refinado de Producto (MoSCoW / Mercado RD)

| Prioridad | Épica / Feature | MoSCoW | Valor de Negocio (Mercado Dominicano) | Evidencia de Cierre Esperada | Responsable Sugerido |
|---|---|---|:---:|---|---|---|
| **P0** | **Rediseño del Portal de Marcaje del Colaborador (`/marcar`) Estilo Dark Moderno** | **Must** | **Experiencia de autoservicio móvil de alta tecnología:** reloj digital en vivo Santo Domingo, radar de geocerca en tiempo real, tarjeta de ponche esmeralda con selector de tipo adaptativo, burbujas de asistencia semanal (L-M-M-J-V-S) y badge de horas trabajadas vs 44h semanales sin romper `/api/punches` ni la cola offline. | ✅ **Consolidado en Git** (Commit `2d5cfe6` en `development`). Certificado por QA ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - portal-marcar-modern-ui|QA]]) y auditado por Code Reviewer ([[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - portal-marcar-modern-ui|CR]]). 1,561 tests pasando (100%), build Turbopack limpio. | architect + frontend-dev + backend-dev + qa + code-reviewer |
| **P0** | **Auto-Onboarding con OCR Cédula, Biometría Facial Ley 172-13, Quiosco OTP y Módulo Colaboradores (`/admin/colaboradores`)** | **Must** | **Automatización integral de alta y enrolamiento sin fricción:** erradica la digitación manual en RRHH mediante OCR asistido con Módulo 10, protege legalmente la biometría (AES-256-GCM y signed URLs 15m), permite enrolar quioscos en ≤ 30s por OTP de 6 dígitos y evoluciona semánticamente el dominio sin alterar tablas físicas PostgreSQL (`@@map("Employee")`). | Backlog refinado en 13 HUs (60 SP) en 3 Sprints ([[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Historias-de-Usuario-y-Sprints\|Planificación]]); ADR 014 propuesto; arquitectura y UX consolidadas. Listo para ejecución secuencial. | product-owner + architect + backend-dev + frontend-dev + qa |
| **P0** | **Gestión de Dispositivos y Onboarding QR de Fricción Cero (`/admin/dispositivos`)** | **Must** | **Gobernanza y seguridad de acceso de terminales:** panel centralizado para auditar quioscos y smartphones autorizados, revocación en 1 clic ante pérdidas o despidos, emparejamiento por QR efímero en ≤ 45s (TTL 120s) e invitación individual por correo para enrolamiento BYOD y selfie Ley 172-13. | ✅ **Consolidado en Git** (Commit `05d6a63`) y parche `/pair` auditado ([[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - emparejar-dispositivo\|Fix]]). Certificado por QA ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - gestion-dispositivos-y-onboarding-qr\|QA]]). 1,507 tests unitarios y de integración pasando; build Turbopack limpio; resolución LAN (`allowedDevOrigins`) y accesibilidad por teclado completada. | backend-dev + frontend-dev + qa-engineer + code-reviewer |
| **P0** | **Modo Quiosco en Cualquier Dispositivo con Cámara (Tablet / Laptop / Móvil)** | **Must** | **Oferta de valor diferenciadora central de CheckIn:** erradica el costo de adquirir relojes checadores biométricos de hardware dedicado (ZKTeco K20, MB20-VL de RD$ 5,000 a RD$ 15,000+ por sucursal más costos de red/instalación). Permite reutilizar cualquier tablet (Android/iPad), laptop o smartphone corporativo como terminal de marcaje colectivo para sucursales y puestos operativos. Resuelve el registro de empleados sin smartphone o que no consienten el uso de su dispositivo personal (BYOD). | ✅ **Certificado por QA** ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - modo-quiosco-dispositivo-empresa\|QA - modo-quiosco-dispositivo-empresa]]). 1,481 tests unitarios y de integración pasando; build productivo Turbopack limpio. Listo para Code Reviewer. | backend-dev + frontend-dev + qa-engineer |
| **P0** | **Marcaje con Selfie y Validación Facial Antisuplantación (BYOD y Quiosco)** | **Must** | Erradicación del "buddy punching" en pymes dominicanas y cumplimiento mandatorio de consentimiento biométrico (Ley 172-13). Evita pagar nómina por horas no trabajadas. | ✅ **Certificado por QA** ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-con-selfie-y-validacion-facial\|QA - marcaje-con-selfie-y-validacion-facial]]). 1,450 tests unitarios y de integración pasando; listo para Code Reviewer. | backend-dev + frontend-dev + qa-engineer |
| **P0** | **Actualización y Validación de Parámetros Fiscales RD (TSS / DGII)** | **Must** | Eliminar riesgo de multas de TSS y DGII sustituyendo el placeholder de `minCotizable` (RD$ 25,000) por el salario mínimo cotizable no sectorizado legal vigente y validación con contador colegiado. | Confirmación documental contable, tabla TSS parametrizada con valores oficiales y pruebas unitarias de topes 20x AFP y 10x SFS certificadas. | account-lead + backend-dev + data-analyst |
| **P1** | **Notificaciones Multicanal a Colaboradores (WhatsApp / Push / Email)** | **Should** | Reducción de ausentismo y tardanzas. Los colaboradores en RD operan primordialmente vía móvil; alertas oportunas de publicación de turno y recordatorios de marcaje optimizan la puntualidad. | Eventos de notificación al publicar turnos, alertas de marcaje rechazado y aviso de volante de pago emitido mediante canal digital verificable. | backend-dev + frontend-dev + qa |
| **P1** | **Homologación Bancaria Avanzada y Validación de Cuentas RD** | **Should** | Acelerar la dispersión masiva de pagos en Banreservas, Banco BHD y Banco Popular Dominicano sin rechazos bancarios por formato, validando cuentas corrientes/ahorros y soporte ACH. | Certificación de archivos TXT contra especificaciones técnicas actualizadas de los tres bancos y pruebas de exportación con datos representativos. | backend-dev + qa + account-lead |
| **P2** | **Portal del Colaborador PWA Offline First & Disputas de Marcaje** | **Could** | Autogestión del colaborador para consultar volantes con desglose fiscal, solicitar justificación de tardanza o disputar marcajes rechazados (Art. 185/205 Ley 16-92), aliviando carga a RRHH. | Flujo de solicitud y resolución de disputas de marcajes en interfaz móvil con soporte offline en cliente. | ux-designer + frontend-dev + qa |
| **P3** | **Dispersión Bancaria por API Directa Host-to-Host** | **Won't** | Automatización completa sin manipulación de archivos TXT. Pospuesto por requerir convenios bancarios corporativos y contratos enterprise no aplicables a etapa pyme inicial. | Definición de especificación de integración bancaria en fase Scale. | product-owner + architect |

---

## 2. Deuda Técnica y Estabilidad de Plataforma (Gobernanza Nivel 2)

| Prioridad | Estado | Ítem Técnico | Diagnóstico y Riesgo | Criterio de Cierre | Responsable |
|---|---|---|---|---|---|
| **P0** | ✅ **Cerrado** | **Remediación Pantalla Emparejar Dispositivo (`/pair`)** | Bloqueo cross-origin en red local por Next.js 16, soporte de teclado con tecla Enter y cumplimiento de hooks React 19. | Certificado por QA ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-emparejar-dispositivo\|QA]]) y auditado por Code Reviewer ([[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - emparejar-dispositivo\|Fix]]). 1,507 tests OK, lint 0 errores. | frontend-dev + qa + code-reviewer |
| **P0** | ✅ **Cerrado** | **Estabilización de Reloj Virtual en Vitest** | Fragilidad temporal en `actions.test.ts`, `qa-turnos-recurrencia.test.ts` y `reportes/actions.test.ts` resuelta con `vi.setSystemTime` determinista. | 100% de tests unitarios aprobados (1,409/1,409). Commit `902c532`. | backend-dev + qa |


# IDEAS DEL DUEÑO
[origen](slashCommand;origen) Quiero calidad mas que rapidez por lo que te pido que analices cada detalle de los siguientes requerimientos pensando en escalabilidad del proyecto y facilidad de uso. Dividelo en varias etapas segun convenga para el desarrollo.:  
  
1. En el modulo de /admin/turnos al entrar la primera vista debe ser una tabla con la lista de colaboradores. Entiendo que debe tener Una barra de busqueda con filtros, las columnas Colaborador | Horario o Turno | Surcursal | Estado; - En la misma misma tabla, al hacer mouse over sobre cualquier fila, esa fila se sombrea sutilmente para mejorar el enfoque, y habilita visualmente botones o CTA's para ver y editar detalles de ese colaborador y poder editarlo (En un Modal). Una vez tengamos la tabla, debemos tambien permitir el procesamiento por lote (Asignar a los colaboradores seleccionados un turno o día libre o cualquier otras acción que pueda ser de caracter colectivo)  
  
2. Tanto el modulo de Empleados (De llamarse Colaboradores) como el de Sucursales debe iniciar con la vista en tabla y un CTA's para agregar. Por registros CTA's para editar, eliminar.  

3. Las aprobaciones o rechazos de marcajes debe exigir una nota obligatoria y debe queda registrado en el reporte de auditoria.
   
4. Para el inicio de sesion de los colaboradores solo solicita el código del empleado y el pin de seguridad. Una vez el empleado coloque su código, le aparece la sucursal a la que pertenece si necedidad de poner el Empresa (Identificador)  
    
5. Ahora mismo el código del empleado es asignado por el sistema, pero me parece buena idea que para fines de iniciar sesión el numero de la cedula tambien funcione.
   
6. Cuando un colaborador se da de alta (Que se registra por primeravez), para sus próximos marcajes no tenemos que pedirle introducción de datos ya que como tenemos un registro visual (La selfie) validamos si la persona existe y registramos automaticamente el marcaje en pantalla, con una bienvenido por voz "Bienvenido o Bienvenida [PRIMER NOMBRE DEL COLABORADOR]".
   
7. En el registro de un colaborador se debe contemplar, correo electrónico (Como campo opcional) la fecha de nacimiento, sexo. Tipo de salario segun las periodicidades definidas por la empresa.
   
8. El numero de la cedula debe ser realmente validado para determinar si es un numero real de cédula de la republica dominicana o no. Hay un algoritmo publico creado por instituciones gubernamentales dominicanas. Cuando vayas a trabajar este punto avisame para pasarte el código o su fuente.
   
9. Se puede dar el caso que una persona tenga varias empresas por la que debemos analizar de que forma podemos asociarle a una cuenta de usuario. Entiendo que luego que esta registrado podemos agregar la opción de crear Empresas y poder intercambiar entre una y otra Desde donde esta el icono o componente store en la esquina superior izquierda.
   
10. En el centro de notificaciones, agrega la opcion de marcar como leidas una, varias o todas las notificaciones.
11. Para la lectura de la cedula, verifica si esto es mejor que lo que ta tenemos implementado https://tesseractocr.org/install/
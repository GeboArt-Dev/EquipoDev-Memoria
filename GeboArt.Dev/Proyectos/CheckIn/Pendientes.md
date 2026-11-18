---
tipo: pendientes
proyecto: CheckIn
estado: vigente
fecha: 2026-11-18
tags: [checkin, backlog, mejoras, seguimiento, respira, alineacion]
---
# Backlog de Producto y Pendientes — CheckIn

Documento vivo de priorización de producto e ingeniería bajo gobernanza TÊTE 360.
Referencia canónica: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · Especificaciones activas: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Certificado-Laboral-Salida-Art70|Spec - Certificado Laboral de Salida Art. 70 (P1 #1)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Cartel-Oficial-Horario-Sucursal-Art159|Spec - Cartel Oficial Horario Sucursal Art. 159 (P1 #1)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Formulario-DGT-2-Horas-Extras|Spec - Formulario DGT-2 Horas Extras (P1 #7)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Auto-Onboarding-OCR-Cedula-y-OTP-Quiosco|Spec - Auto-Onboarding OCR Cédula y OTP Quiosco (P0 #1)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Control-Periodo-Prueba-TSS-noCotizaTss|Spec - Control Período de Prueba TSS (noCotizaTss) (P0 #1)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Planillas-DGT-3-y-DGT-4-SIRLA|Spec - Planillas DGT-3 y DGT-4 SIRLA (P0 #1)]] · [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Hoja-de-Ruta-11-Requerimientos-Dueno|Hoja de Ruta 11 Requerimientos del Dueño (5 Etapas)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - auto-onboarding-biometria-kiosco-colaboradores|Spec - Auto-Onboarding, Biometría, Quiosco OTP y Colaboradores]] · [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Backlog-y-Presupuesto|Planificación Backlog y Presupuesto]] · [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Historias-de-Usuario-y-Sprints|Planificación de Sprints y HU]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-con-selfie-y-validacion-facial|Spec - Marcaje con Selfie]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - modo-quiosco-dispositivo-empresa|Spec - Modo Quiosco]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - gestion-dispositivos-y-onboarding-qr|Spec - Gestión de Dispositivos y Onboarding QR]] · Decisiones de Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 014 - Sistema de Colaboradores Onboarding con OCR Biometria Facial y Enrolamiento OTP|ADR 014]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 010 - Fortalecimiento Arquitectonico, Aislamiento Multi-Tenant y Resiliencia|ADR 010]] · Resultados y Aprendizajes: [[GeboArt.Dev/Proyectos/CheckIn/Resultados/Reporte-Telemetria-Dual|Reporte de Telemetría Dual]] · [[GeboArt.Dev/Proyectos/CheckIn/Aprendizajes/Hipotesis-Validadas|Hipótesis Validadas (Etapa A)]]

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

## 1. Backlog Funcional Refinado de Producto (MoSCoW / Prioridad Estricta)

### 🔴 P0 — Must Have: Pendientes Críticos para Producción (Orden de Ejecución Inmediata)

*No hay pendientes críticos P0 sin certificar. Todo el paquete P0 se encuentra formalmente implementado, certificado con Doble QA y verificado por Code Review.*

---

### 🟢 P0 — Must Have: Funcionalidades Core Consolidadas (Ya Certificadas)

| Estado | Épica / Feature | Valor Logrado | Certificación de Cierre |
|:---:|---|---|---|
| ✅ **Cerrado** | **Certificado Laboral de Salida (Art. 70 del Código de Trabajo RD)** | Emisión oficial en 1 clic de certificación fáctica estricta bajo el Art. 70 de la Ley 16-92; cumplimiento absoluto de los 4 literales obligatorios (fecha de ingreso, fecha de salida, labor ejecutada y último salario ordinario devengado con conversión a letras mayúsculas DOP); invariante legal de exclusión forzosa de causales de terminación (Arts. 75, 88, 96 CT) o valoraciones de conducta; compilador vectorial en PDFKit de 1 página Letter con membrete, RNC patronal, leyenda reglamentaria de descargo, casillas para firma/sello de RRHH y huella criptográfica SHA-256; modal interactivo accesible `<dialog>` con CSS Container Queries (`@container`), verificación previa con bloqueo preventivo ante salario nulo, RBAC (`requireManager()`), aislamiento multi-tenant hermético, registro inmutable en `AuditLog` y disparadores en `/admin/colaboradores/[id]` y `/admin/novedades`. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Certificado-Laboral-Salida-Art70\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Certificado-Laboral-Salida-Art70\|CR APROBADO]]). ADR 032. |
| ✅ **Cerrado** | **Cartel Oficial de Horario de Trabajo en Sucursal (Art. 159 CT y Art. 27 Regl. 258-93)** | Generación vectorial en PDFKit de doble ejemplar rotulado obligatorio ("ORIGINAL — PARA FIJAR EN LUGAR VISIBLE DEL ESTABLECIMIENTO" y "DUPLICADO — PARA DEPÓSITO Y SELLADO EN LA DGT"); clasificación de jornada dominicana (diurna, nocturna, mixta bajo Arts. 148-150 CT), auditoría preventiva de límites legales (44h semanales y descansos), casillas reglamentarias de visado ministerial y huella SHA-256; modal nativo accesible `<dialog>` con Container Queries `@container` y disparadores en `/admin/sucursales` y `/admin/turnos`. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Cartel-Oficial-Horario-Sucursal-Art159\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Cartel-Oficial-Horario-Sucursal-Art159\|CR APROBADO]]). ADR 031. |
| ✅ **Cerrado** | **Formulario DGT-2 (Cartel Mensual de Horas Extraordinarias - Arts. 203 y 205 CT)** | Consolidación mensual automatizada de horas suplementarias diurnas al 35% y horas extraordinarias/feriados al 100% calculadas con el divisor legal de 190.64 horas/mes ($VHN = \text{salario} / 190.64$); exportación dual en CSV delimitado sanitizado RFC 4180 anti-fórmulas y reporte oficial en PDFKit apaisado (Landscape Letter) con membrete, huella criptográfica SHA-256 y casilla formal para sello DGT / SIRLA; módulo en `/admin/reportes/dgt` con Bento Grid `@container`, banner condicional preliminar y búsqueda instantánea en memoria. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Formulario-DGT-2-Horas-Extras\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Formulario-DGT-2-Horas-Extras\|CR APROBADO]]). ADR 030. |
| ✅ **Cerrado** | **Auto-Onboarding con OCR Cédula, Biometría Facial Ley 172-13, Quiosco OTP y Módulo Colaboradores (`/admin/colaboradores`)** | Flujo móvil guiado en `/onboarding/[token]` con captura y compresión en Canvas HTML5 ($\le 300\text{ KB}$), motor OCR heurístico y validación determinista Módulo 10 JCE de cédula dominicana (`validateDominicanCedula`), confirmación y edición asistida de datos personales en 1 toque; enrolamiento de quioscos físicos sin cámara mediante código OTP numérico de 6 dígitos (TTL 10 minutos) con protección anti-fuerza bruta tras 5 intentos fallidos (HTTP 429), modal nativo accesible `<dialog>` en administración de dispositivos y 6 casillas numéricas segmentadas con pegado inteligente en `/pair`. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Auto-Onboarding-OCR-Cedula-y-OTP-Quiosco\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Auto-Onboarding-OCR-Cedula-y-OTP-Quiosco\|CR APROBADO]]). ADR 029. |
| ✅ **Cerrado** | **Actualización y Validación de Parámetros Fiscales RD (TSS / DGII)** | Erradicación total del placeholder de RD$ 25,000 en el motor de nómina; adopción oficial del Salario Mínimo Nacional de Referencia de **RD$ 23,223.00** bajo Resolución TSS 01-2025 / CNSS; corrección del multiplicador de SRL a 4 salarios mínimos (tope RD$ 92,892.00) eliminando la sobreestimación histórica de 40 SM; topes exactos de AFP (20x, RD$ 464,460.00) y SFS (10x, RD$ 232,230.00); ratificación de la escala progresiva del ISR de 4 tramos (DGII Ley 11-92 Art. 296). | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Actualizacion-Parametros-Fiscales-TSS-DGII\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Actualizacion-Parametros-Fiscales-TSS-DGII\|CR APROBADO]]). ADR 028. |
| ✅ **Cerrado** | **Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta `noCotizaTss`** | Blindaje regulatorio bajo Art. 32 CT y Ley 87-01; cómputo determinista de 90 días naturales; exoneración legal de retenciones de AFP y SFS (0.00 RD$) y fijación de base ISR sobre el bruto íntegro; recálculo atómico en nóminas abiertas al formalizar en 1 clic e inmutabilidad estricta contable en nóminas cerradas (`CLOSED`); semáforo reactivo con CSS Container Queries (`@container`), modal nativo accesible `<dialog>` y switch asistido en alta de colaboradores. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Control-Periodo-Prueba-TSS-noCotizaTss\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Control-Periodo-Prueba-TSS-noCotizaTss\|CR APROBADO]]). ADR 027. |
| ✅ **Cerrado** | **Generación Automatizada de Planillas DGT-3 y DGT-4 para SIRLA (Ministerio de Trabajo RD)** | Generación estandarizada de planillas oficiales DGT-3 (Personal Fijo al 15 de enero) y DGT-4 (Novedades del mes en 4 categorías: Altas, Bajas con causas legales, Modificaciones salariales y Cambios de cargo); pre-flight validation algorítmica Módulo 10 JCE con bloqueo preventivo; exportación CSV normalizada RFC 4180 con neutralización de inyección de fórmulas; resumen oficial en PDFKit tamaño Letter con masa salarial, casilla ministerial de acuse y huella SHA-256; dashboard reactivo en `/admin/reportes/dgt` con Bento Grid `@container` y modal nativo `<dialog>`. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Planillas-Oficiales-DGT-3-y-DGT-4-SIRLA\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Planillas-Oficiales-DGT-3-y-DGT-4-SIRLA\|CR APROBADO]]). ADR 026. |
| ✅ **Cerrado** | **Comunicaciones Formales de Terminación Laboral DGT en Plazo Fatal de 48h (Arts. 77, 91, 92 y 100 CT)** | Cómputo exacto de 48h hábiles con exclusión de fines de semana y feriados oficiales dominicanos y prórroga SCJ a las 12:00 m del siguiente día hábil; catálogo inmutable de los 19 ordinales del Art. 88 CT (Art. 92 CT); compilador vectorial de cartas oficiales DGT en PDFKit (Desahucio, Despido, Dimisión) con casilla reglamentaria de sello DGT y hash SHA-256; semáforo reactivo con CSS Container Queries (`@container`) y modales nativos `<dialog>`. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Comunicaciones-Terminacion-DGT-48h\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Comunicaciones-Terminacion-DGT-48h\|CR APROBADO]]). ADR 025. |
| ✅ **Cerrado** | **Gestión de Puestos / Posiciones con Documentación Operativa Adjunta** | Catálogo en `/admin/puestos`, modelo relacional `JobPosition` y `PositionDocument`, validación de Magic Bytes antimalware en storage seguro, streaming seguro 404/403, guardas de integridad relacional (`POSITION_HAS_ACTIVE_EMPLOYEES`), primitivas nativas `<dialog>` Baseline y selector en alta de colaboradores. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Gestion-de-Puestos-y-Documentacion-Adjunta\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Gestion-de-Puestos-y-Documentacion-Adjunta\|CR APROBADO]]). ADR 024. |
| ✅ **Cerrado** | **Tutorial Interactivo Contextual (`¿Cómo se hace?`) con Botón X de Cierre** | Asistencia interactiva contextual en las 6 pantallas administrativas, modos "Practicar sin guardar" (sandbox 0 mutaciones) y "Hacerlo de verdad", botón superior **X** ($\ge 44\times 44\text{ px}$), ausencia absoluta del botón textual "Salir" y persistencia local. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Tutorial-Interactivo-Contextual-Como-se-hace\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Tutorial-Interactivo-Contextual-Como-se-hace\|CR APROBADO]]). ADR 023. |
| ✅ **Cerrado** | **Recibo de Pago Oficial Dominicano con Impresión en 2 Copias (Copia Empresa / Colaborador)** | Comprobante legal formal bajo Art. 222 CT, grilla diaria de 15 días, factores 23.83/190.64, conversión a letras mayúsculas, modo 2 copias rotuladas ("COPIA EMPRESA" / "COPIA COLABORADOR"), ajuste a 1 pág Letter y hash SHA-256. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Recibo-de-Pago-Oficial-Dominicano-2-Copias\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Recibo-de-Pago-Oficial-Dominicano-2-Copias\|CR APROBADO]]). ADR 022. |
| ✅ **Cerrado** | **Corte General Diario Automatizado por Sucursal con PDF y Envío por Correo** | Cierre operativo desatendido cada noche por sucursal con PDF membretado y despacho por correo. | Implementado y Certificado ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Cortes-Diarios-Automatizados-ADR021\|QA]] y [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Cortes-Diarios-Automatizados-ADR021\|CR APROBADO]]). ADR 021. |
| ✅ **Cerrado** | **Modo Quiosco en Cualquier Dispositivo con Cámara (Tablet / Móvil)** | Reutilización de tablets sin costo de relojes hardware ZKTeco. | Certificado por QA ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - modo-quiosco-dispositivo-empresa\|QA]]). ADR 012. |
| ✅ **Cerrado** | **Marcaje con Selfie y Validación Facial Antisuplantación** | Erradicación del "buddy punching" bajo la Ley 172-13. | Certificado por QA ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-con-selfie-y-validacion-facial\|QA]]). ADR 011. |
| ✅ **Cerrado** | **Rediseño del Portal de Marcaje del Colaborador (`/marcar`)** | Radar geocerca en vivo y autoservicio móvil estilo dark. | Consolidado en Git (`2d5cfe6`). Certificado por QA y CR. ADR 018. |
| ✅ **Cerrado** | **Gestión de Dispositivos y Onboarding QR de Fricción Cero (`/admin/dispositivos`)** | Auditoría y revocación de terminales en 1 clic. | Consolidado en Git (`05d6a63`). Certificado por QA y CR. ADR 013. |

---

### 🟡 P1 — Should Have: Alto Valor Operativo, Experiencia y Analítica (Próximo Sprint)

| Orden | Épica / Feature | MoSCoW | Valor de Negocio (Mercado Dominicano) | Evidencia de Cierre Esperada | Responsable Sugerido |
|:---:|---|---|---|---|---|
| **1** | **Reglas de "Semanas Partidas" (Week-Spanning) en Horas Extras RD** | **Should** | **Precisión Contable en Quincenas:** Computa las 44 horas semanales de lunes a domingo e imputa las horas extras al período en que finaliza el domingo, erradicando duplicidades en quincenas que cortan a mitad de semana. | Módulo de cálculo semanal en `payroll-engine` verificado con casos de prueba de quincenas partidas. | backend-dev + qa |
| **11** | **Estandarización PWA Modo Quiosco Fullscreen (`manifest.webmanifest` + Service Worker)** | **Should** | **Experiencia de Terminal Físico Robusto:** Permite instalar `/kiosk` en tablets como aplicación nativa a pantalla completa (`display: standalone`), ocultando la barra de direcciones de Safari/Chrome y evitando que los empleados cierren o salgan del quiosco. | Archivo `manifest.webmanifest`, iconos PWA, service worker para assets críticos y modo standalone verificado en iOS/Android. | frontend-dev + qa |
| **12** | **Régimen Disciplinario Progresivo (Amonestaciones Escritas por Impuntualidad Art. 42/47)** | **Should** | **Sustento Legal Probatorio:** Ante acumulación de tardanzas o ausencias injustificadas, emite advertencias formales descargables en PDF para el expediente del Ministerio de Trabajo sin aplicar descuentos salariales ilegales. | Generador de amonestaciones con causales del Código de Trabajo RD y registro en historial del colaborador. | product-owner + backend-dev + qa |
| **13** | **Visualización Gráfica Interactiva con `Recharts` (`/admin/reportes` y Dashboard)** | **Should** | **Inteligencia Operativa y Analítica:** Gráficas interactivas vectorizadas para tendencias de asistencia semanal/mensual, barras comparativas de puntualidad por sucursal y curvas de horas extras sin recargar la página. | Integración de `recharts` en `/admin/reportes` y dashboard ejecutivo con soporte para temas claro/oscuro. | frontend-dev + qa |
| **14** | **Notificaciones Multicanal a Colaboradores (WhatsApp / Push / Email)** | **Should** | Reducción de ausentismo y tardanzas. Los colaboradores en RD operan primordialmente vía móvil; alertas oportunas de publicación de turno y recordatorios de marcaje optimizan la puntualidad. | Eventos de notificación al publicar turnos, alertas de marcaje rechazado y aviso de volante de pago emitido mediante canal digital verificable. | backend-dev + frontend-dev + qa |
| **15** | **Homologación Bancaria Avanzada y Validación de Cuentas RD** | **Should** | Acelerar la dispersión masiva de pagos en Banreservas, Banco BHD y Banco Popular Dominicano sin rechazos bancarios por formato, validando cuentas corrientes/ahorros y soporte ACH. | Certificación de archivos TXT contra especificaciones técnicas actualizadas de los tres bancos y pruebas de exportación con datos representativos. | backend-dev + qa + account-lead |

---

### 🟢 P2 — Could Have: Mejoras Incrementales, Accesibilidad y Robustez

| Orden | Épica / Feature | MoSCoW | Valor de Negocio (Mercado Dominicano) | Evidencia de Cierre Esperada | Responsable Sugerido |
|:---:|---|---|---|---|---|
| **16** | **Cartel de Distribución Anual de Vacaciones (Art. 30 del Reglamento 258-93)** | **Could** | **Planilla Anual de Vacaciones:** Documento que se presenta ante la DGT en los primeros 15 días de enero fijando el rol y período en que cada colaborador disfrutará de sus vacaciones legales. | Generador de rol anual de vacaciones a partir del historial y saldos de vacaciones. | product-owner + backend-dev + qa |
| **17** | **Formularios DGT-5 (Personal Móvil / Ocasional) y DGT-11 (Personal Estacional / Temporada)** | **Could** | **Contratación Temporal y Estacional:** Reportes mensuales dentro de los primeros 5 días de fin de mes para trabajadores por obra, temporeros o de temporada. | Plantillas de reporte para contratos de duración determinada o por obra. | backend-dev + qa |
| **18** | **Estandarización de Primitivas Accesibles de Radix UI (`@radix-ui/react-*`)** | **Could** | **Accesibilidad y Estabilidad WCAG 2.1 AA:** Sustitución gradual de menús flotantes, modales y popovers complejos por primitivas sin estilo de Radix UI para garantizar foco de teclado impecable y cero trampas de accesibilidad. | Primitivas `@radix-ui/react-dialog`, `@radix-ui/react-dropdown-menu` y `@radix-ui/react-tooltip` integradas en componentes core. | frontend-dev + qa |
| **19** | **Telemetría de Conectividad y Desbloqueo por PIN Maestro en Quiosco** | **Could** | **Robustez en Sucursales Físicas:** Supervisión en vivo del estado de internet del quiosco y bloqueo de configuración mediante pulsación de 5s y PIN de 6 dígitos. | Alertas de desconexión y modal de PIN de supervisor en `/kiosk`. | frontend-dev + qa |
| **20** | **Portal del Colaborador PWA Offline First & Disputas de Marcaje** | **Could** | Autogestión del colaborador para consultar volantes con desglose fiscal, solicitar justificación de tardanza o disputar marcajes rechazados (Art. 185/205 Ley 16-92), aliviando carga a RRHH. | Flujo de solicitud y resolución de disputas de marcajes en interfaz móvil con soporte offline en cliente. | ux-designer + frontend-dev + qa |
| **21** | **Proxy Inverso, Caching y Geolocalización Edge con Cloudflare** | **Could** | **Protección Perimetral y Desempeño:** Aceleración de activos estáticos, mitigación de ataques DDoS y validación de geocerca perimetral basada en cabeceras de red (`cf-ipcountry`). | Configuración de reglas de cache, SSL edge y headers de país/región en el gateway. | architect + devops |

---

### ⚪ P3 — Won't: Fase Posterior a Producción (Escala Enterprise e Interoperabilidad)

| Orden | Épica / Feature | MoSCoW | Valor de Negocio (Mercado Dominicano) | Evidencia de Cierre Esperada | Responsable Sugerido |
|:---:|---|---|---|---|---|
| **22** | **API Pública RESTful (`/api/v1/...`) y Webhooks Salientes con HMAC-SHA256** | **Won't (Post-Prod)** | **Interoperabilidad Universal:** Exposición de endpoints con `x-api-key` y webhooks `periodo.cerrado` para conectar con ERPs, Kelor, SAP o softwares de nómina externos. | Endpoints `/api/v1/` documentados, generador de API keys en `/admin/configuracion` y worker de webhooks. | architect + backend-dev + qa |
| **23** | **Dispersión Bancaria por API Directa Host-to-Host** | **Won't** | Automatización completa sin manipulación de archivos TXT. Pospuesto por requerir convenios bancarios corporativos y contratos enterprise no aplicables a etapa pyme inicial. | Definición de especificación de integración bancaria en fase Scale. | product-owner + architect |

---

## 2. Suite Regulatoria Oficial DGT / SIRLA (Ministerio de Trabajo RD)

Documentación viva del paquete de obligaciones laborales y planillas oficiales que la plataforma genera automáticamente a partir de datos ya capturados:

### A. Planillas Periódicas y Registro Maestro (Portal SIRLA)
1. **Formulario DGT-3 (Planilla de Personal Fijo)**:
   - **Norma:** Arts. 15 y 16 del Reglamento 258-93.
   - **Obligación:** Registro maestro de toda la nómina fija activa de la empresa.
   - **Plazos de depósito:** Dentro de los primeros 15 días del inicio de operaciones y renovación anual obligatoria a más tardar el **15 de enero de cada año**.
   - **Datos de origen en CheckIn:** Base de colaboradores (`Employee`, `ServicePeriod`, `EmploymentContract`): cédula, nombres, nacionalidad, sexo, fecha de nacimiento, puesto/ocupación y salario ordinario. Exportación lista para carga masiva en SIRLA. Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Planillas-DGT-3-y-DGT-4-SIRLA|Spec DGT-3 y DGT-4 SIRLA]].
2. **Formulario DGT-4 (Cambios en la Planilla de Personal Fijo)**:
   - **Norma:** Art. 17 del Reglamento 258-93.
   - **Obligación:** Reporte mensual de novedades que alteran la nómina fija: nuevas altas (ingresos), bajas definitivas (terminaciones), modificaciones de salario y promociones/cambios de puesto.
   - **Plazos de depósito:** Dentro de los primeros **cinco (5) días siguientes al cierre de cada mes**.
   - **Datos de origen en CheckIn:** `TerminationNovedad`, nuevos `ServicePeriod` y versionado de contratos (`EmploymentContract`). Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Planillas-DGT-3-y-DGT-4-SIRLA|Spec DGT-3 y DGT-4 SIRLA]].
3. **Formulario DGT-2 (Cartel de Horas Extraordinarias de Trabajo)**:
   - **Norma:** Art. 203 y 205 del Código de Trabajo y Reglamento 258-93.
   - **Obligación:** Relación formal de horas suplementarias diurnas, nocturnas y en días feriados o descansos trabajados, con el detalle del recargo legal (35% y 100%).
   - **Plazos de depósito:** Mensual, para sustentar la prolongación de la jornada ante la DGT.
   - **Datos de origen en CheckIn:** Motor de asistencia y cálculo de horas extras de `payroll-engine`. Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Formulario-DGT-2-Horas-Extras|Spec DGT-2 Horas Extras]].
4. **Formulario DGT-5 y DGT-11 (Personal Ocasional y Estacional)**:
   - **Norma:** Registro mensual de personal temporal, por obra o estacional, dentro de los primeros 5 días del mes vencido.

### B. Notificaciones de Terminación Contractual (Plazo Fatal de 48 Horas)
1. **Comunicación de Desahucio Patronal (Art. 77 CT)**:
   - Notificación escrita a la DGT de la ruptura por desahucio. CheckIn calcula la fecha base (`communicatedToWorkerAt`), la fecha límite fatal de 48 horas hábiles (`communicationDeadlineAt`), si vence en día inhábil, y los días de preaviso otorgados.
2. **Comunicación de Despido Justificado (Arts. 91 y 92 CT)**:
   - Notificación formal al Ministerio de Trabajo de la causa legal imputada. El sistema incorpora los **19 ordinales del Art. 88** y la regla de inmutabilidad de la causa una vez comunicada, generando la carta lista para firma y sello ministerial para evitar demandas perdidas por vicio de forma.
3. **Constancia de Recepción de Dimisión del Trabajador (Art. 100 CT)**:
   - Formato formal para acusar recibo y remitir al Ministerio la dimisión presentada por el colaborador dentro del plazo fatal de 48 horas con el ordinal del Art. 97 invocado.

### C. Carteles Obligatorios de Exhibición en Establecimiento
1. **Cartel de Horario de Trabajo (Art. 159 CT y Art. 27 Regl. 258-93)**:
   - Cartel oficial en dos originales que desglosa turnos, entradas, salidas, descansos intermedios y días libres semanales. Se genera desde `ShiftTemplate` y `BaseScheduleSegment`. Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Cartel-Oficial-Horario-Sucursal-Art159|Spec Cartel Oficial Horario (Art. 159 CT)]].
2. **Cartel de Distribución de Vacaciones (Art. 30 Regl. 258-93)**:
   - Planilla anual que se presenta en los primeros 15 días de enero indicando el rol y período en que cada trabajador disfrutará de sus vacaciones legales.

### D. Contratos y Certificaciones de Salida
1. **Contratos de Trabajo en 4 Originales (Art. 22 CT)**:
   - Plantilla contractual automatizada con las cláusulas obligatorias del Art. 24, lista para imprimir en 4 ejemplares para su remisión al Ministerio en el plazo de 3 días.
2. **Certificado Laboral de Salida (Art. 70 CT)**:
   - Constancia obligatoria que todo empleador debe entregar al trabajador saliente donde consta únicamente: fecha de entrada, fecha de salida, puesto desempeñado y último salario devengado. Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Certificado-Laboral-Salida-Art70|Spec - Certificado Laboral de Salida (Art. 70 CT)]].

| Documento DGT / SIRLA | Frecuencia | Impacto Legal | Datos de Origen en CheckIn |
|---|---|---|---|
| **DGT-3** | Anual (Enero) / Apertura | **Crítico** (Inspección general) | Padrón de colaboradores activos (`Employee`) |
| **DGT-4** | Mensual (primeros 5 días) | **Crítico** (Control de altas y bajas) | `ServicePeriod` y `TerminationNovedad` |
| **DGT-2** | Mensual | **Alto** (Sustento de horas extras) | Motor de asistencia (`Punch` y recargos) · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Formulario-DGT-2-Horas-Extras\|Spec DGT-2]] |
| **Cartas de Despido / Desahucio (48h)** | Por evento | **Crítico** (Evita demandas perdidas) | Formulario de Novedad de Terminación |
| **Cartel de Horario (Art. 159)** | Por cambio de turnos | **Medio / Alto** (Requisito de sucursal) | Módulo de Turnos y Plantillas · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Cartel-Oficial-Horario-Sucursal-Art159\|Spec Cartel Horario]] |
| **Certificado Art. 70** | Por terminación | **Medio** (Cumplimiento de salida) | Historial del colaborador cerrado · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Certificado-Laboral-Salida-Art70\|Spec Art. 70]] |

---

## 3. Deuda Técnica y Estabilidad de Plataforma (Gobernanza Nivel 2)

| Prioridad | Estado | Ítem Técnico | Diagnóstico y Riesgo | Criterio de Cierre | Responsable |
|---|---|---|---|---|---|
| **P0** | ✅ **Cerrado** | **Remediación Pantalla Emparejar Dispositivo (`/pair`)** | Bloqueo cross-origin en red local por Next.js 16, soporte de teclado con tecla Enter y cumplimiento de hooks React 19. | Certificado por QA ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-emparejar-dispositivo\|QA]]) y auditado por Code Reviewer ([[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - emparejar-dispositivo\|Fix]]). 1,507 tests OK, lint 0 errores. | frontend-dev + qa + code-reviewer |
| **P0** | ✅ **Cerrado** | **Estabilización de Reloj Virtual en Vitest** | Fragilidad temporal en `actions.test.ts`, `qa-turnos-recurrencia.test.ts` y `reportes/actions.test.ts` resuelta con `vi.setSystemTime` determinista. | 100% de tests unitarios aprobados (1,409/1,409). Commit `902c532`. | backend-dev + qa |

# IDEAS DEL DUEÑO — 2026-11-10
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

---

## 3. Decisiones del dueño — 2026-11-10 (Etapa 2 en curso)

- [ ] **Etapa 3, alcance añadido:** la baja de un colaborador solo ocurre mediante una Novedad (fin de contrato, desahucio, fallecimiento, etc.). La activación y desactivación por lote genera una Novedad por colaborador. Ver [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Decisión]].
- [x] **Lint preexistente (4 errores):** el dueño autoriza corregirlos ahora en un devfix separado. Ver [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - lint-errores-preexistentes|Fix]].
- [x] **Sucursales con historial (decidido 2026-11-10):** el dueño aprueba la opción B. Se añade `Branch.active` mediante una migración aditiva (default `true`) al alcance de la **Etapa 3**: desactivar y reactivar, ocultar en selectores y filtros, bloquear marcajes nuevos y conservar el historial. En la Etapa 2 se mantiene el bloqueo del borrado. Ver [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - desactivacion-sucursales-y-limites-por-plan|Decisión]].
- [x] **Directorio de turnos (decidido 2026-11-10):** se mantiene el tope de 500 colaboradores con aviso. La cantidad de Empresas, Sucursales y Colaboradores la limitarán los **planes comerciales**, que aún no están definidos. Ver [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - desactivacion-sucursales-y-limites-por-plan|Decisión]].
- [ ] **Backlog futuro, sin etapa asignada:** definir los planes comerciales y sus límites (empresas por cuenta, sucursales por empresa, colaboradores por empresa). Cuando existan, deben gobernar el tope del directorio y decidir si hace falta paginación en servidor. Responsables: strategy-consultant + product-owner + architect.
- [ ] **Deuda técnica (P2), R3-M1 del CR de la Etapa 2:** añadir concurrencia optimista en `quickSaveCollaboratorAndSchedule`, enviando la plantilla y el término esperados y devolviendo `STALE`. Hoy, si dos sesiones editan el contrato del mismo colaborador, la segunda puede pisar a la primera sin aviso. Ver [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|CR Etapa 2]].
- [ ] **Arquitectura (P1), sugerida para la Etapa 3 o posterior:** versionar el contrato u horario contractual del colaborador. Hoy el modelo guarda un único contrato sin historial (ADR 007), así que reemplazar la plantilla o reabrir un contrato reescribe la proyección histórica en los reportes de asistencia. Esa es la causa raíz de R3-I2 y R4-I1 del CR de la Etapa 2. Propuesta: tabla `EmployeeContractPeriod` (plantilla, inicio, fin), sin solapes; requiere ADR y migración autorizada por el dueño. Encaja con las Novedades de la Etapa 3 (fin de contrato y desahucio). Responsables: architect + backend-dev.
- [ ] **Deuda técnica (P2) · R5-M1 del CR de la Etapa 2 (ampliado en la ronda 6).** El cierre y la prórroga del horario contractual se calculan por semana, no por día. Dentro de la semana en curso pasan dos cosas: (a) al quitar el horario se deja de proyectar desde el lunes, aunque ya hayan pasado días; (b) un contrato que venció entre el lunes y ayer todavía puede prorrogarse. Fix: `closeDate = max(lunes-1, hoy-1)` y `alreadyClosed = currentEnd < hoy`. Solo afecta a los reportes de la semana en curso; la nómina no se ve afectada. El versionado de contratos de la Etapa 3 lo resuelve de raíz.
- [ ] **Documentación (P3):** añadir a la tabla "Referencia Técnica de Funciones y Hooks" del README las funciones nuevas de la Etapa 2: `bulkProcessShifts`, `deactivateEmployeeTx`, `quickSaveCollaboratorAndSchedule`, `revalidateAdminViews`, `needsContractRemovalConfirmation` y `shouldResetContractEnd`.

### 3.1 Decisiones del dueño — 2026-11-11 (ADR 020, Etapa 3A)

Fuente: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]], §9.3 · Ficha legal: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - inventario-datos-novedades-para-abogado|Inventario de datos para el abogado]]

- [x] **ADR 020 aprobado-condicionado (P-ADR-0).** El desarrollo de la 3A arranca. En producción, las Novedades legales quedan apagadas con `CHECKIN_FLAG_NOVEDADES`.
- [ ] **Compuerta para activar `CHECKIN_FLAG_NOVEDADES`** (Nivel 3, solo el dueño). Requiere las dos condiciones:
  - (1) el abogado laboral valida el anexo legal (enviarle la ficha legal);
  - (2) el code-reviewer emite la auditoría `CR - auditoria-no-penalizacion-y-datos-salud` con veredicto APROBADO (el sistema solo mide tiempo y no aplica multas ni descuentos; Arts. 42, 132 y 201).
- [x] **Requisito legal (a), no penalización:** incorporado al ADR como invariante de diseño (§2.5, I-NP-1 a I-NP-7), criterio de QA (Q7) y de code review (CR-A). Prohibido calcular, sugerir o aplicar descuentos fijos o multiplicadores por tardanzas o faltas; una falta sin justificar es "0 horas laboradas" y se paga el tiempo servido (Art. 192).
- [ ] **Backlog nuevo (fuera de la 3A, requiere Spec del product-owner): alertas por faltas y tardanzas repetidas para Gestión Humana.** El sistema solo genera una alerta o reporte; Gestión Humana actúa por la vía del Art. 42 (amonestación escrita o anotación en el expediente). Sin ninguna acción automática sobre el salario ni el estado laboral. Responsables: product-owner → ux-designer → architect.
- [x] **Requisito legal (c), ius variandi:** el uso general de la plataforma no se condiciona a adendas firmadas; solo las Novedades van detrás del flag.
- [x] **Requisito legal (d) en la 3A:** la 3A no maneja adjuntos médicos. Los tipos de terminación con datos de salud solo los ve HR, con sus campos sensibles cifrados (ADR §7.2, test Q9).
- [ ] **Requisito legal (d) para una etapa futura (licencias e incapacidades temporales con adjuntos):** solo los ven HR y el futuro rol de médico ocupacional; la primera vez que el colaborador sube una incapacidad, checkbox de consentimiento explícito para datos de salud, versionado y con fecha; adjuntos cifrados con URL firmada (R-172-1 a R-172-4). Requiere Spec.
- [x] **P-ADR-1 aprobado tal cual:** anulación con O; la condición (a) solo para desahucio, despido y dimisión; el resto, solo la ventana de 48 h.
- [x] **P-ADR-6, Q4, Q5 y P-ADR-4 aprobados** según la recomendación (supervisor en solo lectura, bloqueo `INCOMPATIBLE_CONTRACT`, dimisión con aviso de 15 días, archivar una plantilla cierra sus horarios).
- [x] **P-ADR-5:** M0 autorizada. [ ] En ejecución por backend-dev (en paralelo); la aplicación en producción requiere la confirmación del dueño a la vista del informe.
- [x] **P-ADR-3:** modo estricto, 0 diferencias en reportes pasados, verificado sobre una copia de staging.
- [x] **P-ADR-2, fórmula de nómina parcial del dueño:** diseñada en ADR §4.6 (factor por periodicidad 23.83, 11.91 y 5.5 en `rd-rules.ts`; redondeo half-up a centavos; peso del día; tope; asalariados por hora sin prorrateo), detrás de un flag propio, `CHECKIN_FLAG_PAYROLL_PRORATION`.
- [ ] **Ratificación del contador colegiado** de la fórmula, la lectura del numerador, los factores (sobre todo 5.5 y 11.91 frente a 11.915), el peso del día, los feriados, el tope y el redondeo, antes de activar `CHECKIN_FLAG_PAYROLL_PRORATION`.
- [ ] **Devfix H-4, H-5 y H-6 (en curso, backend-dev):** H-4, inclusión en nómina de quien se dio de baja dentro del periodo (sin prorrateo y con aviso de ajuste manual); H-5, validación del dispositivo del quiosco; H-6, estado laboral después del PIN. La 3A parte de ese parche (tareas B5 y B9).
- [ ] **Preguntas nuevas al dueño (ADR §9.3):**
  - P-ADR-9: "Baja sin causa clasificada" mientras el flag esté apagado;
  - P-ADR-10: retirar en la 3A la propuesta automática de `LATE_DEDUCTION` (hallazgo H-11: hoy la nómina propone descuentos por tardanza, y a quien cobra por hora le descuenta dos veces el mismo tiempo);
  - P-ADR-11: faltas en un periodo completo de un asalariado (se mantiene el nominal);
  - P-ADR-12: lectura estricta de "solo HR" para los datos de salud, que excluye también al ADMIN.
- [ ] **Enviar al abogado laboral** la [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - inventario-datos-novedades-para-abogado|ficha de datos]] y registrar su respuesta en `Legal/Legal - validacion-abogado-anexo-a`.
- [ ] **Devfix 0.2.2 (pendientes):** retirar el valor `LATE_DEDUCTION` del enum `AdjustmentType` en una migración futura (hoy sin uso); decidir el destino de los `PayrollAdjustment` LATE_DEDUCTION históricos de periodos abiertos; confirmar el pago de salario fijo a quien no marca (M-3). Ver [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021|Fix 0.2.2]].
- [ ] **Deuda técnica (M-2 del CR 0.2.2):** guardar `requiresManualAdjustment` en `PayrollItem` al crear o recalcular; hoy se calcula al leer (`periodo != CLOSED && !active`) y un REOPENED antiguo puede mostrar el aviso. Además, la 3A (M1) debe retirar el enum `LATE_DEDUCTION` y la columna `lateDeduction`/`lateDeductionTotal`.

# Objeciones — 2026-11-11
Al abrir /kiosk no estoy de acuerdo con que el usuario tenga que seleccionar el motivo del registro (Entrada, salida, Inicio de descanso, etc.). Eso debe ser automatico porque el sistema ya sabe al identificar el usuario cual es su horario, a que hora sale y a que hora entra.
- [x] **P-ADR-15 (decidido 2026-11-11):** el dueño no quiere usar Supabase. El staging es una BD **local** `checkin_staging` (Postgres 16, localhost:5432), separada de la BD de desarrollo `checkin`. Q2 y los ensayos de migración se ejecutan contra ella. Se cierra el riesgo "trigger con override en el pooler de transacción de Supabase" (ADR 020 §11.2) mientras el despliegue no use un pooler en modo transacción. Si en el futuro se usa PgBouncer en modo transacción, se repite Q2 con un PgBouncer local. Pendiente: recrear `checkin_staging` después del commit del 0.2.3, porque se le aplicó la migración en curso `20261112014256_employee_jornada_normal`. Pendiente: decidir qué hacer con `.env.staging`, que todavía apunta a un Supabase inalcanzable.

### 3.2 Decisiones del dueño — 2026-11-12 (devfix 0.2.3)

- [x] **Respuestas legales recibidas (2026-11-12):** [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - validacion-abogado-anexo-a|Validación del anexo A]] y [[GeboArt.Dev/Proyectos/CheckIn/Legal/Lega - Ratificación de Calculos|Ratificación de cálculos (§4.6)]]. Origen: asistente jurídico en NotebookLM, sin firma ni colegiatura; se registran como validación de apoyo. El dueño activa los flags (Nivel 3). Pendiente: auditoría `CR - auditoria-no-penalizacion-y-datos-salud` para `CHECKIN_FLAG_NOVEDADES`; el dictamen declara descartado el informe del contador para `CHECKIN_FLAG_PAYROLL_PRORATION` (decisión del dueño aceptarlo o no).
- [x] **`.env.staging` (opción A):** apuntar a la BD local `checkin_staging` (DATABASE_URL y DIRECT_URL). En ejecución por backend-dev.
- [x] **Turno nocturno que cruza a feriado:** el feriado se cuenta por día calendario exacto, por tramos de horas; el límite de 8 h sigue imputándose a la fecha de inicio. No se paga el jornal completo con recargo. En ejecución por backend-dev; requiere QA y CR de nuevo.
- [ ] **Abiertas:** autorizar el commit de la 0.2.3; decidir sobre la BD `checkin` (migraciones aplicadas por error de QA el 2026-11-12: dejarla migrada o restaurar); recrear `checkin_staging` tras el commit; Recalcular los periodos abiertos; M-5 (desglose de feriados en el volante) y M-6 (feriado a quien no marca, para la 3A).
- [x] **Devfix 0.2.4 (2026-11-12, backend-dev; pendiente de QA y CR):** I-4 e I-5 corregidos tras la confirmación del dueño. Ver [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - feriados-i4-i5|Fix - feriados I-4 e I-5]]. Sigue abierto: validar el 2.7025 (extra nocturna en feriado) y la observación de DAILY con exceso semanal; Recalcular periodos abiertos.
- [x] **Devfix 0.2.3, seguimiento (CR ronda 4, 2026-11-12):** I-4 (feriado tocado solo por la cola del turno anterior pierde el jornal Art. 165), I-5 (horas de feriado fuera de la escala de 68 h y del 35 % del Art. 203.1), M-5 y M-7 (volante sin desglose de feriados), M-6 (feriado a quien no marca, 3A). I-4 e I-5: confirmar con abogado colegiado. Recalcular los periodos abiertos.
- [x] **Devfix 0.2.3 commiteado (2026-11-12):** `1228196` en `development`, sin push. `checkin_staging` recreada y migrada (13 migraciones, diff vacío); `checkin` (dev) al día. `.env.staging` apunta a `checkin_staging` local. Pendiente del dueño: push/despliegue, activar flags (Nivel 3), Recalcular periodos abiertos.
- [x] **Decisión del dueño 2026-11-12 (recargos concurrentes feriado + extra + nocturna):** se mantiene 2.7025 = (1 + 1 + 0.35) × 1.15 (modo "compuesto", el más favorable al trabajador, riesgo legal nulo según el dictamen de apoyo). DAILY con exceso semanal (jornal + 1.35): se acepta tal cual. I-4 e I-5 confirmados.
- [ ] **Tarea (entra con la 3A, junto al backend):** hacer parametrizable la forma de sumar recargos: constante `SURCHARGE_CALCULATION_MODE = "COMPOUND"` (2.7025, por defecto) frente a `"ADDITIVE"` (2.50) en `rd-rules.ts`, con tests de ambos modos y sin refactorizar el motor. Por empresa solo si el dueño lo pide (requeriría migración).
- [ ] **Auditoría de no penalización (3A):** incluir I-NP-7, el redondeo `roundTo` al minuto más cercano que puede quitar 2 min al trabajador (preexistente).
- [x] **Dictamen de apoyo 2026-11-12 (3 puntos):** (1) 2.7025 ratificado (Principio VIII; 205/203.1/204 son pisos). (3) `roundTo` hacia abajo: eliminar para remuneración; pagar al minuto exacto o redondear siempre a favor del trabajador (Arts. 192, 201, 203); va a la auditoría de no penalización y a las tareas de backend de la 3A.
- [ ] **A decidir por el dueño (cuantificar primero):** DAILY con exceso semanal. El dictamen ratifica que cada hora en exceso se paga a VHN × 1.35 EN TOTAL (2.00 sobre 68 h). Hoy DAILY paga el jornal (1.00 por esas horas) más 1.35, es decir 2.35 efectivo: posible sobrepago de 1.00 por hora en el exceso semanal. El dueño había respondido "correcto" a la descripción anterior; el dev debe cuantificar con ejemplos y proponer el ajuste (solo +0.35 sobre lo ya pagado en el jornal) antes de cambiar nada.
- [x] **Devfix 0.2.5 (2026-11-12, backend-dev; sin commit; pendiente de QA y CR):** se revierte I-5 (feriado a tarifa plana 2.00 / 2.30, sin tope ni escala de 68 h), se mantiene I-4; I-7 corregido (DAILY cobra solo el recargo de las horas extra por tope semanal que el jornal ya cubre); `roundTo` eliminado y redondeo siempre a favor del colaborador (I-NP-7). La tarea SURCHARGE_CALCULATION_MODE ya no aplica. Ver [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - ajuste-feriados-daily-y-redondeo-0-2-5|Fix 0.2.5]]. Abierto: confirmar la lectura de los 270 del dictamen, Recalcular periodos abiertos, reescribir el trailer del commit `e10c0fb` antes del push (decisión "sin atribución a Claude en git").
- [x] **Aclaración 2026-11-12 (cierra contradicciones previas):** decisión vigente del dueño, por el dictamen de apoyo más reciente: I-5 REVERTIDO (feriado a tarifa plana 2.00 / 2.30, sin tope semanal ni escala de 68 h ni 35 %), I-6 suma aditiva sin cascada, I-7 CORREGIDO (DAILY con exceso semanal solo recargo sobre lo cubierto por el jornal), redondeo sin recorte. Sustituye a las líneas previas "I-5 confirmados", "DAILY jornal + 1.35 se acepta tal cual", "2.7025 se mantiene" y "SURCHARGE_CALCULATION_MODE" (ya no aplica) y cierra la línea "A decidir por el dueño (cuantificar primero)". Ver [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-ajuste-feriados-daily-y-redondeo-0-2-5|CR 0.2.5]].
- [ ] **Abierto 0.2.5:** confirmar 70 (2 × 35) frente a 270 en el exceso semanal de DAILY (recomendación 70, con abogado colegiado); M-1 `round2` sub-minuto (a la 3A); reescribir `1228196` y `e10c0fb` sin el trailer Co-Authored-By antes de cualquier push (Decisión "sin atribución a Claude en git").
- [x] **Decisión del dueño 2026-11-12 (70 frente a 270):** el dictamen de apoyo aclara que la ley fija un porcentaje sobre el valor de la hora normal (Art. 203: 1.35 hasta 68 h, 2.00 sobre 68 h), no un monto fijo; la hora extra vale 1.35 × VHN en total. En DAILY con exceso semanal, las horas cubiertas por el jornal cobran solo el recargo (+0.35 / +1.00): 70 por 2 h a VHN 100. Implementado en 0.2.5; sin cambios. Pendiente solo la confirmación de un abogado colegiado.
- [x] **Commits locales (2026-11-12), sin push, sin trailer de Claude:** v0.2.3 `c04e92c`, v0.2.4 `458a1e2`, v0.2.5 `e8d3a0a` (antes 1228196, e10c0fb, 509e198; mensajes reescritos, contenido idéntico). Rama de respaldo `backup/pre-rewrite-0-2-x` (509e198) conservada: el dueño decide cuándo borrarla. development 11 commits por delante de origin.
- [ ] **Spec plantillas de documentos legales (2026-11-12):** pendiente de aprobación del dueño ([[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - plantillas-documentos-legales-contrato-consentimiento|Spec]]). Faltan las plantillas de la Adenda y del Reglamento Interior. Revisión de un abogado colegiado antes de uso real. Spec de detección de cambios posteriores a la nómina también pendiente de aprobación.

### 3.3 Decisiones del dueño — 2026-11-12 (Spec plantillas de documentos legales)

- [x] **Spec [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - plantillas-documentos-legales-contrato-consentimiento|plantillas de documentos legales]] APROBADA** con las recomendaciones de la spec para P-2 a P-8, P-10, P-13 a P-17, P-19 y P-20.
- [x] **P-1:** la alerta de depósito del contrato toma 3 días CALENDARIO (o el día hábil inmediato anterior si el tercero cae en fin de semana o feriado).
- [x] **P-9:** horario distinto por día: RRHH lo corrige a mano en el BORRADOR del contrato (estado del documento), no es una plantilla de turno.
- [x] **P-11:** estado civil: SOLTERO, CASADO, UNION_LIBRE, DIVORCIADO, VIUDO.
- [x] **P-12:** el Art. 24 exige el sexo; el architect contrasta los Arts. 21, 22, 24, 147, 152 y 163 con el PDF como paso 0 del ADR.
- [x] **P-18:** variable booleana `HAS_HOMOLOGATED_INTERNAL_REGULATIONS` en el perfil de la empresa para alternar la cláusula OCTAVA (Opción A con Reglamento homologado, Art. 133; Opción B sin Reglamento). Textos A y B aprobados por el dictamen de apoyo.
- [x] **P-21:** bloquear la emisión para menores de 18 años con el mensaje: "La contratación de personas menores de 18 años requiere un protocolo legal diferenciado conforme a los Arts. 17 y 245 y sgtes. del Código de Trabajo y la Resolución 52/2004. Función deshabilitada temporalmente." Backlog: tipo YOUTH_EMPLOYMENT_CONTRACT (≥ 16 años, o ≥ 14 con autorización ministerial; jornada máx. 6 h en menores de 16; sin franja nocturna; declaración jurada de puesto no peligroso).
- [x] Guía `Legal/Plantilla Documentos/1. Ruta y Uso de Documentos.md` renombrada a `Ruta y Uso de Documentos.md` (el grafo no indexa nombres con punto).
- [ ] Pendiente: revisión de un abogado colegiado de las plantillas antes de uso real; corregir en el texto del consentimiento lo que hoy no es cierto (AES-256 solo en datos de salud, rol de médico laboral, 5 años frente a 12 meses de biometría) y la cláusula de horas extra "con autorización previa" (primacía de la realidad).
### 3.4 Decisiones del dueño y Actualizaciones de Gobernanza TÊTE 360 — 2026-11-17

- [x] **Invariante de Diseño de Recibos de Pago (Decisión del Dueño):** Para los recibos de pago de los colaboradores se exige exactamente el formato del PDF Kelor entregado (formato canónico vinculante): membrete de la empresa, parámetros salariales oficiales RD (`÷ 23.83` valor día, `÷ 190.64` VHN), grilla cronológica quincenal de 15 días con 10 columnas (entradas, descansos, salidas, tardanzas, observaciones), resumen de horas extras (35% y 100%), deducciones de ley (AFP 2.87%, SFS 3.04%, ISR), aportes patronales informativos (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%), neto en cifras y en letras mayúsculas con centavos (`formatMontoEnLetrasRD`), bloque de firmas doble y opción de imprimir 2 copias rotuladas ("COPIA EMPRESA" y "COPIA COLABORADOR") ajustadas a 1 página Letter.
- [x] **Actualización de Gobernanza Técnica TÊTE 360 (Vinculante para Todo el Equipo):**
  - **Para `frontend-dev` (Desarrollo Frontend):**
    - *Obligatoriedad Baseline:* Antes de incorporar librerías externas de interfaz o animaciones JS, debe priorizarse el uso de primitivas nativas (`<dialog>`, Popover API, CSS Subgrid, Container Queries, View Transitions).
    - *Consulta CLI Bajo Demanda:* Búsqueda quirúrgica sin sobrecargar contexto: `npx modern-web-guidance@latest search "<componente/patrón>"`.
  - **Para `qa-engineer` y `code-reviewer` (Doble QA y DoD):**
    - *Auditoría Automatizada:* El escaneo contra patrones legados (`legacy-scan`) es ahora condición *sine qua non* para la certificación de calidad: `npx modern-web-guidance@latest legacy-scan .`.
    - *Frontmatter del Certificado:* Se incorpora el campo obligatorio `legacy_web_scan: "PASSED"` en `Implementacion/Certificado-Doble-QA.md`.
  - **Para `architect` (Etapa S - Sistema):**
    - *Obligación de estipular contratos de rendimiento y compatibilidad Baseline en la Sección 3 del ADR Híbrido.*

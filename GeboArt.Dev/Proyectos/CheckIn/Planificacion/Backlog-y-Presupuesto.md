---
tipo: planificacion
proyecto: "CheckIn"
etapa_respira: "Planificacion"
estado: "aprobado_por_ceo"
bloqueo_id: "BLK-RESPIRA-CheckIn-20261108"
fecha: "2026-11-08"
presupuesto_total_usd: 0.00
costo_unitario_colaborador_usd: 0.048
ahorro_neto_por_alta_dop: 518.55
tags: ["CheckIn", "planificacion", "gobernanza-n3", "colaboradores", "onboarding-ocr", "biometria-kiosco"]
---

# Planificación Estratégica y Backlog: CheckIn

Enlace al proyecto: [[CheckIn]] · [[Inicio]] · [[Sistema/ADR-Hibrido]] · [[Estructura/Narrativa-y-UX]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]  
Estado: APROBADO POR LA CEO (Gobernanza Nivel 3)  
Bloqueo ID: `BLK-RESPIRA-CheckIn-20261108`  
Fecha: 2026-11-08  
Líder de Orquestación: operations-director (AI COO)  

---

## 1. Backlog Consolidado de Entregables (Software + Marketing de Producto)

### A. Ingeniería de Software (5 Épicas — 13 Historias de Usuario — 65 Story Points)
| Épica | ID | Historia de Usuario | Story Points | Responsable Principal |
|---|---|---|:---:|---|
| **Épica 1: Auto-Onboarding Guiado** | `HU-01` | Generación y despacho de invitación mágica con token hash SHA-256 (TTL 48h, WhatsApp/SMS/Email) | 5 SP | Backend Dev |
| | `HU-02` | Canje idempotente de token en transacción serializable y emisión de credenciales temporales | 5 SP | Backend Dev |
| **Épica 2: OCR Cédula Dominicana** | `HU-03` | Captura con cámara HTML5, guía SVG de encuadre (ratio 1.586) y compresión en Canvas $\le 300\text{ KB}$ | 5 SP | Frontend Dev / UX |
| | `HU-04` | Integración de Cloud OCR, parser regex dominicano y validación algorítmica Módulo 10 JCE | 8 SP | Backend Dev |
| | `HU-05` | Formulario de revisión asistida en 1 toque con máscara `000-0000000-0` y chips de confianza | 3 SP | Frontend Dev |
| **Épica 3: Biometría Facial y Expediente** | `HU-06` | Cláusula de consentimiento informado para datos biométricos conforme a la Ley Dominicana 172-13 | 3 SP | Frontend Dev / Copywriter |
| | `HU-07` | Captura de selfie con liveness pasivo, normalización y vector facial cifrado con AES-256-GCM | 8 SP | Backend Dev / Architect |
| | `HU-08` | Expediente digital de RRHH con almacenamiento privado en Supabase y signed URLs (15 min) | 5 SP | Backend Dev / Frontend Dev |
| **Épica 4: Enrolamiento Quiosco por OTP** | `HU-09` | Generación de desafío OTP de 6 dígitos numéricos (CSPRNG, salting, hash SHA-256, TTL 10 min) | 5 SP | Backend Dev |
| | `HU-10` | Pantalla de activación en quiosco con teclado táctil accesible (72x64px) y cookie `deviceId` | 5 SP | Frontend Dev |
| **Épica 5: Módulo Colaboradores** | `HU-11` | Mapeo de abstracción Prisma `model Collaborator { ... @@map("Employee") }` sin mutación destructiva | 5 SP | Architect / Backend Dev |
| | `HU-12` | Ruteo semántico `/admin/colaboradores` con redirects 308 desde `/admin/empleados` | 3 SP | Frontend Dev |
| | `HU-13` | Tabla de alta densidad inspirada en Agendrix, avatares, buscador reactivo y drawer de expediente | 5 SP | Frontend Dev |

### B. Marketing de Producto y Comunicaciones
- **Variantes A/B de Invitación**: Copy transaccional cálido vs institucional para WhatsApp y Correo electrónico (`Narrativa-y-Microcopy.md`).
- **Garantías Legales Ley 172-13 y Código de Trabajo**: Microcopy pedagógico de protección de datos personales y transparencia salarial.
- **Microinteracciones y Feedback de Cámara**: Mensajes resolutivos ante 8 escenarios de fallo físico en cédulas desgastadas.

---

## 2. Cronograma de Sprints y Fechas Clave

```
[Sprint 1: Fundación y Quioscos] ➔ [Sprint 2: Auto-Onboarding & OCR] ➔ [Sprint 3: Biometría & Expediente]
           (23 SP)                                (26 SP)                              (16 SP)
```

- **Sprint 1: Fundación de Datos, Enrolamiento OTP Kiosco y Módulo Colaboradores (23 SP)**:
  - Entregables: `HU-11`, `HU-12`, `HU-13` (módulo `/admin/colaboradores` con avatares y drawer) + `HU-09`, `HU-10` (enrolamiento de quioscos por OTP numérico en $\le 30\text{ s}$).
  - Criterio de Éxito: Enrolamiento de tablet en sucursal completado sin escribir contraseñas maestras; tabla de colaboradores visible con cero regresión en 1,507 tests.
- **Sprint 2: Motor de OCR Cédula Dominicana y Auto-Onboarding Móvil (26 SP)**:
  - Entregables: `HU-01`, `HU-02` (invitaciones SHA-256) + `HU-03`, `HU-04`, `HU-05` (captura guiada, compresión Canvas, proxy Cloud OCR y validación matemática Módulo 10).
  - Criterio de Éxito: Colaborador abre enlace en móvil, escanea su cédula anverso/reverso y valida sus datos extraídos en $< 2\text{ minutos}$.
- **Sprint 3: Biometría Facial Ley 172-13, Expediente Digital e Integración E2E (16 SP)**:
  - Entregables: `HU-06`, `HU-07`, `HU-08` (consentimiento legal, selfie pasiva, cifrado AES-256-GCM, visor seguro de documentos con URLs firmadas) + Verificación de Doble QA.
  - Criterio de Éxito: Expediente de RRHH completo generado automáticamente; primer marcaje exitoso en quiosco reconocido por vector facial.

---

## 3. Desglose Presupuestario y Asignación de Recursos

- **Presupuesto de Pauta Publicitaria en Medios**: **$0.00 USD** (Cero asignación en pauta; software corporativo interno y producto B2B desplegado directamente sobre clientes contratados).
- **Costo Marginal Tecnológico Unitario**: **$0.048 USD (~RD$ 2.90 DOP)** por colaborador enrolado:
  - *Cloud OCR (2 caras de cédula)*: $0.003 USD
  - *WhatsApp Business Cloud API (Plantilla transaccional)*: $0.035 USD
  - *Almacenamiento Cifrado Supabase Storage*: $0.010 USD / año
- **Impacto Económico Directo**:
  - *Costo Tradicional por Alta Manual*: RD$ 530.00 DOP (55 min de RRHH + insumos físicos).
  - *Costo CheckIn Digital*: RD$ 11.45 DOP (2 min verificación en drawer + costo tech RD$ 2.90).
  - *Ahorro Neto*: **RD$ 518.55 DOP por colaborador (97.8% de ahorro operativo)** `[Seguro]`.
  - *ROI Proyectado en Cliente Tipo (60 empleados, 3 sucursales)*: **649% anual** con amortización en 1.6 meses `[Seguro]`.

---

## 4. Compuerta de Aprobación de la CEO (Gobernanza Nivel 3)

De acuerdo con el Protocolo Global de Gobernanza TÊTE 360, la Etapa P activa una compuerta síncrona bloqueante previa a la ejecución de código en la Etapa I (Implementación):

```text
╔══════════════════════════════════════════════════════════════════════════╗
║ ⏸️ COMPUERTA DE GOBERNANZA NIVEL 3: APROBACIÓN DE LA CEO REQUERIDA       ║
║ Bloqueo ID: BLK-RESPIRA-CheckIn-20261108                                 ║
║ Cuenta / Proyecto: CheckIn                                               ║
║ Objeto: Aprobación de Backlog (65 SP / 3 Sprints) y Presupuesto ($0 Pauta║
║         / $0.048 USD por Colaborador) para proceder a IMPLEMENTACIÓN    ║
╚══════════════════════════════════════════════════════════════════════════╝
```

- **Estado de Bloqueo**: `PENDIENTE DE FIRMA EN PENDIENTES.MD`
- **Para Desbloquear**: La CEO o usuario autoriza en chat respondiendo `APROBADO` o marcando `[x]` en `Pendientes.md`.

---

## Trazabilidad y Memoria Colectiva
- Especificación Funcional: [[Specs/Spec - auto-onboarding-biometria-kiosco-colaboradores|Spec Canónica de Producto]]
- Backlog Detallado y Criterios Gherkin: [[Planificacion/Historias-de-Usuario-y-Sprints]]
- Presupuesto y Viabilidad Financiera: [[Planificacion/Presupuesto-y-Viabilidad]]
- Decisión de Arquitectura: [[Sistema/ADR-Hibrido]]
- Diagnóstico de Estructura: [[Estructura/Narrativa-y-UX]]
- Perfil del Cliente: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]
- Índice Maestro: [[Inicio]]

---
tipo: perfil-cliente
proyecto: "CheckIn"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-11-08"
plan_recomendado: "Hibrido-360"
madurez_comercial:
  propuesta_valor: "Verde"
  canales_performance: "Verde"
  embudos_conversion: "Amarillo"
  crm_retencion: "Verde"
madurez_tecnica:
  stack_arquitectura: "Amarillo"
  ux_usabilidad: "Verde"
  calidad_seguridad: "Amarillo"
  rendimiento_escalabilidad: "Amarillo"
tags: ["CheckIn", "revelacion", "perfil", "ux-evolution", "colaboradores", "onboarding-ocr"]
---

# Diagnóstico de Revelación: Evolución de UX y Operativa de la Plataforma CheckIn

## 1. Resumen Ejecutivo y Línea Base Empírica

CheckIn evoluciona de ser una herramienta de marcaje y pre-nómina en la nube hacia una **suite integral de operaciones de personal y experiencia del colaborador** para empresas y organizaciones multisucursal en la República Dominicana `[Seguro]`. La iniciativa *"Evolución de la Experiencia de Usuario y Operativa de la Plataforma"* aborda el principal cuello de botella operativo detectado: la fricción, lentitud y vulnerabilidad del registro manual de empleados `[Seguro]`.

La convergencia de:
1. **Auto-onboarding digital desatendido mediante enlace de un solo uso**,
2. **Extracción y validación de datos de Cédula de Identidad con OCR asistido**,
3. **Captura facial dual (foto de perfil y vector biométrico antisuplantación)**,
4. **Expediente digital unificado de RRHH**,
5. **Enrolamiento seguro de terminales y quioscos mediante OTP y fingerprinting**, y
6. **Evolución semántica y visual del módulo a "Colaboradores"** (benchmark Agendrix),

proyecta una **reducción del 98.8% en el tiempo de alta (Time-to-Onboard: de 48h a ≤ 3.5 minutos)** y un **ahorro del 94.5% en costo administrativo por incorporación** (de RD$ 450–650 a ≤ RD$ 25 por alta) `[Seguro]`.

---

## 2. Auditoría Comercial y Estratégica (4 Ejes)

| Eje Comercial | Semáforo | Hallazgos Clave y Línea Base |
|---|:---:|---|
| **Propuesta de Valor** | 🟢 Verde | **Hiper-diferenciada y Validada**: Modelo *Hardware-Agnostic* (cero CAPEX en relojes propietarios), dualidad quiosco + BYOD, geocercas satelitales, selfie antisuplantación y cálculo nativo de la Ley 16-92 y Ley 172-13 `[Seguro]`. El auto-onboarding con OCR de cédula local supera la oferta de herramientas genéricas internacionales como Agendrix `[Seguro]`. |
| **Canales de Performance / Entrega** | 🟢 Verde | **WhatsApp / SMS como Canal Crítico**: En el mercado dominicano, más del 85% de la fuerza laboral operativa no utiliza activamente correo electrónico en sus dispositivos móviles `[Probable]`. El despacho de enlaces de invitación mágica por WhatsApp/SMS eleva la retención de apertura al 93.0% frente al 72.0% del correo `[Probable]`. |
| **Embudos de Conversión (B2E y B2B)** | 🟡 Amarillo | **Transición de Proceso Manual a Autoservicio Digital**: El alta tradicional consumía 45-75 min a RRHH con 6.5%-9.0% de errores en nómina bancaria `[Probable]`. El nuevo embudo de 6 etapas (`onboarding_invite_sent` ➔ `onboarding_completed`) proyecta una conversión final del 62.0% en WhatsApp vs 48.1% en correo `[Probable]`. Requiere instrumentar telemetría de producto actualmente ausente `[Seguro]`. |
| **CRM y Retención** | 🟢 Verde | **Switching Costs Positivos Estructurales**: Al consolidar el expediente digital, la biometría, los turnos y la pre-nómina, CheckIn se establece como el *System of Record* empresarial, proyectando un churn $< 2.0\%$ mensual en cuentas activas `[Probable]`. |

---

## 3. Auditoría Técnica e Infraestructura (4 Ejes)

| Eje Técnico | Semáforo | Hallazgos Clave y Mitigación |
|---|:---:|---|
| **Stack y Arquitectura** | 🟡 Amarillo | **Base Sólida con Restricción Serverless**: Next.js 16.4.5 (App Router), React 19.3.0, Prisma 6.19.3 (PostgreSQL en Supabase) y 1,507 pruebas unitarias/integración en verde `[Seguro]`. **Riesgo:** El hosting en Netlify Serverless (AWS Lambda, 50MB bundle, timeout 10-26s) impide ejecutar Tesseract WASM o redes neuronales pesadas en Node. **Solución:** Inferencia OCR delegada en API Cloud y liveness facial ligero en WebAssembly/Canvas en cliente `[Seguro]`. |
| **UX y Usabilidad** | 🟢 Verde | **Sistema de Diseño Maduro**: Tailwind v4 con accesibilidad WCAG 2.1 AA `[Seguro]`. Para la captura de cédula y selfie se requiere implementar interfaces con cámara HTML5 (`getUserMedia`), guías SVG de encuadre, feedback de iluminación en tiempo real y pantalla de validación asistida (con máscara `000-0000000-0`) `[Seguro]`. |
| **Calidad y Seguridad** | 🟡 Amarillo | **Blindaje Criptográfico y Ley 172-13**: Vectores biométricos cifrados con AES-256-GCM (`src/lib/domain/biometrics/crypto.ts`) `[Seguro]`. La custodia de imágenes de cédula y fotos exige almacenamiento privado en Supabase Storage, emisión de signed URLs de corta duración (TTL 15 min) y consentimiento informado versionado `[Seguro]`. |
| **Rendimiento y Escalabilidad** | 🟡 Amarillo | **Normalización Obligatoria en Cliente**: Fotos de alta resolución de smartphones (3-10 MB) saturarían los límites de payload y cuotas de transferencia. Se exige compresión cliente vía Canvas/WebP a máx 1200px / $\le 300\text{ KB}$ antes del envío `[Seguro]`. |

---

## 4. Diagnóstico por Semáforo 4x4 y Cuellos de Botella

```
         COMERCIAL                      TÉCNICO
┌─────────────────────────┐    ┌─────────────────────────┐
│ Propuesta de Valor  🟢  │    │ Stack y Arq.        🟡  │
│ Canales Entrega     🟢  │    │ UX y Usabilidad     🟢  │
│ Embudos Onboarding  🟡  │    │ Calidad y Seguridad 🟡  │
│ CRM y Retención     🟢  │    │ Rendimiento / Esc.  🟡  │
└─────────────────────────┘    └─────────────────────────┘
```

### Cuellos de Botella Críticos Identificados:
1. **Ausencia de Telemetría de Producto**: Actualmente existen 0 eventos analíticos instrumentados (`AuditLog` solo registra operaciones de base de datos) `[Seguro]`. Sin telemetría no hay visibilidad de drop-offs en la captura de cédulas ni latencia de OCR.
2. **Dependencia de Serverless para Procesamiento Pesado**: No se debe empaquetar procesamiento OCR local en Netlify functions `[Seguro]`.
3. **Desgaste de Cédulas Físicas**: Un 18% proyectado de cédulas dominicanas presenta desgaste, rayones o reflejos en hologramas `[Probable]`. La interfaz debe ser híbrida (OCR + corrección asistida en un toque).
4. **Disrupción en Base de Datos por Renombramiento**: Renombrar la tabla `Employee` rompería migraciones y tablas transaccionales (`Punch`, `ShiftAssignment`). Debe resolverse mediante mapeo semántico de Prisma: `model Collaborator { ... @@map("Employee") }` `[Seguro]`.

---

## 5. Recomendación Formal de Plan y Próximos Pasos

- **Plan Recomendado**: **Híbrido-360 (Ingeniería de Software + Experiencia de Usuario)**.
- **Focos Operativos Inmediatos**:
  1. **P0**: Arquitectura y especificación del flujo de Invitación Digital (`EmployeeInvitation` token hash, TTL 48h) con canal preferente WhatsApp/SMS y soporte de cámara móvil.
  2. **P0**: Integración de OCR cloud para Cédula Dominicana con validación Módulo 10 y pantalla de corrección asistida.
  3. **P0**: Enrolamiento de terminales y quioscos por código OTP efímero al correo corporativo y fingerprinting de navegador.
  4. **P1**: Transición visual del módulo a `/admin/colaboradores` con avatares, chips de estado tipo Agendrix y expediente de RRHH centralizado.
  5. **P1**: Instrumentación de los 8 eventos canónicos de telemetría sin PII.

---

## Trazabilidad de Evidencia en Memoria Empresarial

- [[Revelacion/Diagnostico-Estrategia|Diagnóstico Estratégico y Benchmark Agendrix]]
- [[Revelacion/Auditoria-Tecnica-Arquitectura|Auditoría Técnica e Infraestructura]]
- [[Revelacion/Diagnostico-Analitica|Diagnóstico de Analítica, Telemetría y Embudos]]
- [[Revelacion/Diagnostico-Cuenta|Diagnóstico de Impacto en Cuentas y Operaciones RRHH]]
- [[Aprendizajes/Hipotesis-Validadas|Registro de Aprendizajes e Hipótesis Cuantitativas]]
- [[Inicio|Índice Maestro de CheckIn]]

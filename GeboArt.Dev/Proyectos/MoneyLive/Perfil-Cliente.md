---
tipo: perfil-cliente
proyecto: "MoneyLive"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-12-19"
plan_recomendado: "Hibrido-360"
madurez_comercial:
  propuesta_valor: "Verde"
  canales_performance: "Rojo"
  embudos_conversion: "Amarillo"
  crm_retencion: "Amarillo"
madurez_tecnica:
  stack_arquitectura: "Amarillo"
  ux_usabilidad: "Amarillo"
  calidad_seguridad: "Amarillo"
  rendimiento_escalabilidad: "Amarillo"
tags: ["MoneyLive", "revelacion", "perfil"]
---

# Diagnóstico de Revelación: MoneyLive

## 1. Resumen Ejecutivo y Línea Base Empírica

MoneyLive se encuentra en estado **greenfield absoluto** con propuesta de valor clara (`Verde`) pero sin activos operativos, código, infraestructura ni datos históricos de producción, bajo un presupuesto estricto de **$0.00 USD** para infraestructura y pauta en el MVP.

- **Estado del repositorio (`<workspace>`)**: `[Seguro]` Inexistencia de los 18 probes estándar de proyecto y ausencia de `.tete360-init.json`; no hay código fuente, suites de prueba, CI/CD ni proveedor cloud fijado.
- **Memoria institucional (`<vault>`)**: `[Seguro]` No existen artefactos previos del proyecto en `<vault>/GeboArt.Dev/Proyectos/MoneyLive/`.
- **Hallazgo Bucle Etapa 7 → 1**: `[Seguro]` En `<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md` se identifica la hipótesis validada **`HV-FE-001` (2026-11-18)**, vinculante desde diseño frontend hasta Doble QA: uso de primitivas web Baseline nativas (`<dialog>`, Popover API, Subgrid, View Transitions), metas `INP < 150ms` y `LCP < 2.5s`, y verificación con `npx modern-web-guidance@latest search` y `legacy-scan`.
- **Línea base empírica**: `[Seguro]` Inexistente. Toda meta cuantitativa declarada en este documento tiene estatus de hipótesis inicial hasta acumular `n >= 30` registros/observaciones durante al menos `7 días` continuos.
- **Resolución de contradicciones entre diagnósticos**:
  - **Roles familiares (Fase 5)**: `[Seguro]` Se priorizan estrictamente los **2 roles del brief del usuario** (`Administrador familiar` y `Miembro`), descartando para diseño base los 4 roles extendidos sugeridos en el borrador técnico inicial. Cualquier rol adicional requerirá justificación de negocio futura y aprobación Nivel 3.
  - **Uso de Rust**: `[Seguro]` **NO** se incluye en el MVP. El stack base se mantiene en Go + React/TypeScript/Tailwind + PostgreSQL; Rust solo podrá reevaluarse si profiling en producción evidencia un cuello de botella CPU-bound sostenido.
  - **Perímetro vs. autorización**: `[Seguro]` Cloudflare Zero Trust opera únicamente como capa perimetral adicional (paneles administrativos/staging). La autenticación de usuarios finales y la autorización (RBAC + aislamiento multi-tenant/RLS) residen siempre en el backend Go.

## 2. Auditoría Comercial (4 Ejes)

Síntesis consolidada de `strategy-consultant` y `account-lead`.

### 2.1 Propuesta de Valor (`Verde`)
- **UVP consolidada**: `[Seguro]` *"MoneyLive es la plataforma financiera personal que te da control real y consistente sobre tu dinero en minutos, con privacidad total y sin entregar tus credenciales bancarias."*
- **Fortalezas**: `[Seguro]` Diferenciación nítida en simplicidad operativa, consistencia contable/financiera, privacidad por diseño (sin credenciales bancarias en MVP) y enfoque educativo.
- **Buyer persona inicial**: `[Probable]` Persona adulta digitalmente activa que gestiona sus finanzas personales en efectivo/cuentas bancarias locales, desconfía de conectar credenciales bancarias a apps de terceros y abandona herramientas complejas o saturadas de funciones antes de la primera semana.
- **Riesgo crítico de posicionamiento**: `[Seguro]` Exponer los 13 objetivos funcionales del roadmap simultáneamente en la interfaz o landing contradice la promesa central de "menos complejidad visible".

### 2.2 Canales y Performance (`Rojo`)
- **Presupuesto y estado de pauta**: `[Seguro]` `$0.00 USD` asignados a pauta pagada; sin `plataformas_acordadas`, sin CAC objetivo definido y sin tracking de conversión publicitaria.
- **Dictamen de medios**: `[Seguro]` **NO-GO** para campañas pagadas en el MVP. La adquisición inicial queda restringida a canales orgánicos/comunidad/referidos directos una vez exista producto desplegado.

### 2.3 Embudos de Conversión (`Amarillo`)
- **Fricción de entrada**: `[Probable]` Eliminar la conexión bancaria reduce el miedo inicial y mejora la confianza, pero traslada la fricción a la carga manual de saldos y movimientos.
- **Meta de activación MVP**: `[Probable]` El onboarding y registro de la primera cuenta + primer movimiento deben completarse en **`<= 3 minutos`** con mínima carga cognitiva.

### 2.4 CRM y Retención (`Amarillo`)
- **Brecha actual**: `[Seguro]` Los presupuestos y alertas multicanal están programados para Fase 3.
- **Mitigación mínima en MVP**: `[Probable]` Incluir un resumen financiero semanal/mensual mínimo dentro de la aplicación (sin dependencias pagadas de email/SMS/push externo) para sostener el hábito de revisión.

### 2.5 Recorte Estricto de Alcance: MVP vs. Fases 3–6
Para neutralizar el alto riesgo de *scope creep* detectado en Fases 2, 3 (OCR a costo `$0`) y 5 (multiusuario/RBAC):

| En Alcance — MVP (Fase 1) | Fuera de Alcance — Fases Posteriores |
| :--- | :--- |
| Autenticación propia y aislamiento estricto por usuario | Conexión bancaria abierta / agregadores financieros |
| Cuentas manuales (activos/pasivos básicos) | OCR de comprobantes (Fase 3, asíncrono con revisión humana) |
| Registro de ingresos, gastos y transferencias internas | Gestión familiar / espacio compartido con 2 roles: `Administrador familiar` y `Miembro` (Fase 5) |
| Categorías deterministas básicas + reglas del usuario | Proyecciones complejas / IA generativa o predictiva (Fase 4) |
| Dashboard web responsive: Liquidez vs. Patrimonio Neto y resumen neto | Alertas multicanal y motor avanzado de presupuestos (Fase 3) |
| Exportación CSV segura (sin injection) | Microservicios o componentes en Rust |

## 3. Auditoría Técnica e Infraestructura (4 Ejes)

Síntesis consolidada de `architect` y `data-analyst`.

### 3.1 Stack y Arquitectura (`Amarillo`)
- **Stack objetivo**: `[Seguro]` Backend en **Go** (binario estático, concurrencia nativa y librería decimal exacta `shopspring/decimal`), frontend en **React + TypeScript + Tailwind CSS**, y base de datos **PostgreSQL**.
- **Descarte de Rust en MVP**: `[Seguro]` Los cuellos de botella previstos son I/O-bound (persistencia relacional, APIs) y eventualmente OCR externo; Go satisface rendimiento, mantenibilidad y despliegue en tier gratuito con margen amplio. *Trigger futuro para Rust*: profiling sostenido en producción que demuestre un hotspot CPU-bound imposible de mitigar en Go/SQL.
- **Integridad financiera (cero float)**: `[Seguro]` Queda prohibido el uso de `float` IEEE-754 en cualquier capa (DB, Go, JSON, TS). Los montos deben almacenarse en `NUMERIC(19,4)` o `BIGINT` en unidades mínimas junto con código de moneda ISO 4217 explícito, y serializarse como `string` en contratos JSON.
- **Modelo contable**: `[Probable]` Adoptar un libro de movimientos con semántica de doble entrada minimalista (o transferencias enlazadas por par atómico) evita inconsistencias de saldo frente a un esquema CRUD ingenuo. Las migraciones de esquema serán estrictamente aditivas y los eventos críticos usarán auditoría *append-only*.
- **Motor determinista de categorización**: `[Seguro]` Precedencia estricta: `user_custom` > `rule_merchant` > `history` (`n >= 3` y consenso `>= 80%`) > `rule_keyword` > `uncategorized`.
- **Compuerta de entrada para IA (Fase 4+)**: `[Seguro]` Solo se habilita evaluar IA si se cumplen simultáneamente: `>= 1,000` transacciones/mes, techo determinista alcanzado (`< 80%` cobertura o `> 15%` override manual), mejora offline `>= +10 pp` (`p < 0.05`), y aprobación explícita Nivel 3 en privacidad y costo.
- **OCR (Fase 3)**: `[Seguro]` Ejecución estrictamente asíncrona (`202 Accepted` con estado de trabajo), con deduplicación y confirmación humana obligatoria (`0.00%` OCR auto-confirmado).

### 3.2 UX y Usabilidad (`Amarillo`)
- **Cumplimiento `HV-FE-001`**: `[Seguro]` La interfaz web debe construirse sobre primitivas nativas Baseline (`<dialog>`, Popover API, Subgrid, View Transitions), evitando librerías pesadas redundantes.
- **PWA y caché segura**: `[Seguro]` En caso de habilitar capacidades PWA, solo debe cachearse el shell estático de la aplicación; los datos financieros sensibles no deben persistir en caché compartida y deben purgarse completamente al cerrar sesión (`logout`).
- **Distinción semántica obligatoria en UI**: `[Seguro]` Separar visualmente **Liquidez (Saldo Disponible)** de **Patrimonio Neto (Activos − Pasivos)**; etiquetar claramente `Histórico Real`, `Supuestos Explícitos` y `Estimado Derivado` en futuras vistas de proyección; excluir meses parciales y excluir `TRANSFER_INTERNAL` de ingresos, gastos y presupuestos.

### 3.3 Calidad, Seguridad y Telemetría Privacy-First (`Amarillo`)
- **Aislamiento y autorización**: `[Seguro]` En MVP, aislamiento estricto por `user_id` desde backend Go + defensa en profundidad en PostgreSQL (RLS). En Fase 5, RBAC familiar limitado a los **2 roles acordados**: `Administrador familiar` y `Miembro`, siempre validado en backend Go.
- **Cloudflare Zero Trust**: `[Seguro]` Uso exclusivo como perímetro de seguridad adicional (entornos admin/staging/operaciones internas), sin reemplazar la autenticación propia ni la autorización de negocio en Go.
- **Telemetría dual privacy-first**: `[Seguro]` Prohibidos los trackers publicitarios (Meta Pixel, GA4, CAPI) dentro de la aplicación autenticada. Se implementa allowlist anónima *first-party* validada en CI, política CSP `connect-src 'self'`, cero importes/saldos/comercios/PII en logs o APM, y regla de k-anonimato (`k >= 10`) para analítica agregada.
- **Metas técnicas MVP (hipótesis iniciales)**:
  - `0.00%` error por redondeo/float IEEE-754.
  - `100%` timestamps en UTC con zona horaria IANA asociada.
  - `0.00%` registros monetarios sin código ISO 4217.
  - `0.00%` transacciones OCR auto-confirmadas (cuando aplique en Fase 3).
  - Exportación CSV protegida contra *formula/CSV injection*.

### 3.4 Rendimiento y Escalabilidad (`Amarillo`)
- **Infraestructura `$0.00 USD`**: `[Probable]` Los tiers gratuitos presentan riesgo de *cold starts* y límites de conexión/almacenamiento; se requiere fijar proveedor y estrategia de keep-alive o tolerancia UX en Etapa S (`ADR-Hibrido`).
- **Objetivos operativos (hipótesis hasta línea base real)**:
  - Lectura API `p95 <= 300ms`.
  - Escritura / exportación CSV `p95 <= 1,000ms`.
  - Procesamiento OCR asíncrono `<= 10s` (Fase 3).
  - Tasa de errores `5xx < 0.5%` y disponibilidad `>= 99.5%`.
  - Web Vitals (`HV-FE-001`): `INP < 150ms` y `LCP < 2.5s`.

## 4. Diagnóstico por Semáforo y Cuellos de Botella

### Matriz 4×4 de Madurez

| Dimensión Comercial | Estado | Dimensión Técnica | Estado |
| :--- | :---: | :--- | :---: |
| Propuesta de Valor | 🟢 Verde | Stack y Arquitectura | 🟡 Amarillo |
| Canales y Performance | 🔴 Rojo | UX y Usabilidad | 🟡 Amarillo |
| Embudos de Conversión | 🟡 Amarillo | Calidad y Seguridad | 🟡 Amarillo |
| CRM y Retención | 🟡 Amarillo | Rendimiento y Escalabilidad | 🟡 Amarillo |

### Top Cuellos de Botella

| ID | Dominio | Cuello de Botella / Riesgo | Severidad | Mitigación Definida |
| :--- | :--- | :--- | :---: | :--- |
| CB-01 | Alcance | *Scope creep* por Fases 2, 3 (OCR `$0`) y 5 (familia/RBAC) intentando colarse al MVP | Crítica | Recorte estricto MVP; familia (2 roles) y OCR diferidos con compuerta explícita |
| CB-02 | Técnico | Corrupción contable por `float` IEEE-754 o transferencias inflando ingresos/gastos | Crítica | `NUMERIC(19,4)`/`BIGINT` + JSON string + `ISO 4217` + exclusión de `TRANSFER_INTERNAL` |
| CB-03 | Analítico | Riesgos `RA-01` a `RA-09` (multimoneda sin FX, meses parciales/DST, duplicados OCR, outliers, redondeo, CSV injection, reclasificación retroactiva, *early stopping bias*) | Alta | Reglas deterministas en Etapa S, UTC+IANA, exclusión de mes parcial, sanitización CSV y `n >= 30` / `>= 7d` |
| CB-04 | Técnico | Greenfield sin CI/CD, sin proveedor free-tier fijado y riesgo de *cold starts* | Alta | Definición formal de proveedor, migraciones aditivas y tests de allowlist en Etapa S |
| CB-05 | Comercial | `$0.00 USD` en pauta y ausencia de línea base de adquisición/onboarding | Media | Mantener pauta en NO-GO; priorizar onboarding `<= 3 min` y validación orgánica inicial |
| CB-06 | Seguridad | Fuga de PII financiera por trackers, caché PWA o autorización delegada solo al borde | Alta | Telemetría *first-party* sin ad trackers, CSP `'self'`, purga al logout y RLS+RBAC en backend Go |

## 5. Recomendación Formal de Plan y Próximos Pasos

- **Clasificación de catálogo**: `[Seguro]` `Desarrollo de Software / Solución a Medida (GeboArt.Dev)` ejecutado bajo **`plan_recomendado: "Hibrido-360"`** (foco primario en ingeniería core y UX con disciplina de producto, privacidad y telemetría dual; pauta en NO-GO).
- **Presupuesto MVP aprobado (marco actual)**: `[Seguro]` **$0.00 USD** en infraestructura cloud y **$0.00 USD** en pauta digital.
- **Compuertas de Gobernanza Nivel 3 (requieren confirmación explícita de la CEO)**:
  1. Inicio de escritura de código en `<workspace>`.
  2. Selección definitiva de proveedores cloud / despliegue en producción.
  3. Cualquier mutación destructiva de datos o esquema.
  4. Cualquier gasto `> $0.00 USD` (incluyendo OCR de pago, dominios o pauta).

### Preguntas Abiertas Consolidadas (para resolver en Etapas E y S)
1. **Moneda base y multimoneda MVP**: `[Probable]` ¿El MVP operará con una sola moneda por cuenta/usuario (con campo ISO 4217 obligatorio) o exigirá conversión FX manual/referencial desde Día 1 (`RA-01`)?
2. **Proveedor free-tier objetivo**: ¿Qué combinación de hosting/PostgreSQL `$0.00 USD` prefiere la CEO para fijar límites de *cold start*, almacenamiento y backups en el `ADR-Hibrido`?
3. **Política de respaldo y retención**: ¿Cuál es la ventana esperada de retención de auditoría *append-only* y exportación de datos para el usuario final?
4. **Canal orgánico inicial**: ¿Cuál será el primer grupo piloto (`n >= 30` usuarios o eventos mínimos durante `>= 7` días) para establecer la línea base empírica post-MVP?
5. **Validación futura de Fase 5**: Confirmar que el modelo de 2 roles (`Administrador familiar` y `Miembro`) cubre el caso familiar sin requerir roles de solo lectura ni invitados temporales.

### Handoff a Etapa E — Estructura
- **Siguiente artefacto obligatorio**: `[[Estructura/Narrativa-y-UX]]`.
- **Mandato para Etapa E**: Traducir la UVP validada en una arquitectura de información minimalista (onboarding `<= 3 min`), flujos UX mobile-first bajo primitivas Baseline de **`HV-FE-001`**, y pantallas MVP estrictamente acotadas al recorte aprobado en la Sección 2.5.

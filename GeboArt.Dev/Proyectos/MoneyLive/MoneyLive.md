---
tipo: indice-proyecto
proyecto: "MoneyLive"
estado: "esperando_aprobacion_ceo"
etapa_actual: "Planificacion"
bloqueo_activo: "BLK-RESPIRA-MoneyLive-20261219"
fecha_actualizacion: "2026-12-19"
plan_recomendado: "Hibrido-360"
tags: ["MoneyLive", "indice", "respira"]
---

# MoneyLive — Índice Maestro del Proyecto

## Resumen del Proyecto

- **Naturaleza**: `[Seguro]` Plataforma web de finanzas personales orientada a claridad matemática, consistencia contable, privacidad verificable (sin pedir nunca contraseñas bancarias ni cargar rastreadores publicitarios en la app autenticada) y mínima complejidad visible.
- **Clasificación**: `[Seguro]` `Desarrollo de Software / Solución a Medida (GeboArt.Dev)` bajo `plan_recomendado: "Hibrido-360"`.
- **Estado del repositorio (`<workspace>`)**: `[Seguro]` Greenfield absoluto (sin código, sin CI/CD, sin `.tete360-init.json` ni artefactos previos). Primera tarea al aprobar Fase 2: crear `.tete360-init.json` y blindar `.gitignore`.
- **Presupuesto MVP**: `[Seguro]` **$0.00 USD/mes** en infraestructura (sin tarjeta) y **$0.00 USD** en pauta digital (pauta/CAPI/GA4/CRM en NO-GO dentro de la app autenticada).
- **Stack objetivo**: `[Seguro]` Go (`shopspring/decimal`) + React + TypeScript + Tailwind CSS (CSS-first `@theme`) + PostgreSQL (`NUMERIC(19,4)`, `FORCE RLS` + `SET LOCAL`). Rust descartado en MVP.
- **Aprendizaje institucional vinculado**: `[Seguro]` `HV-FE-001` en `<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md` (primitivas web Baseline nativas, `INP < 150ms`, `LCP < 2.5s`, `legacy-scan`).

## Estado de Etapas — Metodología RESPIRA®

| Etapa | Nombre | Estado | Artefacto Principal | Fecha |
| :---: | :--- | :---: | :--- | :---: |
| **R** | Revelación | Completada | [[Perfil-Cliente]] | 2026-12-19 |
| **E** | Estructura | Completada | [[Estructura/Narrativa-y-UX]] | 2026-12-19 |
| **S** | Sistema | Completada (ADR propuesto) | [[Sistema/ADR-Hibrido]] | 2026-12-19 |
| **P** | Planificación | Esperando aprobación CEO (`BLK-RESPIRA-MoneyLive-20261219`) | [[Planificacion/Backlog-y-Presupuesto]] / [[Pendientes]] | 2026-12-19 |
| **I** | Implementación | Pendiente | `Implementacion/Certificado-Doble-QA` *(por crear)* | — |
| **R** | Resultados | Pendiente | `Resultados/Reporte-Telemetria-Dual` *(por crear)* | — |
| **A** | Alineación | Pendiente | `Aprendizajes/Hipotesis-Validadas` *(actualización futura)* | — |

## Decisiones Consolidadas y Gobernanza Nivel 3

### Decisiones Registradas
| ID | Fecha | Resumen de Decisión | Estado | Artefactos Actualizados |
| :---: | :---: | :--- | :---: | :--- |
| **D-01** | 2026-12-19 | `[Seguro]` Moneda base **`DOP`** (`RD$`, ISO 4217, escala 2) y secundaria **`USD`** (`US$`, escala 2); `RA-01` (subtotales nativos separados + conversión consolidada opcional únicamente con tasa explícita `DOP <-> USD` en `fx_rates`, sin APIs FX pagas). `[Probable]` País piloto **República Dominicana** (`America/Santo_Domingo`, `UTC-4` sin DST). Referencia fiscal futura OCR Fase 3: **ITBIS (18%)** y **NCF / e-CF** `[Probable]` (a validar antes de Fase 3). | Registrada | [[Specs/Spec - mvp-gestion-financiera]], [[Sistema/ADR-Hibrido]], [[Planificacion/Backlog-y-Presupuesto]], [[Pendientes]] |
| **D-02** | 2026-12-19 | `[Seguro]` Catálogo piloto recibido (`43` filas brutas) y depurado de PII/ruido PDF en 2 capas: **Capa 1 (`system` — semilla RD sin PII: `28` gastos + `4` ingresos + `4` neutras/contextuales)** y **Capa 2 (`user_custom` — perfil privado vía UI/CSV, nunca en Git: `5` categorías + tokens de vehículos propios)**. `[Probable]` Pendiente confirmar colisiones/ajustes (`Inversion`/`Inversión` + `FACEBK`, `Innovacentro`, `Smartcraft`/`Smartcraft LP`, reglas `TRANSFER_INTERNAL`/`Ahorros`, keywords faltantes, tasa DGII `0.15%`/`0.20%`, semilla `11` vs. ampliado) y ubicación de **Exportación CSV (`HU-20`)** (Fase 2 vs. Fase 3). | Parcial (Borrador auditado) | [[Datos/Catalogo-Categorias-y-Reglas-Piloto]], [[Specs/Spec - mvp-gestion-financiera]], [[Planificacion/Backlog-y-Presupuesto]], [[Pendientes]] |
| **D-03** | 2026-12-19 | `[Seguro]` Política híbrida de retención y custodia (`Q2`): **OCR Fase 3** `confirmed` permanente (hasta borrado por usuario; compresión **WebP `<= 200 KB`, máx. `1200 px`, strip EXIF/GPS**, alerta cuota `80%`; `[Probable]` `~5,000` en Supabase Free `1 GB` / `~50,000` en Cloudflare R2 `10 GB`) y `discarded`/`failed` TTL **`24 h`**; **`audit_events`** permanente en PG activo (`[Probable]` `~10 MB/año` ≈ `1%` Neon Free `1 GB`) con gatillo archivado frío cifrado (`JSONL.zst`) al superar **`200 MB` (`20%`)**; **backups `pg_dump`** **`30 d` rotativos** en GitHub Actions Artifacts con **cifrado asimétrico `age`** (llave pública en GitHub Secrets; llave privada offline bajo custodia exclusiva del dueño — generación pendiente al iniciar Fase 2/6). | Registrada | [[Specs/Spec - mvp-gestion-financiera]], [[Sistema/ADR-Hibrido]], [[Planificacion/Backlog-y-Presupuesto]], [[Pendientes]] |
| **D-04** | 2026-12-19 | `[Seguro]` Visibilidad en el **MVP (Fase 2)** (`Q6`): los módulos futuros (**`OCR / Escanear factura`**, **`Familia`**, **`Presupuestos avanzados`**, **`Analítica/Proyecciones`** y **`Metas de ahorro`**) permanecen **ocultos** de la navegación principal y del Quick Add mediante *feature flags* server-driven (`false` por defecto: `ocr_enabled`, `family_enabled`, `budgets_enabled`, `analytics_enabled`, `goals_enabled`), **sin** badges ni enlaces `"Próximamente"`, priorizando la simplicidad visual máxima. | Registrada | [[Specs/Spec - mvp-gestion-financiera]], [[Estructura/Narrativa-y-UX]], [[Sistema/ADR-Hibrido]], [[Planificacion/Backlog-y-Presupuesto]], [[Pendientes]] |

### Numeración Canónica de 6 Fases (Armonizada en Etapa P)
- `[Seguro]` **Fase 1** = Arquitectura y diseño (Etapas R/E/S/P, completada en Obsidian) | **Fase 2** = MVP funcional (`HU-01` a `HU-15` + `.tete360-init.json`/`.gitignore`) | **Fase 3** = Automatización (OCR `202`, reglas avanzadas, presupuestos/alertas) | **Fase 4** = Inteligencia financiera (analítica `Chart.js v4`, proyecciones `>= 3` meses cerrados y **`savings_goals` / `HU-19`**) | **Fase 5** = Finanzas familiares (exactamente 2 roles: `Administrador familiar` y `Miembro`) | **Fase 6** = Calidad y despliegue (`HV-FE-001` `legacy-scan`, WCAG 2.2 AA, backups probados, CI/CD 11 etapas).

### Decisiones Operativas Resueltas en Etapa R
1. **Recorte estricto del MVP**: `[Seguro]` Auth/aislamiento propio, cuentas manuales, ingresos/gastos/transferencias, categorías deterministas básicas, dashboard/resumen neto (Liquidez vs. Patrimonio Neto) y web responsive. Quedan fuera: conexión bancaria, OCR (Fase 3), metas `savings_goals` (Fase 4), familia (Fase 5), proyecciones complejas/IA (Fase 4) y alertas multicanal (Fase 3).
2. **Roles familiares (Fase 5)**: `[Seguro]` Se fijan únicamente los **2 roles del brief del usuario** (`Administrador familiar` y `Miembro`), descartando roles extra para el diseño base.
3. **Rust fuera del MVP**: `[Seguro]` Go cubre los requisitos I/O-bound y decimales exactos; Rust solo se reevaluaría ante hotspot CPU-bound sostenido con profiling.
4. **Cloudflare Zero Trust**: `[Seguro]` Perímetro adicional (admin/staging); la autenticación de usuario final y autorización RBAC/RLS residen siempre en backend Go.
5. **Privacidad y telemetría**: `[Seguro]` Cero trackers publicitarios en la app autenticada; allowlist anónima *first-party*, CSP `connect-src 'self'`, cero PII/importes en logs y k-anonimato (`k >= 10`).

### Decisiones Operativas Resueltas en Etapa E
6. **UVP refinada sin claims absolutos**: `[Seguro]` Se reemplaza *"privacidad total"* por mecanismos verificables (sin pedir nunca contraseñas bancarias, revisión humana antes de guardar y elección explícita de cuentas compartidas).
7. **Territorio visual y única tabla canónica `--ml-*`**: `[Seguro]` *"Arquitectura de Calma Contable"* armonizada con los tokens claro/oscuro de `ux-designer` (`#0F766E` / `#2DD4BF`, `tabular-nums lining-nums`, WCAG 2.2 AA `>= 4.5:1` texto / `>= 3:1` UI-foco) alineada a `HV-FE-001`.
8. **Big Idea y Modo Discreto (CLS 0)**: `[Seguro]` *"Tu dinero, en silencio visual."* / *"Menos complejidad visible, más control financiero real."* con botón `aria-pressed` que enmascara saldos con `•••••` ancho estable (`CLS = 0`).
9. **Arquitectura mobile-first y PWA**: `[Seguro]` 7 secciones exactas (`Inicio`, `Movimientos`, `Cuentas`, `Presupuestos`, `Analítica`, `Familia`, `Configuración`), bottom bar móvil 5 posiciones (`[Inicio][Mov.][+][Cuentas][Más]`), sidebar desktop `248px`/`72px`, OCR 10 pasos (Fase 3, 0% auto-confirmación) y PWA *shell-only* con `PURGE_PRIVATE_CACHES` al logout / HTTP 401.

### Decisiones Arquitectónicas Propuestas en Etapa S (`[[Sistema/ADR-Hibrido]]`)
10. **Monolito Modular Go + Ledger de Doble Entrada Minimalista**: `[Seguro]` `NUMERIC(19,4)` + `shopspring/decimal` + JSON `string` + `ISO 4217`, redondeo `HALF_EVEN` interno / `HALF_UP` presentación + *largest remainder*, `Idempotency-Key`, reversos inmutables, `SUM(amount) = 0` por `(tx, currency)` y `FORCE RLS` con `SET LOCAL` (compatible con PgBouncer).
11. **Resolución de 4 preguntas UX**: `[Seguro]` Multimoneda por subtotales nativos + FX manual opcional (`RA-01`); `Chart.js v4` *tree-shaken* (`~55–60 KB` gz) bajo `React.lazy` para Fase 4 (vs. Recharts `~120–125 KB` gz); feature flags server-driven (`ocr/family/budgets/goals/analytics` ocultos en MVP); PDF multipágina OCR pospuesto (JPG/PNG/WebP `<= 5 MB` en Fase 3).
12. **Infraestructura `$0` verificada (2026) + CI/CD 11 etapas**: `[Seguro]` Opción sin tarjeta: **Cloudflare Pages** + **Render Free** (Go) + **Neon Free** (PG) + **Cloudflare Zero Trust Free** (`<= 50` usuarios admin/staging) + **GitHub Actions Free** (`pg_dump` cifrado diario). Ningún plan gratuito es permanentemente garantizado; `R2` y `Cloud Run` requieren tarjeta (Nivel 3). Cero CAPI/GA4/CRM en app autenticada MVP.

### Consolidación y Compuerta Nivel 3 en Etapa P (`BLK-RESPIRA-MoneyLive-20261219`)
13. **Armonización `savings_goals` (Ola 4A)**: `[Seguro]` Entrega funcional al usuario fijada en **Fase 4 (Inteligencia financiera)** conforme al brief; su DDL puede desplegarse bajo *expand* detrás de `feature_flags` (`goals_enabled=false`) sin exposición prematura.
14. **Compuerta síncrona activa**: `[Seguro]` Pipeline detenido en **Etapa P** esperando `"APROBADO"` explícito en chat o `- [x]` en [[Pendientes]] sobre los 8 puntos de Gobernanza Nivel 3 (ADR, Spec/Q1–Q8, escritura en `<workspace>` + `OP-00`, stack `$0`, proveedor email, retención, 6 fases/`savings_goals` y presupuesto `$0`/prod).

### Compuertas de Gobernanza Nivel 3 (Requieren Aprobación Explícita de la CEO)
- Escritura de código en `<workspace>` (iniciando por `.tete360-init.json` y `.gitignore`).
- Aprobación formal del ADR (`estado_adr: "propuesto"` → `"aprobado"`).
- Selección definitiva de proveedores cloud, correo transaccional y despliegue en producción (incluyendo cualquier alta con tarjeta como Cloud Run / R2).
- Mutaciones destructivas sobre datos o esquemas.
- Cualquier gasto `> $0.00 USD` (pauta, dominios, OCR/APIs/IA de pago, correo transaccional o infraestructura).
- Activación de IA para categorización o proyecciones (sujeta además a compuerta técnica `>= 1,000` tx/mes y mejora `>= +10 pp`).

## Enlaces Activos
- [[Perfil-Cliente]] — Diagnóstico consolidado 360° de Etapa R (Revelación).
- [[Estructura/Narrativa-y-UX]] — Narrativa, Big Idea, arquitectura mobile-first, wireframes y tabla canónica `--ml-*` de Etapa E (Estructura).
- [[Sistema/ADR-Hibrido]] — ADR Híbrido: arquitectura, ledger ACID, RLS, contratos `/api/v1`, hosting gratuito 2026, CI/CD 11 etapas y política privacy-first de Etapa S (Sistema).
- [[Specs/Spec - mvp-gestion-financiera]] — Especificación funcional MVP: historias `HU-01` a `HU-22`, criterios Gherkin `CA-01` a `CA-15`, MoSCoW y preguntas abiertas Q1–Q8.
- [[Datos/Catalogo-Categorias-y-Reglas-Piloto]] — Catálogo piloto auditado sin PII (`D-02`): Capa 1 `system` RD vs. Capa 2 `user_custom`, normalización y auditoría de colisiones/reglas neutras.
- [[Planificacion/Backlog-y-Presupuesto]] — Backlog consolidado (6 fases), cronograma basado en evidencia, riesgos R-01 a R-08, presupuesto `$0.00 USD/mes` y checklist Nivel 3 de Etapa P (Planificación).
- [[Pendientes]] — Registro síncrono de la compuerta de Gobernanza Nivel 3 `BLK-RESPIRA-MoneyLive-20261219`.

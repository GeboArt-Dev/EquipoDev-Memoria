---
tipo: pendientes
proyecto: "juegocontrol.com"
cliente: "juegocontrol.com"
ambito: "proyecto"
estado: vigente
fecha: 2026-12-14
tags: [juegocontrol-com, pendientes, backlog, respira, multi-juego, gobernanza-n3]
---

# Pendientes y Backlog: juegocontrol.com

> **Custodio de Planificación:** `operations-director` (AI COO) / Account Lead / Product Owner  
> **Proyecto:** `juegocontrol.com` (JuegoControl)  
> **Metodología:** TÊTE 360 / RESPIRA®  

---

## 1. Compuertas de Gobernanza y Estado Actual

- **Etapa Activa:** `I — Implementación & Doble QA` completada en entorno local (`$0.00 USD` — Certificado **APROBADO**) · `R — Resultados` en estado `preparado_pre_lanzamiento`.
- **Estado de Memoria:** `[Consolidada, Implementada Localmente y Certificada por Doble QA + Code Review]`
- **Presupuesto Activo Autorizado y Consumido (Ingeniería Local / Pruebas):** `$0.00 USD`.

### Compuertas Nivel 3 Pendientes de Firma del Dueño / CEO (Estrictamente Bloqueantes)

- [ ] ⏸️ **Compuerta Nivel 3 [`BLK-RESPIRA-juegocontrol-20261214-GIT`]** (2026-12-14) | Etapa: **IMPLEMENTACIÓN / ENTREGA** | Cuenta: **juegocontrol.com**  
  - **Acción retenida:** Autorización expresa para ejecutar `git commit` y `git push` de los cambios implementados y certificados por Doble QA + Code Review en `d:\GeboArt.Dev\juegocontrol.com`.
- [ ] ⏸️ **Compuerta Nivel 3 [`BLK-RESPIRA-juegocontrol-20261214-PROD`]** (2026-12-14) | Etapa: **SISTEMA / PRODUCCIÓN** | Cuenta: **juegocontrol.com**  
  - **Acción retenida:** Autorización para despliegue a producción, ejecución del corte a **PostgreSQL + Alembic** (con migración de cookie `HttpOnly` + CSRF bajo HTTPS) y provisión externa de secretos reales (`JWT_SECRET_KEY`, `ADMIN_BOOTSTRAP_EMAIL`/`ADMIN_BOOTSTRAP_PASSWORD`, `CORS_ORIGINS`, credenciales **PayPal Live**, secretos CAPI/CRM).
- [ ] ⏸️ **Compuerta Nivel 3 [`BLK-RESPIRA-juegocontrol-20261214-PAUTA`]** (2026-12-14) | Etapa: **PLANIFICACIÓN / RESULTADOS** | Cuenta: **juegocontrol.com**  
  - **Acción retenida:** Asignación de presupuesto publicitario real (`> $0.00 USD`), activación de tracking server-side CAPI (`FEATURE_CAPI_ENABLED=true`) y webhooks CRM (`FEATURE_CRM_SYNC_ENABLED=true`), y ejecución post-lanzamiento de las Etapas **R (Resultados en producción)** y **A (Alineación)**.

---

## 2. Tareas Completadas

- [x] **Rectificación de Identidad de Marca:** Corrección formal del error histórico de transcripción 'checkin.com.do' hacia **`juegocontrol.com`** (`DEC-20261104-01`).
- [x] **Consolidación de Memoria de Cuenta en Obsidian:** Creación de [[juegocontrol.com|juegocontrol.com.md]], [[GeboArt.Dev/Proyectos/juegocontrol.com/Perfil-Cliente|Perfil-Cliente.md]], [[Historial-Decisiones|Historial-Decisiones.md]], [[Indice|Indice.md]] y [[GeboArt.Dev/Proyectos/juegocontrol.com/Pendientes|Pendientes.md]].
- [x] **Auditoría Técnica y Comercial Base:** Identificación de activos del repositorio local `d:/GeboArt.Dev/juegocontrol.com` (React 19 + TypeScript + Vite + Tailwind CSS / FastAPI + SQLite WAL + NumPy).
- [x] **Formalización de Estrategia Multi-Juego (Roadmap 15+ Loterías):** Registro de `DEC-20261104-04` estableciendo a Power Lotto (Loteka 6+2) como Flagship MVP dentro de un agregador multi-lotería para RD y la diáspora hispana.
- [x] **Etapa R y E — Diagnóstico 360, Spec, UX y Copy del Trinomio:** Formalización de [[GeboArt.Dev/Proyectos/juegocontrol.com/Perfil-Cliente|Perfil-Cliente.md]], [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]], [[UX/UX - Plataforma Integral Admin Seguridad Cliente]], [[Estructura/Narrativa-y-UX]] y [[Estructura/Copy-Seguridad-y-Confianza]].
- [x] **Etapa S — Arquitectura de Sistema e Integración Híbrida:** Formalización de [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]] y [[Sistema/ADR-Hibrido]].
- [x] **Etapa P — Planificación, Backlog `$0.00 USD` y Consenso (`D-1..D-5`):** Creación de [[Planificacion/Backlog-y-Presupuesto]] y confirmación por consenso en [[Decisiones/Acta de Consenso - plataforma-integral-admin-seguridad-cliente]].
- [x] **Etapa I Local (`$0.00 USD`) — Implementación, Doble QA y Code Review (Vuelta 2):**
  - `qa-engineer`: **APROBADO** (`16/16 HUs OK`; `231 passed` en `pytest`; `22 test suites passed` en `npm test`; `npm run build` `2227 modules transformed`, `✓ built in 10.74s`). Ver [[QA/QA - Plataforma Integral Admin Seguridad Cliente]].
  - `qa-director`: **APROBADO** (`9.52 / 10.0`, Brand Safety Score `94 / 100`, 0 infracciones `DEC-20261104-01/02/03/05`, `2+` variantes A/B). Ver [[Implementacion/QA-Brand-Safety-Copy-Publico]].
  - `code-reviewer`: **APROBADO** (`0` hallazgos bloqueantes; seguimiento menor no bloqueante en `quotas.py`). Certificado consolidado en [[Implementacion/Certificado-Doble-QA]].
- [x] **Etapa R (Pre-Lanzamiento) y Cierre `--total`:** Creación de [[Resultados/Reporte-Telemetria-Dual]] (`preparado_pre_lanzamiento`) e [[Informe - Ejecucion Total - plataforma-integral-admin-seguridad-cliente]].

---

## 3. Insumos Externos Requeridos del Dueño (Previos a Producción / Pauta)

- [ ] **Secretos de Seguridad y Entorno Productivo:** Provisión externa de `JWT_SECRET_KEY` (>= 32 caracteres aleatorios), `CORS_ORIGINS` (`https://juegocontrol.com`, `https://www.juegocontrol.com`) y lista `TRUSTED_PROXY_HOSTS`.
- [ ] **Credenciales Admin Iniciales (Entorno Prod):** Definir `ADMIN_BOOTSTRAP_EMAIL` institucional y provisión segura de `ADMIN_BOOTSTRAP_PASSWORD` fuera del repositorio.
- [ ] **Credenciales PayPal Live y Acuerdos B2B:** Proveer `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID` en modo live y validar si existe acuerdo CPA/RevShare activo con consorcios autorizados.
- [ ] **Credenciales CAPI / CRM (Solo si se autoriza Pauta):** Pixel/Token Meta CAPI, Google Measurement ID y webhook/API keys de HubSpot / Klaviyo (mantener `FEATURE_CAPI_ENABLED=false` y `FEATURE_CRM_SYNC_ENABLED=false` mientras el presupuesto sea `$0.00`).
- [ ] **Confirmación Legal Final (Ley No. 172-13 y Ministerio de Hacienda):** Revisión jurídica final de textos de exención regulatoria, términos de baja definitiva ARCO y certificación publicitaria en RD antes de pauta paga en Meta/Google Ads.
- [ ] **Priorización Top 3 Juegos de Fase 2:** Confirmar los primeros 3 sorteos dominicanos tras Power Lotto para habilitar sus conectores oficiales en Fase 2.

---

## 4. Próximas Etapas Post-Compuerta Nivel 3

1. **Entrega en Repositorio (`BLK-RESPIRA-juegocontrol-20261214-GIT`):** Ejecutar `git commit` y `git push` tras autorización expresa del dueño.
2. **Etapa R — Resultados en Producción (`BLK-RESPIRA-juegocontrol-20261214-PROD` y `BLK-RESPIRA-juegocontrol-20261214-PAUTA`):** Medir latencia `p95`, tasa `5xx`, `Core Web Vitals`, conversión Auth Gate, MRR Analista Pro (`$3.99 USD/mes`), `CAC` y `ROAS` reales en [[Resultados/Reporte-Telemetria-Dual]].
3. **Etapa A — Alineación (Post-Resultados):** Capitalizar hipótesis empíricas validadas en `Aprendizajes/Hipotesis-Validadas.md`.

---

[[Inicio|Índice del Proyecto]] · [[juegocontrol.com|MOC juegocontrol.com]] · [[Planificacion/Backlog-y-Presupuesto|Planificación y Presupuesto]] · [[Implementacion/Certificado-Doble-QA|Certificado Doble QA]]

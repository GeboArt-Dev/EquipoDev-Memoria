---
tags:
  - juegocontrol-com
  - decision
  - consenso
  - ejecucion-total
  - respira
tipo: acta-consenso
proyecto: juegocontrol.com
marca: JuegoControl
fecha: 2026-12-14
estado: confirmado-consenso
---

# Acta de Consenso — Plataforma Integral: Sitio Seguro, Interfaz Cliente y Panel Administrativo

Proyecto: [[juegocontrol.com]] (`JuegoControl`)  
Referencias: [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]] · [[UX/UX - Plataforma Integral Admin Seguridad Cliente]] · [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]] · [[Sistema/ADR-Hibrido]] · [[Planificacion/Backlog-y-Presupuesto]]

---

## D-1: Estrategia de Persistencia y Migración de Base de Datos (SQLite No Destructivo vs PostgreSQL)

- **Contexto**: El arranque actual de `backend/app/database.py` (`_migrate_sqlite_schema_if_needed`) ejecuta sentencias `DROP TABLE IF EXISTS` que destruyen registros de usuarios (`user_tickets`, `user_budgets`, preferencias y suscripciones) ante cambios de esquema (`HU-SEG-04`). La arquitectura debe definir si se bloquea el desarrollo hasta migrar inmediatamente a PostgreSQL externo o se ejecuta migración SQLite no destructiva con hoja de ruta a PostgreSQL + Alembic.
- **Opciones evaluadas**:
  1. **Opción A (Elegida):** Migración SQLite no destructiva mediante inspección `PRAGMA table_info` + `ALTER TABLE ADD COLUMN` idempotente y `Base.metadata.create_all`, eliminando el 100% de `DROP TABLE` automáticos ahora, más hoja de ruta formal a PostgreSQL 16 + Alembic Async en Fase 2/corte productivo.
  2. **Opción B:** Exigir PostgreSQL + Alembic inmediatamente para entorno local, desarrollo y pruebas unitarias.
- **Posiciones por rol**:
  - `architect`: Opción A | Preserva compatibilidad total con la suite existente (`sqlite+aiosqlite`, 214+ tests), resuelve la pérdida de datos (`HU-SEG-04`) y deja modelos SQLAlchemy 2.0 listos para Alembic + PostgreSQL (`ADR 010`, `ADR-Hibrido`) | Riesgo: contención de escritura en SQLite bajo alta concurrencia multi-worker | Reversibilidad: Alta.
  - `product-owner`: Opción A | Desbloquea la entrega inmediata del Trinomio (`Spec`, `HU-SEG-04`) con 0% pérdida de datos y cero dependencias de infraestructura externa a costo `$0.00` | Riesgo: requiere corte controlado antes de activar 15+ conectores en vivo | Reversibilidad: Alta.
  - `strategy-consultant`: Opción A | Mantiene velocidad de entrega del MVP Flagship Power Lotto sin frenar por infraestructura paga (`Perfil-Cliente.md`), reservando PostgreSQL para el despliegue productivo multi-juego | Riesgo: postergar pruebas de carga multi-nodo al corte productivo | Reversibilidad: Alta.
- **Propuesta del orquestador** (`operations-director`):
  ### Propuesta de Decisión (`D-1`) — `operations-director`
  - **Opción elegida**: Opción A — Migración SQLite no destructiva (`PRAGMA table_info` + `ALTER TABLE ADD COLUMN`, cero `DROP TABLE`) ahora + roadmap PostgreSQL/Alembic en Fase 2 (corte productivo Nivel 3).
  - **Síntesis de posiciones recibidas**: Consenso unánime de `architect`, `product-owner` y `strategy-consultant` a favor de eliminar `DROP TABLE` de inmediato sobre SQLite WAL manteniendo costo `$0` y compatibilidad de tests, dejando PostgreSQL + Alembic para Fase 2 / producción.
  - **Justificación en memoria del proyecto**: `Spec` (`HU-SEG-04` Escenario 3), `ADR 010` (Sección 4 Alternativa B y Sección 5.1) y `Sistema/ADR-Hibrido` (Sección 2.2.D) convergen en proteger el 100% de los datos existentes sin romper la base local `sqlite+aiosqlite`.
  - **Reversibilidad**: Alta — Los modelos ORM SQLAlchemy 2.0 y scripts idempotentes permiten inicializar Alembic y conmutar `DATABASE_URL` a PostgreSQL sin reescribir lógica de dominio.
  - **Verificación Nivel 3 y salvaguardas**: Confirmado sin gasto real (`> $0`), sin producción, sin comandos destructivos (`DROP TABLE` erradicado) y sin `commit`/`push`.
- **Validación de la IA principal**: `CONFIRMADA` — Coherente con `ADR 010` y `HU-SEG-04`; no cruza Nivel 3 (`$0.00 USD`, cero `DROP TABLE`); máxima reversibilidad hacia Alembic/PostgreSQL; preserva integridad y privacidad de datos.
- **Decisión final**: Opción A — Migración SQLite no destructiva (`PRAGMA table_info` + `ALTER TABLE ADD COLUMN`, cero `DROP TABLE`) ahora + roadmap PostgreSQL/Alembic en Fase 2 (corte productivo Nivel 3).
- **Reversibilidad**: Alta — Transición limpia vía Alembic Async al corte productivo.
- **Artefactos afectados**: [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]], [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]], [[Sistema/ADR-Hibrido]]

---

## D-2: Estrategia de Sesión y Autenticación (JWT Bearer Endurecido vs Cookies `HttpOnly` + CSRF)

- **Contexto**: La auditoría señaló riesgo teórico de XSS sobre tokens en cliente y ausencia de lockout por fuerza bruta, cabeceras OWASP y revocación remota de sesiones (`HU-SEG-03`, `HU-CLI-06`, Bifurcación 1 de `Spec`). Se debe decidir si se migra inmediatamente a cookies `HttpOnly` + CSRF o se endurece el flujo JWT Bearer actual difiriendo la cookie al corte HTTPS productivo.
- **Opciones evaluadas**:
  1. **Opción A (Elegida):** Conservar JWT Bearer en `Authorization` endurecido ahora con `token_version` (revocación global e inmediata al cambiar clave o suspender usuario), lockout tras 5 fallos / 15 min, `SlidingWindowRateLimitMiddleware` (`429`) y `SecurityHeadersMiddleware` (CSP estricta + OWASP headers), difiriendo el cutover a Cookie `HttpOnly; Secure; SameSite=Lax` + CSRF al despliegue HTTPS productivo.
  2. **Opción B:** Migrar inmediatamente en esta iteración a cookies `HttpOnly` + Double Submit CSRF rompiendo el esquema Bearer de los clientes y tests actuales.
- **Posiciones por rol**:
  - `architect`: Opción A | Mantiene intacta la autenticación Bearer de los 214+ tests `pytest` (`ASGITransport`) y `SmartPlatform.test.tsx`, cerrando vectores críticos con CSP estricta, `token_version` y lockout (`ADR 010` Sección 4 Alternativa A) | Riesgo: exposición residual en `localStorage` mitigada por CSP hasta HTTPS | Reversibilidad: Media-Alta.
  - `ux-designer`: Opción A | Habilita de inmediato los flujos humanos de `AuthModalDrawer` (lockout 15 min sin enumeración y `Retry-After` en `429`) y cierre remoto en `ClientAccountView` sin fricción CORS/cookies en desarrollo local (`UX` Sec. 4.1 y 4.2) | Riesgo: ajuste menor de cliente API al pasar a cookies en producción | Reversibilidad: Alta.
  - `product-owner`: Opción A | Cumple al 100% `HU-SEG-03`, `HU-CLI-02` y `HU-CLI-06` en el plazo del sprint sin reescribir pruebas de integración existentes | Riesgo: requiere ticket explícito en compuerta `BLK-*-PROD` para cookie `HttpOnly` bajo HTTPS | Reversibilidad: Alta.
- **Propuesta del orquestador** (`operations-director`):
  ### Propuesta de Decisión (`D-2`) — `operations-director`
  - **Opción elegida**: Opción A — JWT Bearer endurecido con `token_version` + lockout 5 intentos / 15 min + rate limiting `429` + cabeceras OWASP (`CSP`/`X-Frame-Options`/`nosniff`) ahora, difiriendo cookie `HttpOnly` + CSRF al corte productivo HTTPS (`BLK-RESPIRA-juegocontrol-20261214-PROD`).
  - **Síntesis de posiciones recibidas**: `architect`, `ux-designer` y `product-owner` coinciden en que endurecer JWT Bearer con `token_version` y cabeceras OWASP resuelve bloqueo, revocación y fuerza bruta sin romper las 214+ pruebas existentes ni requerir HTTPS local para `Secure` cookies.
  - **Justificación en memoria del proyecto**: `ADR 010` (Sección 4 Alternativa A y Sección 6.1), `Spec` (`HU-SEG-03`, `HU-CLI-06`, Sec. 6 Pregunta 1) y `UX` (Sección 4.1.C).
  - **Reversibilidad**: Alta — El cliente HTTP centralizado (`frontend/src/services/api.ts`) y `backend/app/security.py` encapsulan la extracción del token, permitiendo conmutar a `HttpOnly` cookie en producción con cambios acotados.
  - **Verificación Nivel 3 y salvaguardas**: Confirmado sin gasto real (`> $0`), sin producción, sin comandos destructivos y sin `commit`/`push`.
- **Validación de la IA principal**: `CONFIRMADA` — Coherente con `Spec` y `UX`; no cruza Nivel 3 (`$0.00 USD`); reversible vía `api.ts`/`security.py`; mitiga fuerza bruta, fijación de sesión y XSS con CSP/OWASP headers.
- **Decisión final**: Opción A — JWT Bearer endurecido con `token_version` + lockout 5 intentos / 15 min + rate limiting `429` + cabeceras OWASP (`CSP`/`X-Frame-Options`/`nosniff`) ahora, difiriendo cookie `HttpOnly` + CSRF al corte productivo HTTPS (`BLK-RESPIRA-juegocontrol-20261214-PROD`).
- **Reversibilidad**: Alta — Encapsulada en `security.py` y `api.ts`.
- **Artefactos afectados**: [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]], [[UX/UX - Plataforma Integral Admin Seguridad Cliente]], [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]]

---

## D-3: Protección RBAC de Endpoints Sensibles y Actualización Controlada de Pruebas Legacy

- **Contexto**: Actualmente `/api/v1/sync/*`, `/api/v1/config*`, `PUT /api/v1/backtest/prizes` y `/api/v1/payments/paypal/mock-trigger` operan sin restricción `admin`, y 4 pruebas en `backend/tests/test_api.py` y `backend/tests/test_backtest.py` los invocan de forma anónima asumiendo acceso abierto (`ADR 010` Sección 6.2).
- **Opciones evaluadas**:
  1. **Opción A (Elegida):** Aplicar `Depends(require_admin_user)` (`401` sin sesión / `403` si `role != 'admin'`) sobre `/sync/*`, `/config*`, `PUT /backtest/prizes` y `/payments/paypal/mock-trigger` (el cual además retorna `404` cuando `ENVIRONMENT=production` o `PAYPAL_MOCK_MODE=false`), y actualizar de forma acotada las 4 pruebas legacy afectadas en `test_api.py`/`test_backtest.py` enviando `admin_headers` y aserciones negativas `401`/`403` para mantener el 100% de la suite en verde.
  2. **Opción B:** Dejar exentos temporalmente `/sync/*` o `/config*` para no tocar los 4 tests existentes.
- **Posiciones por rol**:
  - `architect`: Opción A | Cierra brechas críticas de seguridad y SSRF (`ADR 010` Sec. 5.3 y 6.2) sin sacrificar cobertura de negocio en los ~210 tests restantes; `GET /backtest/prizes` permanece disponible para clientes autenticados | Riesgo: ninguno si se provee fixture `admin_headers` limpio | Reversibilidad: Alta.
  - `product-owner`: Opción A | Cumple `HU-SEG-04` y `HU-ADM-01` (Prioridad `Must`: 0 endpoints administrativos expuestos) | Riesgo: requiere verificación explícita en `Certificado-Doble-QA.md` | Reversibilidad: Alta.
  - `strategy-consultant`: Opción A | Protege la integridad operativa y regulatoria de `juegocontrol.com` antes de cualquier apertura pública (`Perfil-Cliente.md` Eje Calidad y Seguridad) | Riesgo: bajo | Reversibilidad: Alta.
- **Propuesta del orquestador** (`operations-director`):
  ### Propuesta de Decisión (`D-3`) — `operations-director`
  - **Opción elegida**: Opción A — Protección RBAC estricta (`require_admin_user`) en `/sync/*`, `/config*`, `PUT /backtest/prizes` y `/payments/paypal/mock-trigger` (`404` en prod o `PAYPAL_MOCK_MODE=false`) + actualización controlada de las 4 pruebas legacy en `test_api.py`/`test_backtest.py` para mantener 100% verde.
  - **Síntesis de posiciones recibidas**: `architect`, `product-owner` y `strategy-consultant` rechazan mantener endpoints abiertos y aprueban actualizar exclusivamente las 4 pruebas de rutas administrativas afectadas incorporando pruebas negativas `401`/`403`.
  - **Justificación en memoria del proyecto**: `Spec` (`HU-SEG-04` Escenario 1, `HU-ADM-01`), `ADR 010` (Sección 6.2) y `Perfil-Cliente.md` (Pilar 3).
  - **Reversibilidad**: Alta — Guardia centralizada vía `Depends(require_admin_user)` en FastAPI.
  - **Verificación Nivel 3 y salvaguardas**: Confirmado sin gasto real (`> $0`), sin producción, sin comandos destructivos y sin `commit`/`push`.
- **Validación de la IA principal**: `CONFIRMADA` — Coherente con `HU-SEG-04` y `HU-ADM-01`; `$0.00 USD`; alta reversibilidad; elimina exposición anónima de rutas administrativas y vector SSRF sin afectar lógica de dominio.
- **Decisión final**: Opción A — Protección RBAC estricta (`require_admin_user`) en `/sync/*`, `/config*`, `PUT /backtest/prizes` y `/payments/paypal/mock-trigger` (`404` en prod o `PAYPAL_MOCK_MODE=false`) + actualización controlada de las 4 pruebas legacy en `test_api.py`/`test_backtest.py` para mantener 100% verde.
- **Reversibilidad**: Alta — Dependencia declarativa FastAPI por router/endpoint.
- **Artefactos afectados**: [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]], [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]]

---

## D-4: Coherencia Comercial (`$0` / `$3.99 USD/mes`), Erradicación de Demo Auth / Fake Pro y Cabeceras Auth en `api.ts`

- **Contexto**: Existen desalineaciones críticas en monetización y seguridad de cliente: planes heredados desfasados en BD (`$9.99`/`$19.99`) frente a `DEC-20261104-02` (`$3.99 USD/mes`), botón demo `DemoQuant2026`/`fallbackDemoUser` en `AuthModalDrawer.tsx`, activación falsa de Pro vía `localStorage` en `PricingPlansModal.tsx`, y omisión de `getAuthHeaders()` en llamadas clave de `frontend/src/services/api.ts`.
- **Opciones evaluadas**:
  1. **Opción A (Elegida):** Alinear `DEFAULT_PLANS` y UI a `$0.00/mes` (Plan Básico Gratis) y `$3.99 USD/mes` (`$39.90 USD/año` Plan Analista Pro, marcando planes heredados `is_active=False` sin romper FKs históricas), erradicar por completo `DemoQuant2026` / `fallbackDemoUser` y la activación fake Pro en `localStorage`, y adjuntar obligatoriamente `getAuthHeaders()` en todas las llamadas autenticadas de `api.ts` (analítica, generador, ruedas, backtest y sync).
  2. **Opción B:** Mantener acceso demo precargado en desarrollo o mantener precios heredados en BD ocultándolos solo en frontend.
- **Posiciones por rol**:
  - `strategy-consultant`: Opción A | Obligatorio por `DEC-20261104-02` y `Perfil-Cliente.md` (Unit Economics `$3.99/mes` / `$39.90/año`); la coherencia comercial y eliminación de fake Pro protege el MRR real | Riesgo: requiere actualizar aserciones de tests legacy (`SmartPlatform.test.tsx`) | Reversibilidad: Alta.
  - `product-owner`: Opción A | Cierra `HU-SEG-03` Escenario 4, `HU-SEG-04` Escenario 2, `HU-CLI-03` y `HU-ADM-04` garantizando cuotas reales en servidor | Riesgo: bajo | Reversibilidad: Alta.
  - `ux-designer`: Opción A | Mantiene transparencia total en `PricingPlansModal`, `ClientAccountView` y `AuthModalDrawer` bajo lenguaje *Quiet Luxury Fintech* (`UX` Sec. 4.1–4.2) sin atajos engañosos | Riesgo: requiere estado vacío elegante si el visitante es anónimo al intentar actualizar a Pro (redirigir a Auth Gate) | Reversibilidad: Alta.
- **Propuesta del orquestador** (`operations-director`):
  ### Propuesta de Decisión (`D-4`) — `operations-director`
  - **Opción elegida**: Opción A — Alineación estricta de `DEFAULT_PLANS` a `$0` y `$3.99 USD/mes` (`$39.90/año`), erradicación total de `DemoQuant2026`/`fallbackDemoUser` y fake Pro en `localStorage`, y envío obligatorio de `getAuthHeaders()` en `frontend/src/services/api.ts`.
  - **Síntesis de posiciones recibidas**: Consenso absoluto de `strategy-consultant`, `product-owner` y `ux-designer` para eliminar simulaciones locales de acceso/pago y garantizar coherencia end-to-end entre BD, API, Consola Admin y Checkout PayPal.
  - **Justificación en memoria del proyecto**: `Historial-Decisiones.md` (`DEC-20261104-02`), `Perfil-Cliente.md` (Sección 6.1), `Spec` (`HU-SEG-03`, `HU-SEG-04`, `HU-CLI-03`, `HU-ADM-04`) y `ADR 010` (Sección 5.1.4 y 2.1).
  - **Reversibilidad**: Alta — Los precios son paramétricos vía `DEFAULT_PLANS`/`Plan` y el flag `is_active=False` preserva integridad referencial de registros históricos.
  - **Verificación Nivel 3 y salvaguardas**: Confirmado sin gasto real (`> $0`), sin producción, sin comandos destructivos y sin `commit`/`push`.
- **Validación de la IA principal**: `CONFIRMADA` — Coherente con `DEC-20261104-02` y `DEC-20261104-05`; `$0.00 USD`; alta reversibilidad (`is_active=False` preserva FKs); elimina atajos inseguros en cliente y alinea catálogo real.
- **Decisión final**: Opción A — Alineación estricta de `DEFAULT_PLANS` a `$0` y `$3.99 USD/mes` (`$39.90/año`), erradicación total de `DemoQuant2026`/`fallbackDemoUser` y fake Pro en `localStorage`, y envío obligatorio de `getAuthHeaders()` en `frontend/src/services/api.ts`.
- **Reversibilidad**: Alta — Parametrizable en catálogo y servicio HTTP cliente.
- **Artefactos afectados**: [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]], [[UX/UX - Plataforma Integral Admin Seguridad Cliente]], [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]]

---

## D-5: Aprobación por Consenso de Etapa P (Planificación `$0.00 USD`) y Retención Estricta de Compuertas Nivel 3

- **Contexto**: En ejecución `--total`, el ciclo RESPIRA® exige aprobar la Etapa P (Planificación) para habilitar la Etapa I (Implementación y Doble QA) sin pausas intermedias humanas sobre decisiones técnicas/operativas de costo `$0.00 USD`, manteniendo intactas las compuertas bloqueantes de Gobernanza Nivel 3.
- **Opciones evaluadas**:
  1. **Opción A (Elegida):** Aprobar por consenso Nivel 1 la Etapa P (`Planificacion/Backlog-y-Presupuesto.md`) con presupuesto activo de **$0.00 USD** para ejecutar íntegramente el desarrollo local, pruebas y Doble QA en Etapa I, manteniendo retenidas bajo compuertas Nivel 3 en `Pendientes.md`: (1) `BLK-RESPIRA-juegocontrol-20261214-GIT` (`git commit`/`push`), (2) `BLK-RESPIRA-juegocontrol-20261214-PROD` (despliegue a producción, corte PostgreSQL/Alembic y provisión de secretos reales), y (3) `BLK-RESPIRA-juegocontrol-20261214-PAUTA` (presupuesto publicitario `> $0`, activación CAPI/CRM y Etapas R/A en producción).
  2. **Opción B:** Detener toda la ejecución de Etapa I esperando aprobación humana previa incluso para desarrollo y tests locales `$0.00`.
- **Posiciones por rol**:
  - `operations-director`: Opción A | Optimiza el flujo `--total` habilitando toda la producción de código y certificación QA a `$0.00` sin cruzar jamás Nivel 3 | Riesgo: ninguno si `Pendientes.md` bloquea expresamente `GIT`, `PROD` y `PAUTA` | Reversibilidad: Alta.
  - `strategy-consultant`: Opción A | Alinea el plan `Hibrido-360` (`Perfil-Cliente.md` Sec. 7) que exige `$0.00` de pauta hasta completar Etapa I y certificar el Trinomio | Riesgo: bajo | Reversibilidad: Alta.
  - `product-owner`: Opción A | Permite completar las 16 historias `HU-*` localmente y entregar el sistema listo para firma del dueño sin retrabajo | Riesgo: bajo | Reversibilidad: Alta.
- **Propuesta del orquestador** (`operations-director`):
  ### Propuesta de Decisión (`D-5`) — `operations-director`
  - **Opción elegida**: Opción A — Aprobación por consenso de Etapa P (`$0.00 USD`) para ejecutar Etapa I local hasta Doble QA + Code Review, manteniendo bloqueo estricto Nivel 3 sobre `BLK-RESPIRA-juegocontrol-20261214-GIT`, `BLK-RESPIRA-juegocontrol-20261214-PROD` y `BLK-RESPIRA-juegocontrol-20261214-PAUTA`.
  - **Síntesis de posiciones recibidas**: `operations-director`, `strategy-consultant` y `product-owner` coinciden en avanzar la implementación local a costo `$0.00` dejando preparadas pero bloqueadas las acciones de repositorio remoto, producción, secretos reales y gasto en medios.
  - **Justificación en memoria del proyecto**: `Planificacion/Backlog-y-Presupuesto.md`, `Pendientes.md`, `Perfil-Cliente.md` (Sección 7) y protocolo `ejecucion-total` (Secciones 4, 5 y 7).
  - **Reversibilidad**: Alta — Todo cambio permanece en el workspace local sin `commit`/`push` ni alteración de producción hasta firma del dueño.
  - **Verificación Nivel 3 y salvaguardas**: Confirmado sin gasto real (`> $0`), sin producción, sin comandos destructivos y sin `commit`/`push`.
- **Validación de la IA principal**: `CONFIRMADA` — Coherente con `ejecucion-total` y `Backlog-y-Presupuesto.md`; `$0.00 USD`; retiene estrictamente `GIT`, `PROD` y `PAUTA` en compuerta Nivel 3 de `Pendientes.md`.
- **Decisión final**: Opción A — Aprobación por consenso de Etapa P (`$0.00 USD`) para ejecutar Etapa I local hasta Doble QA + Code Review, manteniendo bloqueo estricto Nivel 3 sobre `BLK-RESPIRA-juegocontrol-20261214-GIT`, `BLK-RESPIRA-juegocontrol-20261214-PROD` y `BLK-RESPIRA-juegocontrol-20261214-PAUTA`.
- **Reversibilidad**: Alta — Cero efectos externos hasta autorización expresa en `Pendientes.md`.
- **Artefactos afectados**: [[Planificacion/Backlog-y-Presupuesto]], [[Pendientes]], [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]], [[UX/UX - Plataforma Integral Admin Seguridad Cliente]], [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]]

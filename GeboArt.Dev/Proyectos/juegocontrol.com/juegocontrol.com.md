---
tipo: indice
proyecto: "juegocontrol.com"
cliente: "juegocontrol.com"
marca: "JuegoControl"
dominio: "juegocontrol.com"
estado: vigente
fecha: 2026-12-14
tags: [juegocontrol-com, tete360, cuenta, indice, moc, multi-juego, trinomio-estrategico]
---

# juegocontrol.com (JuegoControl — Smart Lotto Analytics & Multi-Game Platform)

> **MOC Principal de Cuenta y Proyecto**  
> **Custodio de Cuenta:** Account Lead / `operations-director` (Tête Creative Agency)  
> **Ámbito de Memoria:** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/juegocontrol.com/`  
> **Repositorio Local Asociado:** `d:/GeboArt.Dev/juegocontrol.com`  
> **Última Actualización:** 2026-12-14  

---

## 1. Identidad Oficial de la Cuenta

- **Nombre Oficial de Marca:** JuegoControl
- **Identificador Canónico de Proyecto:** `juegocontrol.com`
- **Dominio Principal:** `juegocontrol.com`
- **Naturaleza del Producto:** Plataforma Cuantitativa y de Finanzas Personales Multi-Lotería (Roadmap de 15+ Juegos Nacionales e Internacionales).
- **Flagship MVP Fundacional:** *Power Lotto Analytics* (Matriz 6+2 Loteka).
- **Estado de Cuenta:** **Etapa I Local Completada (`APROBADO` por Doble QA + Code Review a `$0.00 USD`)** · **Etapa R (`preparado_pre_lanzamiento`)** · En espera de compuertas Nivel 3 (`GIT`, `PROD`, `PAUTA`).
- **Decisiones Clave de Gobernanza:**
  - `DEC-20261104-01`: Rectificación vinculante e inmutable de la identidad de marca `juegocontrol.com` (`JuegoControl`).
  - `DEC-20261104-02`: Estructura de precios Freemium (`$0/mes`) vs Analista Pro (`$3.99 USD/mes` / `$39.90 USD/año`).
  - `DEC-20261104-03`: Blindaje regulatorio bajo Ley No. 172-13 y exención del Ministerio de Hacienda (RD).
  - `DEC-20261104-04`: Estrategia de Plataforma Multi-Juego (Roadmap de 15+ Loterías con Power Lotto como Flagship MVP).
  - `DEC-20261104-05`: Erradicación total de tecnicismos criptográficos en UI y endpoints públicos (lenguaje *Quiet Luxury Fintech*).

---

## 2. Documentos Centrales de la Cuenta en Obsidian

| Documento | Ubicación | Propósito |
|---|---|---|
| **Perfil de Cliente y Briefing** | [[Perfil-Cliente|Perfil-Cliente.md]] | Diagnóstico 360° (Etapa R), briefing, propuesta UVP, roadmap multi-juego (15+ loterías), precios y marco legal. |
| **Spec del Trinomio Estratégico** | [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]] | 16 Historias de Usuario (`HU-SEG-*`, `HU-CLI-*`, `HU-ADM-*`), prioridad MoSCoW y criterios Gherkin. |
| **Diseño UX y Wireframes** | [[UX/UX - Plataforma Integral Admin Seguridad Cliente]] | Arquitectura dual Cliente/Admin, `Trust Center`, `Mi Cuenta`, Apache ECharts y WCAG 2.1 AA. |
| **Narrativa y UX Base** | [[Estructura/Narrativa-y-UX]] | Posicionamiento UVP, Big Idea, flujos mobile-first y Design Tokens *Obsidian Dark Luxe*. |
| **Copy y Confianza Pública** | [[Estructura/Copy-Seguridad-y-Confianza]] | Microcopy *Quiet Luxury Fintech* con variantes A/B (`DEC-20261104-05`). |
| **ADR Híbrido (Etapa S)** | [[Sistema/ADR-Hibrido]] | Arquitectura híbrida, esquema `AdminAuditLog` / `LotteryMatrixConfig` y contratos draft `$0` CAPI SHA-256 / CRM. |
| **ADR 010 (Implementación)** | [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]] | Contratos REST OpenAPI, migración SQLite sin `DROP TABLE`, RBAC, rate limit `429` y plan atómico. |
| **Acta de Consenso (`--total`)** | [[Decisiones/Acta de Consenso - plataforma-integral-admin-seguridad-cliente]] | Decisiones `D-1`..`D-5` confirmadas por consenso sin violar compuertas Nivel 3. |
| **Planificación y Presupuesto** | [[Planificacion/Backlog-y-Presupuesto]] | Backlog consolidado (`BE`, `FE`, `MK`, `QA`, `CR`), cronograma y presupuesto `$0.00 USD`. |
| **QA Técnico (Vuelta 2)** | [[QA/QA - Plataforma Integral Admin Seguridad Cliente]] | Certificación `231 passed` backend, `22 suites passed` frontend y `build` limpio (`16/16 HUs OK`). |
| **QA Brand Safety y Copy** | [[Implementacion/QA-Brand-Safety-Copy-Publico]] | Dictamen `qa-director` (`9.52/10.0`, Brand Safety `94/100`, 0 infracciones). |
| **Certificado Doble QA** | [[Implementacion/Certificado-Doble-QA]] | Certificado vinculante unificado (`APROBADO` por `qa-engineer`, `qa-director` y `code-reviewer`). |
| **Telemetría Dual (Pre-Lanzamiento)** | [[Resultados/Reporte-Telemetria-Dual]] | Línea base local verificada y preparación de métricas productivas (`preparado_pre_lanzamiento`). |
| **Informe Final Ejecución Total** | [[Informe - Ejecucion Total - plataforma-integral-admin-seguridad-cliente]] | Consolidado ejecutivo de flujo `--total`, artefactos, decisiones `D-1..D-5`, riesgos y pendientes Nivel 3. |
| **Historial de Decisiones** | [[Historial-Decisiones|Historial-Decisiones.md]] | Bitácora oficial de gobernanza (`DEC-20261104-01` a `DEC-20261104-05`). |
| **Índice Técnico de Bóveda** | [[Indice|Indice.md]] | Índice estandarizado de navegación de agentes conforme a GeboArt.Dev. |
| **Backlog y Compuertas Nivel 3** | [[Pendientes|Pendientes.md]] | Tareas completadas, insumos externos y compuertas bloqueantes `GIT`, `PROD` y `PAUTA`. |

---

## 3. Arquitectura del Ecosistema de Software

1. **Frontend (`/frontend`)**:
   - React 19 + TypeScript + Vite + Tailwind CSS + Apache ECharts + Lucide React.
   - Sistema de Diseño: *Obsidian Dark Luxe* / Tema Claro con primitivas nativas **Baseline (`<dialog>`, History API `useAppRouter`)** (`HV-FE-001`) y WCAG 2.1 AA.
   - Trinomio Completo: Portal Comercial + `Trust Center` (`DEC-20261104-05`), App Shell Cliente con `GameContextSwitcher` / `ClientAccountView` (`/mi-cuenta`, derechos ARCO Ley 172-13) y Consola Admin RBAC (`/admin/*` con Bento Grid y 3 gráficos Apache ECharts).
2. **Backend (`/backend`)**:
   - Python 3.11+ con FastAPI + SQLAlchemy 2.0 Async + SQLite WAL (migración no destructiva `PRAGMA table_info` + `ALTER TABLE`, hoja de ruta PostgreSQL + Alembic).
   - Seguridad: `require_admin_user` (`401`/`403`), `SecurityHeadersMiddleware` (OWASP + CSP), `SlidingWindowRateLimitMiddleware` (`429` + `TRUSTED_PROXY_HOSTS`), lockout `5/15 min`, `token_version`, anti-SSRF en `config.py`, `AdminAuditLog` inmutable y `LotteryMatrixConfig` extensible a 15+ juegos.
3. **Finanzas Personales y Guardarraíl Ético**:
   - Bitácora multimoneda (`DOP`, `USD`, `EUR`), alertas 80%/100% y bloqueo operativo en backend (`HTTP 423`) y frontend durante *Pausa Consciente*.

---

## 4. Marco Regulatorio y Deontológico

- **Exención Expresa ante el Ministerio de Hacienda (RD):** Plataforma exclusivamente cuantitativa, analítica y de finanzas personales; no comercializa boletos ni intermedia apuestas (`DEC-20261104-03`).
- **Ley No. 172-13:** Cumplimiento integral con portabilidad (`GET /api/v1/auth/export-data`), baja definitiva (`DELETE /api/v1/auth/account`) y cero exposición de jerga criptográfica en UI pública (`DEC-20261104-05`).
- **Monetización Ética:** Plan Básico Gratis (`$0.00/mes`) vs Plan Analista Pro (`$3.99 USD/mes` o `$39.90 USD/año`), sin simulación local en `localStorage` ni accesos demo prellenados.

---

[[Inicio|Índice del Proyecto]] · [[D:/EquipoDev-Memoria/Inicio|Bóveda General]]

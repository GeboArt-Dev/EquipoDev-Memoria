---
tipo: planificacion
proyecto: "Municipalidad En Tus Manos"
etapa_respira: "Planificacion"
estado: "aprobado_ceo"
bloqueo_id: "BLK-RESPIRA-METM-20261118"
fecha: "2026-11-18"
presupuesto_total_usd: 0.00
tags: ["Municipalidad-En-Tus-Manos", "METM", "LMD", "planificacion", "gobernanza-n1", "uso-de-recursos"]
---

# Planificación Estratégica y Backlog: Municipalidad En Tus Manos (METM) — Homologación de Modales de USO DE RECURSOS y Ficha Imprimible Peatonal

> **Nota Madre**: [[Municipalidad En Tus Manos]] | **Estructura**: [[Estructura/Narrativa-y-UX]] | **Sistema**: [[Sistema/ADR-Hibrido]] | **ADR**: [[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal]]

---

## 1. Backlog Consolidado de Entregables (UX Institucional + Ingeniería WordPress)

| ID | Épica / Tarea Atómica | Rol Responsable | Archivos Objetivo | Estado |
| :-: | :--- | :---: | :--- | :---: |
| **BL-01** | Diseño de narrativa de transparencia y arquitectura UX Mobile-First de los 4 Arquetipos `.metm-tm-*` + Ficha Imprimible Peatonal | `ux-designer` / `architect` | `Estructura/Narrativa-y-UX.md` | ✅ Completado |
| **BL-02** | Formalización del ADR Híbrido y ADR 009 con contratos JSON-Schema, remediación de 6 bugs y regla CA-02 | `architect` | `Sistema/ADR-Hibrido.md`, `ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal.md` | ✅ Completado |
| **BL-03** | Implementación del sistema CSS `.metm-tm-*` (Bento KPIs, Header, Grids, Details, Work Cards, Responsive) | `frontend-dev` | `assets/css/victor.css` | ⏳ En Cola (Etapa I) |
| **BL-04** | Perfeccionamiento exclusivo del motor de impresión (`@media print` + `.ip-print-header` + `ip_print_content(uid)`) y fix CSS `;` sin tocar la vista en pantalla (CA-02) | `frontend-dev` | `parts/shared/block_infraestructura_peatonal.php` | ⏳ En Cola (Etapa I) |
| **BL-05** | Refactorización de **Arquetipo 1 (Obra y Finanzas)** y remediación de bugs (`</> `, condición de transferencias en asfalto, `$image['caption']`) | `frontend-dev` / `backend-dev` | `parts/shared/block_aceras_contenes.php`, `parts/shared/block_obras_infraestructura.php`, `parts/shared/block_programa_asfalto.php`, `parts/shared/block_ppm.php` | ⏳ En Cola (Etapa I) |
| **BL-06** | Refactorización de **Arquetipo 2 (Equipamiento)** con Banner KPI Totalizador, grilla `.metm-tm-grid` y aislamiento de `data-fancybox` por fila | `frontend-dev` / `backend-dev` | `parts/shared/block_inversion_servicios.php` | ⏳ En Cola (Etapa I) |
| **BL-07** | Refactorización de **Arquetipo 3 (Capacidad Técnica)** con conteo dinámico `count($cursos_impartidos)` en ICAM y barras de progreso en Asistencias | `frontend-dev` / `backend-dev` | `parts/shared/block_capacitacion.php`, `parts/shared/block_asistencias_asesorias.php` | ⏳ En Cola (Etapa I) |
| **BL-08** | Refactorización de **Arquetipo 4 (Mérito Municipal)** con Banner KPI de incentivos y grilla de tarjetas de galardón | `frontend-dev` / `backend-dev` | `parts/shared/block_reconocimientos_incentivos.php` | ⏳ En Cola (Etapa I) |
| **BL-09** | Sincronización de gráficos radiales ApexCharts con evento `shown.bs.modal` y eliminación de `hide('fast')` intrusivos | `frontend-dev` | `assets/js/metm-footer-charts.js` | ⏳ En Cola (Etapa I) |
| **BL-10** | Suite de pruebas automatizadas y certificación de Doble QA (`npm test`, verificación CA-02 y 6 bugs corregidos) | `qa-engineer` / `code-reviewer` | `tests/`, `Implementacion/Certificado-Doble-QA.md` | ⏳ En Cola (Etapa I) |

---

## 2. Cronograma de Ejecución Continua (`--no-pause`)

- **Sprint Único Continuo (2026-11-18)**:
  - **Fase 1 (Completada)**: Etapas **R (Revelación)**, **E (Estructura)**, **S (Sistema)** y **P (Planificación)**.
  - **Fase 2 (Inmediata)**: Etapa **I (Implementación)** — Codificación de estilos `.metm-tm-*`, refactorización de los 8 bloques modales, motor de impresión de *Infraestructura Peatonal* y Doble QA automatizado.
  - **Fase 3 (Cierre)**: Etapas **R (Resultados)** y **A (Alineación)**.

---

## 3. Desglose Presupuestario y Asignación de Recursos

- **`[Seguro]` Costo de Infraestructura / Licencias / Paquetes Externos**: **`$0.00 USD`** (reutilización 100% nativa de CSS Grid, Bootstrap 5, ApexCharts y Fancybox existentes en el tema `municipalidad`).

---

## 4. Compuerta de Aprobación de la CEO (Gobernanza Nivel 1 Autónomo en Beta / `--no-pause`)

- **ID de Compuerta**: `BLK-RESPIRA-METM-20261118`
- **Estado**: **APROBADO POR LA CEO (`Procedan --no--pause`, Nivel 1 Autónomo en Beta)**
- **Handoff**: Pase directo y sin pausa a la **Etapa I — Implementación** (`/implementacion Municipalidad En Tus Manos`).

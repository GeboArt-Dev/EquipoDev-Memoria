---
tipo: pendientes
proyecto: Municipalidad En Tus Manos
estado: vigente
fecha: 2026-11-18
tags: [geboart-dev, pendientes, metm, lmd, respira]
adaptado: 2026-11-18
---

# Pendientes — Municipalidad En Tus Manos

## Ciclo Estratégico RESPIRA® — Homologación Modales USO DE RECURSOS y Ficha Imprimible Peatonal (2026-11-18)
- [x] ✅ **Compuerta Nivel 3 [BLK-RESPIRA-METM-20261118]** (2026-11-18) | Etapa: **PLANIFICACIÓN** | Cuenta: **Municipalidad En Tus Manos** | Estado: **APROBADO POR LA CEO (`Procedan --no--pause`, Nivel 1 Autónomo en Beta)**.
- [x] **Etapa R (Revelación)**: Diagnóstico 360° y auditoría de los 8 bloques modales de USO DE RECURSOS + vista de impresión de Infraestructura Peatonal en [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/Perfil-Cliente]].
- [x] **Etapa E (Estructura)**: Narrativa de transparencia institucional, arquitectura UX Mobile-First de los 4 Arquetipos `.metm-tm-*` y Ficha Oficial Imprimible en [[Estructura/Narrativa-y-UX]].
- [x] **Etapa S (Sistema)**: Formalización del [[Sistema/ADR-Hibrido]] y [[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal]] con contratos de datos ACF, remediación de los 6 bugs de integridad, rediseño de `ip_print_content(uid)` / `@media print` (CA-02) y listener `shown.bs.modal`.
- [x] **Etapa P (Planificación)**: Backlog técnico-creativo consolidado y aprobado en [[Planificacion/Backlog-y-Presupuesto]].
- [x] **Etapa I (Implementación)**: Codificación del sistema `.metm-tm-*` en `assets/css/victor.css`, refactorización de `parts/shared/block_*.php`, motor de impresión de `block_infraestructura_peatonal.php` (CA-02), listener `shown.bs.modal` en `assets/js/metm-footer-charts.js` y certificación de Doble QA (`18/18 suites PASS`, `LISTO PARA MERGE`) en [[Implementacion/Certificado-Doble-QA]].
- [x] **Etapa R (Resultados)**: Despliegue automatizado en Beta (`https://beta.municipalidadentusmanos.gob.do`, `v4.3.42`, HTTP 200 OK en `8.2s`) y reporte de telemetría dual en [[Resultados/Reporte-Telemetria-Dual]].
- [x] **Etapa A (Alineación)**: Capitalización institucional de aprendizajes sobre impresión determinista de paneles colapsados y sistema de diseño por arquetipos `.metm-tm-*` en [[Aprendizajes/Hipotesis-Validadas]].

## Operaciones y Despliegue en Producción (Backlog General)
- [ ] Promover release `v4.3.42` de Beta a Producción tras validación final del cliente.
- [ ] Activar plugin `metm-api-directorio` en el entorno de producción (WordPress) y verificar que `GET /wp-json/municipalidades/v1/provincias` y `GET /wp-json/municipalidades/v1/entidades` respondan HTTP 200.
- [ ] Notificar al equipo técnico de LMD la disponibilidad operativa para la reejecución de su suite de integración.

[[Municipalidad En Tus Manos|Inicio del proyecto]]

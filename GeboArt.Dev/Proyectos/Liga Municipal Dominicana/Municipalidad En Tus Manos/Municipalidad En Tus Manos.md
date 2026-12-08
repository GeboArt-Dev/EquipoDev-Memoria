---
tags:
  - proyecto
  - municipalidad-en-tus-manos
  - metm
  - lmd
  - indice
proyecto_padre: "[[LMD]]"
fecha: 2026-11-18
---

# Municipalidad En Tus Manos (METM)

Nota índice del proyecto **Municipalidad En Tus Manos** (municipalidadentusmanos.gob.do), perteneciente a [[LMD]].

## 🧭 Ciclo Estratégico RESPIRA® (v4.3.42 — Completado)
- [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/Perfil-Cliente|Etapa R — Revelación: Diagnóstico 360° y Perfil del Cliente (Modales USO DE RECURSOS + Impresión Infraestructura Peatonal)]]
- [[Estructura/Narrativa-y-UX|Etapa E — Estructura: Narrativa de Transparencia, 4 Arquetipos UX Mobile-First (.metm-tm-*) y Ficha Imprimible Peatonal]]
- [[Sistema/ADR-Hibrido|Etapa S — Sistema: ADR Híbrido de Sistema Visual .metm-tm-*, Contratos ACF y Motor de Impresión Determinista]]
- [[Planificacion/Backlog-y-Presupuesto|Etapa P — Planificación: Backlog Consolidado y Compuerta Aprobada (BLK-RESPIRA-METM-20261118)]]
- [[Implementacion/Certificado-Doble-QA|Etapa I — Implementación: Certificado de Doble QA Vinculante (18/18 PASS, CA-01 a CA-04, LISTO PARA MERGE)]]
- [[Resultados/Reporte-Telemetria-Dual|Etapa R — Resultados: Reporte de Telemetría Dual y Despliegue Beta v4.3.42 (HTTP 200 OK)]]
- [[Aprendizajes/Hipotesis-Validadas|Etapa A — Alineación: Hipótesis Validadas (Impresión Determinista de Acordeones y Arquetipos .metm-tm-*)]]
- [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/Pendientes|Panel de Pendientes y Gobernanza del Proyecto]]

## 🖥️ Infraestructura de Servidor Asociada
- [[../Servidor/Servidor - srvadm01 (LMD)|Servidor de Producción LMD — srvadm01.lmd.gob.do (62.151.177.101)]]
- [[../Servidor/Auditoria-Seguridad-srvadm01|Auditoría Integral de Seguridad del Servidor srvadm01.lmd.gob.do]]

## 📋 Especificaciones y Requisitos (Specs)
- [[Specs/api-directorio-municipal|Spec: API REST del Directorio Municipal para Consumo Externo (LMD)]]
- [[Specs/integracion-directorio-municipal|Spec: Integración del Directorio Municipal]]

## 📐 Arquitectura y Decisiones (ADR / RCA)
- [[ADR/001-api-directorio-municipal|ADR 001: API REST del Directorio Municipal para Consumo Externo (LMD)]]
- [[ADR/001-integracion-directorio-municipal|ADR 001: Integración Resiliente del Directorio Municipal con METM]]
- [[ADR/ADR 008 - Integracion API Directorio en Tema y Panel Admin|ADR 008: Integración API Directorio en Tema y Panel Admin]]
- [[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal|ADR 009: Homologación Visual de Modales de USO DE RECURSOS (.metm-tm-*) y Ficha Oficial Imprimible de Infraestructura Peatonal]]
- [[ADR/Auditoria-Infraestructura-Login-502-504|Auditoría Técnica de Infraestructura y RCA: Error 502 / 504 en /wp-login.php (Producción)]]
- [[ADR/ADR 002 - Auditoria e Implementacion Agente Wazuh SIEM|ADR 002: Auditoría DevSecOps y Procedimiento Endurecido de Despliegue del Agente Wazuh SIEM en srvadm01.lmd.gob.do]]

## 🧪 Aseguramiento de Calidad (QA)
- [[QA/api-directorio-municipal|QA: Certificación API REST Directorio Municipal]]
- [[QA/QA - Fix Error 502 Login|Certificación QA: No-Regresión Error 502/504 Login]]
- [[QA/integracion-directorio-municipal|QA: Integración Directorio Municipal]]
- [[Implementacion/Certificado-Doble-QA|QA: Certificado Doble QA — Modales USO DE RECURSOS y Ficha Imprimible Peatonal (v4.3.42)]]

## 🛠️ Remediaciones Técnicas (/devfix)
- [[Fixes/Fix - login-502-504|Fix Consolidado: Error 502 / 504 en POST /wp-login.php y /wp-admin/]]
- [[DevFix-Login-502-504|Implementación Backend: Parche de Login y Transients]]
- [[Fixes/Fix - Centrado Icono Cabecera Modales Uso de Recursos|Fix: Centrado del Ícono Institucional en Cabeceras de Modales (.modal-header .fa-stack)]]


- [[Fixes/Fix - participa-asociacion-contexto|Fix PARTICIPA: asociación validada al contexto (2026-11-19)]]

- [[Fixes/Fix - participa-scroll-y-obras-complementarias|Fix PARTICIPA, scroll y obras complementarias (19-11-2026)]]

- [[Resumen - Mejoras desde 12a5930|Resumen no tecnico de mejoras desde 12a5930 (v4.3.34 a v4.3.44)]]

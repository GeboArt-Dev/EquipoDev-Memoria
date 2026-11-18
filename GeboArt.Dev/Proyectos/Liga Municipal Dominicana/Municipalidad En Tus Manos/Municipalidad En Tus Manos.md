---
tags:
  - proyecto
  - municipalidad-en-tus-manos
  - metm
  - lmd
  - indice
proyecto_padre: "[[Liga Municipal Dominicana]]"
fecha: 2026-11-18
---

# Municipalidad En Tus Manos (METM)

Nota índice del proyecto **Municipalidad En Tus Manos** (municipalidadentusmanos.gob.do), perteneciente a [[Liga Municipal Dominicana]].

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
- [[ADR/Auditoria-Infraestructura-Login-502-504|Auditoría Técnica de Infraestructura y RCA: Error 502 / 504 en /wp-login.php (Producción)]]
- [[ADR/ADR 002 - Auditoria e Implementacion Agente Wazuh SIEM|ADR 002: Auditoría DevSecOps y Procedimiento Endurecido de Despliegue del Agente Wazuh SIEM en srvadm01.lmd.gob.do]]

## 🧪 Aseguramiento de Calidad (QA)
- [[QA/api-directorio-municipal|QA: Certificación API REST Directorio Municipal]]
- [[QA/QA - Fix Error 502 Login|Certificación QA: No-Regresión Error 502/504 Login]]
- [[QA/integracion-directorio-municipal|QA: Integración Directorio Municipal]]

## 🛠️ Remediaciones Técnicas (/devfix)
- [[Fixes/Fix - login-502-504|Fix Consolidado: Error 502 / 504 en POST /wp-login.php y /wp-admin/]]
- [[DevFix-Login-502-504|Implementación Backend: Parche de Login y Transients]]
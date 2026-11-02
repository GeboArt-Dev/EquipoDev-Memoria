---
tipo: qa
proyecto: GeboArtDev
estado: parcial
fecha: 2026-10-30
tags: [geboartdev, qa, tete360]
---

# Prueba de orquestación Revelación — tete360 0.5.1

## Alcance y resultado

Seis roles de Revelación ejecutados como subagentes reales mediante collaboration.spawn_agent, con definiciones leídas desde el paquete instalado. Máximo tres especialistas simultáneos además del coordinador raíz, por límite de cuatro slots. No se probaron los otros doce roles del catálogo ni todas las etapas RESPIRA.

Delegación y mensajes entre agentes: comprobados. Despacho nativo automático del plugin: no demostrado. Validadores del paquete: fallo reproducido. Auditoría pública: preliminar; sin cambios al sitio, gasto, mensajes externos, formularios enviados ni modificaciones al plugin.

## Matriz de ejecución e interacción

| Sesión real | Trabajo | Handoff observado/reportado |
|---|---|---|
| /root/operations_director | Triage, revisión bóveda y consolidación | Respuestas a estrategia y datos; recepción de hallazgos |
| /root/strategy_consultant | Cuatro ejes comerciales | Consulta de plan a operations_director |
| /root/data_analyst | HTTP actual y tracking visible | Evidencia a estrategia y COO; respuesta del COO |
| /root/account_lead | Límites económicos y segmento | Contraste a estrategia y COO |
| /root/architect | Cuatro ejes técnicos | Hallazgos al COO y contraste con datos |
| /root/backend_dev | Contratar e import de motor | Evidencia a architect y COO |

La conversación conserva las llamadas de creación, send_message, followup_task y entregas. Esta nota resume evidencia; no duplica transcripciones. Los nombres de sesión usan guiones bajos; las definiciones del plugin usan guiones.

## Fallos reproducibles

Importar mediante Node el archivo scripts/handoff-validator.mjs de C:/Users/geboa/.codex/plugins/cache/created-by-me-remote/tete360/0.5.1 termina con ERR_MODULE_NOT_FOUND: falta scripts/frontmatter.mjs. Reproducido por raíz.

Importar scripts/respira-prerequisites.mjs del mismo paquete termina con el mismo error, reproducido por backend-dev. Ambos importan ./frontmatter.mjs. No se reparó ni sustituyó el archivo.

El scanner vault-security-scanner.mjs se prueba por separado antes de persistir; su éxito no corrige ni sustituye validadores contractuales.

## Divergencias de instrucciones

- Operations, strategy y account conservan metodología TÊTE 360° frente a RESPIRA de la skill invocada.
- Referencias heredadas memoria/cuentas frente a estructura profesional vigente.
- Architect presupone spec/ADR de feature aunque Revelación pide diagnóstico inicial. Se siguió auditoría explícita sin fabricar ADR.
- ADR 001 de TETE360 tiene frontmatter aprobado y texto interior propuesto.
- La ruta real es D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos. El resolver del motor sí contempla esta estructura en código; el problema de carga impidió ejecutarlo.

## Límites y pendientes

Sin pruebas visuales ni integración autenticada GA4/CRM/CAPI, sin Core Web Vitals, sin cierre comercial. Sitio con HTTP200 y tags visibles no equivale a conversión operativa.

Perfil conservado como preliminar para evitar habilitar etapas posteriores con una auditoría parcial. No hay MCP de grafo disponible: solo validación filesystem y enlaces; no se afirma graph_refresh.

[[GeboArt.Dev/Proyectos/GeboArtDev/Inicio|Índice del proyecto]]

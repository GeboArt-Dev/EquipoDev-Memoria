---
tipo: proyecto-indice
proyecto: "tete360-edge-node"
estado: "En Diseño y Habilitación"
fecha_creacion: "2026-11-06"
tags: ["proyecto", "edge-node", "whatsapp", "ventas", "tete360"]
---

# 🌐 Proyecto: TÊTE 360 Edge Node

Nodo de ejecución periférico para agentes de ventas conversacionales en WhatsApp, desacoplado de TÊTE 360 y sincronizado con la Memoria Colectiva.

## 📑 Artefactos y Entregables del Proyecto
- 📋 [[Proyectos/tete360-edge-node/Perfil-Cliente|Diagnóstico 360° y Revelación (/origen)]]
- 📐 [[ADR-001-Arquitectura-Agente-Ventas-Desacoplado|ADR 001: Arquitectura Desacoplada y Contratos]]
- 📂 Carpeta de Ventas: `Proyectos/<producto>/Ventas/Leads/`

## ⚙️ Especificaciones Rápidas
- **Runtime:** Docker Compose / Node.js & Python en hardware Edge (Raspberry Pi / mini PC / VPS).
- **Modelo Conversacional:** Gemini 1.5 Flash.
- **Canal:** WhatsApp (Evolution API / Cloud API).
- **Persistencia:** Dual (Obsidian REST API `27123` + Filesystem `D:/EquipoDev-Memoria`).
- **Desacoplamiento:** Blackboard pattern en Markdown + REST API Inbound :8000.

---
tipo: adr-hibrido
id: "ADR-001"
titulo: "Arquitectura Desacoplada para Agente de Ventas WhatsApp en Edge Node (Evolution API + Smart Logistics)"
proyecto: "tete360-edge-node"
estado: "Aprobado"
fecha: "2026-11-06"
autor: "Software Architect & AI COO"
gobernanza: "Nivel 1 (Arquitectura de Software)"
tags: ["adr", "arquitectura", "edge-node", "whatsapp", "obsidian", "evolution-api", "smart-logistics"]
---

# ADR 001: Arquitectura Desacoplada para Agente de Ventas WhatsApp en Edge Node

## Contexto y Decisiones Ratificadas por la CEO
1. **Conector WhatsApp:** Se utilizará **Evolution API v2** mediante vinculación por código QR en local (sin costos de API de Meta ni dependencias de facturación externa).
2. **Modelo de Cobro y Entrega:** Se integra con el operador logístico **Smart Logistics Solution**, encargado de la logística integral de entrega y cobranza (pago contra entrega / cobranza en destino). El agente no genera pasarelas digitales de pago, sino que califica, presenta la oferta, resuelve objeciones y captura los datos completos de despacho (Nombre, Teléfono, Dirección exacta, Ciudad/Localidad, Producto y Cantidad) confirmando el pedido para Smart Logistics Solution.

## Decisiones Técnicas

### 1. Composición de Servicios (Docker Compose)
- **`evolution-api` (v2.x):** Servicio sidecar que gestiona la sesión de WhatsApp Web y despacha eventos webhook al agente.
- **`edge-sales-agent`:** Runtime Node.js/TypeScript (o Python FastAPI) con Gemini 1.5 Flash y SQLite WAL local.
- **Punto de Montaje de Memoria:** `D:/EquipoDev-Memoria` montado en el contenedor para persistencia dual.

### 2. Flujo de Ventas Adaptado a Smart Logistics Solution
- FSM:
  1. `SALUDO_CALIFICACION`: Bienvenida y evaluación de interés.
  2. `PRESENTACION_OFERTA`: Beneficios y precio del producto activo.
  3. `MANEJO_OBJECIONES`: Soporte y confianza (garantía de pago seguro al recibir con Smart Logistics Solution).
  4. `CAPTURA_PEDIDO_LOGISTICA`: Solicitud y validación de datos de envío (Nombre, Teléfono de contacto, Dirección completa, Referencias, Ciudad).
  5. `CONFIRMACION_ORDEN`: Emisión de número de pedido, registro en Obsidian y notificación de despacho.

### 3. Persistencia en Obsidian
- Leads: `<vault>/Proyectos/<producto>/Ventas/Leads/<telefono_e164>.md`
- Órdenes: `<vault>/Proyectos/<producto>/Ventas/Ordenes/<orden_id>.md`
- Conexión: Obsidian REST API (`http://127.0.0.1:27123`) con fallback a Filesystem directo.

### 4. Desacoplamiento TÊTE 360
- Blackboard en Markdown en Obsidian.
- API Inbound en puerto `8000`: `POST /api/v1/product/assign`, `GET /api/v1/leads`, `GET /healthz`.

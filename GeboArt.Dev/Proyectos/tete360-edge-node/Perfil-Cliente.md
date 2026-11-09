---
tipo: diagnostico-revelacion
proyecto: "tete360-edge-node"
fecha_creacion: "2026-11-06T11:48:00-04:00"
orquestador: "operations-director (AI COO)"
especialistas:
  - "Software Architect"
  - "Strategy Consultant"
gobernanza: "Nivel 1 (Diagnóstico Autónomo)"
tags: ["tete360", "origen", "respira", "revelacion", "edge-node", "whatsapp", "ventas"]
---

# 📋 Diagnóstico 360° y Revelación: Asistente de Ventas WhatsApp Desacoplado

## 1. Resumen Ejecutivo de la Iniciativa
El proyecto **`tete360-edge-node`** se concibe como un **nodo periférico autónomo (Edge Node)** capaz de ejecutar un agente asistente de ventas conversacionales por WhatsApp. Su propósito principal es gestionar el ciclo completo de ventas (captura, calificación, presentación de catálogo, manejo de objeciones y generación de checkout) para cualquier producto o proyecto asignado dinámicamente, documentando cada interacción en tiempo real dentro de la **Memoria Colectiva (Obsidian)**.

El requerimiento central exige una arquitectura **integrada pero no ligada (Loose Coupling)** con el ecosistema central de TÊTE 360, permitiendo que el nodo opere de forma 100% independiente sin generar acoplamientos rígidos o dependencias monolíticas.

---

## 2. Diagnóstico del Estado Actual del Repositorio (`tete360-edge-node`)
- **Infraestructura Base:** Dispone de un esqueleto de Docker Compose montando `openclaw/openclaw:latest` con límites de memoria para hardware edge (ARM64 SBC / Raspberry Pi o mini PC x86_64 con `mem_limit: 1024m` y `NODE_OPTIONS=--max-old-space-size=512`), optimización SQLite WAL y swap SSD.
- **Brechas Críticas Identificadas:**
  1. *Sin Gateway WhatsApp:* Falta el servicio de conexión y recepción de webhooks de mensajería (Evolution API v2 o WhatsApp Cloud API).
  2. *Sin Motor de Ventas Conversacional:* No cuenta con lógica de máquina de estados de venta, prompts adaptativos por catálogo ni gestión de objeciones.
  3. *Persistencia Local Aislada:* El volumen de Obsidian apuntaba a un directorio local aislado dentro del contenedor (`~/openclaw-data/obsidian`) sin puente activo hacia la Bóveda Corporativa real (`D:/EquipoDev-Memoria`) ni soporte para la Obsidian Local REST API.
  4. *Ausencia de Contratos de Desacoplamiento:* No existen endpoints REST declarativos para inyectar catálogos ni webhook outbox para eventos.

---

## 3. Modelo Comercial de Ventas Conversacionales (Chat Commerce)

### Embudo de Conversión en 5 Pasos
1. **Bienvenida Contextualizada:** Hook inmediato (< 60s) reconociendo canal de origen (anuncio, web o referido) y planteando pregunta orientada al dolor.
2. **Calificación ICP (SPIN / BANT Chat):** 2 a 3 preguntas estratégicas para evaluar urgencia, necesidad y presupuesto antes de saturar al canal.
3. **Presentación de Oferta (UVP Dinámica):** Entrega de micro-copys persuasivos basados en la propuesta de valor del producto activo (sin PDFs fríos).
4. **Manejo Dinámico de Objeciones:** Resolución automática de dudas de precio, soporte y confianza mediante base de conocimiento del producto, con disparador de `Hand-off Humano` si se requiere.
5. **Cierre y Transacción:** Generación dinámica de checkout / enlace de pago (Stripe, Mercado Pago o pasarela configurada) y acompañamiento en línea.

### Parametrización Dinámica por Catálogo
El agente no requiere reprogramación al cambiar de producto. Utiliza manifiestos declarativos en YAML/JSON (`config/products/<id-producto>.yaml`) con:
- Identificador y UVP central.
- Planes, precios, moneda y políticas de descuento.
- Buyer persona y tono de voz.
- Matriz de preguntas frecuentes (FAQ) y objeciones comunes.
- Hook de generación de pagos y criterios de calificación.

---

## 4. Arquitectura de Desacoplamiento ("Integrado pero no Ligado")

```mermaid
flowchart LR
    WA["WhatsApp\n(Cliente)"] <--> GW["Gateway WhatsApp\n(Evolution API / Cloud API)"]
    GW <--> Engine["Runtime Agente Ventas\n(FSM + Gemini Flash)"]
    Engine <--> Cat["Catálogo Activo\n(YAML / Markdown)"]
    Engine --> ObsAdapter["Adaptador Dual Obsidian\n(REST API :27123 + Filesystem)"]
    
    subgraph Memoria["Bóveda Obsidian (Fuente Única)"]
        ObsAdapter --> Vault["D:/EquipoDev-Memoria\nProyectos/<producto>/Ventas/"]
    end

    subgraph TETE360["TÊTE 360 Core"]
        Vault -.->|"Lectura Asíncrona (Blackboard)"| COO["AI COO / TÊTE 360"]
        Engine <-.->|"REST / Webhooks Opcionales (:8000)"| COO
    end
```

### Los 3 Niveles de Desacoplamiento
1. **Desacoplamiento a Nivel de Datos (Blackboard Pattern en Obsidian):** El agente persiste leads y transacciones en Markdown dentro de la bóveda compartida. TÊTE 360 lee e interpreta métricas de forma asíncrona. Si TÊTE 360 está inactivo o apagado, el nodo sigue vendiendo y registrando sin interrupción.
2. **Desacoplamiento a Nivel de API (Event-Driven & Outbox Pattern):** El nodo expone endpoints REST en el puerto `8000` (`POST /api/v1/product/assign`, `GET /api/v1/leads`, `GET /healthz`). Emite webhooks opcionales hacia TÊTE 360 con cola de reintentos local en SQLite si el receptor no responde.
3. **Desacoplamiento de Runtime e Infraestructura:** El edge node corre en su propio contenedor Docker independiente, sin compartir librerías ni memoria con el core de Tête.

---

## 5. Convención de Documentación en la Memoria Colectiva

- **Ubicación de Leads:** `<vault>/Proyectos/<producto>/Ventas/Leads/<telefono_e164>.md`
- **Estados del Pipeline:** `Descubrimiento` ➔ `Calificado` ➔ `Oferta Enviada` ➔ `Ganado` ➔ `Perdido`.
- **Adaptador Dual:**
  1. *Primario:* Obsidian Local REST API (`http://127.0.0.1:27123` o `host.docker.internal:27123`).
  2. *Fallback:* Escritura directa por Filesystem al volumen montado de `D:/EquipoDev-Memoria`.

---

## 6. Plan Técnico de Habilitación

1. **Fase 1 (Gateway WhatsApp):** Incorporar microservicio Evolution API v2 o puente Webhook oficial en `docker-compose.yml` y mapear volumen a `D:/EquipoDev-Memoria`.
2. **Fase 2 (Motor de Ventas & Catálogo):** Implementar el servicio del agente conversacional con máquina de estados y cargador dinámico de productos.
3. **Fase 3 (Adaptador Dual Obsidian):** Crear el cliente de sincronización con REST API y filesystem fallback.
4. **Fase 4 (Contratos REST / Webhooks):** Implementar `/api/v1/product/assign` y sistema de eventos desacoplado con Outbox SQLite.
5. **Fase 5 (Validación & QA):** Pruebas de estrés de memoria (1GB RAM) y auditoría de notas en Obsidian.

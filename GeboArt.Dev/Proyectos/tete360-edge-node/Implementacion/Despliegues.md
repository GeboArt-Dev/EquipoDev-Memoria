---
tipo: registro-despliegue
proyecto: "tete360-edge-node"
ambiente: "Producción (Edge SBC - Raspberry Pi 3 B+)"
host_objetivo: "startling0018@office-admin-server.local"
fecha: "2026-11-08"
hora: "01:36:00 -04:00"
autor: "Backend Developer (TÊTE 360)"
gobernanza: "Nivel 3 (Aprobación CEO Formalizada)"
version: "1.0.0"
rama: "production"
commit_base_fase1: "32229ed9fe19072e8e4b1b390b25eb3e7b81dac9"
commit_head_produccion: "731a901"
estado: "Exitoso"
tags: ["despliegue", "produccion", "raspberry-pi", "edge-node", "docker-compose", "fase-1", "evolution-api"]
---

# Registro de Despliegue a Producción: TÊTE 360 Edge Sales Agent (Fase 1)

## 1. Resumen Ejecutivo
Despliegue formal en producción del stack **TÊTE 360 Edge Node** ejecutado sobre el SBC Raspberry Pi 3 B+ (`office-admin-server.local`) tras la aprobación de Gobernanza Nivel 3 emitida por la CEO.

Todos los componentes de la arquitectura desacoplada estipulada en el [ADR 001](ADR-001-Arquitectura-Agente-Ventas-Desacoplado.md) se encuentran compilados, desplegados y operando en estado **HEALTHY (Saludable)**.

---

## 2. Metadatos de Git & Repositorio
- **Repositorio:** `https://github.com/GeboArt-Dev/tete360-edge-node.git`
- **Rama:** `production`
- **Commit Fase 1:** `32229ed` (`feat(edge-sales-agent): implementacion fase 1 - keyed mutex queue, resilient dual persistence and webhook decoupling`)
- **Commit HEAD Producción:** `731a901` (`fix(docker): use wget for evolution-api healthcheck`)
- **Tests Unitarios Previos:** 28/28 tests aprobados (10 suites, 100% pass, 0 fail).

---

## 3. Topología de Contenedores en Raspberry Pi (ARM64)
| Contenedor | Imagen | Puerto Host | Estado de Salud | Propósito |
| :--- | :--- | :--- | :--- | :--- |
| `tete360_sales_agent` | `tete360-edge-node-edge-sales-agent` (Node.js 22 Alpine) | `8000:8000` | **healthy** (Up >1m) | Motor FSM, Gemini 1.5 Flash, Keyed Mutex Queue, Persistencia Dual Obsidian |
| `evolution_api_server` | `evoapicloud/evolution-api:v2.2.3` | `8080:8080` | **healthy** (Up >2m) | Conector Sidecar WhatsApp Web (Baileys v2) |
| `evolution_postgres` | `postgres:16-alpine` | `5432` (interno) | **healthy** (Up >5m) | Persistencia local ligera Prisma para sesiones y metadatos Evolution |

---

## 4. Evidencia de Verificación Post-Despliegue (Smoke Test)

### 4.1. Sondeo `/healthz` Remoto (`http://office-admin-server.local:8000/healthz`)
```json
{
  "status": "healthy",
  "timestamp": "2026-11-08T05:35:45.719Z",
  "service": "tete360-edge-node",
  "version": "1.0.0",
  "activeProduct": "ejemplo-producto",
  "evolutionApi": {
    "url": "http://evolution-api:8080",
    "instance": "tete360-sales",
    "status": {
      "connected": false,
      "state": "unreachable",
      "status": 404
    }
  },
  "obsidian": {
    "vaultPath": "/workspace/obsidian",
    "restApiUrl": "http://127.0.0.1:27123"
  }
}
```

### 4.2. Logs de Arranque del Agente (`tete360_sales_agent`)
```text
[BOOTSTRAP] Catálogo activo cargado: "Smart Cleaner Pro 360" (ejemplo-producto)
🚀 [TÊTE 360 Edge Sales Agent] Escuchando en http://0.0.0.0:8000
📡 [Evolution API Target] http://evolution-api:8080 (Instancia: tete360-sales)
🧠 [Obsidian Memoria] Vault: /workspace/obsidian | REST API: http://127.0.0.1:27123
```

### 4.3. Logs de Evolution API v2 (`evolution_api_server`)
```text
✔ Generated Prisma Client (v6.3.0) to ./node_modules/@prisma/client
Prisma generate succeeded
[Evolution API] v2.2.3 - Module - ON 
[Evolution API] v2.2.3 - Repository:Prisma - ON 
{"status":200,"message":"Welcome to the Evolution API, it is working!","version":"2.2.3","clientName":"evolution_exchange"}
```

---

## 5. Próximos Pasos Operativos
1. **Vinculación de WhatsApp Web por QR:** Acceder al endpoint de Evolution API o panel para escanear el QR y conectar la línea comercial de ventas.
2. **Validación de Conversaciones Reales:** Envío de primer lead de prueba para registrar orden automática en Smart Logistics Solution.

---
title: "Implementación Técnica Fase 1: Resiliencia, Keyed Mutex y Timeouts en tete360-edge-node"
date: 2026-11-08
author: "Backend Developer (Equipo-Dev TÊTE 360)"
status: "Completado - Listo para QA y Revisión"
tags:
  - "backend"
  - "implementacion"
  - "resiliencia"
  - "fase1"
  - "tete360"
---

# 🛠️ Informe de Implementación Técnica Fase 1: tete360-edge-node

## 1. Resumen Ejecutivo
En cumplimiento de la Hoja de Ruta de Mejoras (Fase 1) documentada en `Diagnostico-y-Mejoras-Plataforma.md`, se ejecutó la estabilización y desacoplamiento del nodo de borde (`tete360-edge-node`). Las intervenciones eliminan de raíz las respuestas duplicadas de WhatsApp ante reintentos de Evolution API, conexiones colgadas con Gemini API y la pérdida de mensajes por condiciones de carrera en el almacenamiento dual Markdown.

---

## 2. Modificaciones Arquitectónicas Implementadas

### 2.1 Desacoplamiento de Webhook con Keyed Mutex por Teléfono
- **Módulo Creado:** `src/sales/queue.js` (`KeyedMessageQueue`).
- **Comportamiento:**
  - `POST /webhook/evolution` responde **HTTP 200 `{ status: "queued", phone, messageId }` de forma inmediata (< 5ms)** a Evolution API v2, evitando reintentos por timeout HTTP.
  - El procesamiento conversacional (`SalesEngine.handleIncomingMessage`) y el envío de respuestas WhatsApp se encolan con un **Keyed Mutex por número de teléfono (`phone`)**.
  - Los mensajes provenientes del mismo teléfono se procesan estrictamente en orden **FIFO**, garantizando la coherencia de estado de la máquina FSM y el catálogo. Mensajes de distintos teléfonos se ejecutan concurrentemente en paralelo.

### 2.2 Control de Latencia y AbortController en Gemini API
- **Archivo Modificado:** `src/sales/engine.js` (`processWithGemini`).
- **Comportamiento:**
  - Se configuró `AbortController` con un timeout estricto de **8000ms** (`this.geminiTimeoutMs`, configurable por entorno o tests).
  - En caso de excederse el umbral o fallar la red, la solicitud es abortada de forma no bloqueante, se emite una advertencia estructurada en consola (`[SalesEngine] Timeout (8000ms) excedido...`) y el flujo pasa inmediatamente al motor determinista `fallbackEngine`, evitando colgar el proceso o la cola del cliente.

### 2.3 Persistencia Resiliente y Mutex por Archivo en Memoria Dual
- **Archivos Modificados:** `src/obsidian/persistence.js` y `src/sales/engine.js`.
- **Comportamiento:**
  - **Eliminación de doble escritura:** `SalesEngine` consolidó las dos llamadas consecutivas a `saveLead` en una **única operación atómica** utilizando el nuevo payload `nuevosMensajes: [{ emisor: 'cliente' }, { emisor: 'agente' }]`.
  - **Keyed File Lock (`withFileLock`):** `ObsidianDualPersistence` ahora implementa un candado asíncrono secuencial por ruta de archivo (`relativePath`), protegiendo lecturas y escrituras simultáneas sobre el mismo Lead contra condiciones de carrera (`read-modify-write`).
  - **Preservación no destructiva de Frontmatter:** Las actualizaciones parciales conservan campos existentes (`nombre`, `direccion`, `ciudad`, `cantidad_solicitada`, `total_estimado`, etc.) evitando sobreescrituras accidentales con valores default.
  - **Observabilidad de errores:** Se erradicaron los bloques `catch {}` mudos; cualquier fallo de red en la REST API de Obsidian o I/O en filesystem emite advertencias detalladas (`[Obsidian REST]` y `[Obsidian FS]`).

---

## 3. Pruebas Automatizadas y Verificación

Se añadieron tests de integración y unidad en `tests/phase1_improvements.test.js` y `tests/server.test.js`.

### Cobertura de Verificación:
1. **Keyed Mutex FIFO:** Verificación de orden secuencial estricto en tareas para el mismo teléfono vs concurrencia en teléfonos distintos.
2. **AbortController Gemini:** Simulación de latencia con aborto garantizado a los 60ms y recuperación inmediata mediante motor determinista.
3. **Escrituras Concurrentes Simultáneas:** 4 llamadas concurrentes a `saveLead` sobre el mismo lead garantizan preservación total de los 4 mensajes en el historial.
4. **Webhook Asíncrono:** Verificación de respuesta HTTP 200 instantánea y ejecución en background de la cola de ventas.

### Resultado de la Suite de Pruebas:
```
ℹ tests 28
ℹ suites 10
ℹ pass 28
ℹ fail 0
ℹ cancelled 0
ℹ duration_ms 6188.8ms
```
100% de los tests unitarios e integrales aprobados sin regresiones.

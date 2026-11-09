---
tags: [tete360-edge-node, qa]
proyecto: "tete360-edge-node"
feature: "Agente de Ventas WhatsApp Edge Node"
fecha: "2026-11-06"
evaluador: "QA Engineer (TÊTE 360)"
resultado_global: "APROBADO"
tests_ejecutados: 19
tests_pasados: 19
tests_fallidos: 0
cobertura: "100%"
---

# QA - Certificación de Agente de Ventas WhatsApp en Edge Node

Enlace al Proyecto: [[tete360-edge-node]]
Referencia de Arquitectura: [[ADR-001-Arquitectura-Agente-Ventas-Desacoplado|ADR-001]]

## 1. Resumen de Ejecución y Entorno de Pruebas

- **Entorno:** Node.js v22.12.0 (Windows / ARM64 cross-compatible ESM)
- **Suite de Pruebas:** Node.js native test runner (`node --test tests/**/*.test.js`)
- **Estado de Ejecución:** 19/19 pruebas superadas satisfactoriamente (0 fallas, 0 canceladas, 0 omitidas).
- **Tiempo total de ejecución:** 3.38 segundos.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin vs Tests)

| Criterio Gherkin | Test Asociado | Resultado (OK / FALLA) |
| :--- | :--- | :--- |
| **Dado** un payload webhook entrante de Evolution API v2, **cuando** contiene un mensaje de texto estándar de un cliente, **entonces** normaliza extrayendo teléfono, nombre y texto. | `tests/evolution.test.js` > *debe parsear un payload webhook estándar de Evolution API v2* | **OK** |
| **Dado** un mensaje de WhatsApp largo o con formato enriquecido, **cuando** el payload contiene `extendedTextMessage`, **entonces** extrae el contenido completo sin pérdidas ni truncamientos. | `tests/evolution.test.js` > *debe parsear mensajes extendidos (extendedTextMessage)* | **OK** |
| **Dado** un mensaje originado por la propia instancia del bot (`fromMe: true`), **cuando** es recibido por el conector, **entonces** se marca correspondientemente para evitar bucles de eco. | `tests/evolution.test.js` > *debe ignorar mensajes enviados por el propio bot (fromMe: true)* | **OK** |
| **Dado** un mensaje proveniente de un grupo de WhatsApp (`@g.us`) o broadcast, **cuando** es procesado, **entonces** el conector lo descarta retornando `null`. | `tests/evolution.test.js` > *debe ignorar mensajes provenientes de grupos de WhatsApp (@g.us)* | **OK** |
| **Dado** un archivo de catálogo YAML existente en `config/products`, **cuando** es solicitado por el cargador, **entonces** se valida el esquema, precios y promociones en memoria. | `tests/catalog.test.js` > *debe cargar el catálogo de ejemplo-producto exitosamente* | **OK** |
| **Dado** el parámetro de configuración de producto activo, **cuando** se consulta el catálogo por defecto, **entonces** se devuelve la instancia cacheada correspondiente. | `tests/catalog.test.js` > *debe obtener el catálogo activo por defecto* | **OK** |
| **Dado** el directorio `config/products`, **cuando** se listan los catálogos disponibles, **entonces** retorna la lista de identificadores válidos. | `tests/catalog.test.js` > *debe listar los catálogos disponibles en config/products* | **OK** |
| **Dado** un identificador de catálogo no existente, **cuando** se intenta cargar, **entonces** lanza un error controlado de archivo no encontrado. | `tests/catalog.test.js` > *debe lanzar error cuando un catálogo no existe* | **OK** |
| **Dado** un cliente que saluda o consulta precios, **cuando** interactúa por primera vez, **entonces** el agente responde cordialmente y presenta la oferta indicando que la empresa de logística lo contactará para coordinar la entrega (sin revelar la marca externa). | `tests/fsm_engine.test.js` > *debe responder al saludo inicial y presentar la oferta sin revelar el operador logístico* | **OK** |
| **Dado** un cliente con objeciones sobre estafas o desconfianza de pago previo, **cuando** plantea la duda, **entonces** el agente refuerza la garantía de cero riesgo, cobro en mano al recibir y contacto de la empresa de logística sin exponer marcas terceras. | `tests/fsm_engine.test.js` > *debe manejar objeciones sobre desconfianza o estafas sin revelar el operador logístico* | **OK** |
| **Dado** un cliente interesado en comprar, **cuando** confirma su intención, **entonces** el agente solicita sistemáticamente nombre, ciudad, dirección exacta, referencia y cantidad para coordinar con la logística. | `tests/fsm_engine.test.js` > *debe solicitar datos de envío para coordinar con la empresa de logística sin revelar el operador* | **OK** |
| **Dado** que el cliente provee sus datos de despacho completos, **cuando** el motor valida la información, **entonces** emite respuesta confirmando contacto de la empresa de logística y genera internamente la orden para *Smart Logistics Solution* persistida en Obsidian. | `tests/fsm_engine.test.js` > *debe confirmar la orden indicando contacto de logística y rotular internamente Smart Logistics Solution en Obsidian* | **OK** |
| **Dado** que la REST API de Obsidian no está disponible, **cuando** se registra un lead nuevo, **entonces** ejecuta fallback transparente al sistema de archivos creando el archivo Markdown con frontmatter estructurado. | `tests/obsidian.test.js` > *debe persistir un lead nuevo en filesystem con fallback exitoso* | **OK** |
| **Dado** un lead existente en la bóveda, **cuando** ocurre una nueva interacción, **entonces** actualiza el archivo anexando la respuesta del bot en el historial conversacional. | `tests/obsidian.test.js` > *debe actualizar el lead agregando la respuesta del bot* | **OK** |
| **Dado** un pedido cerrado, **cuando** se guarda la orden de compra, **entonces** emite un identificador único con prefijo `ORD-`, asociando internamente el operador logístico `Smart Logistics Solution` y el método `contra-entrega`. | `tests/obsidian.test.js` > *debe persistir una orden de compra para Smart Logistics Solution* | **OK** |
| **Dado** el servidor Express desacoplado, **cuando** se consulta la sonda `GET /healthz`, **entonces** responde HTTP 200 con estado `healthy` y telemetría de subsistemas. | `tests/server.test.js` > *GET /healthz debe responder 200 con estado healthy* | **OK** |
| **Dado** el endpoint `POST /api/v1/product/assign`, **cuando** se recibe una solicitud con un producto válido, **entonces** cambia en caliente el catálogo activo sin reinicio. | `tests/server.test.js` > *POST /api/v1/product/assign debe cambiar el producto activo* | **OK** |
| **Dado** el endpoint `POST /api/v1/chat/test`, **cuando** se envía un mensaje de simulación directa sin pasar por WhatsApp, **entonces** ejecuta el ciclo conversacional y retorna la respuesta generada. | `tests/server.test.js` > *POST /api/v1/chat/test debe simular un mensaje de cliente y devolver respuesta* | **OK** |
| **Dado** el endpoint `GET /api/v1/leads`, **cuando** se solicitan los prospectos de un producto, **entonces** lista los leads almacenados en Markdown. | `tests/server.test.js` > *GET /api/v1/leads debe listar los leads registrados* | **OK** |

---

## 3. Verificación de Despliegue e Infraestructura SBC (Raspberry Pi)

- **Docker Compose:** Configuración multi-contenedor con límites de memoria para hardware SBC (`mem_limit: 512m` para el agente, `mem_limit: 384m` para Evolution API).
- **Scripts de Automatización:**
  - `scripts/deploy_pi.ps1`: Validado para ejecución remota vía SSH/SCP hacia `startling0018@office-admin-server.local`.
  - `scripts/deploy_pi.sh`: Validado con flags de seguridad POSIX (`set -euo pipefail`) y sincronización rsync.
  - `scripts/configure_ssd_swap.sh`: Provisión de 4 GB de Swap en SSD USB para mitigar caídas OOM en la Raspberry Pi 3 B+.
  - `scripts/healthcheck.sh`: Verificación CLI de sondas HTTP en puerto 8000.

---

## 4. Registro de Bugs y Defectos

| ID | Descripción / Pasos para Reproducir | Comportamiento Esperado | Comportamiento Obtenido | Severidad | Estado |
| :---: | :--- | :--- | :--- | :---: | :---: |
| - | Ningún defecto crítico o funcional detectado en la suite de pruebas ni en la inspección estática de código. | Cero regresiones | 100% pruebas superadas | Ninguna | Resuelto |

---

## 5. Veredicto Final

# **APROBADO**

La implementación del proyecto `tete360-edge-node` cumple en su totalidad con los requerimientos, contratos de API y reglas de negocio estipuladas en ADR-001. La arquitectura desacoplada, la persistencia dual en Obsidian, el modelo de cobranza en destino con Smart Logistics Solution y los mecanismos de despliegue en Raspberry Pi se encuentran listos para revisión y pase a producción.

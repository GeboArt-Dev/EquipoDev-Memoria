---
tags: [geboart-dev, decision]
---

# Decisión: sin atribución a Claude en git

- **Fecha**: 2026-10-23 (pedido del dueño)
- **Alcance**: todos los repositorios de GeboArt.Dev

Ni los commits ni los PR mencionan a Claude:
- en los commits no va el trailer `Co-Authored-By: Claude …`;
- en las descripciones de PR no va la línea "🤖 Generated with Claude Code".

El único autor en GitHub es GeboArt.

**Por qué:** el dueño quiere que el historial de GitHub muestre solo a GeboArt como autor. Esta preferencia tiene prioridad sobre las líneas de atribución que sugiere el entorno.

**Cómo aplicarla:**
- Escribir los mensajes de commit y las descripciones de PR sin líneas de atribución.
- Si un commit sin publicar lleva el trailer, reescribirlo antes del push.
- Nunca reescribir historia ya publicada sin preguntar. Si una rama publicada contiene atribución, publicar una versión limpia con otro nombre y avisar al dueño.

Guía: [[GeboArt.Dev/Guía de trabajo para agentes]]

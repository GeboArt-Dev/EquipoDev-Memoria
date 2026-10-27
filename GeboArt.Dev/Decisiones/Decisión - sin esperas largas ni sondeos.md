---
tags: [geboart-dev, decision]
---

# Decisión: sin esperas largas ni sondeos

- **Fecha**: 2026-10-25 (pedido del dueño)
- **Alcance**: todos los proyectos de GeboArt.Dev

No hay que esperar a que termine un CI o un deploy (`gh pr checks --watch`, consultas repetidas, bucles de espera) ni repetir una verificación ya hecha. Se comprueba **una sola vez**, se informa del estado y el dueño decide cuándo seguir.

**Por qué:** el dueño interrumpió una sesión porque parecía un bucle que gastaba tokens.

**Cómo aplicarla:** si el CI sigue en curso, informar "pendiente" y terminar el turno. Las verificaciones deben ser breves y agrupadas en un solo comando.

Guía: [[GeboArt.Dev/Guía de trabajo para agentes]]

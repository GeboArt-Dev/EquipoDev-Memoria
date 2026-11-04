---
tags: [geboart-dev, decision]
---

# Decisión: usar siempre los subagentes del equipo

- **Fecha**: 2026-11-03 (pedido del dueño)
- **Alcance**: todos los proyectos de GeboArt.Dev

En los flujos del equipo (`/devfix`, `/dev`, `/feature`), el orquestador delega cada rol en su subagente (`backend-dev`, `frontend-dev`, `qa-engineer`, `code-reviewer`, etc.) aunque la sesión corra en una extensión de IDE. No asume los roles en el hilo principal.

**Por qué:** el dueño lo pidió expresamente tras un `/devfix` del 2026-11-03 que se ejecutó en modo secuencial dentro de la sesión.

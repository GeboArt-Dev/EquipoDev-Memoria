---
tags: [GeboArtDev, decision]
---
# Decisión del dueño: aprobación del ADR 001 (2026-11-29)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · ADR: [[ADR 001 - implementacion reposicionamiento FDE]]

1. **ADR 001: APROBADO**, incluida la instalación del mu-plugin temporal `gad-fde-bridge.php`. Caduca el 2027-01-31 y se retira al terminar (G3).
2. **Acceso a archivos:** el mu-plugin lo **sube el dueño** a `wp-content/mu-plugins/` desde el gestor de archivos del hosting. El equipo le entrega el archivo listo. No hay acceso por SSH ni SFTP.
3. **Respaldo:** el dueño hará un **respaldo completo del hosting** (archivos + base de datos) **antes de publicar**. El equipo, por su parte, respalda en JSON cada página que toque.
4. Siguen pendientes las compuertas G1 (aprobar cada vista previa, el menú y el eslogan) y G2 (ventana de publicación).

## Decisiones tras QA RECHAZADO (2026-11-29)
5. **Timeline de Sobre mí: SE CONSERVA CON LOS NOMBRES REALES** de empresas e instituciones, porque es el historial verdadero del dueño. Es una excepción explícita a la regla "sin nombres propios", que se mantiene para la marca. Solo se corrigen la ortografía y el HTML/CSS inválido.
6. **Contratar: SIN FORMULARIO.** Quedan la agenda, WhatsApp, el teléfono y los correos.

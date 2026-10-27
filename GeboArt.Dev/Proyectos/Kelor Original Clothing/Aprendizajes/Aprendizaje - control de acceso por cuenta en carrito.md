---
tags: [kelor, aprendizaje]
tipo: aprendizaje
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Aprendizaje: control de acceso por cuenta en el carrito

Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cupon-sesion-y-acceso-carrito-cuenta]].

- **Validar después de resolver**: un guard sobre el valor del request no basta si luego la búsqueda lo transforma (expandir `CT…` a sus dígitos, fallbacks por sufijo). Hay que re-evaluar el acceso sobre el identificador ya resuelto, justo antes de leer, copiar, vaciar o cobrar.
- **Formatos estrictos**: tratar como invitado solo lo que cumple el formato real (`^CT\d{4,}$`); un prefijo laxo ("empieza por CT") abre bypasses.
- **La identidad sale del JWT**, nunca de `CLIENTE_ID`, correo o cookies del request. Un cliente existente sin sesión debe iniciar sesión.
- **Las respuestas de denegación no deben parecer datos**: el frontend no debe adoptar `data=[]` de un `SESION_REQUERIDA` (antes provocaba borrar y reinsertar el carrito remoto).
- **Revisar SQL concatenado al tocar un endpoint**: la inyección del contador del carrito llevaba años y apareció al revisar el guard.
- **Recursos de un solo uso (cupones)**: consumo atómico con índice único + idempotencia por pedido; no reservar en la preparación del pago.

Proyecto: [[KOC]]

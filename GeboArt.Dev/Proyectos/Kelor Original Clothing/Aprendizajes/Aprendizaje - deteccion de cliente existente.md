---
tags: [kelor, aprendizaje]
tipo: aprendizaje
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Aprendizaje: detección de cliente existente

Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - registro-web-cliente-duplicado]].

- **Una consulta de "activos" no sirve para decidir si alguien existe**: un filtro `ACTIVO=1` o un INNER JOIN a tablas auxiliares esconde filas reales y provoca duplicados. La comprobación de existencia debe leer todas las filas no anuladas, sin joins.
- **Una sola fuente de identidad por flujo**: si la clasificación y la verificación OTP usan consultas distintas, un cliente puede quedar en un bucle (OTP → "crear cuenta" → "activar cuenta"). Todos los pasos del mismo flujo deben leer la misma fuente con el mismo orden de preferencia.
- **Estado ≠ existencia**: un inactivo existe (bloquea el INSERT) pero nunca habilita OTP ni cuenta web; lo resuelve un asesor.
- **Fallar cerrado en altas**: si la consulta de existencia falla, no tratarlo como "no existe" (eso inserta). Devolver un JSON genérico y registrar la excepción sin datos personales.
- **No devolver datos personales antes del OTP** (dirección, y a revisar nombre y código).
- **Las comparaciones de texto crudo no detectan formatos distintos de teléfono**; normalizar antes de comparar.

Proyecto: [[KOC]]

---
tags: [smart-logic-solutions, review]
---
# Review - XSS consulta de entregas 234

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix: [[Proyectos/Smart Logic Solutions/Fixes/Fix - XSS consulta de entregas 234]] · QA: [[Proyectos/Smart Logic Solutions/QA/QA - XSS consulta de entregas 234]]

**Veredicto: APROBADO** (0 bloqueantes). Pruebas: JS 1121/1121, C# 2829/2829.

## Seguridad
- Las 6 tablas (Home_A: consulta y asignación de entregas y envíos; Home_E: dos consultas) escapan CLIENTE, DIRECCION, DELIVERY_NOMBRE, NFACTURA, FECHA, ESTADO_FECHA y EMPRESA con `HE_Esc` solo en display. En sort, filter y type devuelven el dato crudo.
- Sin interpolaciones de fila sin escapar (la prueba S6 lo vigila).
- Atributos entre comillas con `HE_Esc`.
- Eliminados los `onclick` con JSON de la fila.
- Sin escape doble.

## Regresiones
No se encontraron:
- Manejador delegado `.off/.on` con namespace, sin duplicados.
- `responsive: false`, así que `row(closest('tr'))` es correcto.
- Sin exportación a ficheros.

## Hallazgos y resolución
- **[Mayor] Categoría nueva `seguridad` en novedades.** Aceptada: el dueño pidió expresamente que el fix se vea con una etiqueta de seguridad coherente en las novedades.
- **[Menor] README decía que FECHA no se escapaba.** Corregido.
- **[Menor] «Dónde:» de la nota demasiado estrecho.** Cambiado a «Inicio › Consultas y asignación».
- **[Menor] Test de Notas fijaba la versión 2.22.3.** Ahora busca la nota de seguridad vigente, sin fijar versión (regla de AGENTS.md).
- **[Menor] Rama un commit por detrás de development (release 2.22.2).** Se resuelve con `git pull` antes del commit.

## Pendiente
Validar el formato de FECHA en servidor (CN_Factura_Delivery), fuera de este fix.

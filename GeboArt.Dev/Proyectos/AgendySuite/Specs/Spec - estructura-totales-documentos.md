---
tags: [AgendySuite, spec]
fecha: 2026-11-25
estado: Alcance solicitado por el usuario
---
# Estructura de totales de documentos
Proyecto: [[AgendySuite]]

## Alcance autorizado
Presentar en cotizaciones y facturas, edici?n y visualizaci?n documental, el resumen ordenado: Subtotal bruto; Descuento (porcentaje efectivo) con importe negativo; separador; Subtotal con descuento; ITBIS (tasa real) con importe positivo; separador; TOTAL A PAGAR. Extender a creaci?n y vista p?blica/PDF cuando compartan el mismo resumen para mantener coherencia con la funcionalidad existente.

## Aceptaci?n
- Caso de referencia: subtotal 99,000.00, descuento 60,000.00 (60.61%), neto 39,000.00, ITBIS 18% 7,020.00 y total 46,020.00; son datos de ejemplo, nunca constantes.
- Importes alineados a la derecha con cifras tabulares, etiquetas a la izquierda y sin recortes en m?vil o impresi?n.
- Etiqueta de ahorro/descuento verde; cantidad restada gris; total final morado acorde a la consola existente. Signos y etiquetas garantizan comprensi?n sin color.
- Tasa de ITBIS debe reflejar datos reales; no afirmar 18% en documentos exentos o mixtos. Ceros y base cero deben ser estables y no mostrar NaN/Infinity.
- Conservar moneda del documento, c?lculos fiscales, impuestos, total persistido, footer y notas existentes. No modificar backend, contratos o esquema salvo necesidad demostrada y autorizada por alcance.
- Verificaci?n de componentes/rutas afectadas, lint y build; declarar por separado validaci?n visual real y checks est?ticos.

## Contexto vigente
Existen cambios previos sin commit en las siete p?ginas de documentos, utilidades, footer y pruebas. Preservar y extender ese trabajo. Rama Development. Spec anterior: [[Spec - porcentaje-descuento-y-footer-elegante]]. La solicitud actual define expl?citamente estructura y colores, resolviendo esa decisi?n de presentaci?n; no necesita nuevas decisiones comerciales.

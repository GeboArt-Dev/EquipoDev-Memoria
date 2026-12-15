---
tags: [smart-logic-solutions, review]
---
# Review - Pago parcial mensajero 139

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Rama: `fix/139-pago-parcial-mensajero` · Fecha: 2026-12-14 · Rol: code-reviewer

## Veredicto
APROBADO, sin bloqueantes. 2 Mayores y 1 Menor.

## Verificación
- `node --test Tests/Mensajero/`: 59/59. `Tests/Notas`: 42/42. C# 2631 según QA.

## Bien
- `montosDe` (`Mensajero_Pago.js`): pendiente = r2(max(0, TOTAL-PAGO)); PAGO nulo/negativo = 0; sin TOTAL usa COBRAR_CLIENTE; coincide con el SP vigente (043).
- XSS: `htmlCobro` escapa montos; etiquetas fijas.
- Orden de carga de scripts correcto; respaldo si falta `MJ_Pago`.
- `solo-decimales` compatible con `Global.js` y `getVal`; validación 0 < pago < total intacta.
- Reglas AGENTS.md cumplidas; sin secretos; CSS `mj-*` con contraste AA.

## Hallazgos
- **[Mayor] Causa raíz del síntoma no demostrada.** El SP ya descontaba PAGO; si MG-D18995 mostraba el total, probablemente `PAGO = 0` en BD. Comprobar en BD y cómo se registró antes de cerrar #139.
- **[Mayor] Nota sin público Cliente.** El formulario lo usan las empresas: `para: ["Cliente","Interno"]`, "Dónde: Registro de orden › Entrega a domicilio." y subir `NOVEDADES.Cliente`.
- **[Menor] README**: 52550 no se guardaba, se rechazaba; el efecto era no poder poner centavos.

---
tipo: contexto
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, contexto]
adaptado: 2026-10-26
---

# Plan de trabajo - Separacion documentación Frontend (tecnica vs uso)

Fecha: 2026-04-11
Ruta objetivo: `frontend/README.md`

## 1) Contexto observado
- `frontend/README.md` mezcla tres capas:
  - historial tecnico/changelog,
  - guia operativa de uso,
  - contratos de referencia (JSON/endpoints).
- Esta mezcla dificulta mantenimiento, onboarding y lectura rapida.

## 2) Objetivo
Separar claramente documentacion de uso y documentacion tecnica, manteniendo trazabilidad y alineacion con el codigo actual.

## 3) Alcance
- Convertir `frontend/README.md` en indice corto.
- Crear `frontend/README.USO.md` (operacion diaria del frontend).
- Crear `frontend/README.TECNICO.md` (historial tecnico + referencia tecnica).
- Agregar estado de verificacion con fecha en documentacion tecnica.

Fuera de alcance:
- Cambios funcionales de codigo en frontend/backend.
- Cambios en infraestructura o pipelines.

## 4) Criterios de aceptación
- README principal separado y claro.
- README de uso enfocado en ejecucion/operacion (no implementacion interna).
- README tecnico conserva historial y referencias.
- Existe bloque de verificacion con fecha y alcance.

## 5) Pasos de implementacion
1. EXPLORE: inventario de secciones y anclas en codigo.
2. PLAN: registrar este plan y resultado de verificacion en `.workplans`.
3. IMPLEMENT:
   - mover contenido tecnico existente a `README.TECNICO.md`;
   - redactar `README.USO.md`;
   - simplificar `README.md`.
4. VALIDATE: revisar enlaces, estructura y consistencia basica con codigo.

## 6) Riesgos y mitigacion
- Riesgo: sobreprometer verificacion total.
  - Mitigacion: explicitar alcance de verificacion (anclas principales + evidencia estatica).
- Riesgo: perder contexto tecnico historico.
  - Mitigacion: preservar contenido completo en `README.TECNICO.md`.

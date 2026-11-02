---
tipo: fix
proyecto: Tete-Creative-Agency
estado: aprobado
fecha: 2026-10-31
tags: [tete-creative-agency, fix, origen, respira, triage]
---

# Fix: Invocación Inviolable de RESPIRA por Defecto en `/origen` y Soporte de Flag `--no-respira`

## 1. Análisis de Causa Raíz (RCA)
1. **Causa raíz**: El comando `/origen` carecía de una directiva inviolable para invocar obligatoriamente por defecto el ciclo de `/respira` (Etapa R — Revelación), permitiendo que peticiones abiertas saltaran directamente a triage o desarrollo sin diagnóstico previo.
2. **Deficiencia de control**: No existía el modificador `--no-respira` para distinguir un requerimiento de bypass explícito frente al flujo estándar de admisión.
3. **Impacto**: Los requerimientos entrantes no garantizaban que cada rol especialista ejecutara su investigación/diagnóstico antes de consolidar el informe para la CEO.

## 2. Parche y Solución Implementada
- **Comportamiento por Defecto**: Invocación obligatoria e inviolable de `/respira` (Etapa R 360° multi-rol) al ejecutar `/origen <cliente>: <requerimiento>`. Cada especialista genera sus hallazgos y el AI COO (`operations-director`) consolida y refina las salidas en un único informe final.
- **Soporte de Flag `--no-respira`**: Invocación con `/origen --no-respira <cliente>: <requerimiento>` para omitir `/respira` y ejecutar triage directo (`Necesito: ✅ / No necesito: ❌`) hacia flujos específicos (`/dev`, `/devfix`, `/trend-hunter`, `/seo`).
- **Sincronización Total**:
  - `src/marketing/skills/origen/SKILL.md`
  - `src/marketing/agents/operations-director.md`
  - `src/marketing/skills/marketing-rules/SKILL.md`
  - `src/marketing/skills/comandos/SKILL.md`
  - `README.md`

## 3. Verificación de Regresión y Pruebas
- **Test de Regresión**: `tests/tete-team.test.mjs` (`Tête Team: Orquestador /origen invoca por defecto e inviolablemente /respira (Etapa R 360) y soporta flag --no-respira`).
- **Resultado de la Suite**: 98 tests ejecutados, 98 aprobados (100%), 0 fallos, 0 regresiones.
- **Auditoría de Seguridad**: Zero-Secrets confirmado (0 secretos expuestos).
- **Veredicto QA**: APROBADO por `qa-engineer`.
- **Veredicto Code Review**: LISTO PARA MERGE por `code-reviewer`.

---
[[TETE360|Volver a Índice TETE360]]


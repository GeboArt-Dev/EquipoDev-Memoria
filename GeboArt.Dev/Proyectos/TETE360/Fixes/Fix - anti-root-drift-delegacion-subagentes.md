---
tipo: fix
proyecto: TETE360
estado: aprobado
fecha: 2026-11-02
tags: [tete360, fix, subagentes, orquestacion, anti-root-drift, delegacion]
---

# Fix: Protocolo Anti Root-Drift, Despacho Inmediato Paso 0 y Prohibición de Simulación Textual de Subagentes

## 1. Análisis de Causa Raíz (RCA)
1. **Deriva de Hilo Raíz (Root-Drift)**: Al recibir comandos o solicitudes abiertas (e.g. `/origen`), el asistente en el hilo raíz caía en un bucle de resolución directa ejecutando comandos de terminal (`gh`, `git`, `msbuild`) y leyendo archivos de código fuente por su cuenta antes de convocar a los subagentes especializados.
2. **Contradicción en la Delegación**: La instrucción de `origen/SKILL.md` indicaba ceder la orquestación a `operations-director` y afirmaba que este despacharía a los demás subagentes, lo cual es técnicamente inviable en harnesses donde los subagentes no anidan subagentes (como Antigravity y Claude Code).
3. **Simulación Textual**: Ante el reclamo del usuario (*"¿Por qué no utilizas los agentes?"*), el modelo emitía textos o fichas de despacho en Markdown afirmando haber lanzado el subagente antes o en lugar de ejecutar la llamada real a la herramienta `invoke_subagent`.

## 2. Parche Mínimo Indispensable
- **src/marketing/skills/origen/SKILL.md**:
  - Incorporación formal de la **Regla Inviolable de Despacho Inmediato Paso 0 (Anti Root-Drift)**: Prohibición expresa de ejecutar inspección técnica o lectura de código en el hilo raíz previo al despacho.
  - **Prohibición de Simulación Textual**: Prohibido imprimir confirmaciones de lanzamiento sin la ejecución real de `invoke_subagent` o `Agent` en el mismo turno.
  - Despacho directo y determinista desde el orquestador raíz a los especialistas (`architect`, `backend-dev`, `frontend-dev`, `copywriter`, `seo-specialist`, etc.) según el triage.
- **src/marketing/skills/marketing-rules/SKILL.md**:
  - Actualización de la Sección 2 con el mandato vinculante de Anti Root-Drift y prohibición de simulación textual.
- **CLAUDE.md**:
  - Refuerzo en las directrices del repositorio del protocolo Paso 0 y la prohibición de monopolio de tareas técnicas en el hilo raíz.
- **src/marketing/agents/operations-director.md**:
  - Delimitación precisa de responsabilidades: dimensionamiento operativo, priorización de backlog y consolidación de la propuesta integral unificada, sin suplantar la inspección de código de `architect`/`backend-dev`.
- **tests/operational-consistency.test.mjs**:
  - Nuevo test de regresión automatizado `Gherkin E2.1` validando el cumplimiento estricto del protocolo Anti Root-Drift y la prohibición de simulación textual en skills y agentes.

## 3. Verificación de No-Regresión y Calidad
- **Test de Regresión**: `Gherkin E2.1` en `tests/operational-consistency.test.mjs` (aprobado).
- **Suite Integral de Tests**: 127 tests ejecutados, 127 aprobados (100% verde), 0 fallos.
- **Escaneo de Seguridad**: `npm run security:scan` limpio (0 secretos).
- **Sincronización Multi-Harness**: Despliegue sincronizado exitosamente en Google Antigravity, OpenAI Codex y Claude Code.

---
[[TETE360|Volver a Índice TETE360]]


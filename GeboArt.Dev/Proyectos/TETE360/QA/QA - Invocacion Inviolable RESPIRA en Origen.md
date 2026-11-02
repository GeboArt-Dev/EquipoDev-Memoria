---
tags: [tete360, qa]
proyecto: TETE360
tipo: qa
fecha: 2026-10-31
estado: aprobado
veredicto: APROBADO
referencia: "[[TETE360]]"
---

# QA - Invocación Inviolable de RESPIRA por Defecto en Origen y Soporte de Flag --no-respira

Proyecto: [[TETE360]]

## 1. Resumen de Ejecución y Cobertura

Se ha completado la validación integral de calidad y de no-regresión para el fix implementado en `/origen` (protocolo del AI COO `operations-director`), confirmando la resolución de la causa raíz identificada.

- **Total de pruebas ejecutadas**: 98 pruebas automatizadas (`node --test`).
- **Pruebas aprobadas**: 98 (100%).
- **Pruebas fallidas**: 0 (0%).
- **Test de regresión específico**: `Tête Team: Orquestador /origen invoca por defecto e inviolablemente /respira (Etapa R 360) y soporta flag --no-respira` en `tests/tete-team.test.mjs` ejecutado y superado exitosamente.
- **Escaneo de seguridad Zero-Secrets (`npm run security:scan`)**: 0 secretos o credenciales expuestas; escaneo limpio.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Caso Feliz (Invocación por Defecto)**: `/origen <cliente>: <requerimiento>` ejecuta obligatoria e inviolablemente el flujo `/respira`, comenzando con Etapa R (Revelación 360° multi-rol), consolidando salidas en un único informe refinado y unificado y persistiendo en Obsidian (`Perfil-Cliente.md`). | `tests/tete-team.test.mjs` (`Tête Team: Orquestador /origen invoca por defecto e inviolablemente /respira (Etapa R 360) y soporta flag --no-respira`) | **OK** |
| **Caso Límite (Flag `--no-respira`)**: `/origen --no-respira <cliente>: <requerimiento>` omite el ciclo completo de `/respira` y ejecuta el triage directo con emisión obligatoria de matriz `Necesito / No necesito`, canalizando hacia el flujo especializado correspondiente (`/dev`, `/devfix`, `/trend-hunter`, `/seo`). | `tests/tete-team.test.mjs` (`Tête Team: Orquestador /origen invoca por defecto e inviolablemente /respira (Etapa R 360) y soporta flag --no-respira`) | **OK** |
| **Consistencia de Contratos Operativos**: Sincronización contractual e inviolabilidad declarada en `origen/SKILL.md`, `operations-director.md`, `marketing-rules/SKILL.md` y catálogo interactivo `comandos/SKILL.md`. | `tests/tete-team.test.mjs` (`Tête Team: Orquestador Principal implementa Protocolo de Triage, Delegación y Matriz Necesito / No necesito`, `Tête Team: Orquestador /origen invoca por defecto e inviolablemente /respira (Etapa R 360) y soporta flag --no-respira`) | **OK** |
| **No-Regresión en Metodología RESPIRA® y Conectores**: Preservación total de las 7 etapas canónicas, motor de prerrequisitos, conectores SEM/SEO y seguridad Zero-Secrets. | Suite completa (98 tests en `tests/`) | **OK** |

---

## 3. Registro de Bugs Encontrados

| ID | Título | Severidad | Pasos para Reproducir | Comportamiento Esperado | Comportamiento Obtenido | Estado |
|---|---|:---:|---|---|---|:---:|
| - | *Ningún bug detectado* | - | Ejecución de `npm test` con 98 pruebas | Validación 100% limpia de sintaxis y contratos | 98 pruebas aprobadas | **RESUELTO** |

---

## 4. Veredicto Final

**APROBADO**

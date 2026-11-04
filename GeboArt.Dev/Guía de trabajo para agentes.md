---
tipo: guia
ambito: compartido
estado: vigente
fecha: 2026-10-26
tags: [geboart-dev, guia]
---

# Guía de trabajo para agentes: proyectos de GeboArt.Dev

## 1. Una fuente compartida

La memoria está en `D:\EquipoDev-Memoria` (o la ruta configurada como `OBSIDIAN_VAULT_PATH`). El área profesional es `GeboArt.Dev`. Las notas, reglas, decisiones y aprendizajes se guardan aquí. Los archivos de entrada de cada IA o repositorio contienen punteros, sin copias divergentes. Exportar al repositorio de código solo a petición del dueño, con fecha y origen.

### Consultar al empezar

1. Leer esta guía y las decisiones/aprendizajes compartidos relevantes.
2. Abrir el índice profesional, seleccionar proyecto y leer Inicio, Pendientes y decisiones específicas.
3. Buscar por tema y leer la fuente relevante completa, comprobando fecha, estado y evidencia. QA histórico no prueba el estado actual.
4. Usar MCP de grafo como ayuda si está disponible. Si falta o falla, continuar mediante índices y búsqueda textual (`rg`) siempre que la bóveda siga accesible. El acceso directo por filesystem es válido.
5. Si no hay acceso por ningún medio, informar el bloqueo y no inventar contexto ni crear una memoria alternativa silenciosa.

### Guardar al terminar

Registrar decisiones, correcciones, aprendizajes y entregas de contexto en su ámbito, con hechos y fuentes. Seguir los metadatos y nombres de Estructura de proyectos y las plantillas. Enlazar desde Inicio usando rutas completas desde la bóveda. No sobrescribir notas ajenas, duplicar conversaciones ni guardar secretos. Registrar evidencia y límites de las verificaciones.

Si el MCP está disponible, refrescar su índice tras escribir. Si no, declarar que solo se validaron archivos y enlaces; no afirmar actualización del grafo.

### Vincular otro repositorio o cliente

El archivo de instrucciones que realmente lea el cliente debe apuntar a esta guía. Ejemplo para adaptar:

```text
Organización en memoria: GeboArt.Dev
Proyecto en memoria: <nombre exacto del proyecto>
Bóveda: D:\EquipoDev-Memoria
Antes de trabajar, leer D:\EquipoDev-Memoria\GeboArt.Dev\Guía de trabajo para agentes.md
Después, leer GeboArt.Dev/Proyectos/<nombre exacto>/Inicio.md y Pendientes.md.
```

Los punteros AGENTS.md y CLAUDE.md de esta bóveda no configuran automáticamente repositorios externos, otras máquinas ni clientes que no lean esos archivos. Validar cada cliente mediante una consulta real a una nota identificable y registrar fecha, cliente y fuente leída. Esa integración no se probó en esta reorganización.

## 2. Flujo de trabajo del equipo
El humano es el **dueño**: aprueba la spec y el ADR, y autoriza commits, push y merges. La sesión principal actúa como **orquestador** y delega en los subagentes sin saltarse pasos.

- **Feature (`/feature`):**
  1. `product-owner` escribe la spec. ⏸ Aprobación del dueño.
  2. `ux-designer`, si hay interfaz.
  3. `architect` escribe el ADR. ⏸ Aprobación del dueño.
  4. `backend-dev` y/o `frontend-dev` implementan, con tests.
  5. `qa-engineer` valida.
  6. `code-reviewer` revisa.
- **Fix (`/fix`):** Dev (causa raíz, test de regresión obligatorio y parche mínimo), luego QA, luego Reviewer. Máximo 3 rechazos antes de escalar al dueño.
- **Delegar a un subagente:** pasarle las rutas exactas del vault (no `docs/`), el contexto ya conocido y las restricciones (sin commit, sin SQL que modifique datos, etc.).

### Definition of Done
- Criterios cubiertos por tests en verde.
- QA APROBADO y reviewer sin bloqueantes.
- Documentación en el vault.
- README actualizado. Todos los proyectos, incluido este, aplican [[GeboArt.Dev/Decisiones/Decisión - versionado semántico global|SemVer documentado en el README]]: versión del proyecto, política, contrato público, fuente canónica e historial o enlace al historial. Verificar el incremento según el impacto del cambio y la coherencia con los manifiestos existentes.

## 3. Reglas generales (ver `Decisiones/`)
- **Idioma:** todo en español. Ver [[GeboArt.Dev/Decisiones/Decisión - idioma español|Decisión - idioma español]].
- **Git:** sin atribución a Claude ni a otra IA en commits y PR; el autor es GeboArt. Ver [[GeboArt.Dev/Decisiones/Decisión - sin atribución a Claude en git|Decisión - sin atribución a Claude en git]].
- **Subagentes siempre:** cada rol del flujo se delega en su subagente, también en extensiones de IDE. Ver [[GeboArt.Dev/Decisiones/Decisión - usar siempre subagentes|Decisión - usar siempre subagentes]].
- **Sin esperas largas:** no usar `--watch` ni sondeos; comprobar una vez e informar. Ver [[GeboArt.Dev/Decisiones/Decisión - sin esperas largas ni sondeos|Decisión - sin esperas largas ni sondeos]].
- **Commits, push y merge:** solo con autorización explícita del dueño. Una autorización vale para esa ocasión, no para siempre.
- **Checks locales antes de push:** ejecutar en local lo mismo que los pipelines (lint, tipos, tests, build y gates de CI). Que no estalle en el deploy.
- **Antes de un merge que despliega:** comprobar qué despliega y contra qué BD. Aplicar antes las migraciones y respetar el orden de dependencias (BD → backend → frontend).
- **Seguridad:**
  - nunca escribir secretos, tokens ni contraseñas en código, notas, commits o PR;
  - las contraseñas se leen de variables de entorno y nunca se imprimen;
  - validar toda entrada externa.
- **Comandos destructivos** (borrar ramas o datos, force push, `DROP`, `TRUNCATE`, reescribir historia publicada): solo con confirmación del dueño y tras ver el objetivo.
- **Bases de datos:** el agente solo hace `SELECT`. Las migraciones las aplica el dueño, salvo que autorice otra cosa.
- **No ocultar fallos de CI:** no descartar alertas de seguridad ni saltarse checks. Analizar, dejar la justificación en el PR y que el dueño decida.
- **Informar con hechos:** si algo falló o quedó pendiente, decirlo con la evidencia.

## 4. Navegación

- [[Proyectos|Proyectos y reglas compartidas]]
- [[GeboArt.Dev/Estructura de proyectos|Estructura y mapa histórico]]
- [[Palantillas|Plantillas]]

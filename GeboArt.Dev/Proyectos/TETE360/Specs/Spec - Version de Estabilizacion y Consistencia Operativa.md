---
tags: [tete360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-10-31
estado: aprobado
---

# Spec - Versión de Estabilización y Consistencia Operativa de TETE360

Proyecto: [[TETE360]]

## 1. Objetivo
Resolver la fragilidad operacional y las inconsistencias de ejecución en TETE360 causadas por fallos ante herramientas de delegación ausentes (`invoke_subagent`), pausas artificiales en consultas diagnósticas, rutas de memoria acopladas al entorno Windows y bloqueos cuando la aplicación Obsidian no está en ejecución. Asimismo, implementar el inicializador automático de primer uso (`/start`) para configurar el entorno y autorizar el acceso directo al directorio de la memoria en el sistema operativo.

---

## 2. Historias de Usuario

### HU1: Detección y Adaptación Dinámica de Capacidades de Delegación
Como **Orquestador Principal (AI COO / Tech Lead)**,  
quiero **detectar dinámicamente si el entorno de ejecución cuenta con la herramienta `invoke_subagent` o si debe operar en modo secuencial in-process con banners simétricos de rol**,  
para **eliminar excepciones de herramientas faltantes y garantizar una ejecución fluida en cualquier harness (Antigravity, Codex, Claude Code)**.

### HU2: Unificación y Armonización de Reglas de Autonomía y Gobernanza Nivel 3
Como **CEO (Dueño)**,  
quiero **que las compuertas de gobernanza bloqueantes (Nivel 3) se reserven estrictamente para decisiones críticas (presupuesto publicitario > $0, mutaciones destructivas y despliegues a producción), permitiendo la ejecución autónoma (Nivel 1) para diagnósticos, auditorías y consultoría**,  
para **eliminar interrupciones innecesarias en flujos de lectura y análisis estratégico**.

### HU3: Acceso Dual Resiliente a la Memoria Colectiva (Obsidian API y Fallback Directo por Filesystem)
Como **Agente Operativo del Ecosistema**,  
quiero **trabajar siempre sobre la memoria colectiva física: utilizando la REST API de Obsidian si la aplicación está abierta, o accediendo directamente a la ruta de la carpeta de la bóveda en el sistema operativo (con autorización previa del usuario) si Obsidian no está abierto**,  
para **garantizar que la memoria física jamás se detenga, sin requerir buffers transitorios desconectados**.

### HU4: Inicializador Automático de Primer Uso (`/start`)
Como **Usuario / Dueño de TETE360**,  
quiero **que al utilizar TETE360 por primera vez en un entorno se ejecute automáticamente el flujo de inicialización `/start`**,  
para **configurar el entorno, verificar la memoria compartida, validar la ruta del vault y autorizar el uso del acceso directo por filesystem en el OS ante la no disponibilidad de la app Obsidian**.

### HU5: Resolución Dinámica y Multiplataforma de Rutas del Vault
Como **Operador de TETE360 en diversos sistemas operativos (macOS, Linux, Windows)**,  
quiero **que las rutas hacia la bóveda de memoria se resuelvan dinámicamente mediante `$OBSIDIAN_VAULT_PATH` o configuraciones nativas del OS sin rutas fijas hardcodeadas**,  
para **permitir portabilidad total y erradicar rutas acopladas a unidades locales (ej. `D:\EquipoDev-Memoria`)**.

### HU6: Suite de Pruebas de Reglas y Verificación de Consistencia del Plugin
Como **Líder de Calidad / QA Director**,  
quiero **una suite de pruebas automatizada que valide comandos, ausencia de rutas absolutas y consistencia de gobernanza**,  
para **prevenir regresiones en las especificaciones operativas antes de empaquetar nuevas versiones**.

---

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Adaptación de despacho según disponibilidad de `invoke_subagent`
- **Dado** que se invoca `/origen` o `/dev` en un entorno de ejecución,
- **Cuando** el sistema detecta que la herramienta `invoke_subagent` no está disponible en las herramientas provistas,
- **Entonces** el orquestador asume la ejecución in-process de manera secuencial adoptando ordenadamente la perspectiva del especialista correspondiente,
- **Y** emite los banners simétricos en consola: `🤖 [ROL ACTIVO: <rol>]` al inicio y `🏁 [ROL COMPLETADO: <rol>]` al cierre de cada fase,
- **Y** no arroja excepciones de llamada a herramientas inexistentes.

### Escenario 2: Despacho asíncrono cuando `invoke_subagent` está activo
- **Dado** que se invoca `/origen` o `/dev` en un entorno con `invoke_subagent` disponible,
- **Cuando** se determina la delegación hacia un rol especializado,
- **Entonces** el orquestador despacha la solicitud utilizando `invoke_subagent` con el rol y prompt correspondientes.

### Escenario 3: Ejecución fluida de diagnósticos y auditorías en Autonomía Nivel 1
- **Dado** que se invoca una solicitud diagnóstica o consultiva (ej. `/revelacion`, `/origen` de solo lectura o consulta estratégica),
- **Cuando** el análisis no involucre asignación presupuestaria (presupuesto = $0), cambios destructivos ni despliegues a producción,
- **Entonces** el sistema completa el diagnóstico y emite el informe final de manera continua sin pausas interactivas intermedias.

### Escenario 4: Activación estricta de compuerta Nivel 3 en decisiones críticas
- **Dado** un flujo que involucra gasto publicitario > $0, mutación destructiva de base de datos o despliegue a producción,
- **Cuando** se alcanza el punto de decisión,
- **Entonces** el sistema pausa la ejecución y solicita confirmación explícita del Dueño en `Pendientes.md` y consola.

### Escenario 5: Acceso dual a la memoria colectiva (Obsidian API vs Directorio OS)
- **Dado** que un agente necesita leer o persistir un artefacto en la memoria colectiva,
- **Cuando** la app de Obsidian está abierta con Local REST API activa, interactúa vía API/MCP,
- **Cuando** la app de Obsidian no está abierta o la API no responde, el sistema recurre a la lectura/escritura directa en la ruta de la carpeta del vault en el sistema operativo (con autorización previa registrada en `/start`),
- **Entonces** la memoria colectiva física en el vault siempre recibe los artefactos actualizados sin abortar el flujo.

### Escenario 6: Inicialización automática de primer uso (`/start`)
- **Dado** que un usuario ejecuta TETE360 en un entorno nuevo o sin archivo de inicialización previo (`.tete360-init.json` ausente),
- **Cuando** se recibe el primer comando o interacción,
- **Entonces** el sistema dispara automáticamente el flujo `/start` guiando la configuración del entorno, detección del vault en el OS, confirmación de permisos de acceso directo y calibración de delegación.

### Escenario 7: Resolución dinámica de rutas sin valores hardcodeados
- **Dado** cualquier archivo de configuración, template o script del plugin,
- **Cuando** se requiere resolver la ruta base del vault de Obsidian,
- **Entonces** se resuelve dinámicamente vía `$OBSIDIAN_VAULT_PATH` o configuración guardada en `/start`,
- **Y** 0 plantillas o fichas markdown contienen rutas fijas absolutas con letras de unidad (ej. `D:\EquipoDev-Memoria`).

---

## 4. Fuera de Alcance
- Modificaciones al protocolo base del plugin comunitario de Obsidian `obsidian-local-rest-api`.
- Reescritura de lógica interna de plataformas publicitarias (Meta Ads, Google Ads).

---

## 5. Plan de Validación en 3 Casos
1. **Caso 1: Consulta Estratégica**: Ejecución diagnóstica 100% fluida en Nivel 1 sin pausas innecesarias.
2. **Caso 2: Feature Nueva**: Flujo `/dev` con pausas de aprobación estrictamente en Spec y Arquitectura/ADR.
3. **Caso 3: Remediación Técnica (Fix)**: Flujo `/devfix` directo sin pausas de diseño.

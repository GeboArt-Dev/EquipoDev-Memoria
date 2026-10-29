---
tags: [tete360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-10-29
estado: aprobado
aprobado_por: CEO
fecha_aprobacion: 2026-10-29
decisiones_ceo:
  ubicacion_canonica: "Mover canónicamente a D:\\GeboArt.Dev\\TETE360\\scripts\\memoria\\ y mantener proxies delegadores en packages/equipo-dev/scripts/memoria/"
  convencion_indices: "Los índices deben llevar el nombre de la carpeta que los contiene (ej: Cuentas/Cuentas.md, Memoria-Institucional/Memoria-Institucional.md) para evitar colisiones y ambigüedad visual en la vista de grafo de Obsidian"
  suite_pruebas: "Incluir prueba automatizada no destructiva en npm test para validar modo check y sintaxis"
---

# Spec - Script de Memoria Global para TETE360

Proyecto: [[TETE360]]

## 1. Objetivo
Centralizar y elevar la suite de aprovisionamiento y verificación de memoria Obsidian (`scripts/memoria/`) desde el submódulo `packages/equipo-dev` hacia la raíz operativa de `TETE360`, permitiendo que tanto los flujos de desarrollo de software como los 7 departamentos de marketing bajo la metodología RESPIRA® gestionen y consuman una única memoria empresarial de largo plazo sin duplicidad de scripts ni divergencia lógica.

## 2. Historias de Usuario

### HU1: Ejecución y Verificación de Memoria desde Raíz de TETE360
Como **Operador de TETE360 / CEO**,
quiero **ejecutar la verificación y el aprovisionamiento de la memoria empresarial directamente desde la raíz del proyecto mediante comandos estándar (`npm run memoria:check` y `npm run memoria:setup`)**,
para **inspeccionar y garantizar la disponibilidad de la bóveda de Obsidian y sus servicios sin depender de rutas internas de submódulos**.

### HU2: Compartición de Infraestructura sin Divergencia con equipo-dev
Como **Arquitecto de Soluciones / Ingeniero de Plataforma**,
quiero **que `packages/equipo-dev` y `TETE360` consuman la misma fuente canónica para los scripts de memoria**,
para **eliminar la duplicación de código y asegurar que cualquier mejora, parche de seguridad o nuevo paso impacte a ambos contextos de manera inmediata**.

### HU3: Validación Estructural de Bóveda Ampliada (Híbrida Dev + Marketing)
Como **AI COO / Administrador de la Memoria Empresarial**,
quiero **que el validador de bóveda verifique tanto las carpetas esenciales de desarrollo (`Proyectos`, `Decisiones`, `Aprendizajes`) como las de marketing y operaciones institucionales (`Cuentas`, `Memoria-Institucional`, `Personas`)**,
para **garantizar que la estructura requerida por la metodología RESPIRA® esté lista para persistir diagnósticos, campañas y creativos**.

### HU4: Compatibilidad Multiplataforma e Idempotencia
Como **Operador / Desarrollador en Entornos Windows o Unix/macOS**,
quiero **contar con scripts nativos equivalentes (`setup.ps1` y `setup.sh`) que admitan modos no destructivos (`-Check` / `--check`) y ejecución confirmada (`-Yes` / `--yes`)**,
para **mantener paridad operativa multiplataforma sin riesgo de sobrescribir archivos existentes**.

### HU5: Blindaje de Credenciales y Seguridad de Red
Como **Oficial de Seguridad / Dueño del Proyecto**,
quiero **asegurar que la clave secreta `OBSIDIAN_API_KEY` jamás se imprima en consola ni se almacene en archivos versionados por Git, y que el servidor Local REST API permanezca restringido a `127.0.0.1:27123`**,
para **prevenir incidentes de seguridad y fugas de tokens en el repositorio o la bitácora**.

---

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Verificación de estado de memoria desde TETE360 (Check Mode)
- **Dado** que el operador se encuentra en el directorio raíz de `TETE360`,
- **Cuando** ejecuta `npm run memoria:check`,
- **Entonces** el sistema debe invocar la verificación secuencial de pasos (`node`, `obsidian`, `vault`, `plugin`, `apikey`, `config`, `mcp`, `autostart`),
- **Y** debe reportar en consola una línea por componente con formato `<paso>: OK|FALTA|ERROR - <detalle>`,
- **Y** no debe modificar ninguna variable de entorno, archivo del sistema ni nota de la bóveda,
- **Y** debe salir con código 0 si todos los pasos requeridos están en estado OK.

### Escenario 2: Aprovisionamiento idempotente de memoria desde TETE360 (Setup Mode)
- **Dado** que se ejecuta `npm run memoria:setup` en la raíz de `TETE360`,
- **Cuando** se ejecuta el aprovisionamiento con confirmación interactiva o flag explícito de aprobación,
- **Entonces** el script debe validar o crear de forma idempotente las carpetas estructurales: `Proyectos`, `Decisiones`, `Aprendizajes`, `Cuentas`, `Memoria-Institucional` y `Personas`,
- **Y** si una carpeta o nota raíz (`Inicio.md`) ya existe, no debe sobrescribirla ni alterarla,
- **Y** debe asegurar la configuración de `data.json` del plugin *Local REST API* vinculándolo estrictamente a `127.0.0.1:27123`.

### Escenario 3: Consumo unificado desde `packages/equipo-dev` y skills globales
- **Dado** que se invoca la skill global `/memoria-setup` o se ejecuta el flujo desde `packages/equipo-dev`,
- **Cuando** se resuelven las rutas de ejecución de scripts,
- **Entonces** se debe delegar en la suite canónica ubicada en la raíz (`scripts/memoria/`),
- **Y** no debe persistir lógica duplicada ni divergente dentro de `packages/equipo-dev/scripts/memoria/`.

### Escenario 4: Resolución jerárquica de la ruta de la bóveda (Vault Path)
- **Dado** que se ejecuta cualquier comando de memoria (`check` o `setup`),
- **Cuando** se evalúa la ruta de la bóveda,
- **Entonces** el sistema debe priorizar el argumento explícito `--vault <ruta>` / `-VaultPath <ruta>`,
- **Y** en su defecto debe leer la variable de entorno `OBSIDIAN_VAULT_PATH`,
- **Y** únicamente si ambas están ausentes debe recurrir a la ruta por defecto del usuario (`~/Documents/EquipoDev-Memoria` o equivalente Windows).

### Escenario 5: No exposición de secreto en consola y superación de escaneo de seguridad
- **Dado** que se ejecuta cualquier comando de chequeo, instalación o configuración de memoria,
- **Cuando** el script evalúa o genera `OBSIDIAN_API_KEY`,
- **Entonces** el valor real del token secreto nunca debe imprimirse en pantalla (mostrando solo `OBSIDIAN_API_KEY definida (no se muestra)`),
- **Y** la ejecución de `npm run security:scan` debe verificar que no existan tokens ni credenciales en texto claro dentro de scripts o configuraciones.

---

## 4. Prioridad MoSCoW

| Historia de Usuario | Prioridad | Justificación |
|---|---|---|
| HU1: Ejecución desde Raíz de TETE360 (`npm run memoria:*`) | **Must Have** | Requisito medular del dueño para operar la memoria como plataforma unificada. |
| HU2: Compartición Canónica sin Divergencia | **Must Have** | Elimina duplicidad de mantenimiento y riesgo de desincronización entre dev y marketing. |
| HU3: Validación de Bóveda Ampliada (Dev + Marketing) | **Must Have** | Soporta la estructura necesaria para las 7 etapas de RESPIRA® y la gestión multicuenta. |
| HU5: Blindaje de Credenciales y Seguridad de Red | **Must Have** | Mandatorio según políticas de seguridad de la agencia y gobernanza de datos. |
| HU4: Compatibilidad Multiplataforma e Idempotencia | **Should Have** | Necesario para asegurar portabilidad en macOS/Linux además del entorno Windows actual. |

---

## 5. Fuera de Alcance (Exclusiones de esta Iteración)
1. Modificación del binario de Obsidian o desarrollo de plugins propios adicionales a *Local REST API*.
2. Actualización de versión del paquete MCP `obsidian-graph-memory@1.0.1`.
3. Migración o reestructuración destructiva de notas y documentos históricos preexistentes en la bóveda.
4. Exposición remota o bind de red fuera de `127.0.0.1` para la API de Obsidian.
5. Alteración del contrato de herramientas MCP (`graph_query_related`, `graph_get_stats`, etc.).

---

## 6. Métricas de Éxito
1. **100% de paridad operativa**: Los comandos `npm run memoria:check` y `npm run memoria:setup` funcionan desde la raíz del repositorio TETE360.
2. **0 archivos de scripts duplicados con lógica divergente**: Exactamente 1 implementación canónica de `setup.ps1` y `setup.sh` en `scripts/memoria/`.
3. **100% de éxito en escaneo de seguridad**: `npm run security:scan` pasa sin incidencias ni advertencias de credenciales expuestas.
4. **Verificación de 6 directorios canónicos**: El chequeo valida exitosamente `Proyectos`, `Decisiones`, `Aprendizajes`, `Cuentas`, `Memoria-Institucional` y `Personas`.
5. **Tiempo de diagnóstico < 3 segundos**: `npm run memoria:check` completa su ejecución diagnóstica en menos de 3.0 segundos en entorno local.

---

## 7. Preguntas Abiertas para el Dueño (Decisiones de Negocio)
1. **Mecanismo de Unificación de Archivos**:
   - `[Probable]` Mover físicamente los scripts a `D:\GeboArt.Dev\TETE360\scripts\memoria\` y actualizar las referencias en `packages/equipo-dev` y la skill `/memoria-setup` es la opción más limpia. ¿Desea moverlos directamente eliminando los de `packages/equipo-dev`, o prefiere conservar symlinks/wrappers por retrocompatibilidad con scripts externos de equipo-dev?
2. **Directorios Obligatorios en Inicialización**:
   - `[Seguro]` Actualmente `setup.ps1` inicializa `'Proyectos','Decisiones','Aprendizajes','Personas'`. Al añadir `Cuentas` y `Memoria-Institucional`, ¿deben incluirse notas índice iniciales (ej. `Cuentas/Inicio.md`, `Memoria-Institucional/Inicio.md`) al igual que existe `Inicio.md` en la raíz de la bóveda?
3. **Integración con el CI/Tests**:
   - `[Probable]` ¿Conviene añadir una prueba automatizada en `npm test` que valide que `npm run memoria:check` ejecute sin errores en entornos donde la memoria esté configurada, o debe permanecer como chequeo manual/operativo no bloqueante del pipeline de pruebas?

---

Spec lista para aprobación del dueño.

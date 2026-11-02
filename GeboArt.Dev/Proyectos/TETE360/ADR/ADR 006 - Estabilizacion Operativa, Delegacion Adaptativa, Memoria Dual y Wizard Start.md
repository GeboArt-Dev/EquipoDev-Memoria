---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "006"
estado: propuesta
aprobado_por: "Pendiente Dueño / CEO"
fecha: 2026-10-31
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Version de Estabilizacion y Consistencia Operativa]]"
decisiones_clave:
  delegacion_adaptativa: "Detección en tiempo de ejecución de invoke_subagent con fallback transparente in-process secuencial y banners simétricos obligatorios"
  gobernanza_proporcional: "Autonomía Nivel 1 continua para diagnósticos, auditorías y consultas de lectura ($0 gasto, sin mutaciones destructivas); compuerta Nivel 3 bloqueante reservada para gasto de pauta real, mutaciones destructivas y despliegues a producción"
  memoria_dual: "Mecanismo dual de persistencia física: Local REST API de Obsidian si la aplicación está abierta; acceso directo al filesystem del vault en el OS con autorización previa del usuario si la app está cerrada"
  wizard_start: "Inicializador interactivo /start y runner tete360-init.mjs disparado automáticamente ante ausencia de .tete360-init.json para calibrar entorno, vault y permisos"
  rutas_dinamicas: "Resolución cross-platform estricta mediante CLI > $OBSIDIAN_VAULT_PATH > .tete360-init.json > default canónico del OS, erradicando letras de unidad fijas (Windows/macOS/Linux)"
---

# ADR 006: Estabilización Operativa, Delegación Adaptativa, Gobernanza Proporcional, Memoria Dual y Wizard de Inicialización (/start)

- **Estado**: Propuesta técnica para aprobación del dueño
- **Fecha**: 2026-10-31
- **Proyecto**: [[TETE360]]
- **Dominio**: Arquitectura de Ejecución, Harness Multiplataforma, Resiliencia de Memoria Colectiva, Protocolos de Gobernanza y Automatización de Inicialización

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Diagnóstico Técnico de la Solución
[Seguro] La arquitectura actual de TÊTE 360 presenta fallos de ejecución deterministas cuando opera en harnesses o terminales que carecen de la herramienta de despacho `invoke_subagent` (lanzando excepciones no controladas de herramienta inexistente), debido a que directrices operativas en `origen/SKILL.md` prohíben taxativamente la ejecución en el hilo principal sin prever una degradación elegante in-process.  
[Seguro] Existen acoplamientos rígidos en múltiples scripts, plantillas y fichas de despacho hacia la ruta absoluta con letra de unidad Windows `D:\EquipoDev-Memoria`, lo que rompe la portabilidad del plugin en entornos Linux, macOS o configuraciones de disco alternativas de Windows.  
[Seguro] La memoria física empresarial queda bloqueada cuando la aplicación de escritorio de Obsidian no se encuentra en ejecución o su servidor Local REST API (puerto `27123`) no responde, impidiendo la lectura y persistencia de entregables a pesar de que el directorio del vault existe físicamente en el sistema de archivos del sistema operativo.  
[Probable] La imposición indistinta de compuertas bloqueantes de Gobernanza Nivel 3 en análisis diagnósticos (como `/revelacion` o consultas estratégicas con presupuesto $0) genera pausas artificiales innecesarias que degradan la experiencia del usuario y detienen la entrega de valor consultivo continuo.  
[Probable] La implementación de un motor de delegación adaptativa con detección de capacidades en tiempo de ejecución, una matriz de gobernanza proporcional y un cliente de memoria dual (REST API + filesystem directo con autorización) resolverá el 100% de las fallas operativas sin degradar la seguridad.  
[Especulando] La incorporación de un wizard de primer uso (`/start`) automatizado mediante `.tete360-init.json` reducirá el tiempo de incorporación de nuevos operadores a menos de 60 segundos y estandarizará la configuración en cualquier plataforma cliente.

### 1.2. Historias de Usuario Cubiertas (Spec de Origen)
El presente diseño satisface plenamente las 6 historias de usuario establecidas en [[Spec - Version de Estabilizacion y Consistencia Operativa]]:
- **HU1 (Delegación Adaptativa)**: Detección dinámica de `invoke_subagent` vs ejecución secuencial in-process con banners simétricos de rol (`🤖 [ROL ACTIVO]` / `🏁 [ROL COMPLETADO]`).
- **HU2 (Gobernanza Proporcional)**: Ejecución autónoma fluida en Nivel 1 para diagnósticos, auditorías y consultas de lectura; restricción estricta de compuertas Nivel 3 a decisiones financieras (> $0), mutaciones destructivas y producción.
- **HU3 (Acceso Dual a Memoria)**: Conmutación transparente entre Obsidian Local REST API y acceso directo por filesystem en el OS cuando Obsidian esté cerrado, mediado por consentimiento previo.
- **HU4 (Inicializador de Primer Uso `/start`)**: Detección interactiva de primer uso vía `.tete360-init.json`, validación del vault, permisos y calibración del entorno.
- **HU5 (Resolución Dinámica de Rutas)**: Erradicación total de rutas hardcodeadas con letras de unidad Windows (`[A-Z]:\`) y resolución jerárquica multiplataforma.
- **HU6 (Suite de Pruebas de Consistencia)**: Batería automatizada de tests de consistencia para validar la ausencia de rutas fijas, reglas de gobernanza y resiliencia de memoria.

---

## 2. Decisión Arquitectónica

Se adopta una solución integral estructurada en cinco (5) pilares técnicos desacoplados y coordinados:

```mermaid
flowchart TD
    subgraph Entrada ["Punto de Entrada del Sistema"]
        USER["Usuario / Harness"] --> BOOT{"¿Existe .tete360-init.json?"}
        BOOT -->|NO| WIZARD["Wizard Interactivo /start\n(tete360-init.mjs)"]
        WIZARD --> CONFIG[".tete360-init.json\n(Vault, Permisos, Modo)"]
        BOOT -->|SÍ| ROUTER["Orquestador Central\n(/origen, /dev, /respira)"]
        CONFIG --> ROUTER
    end

    subgraph Delegacion ["Motor de Delegación Adaptativa"]
        ROUTER --> CAP_CHECK{"¿Capacidad\ninvoke_subagent\ndisponible?"}
        CAP_CHECK -->|SÍ: Subagente| SUB_DISPATCH["Despacho Asíncrono Subagente\n(invoke_subagent)"]
        CAP_CHECK -->|NO: Monohilo / CLI| IN_PROCESS["Modo In-Process Secuencial\n(Banners Simétricos de Rol)"]
        IN_PROCESS --> B1["🤖 [ROL ACTIVO: <rol>]"]
        B1 --> EXEC_TASK["Ejecución de Perspectiva Especialista"]
        EXEC_TASK --> B2["🏁 [ROL COMPLETADO: <rol>]"]
    end

    subgraph Gobernanza ["Matriz de Gobernanza Proporcional"]
        EXEC_TASK --> GOV_CHECK{"¿Tipo de Operación?"}
        GOV_CHECK -->|Diagnóstico / Auditoría / $0| N1["Autonomía Nivel 1\n(Continuo / Sin Pausa)"]
        GOV_CHECK -->|Pauta > $0 / Mutación DB / Prod| N3["Compuerta Nivel 3 Bloqueante\n(Pendientes.md + Chat)"]
    end

    subgraph Memoria ["Motor de Memoria Dual (vault-client.mjs)"]
        ROUTER & EXEC_TASK --> MEM_ACCESS["Acceso a Bóveda Obsidian"]
        MEM_ACCESS --> RESOLVE["scripts/resolve-vault-path.mjs\n(Jerarquía Multiplataforma)"]
        RESOLVE --> API_CHECK{"¿Obsidian API activa\n(127.0.0.1:27123)?"}
        API_CHECK -->|SÍ: App Abierta| REST_CLIENT["Obsidian Local REST API\n(HTTP/HTTPS Bearer)"]
        API_CHECK -->|NO: App Cerrada| FS_CHECK{"¿Autorizado acceso\ndirecto a filesystem?"}
        FS_CHECK -->|SÍ| FS_CLIENT["Acceso Directo Filesystem OS\n(Node.js fs / UTF-8)"]
        FS_CHECK -->|NO| PROMPT_AUTH["Solicitud de Autorización\no apertura de Obsidian"]
    end
```

### 2.1. Pilar 1: Patrón de Delegación Adaptativa (Adaptive Delegation Engine)
- **Problema resuelto**: Los prompts y skills actuales fuerzan el uso de `invoke_subagent`. En harnesses o terminales donde no existe la herramienta (ej. Codex, Antigravity monohilo, Claude Code sin tools delegadas), el modelo intentaba llamar a la función inexistente y fallaba con `ToolNotFoundError`.
- **Diseño**:
  1. El Orquestador (`operations-director` o Tech Lead en `/dev`) inspecciona al inicio de su ejecución la lista de herramientas disponibles en el entorno.
  2. Si `invoke_subagent` (o `task_start` en Antigravity) está presente, se delega normalmente al subagente especializado de forma aislada.
  3. Si la herramienta de subagentes **no está disponible**, el Orquestador conmuta automáticamente a **Modo In-Process Secuencial**.
  4. En Modo In-Process, el mismo hilo adopta secuencialmente la identidad del especialista necesario emitiendo obligatoriamente el protocolo de trazabilidad simétrica:
     - Cabecera: `🤖 [ROL ACTIVO: <nombre-rol>] ➔ <Acción concisa en ejecución>`
     - Cierre: `🏁 [ROL COMPLETADO: <nombre-rol>] ➔ <Entregable / Artefacto persistido>`
  5. Se eliminan de las skills directivas que prohíban taxativamente operar en el hilo principal cuando no hay soporte de subagentes.

### 2.2. Pilar 2: Matriz de Gobernanza Proporcional
- **Problema resuelto**: Pausas artificiales de aprobación humana en lecturas, diagnósticos iniciales y auditorías técnicas sin impacto comercial ni destructivo.
- **Diseño**:
  1. **Nivel 1 (Consultivo / Totalmente Autónomo)**:
     - Se aplica a `/revelacion`, `/origen` de lectura/diagnóstico, auditorías técnicas de infraestructura, keyword research SEO, análisis de tracking y reportes de telemetría.
     - Regla: Si el presupuesto publicitario es `$0` y la operación no modifica producción ni destruye datos, el sistema **jamás detiene el flujo** ni registra una compuerta bloqueante en `Pendientes.md`.
  2. **Nivel 2 (Asistido / Autónomo con Documentación de Supuestos)**:
     - Aplicado a generación de borradores de código, maquetación UI preliminar y redacción de copys.
  3. **Nivel 3 (Supervisado / Compuerta Bloqueante Estricta)**:
     - Reservado exclusivamente para:
       a) Inversión o gasto en plataformas publicitarias con dinero real (> $0).
       b) Mutaciones destructivas en bases de datos (DROP, TRUNCATE, migración destructiva) o almacenamiento.
       c) Despliegues o cambios de configuración en entornos de producción.
       d) Aprobación del plan estratégico y backlog unificado en la Etapa P (Planificación) de RESPIRA®.
       e) Aprobaciones obligatorias de Spec y UX+ADR en el flujo `/dev` de ingeniería de software (salvo uso expreso de flags `--no-pause` o `--auto-approve`).
  4. Actualización del módulo `scripts/governance-sync.mjs` para validar la naturaleza del requerimiento antes de emitir un bloqueo Nivel 3.

### 2.3. Pilar 3: Motor de Acceso Dual a la Memoria Colectiva (`vault-client.mjs`)
- **Problema resuelto**: Cuando el usuario no tiene la aplicación Obsidian abierta en segundo plano, la Local REST API (`127.0.0.1:27123`) falla con `ECONNREFUSED` y los agentes no pueden documentar ni leer la memoria, interrumpiendo el flujo.
- **Diseño**:
  1. Se implementa el módulo centralizado `scripts/memoria/vault-client.mjs` que abstrae el almacenamiento físico de la memoria.
  2. **Estrategia Dual**:
     - **Canal Primario (REST API)**: Si la API de Obsidian responde en `http://127.0.0.1:27123`, las lecturas y escrituras se canalizan vía HTTP con el header `Authorization: Bearer <OBSIDIAN_API_KEY>`.
     - **Canal Secundario (Fallback Directo por Filesystem)**: Si la API no responde (`ECONNREFUSED` o timeout de 1500ms) y el usuario ha otorgado autorización previa en `.tete360-init.json` (`allowDirectFs: true`), el cliente accede y persiste directamente los archivos markdown en la ruta física del vault utilizando `node:fs`.
     - **Seguridad**: Se conserva la validación previa con `vault-security-scanner.mjs` para evitar persistencia accidental de credenciales antes de escribir tanto en REST como en filesystem.
  3. La memoria física en Obsidian jamás se interrumpe y permanece 100% actualizada sin buffers transitorios desfasados.

### 2.4. Pilar 4: Inicializador de Primer Uso (`/start` y `.tete360-init.json`)
- **Problema resuelto**: Falta de onboarding interactivo y configuración fragmentada entre diferentes máquinas de trabajo.
- **Diseño**:
  1. **Archivo de Estado de Entorno**: `.tete360-init.json` ubicado en la raíz del espacio de trabajo (ignorado en `.gitignore` para salvaguardar configuraciones locales de máquina).
  2. **Intercepción Automática**: Al recibir cualquier comando principal (`/origen`, `/respira`, `/dev`, etc.), el runtime verifica si existe `.tete360-init.json`. Si no existe, invoca de manera transparente el flujo interactivo `/start`.
  3. **Comando Dedicado `/start`**: Puede ser invocado en cualquier momento por el usuario para reconfigurar el entorno.
  4. **Responsabilidades del Wizard (`scripts/tete360-init.mjs`)**:
     - Paso 1: Detección y calibración del Sistema Operativo y runtime de Node.js.
     - Paso 2: Resolución y verificación del directorio de la Bóveda de Obsidian.
     - Paso 3: Comprobación de conectividad con Obsidian Local REST API (`127.0.0.1:27123`).
     - Paso 4: Confirmación explícita del usuario para autorizar el **Acceso Directo por Filesystem** al vault cuando Obsidian esté cerrado.
     - Paso 5: Calibración del modo de delegación (detección de subagentes vs modo in-process).
     - Paso 6: Generación y persistencia de `.tete360-init.json` y verificación de `.gitignore`.

### 2.5. Pilar 5: Resolución Dinámica y Multiplataforma de Rutas (`resolve-vault-path.mjs`)
- **Problema resuelto**: Rutas fijas acopladas a la unidad `D:\` en Windows (`D:\EquipoDev-Memoria` o `D:\tete360-memoria`) que rompen en macOS, Linux o discos C/E de Windows.
- **Diseño**:
  1. Se implementa el resolvedor unificado `scripts/resolve-vault-path.mjs`.
  2. **Jerarquía Estricta de Resolución**:
     ```text
     1. Argumento explícito CLI (--vault <ruta>)
     2. Variable de entorno $OBSIDIAN_VAULT_PATH
     3. Configuración persistida en .tete360-init.json (campo vaultPath)
     4. Detección automática en ubicaciones estándar del OS:
        - Windows: %USERPROFILE%\Documents\tete360-memoria (o EquipoDev-Memoria si existe)
        - macOS / Linux: $HOME/Documents/tete360-memoria (o EquipoDev-Memoria si existe)
     ```
  3. **Erradicación de Rutas Absolutas**: En todas las plantillas markdown, skills y fichas de despacho se reemplazan las referencias a `D:\EquipoDev-Memoria` por `<vault>` o por la variable resuelta dinámicamente.

---

## 3. Alternativas Consideradas y Descartadas

### Alternativa 1: Buffers de Memoria Volátil en Memoria RAM / SQLite Transitorio (Descartada)
- **Descripción**: Cuando Obsidian esté cerrado, escribir los artefactos en una base de datos local SQLite o en un directorio temporal `.cache/` y sincronizarlos cuando Obsidian se abra.
- **Motivo de Descarte**: Viola el principio fundacional de la agencia: *"Lo que no está en la memoria colectiva física, no existe"*. Crear buffers intermedios desconectados genera desfases de versión, conflictos de sincronización (merge conflicts) y riesgo de pérdida de datos si la sesión se cierra antes de sincronizar. El acceso directo al filesystem del vault escribe exactamente sobre los mismos archivos markdown que Obsidian lee, garantizando consistencia atómica e inmediata.

### Alternativa 2: Exigir Obligatoriamente la Ejecución de Obsidian Abierto (Descartada)
- **Descripción**: Mantener el sistema fallando con error y exigir al usuario que abra la aplicación Obsidian antes de poder continuar cualquier operación.
- **Motivo de Descarte**: Fricción operativa inaceptable. En entornos de integración continua (CI/CD), contenedores Docker, servidores headless o sesiones remotas por SSH, es inviable o innecesario ejecutar la GUI Electron de Obsidian. El acceso dual por filesystem desbloquea la operatividad en cualquier entorno desatendido.

### Alternativa 3: Eliminación Total de Subagentes a Favor de un Monolito de Rol (Descartada)
- **Descripción**: Eliminar la invocación de subagentes y hacer que un solo asistente maneje todo directamente en todos los entornos.
- **Motivo de Descarte**: En harnesses que sí soportan subagentes (como Claude Desktop, Antigravity multi-agente o arquitecturas modernas), la delegación asíncrona es superior porque aísla contextos de tokens, evita alucinaciones cruzadas y paraleliza tareas. La delegación adaptativa conserva lo mejor de ambos mundos mediante inspección de capacidades en runtime.

---

## 4. Contratos Técnicos de Archivos, Schemas y Funciones

### 4.1. Contrato de Configuración del Entorno (`.tete360-init.json`)
Ubicación: `<workspace-root>/.tete360-init.json` (protegido por `.gitignore`).

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "version": "1.0.0",
  "initializedAt": "2026-10-31T14:00:00.000Z",
  "environment": {
    "os": "win32",
    "platform": "windows",
    "nodeVersion": "v22.11.0",
    "harness": "antigravity"
  },
  "vault": {
    "path": "D:/EquipoDev-Memoria",
    "resolvedVia": "OBSIDIAN_VAULT_PATH",
    "allowDirectFs": true,
    "apiEnabled": true,
    "apiPort": 27123,
    "apiHost": "127.0.0.1"
  },
  "delegation": {
    "preferSubagents": true,
    "fallbackToInProcess": true,
    "subagentToolDetected": false
  },
  "governance": {
    "level1Autonomous": true,
    "level3StrictBudgetThreshold": 0,
    "level3StrictOnDestructiveMutations": true,
    "level3StrictOnProductionDeploy": true
  }
}
```

### 4.2. Contrato de API de Memoria Dual (`scripts/memoria/vault-client.mjs`)

```typescript
export interface VaultClientOptions {
  vaultPath?: string;
  allowDirectFs?: boolean;
  timeoutMs?: number;
}

export interface VaultFileResult {
  path: string;
  exists: boolean;
  content?: string;
  source: 'rest_api' | 'direct_fs';
  updatedAt?: string;
}

/**
 * Lee un archivo de la memoria física de Obsidian (REST API o Filesystem directo).
 */
export async function readVaultFile(
  relativeVaultPath: string, 
  options?: VaultClientOptions
): Promise<VaultFileResult>;

/**
 * Escribe un archivo en la memoria física de Obsidian, escaneando previamente seguridad contra secretos.
 */
export async function writeVaultFile(
  relativeVaultPath: string, 
  content: string, 
  options?: VaultClientOptions
): Promise<{ success: boolean; bytesWritten: number; source: 'rest_api' | 'direct_fs' }>;

/**
 * Verifica la existencia de un artefacto en el vault.
 */
export async function vaultFileExists(
  relativeVaultPath: string, 
  options?: VaultClientOptions
): Promise<boolean>;

/**
 * Determina el estado del motor dual de memoria.
 */
export async function getVaultConnectionMode(): Promise<{
  activeMode: 'rest_api' | 'direct_fs' | 'disconnected';
  vaultPath: string;
  apiReachable: boolean;
  directFsAuthorized: boolean;
}>;
```

### 4.3. Contrato del Resolvedor Dinámico de Rutas (`scripts/resolve-vault-path.mjs`)

```javascript
/**
 * Resuelve la ruta canónica del Vault de Obsidian sin asumir letras de unidad fijas.
 * @param {string} [cliOverridePath] - Ruta provista por flag CLI (--vault).
 * @returns {string} Ruta absoluta resuelta normalizada con separadores estándar.
 */
export function resolveVaultPath(cliOverridePath) { ... }
```

### 4.4. Contrato de Validación de Gobernanza Proporcional (`scripts/governance-sync.mjs`)

```javascript
/**
 * Evalúa si una operación requiere compuerta síncrona Nivel 3 o si procede de forma autónoma en Nivel 1.
 * @param {object} operacion - { tipo, gastoPublicitario, mutacionDestructiva, entornoProduccion }
 * @returns {{ nivel: 1 | 3, requierePausa: boolean, motivo?: string }}
 */
export function evaluateGovernanceGate(operacion) {
  const gasto = Number(operacion.gastoPublicitario || 0);
  const esDestructiva = Boolean(operacion.mutacionDestructiva);
  const esProd = operacion.entornoProduccion === true || operacion.entorno === 'production';

  if (gasto > 0) {
    return { nivel: 3, requierePausa: true, motivo: `Gasto publicitario real asignado: $${gasto} USD` };
  }
  if (esDestructiva) {
    return { nivel: 3, requierePausa: true, motivo: 'Mutación de datos o infraestructura destructiva identificada' };
  }
  if (esProd) {
    return { nivel: 3, requierePausa: true, motivo: 'Despliegue o modificación de configuración en entorno de Producción' };
  }
  return { nivel: 1, requierePausa: false };
}
```

### 4.5. Contrato de Banners Simétricos y Context-Folding en Handoffs
Cuando no haya soporte de subagentes y se opere in-process:
1. **Apertura obligatoria**:
   ```text
   🤖 [ROL ACTIVO: <nombre-rol>] ➔ <Acción concisa en ejecución>
   ```
2. **Cierre obligatorio**:
   ```text
   🏁 [ROL COMPLETADO: <nombre-rol>] ➔ <Entregable persistido en memoria>
   ```
3. **Compactación de Contexto (Context-Folding)**:
   - Los artefactos íntegros se persisten físicamente en `<vault>/Proyectos/<cliente>/...`.
   - En el chat de interacción únicamente se emite la síntesis ejecutiva estructurada (15 a 25 líneas con hallazgos clave y enlace local).

---

## 5. Seguridad, Permisos y Gestión de Secretos

1. **Gestión de Consentimiento para Acceso a Filesystem**:
   - El acceso directo al directorio del Vault en el OS **solo se activa** si el usuario lo consintió explícitamente en el wizard `/start` y quedó registrado como `allowDirectFs: true` en `.tete360-init.json`.
   - Si no hay autorización previa y la API de Obsidian está caída, el sistema emite una advertencia segura y pausa solicitando autorización humana en consola.
2. **Escaneo de Secretos Previo a Escritura**:
   - Todo flujo de persistencia física (sea por Local REST API o por acceso directo `fs`) invoca `scanContentForSecrets` antes de tocar el almacenamiento. Si se detecta un patrón de credencial o clave de API, el guardián arroja `VAULT_SECURITY_ALERT` y aborta la operación.
3. **Restricción de Bounded Vault**:
   - Las operaciones de lectura/escritura por filesystem se confinan estrictamente al subárbol de `vaultPath`. Todo intento de directory traversal (`../` o rutas absolutas fuera del vault) se rechaza con excepción de seguridad.
4. **Blindaje de `.tete360-init.json`**:
   - Se asegura automáticamente la inclusión de `.tete360-init.json` en `.gitignore` para impedir que las rutas absolutas de una estación de trabajo se filtren al control de versiones.

---

## 6. Plan de Implementación Atómico y Responsabilidades

```mermaid
flowchart TD
    subgraph Fase1 ["Fase 1: Utilidades Core y Resiliencia (backend-dev)"]
        T1["T1: Crear scripts/resolve-vault-path.mjs"]
        T2["T2: Implementar scripts/memoria/vault-client.mjs"]
        T3["T3: Crear scripts/tete360-init.mjs (Wizard /start)"]
        T4["T4: Actualizar scripts/governance-sync.mjs (evaluateGovernanceGate)"]
        T1 --> T2 --> T3 --> T4
    end

    subgraph Fase2 ["Fase 2: Adaptación de Skills y Scripts (backend-dev)"]
        T5["T5: Actualizar scripts/memoria-runner.mjs, setup.ps1 y setup.sh"]
        T6["T6: Actualizar skills de Orquestación (origen, respira, dev, feature, devfix)"]
        T7["T7: Crear skill dedicada /start (src/marketing/skills/start/SKILL.md)"]
        T8["T8: Sanitizar rutas hardcodeadas en plantillas y docs"]
        T4 --> T5 --> T6 --> T7 --> T8
    end

    subgraph Fase3 ["Fase 3: Verificación y Testing Automatizado (qa-engineer)"]
        T9["T9: Crear tests/operational-consistency.test.mjs"]
        T10["T10: Ejecutar suite integral (npm test y npm run security:scan)"]
        T11["T11: Empaquetar y actualizar hash (npm run package)"]
        T12["T12: Validar los 3 Casos de Uso Canónicos"]
        T8 --> T9 --> T10 --> T11 --> T12
    end
```

### 6.1. Tareas Asignadas a `backend-dev` (Desarrollo Core y Automatización)
- [ ] **Tarea 1.1**: Desarrollar `scripts/resolve-vault-path.mjs` con resolución jerárquica multiplataforma (CLI > ENV > config > OS defaults) y cero letras de unidad fijas.
- [ ] **Tarea 1.2**: Implementar `scripts/memoria/vault-client.mjs` con soporte transparente REST API + Fallback Filesystem directo (previa autorización de usuario) integrado con `vault-security-scanner.mjs`.
- [ ] **Tarea 1.3**: Desarrollar el inicializador interactivo `scripts/tete360-init.mjs` con detección automática de primer uso, generación de `.tete360-init.json` y blindaje en `.gitignore`.
- [ ] **Tarea 1.4**: Actualizar `scripts/governance-sync.mjs` agregando la función `evaluateGovernanceGate` para distinguir autonomía Nivel 1 en diagnósticos versus compuertas Nivel 3.
- [ ] **Tarea 1.5**: Adaptar `scripts/memoria-runner.mjs`, `setup.ps1` y `setup.sh` para consumir el resolvedor dinámico de vault.
- [ ] **Tarea 1.6**: Actualizar las directrices en `src/marketing/skills/origen/SKILL.md`, `respira/SKILL.md`, `marketing-rules/SKILL.md`, `packages/equipo-dev/src/skills/dev/SKILL.md` y `dev-rules/SKILL.md` con el patrón de delegación adaptativa y la matriz de gobernanza proporcional.
- [ ] **Tarea 1.7**: Crear la nueva skill interactiva `/start` en `src/marketing/skills/start/SKILL.md`.
- [ ] **Tarea 1.8**: Sanitizar todas las ocurrencias de `D:\EquipoDev-Memoria` en plantillas, markdown y scripts.

### 6.2. Tareas Asignadas a `qa-engineer` (Pruebas, Calidad y Certificación)
- [ ] **Tarea 2.1**: Crear `tests/operational-consistency.test.mjs` validando:
  - Cero rutas hardcodeadas con letras de unidad en `src/`, `skills/`, `scripts/` y `templates/`.
  - Bifurcación correcta de delegación adaptativa (`invoke_subagent` vs in-process).
  - Comportamiento de gobernanza proporcional (Nivel 1 autónomo en diagnósticos; Nivel 3 en decisiones críticas).
  - Resiliencia del cliente de memoria dual (REST API y fallback directo por filesystem).
  - Inicialización y parsing correcto de `.tete360-init.json`.
- [ ] **Tarea 2.2**: Ejecutar la suite completa (`npm test` y `npm run security:scan`) asegurando 100% de pruebas en verde.
- [ ] **Tarea 2.3**: Ejecutar `npm run package` para compilar la distribución oficial `dist/tete360.zip` y actualizar su checksum SHA-256.
- [ ] **Tarea 2.4**: Validar los 3 Casos Canónicos de la Spec (Caso 1: Diagnóstico consultivo en N1; Caso 2: Feature nueva `/dev`; Caso 3: Remediación `/devfix`).
- [ ] **Tarea 2.5**: Documentar el informe de certificación en `QA/QA - Version de Estabilizacion y Consistencia Operativa.md`.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas
- **Inmunidad ante ausencias de subagentes**: El sistema puede ejecutarse en cualquier harness monohilo o CLI sin arrojar fallos de herramientas faltantes.
- **Fluidez diagnóstica 100% autónoma**: Los análisis estratégicos y auditorías técnicas se completan sin pausas humanas innecesarias.
- **Portabilidad Multiplataforma**: TÊTE 360 se puede clonar y ejecutar en Windows, macOS y Linux sin requerir particiones de disco específicas ni rutas fijas.
- **Resiliencia Total de Memoria**: La persistencia física en Obsidian no depende de que la aplicación GUI esté abierta, eliminando el principal cuello de botella de integración.

### Riesgos Mitigados
- **Riesgo**: Acceso no autorizado o destructivo al filesystem fuera del vault.  
  *Mitigación*: Se exige autorización explícita previa en `/start` y se aplica confinamiento de rutas (*path containment*) contra directory traversal.
- **Riesgo**: Fuga de secretos en persistencia directa por filesystem.  
  *Mitigación*: Se reutiliza obligatoriamente el validador `assertVaultContentSafe` de `vault-security-scanner.mjs` antes de cualquier escritura a disco.

---
ADR listo para aprobación del dueño.

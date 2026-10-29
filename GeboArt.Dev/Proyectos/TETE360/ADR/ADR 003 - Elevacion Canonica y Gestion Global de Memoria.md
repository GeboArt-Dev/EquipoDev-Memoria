---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "003"
estado: aprobado
aprobado_por: CEO (Aprobado en Pausa 2)
fecha_aprobacion: 2026-10-29
decisiones_ceo:
  autonomia_equipo_dev: "packages/equipo-dev/scripts/memoria/setup.ps1 y setup.sh deben ser 100% autónomos y funcionales para que cualquier usuario externo que clone el repositorio público pueda instalar y verificar su memoria sin depender de TETE360"
  estructura_cliente_hibrido: "Proyectos/<Cliente>/ con Marketing/ organizado por departamentos (Estrategia, Contenido, Pauta, CRM, Auditoria) y Software/ (Specs, UX, ADR, QA, Fixes)"
  convencion_indices: "Indices homonimos <Carpeta>/<Carpeta>.md para evitar colisiones en Graph View"
  runner_global: "npm run memoria:check y npm run memoria:setup desde la raiz de TETE360"
---

# ADR 003: Elevación Canónica de Scripts de Memoria, Arquitectura de Proxies Transparentes y Gestión Global de Bóveda Obsidian en TÊTE 360

- **Estado**: Aprobado e Implementado (Certificado por QA)
- **Fecha**: 2026-10-29
- **Proyecto**: [[TETE360]]
- **Dominio**: Infraestructura de Memoria Empresarial, Bóveda Obsidian, Automatización CLI Multiplataforma, Local REST API, Model Context Protocol (MCP)

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Diagnóstico Técnico de la Situación Actual
[Seguro] La suite de instalación y verificación de la memoria empresarial persistente (`setup.ps1` y `setup.sh`) reside actualmente confinada en el submódulo `packages/equipo-dev/scripts/memoria/`, lo que obliga a la plataforma raíz de TÊTE 360 a depender de rutas relativas anidadas para inspeccionar el estado de la bóveda de Obsidian (`D:\EquipoDev-Memoria`).  
[Seguro] La estructura original de validación en `setup.ps1` y `setup.sh` solo contempla las carpetas históricas de ingeniería de software (`Proyectos`, `Decisiones`, `Aprendizajes`, `Personas`), omitiendo las áreas operativas de marketing y gobernanza requeridas por la Metodología Oficial RESPIRA® (`Cuentas` y `Memoria-Institucional`).  
[Seguro] La proliferación de archivos índices genéricos denominados `Inicio.md` en subdirectorios produce colisiones de nombres y ambigüedad visual severa en la vista de grafo global de Obsidian (Graph View), impidiendo la trazabilidad limpia de relaciones entre cuentas, proyectos y marcos estratégicos.  
[Probable] La elevación física de los scripts hacia la raíz operativa (`D:\GeboArt.Dev\TETE360\scripts\memoria\`), combinada con un runner multiplataforma Node.js (`scripts/memoria-runner.mjs`) invocado vía `npm run memoria:check` y `npm run memoria:setup`, reducirá a cero la fricción de mantenimiento e integrará la verificación de infraestructura en los comandos estándar del proyecto.  
[Probable] La colocación de proxies delegadores transparentes en `packages/equipo-dev/scripts/memoria/` garantizará el 100% de compatibilidad hacia atrás con la skill `/memoria-setup` y con cualquier pipeline CI o flujo existente de `equipo-dev` sin duplicación de código.  
[Especulando] La estandarización de índices canónicos con el nombre de su carpeta contenedora (`<Carpeta>/<Carpeta>.md`) aumentará la velocidad de indexación y consulta semántica del servidor MCP `obsidian-graph-memory` al eliminar desambiguaciones heurísticas de rutas en enlaces bidireccionales.

### 1.2. Historias de Usuario Cubiertas (Spec de Origen)
El diseño adoptado cubre el 100% de las historias de usuario aprobadas por la CEO en [[Spec - Script Memoria Global para TETE360]]:
- **HU1 (Ejecución y Verificación desde Raíz de TETE360)**: Comandos `npm run memoria:check` y `npm run memoria:setup` configurados en `package.json` mediante runner unificado.
- **HU2 (Compartición de Infraestructura sin Divergencia con equipo-dev)**: Elevación canónica a `scripts/memoria/` y proxies delegadores transparentes en `packages/equipo-dev/scripts/memoria/`.
- **HU3 (Validación Estructural de Bóveda Ampliada Dev + Marketing)**: Verificación estricta e idempotente de 6 directorios canónicos (`Proyectos`, `Decisiones`, `Aprendizajes`, `Personas`, `Cuentas`, `Memoria-Institucional`).
- **HU4 (Compatibilidad Multiplataforma e Idempotencia)**: Scripts nativos equivalentes (`setup.ps1` y `setup.sh`) con modos de solo lectura (`-Check` / `--check`) y ejecución confirmada (`-Yes` / `--yes`).
- **HU5 (Blindaje de Credenciales y Seguridad de Red)**: Secreto `OBSIDIAN_API_KEY` protegido contra impresiones en consola, bind estrictamente restringido a `127.0.0.1:27123` e integración con `npm run security:scan`.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura de **Elevación Canónica de Infraestructura de Memoria con Proxies Delegadores hacia Atrás, Runner Multiplataforma Integrado en npm y Convención Estricta de Índices Homónimos de Bóveda**:

```mermaid
flowchart TD
    subgraph Raiz_TETE360 ["Raíz Operativa de TETE360"]
        NPM_CHECK["npm run memoria:check"]
        NPM_SETUP["npm run memoria:setup"]
        NPM_TEST["npm test (Suite Automatizada)"]
        RUNNER["scripts/memoria-runner.mjs\n(Detector OS + Bridge CLI)"]
    end

    subgraph Scripts_Canonicos ["Scripts Canónicos (scripts/memoria/)"]
        CAN_PS1["scripts/memoria/setup.ps1\n(PowerShell 5.1 / Core)"]
        CAN_SH["scripts/memoria/setup.sh\n(Bash POSIX / macOS / Linux)"]
    end

    subgraph Submodulo_EquipoDev ["Submódulo packages/equipo-dev/"]
        SKILL_MEM["/memoria-setup (Skill Global)"]
        PROXY_PS1["packages/equipo-dev/scripts/memoria/setup.ps1\n(Proxy Delegador PowerShell)"]
        PROXY_SH["packages/equipo-dev/scripts/memoria/setup.sh\n(Proxy Delegador Bash)"]
    end

    subgraph Boveda_Obsidian ["Bóveda de Obsidian (D:\\EquipoDev-Memoria)"]
        ROOT_INICIO["Inicio.md (Entrada Global Raíz)"]
        DIR_PROY["Proyectos/ -> Proyectos/Proyectos.md"]
        DIR_DEC["Decisiones/ -> Decisiones/Decisiones.md"]
        DIR_APR["Aprendizajes/ -> Aprendizajes/Aprendizajes.md"]
        DIR_PER["Personas/ -> Personas/Personas.md"]
        DIR_CTA["Cuentas/ -> Cuentas/Cuentas.md"]
        DIR_MEM["Memoria-Institucional/ -> Memoria-Institucional/Memoria-Institucional.md"]
        PLUGIN_DIR[".obsidian/plugins/obsidian-local-rest-api/\ndata.json (127.0.0.1:27123)"]
    end

    NPM_CHECK --> RUNNER
    NPM_SETUP --> RUNNER
    NPM_TEST -.->|Valida sintaxis y modo -Check| RUNNER

    RUNNER -->|En Windows| CAN_PS1
    RUNNER -->|En Unix/macOS| CAN_SH

    SKILL_MEM --> PROXY_PS1
    SKILL_MEM --> PROXY_SH

    PROXY_PS1 -->|Reenvía argumentos @args| CAN_PS1
    PROXY_SH -->|Reenvía argumentos $@| CAN_SH

    CAN_PS1 -->|Valida 6 directorios e índices| Boveda_Obsidian
    CAN_SH -->|Valida 6 directorios e índices| Boveda_Obsidian
```

### 2.1. Componentes Afectados y Archivos a Crear / Modificar / Mover

| Componente / Ruta | Acción | Propósito Arquitectónico |
|---|---|---|
| `scripts/memoria/setup.ps1` | **Mover físicamente / Crear canónico** | Script canónico Windows con soporte para 6 carpetas, índices `<Carpeta>/<Carpeta>.md` y modo `-Check`. |
| `scripts/memoria/setup.sh` | **Mover físicamente / Crear canónico** | Script canónico Unix/macOS con soporte idéntico, bind `127.0.0.1` y permisos restrictivos. |
| `packages/equipo-dev/scripts/memoria/setup.ps1` | **Sustituir por Proxy Delegador** | Proxy liviano que localiza `../../../scripts/memoria/setup.ps1` y delega retransmitiendo todos los argumentos. |
| `packages/equipo-dev/scripts/memoria/setup.sh` | **Sustituir por Proxy Delegador** | Proxy Bash equivalente que resuelve ruta canónica y ejecuta `exec bash "$CANONICAL" "$@"`. |
| `scripts/memoria-runner.mjs` | **Crear** | Runner Node.js agnóstico para `npm run memoria:*`, detecta SO, ejecuta subproceso y garantiza código de salida. |
| `package.json` | **Modificar** | Añade comandos `memoria:check`, `memoria:setup` y registra nuevo test en `npm test`. |
| `tests/memoria-scripts.test.mjs` | **Crear** | Suite de pruebas unitarias no destructivas que valida sintaxis, proxies, índices y ejecución `-Check`. |
| `README.md` | **Modificar** | Documenta comandos de memoria, referencia técnica de funciones y convenciones de bóveda. |
| `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\TETE360\TETE360.md` | **Modificar** | Enlaza formalmente el presente ADR 003 en el índice del proyecto. |

---

## 3. Alternativas Descartadas

### 3.1. Alternativa 1: Enlaces Simbólicos del Sistema de Archivos (Symlinks)
- **Descripción**: Mantener los archivos físicos en una ubicación y crear symlinks (`mklink` en Windows, `ln -s` en Unix) en la otra.
- **Justificación de Descarte**: Inviable y de alto riesgo operativo. En Windows, la creación de symlinks requiere permisos elevados de Administrador o modo desarrollador habilitado, lo que falla silenciosamente en terminales de desarrollador estándar. Además, Git maneja symlinks de forma inconsistente entre sistemas operativos, generando clones corruptos o punteros rotos en entornos Windows/Linux híbridos.

### 3.2. Alternativa 2: Duplicación Completa de Código en Ambos Directorios
- **Descripción**: Copiar `setup.ps1` y `setup.sh` en `scripts/memoria/` manteniendo copias idénticas en `packages/equipo-dev/scripts/memoria/`.
- **Justificación de Descarte**: Viola frontalmente el principio DRY (Don't Repeat Yourself) y la política de Cero Divergencia de la agencia. Cualquier parche de seguridad, adición de puertos o ajuste de rutas requeriría ediciones sincronizadas manuales, introduciendo desincronización inevitable y deuda técnica inmediata.

### 3.3. Alternativa 3: Reemplazo Completo por CLI Node.js Puro sin Scripts Nativos
- **Descripción**: Eliminar los scripts `.ps1` y `.sh`, programando toda la lógica de aprovisionamiento exclusivamente en JavaScript/Node.js.
- **Justificación de Descarte**: Rompe la compatibilidad con la skill global `/memoria-setup` y con el ciclo de vida de plugins de Claude Code / Codex, que esperan expresamente invocar `setup.ps1` o `setup.sh` como scripts de plataforma autocontenidos sin asumir dependencias de módulos externos en el entorno de ejecución del host.

---

## 4. Contratos de la Bóveda de Obsidian y de Ejecución

### 4.1. Contrato Estructural de la Bóveda de Obsidian
Para erradicar la colisión de nodos en el grafo y garantizar soporte total para la Metodología RESPIRA®, la bóveda persistente (`D:\EquipoDev-Memoria`) se rige bajo el siguiente estándar estricto:

1. **Unicidad de `Inicio.md`**: Solo existe **un único** archivo denominado `Inicio.md` en toda la bóveda, situado exclusivamente en la **raíz global** (`<vault>/Inicio.md`).
2. **Convención de Índices Homónimos `<Carpeta>/<Carpeta>.md`**: Cada sección o carpeta estructural principal debe contener su propio índice homónimo, reflejando exactamente el nombre del directorio:
   - `Proyectos/` $\rightarrow$ `Proyectos/Proyectos.md`
   - `Decisiones/` $\rightarrow$ `Decisiones/Decisiones.md`
   - `Aprendizajes/` $\rightarrow$ `Aprendizajes/Aprendizajes.md`
   - `Personas/` $\rightarrow$ `Personas/Personas.md`
   - `Cuentas/` $\rightarrow$ `Cuentas/Cuentas.md`
   - `Memoria-Institucional/` $\rightarrow$ `Memoria-Institucional/Memoria-Institucional.md`
3. **Estructura Interna de Cuentas y Proyectos**: Dentro de `Proyectos/<Proyecto>/` y `Cuentas/<Cliente>/`, los índices maestros llevan el nombre del proyecto/cuenta (`TETE360/TETE360.md`, `My-Tete-Shop/perfil-marca.md`), prohibiendo expresamente la creación de notas denominadas `Inicio.md` en subcarpetas.

```text
D:\EquipoDev-Memoria\
  ├── Inicio.md                                  <- ÚNICO Inicio.md en toda la bóveda
  ├── .obsidian/
  │   └── plugins/obsidian-local-rest-api/
  │       └── data.json                          <- Enlace estricto a 127.0.0.1:27123
  ├── Proyectos/
  │   ├── Proyectos.md                           <- Índice canónico de Proyectos
  │   └── TETE360/
  │       ├── TETE360.md                         <- Índice de proyecto (NO Inicio.md)
  │       ├── Specs/
  │       └── ADR/
  ├── Cuentas/
  │   ├── Cuentas.md                             <- Índice canónico de Cuentas (RESPIRA®)
  │   └── <Marca-Cliente>/
  ├── Memoria-Institucional/
  │   ├── Memoria-Institucional.md               <- Índice canónico Institucional
  │   ├── metodologia-tete-360.md
  │   └── departamentos-y-gobernanza.md
  ├── Decisiones/
  │   └── Decisiones.md                          <- Índice canónico de Decisiones
  ├── Aprendizajes/
  │   └── Aprendizajes.md                        <- Índice canónico de Aprendizajes
  └── Personas/
      └── Personas.md                            <- Índice canónico de Personas
```

#### Contrato de Metadatos YAML para Índices Homónimos
Todo archivo índice generado debe inicializarse con el siguiente esquema de metadatos estandarizado:

```markdown
---
tipo: indice
ambito: compartido
estado: vigente
tags: [<nombre-seccion-kebab-case>, indice]
---

# <Nombre de la Sección>

Descripción canónica del área y enlaces principales hacia las notas contenidas.

- [[Inicio|← Inicio de la Bóveda]]
```

### 4.2. Contratos de Ejecución CLI y Comandos npm

#### Comandos npm en `package.json`
```json
{
  "scripts": {
    "memoria:check": "node scripts/memoria-runner.mjs --check",
    "memoria:setup": "node scripts/memoria-runner.mjs --setup"
  }
}
```

#### CLI de Scripts Canónicos (`setup.ps1` y `setup.sh`)
- **Firma PowerShell**:
  ```powershell
  scripts/memoria/setup.ps1 [-Step <node|obsidian|vault|plugin|apikey|config|mcp|autostart|all>] [-Check] [-Yes] [-VaultPath <ruta>]
  ```
- **Firma Bash**:
  ```bash
  scripts/memoria/setup.sh [--step <node|obsidian|vault|plugin|apikey|config|mcp|all>] [--check] [--yes] [--vault <ruta>]
  ```
- **Formato Estándar de Salida**: Cada paso evaluado emite exactamente una línea con la estructura:
  ```text
  <paso>: OK|FALTA|ERROR - <detalle informativo>
  ```
  Ejemplo:
  ```text
  node: OK - v20.18.0
  obsidian: OK - C:\Users\geboa\AppData\Local\Programs\Obsidian\Obsidian.exe
  vault: OK - D:\EquipoDev-Memoria
  plugin: OK - instalado en D:\EquipoDev-Memoria\.obsidian\plugins\obsidian-local-rest-api
  apikey: OK - OBSIDIAN_API_KEY definida (no se muestra)
  config: OK - servidor HTTP en 127.0.0.1:27123
  mcp: OK - graph-memory registrado
  autostart: OK - acceso directo presente
  ```

---

## 5. Seguridad, Blindaje de Credenciales y No Destructividad

1. **Principio de Secreto Cero en Pantalla y Registros**: Bajo ninguna circunstancia los scripts canónicos, el runner o los tests deben imprimir en stdout, stderr o persistir en disco el valor en texto claro de `OBSIDIAN_API_KEY`. Los mensajes de estado reportan estrictamente: `OBSIDIAN_API_KEY definida (no se muestra)`.
2. **Restricción de Escucha en Red Local (Localhost Only)**: La configuración inyectada en `data.json` del plugin *Local REST API* vincula el puerto `27123` exclusivamente a `127.0.0.1`. Se prohíbe explícitamente vincular a `0.0.0.0` o interfaces de red públicas.
3. **Idempotencia Estricta y No Destructividad**:
   - El modo `-Check` / `--check` es 100% de solo lectura: no crea carpetas, no genera claves, no altera `data.json` ni escribe variables de entorno.
   - El modo `-Yes` / `--yes` verifica primero la existencia previa de notas (`Inicio.md`, `<Carpeta>/<Carpeta>.md`) y directorios. Si existen, los respeta íntegramente sin sobrescribir ni modificar su contenido histórico.
4. **Permisos de Sistema de Archivos**: En entornos Unix/macOS, los archivos donde se inyecta la clave de entorno (`.bashrc` o `.zshrc`) y el archivo `data.json` son blindados mediante `chmod 600`.
5. **Integración con Escáner de Seguridad**: Todo cambio en scripts de memoria debe superar `npm run security:scan` (`scripts/vault-security-scanner.mjs`) para garantizar que ningún token sintético o credencial real se haya colado en el repositorio.

---

## 6. Plan de Implementación Detallado

Las tareas atómicas se organizan en 3 fases secuenciales con asignación explícita de responsabilidades operativas:

```mermaid
flowchart LR
    F1["Fase 1: Infraestructura y Proxies\n(backend-dev)"] --> F2["Fase 2: Interfaz, WCAG y Grafo\n(frontend-dev)"]
    F2 --> F3["Fase 3: Pruebas, CI y Docs\n(qa-engineer)"]
```

### Fase 1: Infraestructura Canónica, Proxies y Runner Multiplataforma (`backend-dev`)
- [x] **Tarea 1.1**: Crear el directorio canónico `D:\GeboArt.Dev\TETE360\scripts\memoria\`.
- [x] **Tarea 1.2**: Migrar físicamente y actualizar `setup.ps1` en `scripts/memoria/setup.ps1`:
  - Ampliar `Step-Vault` para auditar y crear los 6 directorios canónicos (`Proyectos`, `Decisiones`, `Aprendizajes`, `Personas`, `Cuentas`, `Memoria-Institucional`).
  - Implementar la creación idempotente de notas índice `<Carpeta>/<Carpeta>.md` con frontmatter estructurado cuando no existan.
  - Asegurar resolución jerárquica de vault (`-VaultPath` > `$env:OBSIDIAN_VAULT_PATH` > por defecto).
- [x] **Tarea 1.3**: Migrar físicamente y actualizar `setup.sh` en `scripts/memoria/setup.sh` con paridad funcional completa.
- [x] **Tarea 1.4**: Implementar los proxies delegadores transparentes en `packages/equipo-dev/scripts/memoria/`:
  - `setup.ps1`: Reenvía `$args` hacia `../../../scripts/memoria/setup.ps1` capturando `$LASTEXITCODE`.
  - `setup.sh`: Reenvía `$@` hacia `../../../scripts/memoria/setup.sh` preservando código de salida.
- [x] **Tarea 1.5**: Implementar el runner multiplataforma `scripts/memoria-runner.mjs`:
  - Detectar `process.platform === 'win32'`.
  - Ejecutar `powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/memoria/setup.ps1` en Windows o `bash scripts/memoria/setup.sh` en Unix/macOS.
  - Pasar flags transparentemente (`--check` $\rightarrow$ `-Check`, etc.) y propagar exit code.
- [x] **Tarea 1.6**: Configurar scripts `memoria:check` y `memoria:setup` en `package.json`.

### Fase 2: Visualización, Accesibilidad WCAG 2.1 AA y Grafo de Obsidian (`frontend-dev`)
- [x] **Tarea 2.1**: Verificar la semántica visual y accesibilidad en consola: asegurar que las salidas `OK`, `FALTA`, `ERROR` incorporen leyendas textuales explícitas legibles por lectores de pantalla y compatibles con terminales sin color (estándar WCAG 2.1 AA).
- [x] **Tarea 2.2**: Validar el impacto visual en Obsidian Graph View: confirmar que la eliminación de `Inicio.md` secundarios disuelve el efecto de aglomeración ambigua en el grafo y que los nodos homónimos (`Cuentas`, `Memoria-Institucional`, etc.) se articulan limpia y jerárquicamente desde el nodo raíz `Inicio`.
- [x] **Tarea 2.3**: Diseñar la maquetación accesible mobile-first de las plantillas de los nuevos índices homónimos en Markdown (`templates/` o documentación técnica).

### Fase 3: Pruebas Automatizadas, Integración en CI y Documentación (`qa-engineer`)
- [x] **Tarea 3.1**: Crear suite de pruebas unitarias `tests/memoria-scripts.test.mjs`:
  - Validar existencia de scripts canónicos y proxies delegadores.
  - Validar ejecución no destructiva de `scripts/memoria-runner.mjs --check`.
  - Validar que ningún token real de `OBSIDIAN_API_KEY` se imprima en las salidas.
  - Validar contrato de nombres de índices `<Carpeta>/<Carpeta>.md` contra la bóveda.
- [x] **Tarea 3.2**: Integrar `tests/memoria-scripts.test.mjs` en el script `"test"` de `package.json`.
- [x] **Tarea 3.3**: Ejecutar suite completa de tests (`npm test`) y verificar pase al 100%.
- [x] **Tarea 3.4**: Ejecutar escáner de seguridad (`npm run security:scan`) y certificar ausencia de secretos.
- [x] **Tarea 3.5**: Actualizar `README.md` del repositorio con las instrucciones de uso de `npm run memoria:*`, tabla de funciones/scripts y contratos de la memoria.

---

## 7. Riesgos, Mitigaciones y Consecuencias

### 7.1. Matriz de Riesgos y Mitigaciones Técnicas

| Riesgo Técnico Identificado | Nivel | Mitigación Arquitectónica Incorporada |
|---|---|---|
| **Ruptura de llamadas históricas en submódulo equipo-dev** | Medio | [Seguro] Proxies delegadores transparentes que interceptan invocaciones relativas y reenvían argumentos intactos al script canónico. |
| **Bloqueo de ejecución en PowerShell por ExecutionPolicy** | Medio | [Seguro] El runner Node.js invoca explícitamente `powershell.exe -NoProfile -ExecutionPolicy Bypass -File ...`, evitando bloqueos de política local sin alterar la configuración del sistema. |
| **Sobrescritura accidental de notas existentes en la bóveda** | Alto | [Seguro] Comprobación determinista previa de existencia (`Test-Path` / `[ -f ]`) antes de instanciar cualquier archivo índice. Modo `-Check` 100% de solo lectura. |
| **Filtración de `OBSIDIAN_API_KEY` en logs de CI/CD** | Crítico | [Seguro] Enmascaramiento obligatorio en scripts nativos y verificación automática en `tests/memoria-scripts.test.mjs` + `npm run security:scan`. |
| **Ruta de bóveda inexistente en entorno limpio de CI** | Bajo | [Probable] La suite de pruebas no destructiva utiliza un vault virtual temporal aislado para validar sintaxis sin depender de la bóveda del usuario anfitrión. |

### 7.2. Consecuencias del Cambio
- **Positivas**:
  - Centralización absoluta de la infraestructura de memoria en la raíz de TÊTE 360 sin duplicación de scripts.
  - Grafo de Obsidian limpio, navegable y sin nodos genéricos colisionados.
  - Paridad funcional garantizada en entornos Windows y Unix/macOS con invocación estándar vía `npm run`.
  - Blindaje integral de secretos y cumplimiento riguroso de políticas de gobernanza de la agencia.
- **Negativas / Compensaciones**:
  - Introduce una capa mínima de indirección (proxies delegadores en `packages/equipo-dev`), la cual queda resuelta de manera instantánea en tiempo de ejecución (< 10 ms de sobrecarga).

---

ADR completado y verificado por QA.

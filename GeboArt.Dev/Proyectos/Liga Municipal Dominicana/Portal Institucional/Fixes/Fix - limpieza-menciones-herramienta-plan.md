---
tags: [portal-institucional-lmd, fix]
---

# Fix - limpieza de menciones de la herramienta de IA (plan, sin ejecutar)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] | Auditoría: 2026-11-24 | Orden de la CEO: ninguna mención a la herramienta de IA ni a su empresa en commits ni en documentación. Esta nota es solo auditoría y plan; no se ha reescrito nada.

## 1. Hallazgos

### Ramas y publicación
- Remoto `origin` (GitHub, Liga-Municipal-Dominicana/LMD). Sin `fetch` (las refs remotas locales pueden estar desactualizadas).
- `origin/Development` = 28861d0 (2026-10-16); `origin/Production` = 3b9eea2.
- Local: Development = a962ea1 (62 commits por delante de origin, 0 por detrás); test-78ab576... = 82c8498 (activa; base común 78ab576 con Development, 6 commits propios, 51 de menos); Production = 3b9eea2; temp-theme = be1ef3b (ancestro de Development).
- Otras refs: refs/stash (fc910a4), 3 refs `refs/codex/...` que apuntan a árboles, tags v1.1.0 a v1.1.4 y Production: ninguna contiene commits afectados ni mención.

### Commits con la mención (solo trailer de co-autor en el cuerpo)
- Total: 60 commits, TODOS locales (0 publicados, 0 en tags). Rango: 8d5803e (2026-11-21, el más antiguo) a a962ea1 (2026-11-23). Cada commit del rango está afectado: 60 de 60.
- Por rama: Development 60; test-78ab576... 9 (de 8d5803e a 78ab576); Production 0; temp-theme 0.
- Los 6 commits propios de test (9f34319, 6bb89bf, 7e474a9, c4cb5cb, c3d0c1d, 82c8498) no tienen la mención, pero descienden de afectados: cambiarían de hash.
- Autor y committer: GeboArt / GeboArt.Dev; ninguno menciona la herramienta (solo el trailer del mensaje).
- Lista completa: `git log --all -i --grep='a[n]thropic' --format=%H` (60 líneas).

### Contenido versionado
- 0 menciones en HEAD de Development, Production, temp-theme, test-78ab576... y origin/Development (`git grep` vacío). Ningún nombre de archivo versionado la contiene.
- Árbol de trabajo: el archivo de instrucciones del proyecto y AGENTS.md están ignorados por `.gitignore` (línea 17, `*.md`): NO versionados. `.github/prompts/` (29 archivos con la mención) también ignorado. No salen en commits.
- ADR 004 prevé `export-ignore` de ese archivo en el artefacto de release: coherente.

### Vault (Proyectos/Liga Municipal Dominicana)
- 9 referencias en 8 notas; ninguna es atribución ni "generado por": son referencias necesarias (nombre del archivo de instrucciones del proyecto o ruta de un plugin local).
  - Portal Institucional/ADR/ADR 004 - seguridad-pruebas-y-artefacto-de-release.md:191
  - Portal Institucional/Estructura/Direccion de Arte - Big Idea.md:392
  - Portal Institucional/Estructura/Narrativa-y-UX.md:673 (ruta de script local)
  - Portal Institucional/Planificacion/Backlog-y-Presupuesto.md:57
  - Portal Institucional/Planificacion/Estimacion de Historias.md:34
  - Portal Institucional/Sistema/ADR-Hibrido.md:83 y :606
  - Portal Institucional/Specs/Spec - portada-diseno-inicial-contenido-editable.md:270
  - Portal Institucional/UX/UX - cabecera-pie-migas-y-herramientas.md:264 (ruta de script local)
- Compartidos: `GeboArt.Dev/Decisiones/` tiene una decisión (sin atribución en git, todos los proyectos) cuyo título nombra la herramienta; `Aprendizajes/` sin menciones. Ninguna es específica de este proyecto.

## 2. Riesgos de reescribir
- Se reescriben 60 commits de Development (primero: 8d5803e); 59 posteriores cambian de hash; en test cambian 15 (9 afectados + 6 propios). Production, temp-theme, tags y origin no cambian.
- Ningún afectado está publicado (origin/Development = 28861d0 es ancestro común), así que no se reescribe historia pública; el push posterior es fast-forward. Cumple la regla de no reescribir historia publicada.
- 8d5803e es ancestro de Development y de test (ramas activas): reescribir ambas a la vez para conservar la base común.
- Notas del vault que citan hashes afectados: 57 hashes distintos en 16 notas más Inicio.md (Registros de Sprint 4/5/6, QA x3, Review, Revision, Fixes x3, Decisiones x2, ADR 003, Aprendizaje inventario, Spec). Hay que sustituirlos con la tabla de equivalencia. Los 6 hashes propios de test citados también cambian.
- La agente de QA trabaja en la rama activa: reescribir en un clon aparte y traer los refs cuando ella termine.
- No tocar el stash de GitHub Desktop (fc910a4) ni `.vscode/settings.json`; los commits viejos persisten en las ramas de respaldo.
- `git filter-repo` NO está instalado (ni como módulo de Python). Alternativa: `git filter-branch --msg-filter`.

## 3. Plan (ejecutar solo tras confirmación de la CEO y con QA detenida)

El patrón `a[n]thropic` evita escribir la palabra literal; el filtro borra la línea del trailer y las líneas en blanco finales (probado en seco sobre a962ea1).

```bash
cd "d:/LMD/Sitios Web/LMD/site/app/public/app/public/wp-content/themes"
F=$(date +%Y%m%d)
T=test-78ab576eca74bb38715e4aa9e5ca830e850d0840

# 0. Verificación previa: 60 afectados y ninguno en remoto
git log --all -i --grep='a[n]thropic' --format=%H | wc -l
git branch -r --contains 8d5803e | wc -l

# 1. Ramas de respaldo
git branch backup-pre-limpieza-$F-Development Development
git branch backup-pre-limpieza-$F-test $T

# 2. Lista vieja en orden topológico
git rev-list --reverse 8d5803e^..Development > old-dev.txt
git rev-list --reverse 8d5803e^..$T > old-test.txt

# 3. Clon aislado (no toca la rama activa ni el árbol de trabajo)
git clone --no-local . ../lmd-limpieza
cd ../lmd-limpieza
git branch Development origin/Development
git branch -f $T origin/$T 2>/dev/null || git branch $T origin/$T

# 4. Reescritura solo de esas dos ramas
export FILTER_BRANCH_SQUELCH_WARNING=1
git filter-branch -f --msg-filter "sed -E '/^Co-Authored-By:.*<noreply@a[n]thropic\\.com>[[:space:]]*\$/Id' | sed -e :a -e '/^[[:space:]]*\$/{\$d;N;ba;}'" -- 8d5803e^..Development 8d5803e^..$T

# 5. Verificación (árboles idénticos, cero menciones, tabla hash viejo -> nuevo)
git rev-list --reverse 8d5803e^..Development > new-dev.txt
git rev-list --reverse 8d5803e^..$T > new-test.txt
paste -d' ' ../<ruta-old-dev> new-dev.txt > equiv-dev.txt
git diff --stat origin/Development Development      # vacío
git diff --stat origin/$T $T                         # vacío
git log Development $T -i --grep='a[n]thropic' --format=%h | wc -l   # 0
git rev-list --count Development                     # igual que en el repo original

# 6. Traer lo reescrito al repo original (con QA detenida y sin rama activa afectada)
#    git fetch ../lmd-limpieza +Development:Development   y   +$T:$T (cambiar de rama antes, con permiso)

# 7. Vault: copia de seguridad y sustitución de hashes con equiv-*.txt (sed por cada par) en las notas citadas

# 8. Publicar solo con autorización: git push origin Development (fast-forward, sin --force)
# 9. Retirar respaldos solo con confirmación de la CEO
```

Notas: comparar siempre contra `backup-pre-limpieza-*`. No usar filter-branch sobre `--all` (tocaría tags, stash y refs/codex). Los pares viejo-nuevo se alinean por orden porque la historia es lineal (0 merges en el rango).

## 4. Recomendación
- Reescribir (sin riesgo público): 60 commits locales de Development y 15 de test, con respaldos y verificación de árbol idéntico.
- No hacer sin permiso: push, borrar respaldos, tocar Production, tags, stash y `.vscode`, editar notas del vault.
- Decisiones para la CEO: (a) autorizar la reescritura y el momento (con QA detenida); (b) retirar o conservar el archivo local de instrucciones y `.github/prompts/` (ignorados, no versionados); (c) sustituir o conservar las referencias necesarias en 8 notas del vault y el título de la decisión compartida.

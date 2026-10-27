"""Migración documental verificable; no modifica la evidencia de la fase anterior."""
import argparse
import collections
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re
import urllib.parse
import zipfile

AREA = 'GeboArt.Dev/Proyectos/'
SELF = AREA + 'EquipoDev-Memoria/'
EVIDENCE = SELF + 'Validacion/Adaptacion/'
PROJECTS = ('AgendyDB', 'Equipo-Dev', 'Kelor Original Clothing', 'Municipalidad En Tus Manos')


def sha(data):
    return hashlib.sha256(data).hexdigest()


def safe(root, name):
    p = (root / name).resolve()
    if not p.is_relative_to(root.resolve()) or p == root.resolve():
        raise ValueError('Ruta fuera de bóveda: ' + name)
    return p


def inventory(root):
    return {p.relative_to(root).as_posix(): p for p in root.rglob('*') if p.is_file()
            and not any(x in {'.git', '.obsidian', '__pycache__'} for x in p.relative_to(root).parts)
            and not p.relative_to(root).as_posix().startswith(EVIDENCE)}


def decode(data):
    for enc in ('utf-8-sig', 'cp1252'):
        try:
            return data.decode(enc), enc
        except UnicodeDecodeError:
            pass
    raise ValueError('Codificación desconocida')


def visible(text):
    out = list(text)
    fence = None
    offset = 0
    for line in text.splitlines(keepends=True):
        m = re.match(r'^\s*(`{3,}|~{3,})', line)
        masked = bool(fence or m)
        if m:
            if fence and m[1][0] == fence[0] and len(m[1]) >= len(fence):
                fence = None
            elif not fence:
                fence = m[1]
        if masked:
            out[offset:offset + len(line)] = ' ' * len(line)
        offset += len(line)
    masked = ''.join(out)
    for m in re.finditer(r'(`+)([^\n]*?)\1', masked):
        out[m.start():m.end()] = ' ' * (m.end() - m.start())
    return ''.join(out)


def link_spans(text):
    masked = visible(text)
    occupied = []
    for m in re.finditer(r'!?\[\[([^\]\n]+)\]\]', masked):
        target = m[1].split('|', 1)[0]
        start = m.start(1)
        occupied.append((m.start(), m.end()))
        yield 'wiki', start, start + len(target), target
    for m in re.finditer(r'!?\[[^\]\n]+\]\(', masked):
        if any(a <= m.start() < b for a, b in occupied):
            continue
        start = m.end()
        if masked[start:start+2] == '?:':
            continue
        if masked[start:start+1] == '<':
            end = masked.find('>', start + 1)
            if end >= 0 and masked[end+1:end+2] == ')':
                yield 'markdown', start, end + 1, text[start:end+1]
            continue
        depth = 1
        end = start
        while end < len(masked) and masked[end] != '\n':
            if masked[end] == '(':
                depth += 1
            elif masked[end] == ')':
                depth -= 1
                if not depth:
                    break
            end += 1
        if depth == 0:
            yield 'markdown', start, end, text[start:end]


def external(target):
    return bool(re.match(r'^(?:/?[a-z]:|[a-z][a-z0-9+.-]*:|//)', target, re.I))


def resolve(source, kind, raw, names):
    target = urllib.parse.unquote(raw.strip('<>')).replace('\\', '/')
    if external(target):
        return 'externo', []
    if target.startswith('#'):
        return 'ancla', []
    target = target.split('#', 1)[0]
    lower = {n.casefold(): n for n in names}
    candidates = [target, str(PurePosixPath(source).parent / target)]
    if kind == 'markdown':
        candidates.reverse()
    for value in candidates:
        value = os.path.normpath(value).replace('\\', '/')
        for candidate in (value, value + '.md'):
            if candidate.casefold() in lower:
                return 'resuelto', [lower[candidate.casefold()]]
    if kind == 'wiki':
        found = [n for n in names if n.casefold().endswith('/' + target.casefold())
                 or n.casefold().endswith('/' + target.casefold() + '.md')]
        if len(found) == 1:
            return 'resuelto', found
        if found:
            return 'ambiguo', found
    return 'roto', []


def diagnose(contents):
    result = []
    for source, data in contents.items():
        if not source.endswith('.md'):
            continue
        text, _ = decode(data)
        for kind, _, _, raw in link_spans(text):
            status, targets = resolve(source, kind, raw, contents)
            result.append(dict(source=source, kind=kind, target=raw, status=status, destinations=targets))
    return result


def classify_plan(name, text):
    title = next((x.lstrip('# ').strip() for x in text.splitlines() if x.startswith('#')), name)
    key = (name + ' ' + title).casefold()
    if re.search(r'decisi[oó]n', key):
        category = 'Decisiones'
    elif re.search(r'respuesta.proveedor|handover|separaci[oó]n.*documentaci|actualiza.*documentaci|actualiza.*readme|readme_separacion', key):
        category = 'Contexto'
    elif re.search(r'fix|hotfix|correcci[oó]n|corregir|diagn[oó]stico|forense|mojibake|warnings', key):
        category = 'Fixes/Planes'
    elif re.search(r'release|deploy|publish|despliegue|runtime.node', key):
        category = 'Operaciones/Entregas'
    elif re.search(r'auditoria.*resultado|m[eé]tricas|metricas', key):
        category = 'QA/Planes'
    elif re.search(r'\bux\b|_ux_|responsive|visual|alineaci[oó]n|item.card.space|homogeneidad|reubicar', key):
        category = 'UX/Planes'
    elif re.search(r'contrato|arquitectura|bff|cache.freshness.policy|idempotencia', key):
        category = 'Arquitectura/Planes'
    else:
        category = 'Specs/Planes'
    return category, 'Propósito de la nota: ' + title


def destination(source, data):
    if not source.startswith(AREA):
        return source, 'Conservado fuera de proyectos migrados'
    rel = source[len(AREA):]
    project, _, local = rel.partition('/')
    base = AREA + project + '/'
    p = PurePosixPath(local)
    parts = p.parts
    target = local
    reason = 'Categoría canónica existente'
    if project == 'AgendyDB' and local.startswith('docs/'):
        folder = {'architecture.md': 'Arquitectura', 'domain-model.md': 'Arquitectura',
                  'sqlserver-support-matrix.md': 'Arquitectura/Datos', 'execution-safety-policy.md': 'Operaciones',
                  'roadmap.md': 'Specs'}[p.name]
        target = folder + '/' + p.name
    elif project == 'Equipo-Dev' and local.startswith('docs/'):
        target = {'specs': 'Specs', 'adr': 'ADR', 'qa': 'QA'}[parts[1]] + '/' + '/'.join(parts[2:])
    elif project == 'Kelor Original Clothing':
        folder = parts[0]
        tail = '/'.join(parts[1:])
        if folder == 'Aprendizaje': target = 'Aprendizajes/' + tail
        elif folder == 'Backend': target = 'Specs/Backend/' + tail
        elif folder == 'Frontend':
            dest = 'Specs/Frontend' if p.name.startswith('Plan') else 'Arquitectura/Frontend' if 'Desarrollo' in p.name else 'Contexto/Frontend' if 'Home' in p.name else 'Operaciones/Frontend'
            target = dest + '/' + tail
        elif folder == 'DataBaseMs': target = 'Operaciones/DataBaseMs/' + tail
        elif folder == 'Estado': target = 'Contexto/' + tail
        elif folder == 'design-system': target = 'UX/Sistema de diseño/' + tail
        elif folder == 'requirements':
            dest = 'Recursos/Requisitos' if p.suffix != '.md' else 'QA/Requisitos' if p.name == 'audit.md' else 'QA/Seguridad' if p.name.startswith('github-issues') else 'Specs/Requisitos'
            target = dest + '/' + p.name
        elif folder == 'workplans':
            if p.suffix.lower() != '.md':
                target = 'Recursos/Evidencias/' + tail
            else:
                category, reason = classify_plan(p.name, decode(data)[0])
                target = category + '/' + p.name
    elif project == 'Municipalidad En Tus Manos' and parts[0] == 'Versión 2':
        if p.suffix != '.md':
            target = 'Recursos/Importacion/' + local
        else:
            area = parts[1]
            num = area.split('-')[0]
            cat = 'Contexto' if num == '00' or len(parts) == 2 else 'Specs' if num in {'01','09','16'} else 'Operaciones' if num in {'08','21'} else 'QA' if num in {'14','17'} else 'ADR' if num == '99' else 'UX' if num == '19' else 'Arquitectura'
            target = cat + '/Versión 2/' + ('/'.join(parts[2:]) if num == '99' else '/'.join(parts[1:]))
    if target != local and reason == 'Categoría canónica existente':
        reason = 'Mapa ADR 002: ' + parts[0] + ' → ' + target.split('/')[0]
    return base + target, reason


def metadata(text, source, target):
    project = target[len(AREA):].split('/')[0]
    category = target[len(AREA) + len(project) + 1:].split('/')[0]
    kind = {'Specs':'spec','ADR':'adr','QA':'qa','Fixes':'fix','UX':'ux','Decisiones':'decision','Aprendizajes':'aprendizaje','Arquitectura':'arquitectura','Operaciones':'operaciones','Contexto':'contexto'}.get(category, 'indice' if target.endswith('/Inicio.md') else 'pendientes')
    newline = '\r\n' if '\r\n' in text else '\n'
    match = re.match(r'\A---\r?\n.*?\r?\n---(?:\r?\n|$)', text, re.S)
    front = match[0] if match else ''
    fields = {'tipo': kind, 'proyecto': json.dumps(project, ensure_ascii=False), 'estado':'no determinado', 'fecha':'null', 'tags':'[' + re.sub(r'[^a-z0-9-]', '-', project.casefold()) + ', ' + kind + ']', 'adaptado':'2026-10-26'}
    addition = ''.join(k + ': ' + v + newline for k,v in fields.items() if not re.search(r'^' + k + r'\s*:', front, re.M))
    if not addition:
        return text, None
    if match:
        at = front.rfind('---')
        replacement = front[:at] + addition + front[at:]
        return replacement + text[len(front):], dict(start=0, before=front, after=replacement, kind='metadatos')
    prefix = '---' + newline + addition + '---' + newline + newline
    return prefix + text, dict(start=0, before='', after=prefix, kind='metadatos')


def repair(source, raw, names):
    target = raw.strip('<>').split('#', 1)[0]
    if 'Wiki frontend - Home.md' in source and target in {'Instalacion.md','Uso.md','Desarrollo.md','Mantenimiento.md'}:
        wanted = 'Wiki frontend - ' + target
    elif 'Municipalidad En Tus Manos' in source:
        aliases = {'Vision-General':'1.1-Visión General.md', 'Objetivos-Estrategicos':'1.2-Objetivos-Estrategicos.md', '1.2-Objetivos-Estrategicos':'1.2-Objetivos-Estrategicos.md', 'Principios-Arquitectonicos':'1.3-Principios-Arquitectonicos.md', 'ADR-004-Arquitectura-Modular-Evolutiva':'ADR-004-Arquitectura Modular Evolutiva.md', 'AI-First-Development':'ADR-007-AI-First-Development.md'}
        wanted = aliases.get(target)
        if target == 'Copiloto-Municipal':
            matches = [n for n in names if n.endswith('/13-Modulos/Copiloto-Municipal.md')]
            return matches[0] if len(matches) == 1 else None
    else:
        return None
    matches = [n for n in names if PurePosixPath(n).name == wanted and n.split('/')[2] == source.split('/')[2]] if wanted else []
    return matches[0] if len(matches) == 1 else None


def transform(text, source, target, mapping, names):
    edits = []
    for kind, start, end, raw in link_spans(text):
        status, found = resolve(source, kind, raw, names)
        dest = found[0] if status == 'resuelto' else repair(source, raw, names)
        if not dest:
            continue
        final = mapping[dest]
        anchor = '#' + raw.strip('<>').split('#', 1)[1] if '#' in raw else ''
        if kind == 'wiki':
            value = (final[:-3] if final.endswith('.md') else final) + anchor
        else:
            value = '<' + os.path.relpath(final, str(PurePosixPath(target).parent)).replace('\\','/') + anchor + '>'
        if raw != value:
            edits.append(dict(start=start, before=text[start:end], after=value, kind='enlace'))
    edits.sort(key=lambda edit: edit['start'])
    for edit in reversed(edits):
        text = text[:edit['start']] + edit['after'] + text[edit['start'] + len(edit['before']):]
    edits = list(reversed(edits))
    if source.startswith(AREA) and source[len(AREA):].split('/')[0] in PROJECTS:
        text, edit = metadata(text, source, target)
        if edit:
            edits.append(edit)
    return text, edits


def reverse(text, edits):
    for edit in reversed(edits):
        start = edit['start']
        if text[start:start+len(edit['after'])] != edit['after']:
            raise ValueError('Transformación no reversible')
        text = text[:start] + edit['before'] + text[start+len(edit['after']):]
    return text


def navigation(text, source, mapping):
    updated = text
    for project in PROJECTS:
        base = AREA + project + '/'
        if source == base + 'Inicio.md':
            marker = re.search(r'^## ', text, re.M)
            intro = text[:marker.start()] if marker else text
            groups = collections.defaultdict(list)
            for path in sorted(mapping.values(), key=str.casefold):
                if path.startswith(base) and path not in {base+'Inicio.md',base+'Pendientes.md'}:
                    rel = path[len(base):]
                    groups[rel.split('/')[0]].append((path,rel))
            updated = intro.rstrip() + '\n\n## Documentación por categoría\n\n'
            updated += 'Rutas adaptadas el 2026-10-26. Los estados de entrega siguen siendo los indicados por cada documento histórico.\n'
            for category, paths in sorted(groups.items()):
                updated += '\n### ' + category + '\n\n'
                for path, rel in paths:
                    label = rel[len(category)+1:]
                    dest = path[:-3] if path.endswith('.md') else path
                    updated += '- [[' + dest + '|' + label + ']]\n'
            updated += '\n[[GeboArt.Dev/Inicio|Todos los proyectos]] · [[GeboArt.Dev/Estructura de proyectos|Estructura común]]\n'
    if source == 'GeboArt.Dev/Estructura de proyectos.md':
        start = text.index('## Mapa de conservación')
        end = text.index('## Nombres, metadatos y enlaces')
        section = '''## Documentación existente adaptada

La fase 2 trasladó la documentación histórica a las categorías comunes. Las notas conservan sus hechos, títulos y estados; solo cambian metadatos, navegación y enlaces. La evidencia de fase 1 describe el estado anterior y no se reescribe.

| Proyecto | Adaptación |
| --- | --- |
| AgendyDB | docs distribuido entre Arquitectura, Operaciones y Specs |
| Equipo-Dev | docs/specs, docs/adr y docs/qa pasan a Specs, ADR y QA |
| Kelor Original Clothing | Aprendizajes en plural; módulos bajo categorías; workplans clasificados por propósito; adjuntos en Recursos |
| Municipalidad En Tus Manos | Categorías comunes con Versión 2 y áreas temáticas como subcarpetas |

Los índices de proyecto enlazan todos los documentos y recursos. `fecha: null` y `estado: no determinado` indican información histórica desconocida; `adaptado` identifica la fecha de esta organización. No se archiva material solo por antigüedad. Scripts de importación antiguos se conservan como recursos históricos y mantienen sus rutas originales en el contenido.

Mapa exhaustivo y respaldo: `GeboArt.Dev/Proyectos/EquipoDev-Memoria/Validacion/Adaptacion/`. Para nuevos documentos usar la categoría correspondiente; las antiguas carpetas dejaron de ser destinos de escritura.

'''
        updated = text[:start] + section + text[end:]
    if source == 'README.md':
        updated = '''# EquipoDev-Memoria

Bóveda Obsidian para notas personales y memoria compartida de proyectos. Entrar por [Inicio](Inicio.md) o [GeboArt.Dev](GeboArt.Dev/Inicio.md).

La documentación de AgendyDB, Equipo-Dev, Kelor y Municipalidad se adaptó físicamente a la [estructura común](<GeboArt.Dev/Estructura de proyectos.md>). Sus índices agrupan todas las notas y recursos por categoría; módulos y versiones se mantienen como subcarpetas. Las [plantillas](GeboArt.Dev/Plantillas/Inicio.md) sirven para notas nuevas.

AGENTS.md y CLAUDE.md remiten a una [guía única](<GeboArt.Dev/Guía de trabajo para agentes.md>). Los clientes externos necesitan acceso y configuración propia; su consulta efectiva, Obsidian visual y MCP no se han probado.

## Validación de la adaptación

Python 3.10 o superior, sin dependencias externas, desde esta raíz:

```powershell
python -B GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/adaptar_documentacion.py validate --root .
python -B -m unittest discover -s GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas -p "test_*.py"
```

El mapa de `Validacion/Adaptacion/mapa.json` registra origen, destino, hashes y transformaciones reversibles. La línea base se capturó antes de mover; `originales.zip` conserva los bytes completos. El validador comprueba contenido, recursos, destinos y regresiones de enlaces. `resultado.json` distingue referencias pendientes anteriores de fallos nuevos. No volver a ejecutar `plan` ni `apply` sobre la migración realizada.

La evidencia de fase 1 permanece intacta en `Validacion/`; sus comandos y reservas corresponden a las rutas anteriores y no validan el estado posterior a la migración. El validador fase 2 es el vigente. No se configuraron clientes externos ni se modificó `.obsidian`.

Las comprobaciones de enlaces son estáticas: no verifican anclas, HTML ni referencias Markdown indirectas. Las fechas y aprobaciones históricas se conservan; no representan validación actual del software documentado.
'''
    if source == SELF+'Inicio.md':
        updated += '\n## Adaptación de documentación existente\n\n- [['+SELF+'ADR/ADR 002 - adaptación de documentación existente|Diseño de la migración]]\n- Mapa, respaldo y resultado actuales: `Validacion/Adaptacion/`.\n- Validación actual: `Herramientas/adaptar_documentacion.py validate --root .`. La reserva anterior pertenece exclusivamente a fase 1.\n'
    if source == SELF+'Pendientes.md':
        updated += '\n## Seguimiento de fase 2\n\nLa nueva línea base incorpora el estado actual de las dos notas de Kelor; no elimina la reserva histórica de fase 1. Consultar `Validacion/Adaptacion/resultado.json` para referencias que aún carecen de documento; no crear evidencia ficticia para completarlas.\n'
    if updated == text:
        return text, None
    return updated, dict(start=0,before=text,after=updated,kind='navegacion')


def plan(root):
    folder = safe(root, EVIDENCE)
    if folder.exists():
        raise ValueError('Ya existe evidencia fase 2; no regenerar baseline')
    contents = {n:p.read_bytes() for n,p in inventory(root).items()}
    mapping = {n:destination(n,b)[0] for n,b in contents.items()}
    if len({n.casefold() for n in mapping.values()}) != len(mapping):
        raise ValueError('Colisión de destinos')
    entries = []
    output = {}
    for source, data in contents.items():
        target, reason = destination(source, data)
        safe(root, target)
        edits = []
        enc = None
        final = data
        # El expediente de fase 1 y ADRs permanecen como evidencia fechada.
        frozen = source.startswith(SELF) and not source.endswith(('/Inicio.md','/Pendientes.md'))
        if source.endswith('.md') and not frozen:
            original, enc = decode(data)
            updated, edits = transform(original, source, target, mapping, contents)
            updated, edit = navigation(updated, source, mapping)
            if edit:
                edits.append(edit)
            if reverse(updated, edits) != original:
                raise ValueError('Conservación fallida: ' + source)
            if edits:
                final = updated.encode('utf-8')
        entries.append(dict(origen=source, destino=target, sha256_original=sha(data), sha256_final=sha(final), motivo=reason, encoding_original=enc, bom_original=data.startswith(b'\xef\xbb\xbf'), cambios=edits))
        output[target] = final
    folder.mkdir(parents=True)
    with zipfile.ZipFile(folder/'originales.zip', 'w', zipfile.ZIP_DEFLATED) as archive:
        for n,b in contents.items(): archive.writestr(n,b)
    (folder/'linea-base.json').write_text(json.dumps({'hashes':{n:sha(b) for n,b in contents.items()}, 'links':diagnose(contents)},ensure_ascii=False,indent=2),encoding='utf-8')
    (folder/'mapa.json').write_text(json.dumps(entries,ensure_ascii=False,indent=2),encoding='utf-8')
    with zipfile.ZipFile(folder/'preparados.zip','w',zipfile.ZIP_DEFLATED) as archive:
        for n,b in output.items(): archive.writestr(n,b)
    print(json.dumps({'archivos':len(entries),'movimientos':sum(e['origen']!=e['destino'] for e in entries),'transformaciones':sum(bool(e['cambios']) for e in entries)}))


def apply(root):
    folder = safe(root,EVIDENCE)
    entries = json.loads((folder/'mapa.json').read_text(encoding='utf-8'))
    for e in entries:
        source = safe(root,e['origen']); target = safe(root,e['destino'])
        if sha(source.read_bytes()) != e['sha256_original']:
            raise ValueError('Edición concurrente: '+e['origen'])
        if source != target and target.exists(): raise ValueError('Destino ocupado: '+e['destino'])
    with zipfile.ZipFile(folder/'preparados.zip') as archive:
        for e in entries:
            source = safe(root,e['origen']); target = safe(root,e['destino'])
            if source == target and e['sha256_original'] == e['sha256_final']: continue
            if sha(source.read_bytes()) != e['sha256_original']: raise ValueError('Edición concurrente: '+e['origen'])
            data = archive.read(e['destino'])
            if sha(data) != e['sha256_final']: raise ValueError('Preparado alterado')
            target.parent.mkdir(parents=True,exist_ok=True)
            if source != target:
                with target.open('xb') as stream: stream.write(data)
                if sha(source.read_bytes()) != e['sha256_original']: raise ValueError('Edición concurrente conservada: '+e['origen'])
                source.unlink()
            else:
                source.write_bytes(data)
    print('Migración aplicada; fuentes verificadas por archivo.')


def validate(root):
    folder=safe(root,EVIDENCE)
    entries=json.loads((folder/'mapa.json').read_text(encoding='utf-8'))
    errors=[]
    with zipfile.ZipFile(folder/'originales.zip') as archive:
        for e in entries:
            target=safe(root,e['destino'])
            if not target.exists(): errors.append('Ausente: '+e['destino']); continue
            current=target.read_bytes(); original=archive.read(e['origen'])
            if sha(original)!=e['sha256_original']: errors.append('Backup alterado: '+e['origen'])
            if sha(current)!=e['sha256_final']: errors.append('Destino modificado: '+e['destino']); continue
            if e['cambios']:
                restored=reverse(decode(current)[0],e['cambios'])
                if restored!=decode(original)[0]: errors.append('Contenido alterado: '+e['destino'])
            elif current != original: errors.append('Bytes alterados: '+e['destino'])
            if e['origen']!=e['destino'] and safe(root,e['origen']).exists(): errors.append('Fuente duplicada: '+e['origen'])
    contents={n:p.read_bytes() for n,p in inventory(root).items()}
    links=diagnose(contents)
    baseline=json.loads((folder/'linea-base.json').read_text(encoding='utf-8'))
    mapping={e['origen']:e['destino'] for e in entries}
    old={(mapping[r['source']],r['kind'],r['target']) for r in baseline['links'] if r['status'] in {'roto','ambiguo'}}
    pending=[r for r in links if r['status'] in {'roto','ambiguo'}]
    regressions=[r for r in pending if (r['source'],r['kind'],r['target']) not in old]
    errors.extend('Regresión enlace: '+r['source']+' -> '+r['target'] for r in regressions)
    result=dict(archivos=len(entries),movimientos=sum(e['origen']!=e['destino'] for e in entries),transformaciones=sum(bool(e['cambios']) for e in entries),enlaces=dict(collections.Counter(r['status'] for r in links)),pendientes=pending,regresiones=regressions,errores=errors)
    (folder/'resultado.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
    print(json.dumps({k:v for k,v in result.items() if k not in {'pendientes','regresiones'}},ensure_ascii=False))
    return not errors


if __name__ == '__main__':
    parser=argparse.ArgumentParser()
    parser.add_argument('action',choices=['plan','apply','validate'])
    parser.add_argument('--root',default='.')
    args=parser.parse_args(); root=Path(args.root).resolve()
    if args.action=='plan': plan(root)
    elif args.action=='apply': apply(root)
    else: raise SystemExit(0 if validate(root) else 1)

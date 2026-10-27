"""Valida conservación y regresiones de enlaces locales sin dependencias externas."""
import argparse
import collections
import hashlib
import json
import pathlib
import re
import sys
import urllib.parse


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def files(root):
    return {p.relative_to(root).as_posix(): p for p in root.rglob('*')
            if p.is_file() and not any(x in {'.git', '.obsidian', '__pycache__'} for x in p.relative_to(root).parts)}


def links(text):
    text = re.sub(r'(?ms)^\s*(`{3,}|~{3,}).*?^\s*\1\s*$', '', text)
    text = re.sub(r'`[^`\n]*`', '', text)
    for match in re.finditer(r'!?\[\[([^\]]+)\]\]', text):
        yield 'wiki', match.group(1).split('|', 1)[0].strip()
    for match in re.finditer(r'!?\[[^\]\n]*\]\((<[^>]+>|[^)]+)\)', text):
        yield 'markdown', match.group(1).strip().strip('<>')


def diagnose(root, inventory=None):
    inventory = inventory or files(root)
    names = collections.defaultdict(list)
    for path in inventory:
        names[pathlib.PurePosixPath(path).stem.casefold()].append(path)
    lower = {p.casefold(): p for p in inventory}
    results = []
    for source, path in sorted(inventory.items()):
        if path.suffix.lower() != '.md':
            continue
        try:
            text = path.read_text(encoding='utf-8-sig')
        except UnicodeDecodeError:
            text = path.read_text(encoding='cp1252')
        for kind, raw in links(text):
            target = urllib.parse.unquote(raw).replace('\\', '/')
            record = {'source': source, 'target': raw, 'kind': kind}
            if re.match(r'^[a-z][a-z0-9+.-]*:', target, re.I) or target.startswith('//'):
                record['status'] = 'externo_o_repositorio'
            elif target.startswith('#'):
                record['status'] = 'ancla_no_verificada'
            else:
                target = target.split('#', 1)[0]
                parent = pathlib.PurePosixPath(source).parent
                candidates = [target, str(parent / target)] if kind == 'wiki' else [str(parent / target), target]
                resolved = []
                for candidate in candidates:
                    normalized = pathlib.Path(root / candidate).resolve()
                    if not normalized.is_relative_to(root):
                        continue
                    candidate = normalized.relative_to(root).as_posix()
                    for variant in [candidate, candidate + '.md']:
                        if variant.casefold() in lower:
                            resolved = [lower[variant.casefold()]]
                            break
                    if resolved:
                        break
                if not resolved and kind == 'wiki':
                    if '/' in target:
                        resolved = [p for p in inventory if p.casefold().endswith('/' + target.casefold()) or p.casefold().endswith('/' + target.casefold() + '.md')]
                    else:
                        resolved = names.get(pathlib.PurePosixPath(target).stem.casefold(), [])
                record['status'] = 'resuelto' if len(resolved) == 1 else 'ambiguo' if resolved else 'roto'
                if resolved:
                    record['destinations'] = resolved
            results.append(record)
    return results


def key(record):
    return (record['source'], record['kind'], record['target'], record['status'])


def validate(root, baseline, manifest):
    current = files(root)
    original = baseline['hashes']
    errors = []
    changed = []
    for path, before in original.items():
        if path not in current:
            errors.append('Archivo original ausente: ' + path)
        elif digest(current[path]) != before:
            changed.append(path)
            allowed = manifest.get(path, {})
            if allowed.get('sha256_final') != digest(current[path]) or not allowed.get('motivo'):
                errors.append('Modificación no declarada o hash diferente: ' + path)
    now = diagnose(root, current)
    old_defects = {key(r) for r in baseline['links'] if r['status'] in {'roto', 'ambiguo'}}
    regressions = [r for r in now if r['status'] in {'roto', 'ambiguo'} and key(r) not in old_defects]
    errors.extend('Regresión enlace: ' + r['source'] + ' -> ' + r['target'] for r in regressions)
    report = {'originales': len(original), 'conservados_sin_cambios': len(original) - len(changed) - sum(p not in current for p in original),
              'modificados_declarados': changed, 'archivos_nuevos': sorted(set(current) - set(original)),
              'conteos_enlaces': dict(collections.Counter(r['status'] for r in now)),
              'defectos_historicos': [r for r in now if r['status'] in {'roto', 'ambiguo'} and key(r) in old_defects],
              'regresiones': regressions, 'errores': errors,
              'limites': 'Comprobación estática; no verifica anclas, clientes IA, grafo MCP ni interfaz Obsidian. Markdown inline y wikilinks; enlaces de referencia HTML no soportados. Lectura UTF-8 con fallback CP1252 para notas históricas.'}
    return report


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=pathlib.Path, default=pathlib.Path.cwd())
    parser.add_argument('--baseline', type=pathlib.Path, required=True)
    parser.add_argument('--manifest', type=pathlib.Path, required=True)
    parser.add_argument('--output', type=pathlib.Path)
    args = parser.parse_args()
    report = validate(args.root.resolve(), json.loads(args.baseline.read_text(encoding='utf-8')), json.loads(args.manifest.read_text(encoding='utf-8')))
    if args.output:
        args.output.write_text(json.dumps(report, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
    print(json.dumps({k: report[k] for k in ['originales', 'conservados_sin_cambios', 'conteos_enlaces', 'errores']}, ensure_ascii=False, indent=2))
    return 1 if report['errores'] else 0


if __name__ == '__main__':
    sys.exit(main())

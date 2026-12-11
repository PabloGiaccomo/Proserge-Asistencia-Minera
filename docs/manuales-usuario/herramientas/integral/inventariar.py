"""Reúne rutas, controles de Playwright y candidatos declarados en Blade."""

from collections import Counter, defaultdict
import csv
import json
from pathlib import Path
import re
import shutil
import unicodedata
from urllib.parse import urlsplit


ROOT = Path(__file__).resolve().parents[4]
DOCS = ROOT / 'docs/manuales-usuario'
OUT = ROOT / 'outputs/manuales-usuario/integral'
WORK = OUT / '_trabajo'
SHOTS = OUT / 'capturas'
VIEWS = ROOT / 'resources/views'

TEMPLATE_GROUPS = {
    'auth': '00', 'layouts': '00', 'partials': '00', 'components': 'COMPARTIDO', 'dashboard': '01', 'perfil': '02',
    'ficha-public': '05', 'bienestar': '10', 'rq-mina': '11', 'rq-proserge': '12', 'man-power': '13', 'mi-asistencia': '14',
    'asistencia': '15', 'faltas': '16', 'evaluaciones': '17', 'logistica': '18', 'epps': '19-20', 'transporte': '21',
    'parada-herramientas': '22', 'catalogos': '23', 'usuarios': '24', 'notificaciones': '26', 'emails': 'MENSAJE',
}
CONTROL = re.compile(
    r'<(?P<tag>button|a|input|select|textarea|summary|x-ui\.btn|[^\s>]+(?=\s[^>]*(?:role\s*=\s*[\'"](?:button|tab)[\'"]|onclick\s*=)))'
    r'\b(?P<attrs>(?:[^>\'"]|"[^"]*"|\'[^\']*\')*)>', re.I,
)
ATTRIBUTE = re.compile(r'''\b(aria-label|title|placeholder|name|id|href|type|role|onclick|formaction)\s*=\s*(["'])(.*?)\2''', re.S | re.I)


def view_group(path):
    folder = path.parts[0]
    if folder == 'personal':
        subgroup = path.parts[1]
        if subgroup == 'home.blade.php':
            return '01'
        if subgroup == 'fichas':
            return '04'
        if subgroup == 'documentos':
            return '06'
        if subgroup == 'contratos':
            return '07'
        if subgroup == 'habilitacion-minera':
            return '09' if any(x in path.name for x in ['scheduled', 'emo', 'bulk-preview']) else '08'
        return '03'
    if folder == 'seguridad':
        return '25' if path.parts[1] == 'roles' else '24'
    if folder == 'modules':
        return 'COMPARTIDO'
    return TEMPLATE_GROUPS.get(folder, 'REVISAR')


def visible_text(value):
    value = re.sub(r'<[^>]*>', ' ', value)
    return re.sub(r'\s+', ' ', value).strip()


def candidates():
    for template in sorted(VIEWS.rglob('*.blade.php')):
        data = template.read_text(encoding='utf-8-sig', errors='replace')
        name = template.relative_to(ROOT).as_posix()
        chapter = view_group(template.relative_to(VIEWS))
        for match in CONTROL.finditer(data):
            tag = match['tag'].lower()
            props = {key.lower(): value for key, _, value in ATTRIBUTE.findall(match['attrs'])}
            if tag == 'a' and 'href' not in props or tag == 'input' and props.get('type') == 'hidden':
                continue
            text = ''
            if tag in ('a', 'button', 'summary', 'x-ui.btn'):
                tail = data[match.end():match.end() + 650]
                close = re.match(rf'(.*?)</{re.escape(tag)}\s*>', tail, re.S)
                text = visible_text(close[1]) if close else ''
            label = props.get('aria-label') or props.get('title') or text or props.get('placeholder') or props.get('name') or props.get('id') or ''
            pointer = props.get('href') or props.get('formaction') or props.get('onclick') or ''
            if '{{$' in label or '<' in label:
                label = visible_text(label)
            location = data.count('\n', 0, match.start()) + 1

            yield [chapter, name, location, tag, label[:240], pointer[:240]]


def archive_previous(screenshots):
    access_captions = {'03': 'Mensaje con credenciales incorrectas', '10': 'Menú lateral oculto',
                       '12': 'Menú lateral abierto desde el celular', '13': 'Cerrar sesión desde las iniciales',
                       '14': 'Regreso al inicio de sesión', '15': 'Sesión no válida', '16': 'Cerrar sesión desde el lateral',
                       '18': 'Cerrar la bandeja de avisos', '19': 'Control de ancho del menú lateral'}
    for chapter, directory in [('00', '00-primeros-pasos'), ('02', '02-perfil')]:
        folder = DOCS / 'guias' / directory / 'imagenes'
        registry = json.loads((folder / 'capturas.json').read_text(encoding='utf-8-sig'))
        if isinstance(registry, dict):
            registry = registry.get('capturas', [])
        recorded = {row.get('id'): row for row in registry}
        if chapter == '00':
            registry = [{'archivo': item.name, **recorded.get(item.stem, {})} for item in sorted(folder.glob('*.jpg'))]
        for row in registry:
            file = row.get('archivo', '')
            if not file:
                continue
            # Inicio fue reemplazado por capturas de la versión con tarjetas enlazadas.
            if chapter == '00' and file[5:7] not in access_captions:
                continue
            src = folder / file
            if not src.is_file():
                continue
            name = f'{chapter}-referencia-{file}'
            shutil.copyfile(src, SHOTS / name)
            caption = access_captions.get(file[5:7]) if chapter == '00' else row.get('descripcion') or row.get('pie') or src.stem
            if isinstance(caption, dict):
                caption = src.stem
            screenshots.append({'chapter': chapter, 'screen': f'{chapter}-referencia', 'filename': name,
                                'description': str(caption), 'path': row.get('pantalla', ''),
                                'viewport': row.get('viewport', {'width': row.get('width'), 'height': row.get('height')}),
                                'source': [f'Guía {chapter}, registro de Playwright previo'], 'mode': 'Captura de demostración verificada previamente',
                                'state': 'Referencia previa', 'controls': [], 'errors': []})


def write_csv(filename, header, rows):
    with (OUT / filename).open('w', encoding='utf-8-sig', newline='') as stream:
        writer = csv.writer(stream)
        writer.writerow(header)
        writer.writerows(rows)


def match_routes(screenshots):
    with (DOCS / 'INVENTARIO_RUTAS.csv').open(encoding='utf-8-sig', newline='') as stream:
        routes = list(csv.reader(stream))[1:]
    by_prefix = defaultdict(list)
    for chapter, methods, route, name, middleware in routes:
        uri = route.strip('/')
        segments = [r'[^/]+' if part.startswith('{') and part.endswith('}') else re.escape(part) for part in uri.split('/')]
        by_prefix[uri.split('/')[0]].append((uri.count('{'), re.compile('/'.join(segments)), methods.split('|'), (chapter, methods, route, name, middleware)))
    for group in by_prefix.values():
        group.sort(key=lambda candidate: candidate[0])

    def route_for(method, target):
        if not target.startswith('/'):
            return None
        path = urlsplit(target).path.strip('/')
        return next((record for _, pattern, methods, record in by_prefix[path.split('/')[0]]
                     if method in methods and pattern.fullmatch(path)), None)

    seen = defaultdict(set)
    visible = defaultdict(set)
    references = defaultdict(set)
    for source in VIEWS.rglob('*.blade.php'):
        data = source.read_text(encoding='utf-8-sig', errors='replace')
        for match in re.finditer(r'''\broute\(\s*['"]([\w.\-]+)['"]''', data):
            references[match[1]].add(source.relative_to(ROOT).as_posix())
    for shot in screenshots:
        record = route_for('GET', shot['path'])
        if record:
            seen[record].add(shot['figure'])
        for control in shot['controls']:
            record = route_for(control.get('method', ''), control['target'])
            if record:
                visible[record].add(shot['figure'])

    result = []
    for route in map(tuple, routes):
        if route[0] in ('API', 'RECURSO'):
            status = 'Referencia técnica'
        elif seen[route]:
            status = 'Vista representada'
        elif visible[route]:
            status = 'Control con destino observado'
        else:
            status = 'Sin evidencia directa en esta edición'
        result.append([*route, status, ', '.join(map(str, sorted(seen[route]))),
                       ', '.join(map(str, sorted(visible[route]))), ' | '.join(sorted(references[route[3]]))])
    write_csv('Auditoria_de_rutas.csv', ['Capítulo', 'Métodos', 'Ruta', 'Nombre', 'Middleware', 'Evidencia',
              'Figuras de la vista', 'Figuras con control', 'Vistas Blade donde se cita la ruta'], result)
    pending = Counter(row[0] for row in result if row[5] == 'Sin evidencia directa en esta edición')
    return Counter(row[5] for row in result), pending


def label_key(text):
    value = unicodedata.normalize('NFKD', text.casefold())
    return ' '.join(re.findall(r'\w+', ''.join(char for char in value if not unicodedata.combining(char))))


def match_labels(screenshots):
    chapters = DOCS / 'integral/capitulos'
    documented = defaultdict(set)
    for source in chapters.glob('*.md'):
        number = None
        for line in source.read_text(encoding='utf-8-sig').splitlines():
            if match := re.match(r'^## (\d\d)\. ', line):
                number = match[1]
            if number is not None:
                documented[number].update(label_key(label) for label in re.findall(r'\*\*([^*]+)\*\*', line))

    labels = defaultdict(set)
    actionable = {'button', 'a', 'summary', 'menuitem', 'tab'}
    for shot in screenshots:
        for control in shot['controls']:
            if control['element'] in actionable and len(re.findall(r'\w', control['control'])) >= 3:
                labels[shot['chapter'], shot['screen'], control['element'], control['control']].add(shot['figure'])
    rows = []
    for (chapter, screen, tag, label), figures in sorted(labels.items()):
        status = 'Etiqueta localizada en el capítulo' if label_key(label) in documented[chapter] else 'Revisar equivalencia, alcance o mención'
        rows.append([chapter, screen, tag, label, ', '.join(map(str, sorted(figures))), status])
    write_csv('Auditoria_de_etiquetas.csv', ['Capítulo', 'Pantalla', 'Control', 'Etiqueta observada', 'Figuras del escenario', 'Cotejo con etiquetas destacadas del manual'], rows)
    return len(rows)


def main():
    run = json.loads((WORK / 'capturas-playwright.json').read_text(encoding='utf-8'))
    archive_previous(run['screenshots'])
    screenshots = [item for item in run['screenshots'] if (SHOTS / item['filename']).is_file()]
    screenshots.sort(key=lambda shot: (shot['chapter'], 'referencia' in shot['screen'], shot['screen'], shot['filename']))
    for i, item in enumerate(screenshots, 1):
        item['figure'] = i
    static = list(candidates())
    write_csv('Controles_en_codigo_Blade.csv', ['Capítulo', 'Vista', 'Línea', 'Elemento', 'Etiqueta o expresión', 'Acción declarada'], static)
    counts = Counter(row[0] for row in static)
    observed = []
    for shot in screenshots:
        for control in shot['controls']:
            observed.append([shot['chapter'], shot['screen'], shot['state'], shot['figure'], shot['viewport'].get('width'),
                             *[control[k] for k in ('control', 'element', 'group', 'target', 'state', 'options')]])
    write_csv('Controles_observados_Playwright.csv', ['Capítulo', 'Pantalla', 'Caso', 'Figura', 'Ancho (px)', 'Etiqueta', 'Elemento', 'Grupo', 'Destino', 'Estado', 'Opciones visibles'], observed)
    write_csv('Registro_de_capturas.csv', ['Figura', 'Capítulo', 'Pantalla', 'Escenario', 'Archivo', 'Fuente', 'Tipo de evidencia', 'Estado', 'Ancho (px)', 'Observaciones'], [
        [x['figure'], x['chapter'], x['screen'], x['description'], x['filename'], ' / '.join(x['source']), x['mode'], x['state'], x['viewport'].get('width'), ' / '.join(x['errors'] + ([x['variantError']] if x.get('variantError') else []))]
        for x in screenshots
    ])
    shutil.copyfile(DOCS / 'INVENTARIO_RUTAS.csv', OUT / 'Rutas_web_y_API.csv')
    unique = len({(row[0], row[1], row[5], row[6], row[9]) for row in observed if row[5]})
    route_status, route_pending = match_routes(screenshots)
    label_count = match_labels(screenshots)
    stats = {'screenshots': len(screenshots), 'new': sum(x['state'] != 'Referencia previa' for x in screenshots),
             'views': len(list(VIEWS.rglob('*.blade.php'))), 'blade_controls': len(static), 'browser_controls': len(observed),
             'browser_controls_grouped': unique, 'chapters_with_shots': sorted({x['chapter'] for x in screenshots}),
             'failed_screens': len(run['failures']), 'static_by_chapter': counts, 'route_status': route_status,
             'labels_audited': label_count, 'route_pending_by_chapter': route_pending}
    (WORK / 'evidencias.json').write_text(json.dumps({'screenshots': screenshots, 'failures': run['failures'], 'stats': stats}, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
    print(json.dumps(stats, ensure_ascii=False))


if __name__ == '__main__':
    main()

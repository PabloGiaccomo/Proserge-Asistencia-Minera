"""Comprueba la edición integral y empaqueta los archivos de entrega."""

from argparse import ArgumentParser
from collections import Counter
import csv
import json
from pathlib import Path
import re
from zipfile import ZIP_DEFLATED, ZipFile

from docx import Document
from docx.oxml.ns import qn
from PIL import Image
from pypdf import PdfReader


ROOT = Path(__file__).resolve().parents[4]
OUT = ROOT / 'outputs/manuales-usuario/integral'
WORK = OUT / '_trabajo'
BASE = 'Manual_Integral_Proserge_CDPERU'
REPORT = OUT / 'Cobertura_y_revision.md'
MODULE_MAP = OUT / 'Mapa_de_modulos.md'
NAVIGATION = json.loads((ROOT / 'docs/manuales-usuario/integral/navegacion.json').read_text(encoding='utf-8'))
ANNEXES = ['Controles_en_codigo_Blade.csv', 'Controles_observados_Playwright.csv', 'Registro_de_capturas.csv',
           'Rutas_web_y_API.csv', 'Auditoria_de_rutas.csv', 'Auditoria_de_etiquetas.csv', REPORT.name, MODULE_MAP.name]


def verify_navigation(screenshots, routes):
    modules = {directory.name for directory in (ROOT / 'app/Modules').iterdir() if directory.is_dir()}
    assert set(NAVIGATION['modulos']) == modules, 'El mapa debe coincidir con los módulos del repositorio.'
    assert {number for numbers in NAVIGATION['modulos'].values() for number in numbers} == set(range(30))
    by_route = {name: uri for _, methods, uri, name, _ in routes if name and 'GET' in methods.split('|')}
    menu = [{'group': group, 'label': label, 'target': '/' + by_route[route].strip('/')}
            for group, entries in NAVIGATION['menu'].items() for label, route, *_ in entries]
    menu_evidence, = [item for item in screenshots if item['screen'] == '00-menu-modulos']
    assert menu_evidence['navigation'] == menu, 'El mapa debe coincidir con el menú observado en Playwright.'

    tabs = NAVIGATION['logistica']
    tab_evidence = [item for item in screenshots if item['screen'] == '18-logistica-dashboard']
    selected = {}
    for item in tab_evidence:
        assert not item.get('variantError'), item
        opened, = [tab['key'] for tab in item['navigation'] if tab['selected']]
        assert [(tab['key'], tab['label']) for tab in item['navigation']] == [(key, row[0]) for key, row in tabs.items()]
        selected[opened] = item['figure']
    assert set(selected) == set(tabs) and len(tab_evidence) == len(tabs), 'Falta evidencia de una pestaña de Logística.'

    forms = {'asignacion': 'Guardar atención', 'entrega': 'Guardar entrega',
             'recepcion': 'Guardar recepción', 'cambio': 'Guardar cambios'}
    service = [item for item in screenshots if item['screen'] == '18-logistica-servicios']
    assert len(service) == len(forms) + 1 and all(not item.get('variantError') for item in service)
    for name, label in forms.items():
        form, = [item for item in service if item['state'] == f'Interacción {name}']
        assert any(control['control'] == label for control in form['controls']), (name, label)
    return menu_evidence['figure'], selected


def verify(template):
    evidence = json.loads((WORK / 'evidencias.json').read_text(encoding='utf-8'))
    screenshots = evidence['screenshots']
    stats = evidence['stats']

    assert stats['chapters_with_shots'] == [f'{n:02}' for n in range(27)]
    for item in screenshots:
        with Image.open(OUT / 'capturas' / item['filename']) as image:
            image.verify()
        assert not item['errors'], item['screen']
    assert len(screenshots) == len({x['filename'] for x in screenshots})
    assert {'16-falta-detalle', '16-falta-detalle-consulta'} <= {item['screen'] for item in screenshots}

    with (OUT / 'Rutas_web_y_API.csv').open(encoding='utf-8-sig', newline='') as stream:
        rows = list(csv.reader(stream))[1:]
    menu_figure, tab_figures = verify_navigation(screenshots, rows)
    routes = Counter(row[0] if row[0] in ('API', 'RECURSO') else 'WEB' for row in rows)
    assert all(routes[group] for group in ('WEB', 'API', 'RECURSO')), routes
    assert sum(stats['route_status'].values()) == len(rows)
    allowed = {'word/document.xml', 'word/_rels/document.xml.rels', '[Content_Types].xml', 'docProps/core.xml'}
    with ZipFile(template) as source, ZipFile(OUT / f'{BASE}.docx') as word:
        assert all(source.read(n) == word.read(n) for n in set(source.namelist()) - allowed)

    doc = Document(OUT / f'{BASE}.docx')
    assert len(doc.inline_shapes) == len(screenshots)
    assert doc.sections[0]._sectPr.xml == Document(template).sections[0]._sectPr.xml
    anchors = {el.get(qn('w:name')) for el in doc._element.xpath('.//w:bookmarkStart')}
    destinations = {el.get(qn('w:anchor')) for el in doc._element.xpath('.//w:hyperlink[@w:anchor]')}
    assert len(anchors) == len(screenshots) + 31 and destinations <= anchors
    assert len([x for x in destinations if x.startswith('figura_')]) >= 27
    pdf = PdfReader(OUT / f'{BASE}.pdf')
    expected = f'{len(screenshots)} figuras de 27 capítulos de usuario'
    assert len(pdf.outline) == 30
    starts = [pdf.get_destination_page_number(x) for x in pdf.outline]
    assert starts == sorted(set(starts)) and starts[0] == 4
    assert sum(len(page.get('/Annots', [])) for page in pdf.pages[1:3]) == 30
    text = [page.extract_text() for page in pdf.pages]
    assert 'Ir a Logística' in text[0] and 'MAPA DEL MENÚ Y ACCESOS' in text[3]
    assert all(label in text[3] for entries in NAVIGATION['menu'].values() for label, *_ in entries)
    assert len(pdf.pages[0].get('/Annots', [])) >= 2
    assert len(pdf.pages[3].get('/Annots', [])) >= sum(len(entries) for entries in NAVIGATION['menu'].values())
    printed_figures = [int(v) for v in re.findall(r'Figura\s+(\d+)\.', '\n'.join(text))]
    assert printed_figures == list(range(1, len(screenshots) + 1)), expected
    assert all(len(content.strip()) > 20 for content in text)
    assert all(abs(float(page.mediabox.width) - 595.32) < .2 and abs(float(page.mediabox.height) - 841.92) < .2 for page in pdf.pages)

    chapters = [(entry.title, index + 1) for entry, index in zip(pdf.outline, starts)]
    return evidence, len(pdf.pages), chapters, menu_figure, tab_figures


def module_map(chapters, menu_figure, tab_figures):
    def refs(numbers):
        return ' · '.join(f'{number:02d} (p. {chapters[number][1]})' for number in numbers)

    lines = [
        '# Mapa de módulos y accesos', '',
        f'Edición 0.3. El PDF incorpora el mapa navegable en la página 4. La figura {menu_figure} muestra el menú con una cuenta de demostración.', '',
        '## Menú principal', '',
        '| Grupo | Nombre en pantalla | Capítulos y páginas del PDF |', '|---|---|---|',
    ]
    for group, entries in NAVIGATION['menu'].items():
        for label, _, *numbers in entries:
            lines.append(f'| {group} | {label} | {refs(numbers)} |')
    lines += ['', '## Otros accesos', '', '| Desde el sistema | Capítulos y páginas del PDF |', '|---|---|']
    for label, *numbers in NAVIGATION['otros_accesos']:
        lines.append(f'| {label} | {refs(numbers)} |')
    lines += ['', '## Pestañas de Logística', '', '| Pestaña | Figura | Capítulos y páginas del PDF |', '|---|---:|---|']
    for key, (label, *numbers) in NAVIGATION['logistica'].items():
        lines.append(f'| {label} | {tab_figures[key]} | {refs(numbers)} |')
    lines += ['', '## Módulos del repositorio', '', '| Módulo en app/Modules | Capítulos y páginas del PDF |', '|---|---|']
    for name, numbers in NAVIGATION['modulos'].items():
        lines.append(f'| {name} | {refs(numbers)} |')
    lines += ['', 'El mapa acredita la presencia del tema en el manual. Cobertura y revisión detalla las pruebas pendientes por ruta y control.']
    MODULE_MAP.write_text('\n'.join(lines) + '\n', encoding='utf-8')


def coverage(evidence, pages, chapters):
    shots = evidence['screenshots']
    stats = evidence['stats']
    lines = [
        '# Cobertura del manual integral de Proserge', '',
        'Edición 0.3 del 2 de diciembre de 2026. Revisión sobre la versión local basada en `033ffdf`.', '',
        f'El manual tiene {pages} páginas, 30 capítulos navegables y {len(shots)} figuras. El registro identifica {stats["new"]} capturas de la herramienta integral y las referencias previas con datos ficticios.', '',
        'El mapa de módulos coteja todo `app/Modules` con los capítulos. Playwright verificó los nombres y destinos del menú principal, el cambio entre las nueve pestañas de Logística y la apertura de sus formularios de asignación, entrega, recepción y cambio de transporte.', '',
        f'El inventario de la interfaz reúne {stats["browser_controls"]:,} observaciones en Playwright y {stats["blade_controls"]:,} candidatos declarados en {stats["views"]} vistas Blade. Las observaciones incluyen controles repetidos por pantalla, fila o estado.', '',
        '## Capítulos, páginas y figuras', '',
        '| Capítulo | Página | Figuras | Controles observados | Rutas web sin evidencia directa |', '|---|---:|---|---:|---:|',
    ]
    for i, (title, page) in enumerate(chapters):
        group = [shot for shot in shots if shot['chapter'] == f'{i:02}']
        refs = [shot['figure'] for shot in group]
        label = str(refs[0]) if len(refs) == 1 else f'{refs[0]}–{refs[-1]}' if refs else 'Referencia técnica'
        pending = stats['route_pending_by_chapter'].get(f'{i:02}', 0)
        lines.append(f'| {title} | {page} | {label} | {sum(len(shot["controls"]) for shot in group)} | {pending} |')
    lines += [
        '', '## Interpretar los inventarios', '',
        '- Registro de capturas vincula cada imagen con su figura, pantalla y procedencia.',
        '- Controles observados en Playwright registra los controles presentes en el documento renderizado, incluidos los que aparecen al abrir los menús o diálogos comprobados. Algunas filas pueden requerir desplazamiento para ver el control.',
        '- Controles en código Blade señala expresiones y ramas condicionales. Se debe cotejar cada pendiente con el navegador, incluyendo controles que genera JavaScript.',
        '- Rutas web y API reúne el inventario de Laravel con métodos, rutas, nombres y middleware.',
        f'- Auditoría de etiquetas revisa {stats["labels_audited"]:,} combinaciones de pantalla y etiqueta. Señala coincidencias con el texto destacado del capítulo y equivalencias pendientes de revisar. Una falta de coincidencia puede corresponder a una etiqueta dinámica o una abreviación.',
        '- Auditoría de rutas vincula cada método con las figuras donde se representó la vista o se observó un control que apunta a ella. También indica dónde se cita la ruta en Blade, incluidas ramas condicionadas. Los formularios con destino observado siguen pendientes de una prueba de escritura cuando corresponda.', '',
        '## Resultados de la auditoría de rutas', '',
        *[f'- {label} · {count}' for label, count in stats['route_status'].items()], '',
        '## Faltas', '',
        'Se corrigió el cierre de una directiva Blade que impedía abrir el detalle. Playwright comprobó que el detalle muestra el historial y que el enlace de corrección y el formulario de anulación aparecen para la cuenta autorizada y se ocultan para la cuenta de consulta. Las reglas y permisos aplicados siguen siendo los de la aplicación.', '',
        '## Pendientes para certificar el manual', '',
        '- Verificar todos los roles, estados de registro y combinaciones de alcance en la versión de capacitación.',
        '- Probar efectos en servidor de escrituras, envíos, exportaciones, descargas e importaciones con datos de entrenamiento. Las capturas de demostración comprueban la pantalla y las interacciones registradas.',
        '- Revisar primero las filas de Auditoría de rutas marcadas sin evidencia directa y las etiquetas de controles de acción que requieren cotejo contextual.',
    ]
    for shot in shots:
        if shot.get('variantError'):
            lines.append(f'- Figura {shot["figure"]}. Variación sin evidencia en {shot["screen"]}. {shot["variantError"]}.')
    for fail in evidence['failures']:
        lines.append(f'- Escenario {fail["screen"]} sin captura. {fail["reason"]}.')
    REPORT.write_text('\n'.join(lines) + '\n', encoding='utf-8')


def package(evidence):
    archive = OUT / 'Manual_Integral_Proserge_CDPERU.zip'
    expected = [f'{BASE}.docx', f'{BASE}.pdf', *ANNEXES, *[f'capturas/{x["filename"]}' for x in evidence['screenshots']]]
    with ZipFile(archive, 'w', ZIP_DEFLATED) as bundle:
        for name in expected:
            bundle.write(OUT / name, name)
    with ZipFile(archive) as bundle:
        assert set(bundle.namelist()) == set(expected) and bundle.testzip() is None
    return len(expected)


if __name__ == '__main__':
    parser = ArgumentParser(description=__doc__)
    parser.add_argument('plantilla', type=Path)
    options = parser.parse_args()
    evidence, pages, chapters, menu_figure, tab_figures = verify(options.plantilla)
    coverage(evidence, pages, chapters)
    module_map(chapters, menu_figure, tab_figures)
    print(json.dumps({'paginas': pages, 'capitulos': len(chapters), 'figuras': len(evidence['screenshots']),
                      'modulos': len(NAVIGATION['modulos']), 'accesos_menu': sum(map(len, NAVIGATION['menu'].values())),
                      'pestanas_logistica': len(tab_figures), 'archivos_zip': package(evidence)}, ensure_ascii=False))

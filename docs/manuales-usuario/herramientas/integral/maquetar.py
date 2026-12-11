"""Construye el manual integral CDPERU de Proserge."""

from argparse import ArgumentParser
from collections import defaultdict
from hashlib import sha256
from io import BytesIO
import json
from pathlib import Path
import re
import sys

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor
from docx.table import Table
from PIL import Image

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'perfil'))
from maquetar import EXPECTED_TEMPLATE_SHA, band, body_text, caption, clone_paragraph, export_preserving_template


ROOT = Path(__file__).resolve().parents[4]
OUT = ROOT / 'outputs/manuales-usuario/integral'
WORK = OUT / '_trabajo'
CHAPTERS = ROOT / 'docs/manuales-usuario/integral/capitulos'
NAVIGATION = json.loads((CHAPTERS.parent / 'navegacion.json').read_text(encoding='utf-8'))

# Las referencias apuntan a una pantalla comprobada, aunque cambie el número de figura.
SECTION_FIGURES = {
    'Iniciar y cerrar sesión': ['00-ingreso-1440.png', '00-referencia-G00-C13-salir.jpg'],
    'Consultar un tablero': ['01-inicio-1440.png', '01-tablero-asistencias-1440.png'],
    'Abrir y consultar la cuenta': ['02-referencia-G02-C05-ver-perfil.png', '02-referencia-G02-C03-datos-y-permisos.png'],
    'Revisar minas y evaluaciones': ['02-referencia-G02-C04-minas-y-habilitacion.png', '02-referencia-G02-C13-evaluaciones-celular.png'],
    'Buscar y revisar el listado': ['03-listado-personal-1440.png'],
    'Importar, exportar y mantener puestos': ['03-listado-personal-1440-acciones.png', '03-importar-personal-1440.png', '03-exportar-personal-1440.png'],
    'Aceptar fichas revisadas en lote': ['04-bandeja-ingresos-1440.png', '04-revision-ingresos-1440.png'],
    'Llenar los datos y adjuntar documentos': ['05-ficha-publica-390.png'],
    'Consultar el control documental': ['06-documentos-trabajador-1440.png'],
    'Cargar contratos firmados de varias personas': ['07-contratos-firmados-1440.png'],
    'Seleccionar al trabajador, asignar la mina y generar requisitos': ['08-habilitacion-1440.png'],
    'Configurar exámenes, equivalencias y precios': ['08-modal-configuracion-1440-formulario-abierto.png'],
    'Revisar el Master minero antes de aplicar cambios': ['08-modal-excel-1440-formulario-abierto.png'],
    'Filtrar y exportar el control de asistencia de cursos y EMO': ['09-control-emo-1440.png'],
    'Mantener clínicas, categorías y cargas masivas': ['09-carga-masiva-cursos-emo-1440.png'],
    'Registrar un bloqueo autorizado': ['10-bienestar-nuevo-1440.png'],
    'Preparar planes, grupos y turnos': ['11-plan-operativo-1440.png'],
    'Asignar al trabajador para el periodo correcto': ['12-rq-proserge-1440-detalle-de-asignaciones.png'],
    'Editar, reemplazar o desasignar': ['12-rq-proserge-1440-reemplazar-una-asignación.png'],
    'Preparar y llenar el grupo': ['13-man-power-seleccion-1440-nuevo-grupo.png'],
    'Marcar en el celular': ['14-mi-asistencia-grupos-390.png', '14-mi-asistencia-grupo-390.png'],
    'Registrar o corregir marcas antes del cierre': ['15-asistencia-individual-1440.png', '15-asistencia-masiva-1440.png'],
    'Cerrar y reabrir con autorización': ['15-asistencia-abierta-1440.png', '15-asistencia-cerrada-1440.png'],
    'Ubicar la incidencia y confirmar su origen': ['16-faltas-1440.png', '16-falta-detalle-1440.png'],
    'Corregir la asistencia de una persona': ['16-falta-corregir-1440.png'],
    'Anular una falta activa': ['16-falta-detalle-1440.png', '16-falta-detalle-consulta-1440.png'],
    'Revisar y aplicar una carga histórica autorizada': ['17-evaluaciones-importar-1440.png', '17-evaluaciones-diario-1440.png'],
    'Navegar entre pestañas': ['18-logistica-dashboard-1440.png'],
    'Revisar cobertura, tallas y necesidades': ['18-logistica-dashboard-1440.png'],
    'Localizar el transporte solicitado': ['18-logistica-servicios-1440.png'],
    'Asignar una unidad a un requerimiento': ['18-logistica-servicios-1440-asignacion.png'],
    'Registrar la entrega y su documentación': ['18-logistica-servicios-1440-entrega.png'],
    'Registrar la recepción o corregir una asignación': ['18-logistica-servicios-1440-recepcion.png', '18-logistica-servicios-1440-cambio.png'],
    'Preparar y firmar una entrega o cambio': ['19-epp-operacion-1440-registro.png', '19-epp-entrega-firma-1440.png'],
    'Consultar Kardex, constancias y correcciones': ['19-epp-kardex-1440.png'],
    'Crear un almacén y abrir existencias': ['20-epp-inventario-1440.png'],
    'Crear, editar y confirmar un servicio': ['21-transporte-editar-1440.png'],
    'Preparar, importar y enviar': ['22-herramientas-detalle-1440.png', '22-herramientas-detalle-1440-importar-formato-por-grupo.png', '22-herramientas-entregas-1440.png'],
    'Consultar y corregir una mina': ['23-minas-1440.png', '23-minas-crear-1440.png'],
    'Crear varias cuentas': ['24-usuarios-lote-1440.png'],
    'Configurar alcance y avisos': ['24-usuario-scope-1440.png', '24-usuario-preferencias-1440.png'],
    'Crear o guardar la matriz de permisos': ['25-roles-1440.png'],
    'Marcar o archivar avisos': ['26-notificaciones-1440.png', '26-notificaciones-1440-bandeja-de-avisos.png'],
}


def set_metadata(doc, sample):
    from copy import deepcopy

    metadata = deepcopy(sample._tbl)
    doc._body._element.sectPr.addprevious(metadata)
    table = Table(metadata, doc._body)
    rows = [
        ('Sistema', 'PROSERGE', 'Código', 'MU-PROSERGE-INT'),
        ('Edición', 'Manual integral', 'Versión', '0.3'),
        ('Destinatarios', 'Usuarios y soporte', 'Fecha', '2 de diciembre de 2026'),
        ('Alcance', 'Módulos web y referencia técnica', 'Uso', 'Interno'),
        ('Entorno', 'Demostración local', 'Estado', 'Para revisión operativa'),
    ]
    for row, values in zip(table.rows, rows):
        for index, (cell, label) in enumerate(zip(row.cells, values)):
            old = cell.paragraphs[0]
            paragraph = clone_paragraph(old, label)
            old._p.addnext(paragraph)
            old._p.getparent().remove(old._p)
            cell.paragraphs[0].paragraph_format.space_after = Pt(0)
            cell.paragraphs[0].paragraph_format.space_before = Pt(0)
            for run in cell.paragraphs[0].runs:
                run.bold = index % 2 == 0
                run.font.size = Pt(9.5)
            fill = cell._tc.get_or_add_tcPr().find(qn('w:shd'))
            if fill is not None:
                fill.set(qn('w:fill'), 'BDD7EE' if index % 2 == 0 else 'FFFFFF')


def chapter_sources():
    text = '\n\n'.join(file.read_text(encoding='utf-8-sig') for file in sorted(CHAPTERS.glob('*.md')))
    parts = re.split(r'^## (\d{2})\. (.+)\s*$', text, flags=re.M)
    chapters = [(int(parts[i]), parts[i + 1].strip(), parts[i + 2].strip()) for i in range(1, len(parts), 3)]
    assert [i for i, _, _ in chapters] == list(range(30)), 'El manual debe contener los capítulos 00 a 29.'
    return chapters


def hyperlink(paragraph, label, target):
    anchor = OxmlElement('w:hyperlink')
    anchor.set(qn('w:anchor'), target)
    r = OxmlElement('w:r')
    props = OxmlElement('w:rPr')
    blue = OxmlElement('w:color')
    blue.set(qn('w:val'), '1F3864')
    props.append(blue)
    r.append(props)
    node = OxmlElement('w:t')
    node.text = label
    r.append(node)
    anchor.append(r)
    paragraph._p.append(anchor)


def heading(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.keep_with_next = True
    p.paragraph_format.space_before = Pt(9)
    p.paragraph_format.space_after = Pt(4)
    run = p.add_run(text)
    run.bold = True
    run.font.name = 'Arial'
    run.font.size = Pt(11.5)
    run.font.color.rgb = RGBColor.from_string('1F3864')


def bookmark(paragraph, name, number):
    p = paragraph._p
    start, end = OxmlElement('w:bookmarkStart'), OxmlElement('w:bookmarkEnd')
    start.set(qn('w:name'), name)
    for node in (start, end):
        node.set(qn('w:id'), str(number))
    p.insert(1 if p.pPr is not None else 0, start)
    p.append(end)


def chapter_links(paragraph, numbers):
    for index, number in enumerate(numbers):
        if index:
            paragraph.add_run(' · ')
        hyperlink(paragraph, f'{number:02d}', f'seccion_{number + 1}')


def menu_map(doc, title_style, menu_figure):
    band(doc, title_style, 'Mapa del menú y accesos', page_break=True)
    intro = body_text(doc, 'Selecciona el número de capítulo junto al nombre que ves en el menú. El menú muestra las opciones habilitadas para tu cuenta.')
    bookmark(intro, 'mapa_de_accesos', 900)
    show_figures(doc, [menu_figure], 'Ver el menú en la ')
    for section, entries in NAVIGATION['menu'].items():
        heading(doc, section)
        p = body_text(doc, '')
        for index, (label, _, *numbers) in enumerate(entries):
            if index:
                p.add_run('   |   ')
            p.add_run(f'{label}  ')
            chapter_links(p, numbers)
    heading(doc, 'Otros accesos')
    for label, *numbers in NAVIGATION['otros_accesos']:
        p = body_text(doc, f'{label}  ')
        chapter_links(p, numbers)


def logistics_tabs(doc, figures):
    for key, (label, *numbers) in NAVIGATION['logistica'].items():
        filename = '18-logistica-dashboard-1440' + (f'-{key}' if key != 'dashboard' else '') + '.png'
        number = figures[filename]
        p = body_text(doc, f'**{label}** · ')
        hyperlink(p, f'Figura {number}', f'figura_{number}')
        p.add_run('  |  Capítulos ')
        chapter_links(p, numbers)


def show_figures(doc, figures, label='Ver '):
    if not figures:
        return
    p = body_text(doc, label)
    p.paragraph_format.keep_with_next = True
    for i, number in enumerate(figures):
        if i > 0:
            p.add_run(' · ')
        hyperlink(p, f'Figura {number}', f'figura_{number}')


def write_markdown_block(doc, text, figures):
    for raw in text.splitlines():
        line = raw.strip()
        if not line:
            continue
        if line.startswith('### '):
            heading(doc, line[4:])
            show_figures(doc, [figures[name] for name in SECTION_FIGURES.get(line[4:], []) if name in figures])
            if line == '### Pestañas de Logística y capítulos':
                logistics_tabs(doc, figures)
        elif line.startswith('- '):
            p = body_text(doc, '•  ' + line[2:])
            p.paragraph_format.left_indent = Inches(.17)
            p.paragraph_format.first_line_indent = Inches(-.17)
        else:
            body_text(doc, line)


def figure(doc, shot):
    file = OUT / 'capturas' / shot['filename']
    with Image.open(file) as source:
        width, height = source.size
        # Crop the empty middle of the shared notification drawer, retaining the real header and footer.
        if 'G02-C14-' in file.name:
            image = Image.new('RGB', (width, 200), 'white')
            image.paste(source.crop((0, 0, width, 125)), (0, 0))
            image.paste(source.crop((0, height - 70, width, height)), (0, 130))
            stream = BytesIO()
            image.save(stream, format='PNG')
            stream.seek(0)
            source_file = stream
            height = 200
        else:
            source_file = str(file)
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(5)
    p.paragraph_format.space_after = Pt(1)
    p.paragraph_format.keep_with_next = True
    p.paragraph_format.keep_together = True
    max_height = 3.42 if width > height or width < 500 else 4.4
    size = min(5.82, max_height * width / height)
    pic = p.add_run().add_picture(source_file, width=Inches(size))
    pic._inline.docPr.set('descr', shot['description'])
    label = shot['description'].rstrip('.').strip()
    p_caption = doc.add_paragraph()
    caption(p_caption, label + '.', shot['figure'])
    p_caption.paragraph_format.keep_together = True
    bookmark(p, f'figura_{shot["figure"]}', 1000 + shot['figure'])


def build(template):
    source = Document(template)
    doc = Document(template)
    body = doc._body._element
    for node in list(body)[:-1]:
        body.remove(node)
    for i, label in enumerate(['Manual de usuario y documentación técnica', 'MANUAL INTEGRAL PROSERGE', 'Sistema de gestión operativa · Uso interno'], 1):
        body.sectPr.addprevious(clone_paragraph(source.paragraphs[i], label))
    set_metadata(doc, source.tables[0])
    band(doc, source.paragraphs[4], 'Cómo usar este manual')
    quick_links = body_text(doc, '')
    hyperlink(quick_links, 'Mapa del menú y accesos', 'mapa_de_accesos')
    quick_links.add_run('   |   ')
    hyperlink(quick_links, 'Ir a Logística', 'seccion_19')
    body_text(doc, 'Abre el capítulo de tu tarea desde el índice. Sigue los pasos en orden y usa los enlaces a las figuras para reconocer la pantalla. Las pestañas, filas y botones disponibles dependen de los permisos y del estado del registro.')
    body_text(doc, 'Los capítulos 00 a 26 describen la interfaz. Los capítulos 27 a 29 reúnen arquitectura, integración y mantenimiento. Los anexos de la entrega conservan el inventario de rutas, las referencias de controles y el registro de capturas.')
    body_text(doc, 'Las figuras se obtuvieron con datos ficticios. Puedes ampliar los detalles en el PDF o consultar una captura original en la carpeta de imágenes. La revisión operativa debe comprobar permisos y resultados en la versión de capacitación.')

    chapters = chapter_sources()
    for page, start in enumerate([0, 15]):
        band(doc, source.paragraphs[4], f'Índice general {page + 1} de 2', page_break=True)
        for number, title, _ in chapters[start:start + 15]:
            p = doc.add_paragraph()
            p.paragraph_format.space_after = Pt(9)
            hyperlink(p, f'{number:02d}  {title}', f'seccion_{number + 1}')

    evidence = json.loads((WORK / 'evidencias.json').read_text(encoding='utf-8'))
    shots = defaultdict(list)
    for shot in evidence['screenshots']:
        shots[int(shot['chapter'])].append(shot)
    assert set(range(27)) <= set(shots), 'Faltan capturas para uno o más capítulos de usuario.'
    menu_figure = next(shot['figure'] for shot in shots[0] if shot['screen'] == '00-menu-modulos')
    menu_map(doc, source.paragraphs[4], menu_figure)
    for number, title, text in chapters:
        band(doc, source.paragraphs[4], f'{number:02d}  {title}', number + 1, page_break=True)
        figures = {shot['filename']: shot['figure'] for shot in shots[number]}
        if number == 18:
            show_figures(doc, [figures['18-logistica-dashboard-1440.png']], 'Ver el menú de pestañas en la ')
        elif figures:
            show_figures(doc, [next(iter(figures.values()))], 'Abrir las capturas de este capítulo · ')
        write_markdown_block(doc, text, figures)
        if shots[number]:
            heading(doc, 'Pantallas de referencia')
            for shot in shots[number]:
                figure(doc, shot)

    metadata = doc.core_properties
    metadata.title = 'Manual integral de Proserge'
    metadata.subject = 'Manual web y documentación técnica en formato CDPERU'
    metadata.author = 'Sistemas PROSERGE'
    metadata.keywords = 'PROSERGE, manual, CDPERU, documentación'
    metadata.comments = ''
    metadata.last_modified_by = 'Sistemas PROSERGE'
    filename = OUT / 'Manual_Integral_Proserge_CDPERU.docx'
    export_preserving_template(doc, template, filename)
    print(f'{filename.name} · {len(chapters)} capítulos · {len(evidence["screenshots"])} figuras')


if __name__ == '__main__':
    parser = ArgumentParser(description=__doc__)
    parser.add_argument('plantilla', type=Path)
    args = parser.parse_args()
    assert sha256(args.plantilla.read_bytes()).hexdigest() == EXPECTED_TEMPLATE_SHA, 'La versión de la plantilla CDPERU ha cambiado.'
    build(args.plantilla)

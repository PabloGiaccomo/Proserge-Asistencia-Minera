"""Maqueta las fuentes Markdown de Mi Perfil sobre el acta CDPerú retenida."""

from argparse import ArgumentParser
from copy import deepcopy
from hashlib import sha256
from io import BytesIO
from pathlib import Path
import re
from zipfile import ZIP_DEFLATED, ZipFile

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor
from docx.table import Table
from PIL import Image


ROOT = Path(__file__).resolve().parents[4]
GUIDE = ROOT / 'docs/manuales-usuario/guias/02-perfil'
EXPECTED_TEMPLATE_SHA = '04631ba55ee12981326cfbd5535cc8416f53b5b338a713873d0fab9531e2dc61'
FIGURE = re.compile(r'!\[([^\]]+)\]\((imagenes/[^)]+)\)')
FIGURE_HEIGHT = {'C02': 3.5, 'C04': 4.6, 'C06': 2.35, 'C07': 2.35, 'C13': 2.05}
TABLE_WIDTH = 5.9


def clone_paragraph(source, text):
    paragraph = deepcopy(source._p)
    for child in list(paragraph):
        if child.tag != qn('w:pPr'):
            paragraph.remove(child)
    run = OxmlElement('w:r')
    if source.runs and source.runs[0]._r.rPr is not None:
        run.append(deepcopy(source.runs[0]._r.rPr))
    node = OxmlElement('w:t')
    node.text = text
    run.append(node)
    paragraph.append(run)
    return paragraph


def band(doc, source, title, bookmark=None, page_break=False):
    heading = clone_paragraph(source, title.upper())
    properties = heading.get_or_add_pPr()
    keep_next = OxmlElement('w:keepNext')
    properties.insert(0, keep_next)
    if page_break:
        properties.insert(1, OxmlElement('w:pageBreakBefore'))
    if bookmark is not None:
        level = OxmlElement('w:outlineLvl')
        level.set(qn('w:val'), '0')
        properties.append(level)
        start, end = OxmlElement('w:bookmarkStart'), OxmlElement('w:bookmarkEnd')
        start.set(qn('w:name'), f'seccion_{bookmark}')
        for node in [start, end]:
            node.set(qn('w:id'), str(bookmark))
        heading.insert(1, start)
        heading.append(end)
    doc._body._element.sectPr.addprevious(heading)


def body_text(doc, text):
    paragraph = doc.add_paragraph()
    paragraph.paragraph_format.space_after = Pt(6)
    paragraph.paragraph_format.line_spacing = 1.12
    if re.match(r'^\d+\. ', text):
        paragraph.paragraph_format.left_indent = Inches(.23)
        paragraph.paragraph_format.first_line_indent = Inches(-.23)
    for fragment in re.split(r'(\*\*[^*]+\*\*|`[^`]+`)', text):
        if fragment:
            run = paragraph.add_run(fragment.strip('*`'))
            run.bold = fragment.startswith('**')
            run.font.name = 'Arial'
            run.font.size = Pt(10.5)
    return paragraph


def image_in(paragraph, source, width_limit, height_limit, vertical_crop=(0, 1)):
    filename = GUIDE / source
    with Image.open(filename) as image:
        width, height = image.size
    start, end = vertical_crop
    aspect_ratio = width / ((end - start) * height)
    width = min(width_limit, height_limit * aspect_ratio)
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.space_after = Pt(3)
    paragraph.paragraph_format.keep_with_next = True
    picture = paragraph.add_run().add_picture(str(filename), width=Inches(width), height=Inches(width / aspect_ratio))
    if vertical_crop != (0, 1):
        fill = picture._inline.graphic.graphicData.pic.blipFill
        crop = OxmlElement('a:srcRect')
        crop.set('t', str(round(start * 100000)))
        crop.set('b', str(round((1 - end) * 100000)))
        fill.blip.addnext(crop)
    return picture


def caption(paragraph, description, index):
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.space_after = Pt(8)
    paragraph.paragraph_format.line_spacing = 1.06
    run = paragraph.add_run(f'Figura {index}. {description}')
    run.font.name = 'Arial'
    run.font.size = Pt(8.5)
    run.font.color.rgb = RGBColor.from_string('1F3864')


def figures(doc, entries, first_index):
    groups = [doc]
    if len(entries) > 1:
        table = doc.add_table(rows=1, cols=len(entries))
        table.autofit = False
        for column in table.columns:
            column.width = Inches(TABLE_WIDTH / len(entries))
        groups = list(table.rows[0].cells)
    for index, ((description, source), host) in enumerate(zip(entries, groups), first_index):
        code = Path(source).stem.split('-')[1]
        photo = host.add_paragraph() if host is doc else host.paragraphs[0]
        width_limit = 5.8 if host is doc else 2.72
        if code in {'C05', 'C09'}:
            width_limit = 2.72
        if code == 'C14':
            image_in(photo, source, 4.4, 1.4, (0, .125))._inline.docPr.set('descr', 'Encabezado de la bandeja sin avisos')
            image_in(doc.add_paragraph(), source, 4.4, .75, (.93, 1))._inline.docPr.set('descr', 'Botón Cerrar en el pie de la bandeja')
            caption(doc.add_paragraph(), description, index)
            continue
        max_height = FIGURE_HEIGHT.get(code, 4.3)
        picture = image_in(photo, source, width_limit, max_height)
        picture._inline.docPr.set('descr', description)
        caption(host.add_paragraph(), description, index)


def add_identification(doc, template_table, quick):
    metadata = deepcopy(template_table._tbl)
    doc._body._element.sectPr.addprevious(metadata)
    table = Table(metadata, doc._body)
    rows = [
        ('Sistema', 'PROSERGE', 'Código', 'MU-PROSERGE-02' + ('-R' if quick else '')),
        ('Guía', '02 · Mi Perfil', 'Versión', '0.1'),
        ('Destinatarios', 'Usuarios con permiso de Perfil', 'Fecha', '30 de noviembre de 2026'),
        ('Edición', 'Sistemas PROSERGE', 'Uso', 'Interno'),
        ('Entorno', 'Demostración local', 'Estado', 'En revisión operativa'),
    ]
    for row, values in zip(table.rows, rows):
        for i, (cell, value) in enumerate(zip(row.cells, values)):
            original = cell.paragraphs[0]
            xml = clone_paragraph(original, value)
            original._p.addnext(xml)
            original._p.getparent().remove(original._p)
            paragraph = cell.paragraphs[0]
            paragraph.paragraph_format.space_after = Pt(0)
            paragraph.paragraph_format.space_before = Pt(0)
            paragraph.paragraph_format.line_spacing = 1.04
            for run in paragraph.runs:
                run.bold = i % 2 == 0
                run.font.size = Pt(9.5)
            shade = cell._tc.get_or_add_tcPr().find(qn('w:shd'))
            if shade is not None:
                shade.set(qn('w:fill'), 'BDD7EE' if i % 2 == 0 else 'FFFFFF')


def link_to_section(doc, title, section):
    paragraph = body_text(doc, '')
    hyperlink = OxmlElement('w:hyperlink')
    hyperlink.set(qn('w:anchor'), f'seccion_{section}')
    run = OxmlElement('w:r')
    properties = OxmlElement('w:rPr')
    color = OxmlElement('w:color')
    color.set(qn('w:val'), '1F3864')
    properties.append(color)
    run.append(properties)
    text = OxmlElement('w:t')
    text.text = f'{title}  ·  Página {section + 1}'
    run.append(text)
    hyperlink.append(run)
    paragraph._p.append(hyperlink)


def export_preserving_template(doc, template, filename):
    changed = {'word/document.xml', 'word/_rels/document.xml.rels', '[Content_Types].xml', 'docProps/core.xml'}
    stream = BytesIO()
    doc.save(stream)
    stream.seek(0)
    with ZipFile(template) as source, ZipFile(stream) as generated, ZipFile(filename, 'w', ZIP_DEFLATED) as output:
        names = set(source.namelist())
        for part in source.infolist():
            output.writestr(part.filename, generated.read(part.filename) if part.filename in changed else source.read(part.filename))
        for name in set(generated.namelist()) - names:
            if not name.startswith('word/media/'):
                raise ValueError(f'Parte inesperada nueva: {name}')
            output.writestr(name, generated.read(name))
    with ZipFile(template) as source, ZipFile(filename) as output:
        for name in set(source.namelist()) - changed:
            assert source.read(name) == output.read(name), name


def build(template, out_dir, quick=False):
    source = Document(template)
    doc = Document(template)
    body = doc._body._element
    for node in list(body)[:-1]:
        body.remove(node)
    title = 'Guía rápida de Mi Perfil' if quick else 'Mi Perfil'
    for i, text in enumerate(['Guía rápida de usuario' if quick else 'Manual de usuario', title.upper(), 'Sistema PROSERGE · Guía 02'], 1):
        body.sectPr.addprevious(clone_paragraph(source.paragraphs[i], text))
    add_identification(doc, source.tables[0], quick)

    src = GUIDE / ('GUIA_RAPIDA.md' if quick else 'MANUAL.md')
    lines = src.read_text(encoding='utf-8').splitlines()
    sections = [line[3:] for line in lines if line.startswith('## ')]
    if not quick:
        band(doc, source.paragraphs[4], 'Contenido')
        intro = next(line for line in lines if line and not line.startswith('#'))
        body_text(doc, intro)
        for section, label in enumerate(sections, 1):
            link_to_section(doc, label, section)
    in_section = False
    index = 1
    section = 0
    for line in lines:
        if line.startswith('## '):
            section += 1
            band(doc, source.paragraphs[4], line[3:], section, not quick)
            in_section = True
        elif line and in_section:
            entries = FIGURE.findall(line)
            if entries:
                figures(doc, entries, index)
                index += len(entries)
            else:
                body_text(doc, line)
    doc.core_properties.title = title + ' · PROSERGE'
    doc.core_properties.subject = 'Guía de usuario PROSERGE en formato CDPERU'
    doc.core_properties.author = 'Sistemas PROSERGE'
    doc.core_properties.keywords = 'PROSERGE, Mi Perfil, CDPERU'
    doc.core_properties.comments = ''
    filename = out_dir / ('Guia_Rapida_02_Mi_Perfil_CDPERU.docx' if quick else 'Manual_02_Mi_Perfil_CDPERU.docx')
    export_preserving_template(doc, template, filename)
    print(f'{filename.name}: {section} secciones, {index - 1} figuras')


def main():
    parser = ArgumentParser(description=__doc__)
    parser.add_argument('plantilla', type=Path)
    parser.add_argument('salida', type=Path)
    args = parser.parse_args()
    assert sha256(args.plantilla.read_bytes()).hexdigest() == EXPECTED_TEMPLATE_SHA, 'La plantilla CDPERU no coincide con la revisada.'
    args.salida.mkdir(parents=True, exist_ok=True)
    for quick in (False, True):
        build(args.plantilla, args.salida, quick)


if __name__ == '__main__':
    main()

"""Build an editable Word guide from a small Markdown source.

Usage: python docs/build-guide.py docs/dekanlik-kullanim-kilavuzu.md
"""
from pathlib import Path
import re
import sys

from docx import Document
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


def inline(paragraph, content):
    for piece in re.split(r"(\*\*[^*]+\*\*|`[^`]+`)", content):
        if not piece:
            continue
        bold = piece.startswith("**") and piece.endswith("**")
        code = piece.startswith("`") and piece.endswith("`")
        run = paragraph.add_run(piece[2:-2] if bold else piece[1:-1] if code else piece)
        run.bold = bold
        if code:
            run.font.name = "Consolas"
            run.font.size = Pt(10)


def main(source):
    source = Path(source).resolve()
    target = source.with_suffix(".docx")
    doc = Document()
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = section.bottom_margin = Inches(0.85)
    section.left_margin = section.right_margin = Inches(0.9)

    for name, size, before, after in [
        ("Normal", 11, 0, 6), ("Title", 18, 0, 8),
        ("Heading 1", 14, 15, 5), ("Heading 2", 12, 10, 4),
    ]:
        style = doc.styles[name]
        style.font.name = "Times New Roman"
        style.font.size = Pt(size)
        style.font.color.rgb = RGBColor(30, 30, 30)
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.line_spacing = 1.1
        if name != "Normal":
            style.paragraph_format.keep_with_next = True
    for border in doc.styles["Title"].element.xpath("./w:pPr/w:pBdr/w:bottom"):
        border.set(qn("w:val"), "nil")

    logo = source.parent.parent / "assets" / "selcuk-logo.png"
    if logo.exists():
        p = doc.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        p.add_run().add_picture(str(logo), height=Inches(0.38))
        p.paragraph_format.space_after = Pt(10)

    lines = source.read_text(encoding="utf-8").splitlines()
    i = 0
    while i < len(lines):
        line = lines[i].strip()
        if not line:
            i += 1
            continue
        if line.startswith("# "):
            inline(doc.add_paragraph(style="Title"), line[2:])
        elif re.match(r"^!\[[^]]+\]\([^)]+\)$", line):
            caption, relative = re.match(r"^!\[([^]]+)\]\(([^)]+)\)$", line).groups()
            picture = (source.parent / relative).resolve()
            if not picture.is_file():
                raise FileNotFoundError(picture)
            p = doc.add_paragraph()
            p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p.paragraph_format.keep_with_next = True
            p.add_run().add_picture(str(picture), width=Inches(6.5))
            caption_p = doc.add_paragraph(caption)
            caption_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            caption_p.paragraph_format.space_after = Pt(10)
        elif line.startswith("## "):
            paragraph = doc.add_paragraph(style="Heading 1")
            if source.stem == "ogretmen-kullanim-kilavuzu" and line.startswith("## 6. "):
                paragraph.paragraph_format.page_break_before = True
            inline(paragraph, line[3:])
        elif line.startswith("### "):
            inline(doc.add_paragraph(style="Heading 2"), line[4:])
        elif line.startswith("| "):
            rows = []
            while i < len(lines) and lines[i].strip().startswith("|"):
                parts = [x.strip() for x in lines[i].strip().strip("|").split("|")]
                if not all(re.fullmatch(r":?-{2,}:?", x) for x in parts):
                    rows.append(parts)
                i += 1
            table = doc.add_table(rows=len(rows), cols=len(rows[0]))
            table.style = "Table Grid"
            for r, values in enumerate(rows):
                for c, value in enumerate(values):
                    cell = table.cell(r, c)
                    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
                    p = cell.paragraphs[0]
                    inline(p, value)
                    for run in p.runs:
                        run.font.size = Pt(10)
                        if r == 0:
                            run.bold = True
            i -= 1
        elif re.match(r"^\d+\. ", line):
            paragraph = doc.add_paragraph()
            paragraph.paragraph_format.left_indent = Inches(0.25)
            paragraph.paragraph_format.first_line_indent = Inches(-0.2)
            inline(paragraph, line)
        elif line.startswith("- "):
            inline(doc.add_paragraph(style="List Bullet"), line[2:])
        else:
            inline(doc.add_paragraph(), line)
        i += 1
    doc.save(target)
    print(target)


if __name__ == "__main__":
    main(sys.argv[1])

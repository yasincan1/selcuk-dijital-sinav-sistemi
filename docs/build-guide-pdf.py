"""Build a printable PDF from the role-guide Markdown source."""
from html import escape
from pathlib import Path
import re
import sys

from reportlab.lib import colors
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.utils import ImageReader
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, Image, KeepTogether

pdfmetrics.registerFont(TTFont("ArialTR", r"C:\Windows\Fonts\arial.ttf"))
pdfmetrics.registerFont(TTFont("ArialTR-Bold", r"C:\Windows\Fonts\arialbd.ttf"))
pdfmetrics.registerFontFamily("ArialTR", normal="ArialTR", bold="ArialTR-Bold")


def marked(text):
    out = ""
    parts = re.split(r"(\*\*[^*]+\*\*|`[^`]+`)", text)
    for part in parts:
        if part.startswith("**") and part.endswith("**"):
            out += "<b>" + escape(part[2:-2]) + "</b>"
        elif part.startswith("`") and part.endswith("`"):
            out += escape(part[1:-1])
        else:
            out += escape(part)
    return out


def footer(canvas, doc):
    canvas.saveState()
    canvas.setFont("ArialTR", 8)
    canvas.setFillColor(colors.HexColor("#666666"))
    canvas.drawString(48, 32, "Selçuk Üniversitesi Dijital Sınav Sistemi")
    canvas.drawRightString(A4[0]-48, 32, str(doc.page))
    canvas.restoreState()


def main(source):
    source = Path(source).resolve()
    target = source.with_suffix(".pdf")
    body = ParagraphStyle("body", fontName="ArialTR", fontSize=9, leading=12, spaceAfter=4, alignment=TA_LEFT)
    title = ParagraphStyle("title", parent=body, fontName="ArialTR-Bold", fontSize=18, leading=22, spaceAfter=10, keepWithNext=True)
    heading = ParagraphStyle("heading", parent=body, fontName="ArialTR-Bold", fontSize=12, leading=15, spaceBefore=10, spaceAfter=4, keepWithNext=True)
    cell = ParagraphStyle("cell", parent=body, fontSize=9, leading=12, spaceAfter=0)
    story = []
    logo = source.parent.parent / "assets" / "selcuk-logo.png"
    if logo.exists():
        story.append(Image(str(logo), width=31, height=31))
        story.append(Spacer(1, 8))
    lines = source.read_text(encoding="utf-8").splitlines()
    i = 0
    while i < len(lines):
        line = lines[i].strip()
        if not line:
            i += 1
            continue
        if line.startswith("# "):
            story.append(Paragraph(marked(line[2:]), title))
        elif re.match(r"^!\[[^]]+\]\([^)]+\)$", line):
            caption, relative = re.match(r"^!\[([^]]+)\]\(([^)]+)\)$", line).groups()
            picture = (source.parent / relative).resolve()
            if not picture.is_file():
                raise FileNotFoundError(picture)
            iw, ih = ImageReader(str(picture)).getSize()
            width = min(A4[0] - 96, 500)
            height = width * ih / iw
            if height > 320:
                width *= 320 / height
                height = 320
            story.append(KeepTogether([Image(str(picture), width=width, height=height), Paragraph(escape(caption), cell), Spacer(1, 10)]))
        elif line.startswith("## "):
            story.append(Paragraph(marked(line[3:]), heading))
        elif line.startswith("| "):
            rows = []
            while i < len(lines) and lines[i].strip().startswith("|"):
                parts = [x.strip() for x in lines[i].strip().strip("|").split("|")]
                if not all(re.fullmatch(r":?-{2,}:?", x) for x in parts):
                    rows.append([Paragraph(marked(x), cell) for x in parts])
                i += 1
            table = Table(rows, colWidths=[135, A4[0]-96-135], repeatRows=1, hAlign="LEFT")
            table.setStyle(TableStyle([
                ("GRID", (0,0), (-1,-1), 0.35, colors.HexColor("#d8d8d8")),
                ("BACKGROUND", (0,0), (-1,0), colors.HexColor("#eeeeee")),
                ("VALIGN", (0,0), (-1,-1), "TOP"),
                ("LEFTPADDING", (0,0), (-1,-1), 8),
                ("RIGHTPADDING", (0,0), (-1,-1), 8),
                ("TOPPADDING", (0,0), (-1,-1), 6),
                ("BOTTOMPADDING", (0,0), (-1,-1), 6),
            ]))
            story.append(table)
            story.append(Spacer(1, 7))
            i -= 1
        elif re.match(r"^\d+\. ", line):
            story.append(Paragraph(marked(line), body))
        else:
            story.append(Paragraph(marked(line), body))
        i += 1
    title_text = next((line[2:].strip() for line in lines if line.startswith("# ")), source.stem)
    doc = SimpleDocTemplate(str(target), pagesize=A4, leftMargin=48, rightMargin=48,
                            topMargin=45, bottomMargin=48,
                            title=title_text)
    doc.build(story, onFirstPage=footer, onLaterPages=footer)
    print(target)


if __name__ == "__main__":
    main(sys.argv[1])

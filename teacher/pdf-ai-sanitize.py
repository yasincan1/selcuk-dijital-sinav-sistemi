"""Create a metadata-free copy of a PDF for the AI transfer only."""

import sys

from pypdf import PdfReader, PdfWriter


def main() -> None:
    if len(sys.argv) != 3:
        raise SystemExit(2)
    reader = PdfReader(sys.argv[1], strict=True)
    if reader.is_encrypted or not reader.pages:
        raise ValueError("PDF cannot be safely rewritten")
    writer = PdfWriter()
    writer.append(reader, import_outline=False)
    writer.metadata = None
    writer.xmp_metadata = None
    with open(sys.argv[2], "wb") as output:
        writer.write(output)
    clean = PdfReader(sys.argv[2], strict=True)
    if len(clean.pages) != len(reader.pages) or clean.metadata or clean.xmp_metadata:
        raise ValueError("PDF metadata removal could not be verified")


if __name__ == "__main__":
    main()

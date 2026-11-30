from copy import copy
from pathlib import Path
import sys

from pypdf import PdfReader, PdfWriter, Transformation
from pypdf.generic import NameObject, RectangleObject


def place_overlay(page, artwork, ratio, x, y, bounds):
    overlay = copy(artwork)
    overlay.add_transformation(Transformation().scale(ratio).translate(x, y))
    overlay.mediabox = RectangleObject(bounds)
    overlay.cropbox = RectangleObject(bounds)
    overlay.trimbox = RectangleObject(bounds)
    page.merge_page(overlay)


def apply_letterhead(body_path: Path, header_path: Path, footer_path: Path, output_path: Path) -> None:
    header = PdfReader(header_path).pages[0]
    footers = PdfReader(footer_path).pages
    writer = PdfWriter()
    reader = PdfReader(body_path)

    for page, footer in zip(reader.pages, footers, strict=True):
        if page.rotation:
            page.transfer_rotation_to_content()

        visible = page.cropbox
        width, height = float(visible.width), float(visible.height)
        ratio = width / float(header.mediabox.width)
        header_height = float(header.mediabox.height) * ratio
        if header_height > height * 0.10:
            ratio *= height * 0.10 / header_height
            header_height = height * 0.10
        footer_ratio = min(width / float(footer.mediabox.width), height * 0.07 / float(footer.mediabox.height))
        footer_height = float(footer.mediabox.height) * footer_ratio
        gap = min(8, height * 0.02)
        offset = footer_height + gap
        factor = (height - header_height - gap - offset) / height

        # Keep a dedicated header area even when the original content runs to the page edge.
        page.scale_by(factor)
        left, bottom = float(page.cropbox.left), float(page.cropbox.bottom)
        bounds = (left, bottom, left + width, bottom + height)
        page.add_transformation(Transformation().translate(0, offset))
        for reference in page.get("/Annots", ()):
            annotation = reference.get_object()
            if "/Rect" in annotation:
                rect = annotation["/Rect"]
                annotation[NameObject("/Rect")] = RectangleObject(
                    [float(value) + (offset if index % 2 else 0) for index, value in enumerate(rect)]
                )
        page.mediabox = RectangleObject(bounds)
        page.cropbox = RectangleObject(bounds)
        page.trimbox = RectangleObject(bounds)
        page.bleedbox = RectangleObject(bounds)
        page.artbox = RectangleObject(bounds)

        x = left + (width - float(header.mediabox.width) * ratio) / 2
        y = bottom + height - header_height
        place_overlay(page, header, ratio, x, y, bounds)
        footer_x = left + (width - float(footer.mediabox.width) * footer_ratio) / 2
        place_overlay(page, footer, footer_ratio, footer_x, bottom, bounds)
        writer.add_page(page)

    with output_path.open("wb") as result:
        writer.write(result)


if __name__ == "__main__":
    apply_letterhead(*(Path(argument) for argument in sys.argv[1:]))

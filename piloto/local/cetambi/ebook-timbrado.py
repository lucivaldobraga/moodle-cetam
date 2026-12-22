from copy import copy
from pathlib import Path
import sys

from pypdf import PdfReader, PdfWriter, Transformation
from pypdf.generic import NameObject, RectangleObject


def place_overlay(page, artwork, ratio, x, y, bounds, over=True):
    overlay = copy(artwork)
    overlay.add_transformation(Transformation().scale(ratio).translate(x, y))
    overlay.mediabox = RectangleObject(bounds)
    overlay.cropbox = RectangleObject(bounds)
    overlay.trimbox = RectangleObject(bounds)
    if not over:
        overlay.merge_page(page)
        return overlay
    page.merge_page(overlay)
    return page


def apply_letterhead(body_path: Path, header_path: Path, footer_path: Path, output_path: Path, watermark_path: Path | None = None) -> None:
    header = PdfReader(header_path).pages[0]
    footers = PdfReader(footer_path).pages
    writer = PdfWriter()
    reader = PdfReader(body_path)
    watermark = PdfReader(watermark_path).pages[0] if watermark_path else None

    for page, footer in zip(reader.pages, footers, strict=True):
        if page.rotation:
            page.transfer_rotation_to_content()

        visible = page.cropbox
        width, height = float(visible.width), float(visible.height)
        ratio = width / float(header.mediabox.width)
        header_height = float(header.mediabox.height) * ratio
        if header_height > height * 0.08:
            ratio *= height * 0.08 / header_height
            header_height = height * 0.08
        footer_ratio = min(width / float(footer.mediabox.width), height * 0.065 / float(footer.mediabox.height))
        footer_height = float(footer.mediabox.height) * footer_ratio
        gap = min(12, height * 0.022)
        offset = footer_height + gap
        factor = (height - header_height - gap - offset) / height
        dx = (width * (1.0 - factor)) / 2.0

        # Reserve editorial breathing room on top, bottom, and sides.
        page.scale_by(factor)
        left, bottom = float(page.cropbox.left), float(page.cropbox.bottom)
        bounds = (left, bottom, left + width, bottom + height)
        page.add_transformation(Transformation().translate(dx, offset))
        for reference in page.get("/Annots", ()):
            annotation = reference.get_object()
            if "/Rect" in annotation:
                rect = annotation["/Rect"]
                annotation[NameObject("/Rect")] = RectangleObject(
                    [float(value) + (offset if index % 2 else dx) for index, value in enumerate(rect)]
                )
        page.mediabox = RectangleObject(bounds)
        page.cropbox = RectangleObject(bounds)
        page.trimbox = RectangleObject(bounds)
        page.bleedbox = RectangleObject(bounds)
        page.artbox = RectangleObject(bounds)

        if watermark is not None:
            mark_ratio = min(width / float(watermark.mediabox.width), height / float(watermark.mediabox.height))
            mark_x = left + (width - float(watermark.mediabox.width) * mark_ratio) / 2
            mark_y = bottom + (height - float(watermark.mediabox.height) * mark_ratio) / 2
            page = place_overlay(page, watermark, mark_ratio, mark_x, mark_y, bounds, over=False)

        x = left + (width - float(header.mediabox.width) * ratio) / 2
        y = bottom + height - header_height - min(6, height * 0.01)
        place_overlay(page, header, ratio, x, y, bounds)
        footer_x = left + (width - float(footer.mediabox.width) * footer_ratio) / 2
        footer_y = bottom + min(6, height * 0.01)
        place_overlay(page, footer, footer_ratio, footer_x, footer_y, bounds)
        writer.add_page(page)

    with output_path.open("wb") as result:
        writer.write(result)


if __name__ == "__main__":
    apply_letterhead(*(Path(argument) for argument in sys.argv[1:]))

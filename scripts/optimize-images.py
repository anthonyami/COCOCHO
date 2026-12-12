#!/usr/bin/env python3
"""Genera versiones WebP optimizadas de los assets PNG de COCOCHO.

Uso:
    python scripts/optimize-images.py

Lee los PNG originales de public/assets/ y escribe junto a ellos las
variantes .webp en los anchos que la interfaz usa realmente (incluyendo
pantallas de alta densidad). Los PNG originales se conservan como
respaldo, pero las vistas enlazan únicamente los .webp.
"""
from __future__ import annotations

import sys
from pathlib import Path

from PIL import Image

ASSETS = Path(__file__).resolve().parent.parent / "public" / "assets"

# (nombre base del PNG, anchos de salida, calidad, sufijo)
# El sufijo "-160" indica el ancho en píxeles de la variante.
JOBS: list[tuple[str, list[int], int]] = [
    ("cafe.png", [480, 960, 1145], 80),
    ("geisha.png", [160, 800], 80),
    ("marsellesa.png", [160, 800], 80),
    ("sarchi.png", [160, 800], 80),
    ("logo-cococho.png", [96, 300], 88),
    ("cafecito-mascota.png", [224, 448], 84),
    ("250.png", [128, 256], 84),
    ("yape.png", [64, 128], 86),
    ("transferencia.png", [96, 192], 84),
]


def convert(source: Path, widths: list[int], quality: int) -> list[tuple[Path, int, int]]:
    """Escribe cada ancho como WebP y devuelve (ruta, bytes, ancho final)."""
    results: list[tuple[Path, int, int]] = []
    with Image.open(source) as image:
        original_width, original_height = image.size
        has_alpha = image.mode in ("RGBA", "LA", "P")
        base = image.convert("RGBA" if has_alpha else "RGB")
        for width in widths:
            target_width = min(width, original_width)
            height = max(1, round(original_height * target_width / original_width))
            resized = base.resize((target_width, height), Image.Resampling.LANCZOS)
            name = f"{source.stem}-{width}.webp"
            destination = ASSETS / name
            resized.save(destination, "WEBP", quality=quality, method=6)
            results.append((destination, destination.stat().st_size, target_width))
    return results


def main() -> int:
    if not ASSETS.is_dir():
        print(f"No existe el directorio de assets: {ASSETS}", file=sys.stderr)
        return 1

    total_before = 0
    total_after = 0
    for filename, widths, quality in JOBS:
        source = ASSETS / filename
        if not source.is_file():
            print(f"AVISO: falta {source.name}, se omite", file=sys.stderr)
            continue
        before = source.stat().st_size
        variants = convert(source, widths, quality)
        total_before += before
        total_after += sum(size for _, size, _ in variants)
        generated = ", ".join(f"{path.name} ({size / 1024:.0f} KB)" for path, size, _ in variants)
        print(f"{filename:24} {before / 1024:8.1f} KB  ->  {generated}")

    print()
    print(f"Originales: {total_before / 1024 / 1024:.2f} MB")
    print(f"WebP generados: {total_after / 1024 / 1024:.2f} MB")
    print("Nota: cada vista descarga solo la variante que necesita.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())

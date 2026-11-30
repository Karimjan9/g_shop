"""Build delivery copies of the approved photographs; never modify source images.

Run with Python and Pillow 12.2: python scripts/optimize-storefront-images.py
Only the public, explicitly listed originals are eligible. Private/admin uploads
are deliberately excluded. Output names contain the source and recipe digest.
"""

import hashlib
import json
import argparse
from pathlib import Path

from PIL import Image, ImageOps, __version__ as pillow_version


ROOT = Path(__file__).resolve().parents[1]
PUBLIC = ROOT / "public"
OUTPUT = PUBLIC / "storefront" / "optimized"
SOURCES = ROOT / "resources" / "images" / "optimization" / "sources.json"
HERO = "/design/gulzoda/assets/approved-atelier-reference.png"
LOGO = "/brand/gulzoda-logo.png"


def digest(data):
    return hashlib.sha256(data).hexdigest()


def write_json(path, value):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(value, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")


def already_built(path, size, force):
    if force or not path.is_file():
        return False
    try:
        with Image.open(path) as image:
            if image.size != size:
                return False
            image.verify()
        return True
    except (OSError, ValueError, SyntaxError):
        return False


def build(force=False):
    OUTPUT.mkdir(parents=True, exist_ok=True)
    variants = {}
    inventory = []
    brand_icons = {}
    for source in json.loads(SOURCES.read_text(encoding="utf-8-sig")):
        if not source.startswith(("/design/gulzoda/assets/", "/brand/")):
            raise ValueError(f"Unexpected source directory: {source}")
        path = (PUBLIC / source.lstrip("/")).resolve(strict=True)
        if not path.is_relative_to(PUBLIC.resolve()) or path.suffix.lower() not in {".jpg", ".jpeg", ".png", ".webp"}:
            raise ValueError(f"Unsafe source: {source}")
        original = path.read_bytes()
        original_hash = digest(original)
        with Image.open(path) as opened:
            image = ImageOps.exif_transpose(opened)
            width, height = image.size
            if image.mode not in {"RGB", "RGBA"}:
                image = image.convert("RGBA" if "A" in image.getbands() else "RGB")
            recipe = {"pillow": pillow_version, "format": "webp", "quality": 92 if source == HERO else 86, "lossless": source == LOGO, "method": 6, "resample": "LANCZOS", "exif_transpose": True}
            recipe_hash = digest(original + json.dumps(recipe, sort_keys=True).encode())[:12]
            sizes = [128, 256, 384] if source == LOGO else [width] if source == HERO else sorted({min(width, size) for size in [320, 640, 1280]})
            copies = []
            for target_width in sizes:
                target_height = round(height * target_width / width)
                resized = image if target_width == width else image.resize((target_width, target_height), Image.Resampling.LANCZOS)
                target = OUTPUT / f"{path.stem}-{recipe_hash}-{target_width}.webp"
                options = {"format": "WEBP", "quality": recipe["quality"], "lossless": recipe["lossless"], "method": recipe["method"]}
                if image.info.get("icc_profile"):
                    options["icc_profile"] = image.info["icc_profile"]
                if not already_built(target, (target_width, target_height), force):
                    resized.save(target, **options)
                if target_width == width and target.stat().st_size >= len(original):
                    # Native JPEG sometimes beats a high-quality WebP copy. Keep
                    # that original as the largest srcset choice without making
                    # visitors download a larger, redundant representation.
                    if not target.resolve().is_relative_to(OUTPUT.resolve()):
                        raise RuntimeError("Derivative cleanup escaped its output directory")
                    target.unlink()
                    copies.append({"src": source, "width": width, "height": height, "bytes": len(original)})
                else:
                    copies.append({"src": "/storefront/optimized/" + target.name, "width": target_width, "height": target_height, "bytes": target.stat().st_size})
            variants[source] = {"width": width, "height": height, "variants": copies}
            inventory.append({"source": source, "sha256": original_hash, "bytes": len(original), "width": width, "height": height, "variants": copies})
            if source == LOGO:
                for target_width, key in [(64, "favicon"), (180, "appleTouch")]:
                    target = OUTPUT / f"gulzoda-icon-{recipe_hash}-{target_width}.png"
                    if not already_built(target, (target_width, target_width), force):
                        image.resize((target_width, target_width), Image.Resampling.LANCZOS).save(target, format="PNG", optimize=True, compress_level=9)
                    brand_icons[key] = "/storefront/optimized/" + target.name
            if digest(path.read_bytes()) != original_hash:
                raise RuntimeError(f"Source was changed during optimization: {source}")

    manifest = {"images": variants, "brandIcons": brand_icons}
    write_json(OUTPUT / "manifest.json", manifest)
    (PUBLIC / "storefront" / "image-variants.js").write_text(
        "// Generated by scripts/optimize-storefront-images.py; source originals remain unchanged.\n"
        + "export const imageVariants = " + json.dumps(variants, ensure_ascii=False, separators=(",", ":")) + ";\n"
        + "export const brandIcons = " + json.dumps(brand_icons, separators=(",", ":")) + ";\n", encoding="utf-8")
    logo = variants[LOGO]
    logo_default = next(copy for copy in logo["variants"] if copy["width"] == 256)
    php_values = {
        "logo": logo_default["src"],
        "logo_srcset": ", ".join(f'{copy["src"]} {copy["width"]}w' for copy in logo["variants"]),
        "favicon": brand_icons["favicon"],
        "apple_touch_icon": brand_icons["appleTouch"],
        "hero": variants[HERO]["variants"][0]["src"],
    }
    (ROOT / "config" / "optimized-images.php").write_text("<?php\n\n// Generated by scripts/optimize-storefront-images.py.\nreturn [\n" + "".join(f"    '{key}' => '{value}',\n" for key, value in php_values.items()) + "];\n", encoding="utf-8", newline="\n")
    report = {
        "codec": f"Pillow {pillow_version} / WebP",
        "sources_unchanged": True,
        "source_count": len(inventory),
        "source_bytes": sum(item["bytes"] for item in inventory),
        "card_320_bytes": sum(item["variants"][0]["bytes"] for item in inventory if item["source"] not in {HERO, LOGO}),
        "display_640_bytes": sum(next((copy["bytes"] for copy in item["variants"] if copy["width"] >= 640), item["variants"][-1]["bytes"]) for item in inventory if item["source"] not in {HERO, LOGO}),
        "derivative_bytes": sum(copy["bytes"] for item in inventory for copy in item["variants"] if copy["src"] != item["source"]),
        "items": inventory,
        "notes": ["No source photograph, original logo or approved artwork was overwritten.", "Derivatives only resize and encode public sources; they do not retouch, synthesize or alter photo subjects.", "Photographs retain their aspect ratio and colour profile; logo WebP copies retain alpha and use lossless encoding.", "Unknown or newly uploaded images retain the original URL until deliberately included in a later build.", "Hero is the complete approved reference artwork encoded at its native dimensions; existing CSS crop coordinates are unchanged."],
    }
    write_json(ROOT / "docs" / "performance" / "2026-11-30" / "image-optimization.json", report)
    print(json.dumps({key: report[key] for key in ["source_count", "source_bytes", "card_320_bytes", "display_640_bytes", "derivative_bytes"]}))


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--force", action="store_true", help="Re-encode existing immutable copies rather than validate/reuse them.")
    build(parser.parse_args().force)

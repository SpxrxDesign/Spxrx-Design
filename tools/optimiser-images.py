#!/usr/bin/env python3
"""Generate local responsive WebP derivatives; never remove originals."""
from pathlib import Path
from PIL import Image, ImageOps
root=Path(__file__).resolve().parents[1]
count=0; saved=0
for source in (root/'uploads/projects').rglob('*'):
    if source.suffix.lower() not in {'.png','.jpg','.jpeg','.webp'}: continue
    if 'responsive' in source.parts: continue
    try:
        with Image.open(source) as original:
            if getattr(original,'is_animated',False): continue
            original=ImageOps.exif_transpose(original)
            if original.width*original.height>40_000_000: continue
            out=source.parent/'responsive';out.mkdir(exist_ok=True)
            for width in (480,960):
                dest=out/(source.name+f'.{width}.webp')
                copy=original.copy();copy.thumbnail((width,2000))
                copy.save(dest,'WEBP',quality=86,method=5)
                count+=1
    except (OSError,ValueError): pass
print(f'{count} variantes créées. Originaux conservés.')

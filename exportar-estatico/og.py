import sys
from PIL import Image, ImageDraw, ImageFont
brick_src, bold, out = sys.argv[1:4]
W, H = 1200, 630
GRIS, OSCURO = (236, 236, 236), (71, 71, 71)
img = Image.new('RGB', (W, H), GRIS)
d = ImageDraw.Draw(img)
brick = Image.open(brick_src).convert('RGBA')
brick = brick.crop(brick.getbbox())
bw = 430
brick = brick.resize((bw, round(brick.height * bw / brick.width)), Image.LANCZOS)
f_name = ImageFont.truetype(bold, 40)
f_kick = ImageFont.truetype(bold, 19)
f_line = ImageFont.truetype(bold, 64)

def centred(y, text, font, fill, spacing=0):
    if spacing:
        widths = [d.textlength(c, font=font) for c in text]
        x = (W - (sum(widths) + spacing * (len(text) - 1))) / 2
        for c, w in zip(text, widths):
            d.text((x, y), c, font=font, fill=fill); x += w + spacing
    else:
        d.text(((W - d.textlength(text, font=font)) / 2, y), text, font=font, fill=fill)

centred(40, 'DIEM V', f_name, OSCURO)
by = 102
img.paste(brick, ((W - brick.width) // 2, by), brick)
y = by + brick.height + 18
centred(y, 'CONSTRUCCIÓN', f_kick, (110, 110, 110), spacing=7)
centred(y + 40, 'Una ciudad. Un show.', f_line, OSCURO)
img.save(out, optimize=True)
print(img.size, brick.size, y + 40 + 64)

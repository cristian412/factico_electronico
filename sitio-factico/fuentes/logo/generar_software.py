"""Genera los logos de FACTICO Software a partir de los logos oficiales de FACTICO Contable.

Solo reemplaza el trazo de la palabra CONTABLE por SOFTWARE, dibujada con la misma
tipografía del logo (DejaVu Sans Bold) convertida a curvas, al mismo tamaño, sobre la
misma línea de base y con la misma alineación respecto de FACTICO. El isotipo, el
wordmark FACTICO, los colores y el lienzo quedan intactos.

Uso:
  python3 -I generar_software.py <carpeta_origen> <carpeta_destino> <DejaVuSans-Bold.ttf>
"""
import re
import sys
from pathlib import Path

from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

ORIGEN = {
    "a3d03cdf123ee1604abd4765dbb175bd": ("principal-horizontal", "color"),
    "2a5ec517e076cb2000bdb9f06e07082a": ("principal-horizontal", "color-fondo-oscuro"),
    "e9b9d3c4b08e74952bfd76b1b65f4890": ("principal-horizontal", "negativo"),
    "10b541a1ad79a5b080922b30eb37349a": ("principal-horizontal", "mono-tinta"),
    "d2d59ddb061f9019f805d0c6d0bd8545": ("secundario-apilado", "color"),
    "ed307fbf49ddc00a70fc89e2294e7f46": ("secundario-apilado", "color-fondo-oscuro"),
    "23c333bbd0ec43321cbeebeb4bfb06fa": ("secundario-apilado", "negativo"),
    "fc921be14c86651389a0baf39feb2797": ("secundario-apilado", "mono-tinta"),
    "4adbdd267cb447e5adc6c741107efb8f": ("wordmark", "color"),
    "fe0536b16009c808ba398dffd212ab56": ("wordmark", "color-fondo-oscuro"),
    "0ce937a52e1725431d65b38f01e6a903": ("wordmark", "negativo"),
    "44d573eb57d92dd90e593c5d3cc291da": ("wordmark", "mono-tinta"),
}
NOMBRE_VERSION = {
    "principal-horizontal": "logotipo principal",
    "secundario-apilado": "logotipo secundario",
    "wordmark": "wordmark",
}
PALABRA = "SOFTWARE"


def bbox_path(d):
    """Caja de un path con comandos absolutos M/L/H/V/Q/C/Z (los que usan los logos)."""
    toks = re.findall(r"[A-Za-z]|-?\d*\.?\d+(?:e-?\d+)?", d)
    i, cmd, x, y, xs, ys = 0, None, 0.0, 0.0, [], []

    def num():
        nonlocal i
        v = float(toks[i])
        i += 1
        return v

    while i < len(toks):
        if re.match(r"[A-Za-z]", toks[i]):
            cmd = toks[i]
            i += 1
            if cmd in "Zz":
                continue
        if cmd in ("M", "L"):
            x, y = num(), num()
        elif cmd == "H":
            x = num()
        elif cmd == "V":
            y = num()
        elif cmd == "Q":
            num(); num(); x, y = num(), num()
        elif cmd == "C":
            num(); num(); num(); num(); x, y = num(), num()
        else:
            raise ValueError(f"comando no soportado: {cmd}")
        xs.append(x)
        ys.append(y)
    return min(xs), min(ys), max(xs), max(ys)


def main(origen, destino, fuente):
    font = TTFont(fuente)
    gs, cmap, hmtx = font.getGlyphSet(), font.getBestCmap(), font["hmtx"]

    def limites(ch):
        bp = BoundsPen(gs)
        gs[cmap[ord(ch)]].draw(bp)
        return bp.bounds

    # Altura de la O (con su sobremedida) en unidades de la fuente: sirve para sacar la escala.
    o = limites("O")
    alto_o = o[3] - o[1]

    destino.mkdir(parents=True, exist_ok=True)
    for asset, (version, variante) in ORIGEN.items():
        svg = (origen / f"{asset}.svg").read_text()
        paths = list(re.finditer(r'<path d="([^"]+)"', svg))
        assert len(paths) == 2, asset
        fx0, _, fx1, _ = bbox_path(paths[0].group(1))           # FACTICO
        cx0, cy0, cx1, cy1 = bbox_path(paths[1].group(1))        # CONTABLE
        escala = (cy1 - cy0) / alto_o
        base = cy1 + o[1] * escala                               # o[1] es negativo (sobremedida)

        # Ancho de tinta de la palabra nueva, sin espaciado extra (CONTABLE tampoco lo tiene).
        x, tinta0, tinta1 = 0, None, None
        for ch in PALABRA:
            b = limites(ch)
            tinta0 = x + b[0] if tinta0 is None else tinta0
            tinta1 = x + b[2]
            x += hmtx[cmap[ord(ch)]][0]
        ancho = (tinta1 - tinta0) * escala

        centrado = abs((cx0 + cx1) / 2 - (fx0 + fx1) / 2) < 2
        izq = ((fx0 + fx1) / 2 - ancho / 2) if centrado else cx0

        pen = SVGPathPen(gs, ntos=lambda v: f"{v:.3f}".rstrip("0").rstrip("."))
        x = 0
        for ch in PALABRA:
            g = cmap[ord(ch)]
            t = TransformPen(pen, (escala, 0, 0, -escala, izq + (x - tinta0) * escala, base))
            gs[g].draw(t)
            x += hmtx[g][0]

        nuevo = svg[: paths[1].start(1)] + pen.getCommands() + svg[paths[1].end(1):]
        nuevo = re.sub(
            r"<title>[^<]*</title>",
            f"<title>FACTICO Software — {NOMBRE_VERSION[version]} {variante}</title>",
            nuevo,
        )
        salida = destino / f"software-{version}-{variante}.svg"
        salida.write_text(nuevo)
        print(f"{salida.name}: escala {escala:.5f}, {'centrado' if centrado else 'alineado a la izquierda'}, "
              f"CONTABLE {cx1 - cx0:.1f} → SOFTWARE {ancho:.1f}")


if __name__ == "__main__":
    main(Path(sys.argv[1]), Path(sys.argv[2]), sys.argv[3])

import re, sys
from fontTools.ttLib import TTFont
from fontTools.pens.boundsPen import BoundsPen

def path_bbox(d):
    toks = re.findall(r'[A-Za-z]|-?\d*\.?\d+(?:e-?\d+)?', d)
    i=0; cmd=None; x=y=0; xs=[]; ys=[]
    def num():
        nonlocal i
        v=float(toks[i]); i+=1; return v
    while i < len(toks):
        t=toks[i]
        if re.match(r'[A-Za-z]', t): cmd=t; i+=1
        if cmd=='M' or cmd=='L': x,y=num(),num()
        elif cmd=='H': x=num()
        elif cmd=='V': y=num()
        elif cmd=='Q': num();num(); x,y=num(),num()
        elif cmd=='C': num();num();num();num(); x,y=num(),num()
        elif cmd=='Z': continue
        xs.append(x); ys.append(y)
    return min(xs),min(ys),max(xs),max(ys)

s=open(sys.argv[1]).read()
paths=re.findall(r'<path d="([^"]+)"', s)
for p in paths: print('bbox', [round(v,2) for v in path_bbox(p)])
f=TTFont(sys.argv[2]); gs=f.getGlyphSet(); cmap=f.getBestCmap(); hm=f['hmtx']
def word(w, track=0):
    x=0; bb=None; ink=[]
    for ch in w:
        g=cmap[ord(ch)]; bp=BoundsPen(gs); gs[g].draw(bp)
        if bp.bounds:
            b=bp.bounds; ink.append((x+b[0], x+b[2]))
        x+=hm[g][0]+track
    return ink
ink=word('CONTABLE')
print('CONTABLE natural ink', round(ink[0][0]), round(ink[-1][1]), 'upm', f['head'].unitsPerEm, 'capH', f['OS/2'].sCapHeight)

import sys
from fontTools.ttLib import TTFont
from fontTools.pens.boundsPen import BoundsPen
f=TTFont(sys.argv[1]); gs=f.getGlyphSet(); cmap=f.getBestCmap(); hm=f['hmtx']
def b(ch):
    bp=BoundsPen(gs); gs[cmap[ord(ch)]].draw(bp); return bp.bounds
print('E bounds', b('E'), 'O', b('O'))
def ink(w,track=0):
    x=0; first=last=None
    for ch in w:
        g=cmap[ord(ch)]; bb=b(ch)
        if first is None: first=x+bb[0]
        last=x+bb[2]; x+=hm[g][0]+track
    return first,last
for w in ['CONTABLE','SOFTWARE']: print(w, ink(w))

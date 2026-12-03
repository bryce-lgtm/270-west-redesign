import sys, zipfile, re, os
from xml.etree import ElementTree as ET
W='{http://schemas.openxmlformats.org/wordprocessingml/2006/main}'
def walk(el, out):
    for c in el:
        t=c.tag
        if t==W+'ins': out.append('[+'); walk(c,out); out.append('+]')
        elif t==W+'del': out.append('[-'); walk(c,out); out.append('-]')
        elif t in (W+'t',W+'delText'): out.append(c.text or '')
        elif t==W+'tab': out.append('\t')
        elif t==W+'br': out.append(' / ')
        elif t==W+'commentRangeStart': out.append('{C%s:'%c.get(W+'id'))
        elif t==W+'commentRangeEnd': out.append('}')
        elif t==W+'p': pass
        else: walk(c,out)
def doc(path):
    z=zipfile.ZipFile(path); root=ET.fromstring(z.read('word/document.xml'))
    lines=[]
    for p in root.iter(W+'p'):
        o=[]; walk(p,o); s=''.join(o)
        hl = any(True for _ in p.iter(W+'highlight'))
        ps=p.find(f'{W}pPr/{W}pStyle'); sty=ps.get(W+'val') if ps is not None else ''
        if s.strip(): lines.append(('[%s] '%sty if sty and sty!='Normal' else '')+('(HL) ' if hl else '')+s)
    if 'word/comments.xml' in z.namelist():
        lines.append('\n=== COMMENTS ===')
        for c in ET.fromstring(z.read('word/comments.xml')).iter(W+'comment'):
            lines.append('C%s (%s): %s'%(c.get(W+'id'),c.get(W+'author'),' '.join(''.join(t.text or '' for t in p.iter(W+'t')) for p in c.iter(W+'p'))))
    return '\n'.join(lines)
for f in sys.argv[2:]:
    open(os.path.join(sys.argv[1],os.path.basename(f)[:-5]+'.txt'),'w').write(doc(f))

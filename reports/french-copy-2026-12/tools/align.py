import json, re, sys, html, difflib, glob, os
S, R = sys.argv[1], sys.argv[2]
d = json.load(open(f'{S}/staging-dict.json'))
def strip(x): return re.sub(r'<[^>]+>', ' ', x)
def norm(x):
    x = html.unescape(strip(x)).replace('’',"'").replace('‘',"'").replace('–','-').replace('—','-').replace('\xa0',' ').replace('→','').replace('“','"').replace('”','"')
    return re.sub(r'\s+',' ',x).strip().lower()
idx = {}
for r in d['dict']:
    idx.setdefault(norm(r['original']), []).append(r)
def clean(l):
    l = re.sub(r'^\[[A-Za-z0-9]+\] ','',l).replace('(HL) ','')
    return l.strip()
def frtok(x): return re.findall(r"\w+", norm(x))
out = {}
for f in sorted(glob.glob(f'{R}/text/*.txt')):
    k = os.path.basename(f)[7:-4]
    t = open(f).read()
    eng, fr = t.split('VERSION FRAN',1)
    E = [clean(l) for l in eng.splitlines()[1:] if clean(l) and not l.startswith('[Title]')]
    frl = fr.splitlines()
    # french body starts after the '----------' line following metadata
    try: start = next(i for i,l in enumerate(frl) if clean(l).startswith('----------') and not clean(l).startswith('-----------') and i>2)+1
    except StopIteration: start = 1
    meta = '\n'.join(frl[1:start])
    F = [clean(l) for l in frl[start:] if clean(l)]
    # rows for each E
    Er = []
    for e in E:
        rows = idx.get(norm(e), [])
        Er.append(rows)
    # DP alignment using current translation similarity
    n, m = len(E), len(F)
    def sim(i,j):
        cur = Er[i][0]['translated'] if Er[i] and Er[i][0]['translated'] else ''
        a = frtok(cur) if cur else frtok(E[i])
        b = frtok(F[j])
        if not a or not b: return 0
        s = difflib.SequenceMatcher(None, a, b).ratio()
        lr = min(len(a),len(b))/max(len(a),len(b))
        nums_a = re.findall(r'\d+', E[i]); nums_b = re.findall(r'\d+', F[j])
        bonus = 0.2 if nums_a and nums_a==nums_b else 0
        return 0.6*s + 0.4*lr + bonus
    G = -0.15
    D = [[0]*(m+1) for _ in range(n+1)]; B=[[None]*(m+1) for _ in range(n+1)]
    for i in range(1,n+1): D[i][0]=D[i-1][0]+G; B[i][0]='u'
    for j in range(1,m+1): D[0][j]=D[0][j-1]+G; B[0][j]='l'
    for i in range(1,n+1):
        for j in range(1,m+1):
            c=[(D[i-1][j-1]+sim(i-1,j-1),'d'),(D[i-1][j]+G,'u'),(D[i][j-1]+G,'l')]
            D[i][j],B[i][j]=max(c)
    i,j=n,m; pairs=[]
    while i>0 or j>0:
        b=B[i][j]
        if b=='d': pairs.append((i-1,j-1)); i-=1; j-=1
        elif b=='u': pairs.append((i-1,None)); i-=1
        else: pairs.append((None,j-1)); j-=1
    pairs.reverse()
    out[k] = {'meta': meta, 'pairs': [{'en': E[a] if a is not None else None, 'fr_new': F[b] if b is not None else None,
              'rows': [{'id':r['id'],'original':r['original'],'cur':r['translated'],'status':r['status']} for r in (Er[a] if a is not None else [])],
              'score': round(sim(a,b),2) if a is not None and b is not None else None} for a,b in pairs]}
json.dump(out, open(f'{S}/aligned.json','w'), ensure_ascii=False, indent=1)
for k,v in out.items():
    P=v['pairs']; both=[p for p in P if p['en'] and p['fr_new']]
    print(f"{k}: pairs={len(both)} enOnly={sum(1 for p in P if p['en'] and not p['fr_new'])} frOnly={sum(1 for p in P if p['fr_new'] and not p['en'])} withRow={sum(1 for p in both if p['rows'])} lowScore={sum(1 for p in both if p['score']<0.45)}")

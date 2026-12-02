import json, re, sys, collections
S=sys.argv[1]
a=json.load(open(f'{S}/aligned.json'))
def clean_fr(x): return re.sub(r'\s*→\s*$','',x).strip()
auto={}; review=[]; conflicts=collections.defaultdict(set)
for k,v in a.items():
    for p in v['pairs']:
        if not p['en'] or not p['fr_new']:
            if p['en'] or p['fr_new']: review.append((k,'unpaired',p)); 
            continue
        if re.fullmatch(r'\d+',p['en']): continue
        rows=p['rows']
        if len(rows)==1 and '<' not in rows[0]['original'] and p['score']>=0.45:
            r=rows[0]; new=clean_fr(p['fr_new'])
            conflicts[r['id']].add(new)
            auto.setdefault(r['id'],{'id':r['id'],'original':r['original'],'cur':r['cur'],'status':r['status'],'new':new,'pages':[]})['pages'].append(k)
        else:
            review.append((k,'norow' if not rows else ('multi' if len(rows)>1 else ('html' if '<' in rows[0]['original'] else 'lowscore')),p))
cf={i:s for i,s in conflicts.items() if len(s)>1}
print('auto rows',len(auto),'unchanged',sum(1 for r in auto.values() if r['cur']==r['new']),'conflicts',len(cf))
for i,s in cf.items(): print(' CONFLICT',auto[i]['original'][:50],'=>',s)
print(collections.Counter(t for _,t,_ in review))
json.dump({'auto':auto,'review':[{'page':k,'type':t,**p} for k,t,p in review]},open(f'{S}/triage.json','w'),ensure_ascii=False,indent=1)

import sys, re, html, urllib.request
from html.parser import HTMLParser
class P(HTMLParser):
    def __init__(s): super().__init__(); s.t=[]; s.skip=0
    def handle_starttag(s,t,a):
        if t in('script','style','noscript'): s.skip+=1
        if t in ('p','div','li','h1','h2','h3','h4','a','button','span','br','td','summary'): s.t.append(' ')
    def handle_endtag(s,t):
        if t in('script','style','noscript'): s.skip-=1
    def handle_data(s,d):
        if not s.skip: s.t.append(d)
def norm(x): 
    x=x.replace('’',"'").replace('‘',"'").replace('–','-').replace('—','-').replace('\xa0',' ').replace('→','')
    return re.sub(r'\s+',' ',x).strip().lower()
base=sys.argv[1]; R=sys.argv[2]
pages={'01-homepage':'/','02-about':'/about/','03-accessibility':'/accessibility/','04-book-a-consult':'/book-a-consult/','06-faq':'/faq/','07-how-it-works':'/how-it-works/','08-privacy':'/privacy/','09-resources':'/resources/','10-veteran-stories':'/stories/','11-services':'/services/','12-reviews-appeals':'/services/appeals/','13-claims':'/services/claims/','14-reassessment':'/services/reassessment/','15-ongoing-support':'/services/support/','16-terms':'/terms/','17-vac-status-checker':'/vac-status-checker/','18-share-your-story':'/share-your-story/','19-understanding-your-options':'/vac-benefits-support-options/','20-why-270-west':'/why-270-west/','21-careers':'/about/careers/'}
out=[]
for k,path in pages.items():
    try:
        req=urllib.request.Request(base+path,headers={'User-Agent':'Mozilla/5.0 copycheck'})
        h=urllib.request.urlopen(req,timeout=30).read().decode('utf8','replace')
    except Exception as e:
        out.append(f'## {k} {path}: FETCH ERROR {e}'); continue
    p=P(); p.feed(h); page=norm(html.unescape(''.join(p.t)))
    eng=open(f'{R}/text/w270fr-{k}.txt').read().split('VERSION FRAN')[0].splitlines()
    miss=[];tot=0
    for l in eng:
        l=re.sub(r'^\[[A-Za-z0-9]+\] ','',l).replace('(HL) ','')
        if l.startswith('[Title]') or len(l)<25: continue
        tot+=1
        if norm(l) not in page: miss.append(l)
    out.append(f'## {k} {path}: {tot-len(miss)}/{tot} English lines found live')
    out+= ['  - '+m[:160] for m in miss]
print('\n'.join(out))

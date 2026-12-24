"""Разовая правка 24.12: цены во фразах статей, в тесте подбора и границы фильтра каталога."""
import re,glob,json,os
os.chdir(os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','..','www'))
P=json.load(open('../tools/data/prices.json')); mo=lambda v:f'{v:,}'.replace(',',' ')
def rd(f): return open(f,encoding='utf8',newline='').read()
def wr(f,s): open(f,'w',encoding='utf8',newline='').write(s)
f='content/pages/kakoy-vitafon-podoydet-vam/main.html'; s=rd(f).replace('{{B}}','\x01')
ids={v.replace('_','-'):k for k,v in json.load(open('content/product-urls.json')).items()}; c=[0]
def q(m):
    i=ids[re.search(r'"product_url":"\x01?([^"]+)"',m[0])[1].replace('_','-')]; c[0]+=1
    return re.sub(r'"price":"[^"]*"','"price":"%s ₽"'%mo(P[i]),m[0])
s=re.sub(r'\{"code":"vitafon[^{}]*?"price":"[^"]*"',q,s); wr(f,s.replace('\x01','{{B}}')); print('тест',c)
sp='[ \u00a0]?'; n=0
for f in glob.glob('content/pages/*/*/main.html'):
    s=rd(f); t,k=re.subn(r'(Стоимость аппаратов от |стоимость от |примерно <span style="color:#ff0000;"><strong>)7'+sp+'200',r'\g<1>7 300',s.replace('Стоимость аппаратов от\u00a0','Стоимость аппаратов от '))
    if k: wr(f,t); n+=k
print('фраз',n)
f='content/pages/lechenie-zabolevanij/pyatochnaya-shpora-chto-ehto-prichiny-kak-lechit/main.html'; s=rd(f); wr(f,s.replace('7200 руб. </strong>','7300 руб. </strong>'))
names={'аппарата Витафон':'68','аппарата Витафон-Т':'66','аппарата Витафон-ИК':'67','аппарата Витафон-2 (стандартная комплектация)':'65','аппарата Витафон-5 (стандартная комплектация)':'49','матраца ОРПО':'69','Корсета':'105'}
for f in ('content/pages/nauchnaya_osnova/apparati_vitafon/main.html','content/pages/nauchnaya_osnova/vitafon_instrukciya_po_primeneniyu/main.html'):
    s=rd(f)
    for a,i in names.items():
        s,k=re.subn('(Стоимость '+re.escape(a)+r'\s*-\s*<strong>)\d[\d \u00a0]*\d',lambda m:m[1]+mo(P[i]),s); print(a,k)
    wr(f,s)
for f in glob.glob('content/pages/tovary_zdorovia/main.html')+glob.glob('content/pages/tovary_zdorovia/*/main.html'):
    s=rd(f); b=re.search(r'data-price-range="min" max="(\d+)" min="(\d+)"',s); m=json.load(open(f.replace('main.html','meta.json'),encoding='utf8'))
    v=[int(re.sub(r'\D','',x['price'])) for x in m.get('cards',[])]
    if not b or not v: print(f,'без фильтра',len(v)); continue
    hi,lo=b.groups(); s=re.sub(rf'(max|min|value)="({hi}|{lo})"',lambda q:f'{q[1]}="{max(v) if q[2]==hi else min(v)}"',s); wr(f,s); print(f[-40:],lo,hi,'->',min(v),max(v))

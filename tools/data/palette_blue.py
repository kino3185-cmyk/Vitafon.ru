"""Правка клиента 24.12: вместо теплого черного и темно-красного синяя гамма и малиновый.
Меняет цвета в светлых правилах CSS; правила темной темы не трогает. Запускать один раз."""
import re,glob,colorsys,collections,sys
RED={'b62532':'c41e3f','bd2736':'c41e3f','c92335':'c41e3f','c82333':'c41e3f','c41e3a':'c41e3f','99545e':'c41e3f','c62828':'c41e3f',
     'a8202f':'a3173a','ad1e2e':'a3173a','a01f2c':'a3173a','9f1f2b':'a3173a','8f1c27':'8c1433','e56770':'dd5a75'}
log=collections.Counter()
def hexmap(h):
    h=h.lower(); f=''.join(c*2 for c in h) if len(h)==3 else h
    if f in RED: log[(f,RED[f])]+=1; return RED[f]
    r,g,b=[int(f[i:i+2],16) for i in(0,2,4)]
    H,L,S=colorsys.rgb_to_hls(r/255,g/255,b/255)
    if (H>.955 or H<.03) and S>.42 and .2<L<.5 and f!='dc2626':
        o='c41e3f' if L>=.38 else 'a3173a' if L>=.32 else '8c1433'; log[(f,o)]+=1; return o
    if f=='ffffff' or max(r,g,b)-min(r,g,b)>34: return h
    H,L,S=colorsys.rgb_to_hls(r/255,g/255,b/255)
    if L>.8 and (g>r+4 and g>b+4 or r>g+7 and abs(g-b)<6): return h  # зеленые и розовые подложки сообщений
    if L>.985: return h
    if L<.27: n=(212,.135+.5*L,.64)
    elif L<.75: n=(212,L-.01,.17)
    elif L<.95: n=(211,min(.945,L+.02),.32)
    else: n=(210,L,.5)
    q=colorsys.hls_to_rgb(n[0]/360,n[1],n[2]); o='%02x%02x%02x'%tuple(round(x*255) for x in q); log[(f,o)]+=1; return o
def rgba(m):
    r,g,b=map(int,m.group(2,3,4))
    if r==g==b or max(r,g,b)-min(r,g,b)>34 or '%02x%02x%02x'%(r,g,b) not in ('%02x%02x%02x'%(r,g,b),): 
        k='%02x%02x%02x'%(r,g,b)
        if k not in RED: return m[0]
        n=RED[k]
    else: n=hexmap('%02x%02x%02x'%(r,g,b))
    n=''.join(c*2 for c in n) if len(n)==3 else n
    return f"{m[1]}{int(n[:2],16)}{m[5]}{int(n[2:4],16)}{m[5]}{int(n[4:],16)}"
def body(t):
    out=[]
    for d in re.split(r'(;)',t):
        if not re.match(r'\s*(--imm-dark|(-webkit-)?mask)',d) and 'url(' not in d:
            d=re.sub(r'#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})(?![0-9a-zA-Z_-])',lambda m:'#'+hexmap(m[1]),d)
            d=re.sub(r'(rgba?\(\s*)(\d+)\s*,\s*(\d+)\s*,\s*(\d+)()',lambda m:(lambda s:s)(rgba_fix(m)),d)
        out.append(d)
    return ''.join(out)
def rgba_fix(m):
    r,g,b=map(int,m.group(2,3,4)); k='%02x%02x%02x'%(r,g,b)
    if r==g==b: return m[0]
    n=hexmap(k); return f"{m[1]}{int(n[:2],16)}, {int(n[2:4],16)}, {int(n[4:],16)}"
def conv(s):
    # комментарии прячем, потом разбираем на "селектор { тело }"
    com=[]; s=re.sub(r'/\*.*?\*/',lambda m:(com.append(m[0]),'\0%d\0'%(len(com)-1))[1],s,flags=re.S)
    def rule(m):
        sel=m[1]
        if re.search(r'data-theme=["\']?dark',sel): 
            # смешанный список селекторов тоже считаем темным
            return m[0]
        return sel+'{'+body(m[2])+'}'
    s=re.sub(r'([^{}]*)\{([^{}]*)\}',rule,s)
    return re.sub('\0(\\d+)\0',lambda m:com[int(m[1])],s)
if __name__=='__main__':
    skip=('bootstrap.css','dark-theme.css','all.min.css','imm-fonts.css')
    F=[f for f in glob.glob('catalog/view/stylesheet/*.css')+glob.glob('catalog/view/theme/**/*.css',recursive=True) if not f.replace('\\','/').endswith(skip)]
    for f in F:
        s=open(f,encoding='utf8',newline='').read(); n=conv(s)
        if n!=s and '--write' in sys.argv: open(f,'w',encoding='utf8',newline='').write(n)
    for (a,b),n in log.most_common(75): print(a,'->',b,n,end=' | ')

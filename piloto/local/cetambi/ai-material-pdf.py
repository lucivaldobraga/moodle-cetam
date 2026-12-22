"""Institutional PDFs from validated, plain-text AI material; never executes model output."""
import json, sys, os, re
from xml.sax.saxutils import escape
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.platypus import Paragraph, Spacer, Table, TableStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

data=json.load(open(sys.argv[1],encoding='utf8'))
out=sys.argv[2]
fontroot='/usr/share/fonts/truetype/liberation2'
if not os.path.isdir(fontroot): fontroot='/usr/share/fonts/truetype/liberation'
pdfmetrics.registerFont(TTFont('Portal',fontroot+'/LiberationSans-Regular.ttf'))
pdfmetrics.registerFont(TTFont('PortalBold',fontroot+'/LiberationSans-Bold.ttf'))
pdfmetrics.registerFontFamily('Portal',normal='Portal',bold='PortalBold',italic='Portal',boldItalic='PortalBold')
W,H=A4; NAVY=HexColor('#19234b'); GREEN=HexColor('#007f6c'); INK=HexColor('#273247'); MUTED=HexColor('#64758d'); LINE=HexColor('#dce4ee')
logo=data.get('logo',''); school=data.get('school','Portal EaD'); author=data.get('author',''); title=data['title']
def txt(value):
    text=escape(str(value));return re.sub(r'\*\*(.+?)\*\*',r'<b>\1</b>',text).replace('\n','<br/>')
def paragraph(value,size=11,leading=16,bold=False,color=INK):
    return Paragraph(txt(value),ParagraphStyle('p',fontName='PortalBold' if bold else 'Portal',fontSize=size,leading=leading,textColor=color,spaceAfter=6))
def logo_at(c,x,y,width):
    if logo and os.path.isfile(logo):
        from reportlab.lib.utils import ImageReader
        image=ImageReader(logo);iw,ih=image.getSize();c.drawImage(image,x,y,width=width,height=width*ih/iw,mask='auto')
def frame(c,page,total,heading):
    c.setFillColor(white);c.rect(0,0,W,H,fill=1,stroke=0)
    logo_at(c,43,H-56,110)
    c.setFont('Portal',8);c.setFillColor(MUTED);c.drawRightString(W-43,H-34,school[:75]);c.drawRightString(W-43,H-47,author[:75])
    c.setStrokeColor(LINE);c.line(43,H-67,W-43,H-67);c.line(43,44,W-43,44)
    c.setFillColor(MUTED);c.setFont('Portal',8);c.drawString(43,30,'Material gerado com auxílio de IA - revisão docente obrigatória')
    c.setFont('PortalBold',8);c.drawRightString(W-43,30,f'{page} / {total}')
def draw_flow(c,flow,x,y,width,miny):
    for item in flow:
        _,height=item.wrap(width,y-miny)
        if y-height<miny:raise ValueError('Conteúdo excede a página; revisão necessária.')
        item.drawOn(c,x,y-height);y-=height
    return y
def cover(c,total,kind):
    c.setFillColor(white);c.rect(0,0,W,H,fill=1,stroke=0);logo_at(c,48,H-102,190)
    c.setFillColor(HexColor('#edf5f1'));c.circle(W+100,H-300,260,stroke=0,fill=1)
    c.setFillColor(NAVY);c.rect(0,0,W,240,stroke=0,fill=1);c.setFillColor(GREEN);c.rect(0,234,W,6,stroke=0,fill=1)
    c.setFont('PortalBold',11);c.setFillColor(GREEN);c.drawString(48,H-220,kind.upper())
    draw_flow(c,[paragraph(title,30,37,True,NAVY)],48,H-250,W-100,300)
    c.setFillColor(white);c.setFont('PortalBold',14);c.drawString(48,176,school[:70])
    c.setFont('Portal',11);c.drawString(48,148,author[:85]);c.drawString(48,122,data.get('level','Avançado')+' | '+str(total)+' páginas')
    draw_flow(c,[paragraph('Gerado com auxílio de IA. O docente deve validar o conteúdo antes da disponibilização aos alunos.',10,15,False,white)],48,87,W-96,30)
def book():
    pages=data['pages'];total=len(pages)+2;c=canvas.Canvas(out,pagesize=A4);c.setTitle(title);c.setAuthor(author)
    cover(c,total,'Apostila');c.showPage();frame(c,2,total,'Sumário')
    flow=[paragraph('Sumário',23,29,True,NAVY),Spacer(1,15)];seen=set()
    for i,p in enumerate(pages):
        chapter=p.get('lesson',0)
        if chapter in seen:continue
        seen.add(chapter);name=p.get('chapter',p['heading']);flow.append(paragraph(f'{name}  ·  {i+3}',12,19,True))
    flow += [Spacer(1,20),paragraph('Como estudar',14,20,True,GREEN),paragraph('Leia as explicações, refaça os exemplos e resolva as propostas de prática. Registre dúvidas nas anotações da aula e converse com o docente na discussão. O caderno de questões complementa esta apostila.')]
    draw_flow(c,flow,43,H-94,W-86,65);c.showPage()
    for index,page in enumerate(pages):
        number=index+3;frame(c,number,total,page['heading'])
        for size in [11,10.5,10]:
            flow=[paragraph(page.get('chapter',''),9,13,True,GREEN),paragraph(page['heading'],18,22,True,NAVY),Spacer(1,5)]
            for part in page['text'].split('\n\n'):
                if part.strip():flow.append(paragraph(part,size,size*1.35))
            for key,label,bg,border,accent in [
                ('example','Exemplo resolvido','#edf7f3','#c3e4d7',GREEN),
                ('practice','Pratique','#eef3fb','#c9d9ef',NAVY),
            ]:
                if page.get(key):
                    cell=[paragraph(label,10.5,14,True,accent),paragraph(re.sub(r'\s*\n\s*',' ',page[key]),size,size*1.35)]
                    table=Table([[cell]],colWidths=[W-86]);table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),HexColor(bg)),('BOX',(0,0),(-1,-1),.5,HexColor(border)),('LINEBEFORE',(0,0),(0,-1),3,accent),('LEFTPADDING',(0,0),(-1,-1),12),('RIGHTPADDING',(0,0),(-1,-1),12),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),6)]));flow.extend([Spacer(1,8),table])
            needed=sum(item.wrap(W-86,H)[1] for item in flow)
            if needed<=H-163:break
        if needed>H-163:raise ValueError(f'Página {number} excede o espaço de leitura.')
        draw_flow(c,flow,43,H-90,W-86,65);c.showPage()
    c.save()
def questions():
    questions=data['questions'];groups=[questions[i:i+4] for i in range(0,len(questions),4)];total=len(groups)+3
    c=canvas.Canvas(out,pagesize=A4);cover(c,total,'Caderno de questões');c.showPage()
    for groupindex,group in enumerate(groups):
        frame(c,groupindex+2,total,'Questões');flow=[paragraph('Caderno de questões',20,25,True,NAVY)]
        for offset,q in enumerate(group):
            n=groupindex*4+offset+1;flow.append(paragraph(f'{n}. {q["question"]}',11,16,True))
            for a,option in zip('ABCD',q['answers']):flow.append(paragraph(a+') '+option,10.5,15))
            flow.append(Spacer(1,12))
        draw_flow(c,flow,43,H-90,W-86,65);c.showPage()
    answers=[paragraph('Gabarito comentado',20,25,True,NAVY)]
    half=(len(questions)+1)//2
    for pageindex in range(2):
        frame(c,len(groups)+2+pageindex,total,'Gabarito')
        flow=[paragraph('Gabarito comentado',20,25,True,NAVY)]
        for i,q in enumerate(questions[pageindex*half:(pageindex+1)*half],start=pageindex*half+1):flow.append(paragraph(f'{i}. {"ABCD"[q["correct"]]} - {q["explanation"]}',10,14))
        draw_flow(c,flow,43,H-90,W-86,65);c.showPage()
    c.save()
if data.get('kind')=='questions': questions()
else: book()

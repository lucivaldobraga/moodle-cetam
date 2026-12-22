"""Materiais autorais fictícios para a demonstração; sem dependências na VPS."""
from pathlib import Path
import sys, subprocess, json
from PIL import Image, ImageDraw, ImageFont
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor
sys.path.insert(0, str(Path(__file__).resolve().parents[2]/'.deployment/private/demo-tools'))
import imageio_ffmpeg
out=Path(__file__).resolve().parents[2]/'output/sala-demo';out.mkdir(parents=True,exist_ok=True)
fontdir=Path('C:/Windows/Fonts')
def font(n,bold=False):return ImageFont.truetype(str(fontdir/('arialbd.ttf' if bold else 'arial.ttf')),n)
lessons=[
 ('O que é uma equação?',[
 ('Uma igualdade com uma incógnita','x + 5 = 12','O valor de x precisa manter os dois lados iguais.'),
 ('Pense em uma balança','x + 5  =  12','Uma equação representa uma igualdade.'),
 ('Qual número completa a igualdade?','7 + 5  =  12','Se x vale 7, a igualdade é verdadeira.'),
 ('Sua vez','x + 4  =  10','Pause e descubra x. Depois confira: x = 6.')]),
 ('Resolva passo a passo',[
 ('Nosso objetivo: isolar x','2x + 6 = 18','Faça a mesma operação nos dois lados.'),
 ('1. Subtraia 6 dos dois lados','2x = 12','2x + 6 - 6 = 18 - 6'),
 ('2. Divida os dois lados por 2','x = 6','2x / 2 = 12 / 2'),
 ('3. Confira a resposta','2 × 6 + 6 = 18','12 + 6 = 18. A igualdade está correta.')]),
 ('Da situação ao cálculo',[
 ('Um plano de internet','R$ 20 + R$ 5 por dia','A conta total foi de R$ 45. Quantos dias foram usados?'),
 ('Escolha a incógnita','20 + 5d = 45','d representa a quantidade de dias.'),
 ('Resolva a equação','5d = 25  →  d = 5','Subtraia 20. Depois divida por 5.'),
 ('Interprete o resultado','5 dias de uso','Confira: R$ 20 + 5 × R$ 5 = R$ 45.')])]
manifest=[]
for i,(title,slides) in enumerate(lessons,1):
 folder=out/f'aula-{i}';folder.mkdir(exist_ok=True)
 for j,(heading,equation,note) in enumerate(slides):
  im=Image.new('RGB',(1280,720),'#101b2a'); d=ImageDraw.Draw(im)
  for gx in range(0,1280,48):d.line((gx,0,gx,720),fill='#142231')
  for gy in range(0,720,48):d.line((0,gy,1280,gy),fill='#142231')
  d.rounded_rectangle((60,44,196,82),radius=18,fill='#087f71');d.text((79,53),'PORTAL EaD',font=font(18,True),fill='white')
  d.text((60,124),f'MATEMÁTICA PRÁTICA  /  AULA {i:02}',font=font(18,True),fill='#8ce1ce')
  d.text((60,190),heading,font=font(39,True),fill='#f4f7fc')
  box=d.textbbox((0,0),equation,font=font(65,True)); w=box[2]-box[0]
  d.text(((1280-w)/2,330),equation,font=font(65,True),fill='#8ce1ce')
  d.text((60,512),note,font=font(27),fill='#c7d4e4')
  d.text((60,645),'DEMONSTRAÇÃO • VÍDEO SEM NARRAÇÃO • USE PAUSAR PARA PRATICAR',font=font(15),fill='#8798ad')
  for dot in range(4):d.rounded_rectangle((1040+dot*42,652,1066+dot*42,658),radius=3,fill='#6cd5bc' if dot==j else '#314151')
  im.save(folder/f'{j}.png')
 (folder/'lista.txt').write_text(''.join(f"file '{j}.png'\nduration 10\n" for j in range(4))+"file '3.png'\n",encoding='utf-8')
 subprocess.run([imageio_ffmpeg.get_ffmpeg_exe(),'-y','-f','concat','-safe','0','-i',str(folder/'lista.txt'),'-vf','fps=24,format=yuv420p','-c:v','libx264','-preset','fast','-crf','23','-movflags','+faststart','-t','40',str(out/f'aula-{i}.mp4')],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 (out/f'aula-{i}.vtt').write_text('WEBVTT\n\n'+''.join(f'{j+1}\n00:00:{j*10:02}.000 --> 00:00:{(j+1)*10:02}.000\n{h}\n{e}. {n}\n\n' for j,(h,e,n) in enumerate(slides)),encoding='utf-8')
 Image.open(folder/'0.png').save(out/f'aula-{i}.jpg',quality=90)
 manifest.append({'title':title,'duration':'0:40','description':slides[0][2]})
(out/'lessons.json').write_text(json.dumps(manifest,ensure_ascii=False),encoding='utf-8')
c=canvas.Canvas(str(out/'caderno-de-pratica.pdf'),pagesize=(595.28,841.89));c.setTitle('Matemática prática - Caderno de exercícios')
for page in [1,2]:
 c.setFillColor(HexColor('#172448'));c.rect(0,735,596,107,fill=1,stroke=0)
 c.setFillColor(HexColor('#8ce1ce'));c.setFont('Helvetica-Bold',11);c.drawString(42,801,'PORTAL EaD / MATEMÁTICA PRÁTICA')
 c.setFillColorRGB(1,1,1);c.setFont('Helvetica-Bold',24);c.drawString(42,760,'Caderno de exercícios' if page==1 else 'Gabarito comentado')
 c.setFillColor(HexColor('#263650'));c.setFont('Helvetica',11)
 if page==1:
  lines=['Material demonstrativo - Equações do primeiro grau','Nome: _____________________________________  Data: ___/___/___','1. Resolva: x + 4 = 10. Explique seu raciocínio.','2. Resolva: 3x + 6 = 21. Confira sua resposta.','3. Um serviço cobra R$ 20 fixos e R$ 5 por dia.','   Se o total foi R$ 45, quantos dias foram usados?','4. Crie uma situação que possa ser representada por 2x + 8 = 24.']
  ys=[697,662,608,496,384,364,252]
  for text,y in zip(lines,ys):c.drawString(42,y,text)
  c.setStrokeColor(HexColor('#d7dfe7'))
  for y in [579,551,467,439,335,307,223,195]:c.line(42,y,553,y)
 else:
  blocks=[('1. x = 6','Subtraia 4 dos dois lados: x = 10 - 4. Confira: 6 + 4 = 10.'),('2. x = 5','Subtraia 6: 3x = 15. Divida por 3: x = 5. Confira: 3 x 5 + 6 = 21.'),('3. Foram usados 5 dias','20 + 5d = 45. Subtraia 20: 5d = 25. Divida por 5: d = 5.'),('4. Resposta pessoal; x deve valer 8','Exemplo: dois ingressos e uma taxa de R$ 8 custam R$ 24.')]
  for idx,(h,t) in enumerate(blocks):
   y=685-idx*115;c.setFont('Helvetica-Bold',14);c.drawString(42,y,h);c.setFont('Helvetica',10);c.drawString(42,y-28,t)
 c.setStrokeColor(HexColor('#d7dfe7'));c.line(42,63,553,63);c.setFont('Helvetica',9);c.drawString(42,43,'Portal EaD | Material autoral de demonstração');c.drawRightString(553,43,f'{page} / 2');c.showPage()
c.save()
print('Gerados: 3 vídeos MP4 de 40 segundos, capas, legendas e caderno de 2 páginas.')

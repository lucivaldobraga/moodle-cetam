/* Nice Avatar portrait editor. Only allowlisted configuration is saved. */
(() => {
 const init=()=>{
  const card=document.querySelector('[data-memoji-studio]');if(!card||card.dataset.niceEditor)return;
  if(!window.PortalNiceAvatar)return;
  card.dataset.niceEditor='1';
  const studio=JSON.parse(card.dataset.memojiStudio),nick=card.querySelector('[name=nickname]'),hidden=card.querySelector('[name=avatarconfig]');
  let cfg={...studio.defaults};try{const saved=JSON.parse(hidden.value||'{}');for(const key of Object.keys(cfg))if(studio.options[key]?.[saved[key]])cfg[key]=saved[key];}catch(_){}
  card.querySelector('[name=emote]').value='nice';let theme=window.PortalTheme?.get()||'light';try{theme=window.PortalTheme?.get()||localStorage.getItem('portal-lesson-theme')||'light';}catch(_){}
  const themeBtn=card.querySelector('[data-ld-theme]');const themeApply=()=>{document.body.dataset.lessonTheme=theme;themeBtn.textContent=theme==='light'?'Modo escuro':'Modo claro';};window.addEventListener('portal:theme',e=>{theme=e.detail.theme;themeApply();});themeApply();themeBtn.addEventListener('click',()=>{theme=theme==='light'?'dark':'light';window.PortalTheme?.set(theme);try{localStorage.setItem('portal-lesson-theme',theme);}catch(_){}themeApply();});
  const wrap=document.createElement('div');wrap.className='avatar-studio nice-portrait-studio';
  wrap.innerHTML='<aside class="avatar-stage"><div class="nice-portrait-canvas" role="img" aria-label="Prévia do seu retrato"><div data-avatar-preview></div></div><div class="nice-portrait-caption"><strong data-player-label></strong><span>Seu retrato na trilha</span></div></aside><section class="avatar-controls"><div class="avatar-mode-bar"><strong>Personalizar retrato</strong><button type="button" class="avatar-random">Aleatório</button></div><div class="avatar-category-bar" role="tablist" aria-label="Personalizar retrato"></div><div class="avatar-options" role="tabpanel"></div></section>';
  nick.closest('.fitem').after(wrap);
  const preview=wrap.querySelector('[data-avatar-preview]'),label=wrap.querySelector('[data-player-label]'),tabs=wrap.querySelector('[role=tablist]'),panel=wrap.querySelector('[role=tabpanel]');let active='face';
  const groups={face:{label:'Rosto',fields:{faceColor:'Pele',earSize:'Orelhas',noseStyle:'Nariz'}},hair:{label:'Cabelo',fields:{hairStyle:'Estilo',hairColor:'Cor do cabelo'}},expression:{label:'Expressão',fields:{eyeStyle:'Olhos',eyeBrowStyle:'Sobrancelhas',mouthStyle:'Boca'}},extras:{label:'Acessórios',fields:{glassesStyle:'Óculos',hatStyle:'Chapéu',hatColor:'Cor do chapéu'}},clothes:{label:'Roupa',fields:{shirtStyle:'Modelo',shirtColor:'Cor da roupa'}},background:{label:'Fundo',fields:{bgColor:'Cor do fundo'}}};
  const update=()=>{hidden.value=JSON.stringify(cfg);label.textContent=nick.value.trim()||'Seu apelido';window.PortalNiceAvatar.mount(preview,cfg);};
  const draw=()=>{
   panel.replaceChildren();panel.id='nice-options';panel.setAttribute('aria-labelledby','nice-tab-'+active);
   for(const [field,name] of Object.entries(groups[active].fields)){
    const group=document.createElement('section');group.className='avatar-option-group';const title=document.createElement('h3');title.textContent=name;group.append(title);const grid=document.createElement('div');grid.className='avatar-choice-grid';
    for(const [value,text] of Object.entries(studio.options[field])){
     const button=document.createElement('button');button.type='button';button.className='avatar-choice';button.setAttribute('aria-label',name+': '+text);button.setAttribute('aria-pressed',String(cfg[field]===value));
     if(value.startsWith('#')){button.classList.add('avatar-choice-color');const dot=document.createElement('span');dot.className='avatar-color-dot';dot.style.backgroundColor=value;button.append(dot);}
     else{const thumb=document.createElement('span');thumb.className='nice-choice-preview';thumb.setAttribute('aria-hidden','true');button.append(thumb);window.PortalNiceAvatar.mount(thumb,{...cfg,[field]:value});}
     const caption=document.createElement('small');caption.textContent=text;button.append(caption);button.addEventListener('click',()=>{cfg[field]=value;update();grid.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));});grid.append(button);
    }group.append(grid);panel.append(group);
   }
   tabs.querySelectorAll('button').forEach(b=>{const on=b.dataset.category===active;b.setAttribute('aria-selected',String(on));b.tabIndex=on?0:-1;});
  };
  for(const [key,group] of Object.entries(groups)){const b=document.createElement('button');b.type='button';b.id='nice-tab-'+key;b.dataset.category=key;b.textContent=group.label;b.setAttribute('role','tab');b.setAttribute('aria-controls','nice-options');b.addEventListener('click',()=>{active=key;draw();});b.addEventListener('keydown',e=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;e.preventDefault();const list=[...tabs.children],i=list.indexOf(b);const next=e.key==='Home'?list[0]:e.key==='End'?list.at(-1):list[(i+(e.key==='ArrowRight'?1:-1)+list.length)%list.length];next.click();next.focus();});tabs.append(b);}
  wrap.querySelector('.avatar-random').addEventListener('click',()=>{for(const key of Object.keys(cfg)){const values=Object.keys(studio.options[key]);cfg[key]=values[Math.floor(Math.random()*values.length)];}update();draw();});nick.addEventListener('input',update);update();draw();
 };
 document.addEventListener('portal-nice-avatar-ready',init);
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

/* Classroom controls. Notes are private server-side files; playback position is browser-local. */
(() => {
 const init=()=>{
  const shell=document.querySelector('.ld-shell');if(!shell)return;
  shell.querySelectorAll('.ld-content-page>p').forEach(p=>{if(/^(Proposta|Material|Conteúdo) gerad[oa] (com auxílio|por)/i.test(p.textContent.trim()))p.classList.add('ld-ai-origin');});
  const themeButton=shell.querySelector('[data-ld-theme]');
  let theme=window.PortalTheme?.get()||'light';try{theme=window.PortalTheme?.get()||(localStorage.getItem('portal-lesson-theme')==='dark'?'dark':'light');}catch(_){/* Optional browser preference. */}
  const syncEditor=editor=>{
   if(!editor?.initialized)return;
   const body=editor.getBody();if(!body)return;
   body.style.backgroundColor=getComputedStyle(document.body).getPropertyValue('--portal-surface')||(theme==='light'?'#ffffff':'#182438');body.style.color=getComputedStyle(document.body).getPropertyValue('--portal-ink')||(theme==='light'?'#24324a':'#edf2fa');
   if(!editor.portalPlaceholderStyle){editor.dom.addStyle('body[data-placeholder]::before{content:attr(data-placeholder);position:absolute;top:12px;left:12px;right:12px;opacity:.6;font:400 15px/1.7 system-ui,sans-serif;pointer-events:none}');editor.portalPlaceholderStyle=true;}
   if(!editor.getContent({format:'text'}).trim()&&!body.querySelector('img'))body.dataset.placeholder='Escreva suas anotações da aula…';else delete body.dataset.placeholder;
   body.style.fontFamily='Inter,system-ui,sans-serif';body.style.fontSize='16px';body.style.lineHeight='1.7';body.style.padding='12px';
  };
  const applyTheme=()=>{shell.dataset.theme=theme;document.body.dataset.lessonTheme=theme;if(themeButton){themeButton.textContent=theme==='light'?'Modo escuro':'Modo claro';themeButton.setAttribute('aria-label',theme==='light'?'Ativar modo escuro':'Ativar modo claro');}
   const textarea=shell.querySelector('.ld-notes-panel textarea');if(textarea)syncEditor(window.tinyMCE?.get(textarea.id));shell.querySelectorAll('.ld-native-iframe').forEach(frame=>frame.contentWindow?.postMessage({type:'portal-room-theme',theme},location.origin));};
  window.addEventListener('portal:theme',e=>{theme=e.detail.theme;applyTheme();});
  applyTheme();themeButton?.addEventListener('click',()=>{theme=theme==='light'?'dark':'light';window.PortalTheme?.set(theme);try{localStorage.setItem('portal-lesson-theme',theme);}catch(_){}applyTheme();});
  shell.querySelector('[data-share-lesson]')?.addEventListener('click',async event=>{const button=event.currentTarget;try{await navigator.clipboard.writeText(button.dataset.shareLesson);button.textContent='Link copiado';setTimeout(()=>button.textContent='Copiar link da aula',2500);}catch(_){button.textContent='Copie o endereço desta página';}});
  shell.querySelectorAll('.ld-native-iframe').forEach(frame=>frame.addEventListener('load',applyTheme));
  const tabsWrap=shell.querySelector('[data-ld-tabs]');
  if(tabsWrap){
   const tabBtns=[...tabsWrap.querySelectorAll('[data-ld-tab]')];
   const tabPanels=[...tabsWrap.querySelectorAll('[data-ld-tab-panel]')];
   const activateTab=name=>{
    const targetBtn=tabBtns.find(b=>b.dataset.ldTab===name&&!b.hidden);
    if(!targetBtn)return;
    tabBtns.forEach(b=>{const active=b===targetBtn;b.classList.toggle('is-active',active);b.setAttribute('aria-selected',String(active));b.tabIndex=active?0:-1;if(!b.id)b.id='ld-tab-'+b.dataset.ldTab;});
    tabPanels.forEach(p=>{p.hidden=p.dataset.ldTabPanel!==name;p.setAttribute('aria-labelledby','ld-tab-'+p.dataset.ldTabPanel);});
    if(name==='notes'){
     const ta=shell.querySelector('.ld-notes-panel textarea');
     if(ta){const ed=window.tinyMCE?.get(ta.id);if(ed){syncEditor(ed);try{ed.execCommand('mceAutoResize');}catch(_){}}}
    }
   };
   tabBtns.forEach(btn=>{btn.addEventListener('click',()=>activateTab(btn.dataset.ldTab));btn.addEventListener('keydown',e=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;e.preventDefault();const visible=tabBtns.filter(b=>!b.hidden);const i=visible.indexOf(btn);const target=e.key==='Home'?visible[0]:e.key==='End'?visible.at(-1):visible[(i+(e.key==='ArrowRight'?1:-1)+visible.length)%visible.length];activateTab(target.dataset.ldTab);target.focus();});});activateTab(tabsWrap.dataset.defaultTab);
   if(location.hash==='#notes')activateTab('notes');
   else if(location.hash==='#discussion')activateTab('discussion');
   else if(location.hash==='#ld-materials')activateTab('materials');
  }
  const materials=shell.querySelector('#ld-materials');const materialButton=shell.querySelector('[data-ld-materials]');
  materialButton?.addEventListener('click',()=>{materials.hidden=!materials.hidden;materialButton.setAttribute('aria-expanded',String(!materials.hidden));});
  const form=shell.querySelector('.ld-notes-panel form');const textarea=form?.querySelector('textarea');const status=shell.querySelector('[data-ld-save-status]');
  let dirty=false,saving=null,revision=0,debounce=null;
  const markDirty=()=>{dirty=true;revision++;shell.dataset.noteState='dirty';status.textContent='Não salvo';clearTimeout(debounce);debounce=setTimeout(()=>saveNotes().catch(()=>{}),2000);};
  const saveNotes=()=>{
   clearTimeout(debounce);if(saving)return saving;if(!form)return Promise.resolve();
   const editor=window.tinyMCE?.get(textarea.id);if(editor)editor.save();
   const version=revision;const data=new FormData(form);data.set('ajax','1');
   status.textContent='Salvando…';shell.dataset.noteState='saving';
   saving=(async()=>{try{
    const response=await fetch(form.getAttribute('action'),{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}});
    const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Não foi possível salvar.');
    dirty=revision!==version;shell.dataset.noteState=dirty?'dirty':'saved';status.textContent=dirty?'Não salvo':'Salvo às '+result.saved;
   }catch(error){dirty=true;shell.dataset.noteState='error';status.textContent=error.message||'Falha ao salvar. Tente novamente.';throw error;
   }finally{saving=null;if(dirty&&shell.dataset.noteState!=='error'){clearTimeout(debounce);debounce=setTimeout(()=>saveNotes().catch(()=>{}),1500);}}})();return saving;
  };
  form?.addEventListener('submit',event=>{event.preventDefault();saveNotes().catch(()=>{});});
  shell.querySelector('[data-note-save]')?.addEventListener('click',()=>saveNotes().catch(()=>{}));
  textarea?.addEventListener('input',markDirty);
  const bindEditor=editor=>{if(editor.id!==textarea?.id||editor.portalNotesBound)return;editor.portalNotesBound=true;
   const ready=()=>{syncEditor(editor);shell.querySelectorAll('.ld-note-toolbar button').forEach(button=>button.disabled=false);};
   editor.on('init',ready);editor.on('input change undo redo',()=>{markDirty();syncEditor(editor);});if(editor.initialized)ready();
  };
  shell.querySelectorAll('[data-note-command]').forEach(button=>button.addEventListener('click',()=>{const editor=window.tinyMCE?.get(textarea.id);if(editor){editor.focus();editor.execCommand(button.dataset.noteCommand);}}));
  shell.querySelector('[data-note-format]')?.addEventListener('change',event=>{const editor=window.tinyMCE?.get(textarea.id);if(editor){editor.focus();editor.execCommand('FormatBlock',false,event.target.value);}});
  shell.querySelector('[data-note-image]')?.addEventListener('click',()=>{const editor=window.tinyMCE?.get(textarea.id);const image=editor?.ui.registry.getAll().buttons.tiny_media_image;if(image){editor.focus();image.onAction();}});
  if(window.require&&textarea){window.require(['editor_tiny/loader'],loader=>loader.getTinyMCE().then(tiny=>{tiny.on('AddEditor',event=>bindEditor(event.editor));const editor=tiny.get(textarea.id);if(editor)bindEditor(editor);}).catch(()=>{}));}
  const exportButton=shell.querySelector('[data-note-export-toggle]');const exportMenu=shell.querySelector('#ld-note-export-menu');
  const closeExport=()=>{if(exportMenu?.matches(':popover-open'))exportMenu.hidePopover();exportMenu?.classList.remove('is-open');exportButton?.setAttribute('aria-expanded','false');};
  const placeExport=()=>{
   const rect=exportButton.getBoundingClientRect();const width=Math.min(220,innerWidth-24);
   exportMenu.style.width=width+'px';exportMenu.style.left=Math.max(12,Math.min(rect.left,innerWidth-width-12))+'px';exportMenu.style.top=(rect.bottom+8)+'px';
  };
  exportButton?.addEventListener('click',()=>{
   placeExport();
   if(typeof exportMenu.showPopover!=='function'){
    exportMenu.classList.toggle('is-open');exportButton.setAttribute('aria-expanded',String(exportMenu.classList.contains('is-open')));
   }
  });
  exportMenu?.addEventListener('toggle',event=>exportButton?.setAttribute('aria-expanded',String(event.newState==='open')));
  window.addEventListener('resize',closeExport);
  window.addEventListener('scroll',()=>{if(exportMenu?.matches(':popover-open')||exportMenu?.classList.contains('is-open'))placeExport();},{capture:true});
  document.addEventListener('click',event=>{if(!exportMenu?.contains(event.target)&&!exportButton?.contains(event.target))closeExport();});
  document.addEventListener('keydown',event=>{if(event.key==='Escape')closeExport();});
  shell.querySelectorAll('[data-note-export]').forEach(link=>link.addEventListener('click',async event=>{
   event.preventDefault();closeExport();link.setAttribute('aria-busy','true');try{await saveNotes();if(dirty)await saveNotes();window.location.assign(link.href);}catch(_){}finally{link.removeAttribute('aria-busy');}
  }));
  shell.querySelectorAll('.ld-lesson,.ld-pagination a,.ld-exit,.ld-edit-lesson').forEach(link=>link.addEventListener('click',async event=>{
   if(!dirty||event.ctrlKey||event.metaKey||event.shiftKey)return;event.preventDefault();try{await saveNotes();if(!dirty)window.location.assign(link.href);}catch(_){}
  }));
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
  const commentForm=shell.querySelector('.ld-comment-form');const comments=shell.querySelector('#ld-comments');
  let commentVersion=0,commentPending=false,lastComments=comments?.innerHTML||'',activeReplyId=null;
  const updateComments=html=>{if(comments&&html!==lastComments){comments.innerHTML=html;lastComments=html;activeReplyId=null;}};
  const wireRichToolbar=(scope,editor,onSubmit)=>{
   let range=null;
   const remember=()=>{const selection=window.getSelection();if(selection?.rangeCount&&editor.contains(selection.anchorNode)&&editor.contains(selection.focusNode))range=selection.getRangeAt(0).cloneRange();};
   const restore=()=>{editor.focus();if(range&&editor.contains(range.commonAncestorContainer)){const selection=window.getSelection();selection.removeAllRanges();selection.addRange(range);}};
   const syncEmpty=()=>{editor.classList.toggle('is-empty',!editor.textContent.trim()&&!editor.querySelector('li,blockquote,code'));remember();scope.querySelectorAll('[data-rich-cmd]').forEach(b=>{if(['bold','italic','underline'].includes(b.dataset.richCmd))b.setAttribute('aria-pressed',String(document.activeElement===editor&&document.queryCommandState(b.dataset.richCmd)));});};
   editor.addEventListener('input',syncEmpty);editor.addEventListener('keyup',syncEmpty);editor.addEventListener('mouseup',syncEmpty);
   editor.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key==='Enter'){e.preventDefault();onSubmit();}});
   editor.addEventListener('paste',event=>{event.preventDefault();const raw=event.clipboardData.getData('text/html');if(!raw){document.execCommand('insertText',false,event.clipboardData.getData('text/plain'));syncEmpty();return;}
    const doc=new DOMParser().parseFromString(raw,'text/html');const allowed=new Set(['P','DIV','BR','B','STRONG','I','EM','U','UL','OL','LI','BLOCKQUOTE','CODE','PRE','A']);
    const clean=(node,parent)=>{if(node.nodeType===Node.TEXT_NODE){parent.append(document.createTextNode(node.textContent));return;}if(node.nodeType!==Node.ELEMENT_NODE||['SCRIPT','STYLE','IFRAME','OBJECT','SVG','IMG'].includes(node.tagName))return;const target=allowed.has(node.tagName)?document.createElement(node.tagName):parent;
     if(node.tagName==='A'){try{const url=new URL(node.getAttribute('href'));if(['https:','http:','mailto:'].includes(url.protocol))target.setAttribute('href',url.href);}catch(_){}}
     [...node.childNodes].forEach(child=>clean(child,target));if(target!==parent)parent.append(target);};
    const output=document.createElement('div');[...doc.body.childNodes].forEach(n=>clean(n,output));document.execCommand('insertHTML',false,output.innerHTML);syncEmpty();
   });
   scope.querySelectorAll('[data-rich-cmd]').forEach(btn=>{
    btn.addEventListener('mousedown',e=>{remember();e.preventDefault();});
    btn.addEventListener('click',()=>{restore();const cmd=btn.dataset.richCmd;
     if(cmd==='blockquote'){document.execCommand('formatBlock',false,'blockquote');}
     else if(cmd==='code'){const text=window.getSelection()?.toString()||'código';const code=document.createElement('code');code.textContent=text;document.execCommand('insertHTML',false,code.outerHTML);}
     else if(cmd==='link'){const value=window.prompt('Informe o endereço do link (https://...):','https://');if(value){try{const url=new URL(value.trim());if(['https:','http:'].includes(url.protocol)){restore();document.execCommand('createLink',false,url.href);}}catch(_){}}}
     else if(cmd==='removeFormat'){document.execCommand('removeFormat',false,null);document.execCommand('formatBlock',false,'p');}
     else document.execCommand(cmd,false,null);syncEmpty();
    });
   });syncEmpty();return syncEmpty;
  };
  const richEditor=commentForm?.querySelector('[data-rich-editor]');
  const fallbackTextarea=commentForm?.querySelector('textarea[name=message]');
  const replyParent=commentForm?.querySelector('[data-reply-parent]');
  const replyBanner=commentForm?.querySelector('[data-reply-banner]');
  const clearReply=()=>{if(replyParent)replyParent.value='0';if(replyBanner)replyBanner.hidden=true;};
  if(richEditor&&fallbackTextarea){
   fallbackTextarea.hidden=true;fallbackTextarea.required=false;
   wireRichToolbar(commentForm,richEditor,()=>commentForm.requestSubmit());
  }
  commentForm?.querySelector('[data-reply-cancel]')?.addEventListener('click',clearReply);
  const closeInlineReply=()=>{
   comments?.querySelectorAll('.ld-inline-reply-form').forEach(el=>el.remove());
   activeReplyId=null;
  };
  const openInlineReply=(postId,authorName)=>{
   if(!comments||!commentForm)return;
   const slot=comments.querySelector('[data-reply-slot="'+postId+'"]');
   if(!slot)return;
   if(activeReplyId===postId){closeInlineReply();return;}
   closeInlineReply();
   activeReplyId=postId;
   const inlineForm=document.createElement('form');
   inlineForm.className='ld-inline-reply-form';
   inlineForm.method='post';
   inlineForm.action=commentForm.getAttribute('action');
   inlineForm.innerHTML=''
    +'<div class="ld-inline-reply-head"><span>Respondendo a <strong></strong></span><button type="button" class="ld-reply-cancel" data-inline-cancel>Cancelar</button></div>'
    +'<div class="ld-rich-toolbar ld-rich-toolbar--compact" role="toolbar" aria-label="Formatar resposta">'
    +'<button type="button" data-rich-cmd="bold" title="Negrito"><strong>B</strong></button>'
    +'<button type="button" data-rich-cmd="italic" title="Itálico"><em>I</em></button>'
    +'<button type="button" data-rich-cmd="underline" title="Sublinhar"><u>U</u></button>'
    +'<button type="button" data-rich-cmd="insertUnorderedList" title="Lista">• Lista</button>'
    +'<button type="button" data-rich-cmd="blockquote" title="Citação">“ ”</button>'
    +'<button type="button" data-rich-cmd="code" title="Código">&lt;/&gt;</button>'
    +'<button type="button" data-rich-cmd="link" title="Link">Link</button>'
    +'</div>'
    +'<div class="ld-rich-editor ld-rich-editor--compact is-empty" data-inline-editor contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="Escreva sua resposta…"></div>'
    +'<div class="ld-inline-reply-foot"><span class="ld-comment-status" role="status" aria-live="polite"></span>'
    +'<div class="ld-inline-reply-btns"><button type="button" class="ld-button ld-inline-btn" data-inline-cancel>Cancelar</button>'
    +'<button type="submit" class="ld-button ld-primary ld-inline-btn">Responder</button></div></div>';
   inlineForm.querySelector('.ld-inline-reply-head strong').textContent=authorName||'comentário';
   slot.appendChild(inlineForm);
   const inlineEditor=inlineForm.querySelector('[data-inline-editor]');
   const inlineFeedback=inlineForm.querySelector('[role=status]');
   wireRichToolbar(inlineForm,inlineEditor,()=>inlineForm.requestSubmit());
   inlineForm.querySelectorAll('[data-inline-cancel]').forEach(b=>b.addEventListener('click',closeInlineReply));
   inlineForm.addEventListener('submit',async e=>{
    e.preventDefault();if(commentPending)return;
    if(!inlineEditor.textContent.trim()){inlineFeedback.textContent='Escreva uma resposta antes de enviar.';inlineEditor.focus();return;}
    commentPending=true;commentVersion++;
    const submitBtn=inlineForm.querySelector('button[type=submit]');
    submitBtn.disabled=true;inlineFeedback.textContent='Enviando…';
    const data=new URLSearchParams({
     sesskey:comments.dataset.sesskey||'',
     action:'comment',
     parentid:String(postId),
     message:inlineEditor.innerHTML.trim(),
     ajax:'1'
    });
    try{
     const r=await fetch(commentForm.getAttribute('action'),{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}});
     const result=await r.json();if(!r.ok||!result.success)throw new Error();
     updateComments(result.html);
    }catch(_){inlineFeedback.textContent='Não foi possível enviar. Tente novamente.';submitBtn.disabled=false;}
    finally{commentPending=false;}
   });
   inlineEditor.focus();
  };
  comments?.addEventListener('click',async event=>{
   const toggleBtn=event.target.closest('[data-toggle-replies]');
   if(toggleBtn){
    const pid=toggleBtn.dataset.toggleReplies;
    const count=Number(toggleBtn.dataset.repliesCount||0);
    const box=comments.querySelector('[data-replies-for="'+pid+'"]');
    if(box){
     const expanded=toggleBtn.getAttribute('aria-expanded')==='true';
     box.hidden=expanded;
     toggleBtn.setAttribute('aria-expanded',String(!expanded));
     toggleBtn.classList.toggle('is-collapsed',expanded);
     const lbl=count===1?'1 resposta':count+' respostas';
     const span=toggleBtn.querySelector('span');
     if(span)span.textContent=(expanded?'Ver ':'Ocultar ')+lbl;
    }
    return;
   }
   const replyBtn=event.target.closest('[data-comment-reply]');
   if(replyBtn&&commentForm){
    openInlineReply(replyBtn.dataset.commentReply,replyBtn.dataset.replyAuthor||'comentário');
    return;
   }
   const likeBtn=event.target.closest('[data-comment-like]');
   if(likeBtn&&comments.dataset.likeUrl){
    if(likeBtn.disabled)return;
    likeBtn.disabled=true;
    const data=new URLSearchParams({sesskey:comments.dataset.sesskey||'',action:'like',postid:likeBtn.dataset.commentLike,ajax:'1'});
    try{
     const r=await fetch(comments.dataset.likeUrl,{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}});
     const result=await r.json();
     if(r.ok&&result.success&&result.html)updateComments(result.html);
    }catch(_){}finally{likeBtn.disabled=false;}
   }
  });
  commentForm?.addEventListener('submit',async event=>{
   event.preventDefault();if(commentPending)return;
   const feedback=commentForm.querySelector('[role=status]');
   if(richEditor&&fallbackTextarea){
    const plain=richEditor.textContent.trim();
    if(!plain){feedback.textContent='Escreva uma mensagem antes de enviar.';richEditor.focus();return;}
    fallbackTextarea.value=richEditor.innerHTML.trim();
   }
   commentPending=true;commentVersion++;
   const button=commentForm.querySelector('button[type=submit]');
   const sentHtml=fallbackTextarea?.value||'';
   const data=new FormData(commentForm);data.set('ajax','1');button.disabled=true;feedback.textContent='Enviando…';
   try{
    const response=await fetch(commentForm.getAttribute('action'),{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}});
    const result=await response.json();if(!response.ok||!result.success)throw new Error();
    updateComments(result.html);
    if(richEditor&&richEditor.innerHTML.trim()===sentHtml){richEditor.innerHTML='';richEditor.classList.add('is-empty');}
    if(fallbackTextarea)fallbackTextarea.value='';
    clearReply();
    feedback.textContent='Comentário publicado';
   }catch(_){feedback.textContent='Não foi possível enviar. Tente novamente.';}finally{button.disabled=false;commentPending=false;}
  });
  if(comments){const refresh=async()=>{if(document.hidden||commentPending||activeReplyId)return;const version=commentVersion;try{const response=await fetch(comments.dataset.commentsUrl,{credentials:'same-origin',headers:{'Accept':'application/json'}});if(!response.ok)return;const result=await response.json();if(version===commentVersion&&!commentPending&&!activeReplyId)updateComments(result.html);}catch(_){/* Keep existing comments on a transient connection error. */}};
   const poll=window.setInterval(refresh,8000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});window.addEventListener('pagehide',()=>clearInterval(poll));
  }
  const video=shell.querySelector('video');const key=shell.dataset.resumeKey;
  if(video&&key){let restored=false,lastSaved=0;const restore=()=>{if(restored||!Number.isFinite(video.duration)||video.duration<=0)return;restored=true;try{const value=Number(localStorage.getItem(key));if(value>0&&value<video.duration-2)video.currentTime=value;}catch(_){}};
   const save=()=>{try{if(Number.isFinite(video.currentTime))localStorage.setItem(key,String(video.ended?0:video.currentTime));}catch(_){}};
   video.addEventListener('loadedmetadata',restore);video.addEventListener('timeupdate',()=>{if(Date.now()-lastSaved>3000){save();lastSaved=Date.now();}});video.addEventListener('pause',save);video.addEventListener('ended',save);window.addEventListener('pagehide',save);restore();
  }
  if(window.matchMedia('(max-width:1199px)').matches){const notes=shell.querySelector('.ld-notes-details');if(notes)notes.open=false;}
  shell.querySelector('.ld-content-link')?.addEventListener('click',()=>{const panel=shell.querySelector('#ld-course-content');setTimeout(()=>panel?.focus({preventScroll:true}),0);});
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();

/* Study focus dialog: hidden time never counts as active study. */
(() => {
 const init=()=>{
  const shell=document.querySelector('.ld-shell[data-use-url]');if(!shell||shell.dataset.useReady)return;shell.dataset.useReady='1';
  const session=Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
  const INACTIVITY_MS=180000;
  let last=Date.now(),paused=false,pauseReason='',pausedAt=0,focusRequested=false,previousFocus=null,tick=null;
  const dialog=document.createElement('dialog');dialog.className='ld-focus-dialog';dialog.setAttribute('aria-labelledby','ld-focus-title');dialog.setAttribute('aria-describedby','ld-focus-description');
  dialog.innerHTML='<div class="ld-focus-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M9 8v8m6-8v8"/></svg></div><h2 id="ld-focus-title">Aula pausada</h2><p id="ld-focus-description"></p><div class="ld-focus-time" aria-live="off"></div><div class="ld-focus-dialog-actions"><button type="button" class="ld-button ld-primary" data-focus-resume autofocus>Retomar aula</button><button type="button" class="ld-button" data-focus-fullscreen hidden>Retomar em tela cheia</button></div>';
  shell.append(dialog);const description=dialog.querySelector('#ld-focus-description'),clock=dialog.querySelector('.ld-focus-time'),resume=dialog.querySelector('[data-focus-resume]'),full=dialog.querySelector('[data-focus-fullscreen]'),fsBtn=shell.querySelector('[data-study-fullscreen]');
  const state=()=>document.hidden?'hidden':paused?'idle':'active';
  const ping=(value=state())=>{fetch(shell.dataset.useUrl,{method:'POST',body:new URLSearchParams({session,state:value}),credentials:'same-origin',keepalive:true}).catch(()=>{});};
  const render=()=>{const seconds=Math.max(0,Math.floor((Date.now()-pausedAt)/1000));clock.textContent='Tempo pausado · '+String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');description.textContent=pauseReason==='tab'?'Você mudou de aba. Retome para continuar seu tempo de estudo.':pauseReason==='fullscreen'?'Você saiu da tela cheia. Escolha como deseja continuar.':'Não identificamos atividade por 3 minutos. Deseja continuar a aula?';full.hidden=!focusRequested||!!document.fullscreenElement;};
  const show=()=>{if(document.hidden||!paused)return;render();if(!dialog.open){previousFocus=document.activeElement;if(typeof dialog.showModal==='function')dialog.showModal();else{dialog.setAttribute('open','');dialog.setAttribute('aria-modal','true');dialog.classList.add('is-fallback');}resume.focus({preventScroll:true});}};
  const pause=(reason='idle')=>{if(!paused){paused=true;pausedAt=Date.now();shell.querySelectorAll('video').forEach(v=>v.pause());}pauseReason=reason;show();ping();};
  const resumeStudy=()=>{paused=false;pauseReason='';last=Date.now();if(typeof dialog.close==='function')dialog.close();else dialog.removeAttribute('open');dialog.classList.remove('is-fallback');if(previousFocus?.isConnected)previousFocus.focus({preventScroll:true});ping('active');};
  const syncFs=()=>{const active=!!document.fullscreenElement;if(fsBtn){fsBtn.setAttribute('aria-pressed',String(active));fsBtn.classList.toggle('is-focus-active',active);fsBtn.textContent=active?'Sair do foco':'Modo foco';}if(!active&&focusRequested&&!document.hidden)pause('fullscreen');};
  resume.addEventListener('click',resumeStudy);dialog.addEventListener('cancel',e=>{e.preventDefault();resumeStudy();});
  dialog.addEventListener('keydown',e=>{if(e.key!=='Tab'||!dialog.classList.contains('is-fallback'))return;const buttons=[resume,...(full.hidden?[]:[full])];if(e.shiftKey&&document.activeElement===buttons[0]){e.preventDefault();buttons.at(-1).focus();}else if(!e.shiftKey&&document.activeElement===buttons.at(-1)){e.preventDefault();buttons[0].focus();}});
  full.addEventListener('click',async()=>{try{await document.documentElement.requestFullscreen();focusRequested=true;resumeStudy();syncFs();}catch(_){description.textContent='A tela cheia não está disponível. Use Retomar aula para continuar.';resume.focus();}});
  const interaction=()=>{last=Date.now();};['pointerdown','keydown','touchstart','scroll'].forEach(type=>document.addEventListener(type,interaction,{passive:true}));
  window.addEventListener('message',event=>{if(event.origin===location.origin&&event.data?.type==='portal-lesson-activity'&&[...shell.querySelectorAll('iframe')].some(f=>f.contentWindow===event.source))interaction();});
  document.addEventListener('visibilitychange',()=>{if(document.hidden)pause('tab');else if(paused)show();ping();});document.addEventListener('fullscreenchange',syncFs);
  const check=()=>{const playing=[...shell.querySelectorAll('video')].some(v=>!v.paused&&!v.ended);const embeddedMedia=!!shell.querySelector('.ld-embed-video,.ld-live-iframe');if(!document.hidden&&!playing&&!embeddedMedia&&!paused&&Date.now()-last>=INACTIVITY_MS)pause('idle');if(paused&&!document.hidden)render();};
  const start=()=>{if(tick!==null)clearInterval(tick);tick=setInterval(()=>{check();ping();},15000);};
  window.addEventListener('pagehide',()=>{clearInterval(tick);tick=null;ping('leave');});window.addEventListener('pageshow',e=>{if(e.persisted){last=Date.now();start();if(paused)show();ping();}});
  fsBtn?.addEventListener('click',async()=>{try{if(document.fullscreenElement){focusRequested=false;await document.exitFullscreen();}else{await document.documentElement.requestFullscreen();focusRequested=true;}}catch(_){focusRequested=false;}syncFs();});
  start();syncFs();ping();
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

// Accept size updates only from the matching same-origin native video frame.
window.addEventListener('message',event=>{
 if(event.origin!==location.origin||event.data?.type!=='portal-video-height')return;
 document.querySelectorAll('.ld-native-iframe:not(.ld-pdf-iframe)').forEach(frame=>{
  const height=Number(event.data.height);
  if(frame.contentWindow===event.source&&Number.isFinite(height)&&height>=180&&height<=5000){frame.classList.add('ld-video-activity-frame');frame.closest('.ld-player')?.classList.add('ld-video-activity');frame.style.height=Math.ceil(height)+'px';}
 });
});

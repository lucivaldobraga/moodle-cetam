/* Native Moodle activities retain their own controllers and permissions. */
(() => {
 const apply=theme=>{const dark=theme!=='light';document.body.dataset.roomTheme=dark?'dark':'light';document.documentElement.setAttribute('data-bs-theme',dark?'dark':'light');};
 const init=()=>{if(location.pathname.startsWith('/mod/quiz/'))document.querySelectorAll('a.btn,button,input[type=submit]').forEach(control=>{if((control.value||control.textContent).trim()==='Voltar'){if(control.tagName==='INPUT')control.value='Sair';else control.textContent='Sair';control.setAttribute('aria-label','Sair');}});let theme=window.PortalTheme?.get()||'light';try{theme=window.PortalTheme?.get()||localStorage.getItem('portal-lesson-theme')||'light';}catch(_){}apply(theme);
  window.addEventListener('message',event=>{if(event.source===parent&&event.origin===location.origin&&event.data?.type==='portal-room-theme'){apply(event.data.theme);}});
  document.querySelectorAll('a[href]').forEach(link=>{try{const url=new URL(link.href);if(url.origin===location.origin&&/^\/mod\//.test(url.pathname)){url.searchParams.set('portalframe','1');link.href=url.href;}}catch(_){}});
  document.querySelectorAll('form').forEach(form=>{if(!form.querySelector('[name=portalframe]')){const input=document.createElement('input');input.type='hidden';input.name='portalframe';input.value='1';form.append(input);}});
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();

(() => {const init=()=>{let last=0;const report=()=>{if(Date.now()-last<10000||document.hidden)return;last=Date.now();parent.postMessage({type:'portal-lesson-activity'},location.origin);};['pointerdown','keydown','touchstart','scroll'].forEach(t=>document.addEventListener(t,report,{passive:true}));};if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();

// Fit only video activities; quizzes and documents retain their own scrolling.
(() => {const init=()=>{if(!document.querySelector('[data-cetam-video]'))return;
 const main=document.querySelector('#region-main');if(!main)return;
 const report=()=>{if(document.fullscreenElement)return;const video=document.querySelector('[data-cetam-video]');const bottom=Math.max(main.getBoundingClientRect().bottom,video?.getBoundingClientRect().bottom||0)+window.scrollY;parent.postMessage({type:'portal-video-height',height:Math.ceil(bottom)+24},location.origin);};
 const observer=new ResizeObserver(report);observer.observe(main);observer.observe(document.querySelector('[data-cetam-video]'));report();window.addEventListener('load',report);window.addEventListener('resize',report);window.addEventListener('message',event=>{if(event.source===parent&&event.origin===location.origin&&event.data?.type==='portal-room-theme')requestAnimationFrame(report);});
};if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();

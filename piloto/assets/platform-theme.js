/* Shared theme, before first paint. No user content or credentials. */
(()=>{const root=document.documentElement;root.classList.add('portal-ui');let theme;
try{theme=localStorage.getItem('portal-theme')||localStorage.getItem('portal-lesson-theme');}catch(_){}
if(!['light','dark'].includes(theme))theme=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';
const apply=(value,persist=false)=>{theme=value==='dark'?'dark':'light';root.dataset.portalTheme=theme;root.setAttribute('data-bs-theme',theme);
if(document.body){document.body.dataset.lessonTheme=theme;document.body.dataset.roomTheme=theme;}
if(persist)try{localStorage.setItem('portal-theme',theme);localStorage.setItem('portal-lesson-theme',theme);}catch(_){}
window.dispatchEvent(new CustomEvent('portal:theme',{detail:{theme}}));};
window.PortalTheme={get:()=>theme,set:(value)=>apply(value,true)};apply(theme);
document.addEventListener('DOMContentLoaded',()=>apply(theme),{once:true});
window.addEventListener('storage',e=>{if(e.key==='portal-theme'&&e.newValue)apply(e.newValue);});
window.addEventListener('message',e=>{if(e.source===parent&&e.origin===location.origin&&e.data?.type==='portal-room-theme')apply(e.data.theme);});
})();

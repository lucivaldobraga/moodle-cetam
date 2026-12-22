(() => {
 const init=()=>document.querySelectorAll('[data-cetam-banners]').forEach(carousel=>{
  if(carousel.dataset.cetamBannersReady==='1')return;
  carousel.dataset.cetamBannersReady='1';
  const slides=[...carousel.querySelectorAll('.cetam-banner-slide')];
  if(!slides.length)return;
  let index=0,timer=null,userPaused=false;
  const interval=5000;
  const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
  const track=document.createElement('div');track.className='cetam-banner-indicators';track.setAttribute('role','group');track.setAttribute('aria-label','Escolher destaque');
  const stop=()=>{if(timer!==null){window.clearTimeout(timer);timer=null;}};
  const schedule=()=>{stop();if(slides.length>1&&!userPaused&&!motion.matches&&!document.hidden&&!carousel.matches(':hover')&&!carousel.contains(document.activeElement)){timer=window.setTimeout(()=>{show(index+1);schedule();},interval);}};
  const show=next=>{index=(next+slides.length)%slides.length;slides.forEach((s,i)=>{const active=i===index;s.hidden=!active;s.classList.toggle('is-active',active);s.setAttribute('aria-hidden',String(!active));s.querySelectorAll('a').forEach(a=>a.tabIndex=active?0:-1);});dots.forEach((d,i)=>{d.classList.toggle('is-active',i===index);d.setAttribute('aria-pressed',String(i===index));});};
  const dots=slides.map((s,i)=>{const d=document.createElement('button');d.type='button';d.className='cetam-banner-indicator';d.setAttribute('aria-label',s.querySelector('h3')?.textContent||s.querySelector('img')?.alt||'Comunicado '+(i+1));d.addEventListener('click',()=>{show(i);schedule();});d.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();show(index+(e.key==='ArrowRight'?1:-1));dots[index].focus();}});track.append(d);return d;});
  if(slides.length>1){
   const toggle=document.createElement('button');toggle.type='button';toggle.className='cetam-banner-indicator cetam-banner-toggle';
   const update=()=>{toggle.setAttribute('aria-label',userPaused?'Retomar rotação':'Pausar rotação');toggle.setAttribute('aria-pressed',String(userPaused));toggle.innerHTML='<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+(userPaused?'<polygon points="6 3 20 12 6 21 6 3"/>':'<rect x="14" y="4" width="4" height="16" rx="1"/><rect x="6" y="4" width="4" height="16" rx="1"/>')+'</svg>';};
   toggle.addEventListener('click',()=>{userPaused=!userPaused;update();schedule();});update();track.append(toggle);carousel.append(track);
   carousel.addEventListener('mouseenter',stop);carousel.addEventListener('mouseleave',schedule);
   carousel.addEventListener('focusin',stop);carousel.addEventListener('focusout',()=>window.setTimeout(schedule,0));
   document.addEventListener('visibilitychange',schedule);motion.addEventListener('change',schedule);
   window.addEventListener('pagehide',stop);window.addEventListener('pageshow',schedule);
  }
  show(0);schedule();
 });
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

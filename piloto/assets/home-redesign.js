const menu=document.querySelector('.home-menu-toggle');const nav=document.querySelector('#home-navigation');
function closeMenu(){menu?.setAttribute('aria-expanded','false');menu?.setAttribute('aria-label','Abrir menu');nav?.classList.remove('is-open');}
menu?.addEventListener('click',()=>{const open=menu.getAttribute('aria-expanded')!=='true';menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Fechar menu':'Abrir menu');nav.classList.toggle('is-open',open);});
for(const link of nav?.querySelectorAll('a')??[])link.addEventListener('click',closeMenu);
document.addEventListener('keydown',event=>{if(event.key==='Escape'){const wasOpen=menu?.getAttribute('aria-expanded')==='true';closeMenu();if(wasOpen)menu.focus();}});
const hero=document.querySelector('#hero-search');const search=document.querySelector('#catalogue-search');
function sync(from,to){if(!from||!to)return;to.value=from.value;to.dispatchEvent(new Event('input',{bubbles:true}));}
hero?.addEventListener('input',()=>sync(hero,search));search?.addEventListener('input',()=>{if(hero)hero.value=search.value;});
document.querySelector('#hero-search-form')?.addEventListener('submit',event=>{event.preventDefault();sync(hero,search);document.querySelector('#cursos')?.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});});
const faqs=[...document.querySelectorAll('.home-help details')];for(const item of faqs)item.addEventListener('toggle',()=>{if(item.open)for(const other of faqs)if(other!==item)other.open=false;});

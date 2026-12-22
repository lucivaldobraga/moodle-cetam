const search=document.querySelector('#catalogue-search');
const buttons=[...document.querySelectorAll('[data-category-filter]')];
const cards=[...document.querySelectorAll('.home-card[data-category-id]')];
const groups=[...document.querySelectorAll('[data-course-group]')];
const normal=value=>value.normalize('NFD').replace(/\p{Diacritic}/gu,'').toLocaleLowerCase('pt-BR');
let category='';
function filter(){const term=normal(search.value.trim());let count=0;for(const card of cards){card.hidden=!!((category && card.dataset.categoryId!==category)||!normal(card.dataset.title + " " + card.dataset.categoryName).includes(term));if(!card.hidden)count++;}for(const group of groups){group.hidden=![...group.querySelectorAll('.home-card')].some(card=>!card.hidden);}for(const button of buttons)button.setAttribute('aria-pressed',String(button.dataset.categoryFilter===category));const status=document.querySelector('#catalogue-status');if(status)status.textContent=count===1?'1 curso disponível':count+' cursos disponíveis';const empty=document.querySelector('#catalogue-empty');if(empty)empty.hidden=count>0;}
search?.addEventListener('input',filter);
for(const button of buttons)button.addEventListener('click',()=>{category=button.dataset.categoryFilter;filter();});
for(const link of document.querySelectorAll('[data-category-link]'))link.addEventListener('click',()=>{category=link.dataset.categoryLink;search.value='';filter();});

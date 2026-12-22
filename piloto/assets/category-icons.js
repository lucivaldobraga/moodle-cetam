(() => {
 const init=()=>{
  const source=document.querySelector('#portal-category-icons-data');const name=document.querySelector('#id_name');
  if(!source||!name||document.querySelector('#portal-category-icon-selector'))return;
  const data=JSON.parse(source.textContent);const row=name.closest('.fitem');if(!row)return;
  const field=document.createElement('fieldset');field.id='portal-category-icon-selector';field.className='portal-category-icon-selector';
  const legend=document.createElement('legend');legend.textContent='Ícone da categoria';field.append(legend);
  const help=document.createElement('p');help.textContent='Aparece na página inicial. Automático sugere um ícone pelo nome da categoria.';help.id='portal-category-icon-help';field.append(help);field.setAttribute('aria-describedby',help.id);
  const grid=document.createElement('div');grid.className='portal-category-icon-options';
  for(const option of data.options){
   const label=document.createElement('label');label.className='portal-category-icon-option';
   const input=document.createElement('input');input.type='radio';input.name='portalcategoryicon';input.value=option.value;input.checked=option.value===data.selected;
   const icon=document.createElement('span');icon.className='portal-category-icon-preview';icon.innerHTML=option.svg;icon.setAttribute('aria-hidden','true');
   if(option.value==='auto')icon.dataset.automatic='1';
   const text=document.createElement('span');text.textContent=option.label;label.append(input,icon,text);grid.append(label);
  }
  field.append(grid);row.after(field);
  const refresh=()=>{let key='book';for(const [icon,pattern] of Object.entries(data.rules)){if(new RegExp(pattern,'iu').test(name.value)){key=icon;break;}}const option=data.options.find(option=>option.value===key);if(option)field.querySelector('[data-automatic]').innerHTML=option.svg;};
  name.addEventListener('input',refresh);refresh();
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

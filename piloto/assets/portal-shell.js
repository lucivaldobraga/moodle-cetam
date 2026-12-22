(() => {
 if(document.body.classList.contains('cetam-signup-page')){
  const header=document.createElement('header');header.className='portal-access-header';
  const inner=document.createElement('div');inner.className='portal-access-nav';
  const brand=document.createElement('a');brand.href='/home';brand.className='portal-access-brand';
  const logo=document.createElement('img');logo.src='/portal-assets/portal-ead-logo.png';logo.alt='Portal EaD';logo.width=160;logo.height=40;brand.append(logo);
  const nav=document.createElement('nav');nav.setAttribute('aria-label','Navegação do portal');
  for(const [label,href] of [['Cursos','/home#cursos'],['Suporte','/local/suporte.php']]){const link=document.createElement('a');link.href=href;link.textContent=label;nav.append(link);}
  inner.append(brand,nav);header.append(inner);document.body.prepend(header);

 }
 const contextNode=document.getElementById('portal-shell-context');
 const context=contextNode?JSON.parse(contextNode.textContent):{areas:{},active:''};
 if(document.body.id==='page-login-index'){
  const container=document.querySelector('.login-container');
  const form=document.querySelector('.loginform');
  if(form && !form.querySelector('.portal-login-links')){
   const heading=form.querySelector('h1');
   const subtitle=document.createElement('p');subtitle.className='portal-login-subtitle';subtitle.textContent='Entre para continuar seus estudos.';heading?.after(subtitle);
   const signup=form.querySelector('.cetam-login-register-btn');
   const forgot=form.querySelector('.cetam-login-action[href*="forgot_password"]');
   const support=form.querySelector('.cetam-login-action[href*="suporte"]');
   const links=document.createElement('div');links.className='portal-login-links';
   if(signup){const p=document.createElement('p');p.className='portal-login-signup';p.append('Ainda não tem conta? ');signup.className='portal-login-signup-link';signup.textContent='Criar conta';p.append(signup);links.append(p);}
   const help=document.createElement('nav');help.className='portal-login-help';help.setAttribute('aria-label','Ajuda para acessar');
   for(const [link,label] of [[forgot,'Esqueci minha senha'],[support,'Preciso de ajuda']]){if(link){link.className='portal-login-help-link';link.textContent=label;help.append(link);}}
   links.append(help);const provider=form.querySelector('.login-identityproviders');(provider||form.querySelector('.login-form')).after(links);
  }
  if(form){
   const logo=form.querySelector('#loginlogo');
   if(logo){const tagline=document.createElement('p');tagline.className='portal-login-tagline';tagline.textContent='Acesse sua conta';logo.after(tagline);}
   const forgot=form.querySelector('.portal-login-help a[href*="forgot_password"]');const submit=form.querySelector('.login-form-submit');
   if(forgot&&submit){const row=document.createElement('div');row.className='portal-forgot-row';forgot.textContent='Esqueceu a senha?';row.append(forgot);submit.before(row);}
   const signup=form.querySelector('.portal-login-signup');if(signup){form.querySelector('.login-form')?.after(signup);}
   const side=document.querySelector('.login-layout-left-content');
   if(side){
    const brand=document.createElement('a');brand.href='/home';brand.className='portal-login-side-brand';
    const image=document.createElement('img');image.src='/portal-assets/portal-ead-logo.png';image.alt='Portal EaD — início';brand.append(image);side.prepend(brand);
    const story=side.querySelector('.cetam-login-story');
    if(story){const title=story.querySelector('h2');if(title)title.textContent='Aprenda no seu ritmo.';const description=story.querySelector('p:not(.cetam-login-kicker)');if(description)description.textContent='Conhecimento para transformar o seu amanhã.';
     const features=document.createElement('div');features.className='portal-login-features';for(const label of ['Aulas online','Materiais de estudo','Certificados']){const span=document.createElement('span');span.textContent=label;features.append(span);}story.append(features);}
   }
  }
  if(form){const footer=document.createElement('div');footer.className='portal-login-footer';const help=form.querySelector('.portal-login-links');const cookies=form.querySelector('.login-cookiesnotice');if(help)footer.append(help);if(cookies)footer.append(cookies);form.append(footer);}
  if(container && !document.getElementById('portal-team-access')){
   const details=document.createElement('details');details.id='portal-team-access';details.className='portal-team-access';
   const summary=document.createElement('summary');summary.textContent='Acesso da equipe';details.append(summary);
   const nav=document.createElement('nav');nav.setAttribute('aria-label','Áreas da equipe');
   for(const [key,label] of Object.entries({suporte:'Suporte',financeiro:'Financeiro',pedagogico:'Pedagógico',administrativo:'Administrativo',secretaria:'Secretaria'})){const a=document.createElement('a');a.href='/acesso/'+key;a.textContent=label;nav.append(a);}details.append(nav);container.append(details);
  }
 }
 if(context.active){document.body.dataset.portalSector=context.active;}
})();

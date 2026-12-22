import React,{useState,useEffect} from 'react';
import {createRoot} from 'react-dom/client';
import {motion} from 'motion/react';
import {IconWrapper,useIconVariants,useAnimateIconContext} from '@animate-ui/react/icons';
import {AnimateUIProvider} from '@animate-ui/react/provider';
import paths from './icons.json';
const roots=new Map();
function Glyph({size=20,glyph,...props}){
 const {controls}=useAnimateIconContext();
 const target=glyph==='bell'?{rotate:[0,-14,12,-7,0],transition:{duration:.55}}:glyph==='sun'?{rotate:60,transition:{duration:.4}}:{scale:[1,1.12,1],transition:{duration:.35}};
 const variants=useIconVariants({default:{svg:{initial:{rotate:0,scale:1,y:0},animate:target}}});
 return <motion.svg {...props} width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" initial="initial" animate={controls} variants={variants.svg} aria-hidden="true"><g data-portal-glyph dangerouslySetInnerHTML={{__html:paths[glyph]||paths['book-open']}}/></motion.svg>;
}
function ActionIcon({control,glyph}){
 const [active,setActive]=useState(false);const [reduced,setReduced]=useState(document.documentElement.hasAttribute('data-cetam-motion'));
 useEffect(()=>{const on=()=>setActive(true),off=()=>setActive(false);const enter=()=>{if(matchMedia('(hover:hover)').matches)on();};
 control.addEventListener('pointerenter',enter);control.addEventListener('pointerleave',off);control.addEventListener('focus',on);control.addEventListener('blur',off);control.addEventListener('pointerdown',on);control.addEventListener('pointerup',off);
 const observer=new MutationObserver(()=>setReduced(document.documentElement.hasAttribute('data-cetam-motion')));observer.observe(document.documentElement,{attributes:true,attributeFilter:['data-cetam-motion']});
 return ()=>{observer.disconnect();for(const [type,fn]of [['pointerenter',enter],['pointerleave',off],['focus',on],['blur',off],['pointerdown',on],['pointerup',off]])control.removeEventListener(type,fn);};},[control]);
 return <AnimateUIProvider reducedMotion={reduced?'always':'user'} tempo={.85}><IconWrapper icon={Glyph} glyph={glyph} size={20} animate={active}/></AnimateUIProvider>;
}
function mount(control,glyph,replace){if(!control||control.querySelector('.portal-motion-icon'))return;if(replace){const old=control.querySelector(replace);if(old)old.hidden=true;}
 const host=document.createElement('span');host.className='portal-motion-icon';host.setAttribute('aria-hidden','true');control.prepend(host);const root=createRoot(host);roots.set(host,root);root.render(<ActionIcon control={control} glyph={glyph}/>);}
function init(){
 const header=document.querySelector('#page-header');if(header){const nodes=document.createTreeWalker(header,NodeFilter.SHOW_TEXT);let node;while(node=nodes.nextNode()){if(node.textContent.includes('Bem-vindo')&&/\u{1F44B}/u.test(node.textContent))node.textContent=node.textContent.replace(/\s*\u{1F44B}\uFE0F?/gu,'');}}

 const roomTheme=document.querySelector('[data-ld-theme]');
 if(!document.body.classList.contains('portal-classroom-frame')&&!roomTheme&&!document.querySelector('.portal-theme-toggle')){
  const target=document.querySelector('nav.navbar .usermenu')||document.querySelector('.login-container')||document.querySelector('.portal-access-nav');
  if(target){const button=document.createElement('button');button.type='button';button.className='portal-theme-toggle';button.setAttribute('aria-label','Ativar modo escuro');const label=document.createElement('span');label.className='portal-theme-toggle-label';label.textContent='Tema';button.append(label);if(target.classList.contains('usermenu'))target.before(button);else target.prepend(button);button.addEventListener('click',()=>window.PortalTheme?.set(window.PortalTheme.get()==='dark'?'light':'dark'));}
 }
 document.querySelectorAll('.portal-theme-toggle').forEach(b=>{b.setAttribute('aria-label',window.PortalTheme?.get()==='dark'?'Ativar modo claro':'Ativar modo escuro');mount(b,window.PortalTheme?.get()==='dark'?'moon':'sun');});
 document.querySelectorAll('.popover-region-notifications .popover-region-toggle').forEach(b=>mount(b,'bell','.icon'));
 document.querySelectorAll('[data-region="popover-region-messages"] .popover-region-toggle').forEach(b=>mount(b,'message-circle','.icon'));
 document.querySelectorAll('.cetam-banner-settings').forEach(b=>mount(b,'settings','.icon'));
 document.querySelectorAll('[data-ld-tab="materials"]').forEach(b=>mount(b,'book-open'));
 document.querySelectorAll('[data-note-export-toggle]').forEach(b=>mount(b,'download'));
 document.querySelectorAll('.ld-edit-lesson').forEach(b=>mount(b,'pencil'));
 document.querySelectorAll('.ld-completion-toggle').forEach(b=>mount(b,'check'));
 for(const [host,root]of roots)if(!host.isConnected){root.unmount();roots.delete(host);}
}
let scheduled=false;const schedule=()=>{if(scheduled)return;scheduled=true;requestAnimationFrame(()=>{scheduled=false;init();});};
const start=()=>{init();new MutationObserver(schedule).observe(document.body,{childList:true,subtree:true});window.addEventListener('portal:theme',()=>{document.querySelectorAll('.portal-theme-toggle .portal-motion-icon').forEach(n=>n.remove());schedule();});};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();

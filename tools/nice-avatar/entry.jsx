import React from 'react';
import {createRoot} from 'react-dom/client';
import Avatar from 'react-nice-avatar';
const roots=new WeakMap();
// The upstream illustration reuses mask IDs across sibling SVG parts.
// Namespace each SVG's definitions so hair never resolves a face/shirt mask.
function ScopedAvatar({config}){
 const host=React.useRef(null);
 React.useLayoutEffect(()=>{
  host.current.querySelectorAll('svg').forEach((svg,index)=>{
   const map=new Map();
   svg.querySelectorAll('[id]').forEach(node=>{if(node.closest('svg')!==svg)return;const old=node.id,next='nice-'+index+'-'+old;map.set(old,next);node.id=next;});
   [svg,...svg.querySelectorAll('*')].forEach(node=>{if(node.closest('svg')!==svg)return;
    for(const attr of [...node.attributes]){let value=attr.value;for(const [old,next] of map){value=value.split('url(#'+old+')').join('url(#'+next+')');if((attr.name==='href'||attr.name==='xlink:href')&&value==='#'+old)value='#'+next;}if(value!==attr.value)node.setAttribute(attr.name,value);}
   });
  });
 },[config]);
 return <div ref={host} style={{width:'100%',height:'100%',textAlign:'left',direction:'ltr',lineHeight:0}}><Avatar key={JSON.stringify(config)} shape="circle" hairColorRandom={true} {...config} style={{width:'100%',height:'100%'}}/></div>;
}

function mount(element,config){
 let root=roots.get(element);
 if(!root){const shadow=element.shadowRoot||element.attachShadow({mode:'open'});root=createRoot(shadow);roots.set(element,root);}
 root.render(<ScopedAvatar config={config}/>);
}
function scan(){document.querySelectorAll('[data-nice-avatar]').forEach(element=>{
 const raw=element.dataset.niceAvatar;if(element.dataset.niceRendered===raw)return;
 try{mount(element,JSON.parse(raw));element.dataset.niceRendered=raw;}catch(_){/* Preserve the accessible fallback. */}
});}
window.PortalNiceAvatar={mount};
const init=()=>{scan();let pending=false;new MutationObserver(()=>{if(pending)return;pending=true;requestAnimationFrame(()=>{pending=false;scan();});}).observe(document.body,{childList:true,subtree:true});document.dispatchEvent(new Event('portal-nice-avatar-ready'));};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();

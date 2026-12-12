'use strict';
// Se ejecuta antes de dibujar la página para evitar destellos de tema claro.
window.cocochoPreferences=(()=>{
 const root=document.documentElement,system=matchMedia('(prefers-color-scheme: dark)');
 let preferences={theme:'system',compact:false,reduceMotion:false};
 try{const stored=JSON.parse(localStorage.getItem('cococho-appearance')||'{}');preferences={theme:['light','dark','system'].includes(stored.theme)?stored.theme:'system',compact:stored.compact===true,reduceMotion:stored.reduceMotion===true};}catch{}
 function apply(){root.dataset.theme=preferences.theme==='system'?(system.matches?'dark':'light'):preferences.theme;root.dataset.density=preferences.compact?'compact':'comfortable';root.dataset.motion=preferences.reduceMotion?'reduced':'normal';}
 function update(change){preferences={...preferences,...change};apply();try{localStorage.setItem('cococho-appearance',JSON.stringify(preferences));}catch{}document.dispatchEvent(new Event('cococho-preferences'));}
 system.addEventListener('change',apply);apply();
 addEventListener('storage',event=>{if(event.key==='cococho-appearance'){try{const p=JSON.parse(event.newValue||'{}');if(['light','dark','system'].includes(p.theme)){preferences={theme:p.theme,compact:p.compact===true,reduceMotion:p.reduceMotion===true};apply();document.dispatchEvent(new Event('cococho-preferences'));}}catch{}}});
 return {update,get:()=>({...preferences})};
})();

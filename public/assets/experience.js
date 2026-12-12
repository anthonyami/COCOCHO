'use strict';
const cinema=document.querySelector('#cococho-cinema');
if(cinema){const finish=()=>{cinema.classList.add('cinema-out');sessionStorage.setItem('cococho-cinema-seen','1');setTimeout(()=>cinema.remove(),650);};if(sessionStorage.getItem('cococho-cinema-seen'))cinema.remove();else{cinema.querySelectorAll('.cinema-enter,.cinema-skip').forEach(b=>b.addEventListener('click',finish));setTimeout(finish,3000);}}
const preferences=window.cocochoPreferences;
function syncPreferences(){const p=preferences.get();document.querySelectorAll('[data-theme-choice]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.themeChoice===p.theme)));document.querySelectorAll('[data-density-switch]').forEach(i=>i.checked=p.compact);document.querySelectorAll('[data-motion-switch]').forEach(i=>i.checked=p.reduceMotion);}
document.querySelectorAll('[data-theme-choice]').forEach(b=>b.addEventListener('click',()=>preferences.update({theme:b.dataset.themeChoice})));
document.querySelectorAll('[data-density-switch]').forEach(i=>i.addEventListener('change',()=>preferences.update({compact:i.checked})));
document.querySelectorAll('[data-motion-switch]').forEach(i=>i.addEventListener('change',()=>preferences.update({reduceMotion:i.checked})));
document.addEventListener('cococho-preferences',syncPreferences);syncPreferences();
document.addEventListener('click',event=>document.querySelectorAll('.appearance-menu[open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false;}));
document.addEventListener('keydown',event=>{if(event.key==='Escape')document.querySelectorAll('.appearance-menu[open]').forEach(menu=>{menu.open=false;menu.querySelector('summary').focus();});});
// Avisos descartables.
document.querySelectorAll('.notice').forEach(notice=>{const close=document.createElement('button');close.type='button';close.className='notice-dismiss';close.setAttribute('aria-label','Cerrar aviso');close.textContent='×';close.addEventListener('click',()=>notice.remove());notice.append(close);});
document.querySelectorAll('.nav-link').forEach(link=>{if(link.classList.contains('selected'))link.setAttribute('aria-current','page');});
// Ampliar fotografías.
const photoDialog=document.createElement('dialog');photoDialog.className='product-photo-dialog';photoDialog.innerHTML='<button type="button" class="photo-close" aria-label="Cerrar fotografía">×</button><img alt=""><p></p>';
document.body.append(photoDialog);photoDialog.querySelector('button').addEventListener('click',()=>photoDialog.close());photoDialog.addEventListener('click',event=>{if(event.target===photoDialog)photoDialog.close();});
document.querySelectorAll('.variety-image,.catalog-image').forEach(img=>{const button=document.createElement('button');button.type='button';button.className='photo-trigger';button.setAttribute('aria-label','Ampliar '+img.alt);img.replaceWith(button);button.append(img);button.addEventListener('click',()=>{photoDialog.querySelector('img').src=img.dataset.full||img.currentSrc||img.src;photoDialog.querySelector('img').alt=img.alt;photoDialog.querySelector('p').textContent=img.alt;photoDialog.showModal();});});
// Estado del asistente durante la consulta.
const ask=document.querySelector('#assistant-send'),launcher=document.querySelector('#assistant-launch');
if(ask&&launcher){new MutationObserver(()=>{launcher.classList.toggle('is-thinking',ask.disabled);}).observe(ask,{attributes:true,attributeFilter:['disabled']});}

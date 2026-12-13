const dialog=document.createElement('dialog');
dialog.id='worldLogoutDialog';dialog.className='world-logout-dialog';
dialog.setAttribute('aria-labelledby','worldLogoutTitle');dialog.setAttribute('aria-describedby','worldLogoutDescription');
dialog.innerHTML='<header><h2 id="worldLogoutTitle">¿Cerrar sesión?</h2><button type="button" class="logout-close" aria-label="Cerrar confirmación">×</button></header><div class="logout-message"><img src="/world/assets/habbo-rpg-exact/icon-logout.png" alt=""><p id="worldLogoutDescription">Saldrás del mundo y volverás al inicio de sesión.</p></div><p class="logout-status" role="alert" hidden></p><footer><button type="button" class="logout-cancel" autofocus>Seguir jugando</button><button type="button" class="logout-confirm">Cerrar sesión</button></footer>';
document.body.append(dialog);
const cancel=dialog.querySelector('.logout-cancel'),confirm=dialog.querySelector('.logout-confirm'),close=dialog.querySelector('.logout-close'),status=dialog.querySelector('.logout-status');
let busy=false;
function dismiss(){if(!busy)dialog.close();}
cancel.onclick=dismiss;close.onclick=dismiss;
dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});
window.addEventListener('message',e=>{
 const frame=document.querySelector('iframe');
 if(!frame||e.source!==frame.contentWindow||e.origin!==window.HittyWorldMapConfig?.nitroOrigin||e.data?.type!=='hitty:logout')return;
 if(!dialog.open){status.hidden=true;dialog.showModal();cancel.focus();}
});
confirm.onclick=async()=>{
 if(busy)return;busy=true;confirm.disabled=cancel.disabled=close.disabled=true;confirm.textContent='Cerrando…';status.hidden=true;
 try{
  const response=await fetch('/website/index/action/ActionLogout.php',{method:'POST',credentials:'same-origin'});
  if(!response.ok)throw new Error('logout');
  const data=await response.json();if(!data.success)throw new Error('logout');
  location.replace('/');
 }catch{
  status.textContent='No se pudo cerrar la sesión. Inténtalo de nuevo.';status.hidden=false;
  busy=false;confirm.disabled=cancel.disabled=close.disabled=false;confirm.textContent='Cerrar sesión';
 }
};

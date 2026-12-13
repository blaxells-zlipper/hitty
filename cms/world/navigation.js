// Reserve admission and change the native room without replacing the iframe or SSO.
const config=window.HittyWorldMapConfig;
// Entry parameters still select the destination on the server, then disappear
// from the visible address. This also covers the reconnect fallback below.
if(document.querySelector('iframe')&&(location.pathname!=='/world'||location.search||location.hash))history.replaceState(null,'','/world');
function forwardPowerKey(event){
 if(event.ctrlKey||event.metaKey||event.altKey||event.repeat||event.isComposing||! /^[1-9]$/.test(event.key)||event.target?.closest?.('input,textarea,select,[contenteditable]:not([contenteditable=false]),[role=textbox]')||[...document.querySelectorAll('[aria-modal=true]')].some(panel=>panel.getClientRects().length))return;
 const frame=document.querySelector('iframe');if(!frame)return;
 event.preventDefault();frame.contentWindow.postMessage({type:'hitty:power-key',slot:Number(event.key)},config.nitroOrigin);
}
window.addEventListener('keydown',forwardPowerKey,true);
let pending=null,retry=null,timeout=null;
function finish(){clearTimeout(retry);clearTimeout(timeout);pending=null;}
function notify(message){document.querySelector('iframe')?.contentWindow.postMessage({type:'hitty:rpg-error',message},config.nitroOrigin);}
async function enterPlaza(){
 const request=pending;
 try{
  const response=await fetch('/world-navigation-api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({csrf:config.csrf})});
  const data=await response.json();
  if(pending!==request)return;
  if(!response.ok)throw new Error(data.error||'No se pudo entrar al mundo.');
  if(!data.admitted){notify('El mundo está lleno · Puesto '+data.position);retry=setTimeout(enterPlaza,5000);return;}
  document.querySelector('iframe').contentWindow.postMessage({type:'hitty:enter-plaza',request,...data},config.nitroOrigin);
  timeout=setTimeout(()=>{if(pending===request)location.href='/world?room=plaza';},60000);
 }catch(error){if(pending===request){finish();notify(error.message||'No se pudo entrar al mundo. Inténtalo otra vez.');}}
}
window.addEventListener('message',event=>{
 const frame=document.querySelector('iframe');
 if(!frame||event.source!==frame.contentWindow||event.origin!==config.nitroOrigin)return;
 if(event.data?.type==='hitty:plaza'&&!pending){pending=crypto.randomUUID();enterPlaza();}
 if(event.data?.request!==pending||!pending)return;
 if(event.data.type==='hitty:plaza-ready'){finish();history.replaceState(null,'','/world');}
 if(event.data.type==='hitty:plaza-failed')location.href='/world?room=plaza';
});
window.addEventListener('pagehide',()=>{finish();window.removeEventListener('keydown',forwardPowerKey,true);},{once:true});

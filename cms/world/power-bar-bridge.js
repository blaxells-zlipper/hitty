const cfg=window.HittyWorldMapConfig;
if(cfg){
 let queued=null,busy=false,retry=null;
 async function save(){
  if(busy||!queued)return;busy=true;clearTimeout(retry);
  while(queued){
   const order=queued;queued=null;
   try{
    const response=await fetch('/world-rpg-api.php',{method:'POST',credentials:'same-origin',cache:'no-store',keepalive:true,headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'power-order',order,csrf:cfg.csrf})});
    const data=await response.json();
    if(!response.ok){if(response.status>=500)throw Error('Temporal');document.querySelector('iframe')?.contentWindow.postMessage({type:'hitty:rpg-error',message:data.error||'No se pudo guardar el orden de los poderes.'},cfg.nitroOrigin);break;}
    document.querySelector('iframe')?.contentWindow.postMessage({type:'hitty:power-order-saved',identity:data},cfg.nitroOrigin);
   }catch{queued??=order;retry=setTimeout(save,1500);break;}
  }
  busy=false;
 }
 window.addEventListener('message',event=>{
  const frame=document.querySelector('iframe'),message=event.data;
  if(!frame||event.source!==frame.contentWindow||event.origin!==cfg.nitroOrigin||message?.type!=='hitty:power-order-save')return;
  const order=message.order;
  if(!Array.isArray(order)||order.length!==9||new Set(order).size!==9||!order.every(key=>Number.isInteger(key)&&key>=1&&key<=9))return;
  queued=[...order];save();
 });
}

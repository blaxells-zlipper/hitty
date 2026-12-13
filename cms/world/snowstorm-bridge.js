const cfg=window.HittyWorldMapConfig;
if(cfg){
 const pending=new Map();
 window.addEventListener('message',async event=>{
  const frame=document.querySelector('iframe'),m=event.data;
  if(!frame||event.source!==frame.contentWindow||event.origin!==new URL(frame.src).origin||typeof m?.id!=='string'||m.id.length>80)return;
  if(m.type==='hitty:snowstorm-cancel'){
   const request=pending.get(m.id);if(request?.action==='state')request.controller.abort();return;
  }
  if(m.type!=='hitty:snowstorm-request'||pending.has(m.id)||pending.size>=2)return;
  if(!['state','join','practice','vote','rematch','move','throw','make','leave'].includes(m.action))return;
  const controller=new AbortController();pending.set(m.id,{controller,action:m.action});
  try{
   const p=m.params||{},body={action:m.action,csrf:cfg.csrf};
   for(const key of ['seq','x','y','px','py','lob','arena','map'])if(p[key]!==undefined)body[key]=p[key];
   const response=await fetch('/snowstorm-api.php',{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
   const data=await response.json();frame.contentWindow.postMessage({type:'hitty:snowstorm-response',id:m.id,ok:response.ok,data},event.origin);
  }catch(error){frame.contentWindow.postMessage({type:'hitty:snowstorm-response',id:m.id,ok:false,cancelled:controller.signal.aborted,data:{error:'No se pudo conectar con SnowStorm.'}},event.origin);}
  finally{pending.delete(m.id);}
 });
}

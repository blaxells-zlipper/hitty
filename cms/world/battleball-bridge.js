const cfg=window.HittyWorldMapConfig;
if(cfg){
 const pending=new Map();
 window.addEventListener('message',async event=>{
  const frame=document.querySelector('iframe'),m=event.data;
  if(!frame||event.source!==frame.contentWindow||event.origin!==new URL(frame.src).origin||typeof m?.id!=='string'||m.id.length>80)return;
  if(m.type==='hitty:battleball-cancel'){
   const request=pending.get(m.id);if(request?.action==='state')request.controller.abort();return;
  }
  if(m.type!=='hitty:battleball-request'||pending.has(m.id)||pending.size>=4)return;
  if(!['state','join','practice','vote','team','rematch','move','power','leave'].includes(m.action))return;
  const controller=new AbortController();pending.set(m.id,{controller,action:m.action});
  try{
   const p=m.params||{},body={action:m.action,csrf:cfg.csrf};
   for(const key of ['seq','x','y','mapId','team','practice','knownRoom','knownMap','since'])if(p[key]!==undefined)body[key]=p[key];
   const response=await fetch('/battleball-api.php',{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
   const data=await response.json();frame.contentWindow.postMessage({type:'hitty:battleball-response',id:m.id,ok:response.ok,data},event.origin);
  }catch(error){frame.contentWindow.postMessage({type:'hitty:battleball-response',id:m.id,ok:false,cancelled:controller.signal.aborted,data:{error:'No se pudo conectar con Battle Ball.'}},event.origin);}
  finally{pending.delete(m.id);}
 });
}

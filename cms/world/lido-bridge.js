const cfg=window.HittyWorldMapConfig;
if(cfg){
 const pending=new Set();
 window.addEventListener('message',async event=>{
  const frame=document.querySelector('iframe'),m=event.data;
  if(!frame||event.source!==frame.contentWindow||event.origin!==new URL(frame.src).origin||m?.type!=='hitty:lido-request'||typeof m.id!=='string'||m.id.length>80||pending.has(m.id)||pending.size>=4)return;
  if(!['state','join','leave','move','area','swimsuit','queue','cancel','key','rate','run'].includes(m.action))return;
  pending.add(m.id);try{
   const body={action:m.action,csrf:cfg.csrf};for(const key of ['seq','x','y','area','key','suit','remove','value','diveId','text','pressed','running','revision'])if(m.params&&key in m.params)body[key]=m.params[key];
   const r=await fetch('/lido-api.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(body),signal:AbortSignal.timeout(8000)});
   const data=await r.json();frame.contentWindow.postMessage({type:'hitty:lido-response',id:m.id,ok:r.ok,data,status:r.status},event.origin);
  }catch(error){frame.contentWindow.postMessage({type:'hitty:lido-response',id:m.id,ok:false,data:{error:'La conexión con Lido se interrumpió.'}},event.origin);}finally{pending.delete(m.id);}
 });
}

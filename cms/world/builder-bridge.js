const cfg=window.HittyWorldMapConfig;
if(cfg){
 window.addEventListener('message',async e=>{
  const frame=document.querySelector('iframe'),m=e.data;
  if(!frame||e.source!==frame.contentWindow||e.origin!==cfg.nitroOrigin||m?.type!=='hitty:builder-request'||typeof m.id!=='string'||m.id.length>80)return;
  try{
   const read=m.action==='status',r=await fetch('/world-builder-api.php',read?{credentials:'same-origin',cache:'no-store'}:{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:m.action,roomId:m.roomId,prompt:m.prompt,id:m.jobId,csrf:cfg.csrf})});
   const data=await r.json();frame.contentWindow.postMessage({type:'hitty:builder-response',id:m.id,ok:r.ok,data},cfg.nitroOrigin);
  }catch{frame.contentWindow.postMessage({type:'hitty:builder-response',id:m.id,ok:false,data:{error:'No se pudo conectar con el constructor.'}},cfg.nitroOrigin);}
 });
}

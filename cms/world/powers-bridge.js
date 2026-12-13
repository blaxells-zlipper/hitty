const cfg=window.HittyWorldMapConfig;
if(cfg){
 let pending=false;
 window.addEventListener('message',async e=>{
  const frame=document.querySelector('iframe'),m=e.data;
  if(!frame||e.source!==frame.contentWindow||e.origin!==cfg.nitroOrigin||m?.type!=='hitty:powers-request'||typeof m.id!=='string'||m.id.length>80||pending)return;
  pending=true;
  try{const r=await fetch('/world-powers-api.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json'},body:JSON.stringify({active:m.active,activate:m.activate===true,cast:m.cast,targetId:m.targetId,aim:m.aim,poll:m.poll===true,csrf:cfg.csrf})});const data=await r.json();frame.contentWindow.postMessage({type:'hitty:powers-response',id:m.id,ok:r.ok,data},cfg.nitroOrigin);}
  // A transport failure is reconciled by the next poll; never replay an uncertain cast.
  catch{frame.contentWindow.postMessage({type:'hitty:powers-response',id:m.id,ok:false,data:{code:'mana_update_unavailable'}},cfg.nitroOrigin);}finally{pending=false;}
 });
}

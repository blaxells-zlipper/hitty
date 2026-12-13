const cfg=window.HittyWorldMapConfig;
if(cfg){
 const requests=new Set();
 window.addEventListener('message',async e=>{
  const frame=document.querySelector('iframe'),m=e.data;
  if(!frame||e.source!==frame.contentWindow||e.origin!==cfg.nitroOrigin||m?.type!=='hitty:equipment-request'||typeof m.id!=='string'||m.id.length>80||requests.has(m.id))return;
  const allowed=['state','catalog','appearance-options','appearance','buy','equip','unequip'];if(!allowed.includes(m.action)||requests.size>5)return;requests.add(m.id);
  try{
   const write=['buy','equip','unequip','appearance'].includes(m.action),params=new URLSearchParams({action:m.action});
   if(!write)for(const key of ['category','slot','q','page','all'])if(m.params?.[key]!=null)params.set(key,String(m.params[key]).slice(0,100));
   const response=await fetch('/world-equipment-api.php?'+params,{method:write?'POST':'GET',credentials:'same-origin',cache:'no-store',headers:write?{'Content-Type':'application/json'}:{},body:write?JSON.stringify({...m.params,action:m.action,csrf:cfg.csrf}):undefined});
   const data=await response.json();frame.contentWindow.postMessage({type:'hitty:equipment-response',id:m.id,ok:response.ok,data},cfg.nitroOrigin);
  }catch(error){frame.contentWindow.postMessage({type:'hitty:equipment-response',id:m.id,ok:false,data:{error:'No se pudo conectar con la tienda. Inténtalo de nuevo.'}},cfg.nitroOrigin);}finally{requests.delete(m.id);}
 });
}

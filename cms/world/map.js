import {WorldCartography} from './cartography.js?v=13';
const cfg=window.HittyWorldMapConfig;
if(cfg){
 const names={park:'Plaza Central',forest:'Bosque Verde',woodland:'Bosque Antiguo',snow:'Cumbres Nevadas',desert:'Desierto Dorado',ruins:'Ruinas del Este',meadow:'Praderas del Sur',kingdom:'Tierras de la Corona',highlands:'Altos del Centinela',volcanic:'Páramo de Ceniza',swamp:'Marismas del Sauce',farmland:'Vega de los Molinos',autumn:'Bosque de Ámbar',graveyard:'Necrópolis del Ocaso',coast:'Costa de las Velas'};
 const dialog=document.createElement('section');dialog.className='world-map';dialog.hidden=true;dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');dialog.setAttribute('aria-label','Mapa del mundo');
 dialog.innerHTML=`<div class="world-map-panel atlas-window"><header class="world-map-header"><button type="button" class="open-missions" aria-label="Diario de misiones" title="Diario de misiones"><img src="/world/assets/icon-quest.png" alt=""></button><h2>Mapa del mundo</h2><button class="world-map-close" aria-label="Cerrar mapa">×</button></header><div class="world-map-content"><div class="world-map-paper" tabindex="0" aria-label="Mapa desplazable. Arrastra para recorrerlo y usa la rueda para acercar."><div class="atlas-map-layer"><canvas width="1" height="1" role="img" aria-label="Carta ilustrada de las regiones descubiertas"></canvas><div class="atlas-labels"></div><div class="atlas-portals"></div><span class="atlas-heading" aria-label="Tu ubicación">➤</span></div><p class="world-map-note" role="status"></p></div></div></div>`;
 document.body.append(dialog);
 const journal=document.createElement('section');journal.className='world-map';journal.hidden=true;journal.setAttribute('role','dialog');journal.setAttribute('aria-modal','true');journal.setAttribute('aria-label','Diario de misiones');journal.innerHTML=`<section class="world-map-panel mission-window"><header class="world-map-header"><div><small>DIARIO DE AVENTURAS</small><h2>Misiones</h2></div><button class="world-map-close" aria-label="Cerrar misiones">×</button></header><div class="journal-content"><nav><button class="active" data-tab="main">Misión principal</button><button data-tab="side">Misiones secundarias</button></nav><article><img src="/world/assets/icon-quest.png" alt=""><h3>Misión principal</h3><p>Sin misión activa</p></article></div></section>`;document.body.append(journal);
 const canvas=dialog.querySelector('canvas'),ctx=canvas.getContext('2d'),note=dialog.querySelector('.world-map-note'),markers=dialog.querySelector('.atlas-portals');
 let chart;
 let state=null,busy=false,previousPortal=null,arrivalPortal=null,wasTravelling=false,nativePosition=null,heading=0,visualKey='';
 const paper=dialog.querySelector('.world-map-paper'),layer=dialog.querySelector('.atlas-map-layer');
 const controlIcons={'center':'M12 4v3m0 10v3M4 12h3m10 0h3 M17 12a5 5 0 1 1-10 0 5 5 0 0 1 10 0Z','zoom-in':'M5 12h14 M12 5v14','zoom-out':'M5 12h14','overview':'M20 12a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z M4 12h16 M12 4c-4 4-4 12 0 16 4-4 4-12 0-16Z','portal':'M6 20h12 M8 20V8a4 4 0 0 1 8 0v12 M10 12h4m-2-2 2 2-2 2','layers':'m3 10 9-5 9 5-9 5-9-5Zm0 4 9 5 9-5'};
 const mapActions=[['center','center','Mi posición'],['in','zoom-in','Acercar'],['out','zoom-out','Alejar'],['overview','overview','Continente'],['travel','portal','Viajar por portal'],['layers','layers','Capas del mapa']];
 const filters=[['foliage','Vegetación'],['landmarks','Lugares'],['portals','Portales'],['fog','Sectores sin explorar']];
 paper.insertAdjacentHTML('beforeend',`<nav class="atlas-controls" aria-label="Controles del mapa">${mapActions.map(([id,icon,label])=>`<button type="button" class="atlas-${id}" aria-label="${label}" title="${label}"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${controlIcons[icon]}"/></svg></button>`).join('')}</nav><div class="atlas-popover atlas-layer-picker" hidden>${filters.map(([id,label])=>`<label><input type="checkbox" data-layer="${id}" checked> ${label}</label>`).join('')}</div><div class="atlas-popover atlas-travel-picker" hidden aria-label="Destinos por portal"></div>`);
 const layers=paper.querySelector('.atlas-layer-picker'), destinations=paper.querySelector('.atlas-travel-picker');
 const layerControls=[['layers',layers],['travel',destinations]];
 for(const [id,panel] of layerControls){
  const action=paper.querySelector('.atlas-'+id);action.setAttribute('aria-expanded','false');
  action.onclick=()=>{const opening=panel.hidden;for(const [key,entry] of layerControls){entry.hidden=entry!==panel||!opening;paper.querySelector('.atlas-'+key).setAttribute('aria-expanded',String(!entry.hidden));}if(opening&&panel===destinations)updateDestinations();};
 }
 layers.addEventListener('change',e=>{
  const filter=e.target.dataset.layer;if(!filter)return;
  if(filter==='portals')markers.hidden=!e.target.checked;
  else chart?.setLayer(filter,e.target.checked);
  if(filter==='landmarks')dialog.querySelector('.atlas-labels').hidden=!e.target.checked;
  render();
 });
 let mapZoom=1,mapCenter={x:.5,y:.5},drag=null,viewInitialized=false,layerWidth=1,layerHeight=1;
 function dimensions(){return {width:state?.width||1280,height:state?.height||800};}
 function fitCenter(coordinate,viewport,image){
  const edge=Math.min(.5,viewport/(2*image*mapZoom));
  return Math.max(edge,Math.min(1-edge,coordinate));
 }
 function applyView(){
  const {width,height}=dimensions(),rw=paper.clientWidth,rh=paper.clientHeight;
  if(!rw||!rh)return;
  layerWidth=Math.min(rw,rh*width/height);layerHeight=layerWidth*height/width;
  mapCenter.x=fitCenter(mapCenter.x,rw,layerWidth);mapCenter.y=fitCenter(mapCenter.y,rh,layerHeight);
  layer.style.width=layerWidth+'px';layer.style.height=layerHeight+'px';
  layer.style.transform=`translate(${rw/2-mapCenter.x*layerWidth*mapZoom}px,${rh/2-mapCenter.y*layerHeight*mapZoom}px) scale(${mapZoom})`;
  paper.dataset.zoom=mapZoom;paper.style.setProperty('--atlas-zoom',mapZoom);
  dialog.querySelector('.atlas-out').disabled=mapZoom<=.5;dialog.querySelector('.atlas-in').disabled=mapZoom>=8;
 }
 function setZoom(value,anchor={x:.5,y:.5}){const next=Math.max(.5,Math.min(8,value)),dx=(anchor.x-.5)*paper.clientWidth/layerWidth,dy=(anchor.y-.5)*paper.clientHeight/layerHeight,wx=mapCenter.x+dx/mapZoom,wy=mapCenter.y+dy/mapZoom;mapCenter={x:wx-dx/next,y:wy-dy/next};mapZoom=next;applyView();}
 function centerOnPlayer(resetZoom=false){
  const p=nativePosition?.roomId===cfg.worldId?nativePosition:state?.position,{width,height}=dimensions();
  const outdoor=Number(p?.room_id??p?.roomId)===cfg.worldId;
  mapCenter={x:Number((outdoor?p?.x:p?.world_x)??width/2)/width,y:Number((outdoor?p?.y:p?.world_y)??height/2)/height};
  if(resetZoom===true)mapZoom=Math.max(.5,Math.min(8,width/960));
  applyView();
 }
 dialog.querySelector('.atlas-in').onclick=()=>setZoom(mapZoom*1.5);dialog.querySelector('.atlas-out').onclick=()=>setZoom(mapZoom/1.5);dialog.querySelector('.atlas-center').onclick=()=>centerOnPlayer();
 dialog.querySelector('.atlas-overview').onclick=()=>{mapCenter={x:.5,y:.5};mapZoom=1;applyView();};
 paper.addEventListener('pointerdown',e=>{if(e.button!==0||e.target.closest('button,.atlas-popover'))return;e.preventDefault();drag={id:e.pointerId,x:e.clientX,y:e.clientY};paper.setPointerCapture(e.pointerId);paper.classList.add('dragging');});
 paper.addEventListener('pointermove',e=>{if(!drag||drag.id!==e.pointerId)return;mapCenter.x-=(e.clientX-drag.x)/(layerWidth*mapZoom);mapCenter.y-=(e.clientY-drag.y)/(layerHeight*mapZoom);drag.x=e.clientX;drag.y=e.clientY;applyView();});
 function endDrag(e){if(drag?.id!==e.pointerId)return;drag=null;paper.classList.remove('dragging');if(paper.hasPointerCapture(e.pointerId))paper.releasePointerCapture(e.pointerId);}
 paper.addEventListener('pointerup',endDrag);paper.addEventListener('pointercancel',endDrag);paper.addEventListener('lostpointercapture',endDrag);
 paper.addEventListener('wheel',e=>{if(e.target.closest('.atlas-popover'))return;e.preventDefault();const r=paper.getBoundingClientRect();setZoom(mapZoom*Math.exp(-e.deltaY*.001),{x:(e.clientX-r.left)/r.width,y:(e.clientY-r.top)/r.height});},{passive:false});
 paper.addEventListener('keydown',e=>{const shifts={ArrowLeft:[-.06,0],ArrowRight:[.06,0],ArrowUp:[0,-.06],ArrowDown:[0,.06]},d=shifts[e.key];if(d){e.preventDefault();mapCenter.x+=d[0]/mapZoom;mapCenter.y+=d[1]/mapZoom;applyView();}else if(['+','=','-'].includes(e.key)){e.preventDefault();setZoom(mapZoom+(e.key==='-'?-.25:.25));}});
 const viewObserver=new ResizeObserver(()=>{if(!dialog.hidden)applyView();});viewObserver.observe(paper);
 const openers=new WeakMap();
 function close(panel){panel.hidden=true;openers.get(panel)?.focus?.();}
 function open(panel=dialog){openers.set(panel,document.activeElement);panel.hidden=false;if(panel===dialog){viewInitialized=false;loadMap();render();}panel.querySelector('.world-map-close').focus();}
 for(const panel of [dialog,journal]){panel.querySelector('.world-map-close').onclick=()=>close(panel);panel.onclick=e=>{if(e.target===panel)close(panel);};panel.onkeydown=e=>{if(e.key==='Escape'){close(panel);e.preventDefault();}if(e.key==='Tab'){const items=[...panel.querySelectorAll('button:not(:disabled),a[href]')].filter(n=>n.getClientRects().length),first=items[0],last=items.at(-1);if(e.shiftKey&&document.activeElement===first){last?.focus();e.preventDefault();}else if(!e.shiftKey&&document.activeElement===last){first?.focus();e.preventDefault();}}};}
 dialog.querySelector('.open-missions').onclick=()=>open(journal);
 journal.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>{journal.querySelectorAll('[data-tab]').forEach(n=>n.classList.toggle('active',n===b));journal.querySelector('article h3').textContent=b.textContent;journal.querySelector('article p').textContent=b.dataset.tab==='main'?'Sin misión activa':'No tienes misiones secundarias';});
 const locate=(el,x,y)=>{const {width,height}=dimensions();el.style.left=x/width*100+'%';el.style.top=y/height*100+'%';};
 function updateDestinations(){
  destinations.replaceChildren();
  const portals=state?.portals.filter(portal=>portal.unlocked&&portal.id!==state.activePortal)||[];
  const discovered=document.createElement('strong');
  discovered.textContent=`Teletransportadores ${state?.unlockedCount??0} / ${state?.portalCount??0}`;
  destinations.append(discovered);
  if(!state?.activePortal||!portals.length){
   destinations.append(state?.activePortal?'Aún no hay un destino desbloqueado.':'Acércate a un portal para viajar.');
   return;
  }
  for(const portal of portals){const control=document.createElement('button');control.type='button';control.textContent=portal.name;control.disabled=busy;control.onclick=()=>choose(portal);destinations.append(control);}
 }
 function renderPosition(){if(!state||dialog.hidden)return;const pos=nativePosition?.roomId===cfg.worldId?nativePosition:state.position;if(!pos)return;const outdoor=Number(pos.room_id??pos.roomId)===cfg.worldId,x=Number(outdoor?pos.x:pos.world_x),y=Number(outdoor?pos.y:pos.world_y),arrow=dialog.querySelector('.atlas-heading');locate(arrow,x,y);arrow.style.transform=`translate(-50%,-50%) rotate(${heading-Math.PI/2}rad)`;}
 function render(){
  if(!state||dialog.hidden||!chart?.data)return;chart.update(state.cells);chart.draw(ctx);
  if(!viewInitialized){viewInitialized=true;centerOnPlayer(true);}else applyView();
  const key=JSON.stringify([state.cells,state.portals,state.activePortal,busy]);
  if(key!==visualKey){visualKey=key;markers.replaceChildren();dialog.querySelector('.atlas-labels').replaceChildren();if(!destinations.hidden)updateDestinations();
   const {width,height}=dimensions(),oldW=chart.data?.legacy?.width||width,oldH=chart.data?.legacy?.height||height;const centers={snow:[oldW*.5,oldH*.10],desert:[oldW*.85,oldH*.67],woodland:[oldW*.15,oldH*.58],forest:[oldW*.35,oldH*.26],ruins:[oldW*.7,oldH*.36],park:[oldW*.5,oldH*.55],meadow:[oldW*.56,oldH*.79]};
   for(const r of chart.data?.regionBounds||[])centers[r.biome]=[r.x+r.width/2,r.y+r.height/2];
   for(const [biome,[x,y]] of Object.entries(centers)){const label=document.createElement('span');label.className='atlas-region-name';label.textContent=names[biome];locate(label,x,y);dialog.querySelector('.atlas-labels').append(label);}
   for(const p of state.portals){const mark=document.createElement('button');mark.className='atlas-gate'+(p.unlocked?'':' locked');mark.setAttribute('aria-label',p.name+(p.unlocked?' · desbloqueado':' · sin visitar'));mark.title=mark.getAttribute('aria-label');mark.innerHTML='<img src="/world/assets/icon-water.png" alt="">';locate(mark,p.x,p.y);mark.onclick=()=>choose(p);markers.append(mark);} 
  }
  if(!busy)note.textContent='';renderPosition();
 }
 function loadMap(){
  if(chart)return;
  note.textContent='Cargando mapa…';
  chart=new WorldCartography('/world/assets/continent-plan-v5.json?v=8',{maxScale:matchMedia('(pointer: coarse)').matches ? .5 : 2});
  chart.ready.then(data=>{
   if(!data){chart=null;note.textContent='No se pudo cargar el mapa. Vuelve a abrirlo para reintentar.';return;}
   canvas.width=Math.round(data.width*chart.scale);canvas.height=Math.round(data.height*chart.scale);
   note.textContent='';visualKey='';render();
  });
 }
 async function choose(p){if(!p.unlocked){note.textContent='Visita este portal caminando para desbloquearlo.';return;}if(!state.activePortal){note.textContent='Acércate a un teletransportador para viajar.';return;}if(p.id===state.activePortal||busy)return;busy=true;render();note.textContent='Preparando viaje…';
  try{const r=await fetch('/world-map-api.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({csrf:cfg.csrf,target:p.id})});const data=await r.json();if(!r.ok)throw Error(data.error||'No se pudo iniciar el viaje.');arrivalPortal=p.id;wasTravelling=true;}catch(e){busy=false;render();note.textContent=e.message;}}
 let polling=false;
 async function refresh(){if(polling||document.hidden)return;polling=true;try{const r=await fetch('/world-map-api.php',{credentials:'same-origin',cache:'no-store'});if(!r.ok)return;state=await r.json();const frame=document.querySelector('iframe');if(frame){frame.contentWindow.postMessage({type:'hitty:portals',portals:state.portals},cfg.nitroOrigin);frame.contentWindow.postMessage({type:'hitty:atlas',atlas:state},cfg.nitroOrigin);}
  if(arrivalPortal){if(state.activePortal===arrivalPortal){previousPortal=arrivalPortal;arrivalPortal=null;}}else if(state.activePortal&&state.activePortal!==previousPortal){previousPortal=state.activePortal;open();}else if(!state.activePortal)previousPortal=null;
  if(wasTravelling&&state.travel?.status==='done'){busy=false;wasTravelling=false;close(dialog);}if(wasTravelling&&['rejected','failed'].includes(state.travel?.status)){busy=false;wasTravelling=false;arrivalPortal=null;note.textContent=state.travel.message;}render();
 }catch(e){if(!dialog.hidden)note.textContent='No se pudo actualizar el mapa. Se reintentará automáticamente.';}finally{polling=false;}}
 window.addEventListener('message',e=>{const frame=document.querySelector('iframe');if(!frame||e.source!==frame.contentWindow||e.origin!==cfg.nitroOrigin)return;
  if(e.data?.type==='hitty:map'){if(dialog.hidden)open();else close(dialog);}if(e.data?.type==='hitty:quests')open(journal);if(e.data?.type==='hitty:heading'&&Number.isFinite(e.data.heading)){heading=e.data.heading;renderPosition();}if(e.data?.type==='hitty:position'){nativePosition=e.data.position;renderPosition();}
  if(e.data?.type==='hitty:webgl-lost'&&!document.querySelector('.world-map-connection')){const panel=document.createElement('div');panel.className='world-map-connection';panel.setAttribute('role','alert');panel.textContent='La conexión gráfica se interrumpió. Tu ubicación y exploración están guardadas.';const b=document.createElement('button');b.textContent='Reconectar cliente';b.onclick=()=>location.reload();panel.append(document.createElement('br'),b);document.body.append(panel);}if(e.data?.type==='hitty:webgl-restored')document.querySelector('.world-map-connection')?.remove();});
 window.addEventListener('keydown',e=>{if(e.key.toLowerCase()!=='m'||e.ctrlKey||e.metaKey||e.altKey||e.repeat||e.target.closest('input,textarea,select,[contenteditable=true]')||document.querySelector('.identity-shade'))return;e.preventDefault();if(dialog.hidden)open();else close(dialog);});
 let mountRefresh;window.addEventListener('hitty:identity-updated',()=>{refresh();clearTimeout(mountRefresh);mountRefresh=setTimeout(refresh,600);});
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});const timer=setInterval(refresh,2000);refresh();window.addEventListener('pagehide',()=>{clearInterval(timer);clearTimeout(mountRefresh);viewObserver.disconnect();},{once:true});
}

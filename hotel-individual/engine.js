export const VERSION=3, MAX_FLOORS=1000, COLS=1000, START_COL=0;
export const TILE=32, ROOM_COLS=16, ROOM_ROWS=8;
export const OUTER_COLS=ROOM_COLS+2, OUTER_ROWS=ROOM_ROWS+2;
export const EARTH_ID=65198;
export const WALL_ID=65019, FLOOR_ID=44391832, BACKGROUND_ID=65098;
export const DOOR_ID=1494610, DOOR_W=2, DOOR_H=4;
export function makeDoor(edge='left',bottom=ROOM_ROWS){return {x:edge==='left'?0:OUTER_COLS-DOOR_W,y:bottom-DOOR_H+1,w:DOOR_W,h:DOOR_H,edge,catalogId:DOOR_ID,open:true};}
export const STARTER_MATERIALS=[WALL_ID,FLOOR_ID,BACKGROUND_ID];

const indexes=new WeakMap();
export const roomKey=(floor,col)=>floor*COLS+col;
export function roomIndex(state){let cached=indexes.get(state);if(!cached||cached.length!==state.rooms.length){cached={length:state.rooms.length,map:new Map(state.rooms.map(r=>[roomKey(r.floor,r.col),r]))};indexes.set(state,cached);}return cached.map;}
export function roomAt(state,floor,col){return validSlot(floor,col)?roomIndex(state).get(roomKey(floor,col)):undefined;}
export function validSlot(floor,col){return Number.isInteger(floor)&&Number.isInteger(col)&&floor>=0&&floor<MAX_FLOORS&&col>=0&&col<COLS;}
export function makeRoom(id,floor,col){return {id,floor,col,level:1,background:BACKGROUND_ID,structure:{},blocks:[],door:floor===0&&col===0?makeDoor():null,rightDoor:null,furniture:[]};}
export function doorList(room){return [room.door,room.rightDoor].filter(Boolean);}
export function newGame(now=Date.now()){return {version:VERSION,layoutVersion:2,credits:5000,earned:0,served:0,rooms:[makeRoom(1,0,START_COL)],inventory:{},materials:[...STARTER_MATERIALS],player:{roomId:1,x:2.5,targetX:2.5,look:0,left:false,moving:false,journey:null},guests:[],nextId:2,arrival:4,elapsed:0,lastSaved:now,paused:false,history:[]};}
export function ensureShowroom(state,catalog){
  // Temporary owner-controlled catalogue display. Seed once, so moving or
  // collecting a sample remains saved rather than reappearing after reload.
  if(state.showroom?.version===1)return state.showroom;
  const entries=[...catalog.values()].filter(e=>e.converted).sort((a,b)=>Number(a.block)-Number(b.block));
  const startCol=state.rooms.reduce((max,r)=>Math.max(max,r.col),-1)+1,width=entries.reduce((n,e)=>n+e.spanW+1,0),endCol=startCol+Math.ceil(width/OUTER_COLS)-1;
  if(!entries.length||endCol>=COLS)return null;
  for(let col=startCol;col<=endCol;col++){const room=makeRoom(state.nextId++,0,col);room.showroom=true;state.rooms.push(room);}
  const owned=new Set(state.materials);let cursor=startCol*OUTER_COLS;
  for(const e of entries){const room=roomAt(state,0,Math.floor(cursor/OUTER_COLS)),box={x:cursor%OUTER_COLS,y:OUTER_ROWS-1-e.spanH,w:e.spanW,h:e.spanH};
    if(e.block){owned.add(e.id);room.blocks.push({catalogId:e.id,...box});paintBlock(state,room,box,e.id);}
    else room.furniture.push({id:state.nextId++,catalogId:e.id,...box,state:0,mirror:false,door:e.interaction==='door'});
    cursor+=e.spanW+1;
  }
  state.materials=[...owned];state.showroom={version:1,startCol,endCol,count:entries.length};return state.showroom;
}
export function canBuyRoom(state,floor,col){if(!validSlot(floor,col)||roomAt(state,floor,col))return false;return [[floor,col-1],[floor,col+1],[floor-1,col],[floor+1,col]].some(([f,c])=>validSlot(f,c)&&roomAt(state,f,c));}
export const roomPrice=(floor,col)=>700+Math.min(5000,floor*12+Math.abs(col-START_COL)*8);
export function buyRoom(state,floor,col){if(!canBuyRoom(state,floor,col))return {ok:false,message:'Compra un cuarto contiguo a uno de los tuyos.'};const price=roomPrice(floor,col);if(state.credits<price)return {ok:false,message:`Necesitas ${price} créditos.`};const room=makeRoom(state.nextId++,floor,col);state.credits-=price;state.rooms.push(room);return {ok:true,room,message:'Zona desbloqueada.'};}
export function itemSize(item){return {w:Math.max(1,Math.min(OUTER_COLS,Math.ceil(item.spanW||1))),h:Math.max(1,Math.min(OUTER_ROWS-1,Math.ceil(item.spanH||1)))};}
export function footprint(item,x,bottom){const size=itemSize(item);return {x,y:bottom-size.h+1,...size};}
export const intersects=(a,b)=>a.x<b.x+b.w&&a.x+a.w>b.x&&a.y<b.y+b.h&&a.y+a.h>b.y;
// Purchased zones share a continuous backdrop. Only the support floor is
// implicit; walls and ceilings exist when the owner actually builds them.
export function defaultSolid(x,y){return y===OUTER_ROWS-1;}
export function materialAt(room,x,y){const tile={x,y,w:1,h:1};if(room.door&&intersects(tile,room.door)||room.rightDoor&&intersects(tile,room.rightDoor))return null;const key=`${x},${y}`;return Object.hasOwn(room.structure,key)?room.structure[key]:(defaultSolid(x,y)?(y===OUTER_ROWS-1?FLOOR_ID:WALL_ID):null);}
function resolvedRoom(state,floor,col,overrides){const r=roomAt(state,floor,col);return r&&(overrides?.get(r.id)||r);}
// A piece has one anchor, while its occupied cells belong to every zone it spans.
export function blockHits(state,room,box,overrides=null){
  const out=[],first=state?Math.max(0,room.col+Math.floor(box.x/OUTER_COLS)-1):room.col,last=state?Math.min(COLS-1,room.col+Math.floor((box.x+box.w-1)/OUTER_COLS)):room.col;
  for(let col=first;col<=last;col++){const source=state?resolvedRoom(state,room.floor,col,overrides):room;if(!source)continue;for(const block of source.blocks||[]){const bounds={...block,x:block.x+(col-room.col)*OUTER_COLS};if(intersects(box,bounds))out.push({room:source,block,box:bounds});}}return out;
}
export function blockFits(state,room,box,overrides=null,replace=true){
  if(![box.x,box.y,box.w,box.h].every(Number.isInteger)||box.x<0||box.x>=OUTER_COLS||box.y<0||box.w<1||box.w>OUTER_COLS||box.h<1||box.y+box.h>OUTER_ROWS)return false;
  for(let x=box.x;x<box.x+box.w;x++){const owner=state?resolvedRoom(state,room.floor,room.col+Math.floor(x/OUTER_COLS),overrides):x<OUTER_COLS?room:null;if(!owner||doorList(owner).some(d=>intersects({x:x%OUTER_COLS,y:box.y,w:1,h:box.h},d)))return false;}
  return !furnitureOverlaps(state,room,box,null,overrides)&&blockHits(state,room,box,overrides).every(hit=>replace&&['x','y','w','h'].every(k=>hit.box[k]===box[k]));
}
export function paintBlock(state,room,box,id,editRoom=r=>r){
  for(let x=box.x;x<box.x+box.w;x++){const owner=state?roomAt(state,room.floor,room.col+Math.floor(x/OUTER_COLS)):room;if(!owner)continue;const target=editRoom(owner);for(let y=box.y;y<box.y+box.h;y++)target.structure[`${x%OUTER_COLS},${y}`]=id;}
}
export function furnitureOverlaps(state,room,box,ignoreId=null,overrides=null){
  if(!state)return room.furniture.some(f=>f.id!==ignoreId&&intersects(box,f));
  const first=Math.max(0,room.col+Math.floor(box.x/OUTER_COLS)-1),last=Math.min(COLS-1,room.col+Math.floor((box.x+box.w-1)/OUTER_COLS));
  for(let col=first;col<=last;col++){const source=resolvedRoom(state,room.floor,col,overrides);if(source?.furniture.some(f=>f.id!==ignoreId&&intersects(box,{...f,x:f.x+(col-room.col)*OUTER_COLS})))return true;}return false;
}
export function fits(room,box,ignoreId=null,state=null,overrides=null){
  if(![box.x,box.y,box.w,box.h].every(Number.isInteger)||box.w<1||box.h<1||box.w>OUTER_COLS||box.h>=OUTER_ROWS||box.x<0||box.x>=OUTER_COLS||box.y<0||box.y+box.h>OUTER_ROWS-1||(!state&&box.x+box.w>OUTER_COLS))return false;
  for(let y=box.y;y<box.y+box.h;y++)for(let x=box.x;x<box.x+box.w;x++){
    const owner=state?resolvedRoom(state,room.floor,room.col+Math.floor(x/OUTER_COLS),overrides):room,tx=x%OUTER_COLS;
    if(!owner||materialAt(owner,tx,y)!==null||doorList(owner).some(d=>intersects({x:tx,y,w:1,h:1},d)))return false;
  }
  return !furnitureOverlaps(state,room,box,ignoreId,overrides);
}
export function buyItem(state,item,quantity=1){
  if(!item?.converted)return {ok:false,message:'Este recurso todavía no está convertido para el hotel.'};
  if(item.block){if(state.materials.includes(item.id))return {ok:false,message:'Este material ya está desbloqueado.'};if(state.credits<item.price)return {ok:false,message:'No tienes suficientes créditos.'};state.credits-=item.price;state.materials.push(item.id);return {ok:true,message:'Material comprado. Está en Mis cosas y puedes usarlo sin límite en tus salas.'};}
  if(!Number.isInteger(quantity)||quantity<1||quantity>100)return {ok:false,message:'Cantidad no válida.'};
  if(state.credits<item.price*quantity)return {ok:false,message:'No tienes suficientes créditos.'};state.credits-=item.price*quantity;state.inventory[item.id]=(state.inventory[item.id]||0)+quantity;return {ok:true,message:'Compra completada. Tus muebles están en Mis cosas.'};
}
export function placeFromInventory(state,room,item,x,bottom){
  if(!item?.converted||item.block||!(state.inventory[item.id]>0))return {ok:false,message:'Primero compra el mueble y selecciónalo en Mis cosas.'};
  const box=footprint(item,x,bottom);if(!fits(room,box,null,state))return {ok:false,message:`Necesita ${box.w} × ${box.h} tiles libres. No puede solaparse con muebles, bloques o la puerta.`};
  const f={id:state.nextId++,catalogId:item.id,...box,state:0,mirror:false,door:item.interaction==='door'};state.inventory[item.id]--;if(!state.inventory[item.id])delete state.inventory[item.id];room.furniture.push(f);return {ok:true,item:f,message:'Mueble colocado.'};
}
export function moveItem(room,f,item,x,bottom,state=null){const box=footprint(item,x,bottom);if(!fits(room,box,f.id,state))return {ok:false,message:'Ese espacio no tiene todos los tiles libres.'};Object.assign(f,box);return {ok:true,message:'Mueble movido.'};}
export function pickupItem(state,room,id){const index=room.furniture.findIndex(f=>f.id===id);if(index<0)return {ok:false,message:'No se encontró el mueble.'};const [f]=room.furniture.splice(index,1);state.inventory[f.catalogId]=(state.inventory[f.catalogId]||0)+1;if(state.player.seated?.id===id)state.player.seated=null;if(state.player.pendingUse?.id===id)state.player.pendingUse=null;return {ok:true,message:'Mueble recogido en Mis cosas.'};}
export function applyMaterial(state,room,item,x,y,mode='build'){
  if(!item?.block||!state.materials.includes(item.id))return {ok:false,message:'Compra este bloque en Construcción antes de usarlo.'};
  if(mode==='background'){room.background=item.id;return {ok:true,message:'Material de la pared de fondo cambiado.'};}
  const w=Math.max(1,item.spanW),h=Math.max(1,item.spanH);const box={x,y:y-h+1,w,h};
  if(!blockFits(state,room,box))return {ok:false,message:'El bloque necesita tiles libres de zonas compradas.'};
  for(const hit of blockHits(state,room,box))hit.room.blocks=hit.room.blocks.filter(b=>b!==hit.block);
  room.blocks??=[];room.blocks.push({catalogId:item.id,...box});paintBlock(state,room,box,item.id);
  return {ok:true,message:'Bloque colocado.'};
}
export function demolish(room,x,y,state=null){const d=doorList(room).find(d=>intersects({x,y,w:1,h:1},d));if(d){for(let yy=d.y;yy<d.y+d.h;yy++)for(let xx=d.x;xx<d.x+d.w;xx++)room.structure[`${xx},${yy}`]=null;if(room.door===d)room.door=null;else room.rightDoor=null;return {ok:true,message:'Puerta retirada.'};}if(furnitureOverlaps(state,room,{x,y,w:1,h:1}))return {ok:false,message:'Recoge el mueble desde su menú antes de demoler.'};if(x<0||y<0||x>=OUTER_COLS||y>=OUTER_ROWS)return {ok:false,message:'Selecciona un tile de tu cuarto.'};const hit=blockHits(state,room,{x,y,w:1,h:1})[0];if(hit){paintBlock(state,hit.room,hit.block,null);hit.room.blocks=hit.room.blocks.filter(b=>b!==hit.block);}else room.structure[`${x},${y}`]=null;return {ok:true,message:'Bloque demolido.'};}
export function installDoor(room,x,bottom,state=null){if(![0,OUTER_COLS-DOOR_W,OUTER_COLS-1].includes(x)||!Number.isInteger(bottom)||bottom<DOOR_H||bottom>ROOM_ROWS)return {ok:false,message:'Pon la puerta en el borde izquierdo o derecho de la sala (2 × 4 bloques).'};const box=makeDoor(x===0?'left':'right',bottom);if(furnitureOverlaps(state,room,box)||blockHits(state,room,box).length)return {ok:false,message:'Ese borde está ocupado. Demuele los bloques antes de instalar la puerta.'};if(x===0)room.door=box;else room.rightDoor=box;return {ok:true,message:'Puerta instalada en el borde.'};}

export function useDoor(state,room,door){
  if(!doorList(room).includes(door))return {ok:false,message:'Puerta no disponible.'};
  const closing=door.open!==false;
  door.open=!closing;
  const neighbor=roomAt(state,room.floor,room.col+(door.x===0?-1:1));
  const partner=neighbor&&(door.x===0?neighbor.rightDoor:neighbor.door);if(partner)partner.open=door.open;
  return {ok:true,message:door.open?'Puerta abierta.':'Puerta cerrada.'};
}
export function useFurniture(state,room,f,item,atX=null){
  if(!room.furniture.includes(f)||!item)return {ok:false,message:'Mueble no disponible.'};
  if(item.seat||item.bed){
    const family=item.family||item.native?.split('*')[0],slots=['bed_trad','bed_polyfon'].includes(family)?[.29,.71]:['sofa_silo','bench_armas'].includes(family)?[.27,.73]:[.5];
    const width=Math.min(f.w*TILE,item.renderWidth||item.frontFrame?.w||f.w*TILE),offset=(f.w*TILE-width)/2,position=Number.isFinite(atX)?atX:state.player.roomId===room.id?state.player.x:f.x+f.w/2;
    const slot=slots.reduce((a,b)=>Math.abs(f.x+(offset+width*a)/TILE-position)<=Math.abs(f.x+(offset+width*b)/TILE-position)?a:b),destination=f.x+(offset+width*slot)/TILE;
    const destinationRoom=roomAt(state,room.floor,room.col+Math.floor(destination/OUTER_COLS)),localX=destination%OUTER_COLS;
    const result=requestWalk(state,destinationRoom,localX);if(!result.ok)return result;if(state.player.journey?.steps.length)state.player.journey.steps.at(-1).targetX=localX;else state.player.targetX=localX;
    state.player.pendingUse={id:f.id,roomId:destinationRoom.id,furnitureRoomId:room.id,bed:!!item.bed,slot};return {ok:true,message:item.bed?'Tu keko va a descansar.':'Tu keko va a sentarse.'};
  }
  const states=item.states?.length?item.states:[0];
  if(item.interaction==='vending'){if(states.length>1)f.state=states[(Math.max(0,states.indexOf(f.state))+1)%states.length];state.player.handItem=item.givenItem||'Objeto';state.player.handItemId=({'Café':41,'Rosa':1000,'Girasol':1002,'Libro':1003})[state.player.handItem]||41;return {ok:true,message:`Has recibido: ${state.player.handItem}.`};}
  if(states.length<2)return {ok:false,message:'Este furni es decorativo.'};
  f.state=states[(Math.max(0,states.indexOf(f.state))+1)%states.length];
  return {ok:true,message:item.interaction==='door'?(f.state?'Puerta abierta.':'Puerta cerrada.'):'Estado del furni cambiado.'};
}

// The owner never receives an automatic route. Only a click calls requestWalk.
// All placed furniture, blocks and doors belong to the backdrop. The actor's
// foreground walking lane is independent of the placement occupancy grid.
export function walkable(room,x){return !!room&&Number.isFinite(x);}
function clearWalk(room,from,to){return walkable(room,from)&&walkable(room,to);}
export function requestWalk(state,room,x){
  if(!state.rooms.includes(room)||!Number.isFinite(x))return {ok:false,message:'Selecciona una sala comprada.'};
  const p=state.player,current=state.rooms.find(r=>r.id===p.roomId)||state.rooms[0],street=room.floor===0&&room.col===0;
  p.seated=null;p.pendingUse=null;
  const target=Math.max(street?-12:.5,Math.min(OUTER_COLS-.5,Math.floor(x)+.5));
  if(room.id===current.id){if(!clearWalk(room,p.x,target,street))return {ok:false,message:'No se pudo trazar el recorrido.'};p.targetX=target;p.journey=null;}
  else{
    if(room.floor===current.floor){
      const direction=Math.sign(room.col-current.col),steps=[],exit=direction>0?OUTER_COLS+.5:-.5,entry=direction>0?.5:OUTER_COLS-.5;let previous=current;
      for(let col=current.col+direction;direction>0?col<=room.col:col>=room.col;col+=direction){const next=roomAt(state,room.floor,col);if(!next)return {ok:false,message:'Primero compra las salas que conectan ese recorrido.'};const destination=col===room.col?target:exit;if(!clearWalk(next,entry,destination,next.floor===0&&next.col===0))return {ok:false,message:'No se pudo trazar el recorrido.'};steps.push({roomId:next.id,x:entry,targetX:destination});previous=next;}
      if(!clearWalk(current,p.x,exit,current.floor===0&&current.col===0))return {ok:false,message:'No se pudo trazar el recorrido.'};p.targetX=exit;p.journey={steps};
    }else{
      const sourceDoor=doorList(current)[0]||makeDoor(),destinationDoor=doorList(room)[0]||makeDoor();const exit=sourceDoor.x===0?1.5:ROOM_COLS+.5,entry=destinationDoor.x===0?1.5:ROOM_COLS+.5;if(!clearWalk(current,p.x,exit,current.floor===0&&current.col===0)||!clearWalk(room,entry,target,street))return {ok:false,message:'No se pudo trazar el recorrido.'};p.targetX=exit;p.journey={steps:[{roomId:room.id,x:entry,targetX:target}]};
    }
  }
  return {ok:true,message:''};
}
export function updatePlayer(state,seconds){
  const p=state.player;if(!p||state.paused||!Number.isFinite(seconds)||seconds<=0)return false;
  let distance=p.targetX-p.x;p.moving=Math.abs(distance)>.015;
  if(!p.moving){p.x=p.targetX;if(p.journey?.steps.length){const step=p.journey.steps.shift(),next=state.rooms.find(r=>r.id===step.roomId);if(next){p.roomId=next.id;p.x=step.x;p.targetX=step.targetX;}if(!p.journey.steps.length)p.journey=null;return true;}if(p.pendingUse){const target=state.rooms.find(r=>r.id===(p.pendingUse.furnitureRoomId||p.pendingUse.roomId))?.furniture.find(f=>f.id===p.pendingUse.id);if(target&&p.roomId===p.pendingUse.roomId)p.seated=p.pendingUse;p.pendingUse=null;return true;}return false;}
  const room=state.rooms.find(r=>r.id===p.roomId);if(!room||!clearWalk(room,p.x,p.targetX,room.floor===0&&room.col===0)){p.targetX=p.x;p.moving=false;p.journey=null;return true;}
  p.left=distance<0;const step=Math.min(Math.abs(distance),Math.min(.1,seconds)*2.8);p.x+=Math.sign(distance)*step;if(Math.abs(p.targetX-p.x)<.015){p.x=p.targetX;p.moving=false;}return true;
}
export function advancePlayer(state,seconds){
  // Background tabs reduce animation frames. Consume elapsed walking time in
  // bounded steps so an explicit route still reaches its seat/bed promptly.
  if(!Number.isFinite(seconds)||seconds<=0)return false;let remaining=Math.min(5,seconds),changed=false;
  while(remaining>1e-8){const step=Math.min(.1,remaining),updated=updatePlayer(state,step);changed=updated||changed;remaining-=step;if(!updated)break;}return changed;
}
export function roomStats(room,catalog){let beds=0,decor=0;for(const f of room.furniture){const e=catalog.get(f.catalogId);if(e?.bed)beds++;decor+=e?.price||0;}return {capacity:Math.min(20,beds*2),rate:Math.round(32+room.level*8+Math.min(160,decor/80)),value:roomPrice(room.floor,room.col)+decor};}
export function stats(state,catalog){let capacity=0,income=0,value=0;for(const r of state.rooms){const s=roomStats(r,catalog);capacity+=s.capacity;income+=s.capacity*s.rate*1.1;value+=s.value;}return {capacity,income:Math.round(income),value:Math.round(value),occupancy:state.guests.filter(g=>g.phase!=='leaving').length};}
export function upgradeRoom(state,room){const price=room.level*300;if(room.level>=5)return {ok:false,message:'Nivel máximo.'};if(state.credits<price)return {ok:false,message:`Necesitas ${price} créditos.`};state.credits-=price;room.level++;return {ok:true,message:'Cuarto mejorado.'};}
export function advance(state,seconds,catalog,random=Math.random){
  // Hotel revenue is accounted for without creating autonomous room actors.
  state.guests=[];
  if(state.paused||!Number.isFinite(seconds)||seconds<=0)return [];
  const dt=Math.min(seconds,120);state.elapsed+=dt;
  state.profitRemainder=(state.profitRemainder||0)+stats(state,catalog).income*dt/60*.65;
  const amount=Math.floor(state.profitRemainder);state.profitRemainder-=amount;
  state.credits+=amount;state.earned+=amount;return [];
}

export function settleOffline(state,now,catalog){const seconds=Math.max(0,(now-state.lastSaved)/1000);if(state.paused||seconds<120)return 0;const duration=Math.min(seconds,14400),amount=Math.floor(stats(state,catalog).income*duration/60*.65);state.credits+=amount;state.earned+=amount;state.elapsed+=duration;state.lastSaved=now;state.guests=[];return amount;}
const safeInt=(value,min,max,fallback=min)=>Number.isInteger(value)&&value>=min&&value<=max?value:fallback;
export function restoreGame(raw,catalog,now=Date.now()){
  if(!raw||![1,2,3].includes(raw.version))throw Error('Partida incompatible.');const s=newGame(now);
  for(const key of ['credits','earned','served','elapsed'])s[key]=safeInt(Math.floor(raw[key]),0,1e12,key==='credits'?5000:0);
  s.profitRemainder=Number.isFinite(raw.profitRemainder)?Math.max(0,Math.min(.999999,raw.profitRemainder)):0;
  s.paused=!!raw.paused;s.lastSaved=Number.isFinite(raw.lastSaved)?Math.min(now,Math.max(0,raw.lastSaved)):now;
  if(raw.version===1){for(const old of raw.rooms||[])for(const f of old.furniture||[])if(catalog.has(f.catalogId)&&!catalog.get(f.catalogId).block)s.inventory[f.catalogId]=(s.inventory[f.catalogId]||0)+1;return s;}
  if(!Array.isArray(raw.rooms)||!raw.rooms.length||raw.rooms.length>COLS*MAX_FLOORS)throw Error('Distribución inválida.');
  s.inventory={};for(const [key,count] of Object.entries(raw.inventory||{})){const id=Number(key);if(catalog.has(id)&&!catalog.get(id).block&&safeInt(count,1,1000000,0))s.inventory[id]=count;}
  s.materials=[...new Set([...STARTER_MATERIALS,...(Array.isArray(raw.materials)?raw.materials:[]).filter(id=>catalog.get(id)?.block)])];
  const offset=raw.version===2?raw.rooms.reduce((min,r)=>Math.min(min,r.col),COLS):0;
  const occupied=new Set();let nextId=1;
  s.rooms=raw.rooms.map(r=>{const col=r.col-offset;if(!validSlot(r.floor,col)||occupied.has(roomKey(r.floor,col)))throw Error('Cuartos duplicados o fuera del edificio.');occupied.add(roomKey(r.floor,col));const room=makeRoom(nextId++,r.floor,col);room.background=catalog.get(r.background)?.block&&!(raw.version===2&&r.background===EARTH_ID)?r.background:BACKGROUND_ID;room.level=safeInt(r.level,1,5,1);if(r.showroom===true)room.showroom=true;
    room.structure={};for(const [key,id] of Object.entries(r.structure||{}).slice(0,OUTER_ROWS*OUTER_COLS)){if(!/^\d+,\d+$/.test(key))continue;const [x,y]=key.split(',').map(Number);if(x<OUTER_COLS&&y<OUTER_ROWS&&(id===null||catalog.get(id)?.block&&s.materials.includes(id)))room.structure[key]=raw.version===2&&id===EARTH_ID?(y===OUTER_ROWS-1?FLOOR_ID:WALL_ID):id;}
    room.door=null;if(r.door){room.door=makeDoor(raw.version===2||r.door.x===0?'left':'right',safeInt(r.door.y+(r.door.h||3)-1,DOOR_H,ROOM_ROWS,ROOM_ROWS));room.door.open=r.door.open!==false;}
    if(raw.version===3&&r.rightDoor){room.rightDoor=makeDoor('right',safeInt(r.rightDoor.y+(r.rightDoor.h||3)-1,DOOR_H,ROOM_ROWS,ROOM_ROWS));room.rightDoor.open=r.rightDoor.open!==false;}
    room.blocks=[];

    return room;});
  if(raw.layoutVersion!==2)for(const room of s.rooms){
    // Old automatic connectors become inventory units; placed furniture and
    // owner-built construction remain untouched during the layout migration.
    for(const key of ['door','rightDoor'])if(room[key]&&!(room.floor===0&&room.col===0&&key==='door')){const id=room[key].catalogId||DOOR_ID;s.inventory[id]=(s.inventory[id]||0)+1;room[key]=null;}
  }
  for(let i=0;i<s.rooms.length;i++){const room=s.rooms[i];
    for(const b of (Array.isArray(raw.rooms[i].blocks)?raw.rooms[i].blocks:[]).slice(0,OUTER_ROWS*OUTER_COLS)){
      const e=catalog.get(b.catalogId);if(!e?.block||!s.materials.includes(e.id))continue;const box={x:b.x,y:b.y,w:e.spanW,h:e.spanH};if(!blockFits(s,room,box,null,false))continue;
      let valid=true;for(let x=box.x;x<box.x+box.w;x++){const owner=roomAt(s,room.floor,room.col+Math.floor(x/OUTER_COLS));for(let y=box.y;y<box.y+box.h;y++)if(owner.structure[`${x%OUTER_COLS},${y}`]!==e.id)valid=false;}
      if(valid)room.blocks.push({catalogId:e.id,...box});
    }
  }
  for(let i=0;i<s.rooms.length;i++){const room=s.rooms[i],r=raw.rooms[i];
    for(const f of (Array.isArray(r.furniture)?r.furniture:[]).slice(0,OUTER_COLS*(OUTER_ROWS-1))){const e=catalog.get(f.catalogId);if(!e||e.block)continue;const size=itemSize(e),box={x:f.x,y:f.y,...size};if(fits(room,box,null,s))room.furniture.push({id:nextId++,catalogId:e.id,...box,state:e.states?.includes(f.state)?f.state:0,mirror:!!f.mirror,door:e.interaction==='door'});else s.inventory[e.id]=(s.inventory[e.id]||0)+1;}
  }
  if(raw.showroom?.version===1&&Number.isInteger(raw.showroom.startCol)&&Number.isInteger(raw.showroom.endCol)&&raw.showroom.startCol>=0&&raw.showroom.endCol<COLS)s.showroom={version:1,startCol:raw.showroom.startCol,endCol:raw.showroom.endCol,count:safeInt(raw.showroom.count,0,100000)};
  s.guests=[];
  const playerIndex=raw.rooms.findIndex(r=>r.id===raw.player?.roomId),playerRoom=s.rooms[playerIndex]||s.rooms.find(r=>r.floor===0&&r.col===0)||s.rooms[0];const px=Number(raw.player?.x),minX=playerRoom.floor===0&&playerRoom.col===0?-12:.5;const x=Number.isFinite(px)?Math.max(minX,Math.min(OUTER_COLS-.5,px)):2.5;
  s.player={roomId:playerRoom.id,x,targetX:x,look:safeInt(raw.player?.look,0,11,0),left:!!raw.player?.left,moving:false,journey:null};s.nextId=nextId+1;return s;
}

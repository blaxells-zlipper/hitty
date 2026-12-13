import {TILE,OUTER_COLS,OUTER_ROWS,materialAt,intersects,doorList,fits,roomAt,furnitureOverlaps,blockHits,blockFits,paintBlock} from './engine.js?v=hotel22';

// Selection references live objects only while the menu/placement tool is open.
export const selectionKey=e=>`${e.roomId}:${e.kind}:${e.kind==='shell'?`${e.x},${e.y}`:e.kind==='door'?e.target.edge:e.kind==='furniture'?e.target.id:`${e.x},${e.y}`}`;
export function roomObjects(room,state=null){
  const out=[],add=(kind,target)=>out.push({roomId:room.id,kind,target,...target});
  for(const f of room.furniture)add('furniture',f);
  for(const b of room.blocks||[])add('block',b);
  for(const d of doorList(room))add('door',d);
  for(let y=0;y<OUTER_ROWS;y++)for(let x=0;x<OUTER_COLS;x++){
    const catalogId=materialAt(room,x,y);
    if(catalogId!==null&&!blockHits(state,room,{x,y,w:1,h:1}).length)add('shell',{x,y,w:1,h:1,catalogId});
  }
  return out;
}
export function objectAt(hit){if(hit.block&&hit.blockRoom)return {roomId:hit.blockRoom.id,kind:'block',target:hit.block,...hit.block};if(hit.item&&hit.itemRoom)return roomObjects(hit.itemRoom).find(e=>e.kind==='furniture'&&e.target.id===hit.item.id)||null;if(!hit.room)return null;return roomObjects(hit.room,hit.state).find(e=>intersects(e,{x:hit.tx,y:hit.ty,w:1,h:1}))||null;}
export function worldBox(state,e){const r=state.rooms.find(r=>r.id===e.roomId);return {x:(r.col*OUTER_COLS+e.x)*TILE,y:(-r.floor*OUTER_ROWS+e.y)*TILE,w:e.w*TILE,h:e.h*TILE};}
export function objectsInRect(state,rect){return state.rooms.flatMap(room=>{
  const roomBox={x:room.col*OUTER_COLS*TILE,y:-room.floor*OUTER_ROWS*TILE,w:OUTER_COLS*TILE*2,h:OUTER_ROWS*TILE};
  return intersects(roomBox,rect)?roomObjects(room,state).filter(e=>intersects(worldBox(state,e),rect)):[];
});}
export function equalVisibleObjects(state,source,viewport,radius=320){const center=worldBox(state,source),cx=center.x+center.w/2,cy=center.y+center.h/2;return objectsInRect(state,viewport).filter(e=>e.kind===source.kind&&e.catalogId===source.catalogId&&Math.hypot(worldBox(state,e).x+e.w*TILE/2-cx,worldBox(state,e).y+e.h*TILE/2-cy)<=radius);}
function cloneRoom(r){return {...r,structure:{...r.structure},blocks:[...(r.blocks||[])],furniture:[...r.furniture]};}
function validSelection(state,entries){const keys=new Set();return entries.length&&entries.every(e=>{const r=state.rooms.find(r=>r.id===e.roomId),key=selectionKey(e);if(!r||keys.has(key))return false;keys.add(key);return e.kind==='furniture'?r.furniture.some(f=>f.id===e.target.id):e.kind==='block'?r.blocks.includes(e.target):e.kind==='door'?doorList(r).includes(e.target):materialAt(r,e.x,e.y)===e.catalogId;});}
function remove(room,e,state=null,editRoom=r=>r){
  if(e.kind==='furniture')room.furniture=room.furniture.filter(f=>f.id!==e.target.id);
  else if(e.kind==='door'){if(room.door===e.target)room.door=null;else if(room.rightDoor===e.target)room.rightDoor=null;}
  else if(e.kind==='block')room.blocks=room.blocks.filter(b=>b!==e.target);
  if(e.kind!=='furniture')paintBlock(state,room,e,null,editRoom);
}
export function selectionPlan(state,entries,destination,tx,bottom){
  if(!validSelection(state,entries)||!state.rooms.includes(destination))return null;
  const first=entries[0],origin=worldBox(state,first),dx=destination.col*OUTER_COLS+tx-origin.x/TILE,dy=-destination.floor*OUTER_ROWS+bottom-(origin.y/TILE+first.h-1),rooms=new Map(),moves=[];
  const draft=r=>{if(!rooms.has(r.id))rooms.set(r.id,cloneRoom(r));return rooms.get(r.id);};
  for(const e of entries){const room=state.rooms.find(r=>r.id===e.roomId);if(!room)return null;remove(draft(room),e,state,draft);}
  for(const e of entries){
    const b=worldBox(state,e),wx=b.x/TILE+dx,wy=b.y/TILE+dy,col=Math.floor(wx/OUTER_COLS),floor=-Math.floor(wy/OUTER_ROWS),room=roomAt(state,floor,col);
    if(!room)return null;const r=draft(room),box={x:wx-col*OUTER_COLS,y:wy+floor*OUTER_ROWS,w:e.w,h:e.h};
    if(box.x<0||box.y<0||(e.kind==='door'&&box.x+box.w>OUTER_COLS)||box.y+box.h>OUTER_ROWS)return null;
    const target={...e.target,...box};
    if(e.kind==='furniture'){if(!fits(r,box,null,state,rooms))return null;r.furniture.push(target);}
    else{
      if(!blockFits(state,r,box,rooms,false))return null;
      if(e.kind==='door'){if(![0,OUTER_COLS-e.w].includes(box.x)||box.y<1||box.y+box.h>OUTER_ROWS-1)return null;target.edge=box.x===0?'left':'right';r[box.x===0?'door':'rightDoor']=target;}
      else {if(e.kind==='block')r.blocks.push(target);paintBlock(state,r,box,e.catalogId,draft);}
    }
    moves.push({...e,roomId:room.id,...box,target});
  }
  return {rooms,moves};
}
function clearPosture(state,entries){if(entries.some(e=>e.kind==='furniture'&&(e.target.id===state.player.seated?.id||e.target.id===state.player.pendingUse?.id))){state.player.seated=null;state.player.pendingUse=null;}}
export function moveSelection(state,entries,room,x,bottom){const plan=selectionPlan(state,entries,room,x,bottom);if(!plan)return {ok:false,message:'Todos los objetos deben caber en tiles libres de salas compradas.'};for(const [id,draft] of plan.rooms){const original=state.rooms.find(r=>r.id===id);for(const key of ['structure','blocks','furniture','door','rightDoor'])original[key]=draft[key];}clearPosture(state,entries);return {ok:true,message:`${entries.length} objeto(s) movido(s).`};}
export function pickupSelection(state,entries){if(!validSelection(state,entries))return {ok:false,message:'Selecciona un objeto disponible.'};for(const e of entries){const room=state.rooms.find(r=>r.id===e.roomId);remove(room,e,state);if(e.kind==='furniture'||e.kind==='door')state.inventory[e.catalogId]=(state.inventory[e.catalogId]||0)+1;else if(!state.materials.includes(e.catalogId))state.materials.push(e.catalogId);}clearPosture(state,entries);return {ok:true,message:`${entries.length} objeto(s) recogido(s) en Mis cosas.`};}

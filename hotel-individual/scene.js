import {worldBox,selectionPlan} from './selection.js?v=hotel22';
import {TILE,ROOM_COLS,ROOM_ROWS,OUTER_COLS,OUTER_ROWS,START_COL,COLS,MAX_FLOORS,WALL_ID,FLOOR_ID,BACKGROUND_ID,roomAt,materialAt,roomPrice,canBuyRoom,footprint,fits,intersects,doorList,furnitureOverlaps,blockHits,blockFits} from './engine.js?v=hotel22';
import {drawKeko,postureAnchor} from './furniture.js?v=hotel22';
import {STREET} from './environment.js?v=hotel22';

export const ROOM_W=OUTER_COLS*TILE,ROOM_H=OUTER_ROWS*TILE;
export const roomRect=r=>({x:r.col*ROOM_W,y:-r.floor*ROOM_H,w:ROOM_W,h:ROOM_H});
export function visibleRange(w,h,pan,zoom){
  const x1=-pan.x/zoom,y1=-pan.y/zoom,x2=(w-pan.x)/zoom,y2=(h-pan.y)/zoom;
  return {c0:Math.max(0,Math.floor(x1/ROOM_W)),c1:Math.min(COLS-1,Math.floor(x2/ROOM_W)),f0:Math.max(0,-Math.floor(y2/ROOM_H)),f1:Math.min(MAX_FLOORS-1,-Math.floor(y1/ROOM_H))};
}
const label=(g,value,x,y,size=14,color='#374450',align='left')=>{g.fillStyle=color;g.font=`${size}px Ubuntu,Arial`;g.textAlign=align;g.fillText(value,x,y);};

export class HotelScene{
  constructor(canvas,state,catalog,renderer,kekos){
    this.canvas=canvas;this.g=canvas.getContext('2d');this.state=state;this.catalog=catalog;this.renderer=renderer;this.kekos=kekos;
    this.pan={x:0,y:0};this.zoom=1;this.w=0;this.h=0;this.time=0;this.hover=null;this.tool=null;this.selectedRoomId=state.rooms[0]?.id;this.selectedItemId=null;this.effects=[];this.visibleCount=0;
    this.reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;this.observer=new ResizeObserver(()=>this.resize());this.observer.observe(canvas);this.resize();
  }
  resize(){
    const box=this.canvas.getBoundingClientRect(),fit=!this.w||Math.abs(box.width-this.w)>100;
    this.w=box.width;this.h=box.height;this.dpr=Math.min(2,devicePixelRatio||1);this.canvas.width=Math.round(this.w*this.dpr);this.canvas.height=Math.round(this.h*this.dpr);
    if(fit)this.focus(this.state.rooms.find(r=>r.id===this.selectedRoomId)||this.state.rooms[0]);
  }
  focus(room){
    const r=roomRect(room);this.zoom=Math.max(.25,Math.min(1.3,(this.w-130)/(ROOM_W*1.35),(this.h-145)/(ROOM_H*1.5)));
    this.pan.x=room.col===0?Math.max(90,Math.min(280,this.w*.23)):this.w/2-(r.x+r.w/2)*this.zoom;
    this.pan.y=this.h*.56-(r.y+r.h/2)*this.zoom;this.selectedRoomId=room.id;
  }
  clampPan(){
    const minX=-COLS*ROOM_W,maxX=18*TILE,minY=-ROOM_H,maxY=MAX_FLOORS*ROOM_H;
    this.pan.x=Math.max(minX*this.zoom+this.w/2,Math.min(maxX*this.zoom+this.w/2,this.pan.x));
    this.pan.y=Math.max(minY*this.zoom+this.h/2,Math.min(maxY*this.zoom+this.h/2,this.pan.y));
  }
  zoomBy(factor,x=this.w/2,y=this.h/2){const before=this.zoom;this.zoom=Math.max(.18,Math.min(2.5,this.zoom*factor));this.pan.x=x-(x-this.pan.x)*this.zoom/before;this.pan.y=y-(y-this.pan.y)*this.zoom/before;this.clampPan();}
  world(x,y){return {x:(x-this.pan.x)/this.zoom,y:(y-this.pan.y)/this.zoom};}
  locate(x,y){
    const point=this.world(x,y),col=Math.floor(point.x/ROOM_W),floor=-Math.floor(point.y/ROOM_H),room=roomAt(this.state,floor,col),r=roomRect({floor,col}),tx=Math.floor((point.x-r.x)/TILE),ty=Math.floor((point.y-r.y)/TILE);
    let item,itemRoom;for(const source of [room,roomAt(this.state,floor,col-1)]){if(!source)continue;const sx=tx+(col-source.col)*OUTER_COLS;item=source.furniture.find(f=>intersects({x:sx,y:ty,w:1,h:1},f));if(item){itemRoom=source;break;}}
    const blockHit=room&&blockHits(this.state,room,{x:tx,y:ty,w:1,h:1})[0];
    return {state:this.state,point,col,floor,room,tx,ty,item,itemRoom,block:blockHit?.block,blockRoom:blockHit?.room,door:room&&doorList(room).find(d=>intersects({x:tx,y:ty,w:1,h:1},d))};
  }
  payment(event){const room=this.state.rooms.find(r=>r.id===event.roomId);if(room)this.effects.push({roomId:room.id,amount:event.amount,life:2.5});}
  draw(dt){
    this.time+=Math.min(.1,dt);const g=this.g;
    g.setTransform(this.dpr,0,0,this.dpr,0,0);const sky=g.createLinearGradient(0,0,0,this.h);sky.addColorStop(0,'#8ebacb');sky.addColorStop(1,'#d7e1dc');g.fillStyle=sky;g.fillRect(0,0,this.w,this.h);
    g.save();g.translate(this.pan.x,this.pan.y);g.scale(this.zoom,this.zoom);g.imageSmoothingEnabled=false;this.street(g);
    const foundationLeft=Math.max(0,-this.pan.x/this.zoom),foundationWidth=(this.w-this.pan.x)/this.zoom-foundationLeft,foundationHeight=(this.h-this.pan.y)/this.zoom-ROOM_H;
    if(foundationWidth>0&&foundationHeight>0)this.renderer.pattern(g,WALL_ID,foundationLeft,ROOM_H,foundationWidth,foundationHeight);
    const range=visibleRange(this.w,this.h,this.pan,this.zoom);this.visibleCount=0;
    for(let floor=range.f0;floor<=range.f1;floor++)for(let col=range.c0;col<=range.c1;col++){
      this.visibleCount++;const room=roomAt(this.state,floor,col),r=roomRect({floor,col});if(room)this.room(g,room,r);else this.vacant(g,floor,col,r);
    }

    // Objects may cross an unlocked join, so they render once above all zone
    // backdrops instead of being clipped to the zone holding their anchor.
    for(let floor=range.f0;floor<=range.f1;floor++)for(let col=Math.max(0,range.c0-1);col<=range.c1;col++){
      const room=roomAt(this.state,floor,col);if(!room)continue;const r=roomRect(room);
      for(const b of room.blocks||[]){const item=this.catalog.get(b.catalogId);if(item)this.renderer.draw(g,item,r.x+b.x*TILE,r.y+b.y*TILE,b.w*TILE,b.h*TILE);}
      for(const f of room.furniture){const item=this.catalog.get(f.catalogId);if(item)this.renderer.draw(g,item,r.x+f.x*TILE,r.y+f.y*TILE,f.w*TILE,f.h*TILE,f.id===this.selectedItemId,f.state,this.time);}
    }
    if(this.tool&&this.hover?.room)this.preview(g,this.hover.room,roomRect(this.hover.room));
    this.player(g);
    g.strokeStyle='#eecb61';g.lineWidth=1.5;g.setLineDash([4,3]);
    for(const e of this.selection||[]){const b=worldBox(this.state,e);g.strokeRect(b.x+1,b.y+1,b.w-2,b.h-2);}
    g.setLineDash([]);
    if(this.selectionRect){const b=this.selectionRect;g.fillStyle='#9ecaff24';g.fillRect(b.x,b.y,b.w,b.h);g.strokeStyle='#c8e0ff';g.strokeRect(b.x,b.y,b.w,b.h);}
    for(const effect of this.effects){effect.life-=dt;const room=this.state.rooms.find(r=>r.id===effect.roomId);if(!room)continue;const r=roomRect(room);g.globalAlpha=Math.max(0,Math.min(1,effect.life));label(g,`+${effect.amount}`,r.x+r.w/2,r.y+100-(2.5-effect.life)*18,19,'#d8b035','center');g.globalAlpha=1;}
    this.effects=this.effects.filter(e=>e.life>0);g.restore();
  }
  street(g){
    const left=Math.max(-900,-this.pan.x/this.zoom-32),right=Math.min(0,(this.w-this.pan.x)/this.zoom);if(left>=right)return;
    const ground=ROOM_ROWS*TILE+TILE;
    const roadY=ground+STREET.sidewalkHeight;
    this.renderer.pattern(g,STREET.pavement,left,ground,right-left,STREET.sidewalkHeight);
    this.renderer.pattern(g,STREET.pavement,left,roadY+STREET.roadHeight,right-left,4000);
    this.renderer.streetSurface(g,STREET.road,left,roadY,right-left,STREET.roadHeight,STREET.roadState);
    this.renderer.streetSurface(g,STREET.crossing,-150,roadY,64,STREET.roadHeight,0,true);
    for(const object of STREET.objects){const item=this.catalog.get(object.catalogId);if(item)this.renderer.draw(g,item,object.x,object.bottom-object.h,object.w,object.h,false,0,this.time);}
  }
  vacant(g,floor,col,r){
    this.renderer.pattern(g,BACKGROUND_ID,r.x,r.y,r.w,r.h);
    this.shell(g,null,r);g.fillStyle='#22313d75';g.fillRect(r.x,r.y,r.w,r.h);
    const hovered=this.hover?.floor===floor&&this.hover?.col===col;
    if(hovered&&canBuyRoom(this.state,floor,col)){g.fillStyle='#f4f5dc25';g.fillRect(r.x,r.y,r.w,r.h);label(g,'Desbloquear zona',r.x+r.w/2,r.y+r.h/2,19,'#f5f5df','center');label(g,`${roomPrice(floor,col)} créditos`,r.x+r.w/2,r.y+r.h/2+29,14,'#e3e4d8','center');}
  }
  shell(g,room,r){
    // Merge adjacent structural cells into continuous surfaces. Drawing each
    // bitmap separately at fractional camera zoom creates visible hairlines.
    const cells=Array.from({length:OUTER_ROWS},(_,y)=>Array.from({length:OUTER_COLS},(_,x)=>
      room&&blockHits(this.state,room,{x,y,w:1,h:1}).length?null:room?materialAt(room,x,y):
      y===OUTER_ROWS-1?FLOOR_ID:null));
    for(let y=0;y<OUTER_ROWS;y++)for(let x=0;x<OUTER_COLS;x++){
      const id=cells[y][x];if(id===null)continue;let w=1,h=1;
      while(x+w<OUTER_COLS&&cells[y][x+w]===id)w++;
      while(y+h<OUTER_ROWS&&cells[y+h].slice(x,x+w).every(v=>v===id))h++;
      for(let yy=y;yy<y+h;yy++)for(let xx=x;xx<x+w;xx++)cells[yy][xx]=null;
      this.renderer.pattern(g,id,r.x+x*TILE,r.y+y*TILE,w*TILE,h*TILE);
    }
  }
  door(g,room,r){
    for(const d of doorList(room)){
      const x=r.x+d.x*TILE,y=r.y+d.y*TILE,item=this.catalog.get(d.catalogId||1494610);if(!item)continue;
      const head=d.h*TILE-(item.renderHeight||d.h*TILE),wallX=d.edge==='left'?0:OUTER_COLS-1,cap=materialAt(room,wallX,d.y-1);
      if(head>0&&cap!==null)this.renderer.pattern(g,cap,r.x+wallX*TILE,y,TILE,head);
      this.renderer.draw(g,item,x+(d.edge==='left'?-8:8),y,d.w*TILE,d.h*TILE,false,d.open===false?0:1,this.time);
    }
  }
  room(g,room,r){
    g.save();g.beginPath();g.rect(r.x,r.y,r.w,r.h);g.clip();this.renderer.pattern(g,room.background,r.x,r.y,r.w,r.h);
    this.shell(g,room,r);this.door(g,room,r);
    if(this.tool&&(this.selectedRoomId===room.id||this.hover?.room?.id===room.id)){
      g.strokeStyle='#333e4b24';g.lineWidth=.7;
      for(let x=0;x<=OUTER_COLS;x++){g.beginPath();g.moveTo(r.x+x*TILE,r.y);g.lineTo(r.x+x*TILE,r.y+r.h);g.stroke();}
      for(let y=0;y<=OUTER_ROWS;y++){g.beginPath();g.moveTo(r.x,r.y+y*TILE);g.lineTo(r.x+r.w,r.y+y*TILE);g.stroke();}
    }
    g.restore();
  }
  preview(g,room,r){
    const tool=this.tool,hit=this.hover;
    if(tool.kind==='selection'){
      const plan=selectionPlan(this.state,tool.entries,room,hit.tx,hit.ty),source=tool.entries[0],origin=worldBox(this.state,source),dx=r.x+hit.tx*TILE-origin.x,dy=r.y+hit.ty*TILE-(origin.y+(source.h-1)*TILE);
      for(const e of tool.entries){const old=worldBox(this.state,e),b={x:old.x+dx,y:old.y+dy,w:old.w,h:old.h};g.fillStyle=plan?'#90c26c55':'#ef6c6055';g.fillRect(b.x,b.y,b.w,b.h);g.globalAlpha=.6;this.renderer.draw(g,this.catalog.get(e.catalogId),b.x,b.y,b.w,b.h,false,e.target.state||0,this.time);g.globalAlpha=1;}return;
    }
    let box={x:hit.tx,y:hit.ty,w:1,h:1},good=true;
    if(['furniture','move'].includes(tool.kind)){box=footprint(tool.item,hit.tx,hit.ty);good=fits(room,box,tool.kind==='move'?this.selectedItemId:null,this.state);}
    else if(tool.kind==='material'&&tool.mode==='build'){box={x:hit.tx,y:hit.ty-tool.item.spanH+1,w:tool.item.spanW,h:tool.item.spanH};good=blockFits(this.state,room,box);}
    else if(tool.kind==='door'){box={x:hit.tx===0?0:OUTER_COLS-2,y:hit.ty-3,w:2,h:4};good=[0,OUTER_COLS-2,OUTER_COLS-1].includes(hit.tx)&&box.y>=1&&hit.ty<=ROOM_ROWS&&!furnitureOverlaps(this.state,room,box)&&!blockHits(this.state,room,box).length;}
    g.fillStyle=good?'#90c26c45':'#ef6c6045';g.fillRect(r.x+box.x*TILE,r.y+box.y*TILE,box.w*TILE,box.h*TILE);g.strokeStyle=good?'#598c33':'#dd4d3b';g.lineWidth=2;g.strokeRect(r.x+box.x*TILE+1,r.y+box.y*TILE+1,box.w*TILE-2,box.h*TILE-2);
    if(['furniture','move'].includes(tool.kind)||tool.kind==='material'&&tool.mode==='build'){g.globalAlpha=.55;this.renderer.draw(g,tool.item,r.x+box.x*TILE,r.y+box.y*TILE,box.w*TILE,box.h*TILE);g.globalAlpha=1;}
  }
  player(g){
    const p=this.state.player,room=this.state.rooms.find(r=>r.id===p?.roomId);if(!room)return;const r=roomRect(room),seatRoom=p.seated&&(this.state.rooms.find(r=>r.id===p.seated.furnitureRoomId)||room),seat=seatRoom?.furniture.find(f=>f.id===p.seated.id);let x=r.x+p.x*TILE,y=r.y+(ROOM_ROWS+1)*TILE,restScale=1;
    if(seat){const item=this.catalog.get(seat.catalogId),image=this.renderer.image(item,seat.state,this.time);if(image){const anchor=postureAnchor(seat,item,image,p.seated.bed,p.seated.slot),owner=roomRect(seatRoom);x=owner.x+anchor.x;y=owner.y+anchor.y;restScale=anchor.restScale;}}
    if(x<-this.pan.x/this.zoom-100||x>(this.w-this.pan.x)/this.zoom+100||y<-this.pan.y/this.zoom-150||y>(this.h-this.pan.y)/this.zoom+150)return;
    drawKeko(g,this.kekos,x,y,p.look,this.time,p.moving,p.left,!seat,!!seat,!!seat&&p.seated.bed,p.handItemId,restScale);

  }
}

const RELEASE='hotel22';
function loadImage(path){return new Promise((resolve,reject)=>{const image=new Image();image.onload=()=>resolve(image);image.onerror=()=>reject(Error(`No se pudo cargar ${path}`));image.src=`${path}?v=${RELEASE}`;});}
export class FurnitureRenderer{
  constructor(catalog){this.catalog=catalog;this.cache=new Map();this.previews=new Map();}
  async load(){[this.materials,this.furniture,this.shapes,this.native,this.redesign,this.beds]=await Promise.all([loadImage('/hotel/art/construction-atlas.png'),loadImage('/hotel/art/front-furniture.png'),loadImage('/hotel/art/construction-shapes.png'),loadImage('/hotel/art/native-front.png'),loadImage('/hotel/art/front-redesign.png'),loadImage('/hotel/art/beds-front.png')]);}
  image(item,state=0,time=0){const bedFrame=({bed_trad:[0,0,110,96],bed_polyfon:[110,0,104,64]})[item.family],sequence=item.frontStates?.[state]||item.frontStates?.[0]||item.nativeFrames?.[state]||item.nativeFrames?.[0],tick=sequence?Math.floor(time*6)%sequence.length:0,key=`${item.id}:${state}:${tick}`;if(this.cache.has(key))return this.cache.get(key);const frame=item.block?(item.blockFrame||item.tileFrame):bedFrame|| (sequence?sequence[tick]:[item.frontFrame?.x,item.frontFrame?.y,item.frontFrame?.w,item.frontFrame?.h]);if(!frame?.every(Number.isFinite))return null;const [x,y,w,h]=frame,c=document.createElement('canvas');c.width=w;c.height=h;c.getContext('2d').drawImage(item.block?(item.blockFrame?this.shapes:this.materials):bedFrame?this.beds:item.frontStates?this.redesign:sequence?this.native:this.furniture,x,y,w,h,0,0,w,h);this.cache.set(key,c);return c;}
  tile(g,id,x,y,w=32,h=32,alpha=1){const item=this.catalog.get(id),frame=item?.tileFrame;if(!frame)return;g.save();g.globalAlpha*=alpha;g.imageSmoothingEnabled=false;g.drawImage(this.materials,frame[0],frame[1],frame[2],frame[3],x,y,w,h);g.restore();}
  pattern(g,id,x,y,w,h,alpha=1){let entry=this.previews.get(`pattern:${id}`);if(!entry){const item=this.catalog.get(id),tile=document.createElement('canvas');if(!item?.tileFrame)return;tile.width=tile.height=32;this.tile(tile.getContext('2d'),id,0,0);entry=g.createPattern(tile,'repeat');this.previews.set(`pattern:${id}`,entry);}g.save();g.globalAlpha*=alpha;g.translate(x,y);g.fillStyle=entry;g.fillRect(0,0,w,h);g.restore();}
  draw(g,item,x,y,w,h,selected=false,state=0,time=0){const image=this.image(item,state,time);if(!image)return;const scale=Math.min(w/image.width,h/image.height,item.block ? .5 : 1),sw=image.width*scale,sh=image.height*scale;g.imageSmoothingEnabled=false;g.drawImage(image,Math.round(x+(w-sw)/2),Math.round(y+h-sh),sw,sh);if(selected){g.strokeStyle='#eecb61';g.lineWidth=1.5;g.setLineDash([4,3]);g.strokeRect(x+1,y+1,w-2,h-2);g.setLineDash([]);}}
  surface(g,id,x,y,w,h,state=0){const item=this.catalog.get(id),im=item&&this.image(item,state);if(im)g.drawImage(im,x,y,w,h);}
  streetSurface(g,id,x,y,w,h,state=0,crossing=false){
    const item=this.catalog.get(id),im=item&&this.image(item,state);if(!im)return;
    g.save();g.beginPath();g.rect(x,y,w,h);g.clip();const inset=6,sw=im.width-inset*2,sh=im.height-inset*2;
    if(crossing){g.translate(x,y+h);g.rotate(-Math.PI/2);g.drawImage(im,inset,inset,sw,sh,0,0,h,w);}
    else{
      const key=`street:${id}:${state}`;let pattern=this.previews.get(key);
      if(!pattern){const tile=document.createElement('canvas');tile.width=sw;tile.height=sh;tile.getContext('2d').drawImage(im,inset,inset,sw,sh,0,0,sw,sh);pattern=g.createPattern(tile,'repeat');this.previews.set(key,pattern);}
      g.translate(x,y);g.fillStyle=pattern;g.fillRect(0,0,w,h);
    }
    g.restore();
  }
  preview(item){if(!this.previews.has(item.id)){const image=this.image(item);this.previews.set(item.id,image?.toDataURL('image/png')||'');}return this.previews.get(item.id);}
}
export async function loadKekos(){const [front,side,rest,carry]=await Promise.all([loadImage('/hotel/art/kekos.png'),loadImage('/hotel/art/kekos-side.png'),loadImage('/hotel/art/kekos-rest.png'),loadImage('/hotel/art/kekos-carry.png')]);return {front,side,rest,carry};}
export function drawKeko(g,art,x,y,look,time,moving=false,left=false,profile=false,seated=false,resting=false,handItemId=0,restScale=1){
  let frame=resting?0:seated?5:moving?1+Math.floor(time*8)%4:0,row=look%12,image=resting?art.rest:seated?art.front:moving||profile?art.side:art.front;
  const pieceIndex=[41,1000,1002,1003].indexOf(handItemId);
  if(pieceIndex>=0&&!resting){image=art.carry;row+=12*pieceIndex;if(!seated&&!moving&&!profile)frame=6;}
  g.save();g.translate(Math.round(x),Math.round(y));if(resting&&restScale!==1)g.scale(restScale,restScale);if(!seated&&!resting&&(moving||profile)&&left)g.scale(-1,1);g.imageSmoothingEnabled=false;g.drawImage(image,frame*128,row*148,128,148,-64,-132,128,148);g.restore();
}

// Attach the native pelvis/mattress anchors to the actual drawn bitmap, not the
// bottom of its reserved placement rectangle. This also handles raised furnis.
export function postureAnchor(f,item,image,bed=false,slot=bed?.29:.5){
  const scale=Math.min(f.w*32/image.width,f.h*32/image.height,1),w=image.width*scale,h=image.height*scale,left=f.x*32+(f.w*32-w)/2,top=(f.y+f.h)*32-h;
  const family=item.family||item.native?.split('*')[0],surface=bed?({bed_trad:59,bed_polyfon:55})[family]:({sofa_silo:32,chair_silo:27,bench_armas:5})[family];
  return {x:left+w*slot,y:top+(surface??image.height*(bed?.58:.67))*scale+(bed?0:23),restScale:1};
}

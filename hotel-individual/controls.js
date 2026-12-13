// One event path for real mouse/touch input and regression tests.
export function installPointerControls(canvas,{getState,applyTool,cancelTool,clickScene,secondaryClick,selectRectangle,hideMenu,resetSecondary}){
const pointers=new Map();let drag=null,pinch=0;
canvas.onpointerdown=event=>{const {ready,scene,tool,space}=getState();if(!ready||![0,2].includes(event.button))return;const point={x:event.offsetX,y:event.offsetY};pointers.set(event.pointerId,point);canvas.setPointerCapture(event.pointerId);
  if(pointers.size===1){
    const cancelled=event.button===2&&!!tool;if(cancelled){cancelTool();resetSecondary();}
    const brush=!space&&event.button===0&&['material','demolish'].includes(tool?.kind);
    drag={button:event.button,x:point.x,y:point.y,lastX:point.x,lastY:point.y,moved:false,brush,lastCell:null,cancelled};
    if(brush){const hit=scene.locate(point.x,point.y);scene.hover=hit;applyTool(hit,true);drag.lastCell=`${hit.room?.id}:${hit.tx}:${hit.ty}`;}
  }else{if(drag)drag.moved=true;const a=[...pointers.values()];pinch=Math.hypot(a[0].x-a[1].x,a[0].y-a[1].y);}
};
const rectangle=(a,b)=>({x:Math.min(a.x,b.x),y:Math.min(a.y,b.y),w:Math.abs(a.x-b.x),h:Math.abs(a.y-b.y)});
canvas.onpointermove=event=>{const {ready,scene,tool,space}=getState();if(!ready)return;const p={x:event.offsetX,y:event.offsetY};scene.hover=scene.locate(p.x,p.y);if(!pointers.has(event.pointerId))return;pointers.set(event.pointerId,p);
  if(pointers.size===2){const a=[...pointers.values()],distance=Math.hypot(a[0].x-a[1].x,a[0].y-a[1].y);if(pinch)scene.zoomBy(distance/pinch,(a[0].x+a[1].x)/2,(a[0].y+a[1].y)/2);pinch=distance;return;}
  if(!drag||drag.cancelled)return;if(Math.hypot(p.x-drag.x,p.y-drag.y)>5)drag.moved=true;
  if(drag.button===2){if(drag.moved){hideMenu();scene.selectionRect=rectangle(scene.world(drag.x,drag.y),scene.world(p.x,p.y));}}
  else if(drag.brush){const steps=Math.max(1,Math.ceil(Math.hypot(p.x-drag.lastX,p.y-drag.lastY)/Math.max(2,16*scene.zoom)));for(let i=1;i<=steps;i++){const hit=scene.locate(drag.lastX+(p.x-drag.lastX)*i/steps,drag.lastY+(p.y-drag.lastY)*i/steps),key=`${hit.room?.id}:${hit.tx}:${hit.ty}`;if(key!==drag.lastCell){applyTool(hit,false);drag.lastCell=key;}}}
  else if(drag.moved){scene.pan.x+=p.x-drag.lastX;scene.pan.y+=p.y-drag.lastY;scene.clampPan();}
  drag.lastX=p.x;drag.lastY=p.y;
};
function pointerEnd(event){const {scene}=getState();if(!scene)return;pointers.delete(event.pointerId);if(pointers.size)return;const ended=drag;drag=null;pinch=0;
  if(ended&&!ended.cancelled&&event.type!=='pointercancel'){
    if(ended.button===2){if(ended.moved){const rect=scene.selectionRect;if(rect)selectRectangle(rect,event.offsetX,event.offsetY);resetSecondary();}else secondaryClick(event.offsetX,event.offsetY);}
    else if(!ended.moved&&!ended.brush)clickScene(event.offsetX,event.offsetY);
  }
  scene.selectionRect=null;
}
canvas.onpointerup=pointerEnd;canvas.onpointercancel=pointerEnd;canvas.oncontextmenu=event=>event.preventDefault();

}

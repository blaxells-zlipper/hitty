import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {newGame,buyRoom,applyMaterial,placeFromInventory,materialAt,restoreGame,ensureShowroom,roomAt,blockHits,demolish,installDoor} from '../engine.js';
import {objectAt,roomObjects,objectsInRect,moveSelection,pickupSelection,selectionPlan} from '../selection.js';
import {HotelScene,roomRect} from '../scene.js';
const data=JSON.parse(await readFile(new URL('../catalog-v2.json',import.meta.url),'utf8')),catalog=new Map(data.entries.map(e=>[e.id,e]));
const block=data.entries.find(e=>e.block&&e.spanW===2&&e.spanH===2),sofa=data.entries.find(e=>e.native==='sofa_silo');
function fixture(){const s=newGame(),left=s.rooms[0],right=buyRoom(s,0,1).room;s.materials.push(block.id);return {s,left,right};}
test('building and inventory placement target any owned room without moving the avatar',async()=>{
  const {s,right}=fixture(),player=JSON.stringify(s.player);s.inventory[sofa.id]=1;
  assert.ok(applyMaterial(s,right,block,4,2).ok);assert.ok(placeFromInventory(s,right,sofa,10,8).ok);assert.equal(JSON.stringify(s.player),player);
  const app=await readFile(new URL('../app.js',import.meta.url),'utf8');assert.ok(!app.includes('roomId:selectedRoom.id'));assert.ok(!app.includes('tool.roomId'));
});
test('construction spans purchased zones with one anchor and reserves every occupied cell',()=>{
  const {s,left,right}=fixture();assert.ok(applyMaterial(s,left,block,17,5).ok);
  assert.equal(materialAt(left,17,5),block.id);assert.equal(materialAt(right,0,5),block.id);
  assert.equal(blockHits(s,right,{x:0,y:5,w:1,h:1})[0].room,left);
  assert.equal(applyMaterial(s,right,block,0,5).ok,false);assert.equal(installDoor(right,0,8,s).ok,false);
  const copy=restoreGame(s,catalog);assert.equal(copy.rooms[0].blocks.length,1);assert.equal(copy.rooms[1].blocks.length,0);assert.equal(materialAt(copy.rooms[1],0,5),block.id);
  const alone=newGame();alone.materials.push(block.id);assert.equal(applyMaterial(alone,alone.rooms[0],block,17,5).ok,false);
});
test('either half selects the complete block; moving and picking it up clear both zones once',()=>{
  const {s,left,right}=fixture();applyMaterial(s,left,block,17,5);
  const hit=HotelScene.prototype.locate.call({state:s,world:(x,y)=>({x,y})},18.5*32,5*32),entry=objectAt(hit);
  assert.equal(entry.kind,'block');assert.equal(entry.roomId,left.id);assert.equal(entry.w,2);
  const visible=objectsInRect(s,{x:18*32,y:4*32,w:32,h:64});assert.equal(visible.filter(e=>e.kind==='block').length,1);assert.equal(visible.filter(e=>e.kind==='shell').length,0);
  assert.ok(moveSelection(s,[entry],right,17,5).ok===false);assert.equal(materialAt(left,17,5),block.id);
  assert.ok(moveSelection(s,[entry],right,2,5).ok);assert.equal(materialAt(left,17,5),null);assert.equal(materialAt(right,0,5),null);
  const moved=roomObjects(right,s).find(e=>e.kind==='block');assert.ok(pickupSelection(s,[moved]).ok);assert.equal(materialAt(right,2,5),null);assert.equal(pickupSelection(s,[moved]).ok,false);
});
test('cross-zone block moves are atomic and demolition works from the far half',()=>{
  const {s,left,right}=fixture();applyMaterial(s,left,block,7,5);const entry=roomObjects(left).find(e=>e.kind==='block');
  assert.ok(selectionPlan(s,[entry],left,17,5));assert.ok(moveSelection(s,[entry],left,17,5).ok);assert.equal(materialAt(right,0,5),block.id);
  assert.ok(demolish(right,0,5,s).ok);assert.equal(left.blocks.length,0);assert.equal(materialAt(left,17,5),null);assert.equal(materialAt(right,0,5),null);
});
test('construction is drawn once in the global object pass, never clipped in the room shell',async()=>{
  const {s,left}=fixture();applyMaterial(s,left,block,17,5);const drawn=[];
  HotelScene.prototype.shell.call({state:s,catalog,renderer:{pattern(){},draw:(...args)=>drawn.push(args)}},{},left,roomRect(left));assert.equal(drawn.length,0);
  const source=await readFile(new URL('../scene.js',import.meta.url),'utf8');assert.ok(source.indexOf('for(const b of room.blocks||[])')>source.indexOf('// Objects may cross'));
});
test('the temporary owned display contains every converted catalogue entry exactly once in one row',()=>{
  const {s}=fixture();buyRoom(s,1,1);const before=JSON.stringify(s.player),credits=s.credits,info=ensureShowroom(s,catalog);
  assert.equal(info.startCol,2);assert.equal(info.count,3887);assert.ok(info.endCol<1000);assert.equal(s.credits,credits);assert.equal(JSON.stringify(s.player),before);
  const placed=s.rooms.filter(r=>r.showroom).flatMap(r=>[...r.furniture,...r.blocks].map(f=>({r,f,x:r.col*18+f.x}))).sort((a,b)=>a.x-b.x);
  assert.equal(placed.length,data.entries.length);assert.equal(new Set(placed.map(v=>v.f.catalogId)).size,data.entries.length);
  for(let i=0;i<placed.length;i++){const {r,f,x}=placed[i],e=catalog.get(f.catalogId);assert.equal(f.w,e.spanW);assert.equal(f.h,e.spanH);assert.equal(f.y+f.h,9);assert.ok(roomAt(s,0,Math.floor((x+f.w-1)/18)));assert.equal(r.background,65098);assert.equal(materialAt(r,8,9),44391832);if(i)assert.equal(x,placed[i-1].x+placed[i-1].f.w+1);if(e.block)assert.ok(s.materials.includes(e.id));}
});
test('display ownership and cross-zone pieces survive reload; collected samples do not respawn',()=>{
  const s=newGame();ensureShowroom(s,catalog);const r=s.rooms.find(r=>r.showroom),entry=roomObjects(r,s).find(e=>e.kind==='furniture');pickupSelection(s,[entry]);
  const copy=restoreGame(JSON.parse(JSON.stringify(s)),catalog),before=JSON.stringify(copy);ensureShowroom(copy,catalog);assert.equal(JSON.stringify(copy),before);
  assert.equal(copy.inventory[entry.catalogId],1);assert.equal(copy.rooms.filter(r=>r.showroom).flatMap(r=>[...r.furniture,...r.blocks]).length,3886);assert.deepEqual(copy.showroom,s.showroom);
  assert.ok(JSON.stringify(copy).length<3000000);
});

import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {newGame,buyRoom,buyItem,placeFromInventory,applyMaterial,demolish,installDoor,restoreGame,useFurniture,updatePlayer} from '../engine.js';
import {objectAt,objectsInRect,moveSelection,pickupSelection,roomObjects} from '../selection.js';
import {HotelScene} from '../scene.js';
const data=JSON.parse(await readFile(new URL('../catalog-v2.json',import.meta.url),'utf8')),catalog=new Map(data.entries.map(e=>[e.id,e]));
const sofa=data.entries.find(e=>e.native==='sofa_silo'),wood=data.entries.find(e=>e.native==='bc_wood*1');
function fixture(){const s=newGame(),r=s.rooms[0];buyItem(s,sofa,2);const right=buyRoom(s,0,1).room;return {s,r,right};}
test('furniture spans an unlocked join, reserves both zones and survives reload intact',()=>{
  const {s,r,right}=fixture(),f=placeFromInventory(s,r,sofa,16,8);assert.ok(f.ok);assert.equal(placeFromInventory(s,right,sofa,0,8).ok,false);
  buyItem(s,wood);assert.equal(applyMaterial(s,right,wood,0,8).ok,false);assert.equal(demolish(right,0,8,s).ok,false);assert.equal(installDoor(right,0,8,s).ok,false);
  const copy=restoreGame(s,catalog);assert.equal(copy.rooms[0].furniture[0].x,16);assert.equal(copy.rooms[0].furniture[0].w,4);assert.equal(copy.rooms[1].furniture.length,0);
});
test('a blocked or unpurchased neighbor cannot consume an inventory unit',()=>{
  const s=newGame(),r=s.rooms[0];buyItem(s,sofa);assert.equal(placeFromInventory(s,r,sofa,16,8).ok,false);assert.equal(s.inventory[sofa.id],1);
  const right=buyRoom(s,0,1).room;buyItem(s,wood);applyMaterial(s,right,wood,0,8);assert.equal(placeFromInventory(s,r,sofa,16,8).ok,false);assert.equal(s.inventory[sofa.id],1);
});
test('the half beyond the join is selectable, movable and picked up exactly once',()=>{
  const {s,r,right}=fixture(),f=placeFromInventory(s,r,sofa,16,8).item;
  const hit=HotelScene.prototype.locate.call({state:s,world:(x,y)=>({x,y})},18.5*32,8*32);
  assert.equal(hit.room.id,right.id);assert.equal(hit.item.id,f.id);assert.equal(hit.itemRoom.id,r.id);const entry=objectAt(hit);assert.equal(entry.roomId,r.id);
  assert.equal(objectsInRect(s,{x:18*32,y:7*32,w:32,h:64}).filter(e=>e.kind==='furniture').length,1);
  assert.ok(moveSelection(s,[entry],right,2,8).ok);assert.equal(r.furniture.length,0);assert.equal(right.furniture.length,1);
  const selected=roomObjects(right).filter(e=>e.kind==='furniture');assert.ok(pickupSelection(s,selected).ok);assert.equal(s.inventory[sofa.id],2);assert.equal(pickupSelection(s,selected).ok,false);
});
test('using a seat across the join walks to its actual zone without reversing at the boundary',()=>{
  const {s,r,right}=fixture(),f=placeFromInventory(s,r,sofa,16,8).item;assert.ok(useFurniture(s,r,f,sofa,19).ok);
  let previous=s.player.x*32;for(let i=0;i<500;i++){updatePlayer(s,.05);const owner=s.rooms.find(r=>r.id===s.player.roomId),x=(owner.col*18+s.player.x)*32;assert.ok(x>=previous-.001);previous=x;}
  assert.equal(s.player.roomId,right.id);assert.equal(s.player.seated.furnitureRoomId,r.id);assert.equal(s.player.seated.id,f.id);
});

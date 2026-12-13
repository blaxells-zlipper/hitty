import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {newGame,buyRoom,buyItem,placeFromInventory,demolish,makeDoor,materialAt,applyMaterial,restoreGame,FLOOR_ID,DOOR_ID} from '../engine.js';
import {roomObjects,moveSelection} from '../selection.js';
import {HotelScene,roomRect} from '../scene.js';
const data=JSON.parse(await readFile(new URL('../catalog-v2.json',import.meta.url),'utf8')),catalog=new Map(data.entries.map(e=>[e.id,e]));
const sofa=data.entries.find(e=>e.native==='sofa_silo'),wood=data.entries.find(e=>e.native==='bc_wood*1');
test('full furniture rectangles fit exactly against the left, right and top edges',()=>{
  const s=newGame(),r=s.rooms[0];demolish(r,0,7);buyItem(s,sofa,4);
  assert.ok(placeFromInventory(s,r,sofa,0,8).ok);assert.ok(placeFromInventory(s,r,sofa,14,8).ok);assert.ok(placeFromInventory(s,r,sofa,0,1).ok);
  const count=s.inventory[sofa.id];assert.equal(placeFromInventory(s,r,sofa,15,4).ok,false);assert.equal(s.inventory[sofa.id],count);
  assert.equal(placeFromInventory(s,r,sofa,0,8).ok,false,'real furniture still cannot overlap');
});
test('user-built edge blocks retain their occupancy while invisible side reservations are gone',()=>{
  const s=newGame(),r=buyRoom(s,0,1).room;buyItem(s,sofa);buyItem(s,wood);applyMaterial(s,r,wood,0,8);
  assert.equal(materialAt(r,17,5),null);assert.equal(materialAt(r,5,0),null);assert.equal(materialAt(r,5,9),FLOOR_ID);
  assert.equal(placeFromInventory(s,r,sofa,0,8).ok,false);demolish(r,0,8);assert.ok(placeFromInventory(s,r,sofa,0,8).ok);
});
test('group placement reaches the last usable column and survives reload',()=>{
  const s=newGame(),r=buyRoom(s,0,1).room;buyItem(s,sofa);placeFromInventory(s,r,sofa,4,8);
  const entry=roomObjects(r).find(e=>e.kind==='furniture');assert.ok(moveSelection(s,[entry],r,14,8).ok);
  assert.equal(restoreGame(s,catalog).rooms[1].furniture[0].x,14);
});
test('legacy automatic connectors are recovered once and owner-built pieces are preserved',()=>{
  const s=newGame(),r=buyRoom(s,0,1).room;delete s.layoutVersion;s.rooms[0].rightDoor=makeDoor('right');r.door=makeDoor('left');buyItem(s,sofa);placeFromInventory(s,r,sofa,4,8);buyItem(s,wood);applyMaterial(s,r,wood,5,2);
  const copy=restoreGame(s,catalog);assert.equal(copy.rooms[0].rightDoor,null);assert.equal(copy.rooms[1].door,null);assert.equal(copy.inventory[DOOR_ID],2);assert.equal(copy.rooms[1].furniture.length,1);assert.equal(copy.rooms[1].blocks.length,1);assert.equal(restoreGame(copy,catalog).inventory[DOOR_ID],2);
});
test('owned and locked zone shells draw a continuous floor without gray side or ceiling strips',()=>{
  const calls=[],renderer={pattern:(g,id,x,y,w,h)=>calls.push({id,x,y,w,h})},context={renderer,catalog},r=newGame().rooms[0];
  HotelScene.prototype.shell.call(context,{},r,roomRect(r));assert.deepEqual(calls,[{id:FLOOR_ID,x:0,y:288,w:576,h:32}]);
  calls.length=0;HotelScene.prototype.shell.call(context,{},null,roomRect({floor:0,col:1}));assert.deepEqual(calls,[{id:FLOOR_ID,x:576,y:288,w:576,h:32}]);
});
test('the game no longer mounts the floating alert widget',async()=>{const html=await readFile(new URL('../index.html',import.meta.url),'utf8');assert.ok(!html.includes('id="toast"'));});
test('the entrance does not invent a gray wall cap above an unbuilt edge',()=>{
  const s=newGame(),r=s.rooms[0],calls=[],context={catalog,renderer:{draw(){},pattern:(g,id)=>calls.push(id)},time:0};
  HotelScene.prototype.door.call(context,{},r,roomRect(r));assert.deepEqual(calls,[]);
  buyItem(s,wood);applyMaterial(s,r,wood,0,4);HotelScene.prototype.door.call(context,{},r,roomRect(r));assert.deepEqual(calls,[wood.id]);
});

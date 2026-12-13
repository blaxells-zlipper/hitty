import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {newGame,buyItem,buyRoom,applyMaterial,demolish,placeFromInventory,useDoor,useFurniture,requestWalk,updatePlayer,restoreGame,pickupItem,installDoor,advancePlayer} from '../engine.js';
import {STREET} from '../environment.js';
const data=JSON.parse(await readFile(new URL('../catalog-v2.json',import.meta.url),'utf8'));
const catalog=new Map(data.entries.map(e=>[e.id,e]));
const native=name=>data.entries.find(e=>e.native===name);

test('multi-tile construction remains one complete piece across editing and reload',()=>{
  const s=newGame(),r=s.rooms[0],panel=native('bc_panel*1');buyItem(s,panel);
  assert.ok(applyMaterial(s,r,panel,5,5).ok);assert.equal(r.blocks.length,1);
  assert.deepEqual(r.blocks[0],{catalogId:panel.id,x:5,y:4,w:2,h:2});
  assert.equal(applyMaterial(s,r,panel,6,5).ok,false,'Partial overlap must not cut either panel');
  const copy=restoreGame(s,catalog);assert.deepEqual(copy.rooms[0].blocks,r.blocks);
  assert.ok(demolish(copy.rooms[0],6,4).ok);assert.equal(copy.rooms[0].blocks.length,0);
  for(const key of ['5,4','6,4','5,5','6,5'])assert.equal(copy.rooms[0].structure[key],null);
});

test('entrance states stay synchronized and never obstruct the foreground lane',()=>{
  const s=newGame(),r=s.rooms[0];assert.ok(useDoor(s,r,r.door).ok);
  assert.ok(requestWalk(s,r,-3).ok);assert.ok(useDoor(s,r,r.door).ok);
  assert.ok(requestWalk(s,r,-3).ok);requestWalk(s,r,2);
  const right=buyRoom(s,0,1).room;assert.equal(r.rightDoor,null);assert.equal(right.door,null);
  installDoor(r,16,8);installDoor(right,0,8);assert.ok(useDoor(s,r,r.rightDoor).ok);
  assert.equal(right.door.open,false);assert.ok(requestWalk(s,right,5).ok);
  const copy=restoreGame(s,catalog);assert.equal(copy.rooms[0].rightDoor.open,false);assert.equal(copy.rooms[1].door.open,false);
  assert.ok(useDoor(copy,copy.rooms[1],copy.rooms[1].door).ok);
  assert.ok(requestWalk(copy,copy.rooms[1],5).ok);
});

test('lamps cycle actual native states and the chosen state survives reload',()=>{
  const s=newGame(),r=s.rooms[0],lamp=native('lamp_armas');buyItem(s,lamp);
  const f=placeFromInventory(s,r,lamp,8,8).item;assert.ok(f);
  assert.ok(useFurniture(s,r,f,lamp).ok);assert.equal(f.state,1);
  assert.equal(restoreGame(s,catalog).rooms[0].furniture[0].state,1);
  assert.ok(useFurniture(s,r,f,lamp).ok);assert.equal(f.state,0);
});

test('catalogue doors remain usable while actors walk in front of them',()=>{
  const s=newGame(),r=s.rooms[0],door=native('divider_arm3');buyItem(s,door);
  const f=placeFromInventory(s,r,door,8,8).item;assert.ok(f);assert.equal(f.door,true);
  assert.ok(requestWalk(s,r,12).ok);assert.ok(useFurniture(s,r,f,door).ok);
  assert.ok(requestWalk(s,r,12).ok);for(let i=0;i<300;i++)updatePlayer(s,.1);
  assert.equal(s.player.x,12.5);assert.ok(useFurniture(s,r,f,door).ok);
  assert.ok(requestWalk(s,r,2).ok);for(let i=0;i<300;i++)updatePlayer(s,.1);assert.equal(s.player.x,2.5);
});

test('seating starts only on use and a new walk or pickup cancels it',()=>{
  const s=newGame(),r=s.rooms[0],chair=native('chair_silo');buyItem(s,chair);
  const f=placeFromInventory(s,r,chair,6,8).item;assert.ok(f);assert.equal(s.player.seated,undefined);
  assert.ok(useFurniture(s,r,f,chair).ok);for(let i=0;i<200;i++)updatePlayer(s,.1);
  assert.equal(s.player.seated.id,f.id);assert.equal(s.player.moving,false);assert.equal(s.player.x,f.x+f.w/2);
  assert.ok(requestWalk(s,r,3).ok);assert.equal(s.player.seated,null);
  useFurniture(s,r,f,chair);for(let i=0;i<200;i++)updatePlayer(s,.1);
  pickupItem(s,r,f.id);assert.equal(s.player.seated,null);
});
test('a double bed targets the chosen pillow and a sofa the chosen seat',()=>{
  const s=newGame(),r=s.rooms[0],bed=native('bed_trad'),sofa=native('sofa_silo');buyItem(s,bed);buyItem(s,sofa);
  const b=placeFromInventory(s,r,bed,4,8).item,f=placeFromInventory(s,r,sofa,10,8).item;
  useFurniture(s,r,b,bed,4.5);for(let i=0;i<200;i++)updatePlayer(s,.1);assert.equal(s.player.seated.slot,.29);assert.equal(s.player.x,4+(9+110*.29)/32);
  useFurniture(s,r,b,bed,7.5);for(let i=0;i<200;i++)updatePlayer(s,.1);assert.equal(s.player.seated.slot,.71);
  useFurniture(s,r,f,sofa,13);for(let i=0;i<200;i++)updatePlayer(s,.1);assert.equal(s.player.seated.slot,.73);
});
test('low animation frame rates preserve walking speed and complete only the requested action',()=>{
  const s=newGame(),r=s.rooms[0],chair=native('chair_silo');requestWalk(s,r,12);advancePlayer(s,1);assert.ok(Math.abs(s.player.x-5.3)<1e-8);
  buyItem(s,chair);const f=placeFromInventory(s,r,chair,6,8).item;useFurniture(s,r,f,chair);advancePlayer(s,5);assert.equal(s.player.seated.id,f.id);assert.equal(s.player.moving,false);
  const stopped=structuredClone(s.player);advancePlayer(s,5);assert.deepEqual(s.player,stopped);s.paused=true;requestWalk(s,r,12);const x=s.player.x;advancePlayer(s,5);assert.equal(s.player.x,x);
});

test('vending furniture uses its native state and gives an item without charging twice',()=>{
  const s=newGame(),r=s.rooms[0],coffee=native('ads_mall_coffeem');buyItem(s,coffee);
  const f=placeFromInventory(s,r,coffee,8,8).item,balance=s.credits;
  assert.ok(useFurniture(s,r,f,coffee).ok);assert.equal(f.state,1);
  assert.equal(s.player.handItem,'Café');assert.equal(s.player.handItemId,41);assert.equal(s.credits,balance);
  requestWalk(s,r,12);for(let i=0;i<200;i++)updatePlayer(s,.1);assert.equal(s.player.handItemId,41);assert.equal(s.player.x,12.5);
});

test('every exterior object and material exists as a buyable entry in the correct catalogue section',()=>{
  for(const id of [STREET.pavement,STREET.road,STREET.crossing,...STREET.objects.map(e=>e.catalogId)]){
    const e=catalog.get(id);assert.ok(e?.converted,`${id} is a real converted catalogue item`);
  }
  for(const e of data.entries){assert.equal(e.category,e.block?'construction':'furniture');if(!e.block)assert.ok(!e.family.startsWith('bc_'));}
  assert.ok(data.furnitureCount>=85);assert.equal(data.failures.length,0);
});

test('a full row of placed blocks never interrupts an active foreground walk',()=>{
  const s=newGame(),r=s.rooms[0],wood=native('bc_wood*1');buyItem(s,wood);
  requestWalk(s,r,15);for(let i=0;i<20;i++)updatePlayer(s,.1);
  for(let x=2;x<=15;x++)assert.ok(applyMaterial(s,r,wood,x,8).ok);
  for(let i=0;i<300;i++)updatePlayer(s,.1);
  assert.equal(s.player.x,15.5);assert.equal(s.player.moving,false);
  assert.equal(r.blocks.length,14,'Walking must not remove the scenery');
  assert.ok(requestWalk(s,r,2).ok);for(let i=0;i<300;i++)updatePlayer(s,.1);assert.equal(s.player.x,2.5);
});
test('demolishing doors permits foreground passage but cannot cross unowned rooms',()=>{
  const s=newGame(),r=s.rooms[0],middle=buyRoom(s,0,1).room,right=buyRoom(s,0,2).room;
  r.door=null;r.rightDoor=null;middle.door=null;middle.rightDoor=null;right.door=null;
  assert.ok(requestWalk(s,right,5).ok);for(let i=0;i<600;i++)updatePlayer(s,.1);assert.equal(s.player.roomId,right.id);
  assert.ok(requestWalk(s,r,5).ok);for(let i=0;i<600;i++)updatePlayer(s,.1);assert.equal(s.player.roomId,r.id);
  s.rooms=s.rooms.filter(room=>room!==middle);assert.equal(requestWalk(s,right,5).ok,false);
});

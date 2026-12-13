import test from 'node:test';
import assert from 'node:assert/strict';
import {FurnitureRenderer,postureAnchor,drawKeko} from '../furniture.js';

test('a larger tile reservation never stretches a furniture sprite',()=>{
  const renderer=new FurnitureRenderer(new Map());
  renderer.image=()=>({width:48,height:108});
  const calls=[],g={drawImage:(...args)=>calls.push(args)};
  renderer.draw(g,{block:false},0,0,64,128);
  assert.equal(calls.length,1);
  assert.deepEqual(calls[0].slice(1),[8,20,48,108]);
});
test('a seated actor attaches its pelvis to the sofa cushion and a lying actor to the mattress',()=>{
  const sofa={x:3,y:7,w:4,h:2},image={width:108,height:59},a=postureAnchor(sofa,{family:'sofa_silo'},image);
  assert.equal(a.x,160);assert.equal(a.y-23,288-59+32);
  const bench=postureAnchor({x:3,y:8,w:3,h:1},{family:'bench_armas'},{width:80,height:30});assert.equal(bench.y-23,288-30+5);assert.ok(bench.y-3<=288,'seated feet never sink below the bench floor');
  const bed={x:8,y:6,w:4,h:3},b=postureAnchor(bed,{family:'bed_trad'}, {width:110,height:96},true);
  assert.equal(b.x,256+9+110*.29);assert.equal(b.y,288-96+59,'soles rest immediately behind the footboard');
  assert.ok(b.y-58>=288-96,'head stays on the pillow inside the mattress');
});
test('seating faces the furniture front and carrying preserves native walking frames',()=>{
  const art={front:'front',side:'side',rest:'rest',carry:'carry'},calls=[],g={save(){},restore(){},translate(){},scale(){throw Error('Seated actors must not inherit walking mirroring');},drawImage(...a){calls.push(a);}};
  drawKeko(g,art,0,0,0,0,false,true,true,true,false);assert.equal(calls[0][0],'front');assert.equal(calls[0][1],640);
  drawKeko(g,art,0,0,0,.3,true,false,true,false,false,41);assert.equal(calls[1][0],'carry');assert.equal(calls[1][1],384);
});

test('furniture preview and placement use the same aspect ratio in a smaller destination',()=>{
  const renderer=new FurnitureRenderer(new Map());renderer.image=()=>({width:80,height:30});
  const calls=[],g={drawImage:(...args)=>calls.push(args)};
  renderer.draw(g,{block:false},0,0,40,40);
  const [,x,y,w,h]=calls[0];assert.equal(w/h,80/30);assert.equal(w,40);assert.equal(h,15);
});

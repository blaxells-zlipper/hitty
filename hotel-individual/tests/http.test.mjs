import test from 'node:test';
import assert from 'node:assert/strict';
import {server} from '../server.mjs';
test('standalone HTTP serves only the game and approved original resources',async()=>{
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));const base=`http://127.0.0.1:${server.address().port}`;
  try{
    for(const route of ['/hotel','/hotel/','/hotel/engine.js','/hotel/environment.js','/hotel/catalog-v2.json','/hotel/construction-index.json','/hotel/art/kekos.png','/hotel/art/kekos-side.png','/hotel/art/kekos-rest.png','/hotel/art/construction-atlas.png','/hotel/art/construction-shapes.png','/hotel/art/native-front.png','/hotel/art/front-redesign.png','/hotel/art/front-redesign.json','/hotel/art/native-front.json','/hotel/art/comet/client.css','/hotel/art/comet/Ubuntu-R.a1abfe46.ttf','/hotel/resources/furniture/chair_plasto.nitro','/hotel/resources/icons/chair_plasto_icon.png']){const r=await fetch(base+route);assert.equal(r.status,200,route);assert.ok(Number(r.headers.get('content-length'))>0);}
    for(const route of ['/world','/hotel/server.mjs','/hotel/package.json','/hotel/tests/game.test.mjs','/hotel/%2e%2e/.local-hotel/tunnel-token','/hotel/resources/furniture/..%2f..%2fprivate.nitro','/hotel/art/../server.mjs','/hotel/resources/furniture/missing.nitro']){assert.equal((await fetch(base+route)).status,404,route);}
    for(const route of ['/hotel/controls.js','/hotel/selection.js','/hotel/art/kekos-carry.png','/hotel/art/beds-front.png'])assert.equal((await fetch(base+route)).status,200,route);
    assert.equal((await fetch(base+'/hotel',{method:'POST'})).status,405);
  }finally{await new Promise(resolve=>server.close(resolve));}
});

import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {createHash} from 'node:crypto';
test('kekos use the original straight-on direction, never the former diagonal facing',async()=>{
  const manifest=JSON.parse(await readFile(new URL('../art/kekos.json',import.meta.url),'utf8'));
  assert.equal(manifest.direction,3);assert.equal(manifest.projection,'front');assert.equal(manifest.figures.length,12);
  for(const figure of manifest.proof){assert.ok(figure.length>5);for(const layer of figure)assert.match(layer.key,/_3_\d+$/);}
});
test('every initial furniture family has a dedicated front adaptation in the atlas',async()=>{
  const data=JSON.parse(await readFile(new URL('../art/front-furniture.json',import.meta.url),'utf8'));
  const png=await readFile(new URL('../art/front-furniture.png',import.meta.url));
  const width=png.readUInt32BE(16),height=png.readUInt32BE(20);
  assert.equal(data.projection,'orthographic-front');
  for(const key of ['bed_trad','bed_polyfon','sofa_silo','table_norja_med','lamp_basic','plant_bonsai','plant_big_cactus','shelves_norja','exe_bardesk','diner_bardesk*5','ads_mall_coffeem','chair_silo']){
    const f=data.frames[key];assert.ok(f,key);assert.ok(f.x>=0&&f.y>=0&&f.w>0&&f.h>0);assert.ok(f.x+f.w<=width&&f.y+f.h<=height,key);
  }
});
test('currency art stays original and the redesigned HUD has four frameless tools',async()=>{
  for(const file of ['icon-coin.png','icon-diamond.png']){
    const [original,hotel]=await Promise.all([readFile(new URL('../../godot-client/assets/hud/'+file,import.meta.url)),readFile(new URL('../art/hud/'+file,import.meta.url))]);
    const hash=b=>createHash('sha256').update(b).digest('hex');assert.equal(hash(hotel),hash(original));
  }
  const html=await readFile(new URL('../index.html',import.meta.url),'utf8');
  assert.doesNotMatch(html,/Buena Vista|Un piso más cerca|panel-heading|topbar|brand-mark|daily-card/);
  for(const id of ['catalog-window','inventory-window','friends-window','editor-window'])assert.match(html,new RegExp(`id="${id}"[^>]*hidden`));
  for(const id of ['friends','inventory','catalog','edit-room'])assert.match(html,new RegExp(`id="${id}"`));
  const hud=html.slice(html.indexOf('class="client-wallet"'),html.indexOf('<section'));assert.equal((hud.match(/<svg /g)||[]).length,4);assert.doesNotMatch(hud,/icon-party|icon-backpack|wallet-panel/);
});
test('walking uses original profile layers and mirrors them for the opposite direction',async()=>{
  const manifest=JSON.parse(await readFile(new URL('../art/kekos.json',import.meta.url),'utf8'));
  assert.equal(manifest.sideDirection,1);assert.equal(manifest.sideProof.length,12);
  for(const figure of manifest.sideProof){assert.ok(figure.length>5);for(const layer of figure)assert.match(layer.key,/_1_\d+$/);}
  const png=await readFile(new URL('../art/kekos-side.png',import.meta.url));assert.equal(png.readUInt32BE(16),768);assert.equal(png.readUInt32BE(20),1776);
});
test('resting projects original clothes and authored shoe soles toward the viewer',async()=>{
  const manifest=JSON.parse(await readFile(new URL('../art/kekos.json',import.meta.url),'utf8'));
  assert.equal(manifest.restProof.length,12);
  assert.equal(manifest.restProjection,'feet-first-front');assert.equal(manifest.sitProjection,'straight-legs-front-soles');
  for(const layers of manifest.restProof){assert.ok(layers.some(layer=>layer.key.includes('_sit_sh_')));assert.ok(layers.some(layer=>layer.key.includes('_std_lg_')));assert.ok(layers.some(layer=>layer.key.includes('_lay_ch_')));}
  const png=await readFile(new URL('../art/kekos-rest.png',import.meta.url));assert.equal(png.readUInt32BE(16),128);assert.equal(png.readUInt32BE(20),1776);
});
test('held objects include the original sleeve, hand and real dispenser item sprites',async()=>{
  const manifest=JSON.parse(await readFile(new URL('../art/kekos.json',import.meta.url),'utf8'));
  assert.deepEqual(manifest.heldPieces,[6,76,78,79]);
  for(const [i,layers] of manifest.carryProof.entries()){
    assert.ok(layers.some(p=>p.key===`h_crr_ri_${manifest.heldPieces[i]}_1_0`));
    assert.ok(layers.some(p=>p.key.includes('_crr_rh_')));
    assert.ok(layers.some(p=>p.key.includes('_crr_rs_')));
  }
  for(const box of manifest.restBounds){assert.ok(box[3]>box[2]*1.25,'head and feet follow mattress depth');assert.equal(box[1]+box[3],132,'soles meet the mattress anchor');}
  for(const layers of manifest.sitProof)assert.ok(layers.some(layer=>layer.key.includes('_sit_sh_')),'seated shoes show authored soles instead of standing shoe tops');
  const png=await readFile(new URL('../art/kekos-carry.png',import.meta.url));assert.equal(png.readUInt32BE(16),896);assert.equal(png.readUInt32BE(20),7104);
});
test('Comet windows reuse the actual published stylesheet without restyling its skin',async()=>{
  const manifest=JSON.parse(await readFile(new URL('../comet-ui-source.json',import.meta.url),'utf8'));
  const source=await readFile(new URL('../../'+manifest.source,import.meta.url));
  assert.equal(createHash('sha256').update(source).digest('hex'),manifest.sourceSha256);
  let css=await readFile(new URL('../art/comet/client.css',import.meta.url),'utf8');
  for(const [oldUrl,newUrl] of Object.entries(manifest.assetUrls))css=css.replaceAll(newUrl,oldUrl);
  assert.equal(createHash('sha256').update(css).digest('hex'),manifest.sourceSha256);
  const html=await readFile(new URL('../index.html',import.meta.url),'utf8');
  for(const name of ['nitro-catalog','nitro-inventory','nitro-friends'])assert.ok(html.includes(name));
  assert.doesNotMatch(html,/hotel-points|icon-experience|Experiencia/);
});

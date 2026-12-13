// Rebuild the small procedural palette from the actual FurnitureData and icon pack.
const fs = require('node:fs');
const path = require('node:path');
const here = __dirname;
const cdm = path.resolve(here, '../../cdm.habboworld.be');
const source = JSON.parse(fs.readFileSync(path.join(cdm, 'assets/gamedata/FurnitureData.json'), 'utf8').replace(/^\uFEFF/, ''));
const icons = new Set(fs.readdirSync(path.join(cdm, 'dcr/hof_furni/icon')));
const nitro = new Set(fs.readdirSync(path.join(cdm, 'assets/furniture')));
const definitions = JSON.parse(fs.readFileSync(path.join(here, 'catalog-base.json'), 'utf8'));
const byName = new Map(definitions.map(item => [item.item_name, item]));
const forSale = new Set();
for (const item of definitions) if (item.for_sale) forSale.add(Number(item.sprite_id));
const rules = [
  ['house', /(?:house|treehouse|mushroomhouse|beachhut|festivehut|maison|cabane)/i],
  ['tree', /(?:^|_)(?:tree|pine|oak|ashtree|palm|fir|willow|arbre|sapin|oranger|poirier)(?:\d|_|$)/i],
  ['plant', /(?:^|_)(?:bush|plant|flower|mushroom|hedge|buisson|plante|fleur)(?:\d|_|$)/i],
  ['seat', /(?:^|_)(?:bench|chair|stool|sofa|chaise|banc|fauteuil|canape)(?:\d|_|$)/i],
  ['table', /(?:^|_)(?:table|desk)(?:\d|_|$)/i],
  ['wall', /(?:^|_)(?:wall|fence|pillar)(?:\d|_|$)/i],
  ['lamp', /(?:^|_)(?:lamp|lantern|light)(?:\d|_|$)/i],
  ['stone', /(?:^|_)(?:rock|stone|crystal|ruin|rocher|pierre)(?:\d|_|$)/i],
  ['floor', /(?:^|_)(?:floor|tile|grass|dirt|soil|sand|pebble|pavement)(?:\d|_|$)/i],
  ['water', /(?:^|_)(?:water|pond|stream|fountain)(?:\d|_|$)/i],
  ['decor', /(?:^|_)(?:statue|sculpture|vase|barrel|crate)(?:\d|_|$)/i],
];
const palette = Object.fromEntries(rules.map(([kind]) => [kind, []]));
const index = Object.fromEntries(rules.map(([kind]) => [kind, []]));
index.other = [];
const sourceBySprite = new Map([...source.roomitemtypes.furnitype,...source.wallitemtypes.furnitype].map(item=>[Number(item.id),item]));
for (const base of definitions) {
  if(!base.for_sale)continue;
  const name=base.item_name, assetName=name.split('*')[0];
  const item=sourceBySprite.get(Number(base.sprite_id));
  const label=`${name}_${base.public_name}`.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9_]/gi,'_');
  const rule=rules.find(([,pattern])=>pattern.test(label));
  const physical=base.type==='i'?'wall':base.allow_sit==='1'||base.allow_lay==='1'?'seat':base.type==='s'&&base.allow_walk==='1'&&Number(base.stack_height)===0?'floor':null;
  const kind=rule?.[0]||physical||'other';
  const iconName=`${name.replace('*','_')}_icon.png`;
  index[kind].push({id:base.id,spriteId:base.sprite_id,classname:name,name:item?.name||base.public_name,kind,
    classification:rule?'name-rule':physical?'server-properties':'generic-object',type:base.type,
    width:Number(base.width||1),length:Number(base.length||1),height:Number(base.stack_height),
    walkable:base.allow_walk==='1',sittable:base.allow_sit==='1',layable:base.allow_lay==='1',
    asset:`${assetName}.nitro`,assetAvailable:nitro.has(`${assetName}.nitro`),iconAvailable:icons.has(iconName)});
}
const hash = value => [...value].reduce((n, c) => ((n * 33) ^ c.charCodeAt(0)) >>> 0, 5381);
for (const kind of Object.keys(palette)) {
  index[kind].sort((a, b) => a.classname.localeCompare(b.classname));
  palette[kind] = index[kind].filter(item => item.type === 's' && item.assetAvailable && !item.classname.includes('*') && !/(?:xmas|christmas|hween|halloween|easter|valentine|snow|ice|no[eë]l)/i.test(`${item.classname} ${item.name}`))
    .sort((a, b) => hash(a.classname) - hash(b.classname)).slice(0, 32);
}
const terrain = {
  plaza: 'archi_23_floor_tile_01',
  meadow: 'archi_23_grass_patch_tile_01',
  forest: 'archi_23_grass_patch_tile_01',
  ruins: 'archi_23_pebbles_floor_01',
};
const permit = source.roomitemtypes.furnitype.find(item => item.classname === 'hblooza_spacerent5x5');
const result = { permit: { id: permit.id, classname: permit.classname, name: 'Parcela para tu casa' }, palette, terrain };
fs.writeFileSync(path.join(here, 'catalog.json'), JSON.stringify(result, null, 2) + '\n');
fs.writeFileSync(path.join(here, 'furni-index.json'), JSON.stringify(index, null, 2) + '\n');
console.log(Object.fromEntries(Object.entries(palette).map(([kind, items]) => [kind, items.length])));

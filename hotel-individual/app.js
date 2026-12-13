import {installPointerControls} from './controls.js?v=hotel22';
import {newGame,restoreGame,ensureShowroom,roomAt,roomIndex,roomPrice,canBuyRoom,buyRoom,buyItem,placeFromInventory,moveItem,pickupItem,applyMaterial,demolish,installDoor,useDoor,useFurniture,requestWalk,advancePlayer,stats,advance,settleOffline,ROOM_COLS,ROOM_ROWS,COLS,MAX_FLOORS,TILE,OUTER_COLS,OUTER_ROWS} from './engine.js?v=hotel22';
import {HotelScene,roomRect} from './scene.js?v=hotel22';
import {FurnitureRenderer,loadKekos} from './furniture.js?v=hotel22';
import {selectionKey,objectAt,objectsInRect,equalVisibleObjects,moveSelection,pickupSelection} from './selection.js?v=hotel22';
const $=q=>document.querySelector(q),money=n=>Math.floor(n).toLocaleString('es-PE');
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const SAVE='hitty-hotel-save-v3',OLD_SAVE='hitty-hotel-save-v2',LEGACY_SAVE='hitty-hotel-save-v1';
const FAMILY_NAMES={bc_terra:'Tierra',bc_stone:'Piedra',bc_wood:'Madera',bc_block_redbrick:'Ladrillos',bc_block_grass:'Césped',bc_block_sand:'Arena',bc_block_glass:'Cristal',bc_glasspanel:'Paneles de cristal',bc_block_marble:'Mármol',bc_block_water:'Agua',bc_lavarock:'Roca volcánica',bc_block_metalgrip:'Metal',bc_stick:'Postes',bc_panel:'Paneles',bc_stairs:'Escaleras',bc_ramp:'Rampas',bc_block_1:'Cubos grandes',bc_block_small:'Bloques pequeños',bc_tile:'Baldosas',bc_round:'Bloques redondos',bc_block_wool:'Lana',bc_block_industrial:'Industrial',bc_block_artdeco1:'Art déco',bc_block_noir:'Noir',bc_metalcrate:'Cajas metálicas',bc_pyramidtip:'Pirámides',bc_sphere:'Esferas',bc_sphere_small:'Esferas pequeñas',bc_quarterring:'Quarter ring',bc_quarterring_connection:'Uniones quarter ring',bc_curvedramp:'Rampas curvas',bc_cylinder:'Cilindros',bc_cone:'Conos',bc_hemisphere:'Hemisferios',bc_halfcylinder:'Medios cilindros',bc_standinghalfcylinder:'Medios cilindros verticales',bc_wedge:'Cuñas',bc_wedgecrnr:'Esquinas en cuña',bc_triangularprism:'Prismas triangulares',bc_standingtriangularprism:'Prismas triangulares verticales'};
let selection=[],lastSecondary=null;
function clearSelection(){selection=[];selectedFurniture=null;$('#item-menu').hidden=true;if(scene)scene.selection=[];}
function showSelection(entries,x,y){
  selection=entries;selectedFurniture=entries.length===1&&entries[0].kind==='furniture'?entries[0].target:null;
  if(entries.length)selectedRoom=state.rooms.find(r=>r.id===entries[0].roomId);sync();
  const menu=$('#item-menu');if(!entries.length){menu.hidden=true;return;}
  const item=selectedFurniture&&catalog.get(selectedFurniture.catalogId);
  $('#item-name').textContent=entries.length===1?nameOf(catalog.get(entries[0].catalogId)):`${entries.length} objetos`;
  $('#use-item').hidden=!(item&&(item.seat||item.bed||item.interaction==='vending'||item.states?.length>1));
  menu.hidden=false;const w=menu.offsetWidth,h=menu.offsetHeight;
  menu.style.left=Math.max(8,x+w+12>innerWidth?x-w-12:x+12)+'px';menu.style.top=Math.max(8,y+h+12>innerHeight?y-h-12:y+12)+'px';
}
function secondaryClick(x,y){
  const entry=objectAt(scene.locate(x,y)),key=entry&&selectionKey(entry),now=performance.now(),double=lastSecondary&&now-lastSecondary.time<450&&lastSecondary.key===key&&Math.hypot(x-lastSecondary.x,y-lastSecondary.y)<6;
  lastSecondary={key,time:now,x,y};
  if(!entry){clearSelection();sync();return;}
  if(double){const a=scene.world(0,0),b=scene.world(scene.w,scene.h);showSelection(equalVisibleObjects(state,entry,{x:a.x,y:a.y,w:b.x-a.x,h:b.y-a.y}),x,y);lastSecondary=null;}
  else if(!$('#item-menu').hidden&&selection.length===1&&selectionKey(selection[0])===key){clearSelection();sync();}
  else showSelection([entry],x,y);
}
let state,catalog,renderer,scene,data,ready=false,hasLock=false,tool=null,selectedRoom=null,selectedFurniture=null,inventoryMode='furni',inventorySelection=null,catalogGroup='construction',catalogSelection=null,catalogLimit=100,inventoryLimit=100,saveTimer,db,dbFailed=false,dirty=false,windowZ=10;
// Editing and movement communicate through the placement preview, without
// transient warning/notification boxes covering the game.
function toast(){}
function openWindow(id){if(!ready)return;const win=$('#'+id);win.hidden=false;win.style.zIndex=++windowZ;$('#item-menu').hidden=true;}
function closeWindows(){document.querySelectorAll('section.client-window').forEach(w=>w.hidden=true);$('#item-menu').hidden=true;}
document.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>$('#'+b.dataset.close).hidden=true);
function modal(title,html){$('#modal-title').textContent=title;$('#modal-content').innerHTML=html;$('#modal-content').querySelectorAll('button').forEach(b=>b.classList.add('btn','btn-primary'));$('#modal-content').querySelectorAll('input:not([type=file])').forEach(b=>b.classList.add('form-control','form-control-sm'));$('#modal').showModal();}
$('#close-modal').onclick=()=>$('#modal').close();
function sync(){
  if(!scene)return;scene.state=state;scene.tool=tool;scene.selection=selection;scene.selectedRoomId=selectedRoom?.id;scene.selectedItemId=selectedFurniture?.id;$('#hotel').classList.toggle('placing',!!tool);
  $('#scene-guide').textContent=tool?({
    furniture:'Selecciona los tiles libres para colocar · Clic derecho o Esc cancela',
    move:'Selecciona los tiles libres para mover · Clic derecho o Esc cancela',
    selection:'Selecciona dónde mover el grupo · Clic derecho o Esc cancela',
    material:tool.mode==='background'?'Selecciona tu sala para cambiar el fondo · Clic derecho o Esc cancela':'Arrastra para construir · Espacio + arrastrar mueve la cámara · Clic derecho cancela',
    demolish:'Selecciona o arrastra sobre los bloques que quieres demoler · Esc termina',
    door:'Selecciona el borde izquierdo o derecho · Puerta de 2 × 4 bloques · Esc cancela',
    buy:'Selecciona un cuarto vacío a la derecha o arriba'
  })[tool.kind]||'':'';
}
function summary(){if(!state)return;$('#credits').textContent=money(state.credits);}
function change(action){if(!hasLock){toast('El hotel está abierto en otra pestaña. Ciérrala y recarga aquí.');return null;}const result=action();if(result?.ok===false)return result;dirty=true;summary();scheduleSave();return result;}
function scheduleSave(){clearTimeout(saveTimer);saveTimer=setTimeout(save,700);}
async function database(){if(dbFailed)return null;if(db)return db;try{db=await new Promise((resolve,reject)=>{const q=indexedDB.open('hitty-hotel',1);q.onupgradeneeded=()=>q.result.createObjectStore('state');q.onsuccess=()=>resolve(q.result);q.onerror=()=>reject(q.error);});return db;}catch{dbFailed=true;return null;}}
async function save(){if(!ready||!hasLock)return;state.lastSaved=Date.now();let saved=false;const connection=await database();if(connection){try{await new Promise((resolve,reject)=>{const tx=connection.transaction('state','readwrite');tx.objectStore('state').put(state,'current');tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);});saved=true;}catch{}}
  try{const json=JSON.stringify(state);if(json.length<3000000){localStorage.setItem(SAVE,json);saved=true;}}catch{}if(!saved)toast('No se pudo guardar. Exporta tu partida desde los créditos.');else dirty=false;
}
async function loadSaved(){const connection=await database();if(connection){const value=await new Promise(resolve=>{const q=connection.transaction('state').objectStore('state').get('current');q.onsuccess=()=>resolve(q.result);q.onerror=()=>resolve(null);});if(value)return value;}try{return JSON.parse(localStorage.getItem(SAVE)||localStorage.getItem(OLD_SAVE)||localStorage.getItem(LEGACY_SAVE)||'null');}catch{return null;}}
const familyName=e=>FAMILY_NAMES[e.family]||(e.family?.startsWith('bc_alpha1_')?'Letras y números · '+e.family.slice(10):e.family?.replace(/^bc_/,'').replaceAll('_',' ')||'Furnis');
function nameOf(e){return e.block?`${familyName(e)}${e.sourceColor!==null&&e.sourceColor!==undefined?' · '+e.sourceColor:''}`:e.name;}
function preview(e){return renderer.preview(e);}
function setTool(next){tool=next;closeWindows();sync();}
function cancelTool(){tool=null;clearSelection();sync();}

// The published Comet skin supplies all window, button, tab and item-slot artwork.
function tabStyle(button,active){button.classList.toggle('active',active);button.classList.toggle('btn-silver',active);button.classList.toggle('btn-muted',!active);button.setAttribute('aria-selected',String(active));}
function showCatalog(group=catalogGroup){catalogGroup=group;catalogSelection=null;catalogLimit=100;$('#catalog-search').value='';renderCatalogPages();renderOffers();openWindow('catalog-window');}
function renderCatalogPages(){
  const construction=!['furniture','rooms'].includes(catalogGroup);
  const families=[...new Set(data.entries.filter(e=>e.block).map(e=>e.family))].sort((a,b)=>familyName({family:a}).localeCompare(familyName({family:b}),'es'));
  const pages=$('#catalog-pages');pages.innerHTML=`<div class="nitro-catalog-main-navigation d-flex flex-column"><div class="nitro-catalog-navigation-section"><button class="layout-grid-item hotel-page ${catalogGroup==='construction'?'active':''}" data-group="construction" role="option" aria-selected="${catalogGroup==='construction'}">Bloques de construcción</button><div class="nitro-catalog-navigation-section">${(construction?families:[]).map(f=>`<button class="layout-grid-item hotel-page ${catalogGroup===f?'active':''}" data-group="${esc(f)}" role="option" aria-selected="${catalogGroup===f}"><span class="text-black">${esc(familyName({family:f}))}</span></button>`).join('')}</div></div><button class="layout-grid-item hotel-page ${catalogGroup==='furniture'?'active':''}" data-group="furniture" role="option" aria-selected="${catalogGroup==='furniture'}">Furnis</button><button class="layout-grid-item hotel-page ${catalogGroup==='rooms'?'active':''}" data-group="rooms" role="option" aria-selected="${catalogGroup==='rooms'}">Cuartos</button></div>`;
  pages.querySelectorAll('[data-group]').forEach(b=>b.onclick=()=>{catalogGroup=b.dataset.group;catalogSelection=null;catalogLimit=100;renderCatalogPages();renderOffers();});
  tabStyle($('#catalog-construction'),!['furniture','rooms'].includes(catalogGroup));tabStyle($('#catalog-furnis'),catalogGroup==='furniture');tabStyle($('#catalog-rooms'),catalogGroup==='rooms');
}
function offerResults(){const term=$('#catalog-search').value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();return data.entries.filter(e=>(catalogGroup==='construction'?e.block:catalogGroup==='furniture'?!e.block:e.family===catalogGroup)&&(!term||`${nameOf(e)} ${e.name} ${e.classname} ${e.native} ${e.id}`.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().includes(term)));}
function renderOffers(){
  if(!ready)return;const offers=$('#catalog-offers');
  if(catalogGroup==='rooms'){catalogSelection='room';offers.innerHTML='<button class="layout-grid-item active hotel-room-offer" id="room-offer" role="option" aria-label="Cuarto vacío" aria-selected="true"><span>Cuarto<br>vacío</span></button>';$('#room-offer').onclick=renderCatalogDetail;$('#catalog-more').hidden=true;renderCatalogDetail();return;}
  const results=offerResults();if(!results.some(e=>e.id===catalogSelection))catalogSelection=results[0]?.id??null;
  offers.innerHTML=results.slice(0,catalogLimit).map(e=>`<button class="layout-grid-item hotel-slot ${catalogSelection===e.id?'active':''}" data-offer="${e.id}" role="option" aria-selected="${catalogSelection===e.id}" aria-label="${esc(nameOf(e))} · ${e.price} créditos · ${e.spanW} × ${e.spanH} tiles" title="${esc(nameOf(e))}"><img alt="" src="${preview(e)}"></button>`).join('');
  offers.querySelectorAll('[data-offer]').forEach(b=>{b.onclick=()=>{catalogSelection=Number(b.dataset.offer);offers.querySelectorAll('[data-offer]').forEach(row=>{row.classList.toggle('active',row===b);row.setAttribute('aria-selected',String(row===b));});renderCatalogDetail();};b.ondblclick=()=>confirmPurchase(catalog.get(Number(b.dataset.offer)));});
  $('#catalog-more').hidden=catalogLimit>=results.length;renderCatalogDetail();
}
function renderCatalogDetail(){
  const item=catalog.get(catalogSelection),room=catalogSelection==='room',image=$('#catalog-preview-image');image.hidden=!item;if(item)image.src=preview(item);
  $('#catalog-item-name').textContent=room?'Cuarto vacío':item?nameOf(item):'';
  $('#catalog-item-info').textContent=room?'18 × 9 tiles interiores':item?`${item.spanW} × ${item.spanH} tiles`:'';
  $('#catalog-note').textContent=room?'Desbloquea una zona vacía que continúa el hotel. Puedes decorarla y construir hasta sus bordes.':item?(item.block?(state.materials.includes(item.id)?'Ya tienes este material en Mis cosas.':'Material de construcción. Una compra permite usarlo sin límite en tus salas.'):`Este furni se entrega en Mis cosas.${item.seat||item.bed?' Doble clic para '+(item.bed?'descansar.':'sentarte.'):item.interaction==='vending'?' Doble clic para usarlo.':item.states?.length>1?' Doble clic para '+(item.interaction==='door'?'abrir o cerrar.':'cambiar su estado.'):''}`):'';
  const q=$('#catalog-quantity');q.disabled=room||!!item?.block;if(q.disabled)q.value=1;
  $('#catalog-price').textContent=room?'700+':item?money(item.price*(item.block?1:Number(q.value)||1)):'';
  $('#buy-selected').disabled=!room&&(!item||item.block&&state.materials.includes(item.id));
}
function confirmPurchase(item){
  if(!item)return;const owned=item.block&&state.materials.includes(item.id),quantity=item.block?1:Number($('#catalog-quantity').value);
  if(!Number.isInteger(quantity)||quantity<1||quantity>100){toast('La cantidad debe estar entre 1 y 100.');return;}
  modal('Confirmar compra',`<div class="purchase-preview"><img src="${preview(item)}" alt="${esc(nameOf(item))}"><p>${esc(nameOf(item))}<br><small>${item.spanW} × ${item.spanH} tiles${!item.block?' · Cantidad: '+quantity:''}</small></p></div><p id="purchase-total">${owned?'Ya tienes este material.':`${money(item.price*quantity)} créditos`}</p><button id="confirm-buy" ${owned?'disabled':''}>Comprar</button>`);
  $('#confirm-buy').onclick=()=>{const result=change(()=>buyItem(state,item,quantity));if(!result)return;if(result.ok){inventorySelection=item.id;renderOffers();renderInventory();$('#modal').close();toast(result.message);}else $('#purchase-total').textContent=result.message;};
}
$('#edit-room').onclick=()=>{if(ready){cancelTool();showEditor();}};
$('#catalog').onclick=()=>showCatalog('construction');$('#catalog-furnis').onclick=()=>showCatalog('furniture');$('#catalog-construction').onclick=()=>showCatalog('construction');$('#catalog-rooms').onclick=()=>showCatalog('rooms');$('#catalog-search').oninput=()=>{catalogLimit=100;renderOffers();};$('#catalog-search-button').onclick=()=>{catalogLimit=100;renderOffers();};$('#catalog-more').onclick=()=>{catalogLimit+=100;renderOffers();};$('#catalog-quantity').oninput=renderCatalogDetail;
$('#buy-selected').onclick=()=>{if(catalogSelection==='room')setTool({kind:'buy'});else confirmPurchase(catalog.get(catalogSelection));};

function showInventory(mode='furni',id=inventorySelection){inventoryMode=['bots','pets','badges'].includes(mode)?mode:'furni';inventorySelection=id;inventoryLimit=100;$('#inventory-search').value='';renderInventory();openWindow('inventory-window');}
function renderInventory(){
  const term=$('#inventory-search').value.toLocaleLowerCase(),all=[...state.materials.map(id=>catalog.get(id)),...Object.keys(state.inventory).filter(id=>state.inventory[id]>0).map(id=>catalog.get(Number(id)))].filter(Boolean);
  const entries=inventoryMode==='furni'?all.filter(e=>`${nameOf(e)} ${e.classname} ${e.id}`.toLocaleLowerCase().includes(term)):[];
  const list=$('#inventory-list');if(!entries.some(e=>e.id===inventorySelection))inventorySelection=entries[0]?.id??null;
  list.innerHTML=entries.length?entries.slice(0,inventoryLimit).map(e=>`<button class="layout-grid-item hotel-slot ${inventorySelection===e.id?'active':''}" data-inventory="${e.id}" role="option" aria-selected="${inventorySelection===e.id}" aria-label="${esc(nameOf(e))} · ${e.block?'material ilimitado':state.inventory[e.id]+' unidades'}" title="${esc(nameOf(e))}"><img src="${preview(e)}" alt=""><span class="hotel-item-count">${e.block?'∞':state.inventory[e.id]}</span></button>`).join(''):'<div class="hotel-empty"><div class="empty-image"></div><strong>No tienes objetos en esta sección.</strong></div>';
  if(entries.length>inventoryLimit){const more=document.createElement('button');more.className='btn btn-primary';more.textContent=`Mostrar más (${inventoryLimit} / ${entries.length})`;more.onclick=()=>{inventoryLimit+=100;renderInventory();};list.append(more);}
  document.querySelectorAll('[data-inventory-tab]').forEach(b=>tabStyle(b,b.dataset.inventoryTab===inventoryMode));
  const item=entries.find(e=>e.id===inventorySelection);$('#place-selected').disabled=!item;$('#inventory-item-name').textContent=item?nameOf(item):'';$('#inventory-detail').textContent=item?(item.block?'Material de construcción · uso ilimitado':`${item.spanW} × ${item.spanH} tiles`):'';
  $('#inventory-preview').hidden=!item;if(item)$('#inventory-preview').src=preview(item);
  list.querySelectorAll('[data-inventory]').forEach(b=>{b.onclick=()=>{inventorySelection=Number(b.dataset.inventory);renderInventory();};b.ondblclick=()=>{inventorySelection=Number(b.dataset.inventory);beginPlacement();};});
}
function beginPlacement(){const item=catalog.get(inventorySelection);if(!item)return;if(item.block){if(!state.materials.includes(item.id))return;setTool({kind:'material',item,mode:'build'});}else if(state.inventory[item.id]>0)setTool({kind:'furniture',item});}
$('#inventory').onclick=()=>showInventory();document.querySelectorAll('[data-inventory-tab]').forEach(b=>b.onclick=()=>showInventory(b.dataset.inventoryTab,null));$('#inventory-refresh').onclick=renderInventory;$('#inventory-search').oninput=()=>{inventoryLimit=100;renderInventory();};$('#place-selected').onclick=beginPlacement;

function showEditor(){if(!selectedRoom)selectedRoom=state.rooms[0];$('#editor-room').textContent=`Piso ${selectedRoom.floor+1} · columna ${selectedRoom.col+1} · ${OUTER_COLS} × ${OUTER_ROWS-1} tiles interiores`;const select=$('#editor-material'),before=Number(select.value);select.innerHTML=state.materials.map(id=>catalog.get(id)).filter(Boolean).map(e=>`<option value="${e.id}">${esc(nameOf(e))}</option>`).join('');if(state.materials.includes(before))select.value=before;editorPreview();$('#goto-floor').value=selectedRoom.floor+1;$('#goto-col').value=selectedRoom.col+1;openWindow('editor-window');}
function editorPreview(){const item=catalog?.get(Number($('#editor-material').value));if(!item)return;$('#editor-preview').src=preview(item);$('#editor-material-info').textContent=`${nameOf(item)} · ${item.spanW} × ${item.spanH} tiles · uso ilimitado`;}$('#editor-material').onchange=editorPreview;
$('#editor-build').onclick=()=>setTool({kind:'material',item:catalog.get(Number($('#editor-material').value)),mode:'build'});$('#editor-background').onclick=()=>setTool({kind:'material',item:catalog.get(Number($('#editor-material').value)),mode:'background'});$('#editor-demolish').onclick=()=>setTool({kind:'demolish'});$('#editor-door').onclick=()=>setTool({kind:'door'});$('#editor-showroom').onclick=()=>{const room=state.showroom&&roomAt(state,0,state.showroom.startCol);if(room){scene.focus(room);$('#editor-window').hidden=true;}};$('#editor-focus').onclick=()=>scene.focus(selectedRoom);$('#editor-shop').onclick=()=>showCatalog('construction');
$('#goto-room').onclick=()=>{const floor=Number($('#goto-floor').value)-1,col=Number($('#goto-col').value)-1;if(!Number.isInteger(floor)||floor<0||floor>=MAX_FLOORS||!Number.isInteger(col)||col<0||col>=COLS){toast('El edificio tiene 1.000 pisos y 1.000 columnas.');return;}scene.focus({id:selectedRoom.id,floor,col});$('#editor-window').hidden=true;};
function confirmRoom(floor,col){if(!canBuyRoom(state,floor,col)){toast('Puedes comprar cuartos contiguos a los que ya tienes.');return;}const price=roomPrice(floor,col);modal('Comprar cuarto',`<p>Cuarto grande · piso ${floor+1} · columna ${col+1}</p><p>${OUTER_COLS} × ${OUTER_ROWS-1} tiles para decorar. La zona continúa el hotel y viene vacía, sin separadores automáticos.</p><p>${price} créditos</p><button id="confirm-room">Comprar</button>`);$('#confirm-room').onclick=()=>{const result=change(()=>buyRoom(state,floor,col));if(!result)return;if(result.ok){selectedRoom=result.room;tool=null;$('#modal').close();sync();}toast(result.message);};}

// Clicking a wall or floor only selects its room. It never opens catalog/inventory.
function clickScene(x,y){if(!ready)return;const hit=scene.locate(x,y);scene.hover=hit;if(tool){applyTool(hit,true);return;}if(selection.length&&!$('#item-menu').hidden){const entry=objectAt(hit);if(entry&&!selection.some(e=>selectionKey(e)===selectionKey(entry))){showSelection([entry],x,y);return;}}clearSelection();sync();if(!hit.room){if(hit.col<0){const entrance=roomAt(state,0,0);if(entrance){const result=change(()=>requestWalk(state,entrance,hit.point.x/TILE));if(result?.ok===false)toast(result.message);}return;}confirmRoom(hit.floor,hit.col);return;}selectedRoom=hit.room;sync();const result=change(()=>requestWalk(state,hit.room,hit.tx+.5));if(result?.ok===false)toast(result.message);}

function applyTool(hit,announce=false){if(!tool)return;if(tool.kind==='buy'){confirmRoom(hit.floor,hit.col);return;}if(!hit.room){if(announce)toast('Selecciona un tile dentro de tu sala comprada.');return;}let result;
  if(tool.kind==='selection')result=change(()=>moveSelection(state,tool.entries,hit.room,hit.tx,hit.ty));
  else if(tool.kind==='furniture')result=change(()=>placeFromInventory(state,hit.room,tool.item,hit.tx,hit.ty));
  else if(tool.kind==='move')result=change(()=>moveItem(hit.room,selectedFurniture,tool.item,hit.tx,hit.ty,state));
  else if(tool.kind==='material')result=change(()=>applyMaterial(state,hit.room,tool.item,hit.tx,hit.ty,tool.mode));
  else if(tool.kind==='demolish')result=change(()=>demolish(hit.room,hit.tx,hit.ty,state));
  else if(tool.kind==='door')result=change(()=>installDoor(hit.room,hit.tx,hit.ty,state));
  if(!result)return;if(announce||result.ok===false)toast(result.message);
  if(result.ok){selectedRoom=hit.room;if(tool.kind==='furniture'){selectedFurniture=result.item;if(!(state.inventory[tool.item.id]>0))tool=null;renderInventory();}else if(tool.kind==='selection'){tool=null;clearSelection();}else if(tool.kind==='move'||tool.kind==='door')tool=null;sync();}
}
$('#use-item').onclick=()=>{if(!selectedFurniture)return;const result=change(()=>useFurniture(state,selectedRoom,selectedFurniture,catalog.get(selectedFurniture.catalogId)));if(result)toast(result.message);$('#item-menu').hidden=true;};
$('#close-item').onclick=()=>{clearSelection();sync();};
$('#move-item').onclick=()=>{if(selection.length)setTool({kind:'selection',entries:[...selection]});};
$('#pickup-item').onclick=()=>{const result=change(()=>pickupSelection(state,selection));if(result?.ok){clearSelection();renderInventory();sync();}if(result)toast(result.message);};

// Original friends window layout, with unavailable social operations kept explicit.
$('#friends').onclick=()=>openWindow('friends-window');$('#friends-refresh').onclick=()=>toast('No hay una sesión social del cliente conectada.');
$('#settings').onclick=()=>{if(!ready)return;modal('Partida',`<p>Guardado automático en este navegador. El edificio admite hasta 1.000 pisos y 1.000 columnas; solo se cargan los cuartos visibles.</p><button id="export-save">Exportar partida</button><button id="import-save">Importar partida</button><button id="restore-backup">Recuperar hotel anterior</button><button id="pause-game">${state.paused?'Reanudar':'Pausar'}</button><button id="new-hotel">Hotel nuevo</button><input id="import-file" type="file" accept="application/json,.json" class="import-file"><p id="save-note" class="note">${state.rooms.length} cuartos comprados · ${state.materials.length} materiales desbloqueados</p>`);
  $('#export-save').onclick=()=>{const url=URL.createObjectURL(new Blob([JSON.stringify({...state,lastSaved:Date.now()})],{type:'application/json'})),a=document.createElement('a');a.href=url;a.download='hitty-hotel-partida-v3.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);};
  $('#import-save').onclick=()=>$('#import-file').click();$('#import-file').onchange=async event=>{const file=event.target.files[0];if(!file)return;if(file.size>64e6){$('#save-note').textContent='El archivo supera 64 MB.';return;}try{const restored=restoreGame(JSON.parse(await file.text()),catalog);change(()=>{try{localStorage.setItem('hitty-hotel-backup-v2',JSON.stringify(state));}catch{}state=restored;ensureShowroom(state,catalog);selectedRoom=state.rooms[0];clearSelection();tool=null;sync();scene.focus(selectedRoom);$('#modal').close();});}catch{$('#save-note').textContent='No se pudo importar esta partida.';}};
  $('#restore-backup').onclick=()=>{try{const backup=localStorage.getItem('hitty-hotel-backup-v2');if(!backup){$('#save-note').textContent='No hay una copia anterior.';return;}const restored=restoreGame(JSON.parse(backup),catalog);change(()=>{localStorage.setItem('hitty-hotel-backup-v2',JSON.stringify(state));state=restored;ensureShowroom(state,catalog);selectedRoom=state.rooms[0];clearSelection();tool=null;sync();scene.focus(selectedRoom);$('#modal').close();toast('Hotel anterior recuperado.');});}catch{$('#save-note').textContent='No se pudo recuperar la copia.';}};
  $('#pause-game').onclick=()=>change(()=>{state.paused=!state.paused;$('#modal').close();toast(state.paused?'Hotel en pausa.':'Hotel abierto.');});
  $('#new-hotel').onclick=()=>{modal('Hotel nuevo','<p>El hotel actual tendrá una copia de seguridad local. El nuevo comenzará con un solo cuarto vacío.</p><button id="confirm-new">Crear hotel nuevo</button>');$('#confirm-new').onclick=()=>change(()=>{try{localStorage.setItem('hitty-hotel-backup-v2',JSON.stringify(state));}catch{}state=newGame();ensureShowroom(state,catalog);selectedRoom=state.rooms[0];clearSelection();tool=null;sync();scene.focus(selectedRoom);$('#modal').close();});};
};

// Move native-style windows by their title bars.
document.querySelectorAll('section.client-window').forEach(win=>{let moving=null;const header=win.querySelector('.window-title');header.onpointerdown=event=>{if(event.target.closest('button'))return;const r=win.getBoundingClientRect();win.style.transform='none';win.style.left=r.left+'px';win.style.top=r.top+'px';win.style.zIndex=++windowZ;moving={x:event.clientX-r.left,y:event.clientY-r.top};header.setPointerCapture(event.pointerId);};header.onpointermove=event=>{if(!moving)return;win.style.left=Math.max(0,Math.min(innerWidth-60,event.clientX-moving.x))+'px';win.style.top=Math.max(0,Math.min(innerHeight-40,event.clientY-moving.y))+'px';};header.onpointerup=header.onpointercancel=()=>moving=null;});
let space=false;
installPointerControls($('#hotel'),{
  getState:()=>({ready,scene,tool,space}),applyTool,cancelTool,clickScene,secondaryClick,
  selectRectangle:(rect,x,y)=>showSelection(objectsInRect(state,rect),x,y),
  hideMenu:()=>$('#item-menu').hidden=true,resetSecondary:()=>lastSecondary=null,
});
$('#hotel').ondblclick=event=>{if(!ready||tool||event.button!==0)return;const hit=scene.locate(event.offsetX,event.offsetY);let result;if(hit.door)result=change(()=>useDoor(state,hit.room,hit.door));else if(hit.item)result=change(()=>useFurniture(state,hit.itemRoom||hit.room,hit.item,catalog.get(hit.item.catalogId),(hit.point.x-roomRect(hit.itemRoom||hit.room).x)/TILE));$('#item-menu').hidden=true;if(result)toast(result.message);};$('#hotel').addEventListener('wheel',event=>{if(!ready)return;event.preventDefault();scene.zoomBy(event.deltaY>0?.9:1.1,event.offsetX,event.offsetY);},{passive:false});
document.addEventListener('keydown',event=>{if(event.key==='Escape'){cancelTool();closeWindows();}if(event.target.matches('input,select,textarea'))return;if(event.code==='Space'){space=true;event.preventDefault();}if(!ready)return;if(event.key.toLowerCase()==='i')showInventory();if(event.key.toLowerCase()==='c')showCatalog('construction');if(event.key.toLowerCase()==='b')showEditor();if(event.key==='Home')scene.focus(selectedRoom);if(event.key==='+')scene.zoomBy(1.15);if(event.key==='-')scene.zoomBy(1/1.15);});document.addEventListener('keyup',event=>{if(event.code==='Space')space=false;});
let lastFrame=performance.now(),lastWall=Date.now(),simulationSeconds=0,saveSeconds=0;
function frame(now){const elapsed=(now-lastFrame)/1000,dt=Math.min(.1,elapsed);lastFrame=now;const wall=Date.now(),seconds=Math.max(0,(wall-lastWall)/1000);lastWall=wall;if(hasLock){if(advancePlayer(state,elapsed))dirty=true;if(seconds>=120){const earned=settleOffline(state,wall,catalog);if(earned)toast(`Tu hotel ganó ${money(earned)} créditos durante tu ausencia.`);summary();scheduleSave();}else{simulationSeconds+=seconds;if(simulationSeconds>=1){const step=Math.min(120,Math.floor(simulationSeconds));simulationSeconds-=step;for(const e of advance(state,step,catalog)){if(e.type==='payment')scene.payment(e);}summary();dirty=true;}}}scene.draw(dt);saveSeconds+=dt;if(saveSeconds>=5){saveSeconds=0;if(dirty)save();}requestAnimationFrame(frame);}
document.addEventListener('visibilitychange',()=>{if(document.hidden)save();});window.addEventListener('pagehide',save);
async function init(){try{const response=await fetch('/hotel/catalog-v2.json?v=hotel22');if(!response.ok)throw Error('Catálogo no disponible.');data=await response.json();catalog=new Map(data.entries.map(e=>[e.id,e]));if(navigator.locks){await new Promise(resolve=>navigator.locks.request(OLD_SAVE,{ifAvailable:true},async lock=>{hasLock=!!lock;resolve();if(lock)await new Promise(release=>window.addEventListener('pagehide',release,{once:true}));}));}else hasLock=true;
    const saved=await loadSaved();try{state=saved?restoreGame(saved,catalog):newGame();}catch{state=newGame();toast('Se abrió un hotel seguro. La partida anterior sigue en el almacenamiento local.');}ensureShowroom(state,catalog);const migrated=saved&&saved.version<3;const earned=hasLock?settleOffline(state,Date.now(),catalog):0;renderer=new FurnitureRenderer(catalog);const [kekos]=await Promise.all([loadKekos(),renderer.load()]);selectedRoom=state.rooms[0];scene=new HotelScene($('#hotel'),state,catalog,renderer,kekos);ready=true;sync();summary();renderCatalogPages();renderOffers();renderInventory();$('#load-note').hidden=true;save();lastFrame=performance.now();lastWall=Date.now();requestAnimationFrame(frame);if(!hasLock)toast('Modo de observación: esta partida está abierta en otra pestaña.');else if(migrated)toast('Hotel actualizado. Tu keko se mueve con un clic; Editar sala o B abre el editor.');else if(earned)toast(`Tu hotel ganó ${money(earned)} créditos durante tu ausencia.`);
  }catch(error){console.error(error);$('#load-note').innerHTML='No se pudo abrir el hotel.<button id="retry-load">Volver a intentar</button>';$('#retry-load').onclick=()=>location.reload();}}
init();

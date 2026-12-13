const config = JSON.parse(document.getElementById('world-config').textContent);
const canvas = document.getElementById('scene');
const ctx = canvas.getContext('2d');
const miniCanvas = document.getElementById('mini-map');
const miniCtx = miniCanvas.getContext('2d');
const $ = id => document.getElementById(id);
const state = { x: 0, y: 0, houseId: null, dungeon: null, dungeonMap: null, progress: null, home: null, players: [], houses: [], houseItems: [], hover: null, admitted: false, catalog: null, catalogResults: [], catalogQuery: '', catalogPage: 0, catalogMore: false, catalogLoaded: false, credits: 0, inventory: [], inventoryLoaded: false, chunks: new Map(), loading: new Set(), lastMessage: 0, keys: new Set(), route: [], moving: false, placement: false, placementItemId: null, rotation: 0, panel: 'inventory', selectedCategory: 'all', friends: [], friendRequests: [], people: [], friendQuery: '', directFriend: null, directMessages: [], selectedPlayer: null };
const imageCache = new Map();
const biomeNames = ['Plaza Central', 'Pradera', 'Bosque', 'Ruinas', 'Camino', 'Parcela', 'Mazmorra', 'Muro'];
const biomeColors = ['#d9c9a2', '#9bc78d', '#619974', '#9b9a88', '#bdad8e', '#c8d49d', '#667b7e', '#33434c'];
const kindNames = { tree: 'Árboles', plant: 'Plantas', seat: 'Asientos', table: 'Mesas', wall: 'Paredes', lamp: 'Luces', stone: 'Piedras' };
let cssWidth = 0, cssHeight = 0, ratio = 1, toastTimer = null, pollBusy = false, pendingEnter = null;
let chunkQueue = [], activeChunkRequests = 0;

function image(url) {
  if (!imageCache.has(url)) {
    const img = new Image();
    img.onload = () => render();
    img.onerror = () => { img.failed = true; };
    img.src = url;
    imageCache.set(url, img);
  }
  return imageCache.get(url);
}
function icon(name) { return `${config.cdmUrl}/dcr/hof_furni/icon/${encodeURIComponent(name)}_icon.png`; }
function api(action, data = null, query = {}) {
  const url = `/world/api.php?${new URLSearchParams({ action, ...query })}`;
  const options = { credentials: 'same-origin' };
  if (data) { options.method = 'POST'; options.body = new URLSearchParams({ csrf: config.csrf, ...data }); }
  return fetch(url, options).then(async response => {
    const result = await response.json();
    if (!response.ok || result.error) throw new Error(result.error || 'No se pudo conectar.');
    return result;
  });
}
async function mobileAction(action, fields = {}) {
  const response = await fetch('/mobile/friends-action', { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action, ...fields }) });
  const result = await response.json();
  if (!response.ok || !result.success) throw new Error(result.response || 'No se pudo actualizar la lista de amigos.');
  return result.data || {};
}
function toast(message) {
  const el = $('toast'); el.textContent = message; el.classList.add('show');
  clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
}
function resize() {
  ratio = Math.min(devicePixelRatio || 1, 2); cssWidth = canvas.clientWidth; cssHeight = canvas.clientHeight;
  canvas.width = Math.round(cssWidth * ratio); canvas.height = Math.round(cssHeight * ratio);
  render();
}
function screen(x, y) {
  return { x: cssWidth / 2 + (x - y - state.x + state.y) * 32,
    y: cssHeight / 2 + (x + y - state.x - state.y) * 16 };
}
function tileAt(x, y) {
  if (state.dungeon) {
    if (!state.dungeonMap || x < 0 || y < 0 || x >= 21 || y >= 21) return null;
    return [state.dungeonMap[x + y * 21] === 0 ? 6 : 7, -1, -1];
  }
  if (state.houseId !== null) return [1, -1, -1];
  const cx = Math.floor(x / 24), cy = Math.floor(y / 24), chunk = state.chunks.get(`${cx},${cy}`);
  return chunk?.tiles[(y - cy * 24) * 24 + (x - cx * 24)] || null;
}
function plotAt(x, y) { return ((x - 12) % 24 + 24) % 24 === 0 && ((y - 12) % 24 + 24) % 24 === 0 && (Math.abs(x) > 18 || Math.abs(y) > 18); }
function houseAt(x, y) { return state.houses.find(h => Math.abs(Number(h.x) - x) <= 2 && Math.abs(Number(h.y) - y) <= 2); }
function occupied(x, y) { return state.houses.some(h => Math.abs(Number(h.x) - x) <= 2 && Math.abs(Number(h.y) - y) <= 2); }
function placedAt(x, y) {
  return state.houseItems.find(item => {
    const width = Number(item.rotation) ? Number(item.length) : Number(item.width);
    const length = Number(item.rotation) ? Number(item.width) : Number(item.length);
    return x >= Number(item.x) && x < Number(item.x) + width && y >= Number(item.y) && y < Number(item.y) + length;
  });
}
function walkable(x, y) {
  if (state.dungeon) return tileAt(x, y)?.[0] === 6;
  if (state.houseId !== null) return x >= 1 && x <= 10 && y >= 1 && y <= 8 && (!placedAt(x, y) || placedAt(x, y).allow_walk === '1');
  const tile = tileAt(x, y);
  return !!tile && tile[1] < 0 && !occupied(x, y);
}
function pumpChunks() {
  while (activeChunkRequests < 4 && chunkQueue.length) {
    const { cx, cy, key } = chunkQueue.shift();
    activeChunkRequests++;
    fetch(`/world/api.php?action=chunk&cx=${cx}&cy=${cy}`, { credentials: 'same-origin' })
      .then(response => response.json()).then(chunk => {
        if (Array.isArray(chunk.tiles)) { state.chunks.set(key, chunk); render(); }
      }).catch(() => {}).finally(() => { activeChunkRequests--; state.loading.delete(key); pumpChunks(); });
  }
}
function loadChunks() {
  if (state.houseId !== null || state.dungeon || !state.admitted) return;
  const xRadius = Math.ceil(cssWidth / 64 + cssHeight / 32) / 2 + 6;
  const minX = Math.floor((state.x - xRadius) / 24), maxX = Math.floor((state.x + xRadius) / 24);
  const minY = Math.floor((state.y - xRadius) / 24), maxY = Math.floor((state.y + xRadius) / 24);
  const needed = [];
  for (let cy = minY; cy <= maxY; cy++) for (let cx = minX; cx <= maxX; cx++) {
    const key = `${cx},${cy}`;
    if (state.chunks.has(key) || state.loading.has(key)) continue;
    state.loading.add(key);
    needed.push({ cx, cy, key });
  }
  needed.sort((a, b) => Math.abs(a.cx - state.x / 24) + Math.abs(a.cy - state.y / 24) - Math.abs(b.cx - state.x / 24) - Math.abs(b.cy - state.y / 24));
  chunkQueue.push(...needed);
  pumpChunks();
  if (state.chunks.size > 90) {
    const centerX = Math.floor(state.x / 24), centerY = Math.floor(state.y / 24);
    for (const key of state.chunks.keys()) {
      const [cx, cy] = key.split(',').map(Number);
      if (Math.max(Math.abs(cx - centerX), Math.abs(cy - centerY)) > 4) state.chunks.delete(key);
    }
  }
}
function diamond(px, py, color, edge) {
  ctx.beginPath(); ctx.moveTo(px, py - 16); ctx.lineTo(px + 32, py); ctx.lineTo(px, py + 16); ctx.lineTo(px - 32, py); ctx.closePath();
  ctx.fillStyle = color; ctx.fill(); ctx.strokeStyle = edge; ctx.lineWidth = 1; ctx.stroke();
}
function drawSprite(url, px, py, width = 45, height = 45) {
  const img = image(url);
  if (img.complete && img.naturalWidth && !img.failed) {
    ctx.drawImage(img, Math.round(px - width / 2), Math.round(py - height + 10), width, height);
    return true;
  }
  return false;
}
function drawAvatar(player) {
  const px = screen(Number(player.x), Number(player.y));
  if (px.x < -60 || px.x > cssWidth + 60 || px.y < -80 || px.y > cssHeight + 80) return;
  ctx.fillStyle = '#0a243866'; ctx.beginPath(); ctx.ellipse(px.x, px.y + 8, 16, 6, 0, 0, Math.PI * 2); ctx.fill();
  const avatar = `/mobile/avatar-image?look=${encodeURIComponent(player.look || '')}&head=0`;
  if (!drawSprite(avatar, px.x, px.y + 2, 44, 70)) {
    ctx.fillStyle = Number(player.id) === config.userId ? '#ffc64a' : '#6ed6db';
    ctx.fillRect(px.x - 10, px.y - 27, 20, 28); ctx.beginPath(); ctx.arc(px.x, px.y - 34, 10, 0, 7); ctx.fill();
  }
  const label = String(player.username || '').slice(0, 16);
  ctx.font = 'bold 11px Nunito Sans,Arial';
  const width = ctx.measureText(label).width + 14;
  ctx.fillStyle = Number(player.id) === config.userId ? '#2b6080ee' : '#152c3be6';
  ctx.fillRect(px.x - width / 2, px.y - 81, width, 18);
  ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.fillText(label, px.x, px.y - 68);
}
function renderMiniMap() {
  miniCtx.fillStyle = '#173443'; miniCtx.fillRect(0, 0, 144, 144);
  if (!state.admitted) return;
  for (let dy = -12; dy <= 12; dy++) for (let dx = -12; dx <= 12; dx++) {
    const x = state.x + dx, y = state.y + dy;
    const tile = state.houseId !== null ? (x >= 0 && x <= 11 && y >= 0 && y <= 9 ? [1] : null) : tileAt(x, y);
    if (!tile) continue;
    miniCtx.fillStyle = state.houseId !== null ? '#c3ad8a' : biomeColors[tile[0]];
    miniCtx.fillRect(72 + dx * 5, 72 + dy * 5, 5, 5);
  }
  if (state.houseId === null && !state.dungeon) for (const home of state.houses) {
    miniCtx.fillStyle = '#e7a54e'; miniCtx.fillRect(70 + (Number(home.x) - state.x) * 5, 70 + (Number(home.y) - state.y) * 5, 9, 9);
  }
  for (const player of state.players) {
    if (Number(player.id) === config.userId) continue;
    miniCtx.fillStyle = '#77e5dd'; miniCtx.fillRect(71 + (Number(player.x) - state.x) * 5, 71 + (Number(player.y) - state.y) * 5, 4, 4);
  }
  miniCtx.fillStyle = '#ffd157'; miniCtx.fillRect(68, 68, 9, 9);
}
function render() {
  if (!cssWidth || !cssHeight) return;
  ctx.setTransform(ratio, 0, 0, ratio, 0, 0); ctx.imageSmoothingEnabled = false;
  const bg = ctx.createLinearGradient(0, 0, 0, cssHeight); bg.addColorStop(0, '#526f75'); bg.addColorStop(1, '#1e4254');
  ctx.fillStyle = bg; ctx.fillRect(0, 0, cssWidth, cssHeight);
  if (!state.admitted) { renderMiniMap(); return; }
  const radius = Math.ceil(cssWidth / 64 + cssHeight / 32) / 2 + 5;
  const range = state.houseId !== null ? { minX: 0, maxX: 11, minY: 0, maxY: 9 } : state.dungeon ? { minX: 0, maxX: 20, minY: 0, maxY: 20 } : { minX: Math.floor(state.x - radius), maxX: Math.ceil(state.x + radius), minY: Math.floor(state.y - radius), maxY: Math.ceil(state.y + radius) };
  const decorations = [];
  for (let sum = range.minX + range.minY; sum <= range.maxX + range.maxY; sum++) {
    for (let x = range.minX; x <= range.maxX; x++) {
      const y = sum - x; if (y < range.minY || y > range.maxY) continue;
      const pos = screen(x, y); if (pos.x < -95 || pos.x > cssWidth + 95 || pos.y < -120 || pos.y > cssHeight + 120) continue;
      const tile = tileAt(x, y); if (!tile) continue;
      let color = biomeColors[tile[0]];
      if (state.houseId !== null) color = (x === 0 || x === 11 || y === 0 || y === 9) ? '#8c785d' : ((x + y) % 2 ? '#c9af88' : '#d8bc91');
      if (((x * 13 + y * 17) & 3) === 0 && state.houseId === null) color = lighten(color, 7);
      diamond(pos.x, pos.y, color, state.houseId !== null ? '#9d8465' : '#25433355');
      if (state.dungeon && tile[0] === 7) { ctx.fillStyle = '#344953'; ctx.fillRect(pos.x - 31, pos.y - 25, 62, 24); ctx.fillStyle = '#698087'; ctx.fillRect(pos.x - 31, pos.y - 29, 62, 5); }
      if (tile[1] >= 0 && state.catalog) {
        const kinds = Object.keys(state.catalog.palette), item = state.catalog.palette[kinds[tile[1]]]?.[tile[2]];
        if (item) decorations.push({ depth: x + y, type: 'furni', x: pos.x, y: pos.y, item, kind: item.kind });
      }
      if (state.houseId === null && !state.dungeon && tile[0] === 6) decorations.push({ depth: x + y, type: 'dungeon', x: pos.x, y: pos.y });
      if (state.houseId === null && !state.dungeon && plotAt(x, y) && !state.houses.some(h => Number(h.x) === x && Number(h.y) === y))
        decorations.push({ depth: x + y, type: 'plot', x: pos.x, y: pos.y });
    }
  }
  if (state.houseId !== null) {
    for (let x = 1; x <= 10; x++) {
      const pos = screen(x, 1); ctx.fillStyle = '#8e7358'; ctx.fillRect(pos.x - 30, pos.y - 56, 60, 42);
    }
    for (const item of state.houseItems) {
      const width = Number(item.rotation) ? Number(item.length) : Number(item.width);
      const length = Number(item.rotation) ? Number(item.width) : Number(item.length);
      const pos = screen(Number(item.x) + (width - 1) / 2, Number(item.y) + (length - 1) / 2);
      decorations.push({ depth: Number(item.x) + Number(item.y) + width + length - 1, type: 'placed', x: pos.x, y: pos.y, item, size: 42 + 12 * Math.max(width, length) });
    }
  } else if (!state.dungeon) {
    for (const house of state.houses) { const pos = screen(Number(house.x), Number(house.y)); decorations.push({ depth: Number(house.x) + Number(house.y), type: 'house', x: pos.x, y: pos.y, house }); }
    if (Math.abs(state.x) < 20 && Math.abs(state.y) < 20) { const pos = screen(0, 0); decorations.push({ depth: 0, type: 'plaza', x: pos.x, y: pos.y }); }
  }
  if (state.dungeon) { const pos = screen(1, 1); decorations.push({ depth: 2, type: 'dungeon-exit', x: pos.x, y: pos.y }); }
  for (const player of state.players) decorations.push({ depth: Number(player.x) + Number(player.y) + .5, type: 'avatar', player });
  decorations.sort((a, b) => a.depth - b.depth);
  for (const item of decorations) {
    if (item.type === 'avatar') { drawAvatar(item.player); continue; }
    if (item.type === 'furni') {
      const size = item.kind === 'tree' ? 66 : item.kind === 'wall' ? 55 : 45;
      drawSprite(icon(item.item.classname), item.x, item.y, size, size); continue;
    }
    if (item.type === 'placed') {
      drawSprite(icon(item.item.classname), item.x, item.y, item.size, item.size);
      continue;
    }
    if (item.type === 'plot') {
      ctx.fillStyle = state.placement ? '#ffdf79aa' : '#e2eeb370';
      ctx.beginPath(); ctx.arc(item.x, item.y - 12, 12, 0, 7); ctx.fill();
      drawSprite(icon(state.catalog?.permit.classname || 'hblooza_spacerent5x5'), item.x, item.y - 3, 38, 38);
    }
    if (item.type === 'dungeon' || item.type === 'dungeon-exit') {
      ctx.fillStyle = item.type === 'dungeon' ? '#172a32' : '#2f7880'; ctx.fillRect(item.x - 18, item.y - 35, 36, 34);
      ctx.fillStyle = '#85e2d4'; ctx.fillRect(item.x - 12, item.y - 29, 24, 4);
      ctx.fillStyle = '#f2f7ed'; ctx.font = 'bold 10px Nunito Sans,Arial'; ctx.textAlign = 'center';
      ctx.fillText(item.type === 'dungeon' ? 'MAZMORRA' : 'SALIDA', item.x, item.y - 40);
    }
    if (item.type === 'house') {
      ctx.fillStyle = '#213c4555'; ctx.beginPath(); ctx.ellipse(item.x, item.y + 12, 38, 13, 0, 0, 7); ctx.fill();
      if (!drawSprite(icon('house'), item.x, item.y + 5, 92, 94)) {
        ctx.fillStyle = '#d8a966'; ctx.fillRect(item.x - 28, item.y - 51, 56, 52);
        ctx.fillStyle = '#ad5b50'; ctx.beginPath(); ctx.moveTo(item.x - 35, item.y - 50); ctx.lineTo(item.x, item.y - 81); ctx.lineTo(item.x + 35, item.y - 50); ctx.fill();
      }
      ctx.fillStyle = item.house.is_open == 1 ? '#b1f59a' : '#f3a9a1';
      ctx.fillRect(item.x - 11, item.y - 23, 22, 7);
      ctx.fillStyle = '#fff'; ctx.font = 'bold 10px Nunito Sans,Arial'; ctx.textAlign = 'center'; ctx.fillText(`${item.house.owner}`, item.x, item.y - 91);
    }
    if (item.type === 'plaza') {
      ctx.fillStyle = '#20758a'; ctx.beginPath(); ctx.arc(item.x, item.y - 2, 22, 0, 7); ctx.fill();
      ctx.fillStyle = '#8ce9e7'; ctx.beginPath(); ctx.arc(item.x, item.y - 8, 15, 0, 7); ctx.fill();
      ctx.fillStyle = '#fff'; ctx.font = 'bold 11px Nunito Sans,Arial'; ctx.textAlign = 'center'; ctx.fillText('PLAZA', item.x, item.y - 36);
    }
  }
  if (state.hover && (state.placement || state.placementItemId !== null)) {
    const p = screen(state.hover.x, state.hover.y);
    diamond(p.x, p.y, '#ffd86788', '#ffedb6');
    if (state.placementItemId !== null) {
      const item = state.inventory.find(candidate => Number(candidate.id) === state.placementItemId);
      if (item) drawSprite(icon(item.classname), p.x, p.y, 58, 58);
    }
  }
  renderMiniMap();
}
function lighten(hex, amount) { const n = parseInt(hex.slice(1), 16); const r = Math.min(255, (n >> 16) + amount), g = Math.min(255, ((n >> 8) & 255) + amount), b = Math.min(255, (n & 255) + amount); return `rgb(${r},${g},${b})`; }
function worldPoint(event) {
  const rect = canvas.getBoundingClientRect(), sx = event.clientX - rect.left - cssWidth / 2, sy = event.clientY - rect.top - cssHeight / 2;
  const a = sx / 32 + state.x - state.y, b = sy / 16 + state.x + state.y;
  return { x: Math.round((a + b) / 2), y: Math.round((b - a) / 2) };
}
function nearbyHouse(point) { return state.houses.find(h => Math.abs(Number(h.x) - point.x) <= 3 && Math.abs(Number(h.y) - point.y) <= 3); }
function nearbyDungeon(point) {
  for (const chunk of state.chunks.values()) if (chunk.entrance && Math.abs(chunk.entrance.x - point.x) <= 1 && Math.abs(chunk.entrance.y - point.y) <= 1) return chunk.entrance;
  return null;
}
function pathTo(goalX, goalY) {
  if (Math.abs(goalX - state.x) + Math.abs(goalY - state.y) > 65) return [];
  const start = `${state.x},${state.y}`, queue = [[state.x, state.y]], parents = new Map([[start, null]]);
  for (let i = 0; i < queue.length && i < 7000; i++) {
    const [x, y] = queue[i]; if (x === goalX && y === goalY) {
      const result = []; let key = `${x},${y}`;
      while (key !== start) { const parent = parents.get(key); const [px, py] = parent.split(',').map(Number), [cx, cy] = key.split(',').map(Number); result.push([cx - px, cy - py]); key = parent; }
      return result.reverse();
    }
    for (const [dx, dy] of [[1,0],[-1,0],[0,1],[0,-1]]) {
      const nx = x + dx, ny = y + dy, key = `${nx},${ny}`;
      if (parents.has(key) || Math.abs(nx - state.x) + Math.abs(ny - state.y) > 70 || !walkable(nx, ny)) continue;
      parents.set(key, `${x},${y}`); queue.push([nx, ny]);
    }
  }
  return [];
}
async function step(dx, dy) {
  if (state.moving || !state.admitted) return;
  state.moving = true;
  try {
    const result = await api('move', { dx, dy });
    state.x = result.x; state.y = result.y;
    const me = state.players.find(p => Number(p.id) === config.userId); if (me) { me.x = state.x; me.y = state.y; }
    updatePlace(); render(); loadChunks();
    if (pendingEnter && Math.abs(state.x - Number(pendingEnter.x)) <= (pendingEnter.kind === 'dungeon' ? 4 : 5) && Math.abs(state.y - Number(pendingEnter.y)) <= (pendingEnter.kind === 'dungeon' ? 4 : 5)) {
      const target = pendingEnter; pendingEnter = null; state.route = [];
      if (target.kind === 'dungeon') enterDungeon(target); else enterHouse(target);
    }
  } catch (error) { state.route = []; toast(error.message); }
  finally { state.moving = false; }
}
function updatePlace() {
  if (state.dungeon) $('place-name').textContent = 'Mazmorra de las ruinas';
  else if (state.houseId !== null) $('place-name').textContent = state.home && Number(state.home.id) === state.houseId ? 'Tu casa' : 'Casa de un vecino';
  else $('place-name').textContent = biomeNames[tileAt(state.x, state.y)?.[0] ?? 0];
  $('coordinates').textContent = state.dungeon ? `${state.x}, ${state.y} · Mazmorra compartida` : state.houseId !== null ? 'Interior · Mundo compartido' : `${state.x}, ${state.y} · Mundo abierto`;
  $('zone-exit').classList.toggle('hidden', !state.dungeon);
  $('mini-location').textContent = $('place-name').textContent;
  $('nearby-count').textContent = `${Math.max(0, state.players.length - 1)} cerca`;
}
async function poll() {
  if (pollBusy) return;
  pollBusy = true;
  try {
    const result = await api('state', null, { after: state.lastMessage });
    const priorZone = state.dungeon ? `d:${state.dungeon.x},${state.dungeon.y}` : state.houseId === null ? 'world' : `h:${state.houseId}`;
    state.admitted = result.admitted; state.x = result.x; state.y = result.y; state.houseId = result.houseId; state.dungeon = result.dungeon; state.home = result.home;
    const nextZone = state.dungeon ? `d:${state.dungeon.x},${state.dungeon.y}` : state.houseId === null ? 'world' : `h:${state.houseId}`;
    if (nextZone !== priorZone) { state.lastMessage = 0; $('chat-lines').replaceChildren(); state.route = []; }
    if (state.dungeon && (!state.dungeonMap || nextZone !== priorZone)) state.dungeonMap = (await api('dungeon')).tiles;
    if (!state.dungeon) state.dungeonMap = null;
    $('queue').classList.toggle('hidden', result.admitted);
    if (!result.admitted) { $('queue-position').textContent = `Posición ${result.queue}`; $('queue-online').textContent = `${result.online} / ${result.capacity} jugadores`; }
    else {
      state.players = result.players || []; state.houses = result.houses || []; state.houseItems = result.items || [];
      const oldXp = state.progress?.xp; state.progress = result.progress || null;
      if (state.panel === 'adventure' && oldXp !== state.progress?.xp && !$('side-panel').classList.contains('hidden')) openPanel('adventure');
      if (!state.inventoryLoaded) { state.inventoryLoaded = true; refreshInventory(); }
      for (const message of result.messages || []) {
        state.lastMessage = Math.max(state.lastMessage, Number(message.id));
        const line = document.createElement('div'), author = document.createElement('b');
        author.textContent = `${message.username}: `; line.append(author, document.createTextNode(message.message)); $('chat-lines').append(line);
      }
      while ($('chat-lines').children.length > 35) $('chat-lines').firstChild.remove();
      $('chat-lines').scrollTop = $('chat-lines').scrollHeight;
      updatePlace(); loadChunks(); render();
    }
  } catch (error) { toast(error.message); }
  finally { pollBusy = false; }
}
function panel(title, body) {
  $('side-panel').classList.remove('hidden'); $('side-panel').replaceChildren();
  const head = document.createElement('div'); head.className = 'panel-head';
  const h = document.createElement('h2'); h.textContent = title;
  const close = document.createElement('button'); close.type = 'button'; close.textContent = '×'; close.onclick = () => $('side-panel').classList.add('hidden');
  head.append(h, close); const content = document.createElement('div'); content.className = 'panel-body'; body(content); $('side-panel').append(head, content);
}
function paragraph(parent, text) { const p = document.createElement('p'); p.textContent = text; parent.append(p); }
function button(parent, text, onClick, secondary = false) { const b = document.createElement('button'); b.className = `panel-button${secondary ? ' secondary' : ''}`; b.textContent = text; b.onclick = onClick; parent.append(b); return b; }
function itemCard(parent, item, subtitle) {
  const card = document.createElement('div'); card.className = 'item-card'; const img = document.createElement('img'); img.src = icon(item.classname); img.alt = '';
  const info = document.createElement('div'), title = document.createElement('b'), small = document.createElement('small');
  title.textContent = item.name; small.textContent = subtitle; info.append(title, small); card.append(img, info); parent.append(card);
  return card;
}
async function refreshInventory() {
  try {
    const result = await api('inventory'); state.inventory = result.items || [];
    if (state.panel === 'inventory') openPanel('inventory');
  } catch (error) { toast(error.message); }
}
async function searchCatalog(page = 0) {
  try {
    const result = await api('catalog', null, { q: state.catalogQuery, category: state.selectedCategory === 'all' ? '' : state.selectedCategory, page });
    state.catalogResults = result.items || []; state.catalogPage = result.page; state.catalogMore = result.hasMore; state.credits = result.credits;
    state.catalogLoaded = true;
    if (state.panel === 'catalog') openPanel('catalog');
  } catch (error) { toast(error.message); }
}
async function refreshFriends() {
  try {
    const result = await api('friends'); state.friends = result.friends || []; state.friendRequests = result.requests || [];
    if (state.panel === 'friends') openPanel('friends');
  } catch (error) { toast(error.message); }
}
async function searchPeople() {
  try {
    state.people = (await api('people', null, { q: state.friendQuery })).people || [];
    if (state.panel === 'friends') openPanel('friends');
  } catch (error) { toast(error.message); }
}
async function friendAction(action, friendId) {
  try {
    await mobileAction(action, { friendId });
    toast(action === 'friend-request' ? 'Solicitud de amistad enviada.' : action === 'friend-request-accept' ? 'Ahora son amigos.' : 'Solicitud rechazada.');
    refreshFriends(); if (state.friendQuery) searchPeople();
  } catch (error) { toast(error.message); }
}
async function syncDirect() {
  if (!state.directFriend || state.panel !== 'direct') return;
  try {
    const data = await mobileAction('chat-read', { friendId: state.directFriend.id });
    const next = [...(data.messages || [])].reverse();
    const changed = next.length !== state.directMessages.length || next.at(-1)?.id !== state.directMessages.at(-1)?.id;
    state.directMessages = next;
    if (changed && state.panel === 'direct') {
      const draft = document.querySelector('.direct-form input')?.value || '';
      openPanel('direct');
      const input = document.querySelector('.direct-form input'); if (input) input.value = draft;
    }
  } catch (error) { toast(error.message); }
}
function openDirect(friend) {
  state.directFriend = friend; state.directMessages = []; openPanel('direct'); syncDirect();
}
function openPanel(type = state.panel) {
  state.panel = type; document.querySelectorAll('.tool').forEach(b => b.classList.toggle('active', b.id === `${type}-button`));
  if (type === 'inventory') panel('Mis cosas', body => {
    paragraph(body, 'Tu mochila para explorar y construir en el mundo.');
    itemCard(body, state.catalog?.permit || { classname: 'hblooza_spacerent5x5', name: 'Parcela para tu casa' }, state.home ? 'Colocado en el mundo' : 'Disponible para colocar · 1');
    if (!state.home) button(body, state.placement ? 'Cancelar colocación' : 'Colocar en una parcela libre', () => { state.placement = !state.placement; state.placementItemId = null; toast(state.placement ? 'Camina hasta una parcela iluminada y haz clic para colocarla.' : 'Colocación cancelada.'); openPanel('inventory'); render(); });
    for (const item of state.inventory) {
      const card = itemCard(body, item, `${item.width} × ${item.length} · ${item.quantity} en la mochila`);
      if (state.home && Number(state.home.id) === state.houseId) {
        const place = document.createElement('button'); place.className = 'mini-button'; place.textContent = 'Colocar';
        place.onclick = () => { state.placement = false; state.placementItemId = Number(item.id); state.rotation = 0; toast('Haz clic en un espacio libre de tu casa. Pulsa R para girar.'); $('side-panel').classList.add('hidden'); };
        card.append(place);
      }
    }
    if (state.home && state.houseId !== Number(state.home.id)) paragraph(body, 'Para colocar tus furnis, entra caminando a tu casa.');
    button(body, 'Actualizar mochila', refreshInventory, true);
  });
  if (type === 'catalog') panel('Catálogo de furnis', body => {
    paragraph(body, `Furnis disponibles en el catálogo original. Saldo: ${Number(state.credits).toLocaleString('es-PE')} créditos.`);
    const form = document.createElement('form'); form.className = 'catalog-search';
    const input = document.createElement('input'); input.value = state.catalogQuery; input.maxLength = 50; input.placeholder = 'Buscar furni…'; input.setAttribute('aria-label', 'Buscar furni');
    const find = document.createElement('button'); find.type = 'submit'; find.textContent = 'Buscar';
    form.append(input, find); form.onsubmit = event => { event.preventDefault(); state.catalogQuery = input.value.trim(); searchCatalog(0); };
    body.append(form);
    const tabs = document.createElement('div'); tabs.className = 'catalog-tabs'; body.append(tabs);
    for (const kind of ['all', ...Object.keys(kindNames)]) { const b = document.createElement('button'); b.textContent = kind === 'all' ? 'Todos' : kindNames[kind]; b.className = kind === state.selectedCategory ? 'selected' : ''; b.onclick = () => { state.selectedCategory = kind; searchCatalog(0); }; tabs.append(b); }
    if (!state.catalogResults.length) paragraph(body, 'No encontramos furnis para esta búsqueda.');
    for (const item of state.catalogResults) {
      const card = itemCard(body, item, `${item.width} × ${item.length} · ${item.price} créditos`);
      const buy = document.createElement('button'); buy.className = 'mini-button'; buy.textContent = 'Comprar';
      buy.onclick = async () => { buy.disabled = true; try { const result = await api('buy', { itemId: item.id }); state.credits = result.credits; toast(`${item.name} está en tu mochila.`); await refreshInventory(); openPanel('catalog'); } catch (error) { toast(error.message); buy.disabled = false; } };
      card.append(buy);
    }
    const pages = document.createElement('div'); pages.className = 'catalog-pages'; body.append(pages);
    if (state.catalogPage > 0) button(pages, '← Anterior', () => searchCatalog(state.catalogPage - 1), true);
    if (state.catalogMore) button(pages, 'Siguiente →', () => searchCatalog(state.catalogPage + 1), true);
  });
  if (type === 'home') panel('Mi casa', body => {
    if (!state.home) { paragraph(body, 'Aún no tienes casa. Usa el furni de alquiler de Mis cosas en una parcela libre.'); button(body, 'Abrir Mis cosas', () => openPanel('inventory')); return; }
    paragraph(body, `Tu casa está en ${state.home.x}, ${state.home.y}. Aparecerás dentro al entrar al mundo.`);
    button(body, state.home.is_open == 1 ? 'Cerrar casa a visitantes' : 'Abrir casa a visitantes', async () => { try { const result = await api('toggle-home', {}); state.home.is_open = result.open ? 1 : 0; openPanel('home'); toast(result.open ? 'Tu casa está abierta.' : 'Tu casa está cerrada.'); } catch (e) { toast(e.message); } });
    if (state.houseId !== null) button(body, 'Salir al mundo', exitHouse, true);
    else button(body, 'Ubicación de mi casa', () => toast(`Tu casa está en ${state.home.x}, ${state.home.y}. Camina hasta ella para entrar.`), true);
  });
  if (type === 'adventure') panel('Diario de exploración', body => {
    const progress = state.progress || { xp: 0, level: 1, nextLevelXp: 50, visitedChunks: 0, milestones: [] };
    const level = document.createElement('div'); level.className = 'adventure-level'; level.textContent = `Nivel ${progress.level} · ${progress.xp} PX`; body.append(level);
    const bar = document.createElement('div'); bar.className = 'adventure-bar'; const fill = document.createElement('span');
    const floor = 50 * (progress.level - 1) ** 2;
    fill.style.width = `${Math.min(100, Math.max(0, (progress.xp - floor) / (progress.nextLevelXp - floor) * 100))}%`; bar.append(fill); body.append(bar);
    paragraph(body, `Siguiente nivel: ${progress.nextLevelXp} PX. Zonas del mapa descubiertas: ${progress.visitedChunks}.`);
    const heading = document.createElement('h3'); heading.className = 'panel-heading'; heading.textContent = 'Objetivos de aventura'; body.append(heading);
    for (const [key, label] of [['forest','Descubre un bosque'], ['ruins','Encuentra las ruinas'], ['dungeon','Explora una mazmorra'], ['home','Funda tu casa']]) {
      const row = document.createElement('div'); row.className = 'adventure-objective';
      const done = progress.milestones.includes(key); row.textContent = `${done ? '✓' : '○'}  ${label}`; row.classList.toggle('done', done); body.append(row);
    }
    paragraph(body, 'Cada zona nueva y objetivo completado te da experiencia. Puedes explorar sin saquear ni combatir.');
  });
  if (type === 'friends') panel('Amigos', body => {
    paragraph(body, 'Habla con tus amigos y encuéntralos por el mundo.');
    const form = document.createElement('form'); form.className = 'catalog-search';
    const input = document.createElement('input'); input.value = state.friendQuery; input.maxLength = 20; input.placeholder = 'Buscar usuario…'; input.setAttribute('aria-label', 'Buscar usuario');
    const find = document.createElement('button'); find.type = 'submit'; find.textContent = 'Buscar';
    form.append(input, find); form.onsubmit = event => { event.preventDefault(); state.friendQuery = input.value.trim(); searchPeople(); }; body.append(form);
    if (state.people.length) {
      const heading = document.createElement('h3'); heading.className = 'panel-heading'; heading.textContent = 'Jugadores'; body.append(heading);
      for (const person of state.people) {
        const row = document.createElement('div'); row.className = 'friend-row'; const avatar = document.createElement('div'); avatar.className = 'friend-avatar'; avatar.textContent = person.username.charAt(0).toUpperCase();
        const name = document.createElement('b'); name.textContent = person.username; row.append(avatar, name);
        const action = document.createElement('button'); action.className = 'text-button'; action.textContent = person.is_friend ? 'Mensaje' : person.requested ? 'Pendiente' : 'Añadir'; action.disabled = !!person.requested;
        action.onclick = () => person.is_friend ? openDirect(person) : friendAction('friend-request', person.id); row.append(action); body.append(row);
      }
    }
    if (state.friendRequests.length) {
      const heading = document.createElement('h3'); heading.className = 'panel-heading'; heading.textContent = 'Solicitudes'; body.append(heading);
      for (const request of state.friendRequests) {
        const row = document.createElement('div'); row.className = 'friend-row'; const name = document.createElement('b'); name.textContent = request.username; row.append(name);
        const accept = document.createElement('button'); accept.className = 'text-button'; accept.textContent = 'Aceptar'; accept.onclick = () => friendAction('friend-request-accept', request.id);
        const deny = document.createElement('button'); deny.className = 'text-button'; deny.textContent = '×'; deny.onclick = () => friendAction('friend-request-deny', request.id);
        row.append(accept, deny); body.append(row);
      }
    }
    const heading = document.createElement('h3'); heading.className = 'panel-heading'; heading.textContent = 'Mis amigos'; body.append(heading);
    if (!state.friends.length) paragraph(body, 'Todavía no tienes amigos en la lista.');
    for (const friend of state.friends) {
      const row = document.createElement('div'); row.className = 'friend-row';
      const avatar = document.createElement('div'); avatar.className = 'friend-avatar'; avatar.textContent = friend.username.charAt(0).toUpperCase();
      const info = document.createElement('div'), name = document.createElement('b'), status = document.createElement('small'); name.textContent = friend.username;
      status.textContent = friend.x === null ? 'Fuera del mundo' : friend.house_id === null ? `En el mundo · ${friend.x}, ${friend.y}` : 'Dentro de una casa';
      info.append(name, status); const message = document.createElement('button'); message.className = 'text-button'; message.textContent = 'Mensaje'; message.onclick = () => openDirect(friend);
      row.append(avatar, info, message); body.append(row);
    }
  });
  if (type === 'direct') panel(state.directFriend?.username || 'Mensaje', body => {
    button(body, '← Volver a amigos', async () => { await refreshFriends(); openPanel('friends'); }, true);
    const lines = document.createElement('div'); lines.className = 'direct-lines';
    for (const message of state.directMessages.slice(-50)) {
      const line = document.createElement('div'); line.className = message.isMine ? 'direct-mine' : 'direct-other';
      line.textContent = String(message.message).startsWith('[audio:') ? 'Nota de voz' : message.message; lines.append(line);
    }
    body.append(lines); lines.scrollTop = lines.scrollHeight;
    const form = document.createElement('form'); form.className = 'direct-form'; const input = document.createElement('input'); input.placeholder = 'Escribe un mensaje…'; input.maxLength = 500; input.setAttribute('aria-label', 'Mensaje privado');
    const send = document.createElement('button'); send.type = 'submit'; send.textContent = 'Enviar'; form.append(input, send);
    form.onsubmit = async event => { event.preventDefault(); const message = input.value.trim(); if (!message) return; send.disabled = true; try { const data = await mobileAction('chat-send', { friendId: state.directFriend.id, message }); state.directMessages = [...(data.messages || [])].reverse(); openPanel('direct'); } catch (error) { toast(error.message); send.disabled = false; } };
    body.append(form);
  });
  if (type === 'player') panel(state.selectedPlayer?.username || 'Jugador', body => {
    const player = state.selectedPlayer; if (!player) return;
    const avatar = document.createElement('img'); avatar.className = 'profile-avatar'; avatar.src = `/mobile/avatar-image?look=${encodeURIComponent(player.look || '')}&head=0`; avatar.alt = player.username; body.append(avatar);
    paragraph(body, `Te has encontrado con ${player.username} en el mundo.`);
    if (Number(player.id) === config.userId) { paragraph(body, 'Este es tu avatar.'); return; }
    const isFriend = state.friends.some(friend => Number(friend.id) === Number(player.id));
    const requested = state.people.some(person => Number(person.id) === Number(player.id) && !!person.requested);
    if (isFriend) button(body, 'Enviar mensaje privado', () => openDirect(player));
    else button(body, requested ? 'Solicitud pendiente' : 'Añadir a amigos', () => friendAction('friend-request', player.id));
  });
}
async function enterHouse(house) {
  try { const result = await api('enter', { houseId: house.id }); state.houseId = result.houseId; state.x = result.x; state.y = result.y; state.route = []; state.lastMessage = 0; $('chat-lines').replaceChildren(); updatePlace(); render(); poll(); }
  catch (error) { toast(error.message); }
}
async function enterDungeon(entrance) {
  try {
    const result = await api('enter-dungeon', { x: entrance.x, y: entrance.y });
    state.dungeon = result.dungeon; state.x = result.x; state.y = result.y; state.route = [];
    state.dungeonMap = (await api('dungeon')).tiles; state.lastMessage = 0; $('chat-lines').replaceChildren();
    updatePlace(); render(); poll();
  } catch (error) { toast(error.message); }
}
async function exitDungeon() {
  try {
    const result = await api('exit-dungeon', {});
    state.dungeon = null; state.dungeonMap = null; state.x = result.x; state.y = result.y;
    state.route = []; state.lastMessage = 0; $('chat-lines').replaceChildren();
    updatePlace(); loadChunks(); render(); poll();
  } catch (error) { toast(error.message); }
}
async function exitHouse() {
  try { const result = await api('exit', {}); state.houseId = result.houseId; state.x = result.x; state.y = result.y; state.lastMessage = 0; $('chat-lines').replaceChildren(); updatePlace(); loadChunks(); render(); openPanel('home'); poll(); }
  catch (error) { toast(error.message); }
}
canvas.addEventListener('click', async event => {
  if (!state.admitted) return;
  const point = worldPoint(event);
  if (state.dungeon && point.x === 1 && point.y === 1) { toast('Doble clic en la salida para volver al mundo.'); return; }
  if (state.placementItemId !== null && state.houseId !== null) {
    try {
      await api('place-item', { itemId: state.placementItemId, x: point.x, y: point.y, rotation: state.rotation });
      state.placementItemId = null; toast('Furni colocado en tu casa.'); refreshInventory(); poll();
    } catch (error) { toast(error.message); }
    return;
  }
  if (state.houseId !== null && point.y >= 8 && point.x >= 4 && point.x <= 7) { exitHouse(); return; }
  if (state.placement && plotAt(point.x, point.y)) {
    try { await api('claim', point); state.placement = false; toast('¡Tu casa ya está en el mundo!'); await poll(); openPanel('home'); }
    catch (error) { toast(error.message); }
    return;
  }
  const house = nearbyHouse(point);
  if (house) { toast(`Casa de ${house.owner}. Doble clic para entrar.`); return; }
  const dungeon = !state.dungeon && nearbyDungeon(point);
  if (dungeon) { toast('Entrada de la mazmorra. Doble clic para explorarla.'); return; }
  const player = state.players.find(candidate => Number(candidate.id) !== config.userId && Number(candidate.x) === point.x && Number(candidate.y) === point.y);
  if (player) { state.selectedPlayer = player; openPanel('player'); refreshFriends().then(() => openPanel('player')); return; }
  if (state.houseId !== null && placedAt(point.x, point.y)) { toast('Doble clic en el furni para recogerlo.'); return; }
  if (!walkable(point.x, point.y)) { if (plotAt(point.x, point.y)) toast('Parcela libre. Abre Mis cosas para colocar tu furni.'); return; }
  state.route = pathTo(point.x, point.y);
  if (!state.route.length && (point.x !== state.x || point.y !== state.y)) toast('No hay un camino libre hasta ahí.');
});
canvas.addEventListener('dblclick', event => {
  if (!state.admitted) return;
  if (state.dungeon) { const point = worldPoint(event); if (Math.abs(point.x - 1) <= 1 && Math.abs(point.y - 1) <= 1) exitDungeon(); return; }
  if (state.houseId !== null) {
    const point = worldPoint(event), item = placedAt(point.x, point.y);
    if (!item) return;
    if (Number(state.home?.id) !== state.houseId) { toast('Solo el dueño puede recoger furnis.'); return; }
    api('pickup-item', { placedId: item.id }).then(() => { toast('Furni guardado en tu mochila.'); refreshInventory(); poll(); }).catch(error => toast(error.message));
    return;
  }
  const point = worldPoint(event), dungeon = nearbyDungeon(point);
  if (dungeon) {
    if (Math.abs(state.x - dungeon.x) <= 4 && Math.abs(state.y - dungeon.y) <= 4) enterDungeon(dungeon);
    else { pendingEnter = { ...dungeon, kind: 'dungeon' }; state.route = pathTo(dungeon.x, dungeon.y + 2); if (!state.route.length) toast('Acércate por el camino a la mazmorra.'); }
    return;
  }
  const house = nearbyHouse(point); if (!house) return;
  if (Math.abs(state.x - Number(house.x)) <= 5 && Math.abs(state.y - Number(house.y)) <= 5) enterHouse(house);
  else { pendingEnter = house; state.route = pathTo(Number(house.x), Number(house.y) + 4); if (!state.route.length) toast('Acércate por el camino a esa casa.'); }
});
canvas.addEventListener('mousemove', event => {
  if (state.placement || state.placementItemId !== null) { state.hover = worldPoint(event); render(); }
});
canvas.addEventListener('mouseleave', () => { state.hover = null; render(); });
window.addEventListener('keydown', event => {
  if (event.target instanceof HTMLInputElement) return;
  const key = event.key.toLowerCase(); if (['w','a','s','d','arrowup','arrowdown','arrowleft','arrowright'].includes(key)) { event.preventDefault(); state.keys.add(key); state.route = []; pendingEnter = null; }
  if (key === 'r' && state.placementItemId !== null) { state.rotation = 1 - state.rotation; toast(state.rotation ? 'Furni girado.' : 'Orientación original.'); render(); }
  if (key === 'escape') { state.placement = false; state.placementItemId = null; $('side-panel').classList.add('hidden'); render(); }
});
window.addEventListener('keyup', event => state.keys.delete(event.key.toLowerCase()));
window.addEventListener('blur', () => state.keys.clear());
setInterval(() => {
  if (state.moving || !state.admitted) return;
  const key = [...state.keys][0], delta = key ? ({ w:[0,-1], arrowup:[0,-1], s:[0,1], arrowdown:[0,1], a:[-1,0], arrowleft:[-1,0], d:[1,0], arrowright:[1,0] })[key] : state.route.shift();
  if (delta) step(...delta);
}, 135);
$('chat-form').addEventListener('submit', async event => {
  event.preventDefault(); const input = $('chat-input'), message = input.value.trim(); if (!message) return;
  try { await api('chat', { message }); input.value = ''; poll(); } catch (error) { toast(error.message); }
});
for (const type of ['inventory','catalog','friends','home','adventure']) $(type + '-button').addEventListener('click', async () => {
  openPanel(type);
  if (type === 'inventory') refreshInventory();
  if (type === 'catalog' && !state.catalogLoaded) searchCatalog(0);
  if (type === 'friends') refreshFriends();
});
$('zone-exit').addEventListener('click', exitDungeon);
window.addEventListener('pagehide', () => navigator.sendBeacon('/world/api.php?action=leave', new URLSearchParams({ csrf: config.csrf })));
window.addEventListener('resize', resize);
resize();
api('palette').then(result => { state.catalog = result; openPanel('inventory'); render(); }).catch(error => toast(error.message));
poll(); setInterval(poll, 2200); setInterval(syncDirect, 4500);
    $('online-count').textContent = `${result.online} / ${result.capacity} en el mundo`;

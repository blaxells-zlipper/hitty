import http from 'node:http';
import {createReadStream} from 'node:fs';
import {stat} from 'node:fs/promises';
import {fileURLToPath} from 'node:url';
import path from 'node:path';
const root=fileURLToPath(new URL('.',import.meta.url));
const resourceRoot=path.resolve(root,'../Pack Habboworld/cdm.habboworld.be');
const port=Number(process.env.HITTY_HOTEL_PORT||9199);
const mime={'.html':'text/html; charset=utf-8','.css':'text/css; charset=utf-8','.js':'text/javascript; charset=utf-8','.json':'application/json; charset=utf-8','.png':'image/png','.svg':'image/svg+xml','.ttf':'font/ttf','.nitro':'application/octet-stream'};
export function resolveRoute(url){
  let pathname;try{pathname=decodeURIComponent(new URL(url,'http://localhost').pathname);}catch{return null;}
  if(pathname==='/health')return {health:true};
  if(pathname==='/hotel'||pathname==='/hotel/')return {file:path.join(root,'index.html'),type:mime['.html']};
  if(!pathname.startsWith('/hotel/'))return null;
  const relative=pathname.slice(7);if(!relative||relative.includes('..')||relative.includes('\\')||relative.includes('\0'))return null;
  if(/^art\/comet\/(client\.css|Ubuntu-R\.a1abfe46\.ttf|Ubuntu-b\.5271d2d7\.ttf|Ubuntu-i\.b74f8db1\.ttf|Ubuntu-ib\.b71428cb\.ttf|nitro-n-light\.cec88d81\.svg|nitro-n-dark\.ec9e366c\.svg)$/.test(relative))return {file:path.join(root,relative),type:mime[path.extname(relative)],cache:true};
  if(/^art\/(kekos\.png|kekos-side\.png|kekos-rest\.png|kekos-carry\.png|beds-front\.png|construction-atlas\.png|construction-shapes\.png|native-front\.png|native-front\.json|wall-tiles\.png|floor-blocks\.png|kekos\.json|tiles\.json|front-furniture\.png|front-redesign\.png|front-redesign\.json|front-furniture\.json)$/.test(relative))return {file:path.join(root,relative),type:mime[path.extname(relative)],cache:true};
  if(/^art\/hud\/(wallet-panel\.png|icon-party\.png|icon-backpack\.png|icon-catalog\.svg|icon-coin\.png|icon-diamond\.png|icon-experience\.png|empty-slot\.png|Ubuntu-R\.ttf|Ubuntu-b\.ttf)$/.test(relative))return {file:path.join(root,relative),type:mime[path.extname(relative)],cache:true};
  if(relative.startsWith('resources/')){
    const match=/^resources\/(furniture|icons)\/([a-zA-Z0-9_@%+*,.\-]+)\.(nitro|png)$/.exec(relative);if(!match)return null;
    if(match[1]==='furniture'&&match[3]==='nitro')return {file:path.join(resourceRoot,'assets/furniture',`${match[2]}.nitro`),type:mime['.nitro'],cache:true};
    if(match[1]==='icons'&&match[3]==='png')return {file:path.join(resourceRoot,'dcr/hof_furni/icon',`${match[2]}.png`),type:mime['.png'],cache:true};
    return null;
  }
  const allowed=new Set(['app.js','environment.js','selection.js','controls.js','scene.js','engine.js','furniture.js','style.css','tiles.css','catalog.json','catalog-v2.json','construction-index.json']);
  if(!allowed.has(relative))return null;return {file:path.join(root,relative),type:mime[path.extname(relative)]};
}
export const server=http.createServer(async(req,res)=>{
  if(!['GET','HEAD'].includes(req.method)){res.writeHead(405,{Allow:'GET, HEAD'});res.end();return;}
  const route=resolveRoute(req.url);if(!route){res.writeHead(404);res.end('Not found');return;}
  if(route.health){res.writeHead(200,{'Content-Type':'application/json'});res.end('{"game":"hitty-hotel","ok":true}');return;}
  try{const info=await stat(route.file);if(!info.isFile())throw Error('Missing');res.writeHead(200,{'Content-Type':route.type,'Content-Length':info.size,'X-Content-Type-Options':'nosniff','Referrer-Policy':'same-origin','Cache-Control':route.cache?'public, max-age=86400':'no-store, max-age=0, must-revalidate'});if(req.method==='HEAD')res.end();else{const stream=createReadStream(route.file);stream.on('error',()=>res.destroy());stream.pipe(res);}}catch{res.writeHead(404);res.end('Not found');}
});
if(process.argv[1]&&path.resolve(process.argv[1])===fileURLToPath(import.meta.url))server.listen(port,'127.0.0.1',()=>console.log(`Hitty Hotel ready: http://127.0.0.1:${port}/hotel`));

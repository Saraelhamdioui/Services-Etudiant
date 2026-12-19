'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname,'../public/assets/student-space.js'),'utf8');
const start = source.indexOf('// Recherche du suivi :');
assert(start >= 0);
const callbacks = {}, timers = new Map(), requests = [];
let nextTimer = 0, connected = true, redirected='';
const result = {
  textContent:'', childNodes:[], busy:false,
  replaceChildren(...nodes){this.childNodes=nodes;this.textContent='';},
  setAttribute(){this.busy=true;},removeAttribute(){this.busy=false;}
};
const field={name:'reference',value:''};
const form={elements:{reference:field},querySelector:()=>result,matches:()=>true};
field.closest=()=>form;
const main={contains:f=>connected&&f===form, addEventListener:(name,fn)=>callbacks[name]=fn};
class Parser {parseFromString(text){return {querySelector:()=>({childNodes:[text]})};}}
const ctx={
 document:{getElementById:()=>main,importNode:n=>n},location:{origin:'http://localhost',assign:url=>redirected=url},
 URL,AbortController,DOMParser:Parser,
 setTimeout:fn=>{const i=++nextTimer;timers.set(i,fn);return i;},clearTimeout:i=>timers.delete(i),
 fetch:(url,options)=>new Promise(resolve=>requests.push({url: String(url), options, resolve}))
};
vm.createContext(ctx);vm.runInContext(source.slice(start),ctx);
const type=value=>{field.value=value;callbacks.input({target:field});};
const flush=()=>{const tasks=[...timers.values()];timers.clear();return tasks.map(fn=>fn());};
const response=(r,text,options={})=>r.resolve({ok:true,url:r.url,text:async()=>text,...options});
(async()=>{
 type('DEM-2026-');flush();assert.equal(requests.length,0);
 type('  dem-2026-000010  '); const [first]=flush();assert.equal(requests.length,1);
 assert.equal(new URL(requests[0].url).searchParams.get('reference'),'DEM-2026-000010');
 type('DEM-2026-000011');assert.equal(requests[0].options.signal.aborted,true);
 const [second]=flush();
 response(requests[1],'NEW');await second;
 assert.deepEqual(result.childNodes,['NEW']);
 response(requests[0],'OLD');await first;assert.deepEqual(result.childNodes,['NEW']);
 type('');assert.equal(result.childNodes.length,0);flush();assert.equal(requests.length,2);
 type('DEM-10');const [legacy]=flush();response(requests[2],'LEGACY');await legacy;
 assert.deepEqual(result.childNodes,['LEGACY']);
 type('DEM-2026-000012');const [switched]=flush();connected=false;response(requests[3],'HIDDEN');await switched;assert.equal(result.childNodes.length,0);
 connected=true;
 type('DEM-2026-000013');const [expired]=flush();response(requests[4],'',{url:'http://localhost/?page=verify'});await expired;
 assert.equal(redirected,'http://localhost/?page=verify');
 console.log('PASS: reference normalization, debounce, legacy reference, stale response, erase, switch, expired session.');
})().catch(e=>{console.error(e);process.exitCode=1;});

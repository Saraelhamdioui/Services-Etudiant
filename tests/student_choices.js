'use strict';
// Isolated test of choice routing, using the production handlers and simulated responses.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../public/assets/student-space.js'), 'utf8');
const start = source.indexOf('  const trackingPages =');
const end = source.indexOf("  main.addEventListener('click'", start);
assert(start >= 0 && end > start, 'Choice handlers must exist');

const primary = ['student-depot','student-reclamation','student-followup'].map(action => ({dataset:{action},checked:false}));
const tracking = ['student-demandes','student-suivi'].map(trackingAction => ({dataset:{trackingAction},checked:false}));
const options = {hidden:true};
const result = {hidden:true, content:'', replaceChildren(){this.content='';}};
const student = {
  dataset:{identified:'1'},
  querySelector(selector){return selector === '[data-tracking-options]' ? options : null;},
  querySelectorAll(selector){return selector.includes('tracking-action') ? tracking : primary;}
};
const listeners = {};
const calls = [], errors = [];
let task = Promise.resolve(), fail = false;
const context = {
  busy:false,
  shell: () => student,
  panel: () => result,
  route: p => p,
  message: () => {},
  load: async p => { calls.push(p); if(fail) throw Error('network'); result.content=p; result.hidden=false; },
  run: fn => { task = Promise.resolve().then(fn).catch(e=>errors.push(e.message)); },
  main: { addEventListener(name,fn){listeners[name]=fn;} },
};
vm.createContext(context);
vm.runInContext(source.slice(start,end) + '\nthis.markAction = markAction;', context);
const choose = async control => {
  control.checked = true;
  listeners.change({target:{closest:()=>control}});
  await task;
};
const checked = group => group.filter(c=>c.checked).map(c=>Object.values(c.dataset)[0]);
(async () => {
  await choose(primary[2]);
  assert.equal(options.hidden,false);
  assert.equal(result.hidden,true);
  assert.deepEqual(calls,[]);
  await choose(tracking[0]);
  assert.deepEqual(checked(primary),['student-followup']);
  assert.deepEqual(checked(tracking),['student-demandes']);
  assert.equal(result.content,'student-demandes');
  await choose(tracking[1]);
  assert.equal(result.content,'student-suivi');
  assert.deepEqual(checked(tracking),['student-suivi']);
  await choose(primary[1]);
  assert.equal(options.hidden,true);
  assert.deepEqual(checked(tracking),[]);
  assert.equal(result.content,'student-reclamation');
  await choose(primary[0]);
  assert.equal(result.content,'student-depot');
  assert.deepEqual(checked(primary),['student-depot']);
  context.markAction('');
  assert.equal(options.hidden,true);
  assert.deepEqual(checked(primary),[]);
  fail=true;
  await choose(primary[0]);
  assert.equal(result.hidden,true);
  assert.deepEqual(checked(primary),[]);
  assert.deepEqual(errors,['network']);
  fail=false;
  student.dataset.identified='0';
  const count=calls.length;
  await choose(primary[0]);
  assert.equal(calls.length,count);
  console.log('PASS: 3 actions, 2 follow-up options, progressive reveal, switch, reset, retry and identity guard.');
})().catch(err=>{console.error(err);process.exitCode=1;});

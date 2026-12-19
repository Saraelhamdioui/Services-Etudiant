'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../public/assets/student-space.js'),'utf8');
const start=source.indexOf('  const renderResponse =');
const end=source.indexOf('  const load =',start);
assert(start>=0&&end>start);
let current, focused, notice;
const receipt={id:'receipt'}, actions={id:'actions'};
const main={};
const mockContext={
 shell:()=>current,
 replaceShell:(doc,msg)=>{current=doc.querySelector('[data-student-shell]');notice=msg;},
 focusSection:el=>{focused=el;}, main,
 restoreSpace:async()=>{}, panel:()=>null
};
vm.createContext(mockContext);vm.runInContext(source.slice(start,end)+'\nthis.render=renderResponse;',mockContext);
const docFor=(identified,hasReceipt)=>({querySelector:s=>s==='[data-student-shell]'?{
 dataset:{identified},querySelector:selector=>selector==='[data-submission-receipt]'?(hasReceipt?receipt:null):actions
}:null});
(async()=>{
 for(const page of ['student-depot','student-reclamation']) {
  focused=null;notice=undefined;
  await mockContext.render({doc:docFor('0',true),page,response:{status:200}});
  assert.equal(current.dataset.identified,'0');
  assert.equal(focused,receipt);
  assert.equal(notice,undefined);
 }
 await mockContext.render({doc:docFor('1',false),page:'student',response:{status:200}});
 assert.equal(focused,actions);
 const change=source.slice(source.indexOf('  const onIdentityInput ='),source.indexOf("  main.addEventListener('input'",source.indexOf('  const onIdentityInput =')));
 assert(change.includes("querySelector('[data-submission-receipt]')?.remove()"));
 console.log('PASS: successful submissions replace the complete portal, focus receipt, reset identity, remove receipt on new input.');
})().catch(error=>{console.error(error);process.exitCode=1;});

const fs = require('node:fs');
const assert = require('node:assert/strict');
const { JSDOM } = require(process.env.JSDOM_PATH || 'jsdom');
const script = fs.readFileSync(process.argv[2] + '/assets/page-manager.js', 'utf8');
const flush = () => new Promise(resolve => setImmediate(resolve));
let count=0;
function ok(value, message) { assert.ok(value,message); count++; }
async function scenario(initialSource) {
 const dom = new JSDOM('<div id="cb-page-manager"></div>', { url:'https://example.test/wp-admin/admin.php?page=corbuilder-pages', runScripts:'outside-only' });
 const w=dom.window;
 w.HTMLDialogElement.prototype.showModal=function(){ this.setAttribute('open',''); };
 w.HTMLDialogElement.prototype.close=function(){ this.removeAttribute('open'); this.dispatchEvent(new w.Event('close')); };
 const requests=[]; let fail=true;
 w.cbManager={root:'/manager/',nonce:'test',home:'https://example.test/',initialSeries:0,duplicateSource:initialSource};
 w.wp={apiFetch:async request=>{
  requests.push(request);
  if(request.method==='GET') return {pages:[{id:7,title:'Accueil',status:'publish',url:'/accueil/',edit:'/edit/7'}],series:[],total:1};
  if(fail) throw Error('Cette URL est déjà utilisée.');
  return {id:8,edit:'#copy'};
 }};
 w.eval(script); await flush();
 const buttons=()=>Array.from(w.document.querySelectorAll('button'));
 if(!initialSource) buttons().find(b=>b.textContent==='Dupliquer').click();
 const dialog=w.document.querySelector('dialog');
 ok(dialog?.open,'duplication dialog opens');
 ok(dialog.querySelector('h2').textContent==='Dupliquer la page','clear duplication heading');
 const fields=dialog.querySelectorAll('input');
 ok(fields[0].value===(initialSource?.title||'Accueil')+' (copie)','source-specific title prefilled');
 ok(fields[1].placeholder.includes('unique'),'automatic URL explained');
 ok(!dialog.querySelector('select'),'source stays fixed during duplication');
 const submit=buttons().find(b=>b.textContent==='Dupliquer et composer');
 submit.click(); submit.click(); await flush();
 const posts=requests.filter(r=>r.method==='POST');
 ok(posts.length===1,'double submit produces one request');
 ok(posts[0].url==='/manager/duplicate-page','dedicated mutation endpoint');
 ok(posts[0].data.source===(initialSource?.id||7),'correct source ID including outside first page');
 ok(posts[0].data.slug==='','automatic uniqueness delegated to server');
 ok(dialog.textContent.includes('Cette URL est déjà utilisée.'),'server error visible');
 ok(!submit.disabled,'retry available after error');
 fields[0].value='Nouvelle page';fields[0].dispatchEvent(new w.Event('input'));
 fields[1].value='nouvelle-url';fields[1].dispatchEvent(new w.Event('input'));
 fail=false; submit.click(); await flush();
 const last=requests.at(-1);
 ok(last.data.title==='Nouvelle page'&&last.data.slug==='nouvelle-url','title and explicit URL sent');
 ok(w.location.hash==='#copy','success opens new composer target');
 dom.window.close();
}
(async()=>{ await scenario(null);await scenario({id:900,title:'Page hors liste'}); console.log(`PASS: ${count} interface assertions`); })().catch(e=>{console.error(e);process.exit(1);});

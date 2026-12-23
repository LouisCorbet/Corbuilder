const fs=require('node:fs');
const assert=require('node:assert/strict');
const {JSDOM}=require(process.env.JSDOM_PATH||'jsdom');
(async()=>{
 const dom=new JSDOM('<div id="cb-page-manager"></div>',{url:'https://example.test/wp-admin/admin.php?page=corbuilder-pages',runScripts:'outside-only'});
 const w=dom.window, observers=[];
 const Observer=w.MutationObserver;
 w.MutationObserver=class extends Observer {constructor(callback){super(callback);observers.push(this);}};
 const url='/wp-admin/admin-post.php?action=corbuilder_html_export&post=7&_wpnonce=test';
 w.cbManager={root:'/manager/',nonce:'test',home:'https://example.test/',initialSeries:0};
 w.wp={apiFetch:async()=>({pages:[{id:7,title:'Accueil',status:'publish',url:'/accueil/',edit:'/edit/7',htmlExport:url}],series:[],total:1})};
 w.eval(fs.readFileSync(process.argv[2]+'/assets/page-manager.js','utf8'));
 await new Promise(r=>setImmediate(r));
 const action=[...w.document.querySelectorAll('a')].find(a=>a.textContent==='Exporter en HTML');
 assert.ok(action);assert.equal(action.getAttribute('href'),url);assert.equal(action.target,'_blank');assert.equal(action.rel,'noopener');
 observers.forEach(o=>o.disconnect());dom.window.close();
 console.log('Page manager export action: passed');
})().catch(e=>{console.error(e);process.exit(1);});

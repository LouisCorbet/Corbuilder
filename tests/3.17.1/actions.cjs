const fs=require('node:fs');
const assert=require('node:assert/strict');
const {JSDOM}=require(process.env.JSDOM_PATH||'jsdom');
(async()=>{
 const fixture=JSON.parse(fs.readFileSync(process.argv[3],'utf8'));
 const dom=new JSDOM('<div id="cb-page-manager"></div>',{url:'https://example.test/wp-admin/admin.php?page=corbuilder-pages',runScripts:'outside-only'});
 const w=dom.window, observers=[], Observer=w.MutationObserver;
 w.MutationObserver=class extends Observer {constructor(callback){super(callback);observers.push(this);}};
 w.cbManager={root:'/manager/',nonce:'test',home:'https://example.test/',initialSeries:0};
 // Actual PHP-generated URL, serialized through JSON like the REST response.
 w.wp={apiFetch:async()=>JSON.parse(JSON.stringify({pages:[{id:42,title:'Accueil',status:'publish',url:'/accueil/',edit:'/edit/42',htmlExport:fixture.url}],series:[],total:1}))};
 w.eval(fs.readFileSync(process.argv[2]+'/assets/page-manager.js','utf8'));
 await new Promise(r=>setImmediate(r));
 const action=[...w.document.querySelectorAll('a')].find(a=>a.textContent==='Exporter en HTML');
 const query=new URL(action.href).searchParams;
 assert.equal(query.get('action'),'corbuilder_html_export');
 assert.equal(query.get('post'),'42');
 assert.equal(query.get('_wpnonce'),'token-for-corbuilder_html_export_42');
 assert.equal(query.has('amp;_wpnonce'),false);
 assert.equal(query.has('amp;post'),false);
 // The same raw helper must also work in server-rendered WordPress HTML.
 const row=new JSDOM(fixture.row).window.document.querySelector('a');
 assert.equal(row.href,action.href);
 observers.forEach(o=>o.disconnect());dom.window.close();
 console.log('PASS: PHP URL -> JSON -> page manager -> nonce intact, plus server HTML action');
})().catch(e=>{console.error(e);process.exit(1);});

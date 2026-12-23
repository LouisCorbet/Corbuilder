const fs=require('node:fs'),assert=require('node:assert/strict');
const {JSDOM}=require(process.env.JSDOM_PATH||'jsdom');
const theme=process.argv[2], output=process.argv[3];
const config={mode:'site',home:'https://fixture.test/sub/',endpoint:'https://fixture.test/sub/wp-json/corbuilder/v1/html-site/manifest',nonce:'REST-SECRET',sourceNonce:'SOURCE-SECRET',theme:'https://fixture.test/sub/theme/',filename:'test-html.zip'};
const dom=new JSDOM(`<!doctype html><button id="cb-export-start">Start</button><button id="cb-export-cancel" hidden>Cancel</button><a id="cb-export-download" hidden></a><p id="cb-export-status"></p><progress id="cb-export-progress" hidden></progress><ul id="cb-export-warnings"></ul><script type="application/json" id="cb-export-config">${JSON.stringify(config)}</script>`,{url:'https://fixture.test/sub/wp-admin/admin-post.php',runScripts:'outside-only'});
const w=dom.window,d=w.document;w.TextEncoder=TextEncoder;w.TextDecoder=TextDecoder;
w.Blob.prototype.text=function(){return new Promise((resolve,reject)=>{const reader=new w.FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=reject;reader.readAsText(this);});};
let blob,bad=false,stall=false,imageReads=0,sourceReads=0,released=0;
w.URL.createObjectURL=value=>{blob=value;return 'blob:test';};w.URL.revokeObjectURL=()=>released++;
const payloads=[];
w.fetch=async (url,options={})=>{
 const u=new URL(url),path=decodeURIComponent(u.pathname);let text='',type='text/html',ok=true;
 if(path.endsWith('/manifest')) {
  assert.equal(options.headers['X-WP-Nonce'],'REST-SECRET');
  const page=Number(u.searchParams.get('page'));payloads.push(page);
  return {ok:true,json:async()=>page===1?{done:false,total:3,items:[{url:config.home,file:'index.html',title:'Accueil'},{url:config.home,file:'page-1.html',aliases:['https://fixture.test/sub/?page_id=1']},{url:'https://fixture.test/sub/à-propos/',file:'page-2.html',title:'À propos',aliases:['https://fixture.test/sub/?page_id=2']}]}:{done:true,total:3,items:[{url:'https://fixture.test/sub/blog/bonjour/',file:'post-3.html',title:'Bonjour'},{url:'https://fixture.test/sub/category/amis/',title:'Amis'}]}};
 }
 if(u.searchParams.has('cb_html_site_source')) {
  sourceReads++;assert.equal(u.searchParams.get('_wpnonce'),'SOURCE-SECRET');
  if(stall)return new Promise((resolve,reject)=>{options.signal.addEventListener('abort',()=>reject(Error('aborted')),{once:true});});
  if(path==='/sub/page/3/' || (bad && path==='/sub/à-propos/'))return {ok:false,status:403};
  text=`<!doctype html><html lang="fr"><head><meta name="corbuilder-html-source" content="site"><link rel="stylesheet" href="/sub/styles/main.css"><script defer src="/sub/theme/hello.js"></script></head><body><header><nav><a href="/sub/">Accueil</a><a href="/sub/à-propos/">À propos</a><a href="/sub/blog/bonjour/#detail">Article</a><a href="/sub/category/amis/">Catégorie</a><a href="/sub/?page_id=2">Alias</a><a href="https://elsewhere.test/">External</a></nav></header><main><h1>${path}</h1><img src="/sub/shared.png"><section id="detail" style="background:url('/sub/shared.png')">Contenu</section><a href="#detail">Ancre</a><form action="/sub/send"><input type="hidden" value="secret"><button>Send</button></form></main><footer><a class="page-numbers" href="/sub/page/2/">2</a>${path==='/sub/page/2/'?'<a class="page-numbers" href="/sub/page/3/">3</a>':''}</footer></body></html>`;
 } else if(path==='/sub/styles/main.css'){type='text/css';text='@import "conditional.css" screen; @font-face{font-family:Demo;src:url("/sub/font.woff2")} body{background:url("/sub/shared.png")}';}
 else if(path==='/sub/styles/conditional.css'){type='text/css';text='.box{background:url("/sub/shared.png")}';}
 else if(path==='/sub/shared.png'){type='image/png';text='fake image';imageReads++;}
 else if(path==='/sub/font.woff2'){type='font/woff2';text='fake font';}
 else if(path==='/sub/theme/hello.js'){type='text/javascript';text='window.themeScript=true;';}
 else {ok=false;}
 return {ok,status:ok?200:404,url:u.href,headers:{get:()=>null},blob:async()=>new w.Blob([text],{type})};
};
w.eval(fs.readFileSync(theme+'/assets/html-export.js','utf8'));
w.eval(fs.readFileSync(theme+'/assets/html-site-export.js','utf8'));
async function wait(){for(let i=0;i<1000&&d.getElementById('cb-export-start').disabled;i++)await new Promise(r=>setTimeout(r,5));assert.equal(d.getElementById('cb-export-start').disabled,false,'export ended');}
(async()=>{
 const util=w.CorbuilderHTMLSite;
 assert.equal(util.outputFile('https://fixture.test/sub/à-propos/',config.home,'fallback.html'),'à-propos/index.html');
 assert.equal(util.outputFile('https://fixture.test/sub/?p=3',config.home,'post-3.html'),'post-3.html');
 assert.equal(util.outputFile('https://fixture.test/sub/assets/',config.home,'fallback.html'),'fallback.html');
 assert.equal(util.within('https://fixture.test/submarine/',config.home),false);
 assert.equal(util.relativeFile('blog/bonjour/index.html','assets/a.png'),'../../assets/a.png');
 assert.throws(()=>util.zip(new Map([['../escape.html','bad']])));
 // SVG fragments survive externalization from a nested HTML page.
 const files=new Map(),res=util.resources(files),svg=new JSDOM('<svg><use href="data:image/svg+xml;base64,PHN2Zy8+#icon"></use></svg>').window.document;
 res.process(svg,'nested/index.html');assert.match(svg.querySelector('use').getAttribute('href'),/^\.\.\/assets\/resource-\d+\.svg#icon$/);
 d.getElementById('cb-export-start').click();await wait();
 assert.equal(d.getElementById('cb-export-download').hidden,false,d.getElementById('cb-export-status').textContent);
 assert.match(d.getElementById('cb-export-status').textContent,/5 pages exportées/);
 assert.equal(imageReads,1,'resources fetched only once across all pages');
 assert.deepEqual(payloads,[1,2]);assert.equal(sourceReads,6,'deduplicated routes plus failed optional pagination');
 const bytes=await new Promise(resolve=>{const r=new w.FileReader();r.onload=()=>resolve(Buffer.from(r.result));r.readAsArrayBuffer(blob);});
 fs.writeFileSync(output,bytes);
 bad=true;d.getElementById('cb-export-start').click();await wait();assert.equal(d.getElementById('cb-export-download').hidden,true);assert.match(d.getElementById('cb-export-status').textContent,/Export impossible/);
 bad=false;stall=true;d.getElementById('cb-export-start').click();
 for(let i=0;i<100&&sourceReads<9;i++)await new Promise(r=>setTimeout(r,5));
 d.getElementById('cb-export-cancel').click();await wait();assert.match(d.getElementById('cb-export-status').textContent,/Export annulé/);assert.equal(d.getElementById('cb-export-download').hidden,true);
 stall=false;d.getElementById('cb-export-start').click();await wait();assert.equal(d.getElementById('cb-export-download').hidden,false);assert.equal(released,1);
 console.log('PASS site integration: inventory batches, public routes, pagination, Unicode/subdirectory paths, assets shared once, optional/required failures, cancel and retry, page exporter preserved');
 dom.window.close();
})().catch(error=>{console.error(error);dom.window.close();process.exitCode=1;});

const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require(process.env.JSDOM_PATH || 'jsdom');
const theme = process.argv[2];
let badSource = false, pluginRequests = 0;
const config = {id:42,source:'https://fixture.test/page/?cb_html_source=42&_wpnonce=secret',theme:'https://fixture.test/theme/',filename:'accueil.html'};
const source = `<!doctype html><html lang="fr"><head><meta name="corbuilder-html-source" content="42"><link rel="stylesheet" href="/styles/main.css"><style>.inline{background:url('../img/bg.png')}</style><link rel="preload" href="/unused" as="script"><script>window.sourceExecuted=true</script><script src="/plugin.js"></script><script defer src="/theme/motion.js"></script><script type="application/ld+json">{"@type":"FAQPage"}</script></head><body class="logged-in admin-bar"><div id="wpadminbar">Admin</div><header>Menu</header><main><h1>Été & loisirs</h1><picture><source srcset="/img/remote.png"><img src="/img/photo.png" srcset="/img/other.png 2x" loading="lazy"></picture><img src="/missing.png"><section style="background-image:url('/img/bg.png')" id="details">Test</section><a id="same" href="/page/#details">Details</a><a id="other" href="../contact/">Contact</a><a id="bad" href="javascript:alert(1)">Bad</a><a id="gallery" data-corbuilder-lightbox="g1" href="/img/full.png">Photo</a><form action="/submit" onsubmit="alert('bad')"><input name="_wpnonce" type="hidden" value="secret"><input name="email"><button>Envoyer</button></form><div class="map" data-src="/map/"></div><iframe src="/map/"></iframe></main><footer>Footer</footer></body></html>`;
const dom = new JSDOM(`<!doctype html><button id="cb-export-start">Start</button><a id="cb-export-download" hidden></a><p id="cb-export-status"></p><ul id="cb-export-warnings"></ul><script type="application/json" id="cb-export-config">${JSON.stringify(config)}</script>`, {url:'https://fixture.test/admin',runScripts:'outside-only'});
const w = dom.window, d = w.document;
w.Blob.prototype.text = function () {return new Promise((resolve,reject)=>{const r=new w.FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsText(this);});};
let savedBlob, revocations = 0;
w.URL.createObjectURL = blob => { savedBlob=blob; return 'blob:fixture'; };
w.URL.revokeObjectURL = () => revocations++;
w.fetch = async (url) => {
 const path = new URL(url).pathname;
 let content='', type='text/plain', ok=true;
 if (path === '/page/') {content=badSource?'<h1>Login</h1>':source;type='text/html';}
 else if (path === '/styles/main.css') {content='@import "nested.css"; @import "conditional.css" screen; @font-face{font-family:Demo;src:url("../fonts/demo.woff2")} .hero{background:url(../img/bg.png)}';type='text/css';}
 else if (path === '/styles/nested.css') {content='@import "nested.css"; .nested{color:red}';type='text/css';}
 else if (path === '/styles/conditional.css') {content='.conditional{background:url(../img/bg.png)}';type='text/css';}
 else if (path === '/theme/motion.js') {content='window.motionWorks=true;';type='text/javascript';}
 else if (path.startsWith('/img/')) {content='image';type='image/png';}
 else if (path === '/fonts/demo.woff2') {content='font';type='font/woff2';}
 else if (url.startsWith('data:')) { const response=await fetch(url);content=await response.text();type='text/css'; }
 else {ok=false; if(path==='/plugin.js')pluginRequests++;}
 return {ok,url,headers:{get:()=>null},blob:async()=>new w.Blob([content],{type})};
};
w.eval(fs.readFileSync(theme+'/assets/html-export.js','utf8'));
async function run() {
 d.getElementById('cb-export-start').click();
 for(let i=0;i<500 && d.getElementById('cb-export-start').disabled;i++)await new Promise(r=>setTimeout(r,10));
 assert.equal(d.getElementById('cb-export-start').disabled,false,'Export completed');
}
(async()=>{
 await run();
 assert.equal(d.getElementById('cb-export-download').hidden,false,d.getElementById('cb-export-status').textContent);
 assert.equal(d.getElementById('cb-export-download').download,'accueil.html');
 const html=await savedBlob.text();
 const doc=new JSDOM(html).window.document;
 assert.ok(html.startsWith('<!DOCTYPE html>'));
 const imgs=[...doc.querySelectorAll('img')];
 assert.match(imgs[0].src,/^data:image\/png;base64,/);assert.equal(imgs[1].src,'https://fixture.test/missing.png');
 const css=[...doc.querySelectorAll('style')].map(x=>x.textContent).join('\n');
 assert.match(css,/data:font\/woff2;base64,/);assert.match(css,/data:image\/png;base64,/);assert.match(css,/\.nested\{color:red\}/);assert.match(css,/@import url\("data:text\/css;base64,[^"]+"\) screen/);
 assert.equal(doc.querySelectorAll('[srcset]').length,0);assert.equal(doc.querySelector('#wpadminbar'),null);assert.equal(doc.querySelector('link[rel=preload]'),null);assert.equal(doc.querySelector('meta[name=corbuilder-html-source]'),null);
 assert.equal(doc.body.className,'');assert.equal(doc.querySelector('#same').getAttribute('href'),'#details');assert.equal(doc.querySelector('#other').href,'https://fixture.test/contact/');assert.equal(doc.querySelector('#bad').getAttribute('href'),'');
 assert.match(doc.querySelector('#gallery').href,/^data:image\/png;base64,/);
 assert.equal(doc.querySelector('.map').getAttribute('data-src'),'https://fixture.test/map/');
 const form=doc.querySelector('form');assert.equal(form.querySelector('button').disabled,true);assert.equal(form.getAttribute('onsubmit'),'return false');assert.doesNotMatch(form.outerHTML,/secret|_wpnonce/);
 const scripts=[...doc.querySelectorAll('script')];assert.equal(scripts.length,2);assert.ok(scripts.some(s=>s.type==='application/ld+json'));
 const js=scripts.find(s=>s.src);assert.match(js.src,/^data:text\/javascript;base64,/);
 const exported=new JSDOM(html,{runScripts:'outside-only'});exported.window.eval(Buffer.from(js.src.split(',')[1],'base64').toString());assert.equal(exported.window.motionWorks,true);
 assert.equal(pluginRequests,0);assert.equal(w.sourceExecuted,undefined);assert.match(doc.body.textContent,/Été & loisirs/);
 assert.ok(d.querySelectorAll('#cb-export-warnings li').length>=4);
 await run();assert.equal(revocations,1,'Previous blob released');
 badSource=true;await run();assert.equal(d.getElementById('cb-export-download').hidden,true);assert.match(d.getElementById('cb-export-status').textContent,/Export impossible/);
 console.log('HTML export DOM integration: passed (embedding, relative URLs, CSS imports/cycles, forms, scripts, external resources, authentication failure, retry)');
 dom.window.close(); exported.window.close();
})().catch(e=>{console.error(e);dom.window.close();process.exitCode=1;});

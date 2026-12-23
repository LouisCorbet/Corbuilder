/* Browser integration test: inert source, embedding, fallback, no WordPress runtime required. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('playwright');
const theme = process.argv[2];
if (!theme) throw Error('Usage: node export.cjs /path/to/corbuilder');
(async () => {
 const browser = await chromium.launch({ ...(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {}), headless: true, args: ['--no-sandbox'] });
 try {
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  let badSource = false, pluginRequests = 0;
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl1sAAAAASUVORK5CYII=', 'base64');
  await page.route('https://fixture.test/**', async route => {
   const path = new URL(route.request().url()).pathname;
   if (path === '/admin') return route.fulfill({ contentType: 'text/html', body: `<!doctype html><button id="cb-export-start">Start</button><a id="cb-export-download" hidden></a><p id="cb-export-status"></p><ul id="cb-export-warnings"></ul><script type="application/json" id="cb-export-config">${JSON.stringify({id:42,source:'https://fixture.test/page/?cb_html_source=42&_wpnonce=secret',theme:'https://fixture.test/theme/',filename:'accueil.html'})}</script><script src="/export.js"></script>` });
   if (path === '/export.js') return route.fulfill({contentType:'text/javascript',body:fs.readFileSync(theme+'/assets/html-export.js','utf8')});
   if (path === '/page/') return route.fulfill({contentType:'text/html',body: badSource ? '<h1>Login</h1>' : `<!doctype html><html lang="fr"><head><meta name="corbuilder-html-source" content="42"><link rel="stylesheet" href="/styles/main.css"><style>.inline{background:url('../img/bg.png')}</style><link rel="preload" href="/unused" as="script"><script>window.sourceExecuted=true</script><script src="/plugin.js"></script><script defer src="/theme/motion.js"></script><script type="application/ld+json">{"@type":"FAQPage"}</script></head><body class="logged-in admin-bar"><div id="wpadminbar">Admin</div><header>Menu</header><main><h1>Été & loisirs</h1><picture><source srcset="/img/remote.png"><img src="/img/photo.png" srcset="/img/other.png 2x" loading="lazy"></picture><img src="/missing.png"><section style="background-image:url('/img/bg.png')" id="details">Test</section><a id="same" href="/page/#details">Details</a><a id="other" href="../contact/">Contact</a><a id="bad" href="javascript:alert(1)">Bad</a><form action="/submit" onsubmit="alert('bad')"><input name="_wpnonce" type="hidden" value="secret"><input name="email"><button>Envoyer</button></form><iframe src="/map/"></iframe></main><footer>Footer</footer></body></html>`});
   if (path === '/styles/main.css') return route.fulfill({contentType:'text/css',body:'@import "nested.css"; @font-face{font-family:Demo;src:url("../fonts/demo.woff2")} .hero{background:url(../img/bg.png)}'});
   if (path === '/styles/nested.css') return route.fulfill({contentType:'text/css',body:'.nested{color:red}'});
   if (path === '/theme/motion.js') return route.fulfill({contentType:'text/javascript',body:'window.motionWorks=true;'});
   if (path === '/plugin.js') {pluginRequests++; return route.fulfill({contentType:'text/javascript',body:'window.pluginRan=true;'});}
   if (path.startsWith('/img/')) return route.fulfill({contentType:'image/png',body:png});
   if (path === '/fonts/demo.woff2') return route.fulfill({contentType:'font/woff2',body:Buffer.from('test font')});
   return route.fulfill({status:404,body:'Missing'});
  });
  await page.goto('https://fixture.test/admin');
  await page.locator('#cb-export-start').click();
  await page.waitForFunction(() => !document.getElementById('cb-export-start').disabled);
  assert.equal(await page.locator('#cb-export-download').getAttribute('download'), 'accueil.html');
  const html = await page.evaluate(async () => (await fetch(document.getElementById('cb-export-download').href)).text());
  const result = await page.evaluate(html => {
   const d = new DOMParser().parseFromString(html, 'text/html');
   return {images:[...d.querySelectorAll('img')].map(x=>x.getAttribute('src')), styles:[...d.querySelectorAll('style')].map(x=>x.textContent).join('\n'), scripts:[...d.querySelectorAll('script')].map(x=>({src:x.getAttribute('src'),type:x.type})), same:d.querySelector('#same').getAttribute('href'), other:d.querySelector('#other').getAttribute('href'), bad:d.querySelector('#bad').getAttribute('href'), form:d.querySelector('form').outerHTML, body:d.body.className, iframe:d.querySelector('iframe').src, srcsets:d.querySelectorAll('[srcset]').length, admin:!!d.querySelector('#wpadminbar'), preload:!!d.querySelector('link[rel=preload]'), marker:!!d.querySelector('meta[name=corbuilder-html-source]'), text:d.body.textContent};
  },html);
  assert.ok(html.startsWith('<!DOCTYPE html>'));
  assert.match(result.images[0],/^data:image\/png;base64,/);
  assert.equal(result.images[1],'https://fixture.test/missing.png');
  assert.match(result.styles,/data:font\/woff2;base64,/);
  assert.match(result.styles,/data:image\/png;base64,/);
  assert.match(result.styles,/\.nested\{color:red\}/);
  assert.equal(result.srcsets,0); assert.equal(result.admin,false); assert.equal(result.preload,false); assert.equal(result.marker,false);
  assert.equal(result.body,''); assert.equal(result.same,'#details'); assert.equal(result.other,'https://fixture.test/contact/'); assert.equal(result.bad,'');
  assert.match(result.form,/disabled/); assert.match(result.form,/onsubmit="return false"/); assert.doesNotMatch(result.form,/secret|_wpnonce/);
  assert.equal(result.scripts.length,2); assert.ok(result.scripts.some(s=>s.type==='application/ld+json'));
  assert.ok(result.scripts.some(s=>s.src?.startsWith('data:text/javascript;base64,')));
  assert.equal(pluginRequests,0); assert.equal(await page.evaluate(()=>window.sourceExecuted),undefined);
  assert.match(result.text,/Été & loisirs/);
  assert.ok(await page.locator('#cb-export-warnings li').count() >= 3);
  assert.equal(errors.length,0);
  // Exported presentation script runs from the self-contained file.
  const exported = await browser.newPage(); await exported.setContent(html);
  assert.equal(await exported.evaluate(()=>window.motionWorks),true);
  // Auth/login or routing failures must not produce an HTML download.
  badSource=true;
  await page.locator('#cb-export-start').click();
  await page.waitForFunction(() => !document.getElementById('cb-export-start').disabled);
  assert.equal(await page.locator('#cb-export-download').isHidden(),true);
  assert.match(await page.locator('#cb-export-status').textContent(),/Export impossible/);
  console.log('HTML export browser integration: passed');
 } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exit(1);});

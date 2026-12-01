/* NODE_PATH=/path/to/node_modules node tests/3.5.0/browser.cjs THEME_DIR FIXTURES_JSON */
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict'),{chromium}=require('playwright');
(async()=>{
 const theme=path.resolve(process.argv[2]),fixtures=JSON.parse(fs.readFileSync(process.argv[3],'utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,headless:true,args:['--no-sandbox']});
 const page=await browser.newPage();const errors=[];const requests=[];let checks=0;
 page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://theme.test/**',async route=>{
  const file=path.resolve(theme,decodeURIComponent(new URL(route.request().url()).pathname).slice(1));requests.push(file);
  assert.ok(file.startsWith(theme+path.sep));
  await route.fulfill({body:fs.readFileSync(file),contentType:file.endsWith('.woff2')?'font/woff2':'text/css'});
 });
 const html=`<h1 id="h1">Titre</h1><h2 id="h2">Sous-titre</h2><h3 id="h3">Titre de carte</h3><p id="orphan" class="corbuilder-h3">H3 isolé</p><p id="p">Texte courant</p>
 <section class="section--hero"><div class="hero__head"><h1 id="hero-title" class="hero__title">Image Head <span id="typed" class="hero__typed">Animé</span></h1><h2 id="hero-subtitle" class="hero__subtitle">Sous-titre</h2></div><div id="typed-side" class="hero__typed-side hero__title"><span class="hero__typed">Texte séparé</span></div></section>
 <section class="section--hero"><div class="hero__head"><h2 id="hero-title-2" class="hero__title">Second bandeau</h2><p id="hero-orphan" class="hero__subtitle corbuilder-h3">Sous-titre H3 isolé</p></div></section>
 <section class="section--hero"><h1 class="hero__head hero__head--merged"><span id="merged-hero-title" class="hero__title">Titre</span><span id="merged-hero-subtitle" class="hero__subtitle">Sous-titre fusionné</span></h1></section>
 <section class="section--hero hero--tf-serif hero--sf-mono"><div class="hero__head"><h1 id="local-title" class="hero__title">Police locale</h1><h2 id="local-subtitle" class="hero__subtitle">Sous-titre local</h2></div></section>
 <h2 class="section__title section__title--merged"><span>Texte</span><span id="merged" class="section__subtitle">Fusion</span></h2>
 <div class="paragraph--quote"><div class="paragraph__body"><p id="quote">Citation</p></div></div>`;
 async function render(legacy,css){
  const old=legacy==='classique'?'':`<link rel="stylesheet" href="https://theme.test/styles/${legacy}/style.css">`;
  const extra=css?`<link rel="stylesheet" href="https://theme.test/assets/typography.css"><style>${css}</style>`:'';
  await page.setContent(`<meta charset="utf-8"><link rel="stylesheet" href="https://theme.test/style.css">${old}${extra}${html}`,{waitUntil:'networkidle'});
  await page.evaluate(()=>document.fonts.ready);
  return page.locator('[id]').evaluateAll(els=>Object.fromEntries(els.map(e=>[e.id,getComputedStyle(e).fontFamily])));
 }
 for(const legacy of ['classique','moderne','editorial','mixte']){
  const before=await render(legacy,''),after=await render(legacy,fixtures['legacy-'+legacy].css);
  assert.deepEqual(after,before,`legacy fonts preserved: ${legacy}`);checks++;
 }
 const values=await render('moderne',fixtures.independent.css);
 for(const id of ['h1','hero-title','merged-hero-title','merged-hero-subtitle','typed','typed-side']){assert.match(values[id],/Times New Roman/);checks++}
 for(const id of ['h2','hero-subtitle','hero-title-2','merged']){assert.match(values[id],/^Arial/);checks++}
 for(const id of ['h3','orphan','hero-orphan']){assert.match(values[id],/Courier New/);checks++}
 for(const id of ['p','quote']){assert.match(values[id],/^Verdana/);checks++}
 assert.match(values['local-title'],/^Georgia/);assert.match(values['local-subtitle'],/ui-monospace/);checks+=2;
 for(const [key,f] of Object.entries(fixtures)){
  if(!key.startsWith('font-'))continue;
  const actual=await render(f.legacy,f.css);
  const main=[actual.h1,actual.h2,actual.h3,actual.p];assert.ok(main.every(v=>v===main[0]),`same selection applies independently: ${key}`);checks++;
  if(key==='font-poppins'||key==='font-playfair'){
   const loaded=await page.evaluate(()=>document.fonts.check('16px '+(document.querySelector('#h1')&&getComputedStyle(document.querySelector('#h1')).fontFamily.split(',')[0])));
   assert.equal(loaded,true,`bundled font loaded: ${key}`);checks++;
  }
 }
 assert.deepEqual(errors,[]);assert.ok(requests.some(p=>p.endsWith('.woff2')));console.log(`PASS: ${checks} browser typography checks, legacy preservation, per-type fonts, isolated H3, merged/animated headings and local overrides`);
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});

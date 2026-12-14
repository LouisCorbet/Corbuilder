const fs=require('fs'),path=require('path'),assert=require('assert/strict'),{chromium}=require('playwright');
(async()=>{
const root=path.resolve(process.argv[2]),fixtures=process.argv[3],css=fs.readFileSync(root+'/style.css','utf8');
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,args:['--no-sandbox'],headless:true});let checks=0;
const page=await browser.newPage({viewport:{width:1280,height:900}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
const colors={primary:'#2563eb',secondary:'#16a34a',accent:'#f59e0b',light:'#f1f5f9',dark:'#1f2937',white:'#ffffff',black:'#000000'};
const rgb=hex=>'rgb('+hex.slice(1).match(/../g).map(x=>parseInt(x,16)).join(', ')+')';
for(const mode of ['','btn-outline']){
 const html=Object.entries(colors).map(([key,color])=>['default','solid','outline','text'].map(shape=>`<div class="is-light-text cta--card"><a id="${key}-${shape}" class="btn btn--color ${shape==='default'?'':'btn--'+shape}" style="--btn-color:${color};--btn-color-text:#ffffff">Action</a></div>`).join('')).join('');
 await page.setContent(`<style>${css}</style><body class="${mode}">${html}</body>`);
 for(const [key,color] of Object.entries(colors))for(const shape of ['default','solid','outline','text']){
  const s=await page.locator('#'+key+'-'+shape).evaluate(e=>{const s=getComputedStyle(e);return{bg:s.backgroundColor,fg:s.color,border:s.borderTopColor}});
  const filled=shape==='solid'||(shape==='default'&&!mode);
  assert.equal(filled?s.bg:s.fg,rgb(color),mode+key+shape);
  assert.equal(s.border,shape==='text'?'rgba(0, 0, 0, 0)':rgb(color));checks++;
 }
}
await page.setContent(`<style>${css}</style>`+fs.readFileSync(fixtures+'/new-features.html','utf8'));
for(const width of [1280,390]){
 await page.setViewportSize({width,height:900});
 for(const variant of ['classic','typed','card','split']){
  const box=await page.locator('#section-hero-'+variant+' .hero__title').first().evaluate(e=>{const r=e.getBoundingClientRect(),p=(e.closest('.hero__copy')||e.closest('.hero__card')||e.closest('.wrap')).getBoundingClientRect();return{center:(r.left+r.right)/2,parent:(p.left+p.right)/2,text:getComputedStyle(e).textAlign}});
  assert.ok(Math.abs(box.center-box.parent)<2,variant+' block really centered');assert.equal(box.text,'center');checks++;
 }
}
const card=await page.locator('.card--colored').first().evaluate(e=>({bg:getComputedStyle(e).backgroundColor,fg:getComputedStyle(e).color}));assert.equal(card.bg,'rgb(0, 0, 0)');assert.equal(card.fg,'rgb(255, 255, 255)');checks++;
await page.setViewportSize({width:1200,height:900});
await page.setContent(`<style>${css}.sample{margin:300px auto;height:240px;width:320px}body{min-height:3200px}</style>`+['card','rotate','advance','recede'].map(m=>`<div class="sample"><img width="320" height="240" data-image-motion="${m}"></div>`).join(''));
await page.addScriptTag({path:root+'/assets/image-motion.js'});
await page.waitForFunction(()=>document.querySelector('[data-image-motion=card]').style.getPropertyValue('--image-transform'));
const before=await page.locator('[data-image-motion=card]').evaluate(e=>getComputedStyle(e).transform);
await page.evaluate(()=>window.scrollTo(0,400));await page.waitForFunction(before=>getComputedStyle(document.querySelector('[data-image-motion=card]')).transform!==before,before);checks++;
for(const m of ['card','rotate','advance','recede']){
 await page.locator('[data-image-motion='+m+']').scrollIntoViewIfNeeded();
 await page.waitForFunction(m=>!!document.querySelector('[data-image-motion='+m+']').style.getPropertyValue('--image-transform'),m);checks++;
}
await page.emulateMedia({reducedMotion:'reduce'});for(const m of ['card','rotate','advance','recede']){assert.equal(await page.locator('[data-image-motion='+m+']').evaluate(e=>getComputedStyle(e).transform),'none');checks++;}
await page.emulateMedia({reducedMotion:'no-preference'});await page.locator('[data-image-motion=recede]').scrollIntoViewIfNeeded();await page.waitForFunction(()=>getComputedStyle(document.querySelector('[data-image-motion=recede]')).transform!=='none');checks++;
assert.deepEqual(errors,[]);await browser.close();console.log('PASS: '+checks+' browser checks: palette x shapes x theme modes, actual heading centers, card contrast, scroll transforms, reduced motion');
})().catch(e=>{console.error(e);process.exit(1)});

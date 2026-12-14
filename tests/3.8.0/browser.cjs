const fs=require('fs'),path=require('path'),assert=require('assert/strict'),{chromium}=require('playwright');
(async()=>{
const root=path.resolve(process.argv[2]),fixtures=process.argv[3];
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,args:['--no-sandbox'],headless:true});let checks=0;
const page=await browser.newPage({viewport:{width:1280,height:900}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
await page.route('https://example.test/theme/**',route=>{const file=root+new URL(route.request().url()).pathname.replace('/theme','');return route.fulfill({body:fs.existsSync(file)?fs.readFileSync(file):'<svg xmlns="http://www.w3.org/2000/svg"/>',contentType:file.endsWith('.woff2')?'font/woff2':'image/svg+xml'})});
const css=['style.css','assets/typography.css','assets/heading-style.css'].map(p=>fs.readFileSync(root+'/'+p,'utf8')).join('\n');
await page.setContent('<base href="https://example.test/theme/assets/"><style>'+css+'</style>'+fs.readFileSync(fixtures+'/heading-features.html','utf8'));
for(const width of [1280,390]){
 await page.setViewportSize({width,height:900});
 for(const id of ['local','local-single','local-cta','local-hero']){
  const section=page.locator('#section-'+id);
  for(const [selector,font,size,color] of [['.section__title,.cta__title,.hero__title','Georgia','44px','rgb(37, 99, 235)'],['.section__subtitle','Courier New','21px','rgb(245, 158, 11)']]){
   const s=await section.locator(selector).first().evaluate(e=>{const s=getComputedStyle(e);return{font:s.fontFamily,size:s.fontSize,color:s.color}});
   assert.ok(s.font.includes(font),id+' local font');assert.equal(s.size,size);assert.equal(s.color,color);checks++;
  }
 }
 for(const [selector,font,size,color] of [['#section-merged .section__title-text','Georgia','44px','rgb(37, 99, 235)'],['#section-merged .section__subtitle','Courier New','21px','rgb(245, 158, 11)'],['.card__title','Georgia','44px','rgb(37, 99, 235)'],['.card__subtitle','Courier New','21px','rgb(245, 158, 11)'],['.team__name','Georgia','28px','rgb(37, 99, 235)'],['.team__role','Courier New','18px','rgb(245, 158, 11)'],['.paragraph__heading','Georgia','25px','rgb(245, 158, 11)']]){
  const s=await page.locator(selector).first().evaluate(e=>{const s=getComputedStyle(e);return{font:s.fontFamily,size:s.fontSize,color:s.color}});assert.ok(s.font.includes(font));assert.equal(s.size,size);assert.equal(s.color,color);checks++;
 }
}
// Global paragraph overrides cannot erase local overrides after the isolated H3 conversion.
await page.addStyleTag({content:'p:not(.corbuilder-h3){font-family:Arial}.corbuilder-h3{font-family:Verdana}'});
await page.locator('#section-local .section__subtitle').evaluate(e=>{const p=document.createElement('p');p.className=e.className+' corbuilder-h3';p.setAttribute('style',e.getAttribute('style'));p.textContent=e.textContent;e.replaceWith(p)});
assert.ok((await page.locator('#section-local .section__subtitle').evaluate(e=>getComputedStyle(e).fontFamily)).includes('Courier New'));checks++;
// Bundled web fonts work even when the global font is a system font.
const requests=[];page.on('request',r=>requests.push(r.url()));
await page.locator('#section-local .section__title').evaluate(e=>e.style.fontFamily='Poppins');
await page.evaluate(()=>document.fonts.load('700 44px Poppins'));await page.evaluate(()=>document.fonts.ready);
assert.ok(requests.some(p=>p.endsWith('.woff2')));assert.ok(await page.evaluate(()=>document.fonts.check('700 44px Poppins')));checks++;
assert.deepEqual(errors,[]);await browser.close();console.log('PASS: '+checks+' browser checks: independent local typography, merged headings, cards, team, isolated H3, mobile and bundled fonts');
})().catch(e=>{console.error(e);process.exit(1)});

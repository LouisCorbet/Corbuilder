const fs=require('fs'),path=require('path'),assert=require('assert/strict'),{chromium}=require('playwright');
(async()=>{
const root=path.resolve(process.argv[2]),fixtures=process.argv[3];
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,args:['--no-sandbox'],headless:true});
const page=await browser.newPage(),errors=[];let checks=0;
page.on('pageerror',e=>errors.push(e.message));
await page.route('**/placeholder.svg',r=>r.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600"><rect width="800" height="600" fill="#16a34a"/></svg>'}));
const css=fs.readFileSync(root+'/style.css','utf8');
for(const width of [1280,390]){
 await page.setViewportSize({width,height:900});
 await page.setContent('<base href="https://example.test/"><style>'+css+'.anim{opacity:1;transform:none}</style>'+fs.readFileSync(fixtures+'/sizes.html','utf8'));
 await page.waitForFunction(()=>[...document.images].every(i=>i.complete));
 for(const prefix of ['size','team','gallery']){
  const sizes=[];
  for(const size of ['small','medium','large'])sizes.push(await page.locator('#section-'+prefix+'-'+size+' img').first().evaluate(e=>e.getBoundingClientRect().width));
  assert.ok(Math.abs(sizes[0]/sizes[2]-.5)<.02,prefix+' small ratio '+width);checks++;
  assert.ok(Math.abs(sizes[1]/sizes[2]-.75)<.02,prefix+' medium ratio '+width);checks++;
 }
 const heights=[];
 for(const size of ['small','medium','large'])heights.push(await page.locator('#section-marquee-'+size+' img').first().evaluate(e=>e.getBoundingClientRect().height));
 assert.ok(Math.abs(heights[0]/heights[2]-.5)<.02);assert.ok(Math.abs(heights[1]/heights[2]-.75)<.02);checks+=2;
 await page.setContent('<style>'+css+'</style>'+fs.readFileSync(fixtures+'/panels.html','utf8'));
 for(const side of ['left','right'])for(const kind of ['shadow-panel','shadow-page','line']){
  const panel=page.locator('#fixture-'+side+'-'+kind+' .side-panel');
  const s=await panel.evaluate(e=>{const s=getComputedStyle(e,'::after'),r=e.getBoundingClientRect(),c=getComputedStyle(e);return{left:s.left,right:s.right,width:s.width,height:parseFloat(s.height),bg:s.backgroundImage,color:s.backgroundColor,pointer:s.pointerEvents,z:c.zIndex,shadow:c.boxShadow,heightPanel:r.height}});
  assert.equal(s.pointer,'none');assert.equal(s.shadow,'none');checks+=2;
  assert.equal(s.height,s.heightPanel);checks++;
  if(width===390){assert.equal(s.z,'70');checks++;}
  if(kind==='line'){assert.equal(s.width,'4px');assert.equal(s.color,'rgb(245, 158, 11)');checks+=2;}
  else{assert.equal(s.width,'24px');assert.ok(s.bg.includes('linear-gradient'));checks+=2;}
  if(side==='right'){assert.equal(s.left,kind==='shadow-page'?'-24px':'0px');checks++;}
  else{assert.equal(s.right,kind==='shadow-page'?'-24px':'0px');checks++;}
 }
}
await page.setContent('<style>'+css+'</style><section class="section has-divider has-divider--curve"></section><section class="section has-divider has-divider--curve-inverse"></section>');
const cuts=await page.locator('section').evaluateAll(es=>es.map(e=>({cut:getComputedStyle(e).getPropertyValue('--cut'),mask:getComputedStyle(e).maskImage})));
assert.notEqual(cuts[0].cut,cuts[1].cut);assert.ok(cuts[1].mask.includes('C1080,80'));checks+=2;
assert.deepEqual(errors,[]);await browser.close();console.log('PASS: '+checks+' browser checks: image proportions, mobile/desktop panel edges, stacking and inverse mask');
})().catch(e=>{console.error(e);process.exit(1)});

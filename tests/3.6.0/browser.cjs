const fs=require('fs'),path=require('path'),assert=require('assert/strict'),{chromium}=require('playwright');
(async()=>{
const root=path.resolve(process.argv[2]),css=fs.readFileSync(root+'/style.css','utf8'),inv=fs.readFileSync(root+'/assets/button-inverse.js','utf8'),hover=fs.readFileSync(root+'/assets/button-hover.js','utf8');
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,args:['--no-sandbox'],headless:true});let checks=0;
for(const mode of ['','btn-outline','btn-hover-inversion','btn-hover-accent']){
 const page=await browser.newPage({viewport:{width:1280,height:900}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const contexts=['normal','is-light-text','cta--card','custom'];
 const btn=(id,inverse)=>`<a id="${id}" class="btn${inverse?' btn--inverse':''}" href="#">Action</a>`;
 await page.setContent(`<style>${css}:root{--c-accent:#f59e0b;--c-accent-text:#111827}.custom .btn{background:rgb(90,40,130);color:rgb(245,240,230);border-color:rgb(90,40,130)}.row{padding:10px;display:flex;gap:12px;max-width:500px}</style><body class="${mode}">${contexts.map((c,i)=>`<div class="row ${c}">${btn('base'+i,false)}${btn('inv'+i,true)}</div>`).join('')}<script>${hover}</script><script>${inv}</script></body>`);
 await page.waitForFunction(()=>!!document.querySelector('#inv0').style.getPropertyValue('--cb-inverse-bg'));
 for(let i=0;i<contexts.length;i++){
  const c=await page.evaluate(i=>{function colors(id){const s=getComputedStyle(document.getElementById(id));return{bg:s.backgroundColor,fg:s.color,border:s.borderTopColor}}return{base:colors('base'+i),inverse:colors('inv'+i)}},i);
  if(c.base.bg!=='rgba(0, 0, 0, 0)'){assert.equal(c.inverse.bg,c.base.fg,mode+' '+contexts[i]+' background swapped');assert.equal(c.inverse.fg,c.base.bg,'foreground swapped');}
  else{assert.equal(c.inverse.bg,c.base.border,'outlined button becomes filled');assert.notEqual(c.inverse.bg,c.inverse.fg);}
  checks++;
 }
 if(mode==='btn-hover-inversion'){
  const rest=await page.locator('#inv0').evaluate(e=>({bg:getComputedStyle(e).backgroundColor,fg:getComputedStyle(e).color}));
  await page.locator('#inv0').hover();await page.waitForFunction(({bg,fg})=>{const s=getComputedStyle(document.querySelector('#inv0'));return s.backgroundColor===fg&&s.color===bg},rest);checks++;
  await page.mouse.move(1200,850);await page.locator('#inv0').focus();await page.waitForFunction(({bg,fg})=>{const s=getComputedStyle(document.querySelector('#inv0'));return s.backgroundColor===fg&&s.color===bg},rest);checks++;
 }
 // Dynamic buttons are initialized without a reload.
 await page.evaluate(()=>document.body.insertAdjacentHTML('beforeend','<a id="dynamic" class="btn btn--inverse">New</a>'));
 await page.waitForFunction(()=>!!document.querySelector('#dynamic').style.getPropertyValue('--cb-inverse-bg'));checks++;
 assert.deepEqual(errors,[]);await page.close();
}
const page=await browser.newPage({viewport:{width:1200,height:900}});await page.route('https://example.test/theme/**',route=>{const url=new URL(route.request().url()),file=root+url.pathname.replace('/theme','');return route.fulfill({body:fs.readFileSync(file),contentType:'image/svg+xml'})});
const features=fs.readFileSync(path.join(process.argv[3],'features.html'),'utf8');
await page.setContent(`<style>${css}</style>${features}`);
const texture=await page.locator('.section__texture').evaluate(e=>({mask:getComputedStyle(e).maskImage,events:getComputedStyle(e).pointerEvents,opacity:getComputedStyle(e).opacity,height:e.getBoundingClientRect().height,parent:e.parentElement.getBoundingClientRect().height}));
assert.match(texture.mask,/grid.svg/);assert.equal(texture.events,'none');assert.equal(texture.opacity,'0.35');assert.equal(texture.height,texture.parent);checks++;
// Alignment classes plus matching action-list choices, at desktop and mobile widths.
for(const width of [1200,390]){await page.setViewportSize({width,height:900});for(const align of ['left','center','right']){
 await page.evaluate(align=>{const h=document.querySelector('.section--hero');h.className=h.className.replace(/hero--align-\w+/,'hero--align-'+align);const a=h.querySelector('.section__button-list');a.className=a.className.replace(/section__button-list--(left|center|right)/,'section__button-list--'+align)},align);
 const a=await page.locator('.section--hero').evaluate(e=>({text:getComputedStyle(e.querySelector('h1')).textAlign,buttons:getComputedStyle(e.querySelector('.section__button-list')).justifyContent,action:(()=>{const r=e.querySelector('.section__button-list').getBoundingClientRect(),b=e.querySelector('.section__button-list .btn').getBoundingClientRect();return {left:r.left,right:r.right,center:(r.left+r.right)/2,buttonLeft:b.left,buttonRight:b.right,buttonCenter:(b.left+b.right)/2}})()}));assert.ok(a.text===align||(align==='left'&&a.text==='start'));if(width>640){const g=a.action;assert.ok(Math.abs(align==='left'?g.buttonLeft-g.left:align==='right'?g.buttonRight-g.right:g.buttonCenter-g.center)<2,'action alignment '+align);}checks++;
}}
await browser.close();console.log(`PASS: ${checks} browser checks: contextual inverse colors, hover/focus, dynamic buttons, texture layer, desktop/mobile banner alignment`);
})().catch(e=>{console.error(e);process.exit(1)});

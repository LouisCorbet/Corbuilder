const { chromium } = require('playwright');
const assert = require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH || undefined,headless:true,args:['--no-sandbox']});
 const page=await browser.newPage({viewport:{width:1440,height:900}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.goto((process.argv[2] || 'http://127.0.0.1:8765'));
 await page.waitForFunction(()=>document.querySelector('#dynamic-one')?.tagName==='P');
 const base=await page.locator('#dynamic-one').evaluate(e=>({font:getComputedStyle(e).fontSize,weight:getComputedStyle(e).fontWeight,margin:getComputedStyle(e).margin,color:getComputedStyle(e).color}));
 await page.evaluate(()=>document.querySelector('#dynamic').insertAdjacentHTML('beforeend','<div><h3 id="dynamic-two" class="card__title">Two</h3></div>'));
 await page.waitForFunction(()=>document.querySelector('#dynamic-one')?.tagName==='H3');
 const pair=await page.locator('#dynamic-one').evaluate(e=>({font:getComputedStyle(e).fontSize,weight:getComputedStyle(e).fontWeight,margin:getComputedStyle(e).margin,color:getComputedStyle(e).color}));assert.deepEqual(pair,base,'tag changes preserve visual style');
 await page.locator('#dynamic-two').evaluate(e=>e.remove());await page.waitForFunction(()=>document.querySelector('#dynamic-one')?.tagName==='P');
 const geometry=await page.evaluate(()=>{const a=document.querySelector('.side-panel'),main=document.querySelector('.has-panel__main'),box=a.querySelector('.side-panel__box');return {aside:a.getBoundingClientRect().height,main:main.getBoundingClientRect().height,bg:a.querySelector('.section__bgimg').getBoundingClientRect().height,sticky:getComputedStyle(box).position,overlay:getComputedStyle(a,'::before').backgroundImage};});
 assert.equal(geometry.aside,geometry.main);assert.equal(geometry.bg,geometry.aside);assert.equal(geometry.sticky,'sticky');
 for(const side of ['top','bottom']){const g=await page.locator('.single__grid--'+side).evaluate(e=>{const a=e.querySelector('.single__img').getBoundingClientRect(),b=e.querySelector('.single__body').getBoundingClientRect();return{width:e.getBoundingClientRect().width,image:a.width,imgY:a.y,textY:b.y}});assert.ok(Math.abs(g.width-g.image)<2);assert.ok(side==='top'?g.imgY<g.textY:g.imgY>g.textY);}
 const group=await page.locator('.section-group').evaluate(e=>({imgs:e.querySelectorAll('.section__bgimg').length,background:getComputedStyle(e,'::before').backgroundImage,child:getComputedStyle(e.querySelector('.section'),'::before').display}));assert.equal(group.imgs,1);assert.equal(group.child,'none');assert.match(group.background,/linear-gradient/);
 await page.setViewportSize({width:390,height:844});await page.evaluate(()=>window.scrollTo(0,0));
 const mobile=await page.locator('.side-panel').evaluate(e=>({height:e.getBoundingClientRect().height,width:e.getBoundingClientRect().width,bg:e.querySelector('.section__bgimg').getBoundingClientRect().height}));assert.equal(mobile.height,844);assert.equal(mobile.width,390);assert.equal(mobile.bg,844);
 await page.locator('.side-panel__handle').click();await page.waitForFunction(()=>document.querySelector('.side-panel').classList.contains('is-open'));
 await page.keyboard.press('Escape');await page.waitForFunction(()=>!document.querySelector('.side-panel').classList.contains('is-open'));
 assert.deepEqual(errors,[]);console.log('PASS: desktop/mobile rendering, H3 mutation and visual parity, shared background, full-height panel, image top/bottom, panel keyboard controls');
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});

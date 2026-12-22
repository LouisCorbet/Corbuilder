const fs=require('fs'),path=require('path'),assert=require('assert/strict'),{chromium}=require('playwright');
(async()=>{
const root=path.resolve(process.argv[2]),fixtures=process.argv[3],data=JSON.parse(fs.readFileSync(fixtures+'/editor-data.json'));
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,args:['--no-sandbox'],headless:true});
const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];
page.on('pageerror',e=>errors.push(e.message));page.setDefaultTimeout(10000);
await page.route('https://example.test/**',r=>r.fulfill({body:'<svg xmlns="http://www.w3.org/2000/svg"/>',contentType:'image/svg+xml'}));
await page.setContent('<style>body{margin:0;background:#f0f0f1}'+fs.readFileSync(root+'/assets/studio.css','utf8')+'</style><div id="corbuilder-studio"></div>');
for(const f of [require.resolve('jquery'),path.join(path.dirname(require.resolve('react/package.json')),'umd/react.development.js'),path.join(path.dirname(require.resolve('react-dom/package.json')),'umd/react-dom.development.js')]) await page.addScriptTag({path:f});
await page.evaluate(data=>{
 window.corbuilderData=data;window.corbuilderStudio={pages:[{id:42,title:'Accueil',status:'publish'},{id:43,title:'Contact',status:'draft'}],endpoint:'/corbuilder/v1/pages/',nonce:'test',classicUrl:'#classic',pagesUrl:'#pages'};
 const clone=v=>JSON.parse(JSON.stringify(v));
 window.saved={42:{items:[{id:'p',type:'paragraph',data:{title:'Présentation',text:'Texte existant'}},{id:'c',type:'cards',data:{title:'Mes services',items:[{title:'Premier service',image:7,image_mode:'top'}]}}],revision:'r1',preview:'https://example.test/home'},43:{items:[],revision:'r1',preview:'https://example.test/contact'}};
 window.requests=[];window.rejectNext=false;
 function apiFetch(request){requests.push(clone(request));return new Promise((resolve,reject)=>setTimeout(()=>{if(rejectNext){rejectNext=false;reject({message:'Conflit : cette page a été modifiée ailleurs.',code:'corbuilder_conflict'});return;}const id=request.path.split('/').pop();if(request.method==='POST'){saved[id]={...saved[id],items:clone(request.data.items),revision:saved[id].revision+'x'};}resolve(clone(saved[id]));},30));}
 apiFetch.use=()=>{};apiFetch.createNonceMiddleware=()=>()=>{};
 const media=()=>{let selected;return {on:(event,cb)=>{selected=cb;},state:()=>({get:()=>({first:()=>({toJSON:()=>({id:9})}),toJSON:()=>[{id:9}]})}),open:()=>selected()};};media.attachment=()=>({get:k=>k==='url'?'https://example.test/image.svg':null,fetch:()=>({done:cb=>cb()})});
 window.wp={element:{...React,...ReactDOM},apiFetch,media};
},data);
await page.addScriptTag({path:root+'/assets/section-fields.js'});await page.addScriptTag({path:root+'/assets/studio.js'});
await page.getByText('Tout est enregistré',{exact:true}).waitFor();
if(process.env.STUDIO_SCREENSHOT) await page.screenshot({path:process.env.STUDIO_SCREENSHOT,fullPage:true});
const save=page.getByRole('button',{name:'Enregistrer',exact:true});assert(await save.isDisabled());
assert.equal(await page.locator('.cb-section-list>li').count(),2);
await page.locator('[data-field=title] textarea').fill('Nouveau titre');
assert.equal(await page.locator('.cb-section-select strong').first().textContent(),'Nouveau titre');assert(await save.isEnabled());
await page.getByRole('button',{name:'Disposition',exact:true}).click();await page.getByRole('button',{name:'Contenu',exact:true}).click();
assert.equal(await page.locator('[data-field=title] textarea').inputValue(),'Nouveau titre');
await page.getByRole('button',{name:'Apparence',exact:true}).click();await page.locator('[data-field=bg_image]').getByRole('button',{name:'Choisir une image',exact:true}).click();
assert.equal(await page.locator('[data-field=bg_opacity] input').inputValue(),'50');
await save.click();await page.getByText('Modifications enregistrées sur le site.',{exact:true}).waitFor();
assert.equal(await page.evaluate(()=>saved[42].items[0].data.title),'Nouveau titre');assert.equal(await page.evaluate(()=>saved[42].items[0].data.bg_image),9);
assert.equal(await page.evaluate(()=>saved[42].items[0].data.bg_opacity),50);assert(await save.isDisabled());
// Nested card fields reuse the complete renderer, including conditional image options.
await page.locator('.cb-section-select').nth(1).click();const card=page.locator('[data-field=items] .corbuilder-item').first();
await card.locator('.corbuilder-item__toggle').first().click();await card.locator('[data-field=image_size] select').selectOption('medium');
await card.locator('[data-field=image_mode] select').selectOption('background');assert(!(await card.locator('[data-field=image_size]').isVisible()));
await card.locator('[data-field=image_mode] select').selectOption('top');assert.equal(await card.locator('[data-field=image_size] select').inputValue(),'medium');
await save.click();await page.getByText('Modifications enregistrées sur le site.',{exact:true}).waitFor();
assert.equal(await page.evaluate(()=>saved[42].items[1].data.items[0].image_size),'medium');
await page.locator('.cb-section-list>li').nth(1).getByRole('button',{name:'Dupliquer',exact:true}).click();assert.equal(await page.locator('.cb-section-list>li').count(),3);
await page.getByRole('button',{name:'Monter la section 3',exact:true}).click();assert(await save.isEnabled());
page.once('dialog',d=>d.accept());await page.locator('.cb-section-list>li').nth(1).getByRole('button',{name:'Supprimer',exact:true}).click();assert.equal(await page.locator('.cb-section-list>li').count(),2);
await page.getByRole('button',{name:'+ Ajouter une section',exact:true}).click();assert(await page.locator('dialog').isVisible());
assert.equal(await page.evaluate(()=>document.activeElement.type),'search');await page.getByRole('searchbox').fill('FAQ');assert.equal(await page.locator('.cb-catalogue-grid>button').count(),1);
await page.locator('.cb-catalogue-grid>button').click();assert.equal(await page.locator('.cb-section-list>li').count(),3);assert.equal(await page.locator('h1').textContent(),'FAQ');
// A failed save keeps the local fields and dirty state; a subsequent retry succeeds.
await page.locator('[data-field=title] textarea').fill('Questions fréquentes');await page.evaluate(()=>rejectNext=true);await save.click();await page.getByRole('alert').waitFor();
assert.equal(await page.locator('[data-field=title] textarea').inputValue(),'Questions fréquentes');assert(await save.isEnabled());
await page.keyboard.press('Control+s');await page.getByText('Modifications enregistrées sur le site.',{exact:true}).waitFor();assert.equal(await page.evaluate(()=>saved[42].items[2].data.title),'Questions fréquentes');
assert(!JSON.stringify(await page.evaluate(()=>saved[42])).includes('__grp_'));
await page.locator('[data-field=title] textarea').fill('Pas enregistré');page.once('dialog',d=>d.dismiss());await page.locator('#cb-page').selectOption('43');assert.equal(await page.locator('#cb-page').inputValue(),'42');
page.once('dialog',d=>d.accept());await page.locator('#cb-page').selectOption('43');await page.getByText('Tout est enregistré',{exact:true}).waitFor();assert.equal(await page.locator('.cb-section-list>li').count(),0);
assert.equal(await page.evaluate(()=>saved[42].items[2].data.title),'Questions fréquentes');
// Every page section and every category mounts without JavaScript errors.
const types=Object.keys(data.schema).filter(t=>data.schema[t].contexts.includes('page'));
for(const type of types){
 await page.locator('.cb-add-section').click();await page.getByRole('searchbox').fill(data.schema[type].label);await page.locator('.cb-catalogue-grid>button').filter({has:page.getByText(data.schema[type].label,{exact:true})}).first().click();
 for(const name of ['Disposition','Apparence','Animations','Contenu']) await page.getByRole('button',{name,exact:true}).click();
}
assert.deepEqual(errors,[]);
await page.setViewportSize({width:390,height:844});
assert(await page.evaluate(()=>document.documentElement.scrollWidth<=390));
await page.locator('.cb-add-section').click();await page.getByRole('searchbox').fill('FAQ');assert(await page.evaluate(()=>document.querySelector('dialog').getBoundingClientRect().width<=390));await page.keyboard.press('Escape');await page.locator('dialog').waitFor({state:'detached'});assert.equal(await page.locator('dialog').count(),0);
await browser.close();console.log('PASS: Studio edits, media, nested fields, categories for '+types.length+' section types, order, duplicate, delete, save/retry, page guards, keyboard and mobile; no JS errors');
})().catch(e=>{console.error(e);process.exit(1)});

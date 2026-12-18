const fs=require('fs'),path=require('path'),assert=require('assert/strict'),{chromium}=require('playwright');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH||undefined,args:['--no-sandbox'],headless:true});const page=await browser.newPage({viewport:{width:800,height:1200}});page.setDefaultTimeout(8000);const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const root=path.resolve(process.argv[2]),schema=JSON.parse(fs.readFileSync(path.join(process.argv[3],'schema.json'),'utf8')),icons=JSON.parse(fs.readFileSync(path.join(process.argv[3],'icons.json'),'utf8'));
 await page.route('https://example.test/theme/**',route=>route.fulfill({body:fs.readFileSync(root+new URL(route.request().url()).pathname.replace('/theme','')),contentType:'image/svg+xml'}));
 await page.setContent('<style>'+fs.readFileSync(root+'/assets/customizer.css','utf8')+'</style><div id="control"><div class="corbuilder-sections"><div class="corbuilder-sections__list"></div><button class="corbuilder-sections__toggle">Ajouter une section</button><div class="corbuilder-picker"></div></div></div>');
 await page.addScriptTag({path:require.resolve('jquery')});
 await page.evaluate(({schema,icons})=>{
  const b={label:'Action',url:'/contact',icon_type:'none'};
  window.current=JSON.stringify([{id:'hero',type:'hero',data:{title:'Bandeau',before_buttons:[{button:{...b}}],after_buttons:[{button:{...b,label:'Fin'}}]}},{id:'cta',type:'cta',data:{title:'Appel'}},{id:'cards',type:'cards',data:{items:[{title:'Carte',image:7,image_mode:'top'}]}},{id:'single',type:'single',data:{image:7}}]);
  function api(){return null}api.bind=(event,cb)=>{window.ready=cb};api.control={each:cb=>cb({container:jQuery('#control'),params:{type:'corbuilder_sections',context:'page'},deferred:{embedded:{done:fn=>fn()}},setting:{get:()=>window.current,set:v=>window.current=v,bind:()=>{}}})};
  const media=()=>{let choose;return{on:(event,fn)=>choose=fn,state:()=>({get:()=>({first:()=>({toJSON:()=>({id:8})})})}),open:()=>choose()}};
  media.attachment=()=>({get:k=>k==='url'?'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg"/>':null});window.wp={customize:api,media};
  window.corbuilderData={schema,icons,buttonColors:{default:'Par défaut',primary:'Principale',secondary:'Secondaire',accent:'Accent',light:'Clair',dark:'Sombre',white:'Blanc',black:'Noir'},restricted:false,pages:{},i18n:{identity:'Identité',identityText:'Texte',identityButtons:'Boutons',identityChips:'Chips',identityStyle:'Style',content:'Contenu',btnLabel:'Texte du bouton',btnUrl:'Lien',btnVariant:'Variante du bouton',variantDefault:'Selon le site',variantInverse:'Inversion par défaut',variantSolid:'Plein',variantOutline:'Contour',variantText:'Texte',icon:'Icône du bouton',iconNone:'Aucune',iconLibrary:'Bibliothèque',iconMedia:'Médiathèque',iconPosition:'Position de l’icône',iconBefore:'Avant le texte',iconAfter:'Après le texte',choose:'Choisir une image',change:'Changer',removeImg:'Retirer',iconImage:'Image de l’icône'}};
  window.confirm=()=>true;
 },{schema,icons});
 await page.addScriptTag({path:root+'/assets/section-fields.js'});
 await page.addScriptTag({path:root+'/assets/customizer.js'});await page.evaluate(()=>window.ready());
 const hero=page.locator('.corbuilder-sections__list > .corbuilder-item').first();await hero.locator('> .corbuilder-item__head > .corbuilder-item__toggle').click();
 const alignment=hero.locator('[data-field=head_align]');assert.equal(await alignment.locator('img').count(),3);
 for(const a of ['right','center']){await alignment.locator(`button[title="${a==='right'?'À droite':'Centré'}"]`).click();const d=await page.evaluate(()=>JSON.parse(current)[0].data);assert.equal(d.head_align,a);assert.equal(d.before_buttons_align,a);assert.equal(d.after_buttons_align,a)}
 await hero.getByRole('button',{name:'Boutons',exact:true}).click();
 const before=hero.locator('[data-field=before_buttons]');await before.locator('.corbuilder-item__toggle').first().click();
 const select=(container,label)=>container.locator('label').filter({has:page.locator('>span.corbuilder-label').filter({hasText:new RegExp('^'+label+'$')})}).locator('select');
 await select(before,'Icône du bouton').selectOption('library');await before.locator('button[data-slug=star]').click();await select(before,'Position de l’icône').selectOption('before');await select(before,'Variante du bouton').selectOption('outline');await select(before,'Couleur du bouton').selectOption('accent');await before.getByLabel('Inversion par défaut',{exact:true}).check();
 const after=hero.locator('[data-field=after_buttons]');await after.locator('.corbuilder-item__toggle').first().click();await select(after,'Icône du bouton').selectOption('media');await after.getByRole('button',{name:'Choisir une image',exact:true}).click();await select(after,'Variante du bouton').selectOption('solid');await select(after,'Couleur du bouton').selectOption('black');
 let d=await page.evaluate(()=>JSON.parse(current)[0].data);assert.equal(d.before_buttons[0].button.icon,'star');assert.equal(d.before_buttons[0].button.icon_position,'before');assert.equal(d.before_buttons[0].button.variant,'outline');assert.equal(d.before_buttons[0].button.color,'accent');assert.equal(d.before_buttons[0].button.inverse,true);assert.equal(d.after_buttons[0].button.icon_media,8);assert.equal(d.after_buttons[0].button.variant,'solid');assert.equal(d.after_buttons[0].button.color,'black');
 await hero.getByRole('button',{name:'Style',exact:true}).click();const tex=hero.locator('[data-field=bg_texture]');assert.equal(await tex.locator('img').count(),7);await tex.locator('button[title=Points]').click();
 await hero.locator('[data-field=bg_texture_opacity] input').evaluate(e=>{e.value=42;e.dispatchEvent(new Event('input',{bubbles:true}))});
 d=await page.evaluate(()=>JSON.parse(current)[0].data);assert.equal(d.bg_texture,'dots');assert.equal(d.bg_texture_opacity,42);assert.deepEqual(errors,[]);
 const items=page.locator('.corbuilder-sections__list > .corbuilder-item');
 const cta=items.nth(1);await cta.locator('> .corbuilder-item__head > .corbuilder-item__toggle').click();
 const layouts=cta.locator('[data-field=layout]');assert.equal(await layouts.locator('img').count(),4);await layouts.locator('button').nth(2).click();assert.equal(await page.evaluate(()=>JSON.parse(current)[1].data.layout),'card');
 const cards=items.nth(2);await cards.locator('> .corbuilder-item__head > .corbuilder-item__toggle').click();
 // Repeater DOM is shared with the existing button lists.
 const cardItem=cards.locator('[data-field=items] .corbuilder-item').first();await cardItem.locator('.corbuilder-item__toggle').first().click();
 const styleToggle=cardItem.getByRole('button',{name:'Style',exact:true});if(await styleToggle.getAttribute('aria-expanded')==='false'){await styleToggle.click();}
 await cardItem.locator('[data-field=card_color] select').selectOption('accent');
 await cardItem.locator('[data-field=image_motion] select').selectOption('rotate');
 let saved=await page.evaluate(()=>JSON.parse(current)[2].data.items[0]);assert.equal(saved.card_color,'accent');assert.equal(saved.image_motion,'rotate');
 await cardItem.locator('[data-field=image_mode] select').selectOption('background');assert.equal(await cardItem.locator('[data-field=image_motion]').isVisible(),false);assert.equal(await cardItem.locator('[data-field=card_color]').isVisible(),true);
 assert.deepEqual(errors,[]);
 const single=items.nth(3);await single.locator('> .corbuilder-item__head > .corbuilder-item__toggle').click();
 const titleStyle=single.getByRole('button',{name:'Style du titre',exact:true});if(await titleStyle.getAttribute('aria-expanded')==='false'){await titleStyle.click();}
 await single.locator('[data-field=title_font] select').selectOption('georgia');
 await single.locator('[data-field=title_size] select').selectOption('custom');
 await single.locator('[data-field=title_size_px] input').fill('47');await single.locator('[data-field=title_size_px] input').dispatchEvent('input');
 await single.locator('[data-field=title_color] select').selectOption('accent');
 const subStyle=single.getByRole('button',{name:'Style du sous-titre',exact:true});if(await subStyle.getAttribute('aria-expanded')==='false'){await subStyle.click();}
 await single.locator('[data-field=subtitle_font] select').selectOption('courier');
 await single.locator('[data-field=subtitle_color] select').selectOption('black');
 let local=await page.evaluate(()=>JSON.parse(current)[3].data);assert.equal(local.title_font,'georgia');assert.equal(local.title_size_px,47);assert.equal(local.title_color,'accent');assert.equal(local.subtitle_font,'courier');assert.equal(local.subtitle_color,'black');
 await single.locator('[data-field=title_size] select').selectOption('auto');assert.equal(await single.locator('[data-field=title_size_px]').isVisible(),false);
 const cardTitleStyle=cardItem.getByRole('button',{name:'Style du titre',exact:true});if(await cardTitleStyle.getAttribute('aria-expanded')==='false'){await cardTitleStyle.click();}
 await cardItem.locator('[data-field=title_font] select').selectOption('poppins');
 await cardItem.locator('[data-field=title_color] select').selectOption('white');
 assert.equal(await page.evaluate(()=>JSON.parse(current)[2].data.items[0].title_font),'poppins');
 assert.equal(await page.evaluate(()=>JSON.parse(current)[2].data.title_font),'auto');
 const heroTitleStyle=hero.getByRole('button',{name:'Style du titre',exact:true});if(await heroTitleStyle.getAttribute('aria-expanded')==='false'){await heroTitleStyle.click();}
 await hero.locator('[data-field=title_font] button[title="Poppins"]').click();
 await hero.locator('[data-field=title_size] button[title="Personnalisée (px)"]').click();
 await hero.locator('[data-field=title_size_px] input').fill('53');await hero.locator('[data-field=title_size_px] input').dispatchEvent('input');
 assert.equal(await page.evaluate(()=>JSON.parse(current)[0].data.title_font),'poppins');assert.equal(await page.evaluate(()=>JSON.parse(current)[0].data.title_size_px),53);
 assert.deepEqual(errors,[]);
 console.log('PASS: local heading controls save independently in sections/cards/hero; visual banner presets synchronize both action lists; library/media icons and independent shapes, palette colors and inversion save in Identity; texture visual choices and opacity save');await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});

const { chromium }=require('playwright'),assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_EXECUTABLE_PATH || undefined,args:['--no-sandbox'],headless:true});
 const page=await browser.newPage({viewport:{width:700,height:1200}});page.setDefaultTimeout(7000);const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.goto((process.argv[2] || 'http://127.0.0.1:8765')+'/customizer.html');await page.waitForFunction(()=>window.testReady);
 await page.locator('.corbuilder-sections__list > .corbuilder-item > .corbuilder-item__head > .corbuilder-item__toggle').click();
 await page.getByRole('button',{name:'Boutons',exact:true}).click();
 const repeaters=page.locator('.corbuilder-repeater').filter({has:page.locator('> .corbuilder-label').filter({hasText:/Boutons avant le contenu|Boutons de fin de section/})});
 assert.equal(await repeaters.count(),2);
 const before=repeaters.nth(0),after=repeaters.nth(1);
 for(let i=1;i<=4;i++){
  await before.getByRole('button',{name:'+ Ajouter un bouton',exact:true}).click();
  await before.getByPlaceholder('Texte du bouton',{exact:true}).nth(i-1).fill('Action '+i);
 }
 let value=await page.evaluate(()=>JSON.parse(current)[0].data);assert.equal(value.before_buttons.length,4);assert.equal(value.before_buttons[3].button.label,'Action 4');
 await before.locator('.corbuilder-list > .corbuilder-item').nth(3).locator('button[title="Monter"]').first().click();
 value=await page.evaluate(()=>JSON.parse(current)[0].data);assert.equal(value.before_buttons[2].button.label,'Action 4');
 await before.locator('.corbuilder-list > .corbuilder-item').nth(0).locator('button[title="Supprimer"]').first().click();
 await after.getByRole('button',{name:'+ Ajouter un bouton',exact:true}).click();await after.getByPlaceholder('Texte du bouton',{exact:true}).fill('Dernière action');
 value=await page.evaluate(()=>JSON.parse(current)[0].data);assert.equal(value.before_buttons.length,3);assert.equal(value.after_buttons[0].button.label,'Dernière action');
 await page.getByRole('button',{name:'Style',exact:true}).click();
 const background=page.locator('.corbuilder-field').filter({has:page.locator('label > .corbuilder-label').filter({hasText:/^Couleur de fond \(ou 1re couleur du dégradé\)$/})}).locator('select');
 await page.getByLabel('Fusionner avec la section précédente',{exact:true}).check();assert.equal(await background.isVisible(),false);
 await page.getByLabel('Fusionner avec la section précédente',{exact:true}).uncheck();assert.equal(await background.isVisible(),true);
 await page.getByRole('button',{name:'Contenu',exact:true}).click();const choices=await page.locator('.corbuilder-field').filter({has:page.locator('label > .corbuilder-label').filter({hasText:/^Position de l’image$/})}).locator('select option').evaluateAll(els=>els.map(e=>e.value));assert.deepEqual(choices,['left','right','top','bottom']);
 assert.deepEqual(errors,[]);console.log('PASS: Customizer two lists, add 4 buttons, edit, reorder, remove, independent after list, background merge controls, image positions');await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});

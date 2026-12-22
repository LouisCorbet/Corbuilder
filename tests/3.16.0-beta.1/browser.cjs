/** Usage: PHP_BIN=... WORDPRESS_ROOT=... CHROMIUM_EXECUTABLE_PATH=... node browser.cjs */
const { chromium } = require('playwright');
const { spawn } = require('child_process');
const fs = require('fs');
const assert = require('node:assert/strict');
(async () => {
	const wp = process.env.WORDPRESS_ROOT,
		php = process.env.PHP_BIN || 'php',
		base = process.env.CB_TEST_URL || 'http://127.0.0.1:8098';
	const router = wp + '/cb-test-router.php';
	fs.writeFileSync(
		router,
		"<?php $p=urldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));if(is_file(__DIR__.$p)||is_dir(__DIR__.$p))return false;require __DIR__.'/index.php';",
	);
	const server = spawn(php, ['-S', '127.0.0.1:8098', '-t', wp, router]);
	let browser;
	const errors = [];
	let checks = 0;
	function ok(v, m) {
		checks++;
		assert(v, m);
	}
	try {
		await new Promise((resolve, reject) => {
			server.stderr.once('data', (d) =>
				String(d).includes('started') ? resolve() : reject(Error(String(d))),
			);
			server.once('error', reject);
		});
		server.stderr.on('data', () => {});
		browser = await chromium.launch({
			executablePath: process.env.CHROMIUM_EXECUTABLE_PATH,
			headless: true,
			args: ['--no-sandbox'],
		});
		const page = await browser.newPage({ viewport: { width: 1360, height: 1000 } });
		page.on('pageerror', (e) => {
			if (e.message !== 'Transition was aborted because of invalid state. ViewTransition opt-in disabled')
				errors.push(e.message);
		});
		page.on('dialog', (d) => d.accept());
		page.on('response', async (r) => {
			if (r.url().includes('/manager/') && r.status() >= 400) console.error('API ERROR', await r.text());
		});
		await page.goto(base + '/wp-login.php');
		await page.locator('#user_login').fill('admin');
		await page.locator('#user_pass').fill(process.env.CB_TEST_PASSWORD || 'local-test-only');
		await page.locator('#wp-submit').click();
		await page.waitForURL(/wp-admin/);
		await page.goto(base + '/wp-admin/admin.php?page=corbuilder-pages');
		await page.getByRole('button', { name: 'Créer une page', exact: true }).waitFor();
		ok(true, 'overview renders');
		const label = 'Browser ' + Date.now();
		await page.getByRole('button', { name: 'Créer un ensemble', exact: true }).click();
		await page.getByLabel('Nom de l’ensemble').fill(label);
		await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
		await page.getByRole('heading', { name: label, exact: true }).waitFor();
		ok(true, 'create series with UI');
		const sid = new URL(page.url()).searchParams.get('series');
		await page.getByRole('button', { name: 'Ajouter une ligne', exact: true }).click();
		await page.getByLabel('Identifiant stable', { exact: false }).fill('browser-lyon');
		await page.getByLabel('Ville · ville *', { exact: true }).fill('Lyon');
		await page.getByLabel('Ville pour l’URL · ville_slug *', { exact: true }).fill('browser-' + Date.now());
		await page.getByRole('button', { name: 'Enregistrer les données', exact: true }).click();
		await page.getByRole('cell', { name: 'browser-lyon', exact: true }).waitFor();
		ok(true, 'add row UI');
		const compose = await page
			.getByRole('link', { name: 'Composer le modèle', exact: true })
			.getAttribute('href');
		await page.goto(compose);
		await page.waitForFunction(
			() =>
				window.wp &&
				wp.customize &&
				wp.customize(
					'corbuilder_series_' +
						new URL(location.href).searchParams.get('autofocus[section]').split('_').pop() +
						'_sections',
				),
		);
		const model = page.locator('#customize-control-corbuilder_series_' + sid + '_sections');
		await model.locator('.corbuilder-sections__toggle').waitFor({ state: 'visible' });
		ok(true, 'model section opens in customizer');
		await model.locator('.corbuilder-sections__toggle').click();
		const picks = await model.locator('.corbuilder-picker').innerText();
		ok(picks.includes('Paragraphe'), 'existing section catalogue reused');
		const paragraph = model
			.locator('.corbuilder-picker .corbuilder-pick')
			.filter({ hasText: 'Paragraphe' })
			.first();
		await paragraph.click();
		await model
			.locator('[data-field="title"] textarea, [data-field="title"] input')
			.first()
			.fill('Bienvenue à {{ville}}');
		const vars = model.locator('[data-field="title"] select[aria-label="Insérer une variable"]');
		ok((await vars.count()) > 0, 'variable helper available');
		await page.locator('#save').click();
		await page.waitForFunction(() => wp.customize.state('saved').get());
		ok(true, 'save draft model');
		await page.goto(base + '/wp-admin/admin.php?page=corbuilder-pages&series=' + sid);
		await page.getByRole('button', { name: 'Appliquer le modèle', exact: true }).waitFor();
		await page.waitForFunction(() => !document.querySelector('#cb-page-manager').hasAttribute('aria-busy'));
		await page.getByRole('button', { name: 'Appliquer le modèle', exact: true }).click();
		await page.waitForFunction(() =>
			document.querySelector('#cb-job-progress')?.textContent.includes('Terminé'),
		);
		ok(true, 'batch apply from UI');
		await page.getByRole('button', { name: 'Publier', exact: true }).click();
		await page.waitForFunction(() =>
			document.querySelector('#cb-job-progress')?.textContent.includes('Terminé'),
		);
		await page.getByRole('cell').filter({ hasText: 'Publiée' }).first().waitFor();
		ok(true, 'publish from UI');
		const publicUrl = await page.locator('tbody a').filter({ hasText: base }).first().getAttribute('href');
		const response = await page.request.get(publicUrl);
		ok(response.status() === 200, 'distinct public route works');
		const html = await response.text();
		ok(html.includes('Bienvenue à Lyon'), 'public HTML resolves variable');
		ok(html.includes('rel="canonical"'), 'canonical present');
		const rowDialogButton = page.getByRole('button', { name: 'Données', exact: true });
		await rowDialogButton.click();
		const slug = page.getByLabel('Ville pour l’URL · ville_slug *', { exact: true });
		await slug.fill((await slug.inputValue()) + '-nouvelle');
		await page.getByRole('button', { name: 'Enregistrer les données', exact: true }).click();
		await page.waitForFunction(() => !document.querySelector('#cb-page-manager').hasAttribute('aria-busy'));
		await page.getByRole('button', { name: 'Appliquer le modèle', exact: true }).click();
		await page.waitForFunction(() =>
			document.querySelector('#cb-job-progress')?.textContent.includes('Terminé'),
		);
		const redirect = await page.request.get(publicUrl, { maxRedirects: 0 });
		ok(redirect.status() === 301, 'old path redirects after URL edit');
		ok(redirect.headers().location.includes('-nouvelle/'), 'redirect targets current path');
		const sitemap = await page.request.get(base + '/wp-sitemap-posts-page-1.xml');
		ok((await sitemap.text()).includes('-nouvelle/'), 'sitemap includes generated canonical URL');
		await page.screenshot({ path: process.env.CB_SCREENSHOT || '/tmp/cb-series-ui.png', fullPage: true });
		await page.setViewportSize({ width: 390, height: 844 });
		ok(
			await page.evaluate(
				() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1,
			),
			'mobile avoids body overflow',
		);
		await page.goto(base + '/wp-admin/admin.php?page=corbuilder-pages');
		await page.getByRole('button', { name: 'Créer une page', exact: true }).click();
		await page.getByLabel('Titre', { exact: true }).fill(label + ' unique');
		await page.getByRole('button', { name: 'Créer le brouillon et composer', exact: true }).click();
		await page.waitForURL(/customize.php/);
		ok(true, 'single page creation opens section editor');
		ok(errors.length === 0, 'no browser JS errors: ' + errors.join('; '));
		console.log('OK: ' + checks + ' browser checks');
	} finally {
		if (browser) await browser.close();
		server.kill();
		fs.rmSync(router, { force: true });
	}
})().catch((e) => {
	console.error(e);
	process.exit(1);
});

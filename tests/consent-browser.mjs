import assert from 'node:assert/strict';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(fileURLToPath(new URL('..', import.meta.url)));
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE_PATH || 'playwright');
const typescriptModule = await import(process.env.TYPESCRIPT_MODULE_PATH || 'typescript');
const ts = typescriptModule.default || typescriptModule;
const assetRoot = process.env.LEAFLET_ASSETS_PATH || resolve(root, 'node_modules/leaflet/dist');
const read = path => readFile(resolve(root, path), 'utf8');
const [consentScript, audienceScript, consentStyle, astroConsent, wpConsent, astroFooter, wpFooter, astroLayout, wpHeader, astroMap, wpMap, wpInteractions, leafletScript, leafletStyle] = await Promise.all([
  read('wordpress/santinnovation/assets/consent.js'),
  read('wordpress/santinnovation-contenus/assets/audience.js'),
  read('wordpress/santinnovation/assets/consent.css'),
  read('src/components/AudienceConsent.astro'),
  read('wordpress/santinnovation/template-parts/consent.php'),
  read('src/components/PublicFooter.astro'),
  read('wordpress/santinnovation/footer.php'),
  read('src/layouts/BaseLayout.astro'),
  read('wordpress/santinnovation/header.php'),
  read('src/components/SiteMap.astro'),
  read('wordpress/santinnovation/template-parts/places.php'),
  read('wordpress/santinnovation/assets/site.js'),
  readFile(resolve(assetRoot, 'leaflet.js'), 'utf8'),
  readFile(resolve(assetRoot, 'leaflet.css'), 'utf8'),
]);
const astroMapScript = ts.transpileModule(astroMap.match(/<script>([\s\S]*?)<\/script>/)[1].replace("import 'leaflet/dist/leaflet.css';", ''), {
  compilerOptions: { target: ts.ScriptTarget.ES2022, module: ts.ModuleKind.ES2022 },
}).outputText;
const origin = 'https://consent-test.invalid';
const storageKey = 'santinnovation-consent-v1';
const transparentTile = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jhioAAAAASUVORK5CYII=', 'base64');
const results = [];
const reportDirectory = process.env.CONSENT_REPORT_DIR;
if (reportDirectory) await mkdir(reportDirectory, { recursive: true });

const astroBody = astroLayout.slice(astroLayout.indexOf('<body'));
assert.ok(astroBody.indexOf('class="skip-link"') < astroBody.indexOf('<AudienceConsent />'));
assert.ok(astroBody.indexOf('<AudienceConsent />') < astroBody.indexOf('<PublicHeader />'));
assert.equal([...astroBody.matchAll(/<AudienceConsent\s*\/>/g)].length, 1);
assert.ok(wpHeader.indexOf('class="skip-link"') < wpHeader.indexOf("get_template_part('template-parts/consent')"));
assert.ok(wpHeader.indexOf("get_template_part('template-parts/consent')") < wpHeader.indexOf('<header'));
assert.ok(!wpFooter.includes("get_template_part('template-parts/consent')"));
for (const footer of [astroFooter, wpFooter]) {
  const tag = footer.match(/<footer[^>]*>/)[0];
  assert.ok(tag.includes('pb-20') && tag.includes('sm:pb-0'));
}

function fixture(renderer, reverseOrder) {
  // Use the actual consent controls from each renderer with a synthetic context.
  const markup = renderer === 'astro'
    ? astroConsent.replace(/^---[\s\S]*?---/, '').split('<script>')[0].replace(/href=\{withBase\('[^']+'\)\}/g, 'href="/privacy"')
    : wpConsent.replace(/<\?php[\s\S]*?\?>/g, '');
  const footer = (renderer === 'astro' ? astroFooter : wpFooter).match(/<button[^>]*data-consent-(?:open|withdraw)[^>]*>[\s\S]*?<\/button>/g).join('');
  const sites = JSON.stringify([{ id: 'lieu-fictif', numero: 1, nom: 'Lieu fictif', adresse: '1 rue de démonstration, Ville fictive', latitude: 0, longitude: 0, itineraire: 'https://www.google.com/maps/dir/?api=1&destination=0%2C0' }]).replaceAll('"', '&quot;');
  const mapPanel = renderer === 'astro'
    ? `<div data-map-panel><div data-map-intro>Localiser le lieu fictif</div>
      <div class="map-canvas" data-map-canvas hidden></div>
      <div data-map-feedback hidden><p data-map-status role="status"></p>${astroMap.match(/<button[^>]*data-map-activate[^>]*>[\s\S]*?<\/button>/)[0]}</div></div>`
    : `<div class="msp-map-frame"><div data-map-static><img src="/plan-fictif.png" alt="Plan de démonstration"></div>
      <div class="map-canvas" data-map-canvas hidden></div></div><p data-map-error hidden></p>`;
  const scripts = reverseOrder ? ['audience.js', 'consent.js'] : ['consent.js', 'audience.js'];
  const contentLinks = Array.from({ length: 72 }, (_, index) => `<p><a href="#contenu">Lien fictif ${index + 1}</a></p>`).join('');
  return `<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <link rel="stylesheet" href="/consent.css">
  <link rel="stylesheet" href="/leaflet.css">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, sans-serif; }
    .skip-link { position: fixed; top: -10rem; z-index: 100; }
    .skip-link:focus { top: 0; }
    header { position: sticky; top: 0; z-index: 40; display: flex; gap: 1rem; align-items: center; height: 64px; background: white; }
    main { padding: 1rem 1rem 80px; }
    footer { margin-top: 3rem; padding: 1rem; }
    .mobile-actions { position: fixed; bottom: 0; z-index: 40; display: flex; align-items: center; justify-content: space-around; gap: .5rem; width: 100%; height: 60px; background: white; }
    .map-canvas { height: 280px; width: 100%; }
    [hidden] { display: none !important; }
    @media (min-width: 640px) { .mobile-actions { display: none; } }
    @media (max-width: 639px) { footer.pb-20 { padding-bottom: 5rem; } }
  </style>
  <script type="importmap">{"imports":{"leaflet":"/leaflet-module.js"}}</script>
  <script src="/configuration.js"></script>
  <script src="/leaflet.js"></script>
  ${scripts.map(script => `<script src="/${script}" defer></script>`).join('')}
  <script src="/map.js" type="module"></script>
</head>
<body>
  <a class="skip-link" href="#contenu">Aller au contenu</a>
  ${markup}
  <header><button type="button" data-synthetic-menu>Menu</button><a href="#contenu">Rendez-vous fictif</a></header>
  <main id="contenu">
    <h1>Maison de santé fictive</h1>
    <div data-site-map data-sites="${sites}" data-bounds="[[-0.01,-0.01],[0.01,0.01]]">${mapPanel}</div>
    <p>1 rue de démonstration, Ville fictive</p>
    ${contentLinks}
  </main>
  <footer class="pb-20 sm:pb-0">${footer}</footer>
  <nav class="mobile-actions" aria-label="Actions rapides fictives">
    <a href="#contenu">Rendez-vous</a><a href="#contenu">Itinéraire</a><a href="#contenu">Contact</a>
  </nav>
</body>
</html>`;
}

const browser = await chromium.launch({ headless: true, ...(process.env.CHROME_EXECUTABLE ? { executablePath: process.env.CHROME_EXECUTABLE } : {}) });
const browserVersion = browser.version();

async function pageFixture(renderer, { reverseOrder = false, blockedStorage = false, saved = null, initialVisibility = 'visible', viewport = { width: 390, height: 844 } } = {}) {
  const context = await browser.newContext({ viewport });
  await context.addCookies([{ name: 'synthetic-cookie', value: '1', url: origin }]);
  await context.addInitScript(({ blockedStorage, saved, storageKey, initialVisibility }) => {
    // Exercise the human-consent path in this isolated, entirely synthetic page.
    Object.defineProperty(navigator, 'webdriver', { get: () => false });
    window.syntheticVisibility = initialVisibility;
    Object.defineProperty(document, 'visibilityState', { get: () => window.syntheticVisibility });
    if (blockedStorage) {
      Object.defineProperty(window, 'localStorage', { get() { throw new DOMException('Synthetic storage block', 'SecurityError'); } });
    } else if (saved !== null) {
      localStorage.setItem(storageKey, saved);
    }
  }, { blockedStorage, saved, storageKey, initialVisibility });
  const requests = [];
  const errors = [];
  await context.route('**/*', async route => {
    const url = new URL(route.request().url());
    if (url.hostname === 'data.geopf.fr') {
      requests.push({ type: 'map' });
      return route.fulfill({ status: 200, contentType: 'image/png', body: transparentTile });
    }
    if (url.origin !== origin) throw new Error('Unexpected external request in synthetic test');
    if (url.pathname === '/plan-fictif.png') {
      requests.push({ type: 'local-map' });
      return route.fulfill({ status: 200, contentType: 'image/png', body: transparentTile });
    }
    if (url.pathname === '/audience') {
      requests.push({ type: 'audience', body: route.request().postData(), headers: route.request().headers() });
      return route.fulfill({ status: 204 });
    }
    const assets = {
      '/configuration.js': ['text/javascript', 'window.santinnovationAudience={endpoint:"/audience"};'],
      '/consent.js': ['text/javascript', consentScript], '/audience.js': ['text/javascript', audienceScript],
      '/consent.css': ['text/css', consentStyle], '/leaflet.css': ['text/css', leafletStyle],
      '/leaflet.js': ['text/javascript', leafletScript], '/leaflet-module.js': ['text/javascript', 'export default window.L;'],
      '/map.js': ['text/javascript', renderer === 'astro' ? astroMapScript : wpInteractions],
    };
    if (assets[url.pathname]) {
      const [contentType, body] = assets[url.pathname];
      return route.fulfill({ status: 200, contentType, body });
    }
    return route.fulfill({ status: 200, contentType: 'text/html', body: fixture(renderer, reverseOrder) });
  });
  const page = await context.newPage();
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(origin);
  await page.waitForFunction(() => Boolean(window.santinnovationConsent));
  return { page, context, requests, errors, count: type => requests.filter(request => request.type === type).length };
}

try {
  for (const renderer of ['astro', 'wordpress']) {
    for (const viewport of [{ width: 320, height: 568 }, { width: 390, height: 844 }, { width: 1280, height: 800 }]) {
      const keyboard = await pageFixture(renderer, { viewport });
      try {
        const { page } = keyboard;
        await page.keyboard.press('Tab');
        assert.equal(await page.locator('.skip-link').evaluate(element => element === document.activeElement), true);
        await page.keyboard.press('Tab');
        assert.equal(await page.locator('[data-consent-refuse]').evaluate(element => element === document.activeElement), true);
        const sizes = await page.locator('.consent-choice').evaluateAll(buttons => buttons.map(button => {
          const rect = button.getBoundingClientRect();
          const hit = document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2);
          return { width: rect.width, height: rect.height, visible: rect.top >= 0 && rect.bottom <= innerHeight && rect.left >= 0 && rect.right <= innerWidth && (hit === button || button.contains(hit)) };
        }));
        assert.ok(Math.abs(sizes[0].width - sizes[1].width) <= 1);
        assert.ok(Math.abs(sizes[0].height - sizes[1].height) <= 1);
        assert.ok(sizes.every(size => size.height >= 44 && size.visible));
        const panelSize = await page.locator('[data-consent-panel]').boundingBox();
        assert.ok(panelSize.width <= viewport.width);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
        if (reportDirectory && viewport.width === 320) {
          await page.screenshot({ path: resolve(reportDirectory, `${renderer}-320x568.png`) });
        }
        const tabCount = await page.locator('a[href]:visible,button:visible').count();
        let obscuredByConsent = 0;
        for (let index = 2; index < tabCount; index++) {
          await page.keyboard.press('Tab');
          obscuredByConsent += await page.evaluate(() => {
            const active = document.activeElement;
            const panel = document.querySelector('[data-consent-panel]');
            const rect = active.getBoundingClientRect();
            const hit = document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2);
            return !panel.contains(active) && panel.contains(hit) ? 1 : 0;
          });
        }
        assert.equal(obscuredByConsent, 0);
        assert.equal(keyboard.count('audience'), 0);
        await page.goto(origin);
        await page.waitForFunction(() => Boolean(window.santinnovationConsent));
        await page.keyboard.press('Tab');
        await page.keyboard.press('Tab');
        await page.keyboard.press('Enter');
        assert.equal(await page.evaluate(() => window.santinnovationConsent.getChoice()), 'refused');
        assert.equal(keyboard.count('audience'), 0);
        await page.locator('[data-consent-open]').click();
        assert.equal(await page.locator('[data-consent-title]').evaluate(element => {
          const rect = element.getBoundingClientRect();
          return element === document.activeElement && rect.top >= 0 && rect.bottom <= innerHeight;
        }), true);
        await page.keyboard.press('Tab');
        assert.equal(await page.locator('[data-consent-refuse]').evaluate(element => element === document.activeElement), true);
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('[data-consent-open]').evaluate(element => {
          const rect = element.getBoundingClientRect();
          const hit = document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2);
          return element === document.activeElement && rect.top >= 0 && rect.bottom <= innerHeight && (hit === element || element.contains(hit));
        }), true);
        assert.deepEqual(keyboard.errors, []);
        results.push({ renderer, viewport, keyboardRefusal: 'passed', tabsToRefuse: 2, panel: { width: panelSize.width, height: panelSize.height }, buttons: sizes, obscuredByConsent, reopenAndReturnFocus: 'passed' });
      } finally { await keyboard.context.close(); }
    }
    for (const reverseOrder of [false, true]) {
      const run = await pageFixture(renderer, { reverseOrder });
      try {
        const { page } = run;
        if (renderer === 'astro') {
          await page.locator('[data-map-activate]').scrollIntoViewIfNeeded();
        } else {
          assert.ok(wpMap.includes('data-map-static') && !wpMap.includes('data-map-activate'));
          await page.locator('.leaflet-image-layer').waitFor({ state: 'visible' });
          assert.ok(run.count('local-map') > 0);
        }
        await page.waitForTimeout(100);
        assert.equal(run.count('audience'), 0);
        assert.equal(run.count('map'), 0);
        const dimensions = await page.locator('.consent-choice').evaluateAll(buttons => buttons.map(button => ({ width: button.getBoundingClientRect().width, height: button.getBoundingClientRect().height })));
        assert.ok(Math.abs(dimensions[0].width - dimensions[1].width) <= 1);
        assert.ok(Math.abs(dimensions[0].height - dimensions[1].height) <= 1);
        await page.locator('[data-consent-refuse]').click();
        assert.equal(await page.evaluate(() => window.santinnovationConsent.analyticsAllowed()), false);
        assert.equal(run.count('audience'), 0);
        await page.reload();
        assert.equal(run.count('audience'), 0);
        await page.locator('[data-consent-open]').click();
        await page.locator('[data-consent-accept]').click();
        await page.waitForFunction(() => window.santinnovationConsent.analyticsAllowed());
        await page.waitForTimeout(100);
        assert.equal(run.count('audience'), 1);
        const audienceRequest = run.requests.find(request => request.type === 'audience');
        assert.equal(audienceRequest.body, '{"consent":true}');
        assert.equal(audienceRequest.headers.cookie, undefined);
        assert.equal(audienceRequest.headers.referer, undefined);
        assert.equal(run.count('map'), 0);
        await page.locator('[data-consent-withdraw]').click();
        assert.equal(await page.evaluate(() => window.santinnovationConsent.analyticsAllowed()), false);
        await page.reload();
        await page.waitForTimeout(100);
        assert.equal(run.count('audience'), 1);
        if (renderer === 'astro') {
          await page.locator('[data-map-activate]').click();
          await page.waitForTimeout(300);
          assert.ok(run.count('map') > 0);
        } else {
          await page.locator('.leaflet-marker-icon').click();
          const href = await page.locator('.leaflet-popup a[target="_blank"]').getAttribute('href');
          assert.equal(new URL(href).searchParams.get('destination'), '0,0');
          assert.equal(run.count('map'), 0);
        }
        assert.equal(run.count('audience'), 1);
        assert.deepEqual(run.errors, []);
        results.push({ renderer, reverseOrder, refusalAndWithdrawal: 'passed', map: renderer === 'astro' ? 'on demand' : 'local on load' });
      } finally { await run.context.close(); }
    }
    const expiredAt = Date.now() - 181 * 86400000;
    const expired = JSON.stringify({ version: 1, choice: 'accepted', decidedAt: expiredAt, expiresAt: expiredAt + 180 * 86400000 });
    const run = await pageFixture(renderer, { saved: expired });
    try {
      assert.equal(await run.page.evaluate(() => window.santinnovationConsent.analyticsAllowed()), false);
      assert.equal(run.count('audience'), 0);
      results.push({ renderer, expiredConsent: 'passed' });
    } finally { await run.context.close(); }
    const blocked = await pageFixture(renderer, { blockedStorage: true });
    try {
      assert.equal(blocked.count('audience'), 0);
      await blocked.page.locator('[data-consent-accept]').click();
      await blocked.page.waitForTimeout(100);
      assert.equal(blocked.count('audience'), 1);
      await blocked.page.reload();
      await blocked.page.waitForTimeout(100);
      assert.equal(blocked.count('audience'), 1);
      results.push({ renderer, blockedStorageConsent: 'passed' });
    } finally { await blocked.context.close(); }
    const tabs = await pageFixture(renderer);
    try {
      await tabs.page.locator('[data-consent-accept]').click();
      const second = await tabs.context.newPage();
      await second.goto(origin);
      await second.waitForFunction(() => window.santinnovationConsent?.analyticsAllowed());
      await tabs.page.locator('[data-consent-withdraw]').click();
      await second.waitForFunction(() => window.santinnovationConsent?.getChoice() === 'refused');
      const countBeforeReload = tabs.count('audience');
      await second.reload();
      await second.waitForTimeout(100);
      assert.equal(tabs.count('audience'), countBeforeReload);
      results.push({ renderer, crossTabWithdrawal: 'passed' });
    } finally { await tabs.context.close(); }
    const hidden = await pageFixture(renderer, { initialVisibility: 'hidden' });
    try {
      await hidden.page.locator('[data-consent-accept]').click();
      assert.equal(hidden.count('audience'), 0);
      await hidden.page.locator('[data-consent-withdraw]').click();
      await hidden.page.evaluate(() => {
        window.syntheticVisibility = 'visible';
        document.dispatchEvent(new Event('visibilitychange'));
      });
      await hidden.page.waitForTimeout(100);
      assert.equal(hidden.count('audience'), 0);
      results.push({ renderer, withdrawalBeforeVisibility: 'passed' });
    } finally { await hidden.context.close(); }
  }
  const report = { syntheticOnly: true, externalNetworkMocked: true, browserVersion, results };
  if (reportDirectory) await writeFile(resolve(reportDirectory, 'verification.json'), JSON.stringify(report, null, 2));
  console.log(JSON.stringify(report));
} finally { await browser.close(); }

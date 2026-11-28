import assert from 'node:assert/strict';
import { readFile, readdir } from 'node:fs/promises';
import { resolve, join, relative } from 'node:path';
import { createHash } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { readApprovedContent, legalPages, pageSlugs, approvedPublicAssets, validateApprovedPublicAssets } from '../scripts/validate-approved-content.mjs';
import { inspectPublicOutput } from '../scripts/scan-public.mjs';

const root = resolve(import.meta.dirname, '..');
const rootVitrine = process.argv.includes('--vitrine');
const prototypeUrl = new URL(rootVitrine ? 'https://santinnovation.fr/' : 'https://drflorianlabs.github.io/santinnovation-web/');
const output = resolve(process.env.PROTOTYPE_OUT_DIR || join(root, rootVitrine ? '.local/vitrine-dist' : 'prototype-dist'));
const data = await readApprovedContent(join(root, 'content', 'approved'));
await validateApprovedPublicAssets(join(root, 'public'));
data.site.url = prototypeUrl.href;
const metadata = JSON.parse(await readFile(join(output, 'prototype.json'), 'utf8'));
assert.equal(metadata.prototype, true);
assert.equal(metadata.synthetic, false);
assert.equal(metadata.approved, true);
assert.equal(metadata.revision, execFileSync('git', ['rev-parse', 'HEAD'], { cwd: root, encoding: 'utf8' }).trim());
assert.equal(metadata.contentDigest, createHash('sha256').update(JSON.stringify(data)).digest('hex'));
const omittedSections = new Set(['actualites', 'activites', 'soins-et-parcours', 'recherche-innovation', 'innovations', 'rejoindre']);
const htmlPaths = new Set(['index.html', ...pageSlugs.filter(id => id !== 'accueil' && !omittedSections.has(id)).map(id => `${id}/index.html`)]);
for (const [collection, directory] of [['professionnels', 'equipe'], ['lieux', 'lieux']]) {
  for (const doc of data[collection]) htmlPaths.add(`${directory}/${doc.id}/index.html`);
}
const staticPaths = new Set([...approvedPublicAssets, 'prototype.json', 'sitemap-index.xml', 'sitemap-0.xml']);
const htmlByPath = new Map();
async function visit(directory) {
  for (const entry of await readdir(directory, { withFileTypes: true })) {
    assert.ok(!entry.isSymbolicLink(), 'Lien symbolique dans le prototype');
    const file = join(directory, entry.name);
    if (entry.isDirectory()) { await visit(file); continue; }
    const path = relative(output, file);
    const compiledAsset = /^_astro\/[^/]+\.(?:js|css|svg|woff2?)$/.test(path);
    const leafletIcon = /^_astro\/(?:layers(?:-2x)?|marker-icon(?:-2x)?|marker-shadow)\.[A-Za-z0-9_-]+\.png$/.test(path);
    assert.ok(htmlPaths.has(path) || staticPaths.has(path) || compiledAsset || leafletIcon, 'Fichier inattendu dans la sortie');
    if (!entry.name.endsWith('.html')) continue;
    const html = await readFile(file, 'utf8');
    htmlByPath.set(path, html);
    assert.match(html, /id="prototype-info"/);
    assert.match(html, /name="robots" content="noindex, nofollow, noarchive"/);
    const canonical = new URL(path.slice(0, -'index.html'.length), prototypeUrl);
    assert.ok(html.includes(`<link rel="canonical" href="${canonical.href}"`), `URL canonique incorrecte dans ${path}`);
    assert.doesNotMatch(html, /Les professionnels, lieux et actualités sont fictifs|\[À (?:COMPLÉTER|CONFIRMER)|DRAFT_NEVER_PUBLIC|application\/ld\+json/);
    for (const [, url] of html.matchAll(/(?:href|src)="(\/[^"\s]*)"/g)) {
      assert.ok(url.startsWith(prototypeUrl.pathname) && !url.startsWith('//'), `Chemin public hors du préfixe attendu dans ${path}`);
    }
  }
}
await visit(output);
assert.deepEqual(new Set(htmlByPath.keys()), htmlPaths, 'Pages générées différentes du périmètre vitrine');

const home = htmlByPath.get('index.html');
for (const id of ['rendez-vous', 'equipe', 'lieux', 'projet-de-sante', 'contact']) {
  assert.ok(home.includes(`id="${id}"`), `Rubrique principale absente : ${id}`);
}
for (const id of omittedSections) assert.ok(!home.includes(`id="${id}"`), `Rubrique exclue visible : ${id}`);

for (const [path, html] of htmlByPath) {
  const canonical = new URL(path.slice(0, -'index.html'.length), prototypeUrl);
  for (const [, href] of html.matchAll(/<a\b[^>]*\bhref="([^"]+)"/g)) {
    const url = new URL(href, canonical);
    if (url.origin !== prototypeUrl.origin) continue;
    assert.ok(url.pathname.startsWith(prototypeUrl.pathname), `Lien interne hors vitrine dans ${path}`);
    const targetPath = url.pathname.slice(prototypeUrl.pathname.length);
    const targetPage = targetPath ? `${targetPath.replace(/\/$/, '')}/index.html` : 'index.html';
    assert.ok(htmlByPath.has(targetPage) || staticPaths.has(targetPath), `Lien interne non résolu : ${url.pathname}`);
    if (url.hash && htmlByPath.has(targetPage)) {
      assert.ok(htmlByPath.get(targetPage).includes(`id="${decodeURIComponent(url.hash.slice(1))}"`), `Ancre absente : ${url.pathname}${url.hash}`);
    }
  }
}

const sitemap = await readFile(join(output, 'sitemap-0.xml'), 'utf8');
const sitemapUrls = new Set(Array.from(sitemap.matchAll(/<loc>([^<]+)<\/loc>/g), ([, url]) => url));
const expectedUrls = new Set(Array.from(htmlPaths, path => new URL(path.slice(0, -'index.html'.length), prototypeUrl).href));
assert.deepEqual(sitemapUrls, expectedUrls, 'Plan XML différent des pages de la vitrine');

for (const id of legalPages) {
  const html = htmlByPath.get(`${id}/index.html`);
  assert.match(html, /prototype/i);
  // The distinct prototype path must not promote a historical legal template.
  assert.doesNotMatch(html, /\[À COMPLÉTER|Le site est hébergé par <strong>OVH SAS/);
}
console.log(JSON.stringify({ approvedPrototypePages: htmlByPath.size, professionals: data.professionnels.length, locations: data.lieux.length, ...await inspectPublicOutput(output) }));

import { cp, mkdir, readFile, readdir, lstat, writeFile } from 'node:fs/promises';
import { resolve, join, relative } from 'node:path';
import { createHash } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { legalPages, readApprovedContent } from './validate-approved-content.mjs';

const root = resolve(import.meta.dirname, '..');
const output = resolve(process.env.WORDPRESS_OUT_DIR || join(root, '.local', `wordpress-${new Date().toISOString().replace(/[:.]/g, '-')}`));
const path = relative(root, output);
if (!path.startsWith('.local/') || path.split('/').includes('..')) {
  throw new Error('Choisir un nouveau dossier de livraison dans .local.');
}

const content = await readApprovedContent(join(root, 'content', 'approved'));
const notices = JSON.parse(await readFile(join(root, 'wordpress', 'informations-publiques.json'), 'utf8'));
const publicPages = new Set(['accueil', 'equipe', 'lieux', 'projet-de-sante', 'contact',
  'prendre-rendez-vous', 'informations-pratiques', ...legalPages]);
content.pages = content.pages.filter(page => publicPages.has(page.id)).map(page => {
  if (!legalPages.includes(page.id)) return page;
  const notice = notices[page.id];
  if (!notice?.resume || !Array.isArray(notice.paragraphes) || !notice.paragraphes.length) {
    throw new Error('Rubrique réglementaire de production manquante : ' + page.id);
  }
  return { ...page, resume: notice.resume, bodyHtml: notice.paragraphes.join('\n') };
});
content.site.url = 'https://santinnovation.fr/';
await mkdir(output);
const bundle = join(output, 'installation');
await mkdir(bundle);
for (const name of ['santinnovation', 'santinnovation-contenus']) {
  const source = join(root, 'wordpress', name);
  const entries = await readdir(source, { recursive: true });
  for (const entry of entries) {
    const info = await lstat(join(source, entry));
    if (info.isSymbolicLink() || !info.isDirectory() && !info.isFile()) {
      throw new Error('La livraison WordPress accepte uniquement des fichiers et dossiers ordinaires.');
    }
    const isLocalMap = name === 'santinnovation' && entry === 'assets/plan-besancon.webp';
    if (info.isFile() && !isLocalMap && !/\.(?:php|css|js|txt|json|svg|woff2)$/.test(entry)) {
      throw new Error('Fichier WordPress hors du contrat de livraison.');
    }
  }
  await cp(source, join(bundle, name), { recursive: true, errorOnExist: true, force: false });
}

const theme = join(bundle, 'santinnovation');
const fonts = join(theme, 'assets', 'fonts');
const brand = join(theme, 'assets', 'brand');
await mkdir(fonts, { recursive: true });
await mkdir(brand, { recursive: true });
for (const name of ['symbole.svg', 'symbole-blanc.svg']) {
  await cp(join(root, 'public', 'brand', name), join(brand, name));
}
for (const name of ['inter', 'sora']) {
  const source = join(root, 'node_modules', '@fontsource-variable', name);
  await cp(join(source, 'files', `${name}-latin-wght-normal.woff2`), join(fonts, `${name}-latin-variable.woff2`));
  await cp(join(source, 'LICENSE'), join(fonts, `${name}-license.txt`));
}
const leaflet = join(root, 'node_modules', 'leaflet', 'dist');
const mapAssets = join(theme, 'assets', 'leaflet');
await mkdir(mapAssets);
for (const name of ['leaflet.js', 'leaflet.css']) {
  await cp(join(leaflet, name), join(mapAssets, name));
}
const leafletImages = join(mapAssets, 'images');
await mkdir(leafletImages);
for (const name of ['layers.png', 'layers-2x.png', 'marker-icon.png', 'marker-icon-2x.png', 'marker-shadow.png']) {
  await cp(join(leaflet, 'images', name), join(leafletImages, name));
}
await cp(join(root, 'node_modules', 'leaflet', 'LICENSE'), join(mapAssets, 'license.txt'));

// Reuse the compiled presentation that was reviewed, including its local fonts.
// Only the general interaction script is retained. The WordPress script owns
// the directory and the locally hosted map.
const reference = join(root, '.local', 'vitrine-dist');
const referenceHTML = await readFile(join(reference, 'index.html'), 'utf8');
const referenceAssets = join(reference, '_astro');
const presentation = join(theme, 'assets', 'vitrine');
await mkdir(presentation, { recursive: true });
for (const entry of await readdir(referenceAssets)) {
  if (!/\.(?:woff2?|png|svg|jpe?g|webp)$/.test(entry)) continue;
  const source = join(referenceAssets, entry);
  if (!(await lstat(source)).isFile()) continue;
  await cp(source, join(presentation, entry));
}
// Keep the approved visual design across updates to the Astro dependencies.
// Fail explicitly if a font or image named by the stylesheet is missing.
const approvedStyles = await readFile(join(presentation, 'vitrine.css'), 'utf8');
for (const [, filename] of approvedStyles.matchAll(/url\(["']?\.\/([^)"']+)["']?\)/g)) {
  if (!(await lstat(join(presentation, filename))).isFile()) {
    throw new Error('Ressource de présentation manquante : ' + filename);
  }
}
const interactionScript = referenceHTML.match(/src="\/_astro\/(BaseLayout\.[^"/]+\.js)"/);
if (!interactionScript) {
  throw new Error('Le script de présentation de la vitrine relue est introuvable.');
}
await cp(join(referenceAssets, interactionScript[1]), join(presentation, 'interactions.js'));
await cp(join(root, 'node_modules', '@fontsource', 'ibm-plex-mono', 'LICENSE'), join(presentation, 'ibm-plex-mono-license.txt'));

await writeFile(join(output, 'contenus-approuves.json'), JSON.stringify({ schemaVersion: 1, content }, null, 2) + '\n');
await cp(join(root, 'wordpress', 'INSTALLATION.txt'), join(output, 'INSTALLATION.txt'));

// Use an archive format WordPress accepts. No runtime database, credential or
// cache is copied. Content import is a separate, explicit administrator action.
execFileSync('python3', ['-c', `
import pathlib, sys, zipfile
root = pathlib.Path(sys.argv[1])
for name in ('santinnovation', 'santinnovation-contenus'):
    with zipfile.ZipFile(root.parent / (name + '.zip'), 'w', zipfile.ZIP_DEFLATED) as archive:
        for path in sorted((root / name).rglob('*')):
            if path.is_file():
                archive.write(path, path.relative_to(root))
`, bundle], { stdio: 'inherit' });

const files = [];
async function inventory(directory) {
  for (const entry of await readdir(directory, { withFileTypes: true })) {
    const absolute = join(directory, entry.name);
    if (entry.isDirectory()) await inventory(absolute);
    else {
      const bytes = await readFile(absolute);
      files.push({ path: relative(output, absolute), bytes: bytes.length, sha256: createHash('sha256').update(bytes).digest('hex') });
    }
  }
}
await inventory(output);
await writeFile(join(output, 'manifest.json'), JSON.stringify({
  format: 1,
  createdAt: new Date().toISOString(),
  status: 'Candidat local à relire avant installation et publication',
  professionals: content.professionnels.length,
  locations: content.lieux.length,
  files,
}, null, 2) + '\n');
execFileSync('python3', ['-c', `
import pathlib, sys, zipfile
root = pathlib.Path(sys.argv[1])
names = ('santinnovation.zip', 'santinnovation-contenus.zip', 'contenus-approuves.json',
         'INSTALLATION.txt', 'manifest.json')
with zipfile.ZipFile(root / 'livraison-wordpress.zip', 'w', zipfile.ZIP_DEFLATED) as archive:
    for name in names:
        archive.write(root / name, name)
`, output], { stdio: 'inherit' });
console.log(`Livraison préparée dans ${relative(root, output)}. Aucun transfert ni compte créé.`);

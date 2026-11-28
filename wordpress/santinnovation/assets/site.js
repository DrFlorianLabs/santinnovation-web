document.querySelectorAll('[data-directory]').forEach((directory) => {
  const form = directory.querySelector('[data-filters]');
  if (!form) return;
  const cards = [...directory.querySelectorAll('[data-pro]')];
  const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr').replace(/[^a-z0-9]+/g, ' ').trim();
  const search = form.querySelector('input[type="search"]');
  const profession = form.querySelector('#pro-profession');
  const place = form.querySelector('#pro-lieu');
  const filter = () => {
    const words = normalize(search.value).split(' ').filter(Boolean);
    let count = 0;
    cards.forEach((card) => {
      const roles = JSON.parse(card.dataset.professions);
      const places = JSON.parse(card.dataset.lieux);
      const visible = words.every((word) => normalize(card.dataset.name).includes(word))
        && (!profession.value || roles.includes(profession.value))
        && (!place.value || places.includes(place.value));
      card.hidden = !visible;
      if (visible) count += 1;
    });
    directory.querySelector('[data-results]').textContent = `${count} professionnel${count > 1 ? 's' : ''}`;
    directory.querySelector('[data-empty]').hidden = count > 0;
  };
  form.hidden = false;
  form.addEventListener('input', filter);
  form.addEventListener('change', filter);
  form.addEventListener('submit', (event) => event.preventDefault());
});

document.querySelectorAll('[data-mobile-menu]').forEach((menu) => {
  const summary = menu.querySelector('summary');
  menu.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.open) {
      menu.open = false;
      summary.focus();
      event.stopPropagation();
    }
  });
  menu.addEventListener('click', (event) => {
    if (event.target.closest('a[href]')) menu.open = false;
  });
  document.addEventListener('click', (event) => {
    if (!menu.contains(event.target)) menu.open = false;
  });
  menu.addEventListener('focusout', (event) => {
    if (event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
  });
});

document.querySelectorAll('[data-site-map]').forEach((root) => {
  const sites = JSON.parse(root.dataset.sites);
  if (!sites.length) return;
  const canvas = root.querySelector('[data-map-canvas]');
  const intro = root.querySelector('[data-map-intro]');
  const feedback = root.querySelector('[data-map-feedback]');
  const status = root.querySelector('[data-map-status]');
  const retry = root.querySelector('[data-map-retry]');
  feedback.hidden = false;
  retry.hidden = false;
  let map;
  let loading = false;
  let attempt = 0;
  let timer;
  const load = () => {
    if (loading) return;
    loading = true;
    const currentAttempt = ++attempt;
    clearTimeout(timer);
    map?.remove();
    map = undefined;
    retry.disabled = true;
    feedback.hidden = false;
    status.textContent = 'Chargement de la carte…';
    canvas.setAttribute('aria-busy', 'true');
    const failure = (message) => {
      if (currentAttempt !== attempt) return;
      clearTimeout(timer);
      loading = false;
      canvas.setAttribute('aria-busy', 'false');
      feedback.hidden = false;
      status.textContent = message;
      retry.hidden = false;
      retry.disabled = false;
      retry.textContent = 'Réessayer le chargement de la carte';
    };
    timer = setTimeout(() => failure('La carte met trop de temps à répondre. Les adresses et les itinéraires restent utilisables.'), 15000);
    try {
      const L = window.L;
      if (!L) throw new Error('Carte indisponible');
      canvas.hidden = false;
      intro.hidden = true;
      const animate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      map = L.map(canvas, { scrollWheelZoom: false, zoomAnimation: animate, fadeAnimation: animate, markerZoomAnimation: animate });
      let tileErrors = false;
      const tiles = L.tileLayer('https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=GEOGRAPHICALGRIDSYSTEMS.PLANIGNV2&STYLE=normal&FORMAT=image/png&TILEMATRIXSET=PM_0_19&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}', {
        attribution: '&copy; <a href="https://cartes.gouv.fr/rechercher-une-donnee/dataset/IGNF_PLAN-IGN">IGN — Plan IGN · Licence Ouverte</a>', minZoom: 0, maxZoom: 19,
      });
      tiles.on('loading', () => { tileErrors = false; });
      tiles.on('tileerror', () => {
        tileErrors = true;
        failure('Le fond de carte est indisponible ou incomplet. Les adresses et les itinéraires restent utilisables.');
      });
      tiles.on('load', () => {
        if (currentAttempt !== attempt || tileErrors) return;
        clearTimeout(timer);
        loading = false;
        canvas.setAttribute('aria-busy', 'false');
        status.textContent = '';
        feedback.hidden = retry.hidden;
        retry.disabled = false;
        retry.textContent = 'Recharger la carte';
      });
      tiles.addTo(map);
      sites.forEach((site) => {
        const dot = document.createElement('span');
        dot.className = 'map-pin';
        dot.textContent = String(site.numero);
        const popup = document.createElement('div');
        const name = document.createElement('strong');
        name.textContent = site.nom;
        const address = document.createElement('p');
        address.textContent = site.adresse;
        const direction = document.createElement('a');
        direction.href = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(site.adresse)}`;
        direction.textContent = 'Itinéraire';
        direction.target = '_blank';
        direction.rel = 'noopener noreferrer';
        direction.setAttribute('aria-label', `Itinéraire vers ${site.nom} — nouvelle fenêtre`);
        popup.append(name, address, direction);
        L.marker([site.latitude, site.longitude], {
          title: `${site.numero}. ${site.nom}`, alt: site.nom,
          icon: L.divIcon({ className: '', html: dot, iconSize: [32, 32], iconAnchor: [16, 16] }),
        }).addTo(map).bindPopup(popup);
      });
      map.fitBounds(L.latLngBounds(sites.map((site) => [site.latitude, site.longitude])), { padding: [30, 30], maxZoom: 15, animate: false });
    } catch {
      map?.remove();
      map = undefined;
      canvas.hidden = true;
      intro.hidden = false;
      failure('La carte ne peut pas être chargée. Les adresses et les itinéraires restent disponibles.');
    }
  };
  retry.addEventListener('click', load);
});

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
  const still = root.querySelector('[data-map-static] img');
  if (!still) return;

  const frame = root.querySelector('.msp-map-frame');
  const canvas = root.querySelector('[data-map-canvas]');
  const showImageError = () => {
    frame.hidden = true;
    root.querySelector('[data-map-error]').hidden = false;
  };
  still.addEventListener('error', showImageError, { once: true });
  if (still.complete && !still.naturalWidth) {
    showImageError();
    return;
  }

  const L = window.L;
  if (!L) return;
  const bounds = L.latLngBounds(JSON.parse(root.dataset.bounds));
  const sites = JSON.parse(root.dataset.sites);
  const animate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let map;
  const keepStatic = () => {
    frame.classList.remove('is-interactive');
    map?.remove();
    canvas.hidden = true;
  };

  try {
    canvas.hidden = false;
    map = L.map(canvas, {
      attributionControl: false, scrollWheelZoom: false, zoomSnap: 0.25,
      maxBounds: bounds, maxBoundsViscosity: 1, maxZoom: 17,
      zoomAnimation: animate, fadeAnimation: animate, markerZoomAnimation: animate,
    });
    const fitImage = () => map.setMinZoom(map.getBoundsZoom(bounds, true));
    fitImage();
    map.on('resize', fitImage);
    map.fitBounds(sites.map((site) => [site.latitude, site.longitude]), {
      padding: [30, 30], maxZoom: 16, animate: false,
    });
    L.imageOverlay(still.currentSrc || still.src, bounds)
      .once('load', () => frame.classList.add('is-interactive'))
      .once('error', keepStatic)
      .addTo(map);

    sites.forEach((site) => {
      const dot = document.createElement('span');
      dot.className = 'map-pin';
      dot.textContent = String(site.numero);
      const popup = document.createElement('div');
      const name = document.createElement('strong');
      name.textContent = site.nom;
      const address = document.createElement('p');
      address.textContent = site.adresse;
      popup.append(name, address);
      if (site.itineraire) {
        const direction = document.createElement('a');
        direction.href = site.itineraire;
        direction.textContent = 'Itinéraire sur Google Maps';
        direction.target = '_blank';
        direction.rel = 'noopener noreferrer';
        direction.setAttribute('aria-label', `Itinéraire vers ${site.nom} — nouvelle fenêtre`);
        popup.append(direction);
      }
      const label = `${site.numero}. ${site.nom}`;
      const marker = L.marker([site.latitude, site.longitude], {
        title: label, alt: label,
        icon: L.divIcon({ className: '', html: dot, iconSize: [32, 32], iconAnchor: [16, 16] }),
      }).addTo(map).bindPopup(popup);
      marker.getElement().setAttribute('aria-label', label);
    });
  } catch {
    keepStatic();
  }
});

/** Atlas map connector and pending Dish feedback. */
(() => {
  'use strict';
  window.VFHAtlasGeo = Object.freeze({ create(atlas, stage, mapSvg) {
  const geoGuide = atlas.querySelector('.vfh-a__geo-guide');
  const geoSvg = atlas.querySelector('[data-geo-connector]');
  const geoPath = atlas.querySelector('[data-geo-path]');
  const geoRing = atlas.querySelector('[data-geo-ring]');
  const geoDot = atlas.querySelector('[data-geo-dot]');
  const geoLabel = atlas.querySelector('[data-geo-label]');
  const foods = Array.from(atlas.querySelectorAll('.vfh-a__food[data-geo-x][data-geo-y]'));
  const feedback = atlas.querySelector('[data-atlas-feedback]');
  const pendingFoods = foods.filter(food => food.dataset.availability === 'pending');
  let activeFood = null;
  let geoFrame = null;
  let pinnedFood = null;
  let feedbackTimeout = null;

  // Cache geometry checks per food; the SVG map is editorial/simplified.
  const geoPointCache = new WeakMap();
  function reviewedMapPoint(food, region) {
    const regionPath = mapSvg?.querySelector('.vfh-map-region--' + region);
    const x = Number(food.dataset.geoX), y = Number(food.dataset.geoY);
    const cacheKey = `${region}:${x}:${y}`;
    const cached = geoPointCache.get(food);
    if (cached && cached.key === cacheKey) return cached.point;
    if (!regionPath || typeof regionPath.isPointInFill !== 'function' ||
        !Number.isFinite(x) || !Number.isFinite(y)) {
      geoPointCache.set(food, {key:cacheKey, point:null});
      return null;
    }
    const point = mapSvg.createSVGPoint();
    point.x = x; point.y = y;
    if (regionPath.isPointInFill(point)) {
      const reviewed = {x, y};
      geoPointCache.set(food, {key:cacheKey, point:reviewed});
      return reviewed;
    }
    // Coastal/island outline simplification can leave a city just outside the
    // SVG fill. Snap a maximum of 14 SVG units to the nearest same-region land.
    // If that isn't possible, keep the honest region-only fallback instead.
    for (let radius = 2; radius <= 14; radius += 2) {
      for (let i = 0; i < 24; i++) {
        const angle = (Math.PI * 2 * i) / 24;
        const sx = x + Math.cos(angle) * radius;
        const sy = y + Math.sin(angle) * radius;
        point.x = sx; point.y = sy;
        if (regionPath.isPointInFill(point)) {
          const reviewed = {x: sx, y: sy};
          geoPointCache.set(food, {key:cacheKey, point:reviewed});
          return reviewed;
        }
      }
    }
    geoPointCache.set(food, {key:cacheKey, point:null});
    return null;
  }

  // A real dish-to-geography connector. SVG coordinates are from the 34-province
  // map; getScreenCTM respects current responsive scale, pan and viewport position.
  function clearGeo() {
    if (geoFrame !== null) {
      cancelAnimationFrame(geoFrame);
      geoFrame = null;
    }
    if (activeFood) activeFood.classList.remove('is-geo-active');
    activeFood = null;
    pinnedFood = null;
    geoGuide?.classList.remove('is-visible');
  }
  function renderGeo() {
    if (!activeFood || !stage || !mapSvg || !geoSvg || !geoPath || !geoRing || !geoDot || !geoLabel) return;
    const scene = activeFood.closest('[data-atlas-scene]');
    if (!scene?.classList.contains('is-active') || !activeFood.getClientRects().length) {
      clearGeo();
      return;
    }
    const frame = stage.getBoundingClientRect();
    const reviewed = activeFood.dataset.geoVerified === 'true'
      ? reviewedMapPoint(activeFood, scene.dataset.atlasScene) : null;
    const hasVerifiedPoint = !!reviewed;
    let targetX, targetY;
    let locationLabel = activeFood.dataset.geoPlace || '';
    if (hasVerifiedPoint) {
      // Use the reviewed representative location, never a guessed city pin.
      const mapPoint = mapSvg.createSVGPoint();
      mapPoint.x = reviewed.x;
      mapPoint.y = reviewed.y;
      const matrix = mapSvg.getScreenCTM();
      if (!matrix) return;
      const projected = mapPoint.matrixTransform(matrix);
      targetX = projected.x - frame.left;
      targetY = projected.y - frame.top;
    } else {
      // Unverified, out-of-region or unsupported SVG points use regional context.
      // Connect to the visible regional marker, which follows the responsive
      // map camera. Never claim the marker is the dish's exact location.
      const region = scene.dataset.atlasScene;
      const pin = atlas.querySelector('.vfh-a__pin--' + region);
      const marker = pin?.querySelector('span') || pin;
      if (!marker?.getClientRects().length) {
        geoGuide.classList.remove('is-visible');
        return;
      }
      const rect = marker.getBoundingClientRect();
      targetX = rect.left + rect.width * .5 - frame.left;
      targetY = rect.top + rect.height * .5 - frame.top;
      locationLabel = pin?.getAttribute('aria-label') || region;
    }
    geoGuide.dataset.scope = hasVerifiedPoint ? 'place' : 'region';
    const art = (activeFood.querySelector('.vfh-a__food-art') || activeFood).getBoundingClientRect();
    const sourceX = (art.left + art.width * (targetX > art.left - frame.left + art.width / 2 ? .82 : .18)) - frame.left;
    const sourceY = art.top + art.height * .48 - frame.top;
    const controlX = sourceX + (targetX - sourceX) * .55;
    const width = Math.max(1, frame.width);
    const height = Math.max(1, frame.height);
    geoSvg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    geoPath.setAttribute('d', `M${sourceX.toFixed(1)} ${sourceY.toFixed(1)} Q${controlX.toFixed(1)} ${((sourceY+targetY)/2-18).toFixed(1)} ${targetX.toFixed(1)} ${targetY.toFixed(1)}`);
    for (const circle of [geoRing, geoDot]) {
      circle.setAttribute('cx', targetX.toFixed(1));
      circle.setAttribute('cy', targetY.toFixed(1));
    }
    geoLabel.textContent = `${activeFood.dataset.geoTitle} · ${locationLabel}`;
    geoLabel.style.left = `${Math.max(10, Math.min(width - 150, targetX + 13))}px`;
    geoLabel.style.top = `${Math.max(55, Math.min(height - 30, targetY - 26))}px`;
    geoGuide.classList.add('is-visible');
  }
  // Follow short entrance transitions, then stop: scroll, resize and motion
  // events call renderGeo() on demand. Never run an unbounded hover rAF loop.
  let followUntil = 0;
  function followGeo(timestamp) {
    geoFrame = null;
    if (!activeFood) return;
    renderGeo();
    if (activeFood && timestamp < followUntil) {
      geoFrame = requestAnimationFrame(followGeo);
    }
  }
  function startGeoFollow() {
    followUntil = performance.now() + 1050;
    if (geoFrame === null) geoFrame = requestAnimationFrame(followGeo);
  }
  function highlightFood(food, pin = false) {
    if (food === activeFood) {
      if (pin) pinnedFood = food;
      renderGeo();
      startGeoFollow();
      return;
    }
    clearGeo();
    if (food && food.closest('.is-active')) {
      activeFood = food;
      pinnedFood = pin ? food : null;
      activeFood.classList.add('is-geo-active');
      renderGeo();
      startGeoFollow();
    }
  }
  function hideFeedback() {
    if (feedbackTimeout !== null) clearTimeout(feedbackTimeout);
    feedbackTimeout = null;
    if (feedback) feedback.hidden = true;
  }
  function showPendingFeedback(food) {
    if (!feedback) return;
    hideFeedback();
    const message = food.dataset.pendingMessage || '';
    feedback.textContent = `${food.dataset.geoTitle || ''} · ${food.dataset.geoPlace || ''} — ${message}`;
    feedback.hidden = false;
    feedbackTimeout = setTimeout(hideFeedback, 4800);
  }


  // Pending dishes are meaningful static text without JS; enhancement turns them
  // into controls that show location and an explicit publishing status.
  for (const food of pendingFoods) {
    food.setAttribute('role', 'button');
    food.tabIndex = 0;
    food.addEventListener('click', event => {
      event.preventDefault();
      highlightFood(food, true);
      showPendingFeedback(food);
    });
    food.addEventListener('keydown', event => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      food.click();
    });
  }


  for (const food of foods) {
    food.addEventListener('pointerenter', () => highlightFood(food));
    food.addEventListener('pointerleave', () => {
      if (activeFood === food && pinnedFood !== food && !food.contains(document.activeElement)) clearGeo();
    });
    food.addEventListener('focusin', () => highlightFood(food));
    food.addEventListener('focusout', (event) => {
      if (activeFood === food && pinnedFood !== food && !food.contains(event.relatedTarget)) clearGeo();
    });
  }
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && (activeFood || (feedback && !feedback.hidden))) {
      clearGeo();
      hideFeedback();
    }
  });


  return Object.freeze({
    clear: clearGeo,
    render: renderGeo,
    hideFeedback,
  });
  }});
})();

/* Static copy, no server: the city search runs here on a file, and nothing is saved (the sign-up and the audio
   answer «ok» so the visit goes on, but nothing is sent anywhere). */
(() => {
  const real = window.fetch.bind(window);
  const json = (body) => new Response(JSON.stringify(body), { status: 200, headers: { 'Content-Type': 'application/json' } });
  const fold = (s) => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
  let data = null;
  window.fetch = async (input, init = {}) => {
    const url = typeof input === 'string' ? input : input.url;
    if ((init.method || 'GET').toUpperCase() === 'POST') return json({ ok: true });
    if (url.includes('api/ciudades')) {
      const q = fold(new URL(url, location.href).searchParams.get('q') || '');
      if (q.length < 2) return json({ results: [] });
      data ??= await real('api/ciudades.json').then((r) => r.json());
      const starts = [], inside = [];
      for (const [id, name, iso2, lat, lng, search] of data.cities) {
        const at = search.indexOf(q);
        if (at === 0) starts.push({ type: 'city', id, name, sub: data.names[iso2] || iso2, iso2, lat, lng });
        else if (at > 0 && inside.length < 6) inside.push({ type: 'city', id, name, sub: data.names[iso2] || iso2, iso2, lat, lng });
        if (starts.length >= 6) break;
      }
      const countries = data.countries.filter(([, name]) => fold(name).includes(q))
        .sort((a, b) => (fold(a[1]).startsWith(q) ? 0 : 1) - (fold(b[1]).startsWith(q) ? 0 : 1)).slice(0, 2)
        .map(([iso2, name, lat, lng]) => ({ type: 'country', id: null, name, sub: 'País', iso2, lat, lng }));
      return json({ results: [...starts, ...inside].slice(0, 6).concat(countries) });
    }
    return real(input, init);
  };
})();

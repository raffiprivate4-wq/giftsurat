(function () {
  const ENDPOINT = '/api.php';

  window.publishGiftRequest = async function publishGiftRequest(item) {
    const rawSlug = String(item.slug || '').replace(/^#+/, '').trim();
    if (!rawSlug) return null;

    const payload = { ...item, slug: rawSlug };
    try {
      localStorage.setItem('giftsurat_gift_' + rawSlug, JSON.stringify(payload));
    } catch (e) {}

    try {
      const res = await fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      if (!res.ok) return null;
      return await res.json();
    } catch (e) {
      return null;
    }
  };

  async function resolveRequestHash() {
    const hash = decodeURIComponent((location.hash || '').replace(/^#+/, '')).trim().toLowerCase();
    const reserved = ['', 'home', 'template', 'templates', 'history', 'publish'];
    if (!hash || reserved.includes(hash) || /^edit-\d+$/.test(hash)) return;

    let gift = null;
    try {
      const cached = localStorage.getItem('giftsurat_gift_' + hash);
      if (cached) gift = JSON.parse(cached);
    } catch (e) {}

    if (!gift) {
      try {
        const res = await fetch(`${ENDPOINT}?slug=${encodeURIComponent(hash)}`);
        if (res.ok) {
          const data = await res.json();
          gift = data.gift;
        }
      } catch (e) {}
    }

    if (gift && typeof window.launchExperience === 'function') {
      window.launchExperience(gift);
    }
  }

  window.addEventListener('DOMContentLoaded', () => setTimeout(resolveRequestHash, 150));
  window.addEventListener('hashchange', resolveRequestHash);
})();

// Audyt: przejście po wszystkich podstronach z sitemapy, kontrola błędów JS, SEO (title, description, canonical, H1, OG, JSON-LD), obrazów i linków.
// Użycie: BASE=http://localhost:8080 OUT=raport.json node tools/audit-crawl.js   (wymaga pakietu playwright i działającej strony)
const { chromium } = require('playwright');
const fs = require('fs');
const BASE = process.env.BASE || 'http://localhost:8080';
const OUT = process.env.OUT || 'audit-report.json';

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1440, height: 900 } });
  const p = await ctx.newPage();
  await p.route(u => !u.hostname.includes('localhost'), r => r.abort());

  // 1. Sitemapa
  const smIndex = await (await p.request.get(BASE + '/wp-sitemap.xml')).text();
  const subs = [...smIndex.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1]);
  let urls = [];
  const sitemapOk = { index: smIndex.includes('<sitemapindex'), files: {} };
  for (const s of subs) {
    const r = await p.request.get(s.replace(BASE, BASE));
    const x = await r.text();
    const locs = [...x.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1]);
    sitemapOk.files[s.replace(BASE, '')] = { status: r.status(), urls: locs.length };
    urls.push(...locs);
  }
  urls = [...new Set(urls)];

  const results = [];
  const linkSet = new Set();
  for (const url of urls) {
    const errs = [];
    p.removeAllListeners('pageerror'); p.removeAllListeners('console');
    p.on('pageerror', e => errs.push('JS: ' + e.message));
    p.on('console', m => { if (m.type() === 'error' && !/net::ERR_FAILED|Failed to load resource/.test(m.text())) errs.push('console: ' + m.text()); });
    const resp = await p.goto(url, { waitUntil: 'domcontentloaded' });
    await p.waitForTimeout(400);
    const d = await p.evaluate(() => {
      const q = (s) => document.querySelector(s);
      const all = (s) => [...document.querySelectorAll(s)];
      const heads = all('h1,h2,h3,h4,h5,h6').filter(h => h.offsetParent !== null || h.closest('.screen-reader-text') === null).map(h => +h.tagName[1]);
      let skip = [];
      for (let i = 1; i < heads.length; i++) if (heads[i] > heads[i - 1] + 1) skip.push('h' + heads[i - 1] + '→h' + heads[i]);
      const ld = all('script[type="application/ld+json"]').map(s => { try { const j = JSON.parse(s.textContent); return { ok: true, types: (j['@graph'] || [j]).map(n => [].concat(n['@type']).join('/')) }; } catch (e) { return { ok: false, err: e.message }; } });
      const imgs = all('img');
      return {
        lang: document.documentElement.lang,
        title: document.title,
        desc: q('meta[name="description"]')?.content || '',
        canonical: all('link[rel="canonical"]').map(l => l.href),
        robots: q('meta[name="robots"]')?.content || '',
        og: { title: q('meta[property="og:title"]')?.content || '', image: q('meta[property="og:image"]')?.content || '', url: q('meta[property="og:url"]')?.content || '', type: q('meta[property="og:type"]')?.content || '' },
        h1: all('h1').map(h => h.textContent.trim().replace(/\s+/g, ' ').slice(0, 60)),
        headingSkips: [...new Set(skip)],
        ld,
        imgNoAlt: imgs.filter(i => !i.hasAttribute('alt')).map(i => i.src.split('/').pop()).slice(0, 5),
        imgNoSize: imgs.filter(i => !i.getAttribute('width') || !i.getAttribute('height')).map(i => (i.className || '') + ' ' + i.src.split('/').pop()).slice(0, 5),
        imgCount: imgs.length,
        emptyLinks: all('a').filter(a => !a.textContent.trim() && !a.getAttribute('aria-label') && !a.querySelector('img[alt]:not([alt=""]), [aria-label]') && !a.getAttribute('aria-hidden') && a.getAttribute('tabindex') !== '-1').map(a => a.getAttribute('href')).slice(0, 5),
        links: all('a[href]').map(a => a.href).filter(h => h.startsWith(location.origin)),
        dupIds: (() => { const c = {}; all('[id]').forEach(e => c[e.id] = (c[e.id] || 0) + 1); return Object.keys(c).filter(k => c[k] > 1); })(),
        textLen: document.body.innerText.length,
      };
    });
    d.links.forEach(l => linkSet.add(l.split('#')[0]));
    delete d.links;
    results.push({ url: url.replace(BASE, ''), status: resp.status(), errs, ...d });
  }

  // 2. Wszystkie wewnętrzne linki: status HTTP
  const broken = [];
  for (const l of linkSet) {
    if (/wp-admin|wp-login|\/feed|xmlrpc|\?replytocom/.test(l)) continue;
    const r = await p.request.get(l, { maxRedirects: 5 });
    if (r.status() >= 400) broken.push({ url: l.replace(BASE, ''), status: r.status() });
  }

  // 3. robots.txt, 404, feed
  const robots = await (await p.request.get(BASE + '/robots.txt')).text();
  const r404 = await p.goto(BASE + '/nie-ma-takiej-strony/');
  const r404d = await p.evaluate(() => ({ robots: document.querySelector('meta[name="robots"]')?.content, h1: document.querySelector('h1')?.textContent.trim() }));

  fs.writeFileSync(OUT, JSON.stringify({ sitemapOk, pages: results, linksChecked: linkSet.size, broken, robots, page404: { status: r404.status(), ...r404d } }, null, 1));
  console.log('stron:', results.length, 'linków:', linkSet.size, 'zepsutych:', broken.length);
  await b.close();
})();

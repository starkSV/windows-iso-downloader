'use strict';
(() => {
  const API = 'api.php';
  const $ = (id) => document.getElementById(id);

  // ---------- i18n ----------
  const T = {
    vi: {
      tagline: 'Tải ISO Windows trực tiếp từ Microsoft',
      heroTitle: 'Tải ISO Windows chính thức, trực tiếp từ Microsoft',
      heroText: 'Chọn phiên bản và ngôn ngữ — ứng dụng lấy link tải ký sẵn từ máy chủ Microsoft. File được tải thẳng từ CDN của Microsoft, không đi qua máy chủ này.',
      tabWin: 'Windows 11 / 10 / 8.1', tabEval: 'Server & Enterprise (dùng thử)', logout: 'Đăng xuất', oldChip: 'Phiên bản cũ', searchPh: 'Tìm (vd: 1607, Education, XP…)', oldCount: 'mục',
      oldNote: 'Các bản Windows cũ (8.1, 10 từ 1507, 11 từ 21H2) vẫn lấy link trực tiếp từ Microsoft nếu Microsoft còn lưu. Windows 7 / Vista / XP không còn trên máy chủ Microsoft — chỉ có liên kết sang kho lưu trữ bên thứ ba.',
      extTitle: 'Bản lưu trữ — không phải của Microsoft', openExternal: 'Mở kho lưu trữ (os.click) ↗',
      extText: 'Microsoft đã gỡ bản này khỏi máy chủ tải xuống. Liên kết bên dưới dẫn tới trang của bên thứ ba (os.click), MSDL không kiểm soát và không xác minh nội dung. Hãy đối chiếu mã SHA-1/SHA-256 của file với hash gốc của Microsoft trước khi dùng; các hệ điều hành này đã hết hỗ trợ và không còn được vá lỗi bảo mật.',
      showChina: 'Hiện bản China', all: 'Tất cả',
      chooseLang: 'Ngôn ngữ', pickLang: '— Chọn ngôn ngữ —', getLinks: 'Lấy link tải',
      loadingLang: 'Đang tải danh sách ngôn ngữ…', loadingLinks: 'Đang lấy link từ Microsoft…',
      download: 'Tải xuống', copy: 'Sao chép link', copied: 'Đã sao chép', refresh: 'Làm mới link',
      expiresIn: 'Link hết hạn sau', expired: 'Link đã hết hạn — hãy lấy link mới.', exp24: 'Link có hiệu lực khoảng 24 giờ.',
      cached: 'Link lấy từ bộ nhớ đệm.', stale: 'Microsoft đang tạm chặn — hiển thị link đã lưu (có thể sắp/đã hết hạn).',
      lockdown: 'Microsoft (Sentinel) đang chặn máy chủ này; chỉ dùng được link đã lưu.',
      cmdTitle: 'Tải bằng dòng lệnh', err: 'Lỗi', network: 'Không kết nối được tới máy chủ.',
      evalNote: 'Bản dùng thử (evaluation) 90–180 ngày từ Microsoft Evaluation Center. Chọn sản phẩm để lấy danh sách ISO theo ngôn ngữ.',
      noLinks: 'Không có link nào.', hours: 'giờ', min: 'phút', loading: 'Đang tải…',
      disclaimer: 'Dự án mã nguồn mở, không liên kết với Microsoft. “Windows” là nhãn hiệu của Microsoft. Bạn cần giấy phép hợp lệ để kích hoạt Windows. Link do Microsoft cấp và tự hết hạn.',
      archs: 'Kiến trúc',
    },
    en: {
      tagline: 'Download Windows ISOs straight from Microsoft',
      heroTitle: 'Official Windows ISOs, straight from Microsoft',
      heroText: 'Pick a version and language — the app fetches the signed download link from Microsoft. The file is downloaded directly from Microsoft’s CDN, never through this server.',
      tabWin: 'Windows 11 / 10 / 8.1', tabEval: 'Server & Enterprise (evaluation)', logout: 'Sign out', oldChip: 'Older versions', searchPh: 'Search (e.g. 1607, Education, XP…)', oldCount: 'items',
      oldNote: 'Older Windows builds (8.1, 10 from 1507, 11 from 21H2) still fetch direct links from Microsoft while Microsoft hosts them. Windows 7 / Vista / XP are no longer on Microsoft’s servers — only links to a third-party archive are offered.',
      extTitle: 'Archived — not from Microsoft', openExternal: 'Open archive (os.click) ↗',
      extText: 'Microsoft removed this release from its download servers. The link below goes to a third-party site (os.click) that MSDL does not control or verify. Compare the file’s SHA-1/SHA-256 with Microsoft’s original hash before using it; these operating systems are out of support and receive no security fixes.',
      showChina: 'Show China editions', all: 'All',
      chooseLang: 'Language', pickLang: '— Select language —', getLinks: 'Get download links',
      loadingLang: 'Loading languages…', loadingLinks: 'Fetching links from Microsoft…',
      download: 'Download', copy: 'Copy link', copied: 'Copied', refresh: 'Refresh link',
      expiresIn: 'Link expires in', expired: 'Link has expired — fetch a new one.', exp24: 'Links are valid for about 24 hours.',
      cached: 'Link served from cache.', stale: 'Microsoft is throttling — showing a saved link (may be near/past expiry).',
      lockdown: 'Microsoft (Sentinel) is blocking this server; only saved links are available.',
      cmdTitle: 'Download from the command line', err: 'Error', network: 'Could not reach the server.',
      evalNote: 'Evaluation builds (90–180 days) from Microsoft Evaluation Center. Pick a product to list its ISOs by language.',
      noLinks: 'No links found.', hours: 'h', min: 'min', loading: 'Loading…',
      disclaimer: 'Open-source project, not affiliated with Microsoft. “Windows” is a trademark of Microsoft. A valid licence is required to activate Windows. Links are issued by Microsoft and expire on their own.',
      archs: 'Architecture',
    },
  };
  const saved = localStorage.getItem('msdl.lang');
  let lang = saved === 'vi' || saved === 'en' ? saved : ((navigator.language || '').toLowerCase().startsWith('vi') ? 'vi' : 'en');
  const t = (k) => T[lang][k] ?? k;

  function applyI18n() {
    document.documentElement.lang = lang;
    document.querySelectorAll('[data-i18n]').forEach((el) => { el.textContent = t(el.dataset.i18n); });
    document.querySelectorAll('[data-i18n-ph]').forEach((el) => { el.placeholder = t(el.dataset.i18nPh); });
    $('langVi').setAttribute('aria-pressed', String(lang === 'vi')); $('langEn').setAttribute('aria-pressed', String(lang === 'en'));
    document.querySelectorAll('[data-i18n-title]').forEach((el) => { el.title = t(el.dataset.i18nTitle); });
  }

  // ---------- helpers ----------
  const el = (tag, props = {}, ...kids) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(props)) {
      if (k === 'class') n.className = v; else if (k === 'text') n.textContent = v;
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v); else n.setAttribute(k, v);
    }
    kids.flat().forEach((c) => n.append(c));
    return n;
  };
  const clear = (n) => { while (n.firstChild) n.removeChild(n.firstChild); };

  async function api(params) {
    let res;
    try { res = await fetch(`${API}?${new URLSearchParams(params)}`, { headers: { Accept: 'application/json' } }); }
    catch { throw Object.assign(new Error(t('network')), { status: 0 }); }
    let data = {};
    try { data = await res.json(); } catch { /* không phải JSON */ }
    if (res.status === 401) { location.replace('login.php'); throw Object.assign(new Error(data.error || 'Unauthorized'), { status: 401 }); }
    if (!res.ok) throw Object.assign(new Error(data.error || `HTTP ${res.status}`), { status: res.status, data });
    return data;
  }

  // Chỉ cho phép https tới domain Microsoft trước khi gắn vào href.
  function safeUrl(u) {
    try {
      const x = new URL(u);
      return x.protocol === 'https:' && /(^|\.)(microsoft\.com|azureedge\.net|windowsupdate\.com)$/.test(x.hostname) ? x.href : null;
    } catch { return null; }
  }

  function toast(msg) {
    const n = $('toast'); n.textContent = msg; n.classList.add('show');
    clearTimeout(toast.t); toast.t = setTimeout(() => n.classList.remove('show'), 1600);
  }
  async function copy(text) {
    try { await navigator.clipboard.writeText(text); }
    catch {
      const ta = el('textarea', { readonly: '' }); ta.value = text; document.body.append(ta); ta.select();
      try { document.execCommand('copy'); } finally { ta.remove(); }
    }
    toast(t('copied'));
  }
  const sq = (s) => `'${String(s).replace(/'/g, `'\\''`)}'`;
  const cliCmd = (tool, url, file) => ({
    wget: `wget -O ${sq(file)} ${sq(url)}`,
    curl: `curl -L -o ${sq(file)} ${sq(url)}`,
    aria2: `aria2c -x 8 -s 8 -o ${sq(file)} ${sq(url)}`,
  })[tool];

  function fmtLeft(ms) {
    const m = Math.max(0, Math.floor(ms / 60000)), h = Math.floor(m / 60);
    return h > 0 ? `${h} ${t('hours')} ${m % 60} ${t('min')}` : `${m} ${t('min')}`;
  }

  // ---------- link block (dùng chung cho Windows & Eval) ----------
  let timer = null;
  function renderLinks(host, res, opts = {}) {
    clear(host);
    const links = (res.links || []).filter((l) => safeUrl(l.url));
    if (!links.length) { host.append(el('p', { class: 'muted', text: t('noLinks') })); return; }

    for (const l of links) {
      const href = safeUrl(l.url);
      host.append(el('div', { class: 'dl' },
        el('div', {},
          el('div', { class: 'meta' }, el('strong', { text: l.arch }), l.lang ? el('span', { class: 'arch', text: l.lang }) : ''),
          el('div', { class: 'file', text: l.file })),
        el('div', { class: 'acts' },
          el('a', { class: 'btn', href, rel: 'noopener noreferrer', text: `⬇ ${t('download')}` }),
          el('button', { class: 'small', type: 'button', text: t('copy'), onclick: () => copy(href) }))));
    }

    if (opts.expiry !== undefined) {
      const box = el('div', { class: 'expiry' });
      host.append(box);
      const exp = res.expires ? Date.parse(res.expires) : null;
      const tick = () => {
        clear(box);
        if (!exp) { box.append(el('span', { class: 'muted', text: t('exp24') })); return; }
        const left = exp - Date.now();
        if (left <= 0) { box.append(el('span', { class: 'msg err', text: t('expired') })); }
        else box.append(el('span', { text: `⏱ ${t('expiresIn')} ${fmtLeft(left)}` }));
        if (opts.onRefresh && left < 6 * 3600e3) {
          box.append(' ', el('button', { class: 'small', type: 'button', text: `↻ ${t('refresh')}`, onclick: opts.onRefresh }));
        }
      };
      tick(); clearInterval(timer); timer = setInterval(tick, 30000);
    }

    // Tab lệnh CLI (nhớ lựa chọn)
    const tools = ['wget', 'curl', 'aria2'];
    let cur = localStorage.getItem('msdl.cli'); if (!tools.includes(cur)) cur = 'wget';
    const pre = el('pre', { class: 'code' });
    const tabs = el('div', { class: 'ctabs', role: 'tablist' });
    const paint = () => {
      pre.textContent = links.map((l) => cliCmd(cur, safeUrl(l.url), l.file)).join('\n');
      [...tabs.children].forEach((b) => b.setAttribute('aria-selected', String(b.dataset.tool === cur)));
    };
    tools.forEach((tool) => tabs.append(el('button', { type: 'button', role: 'tab', 'data-tool': tool, text: tool, onclick: () => { cur = tool; localStorage.setItem('msdl.cli', tool); paint(); } })));
    host.append(el('div', { class: 'cli' }, el('div', { class: 'muted', text: t('cmdTitle') }), tabs, pre, el('div', { class: 'ctabs' }, el('button', { class: 'small', type: 'button', text: t('copy'), onclick: () => copy(pre.textContent) }))));
    paint();
  }

  // ---------- state ----------
  let catalog = { consumer: [], archived: [], eval: [] };
  let query = '';
  let family = 'all', showChina = false, selected = null, evalLinksAll = [];

  const familyOf = (p) => (/Windows 11/.test(p.name) ? '11' : /Windows 10/.test(p.name) ? '10' : '8');
  const isExternalOk = (u) => { try { const x = new URL(u); return x.protocol === 'https:' && x.hostname === 'os.click'; } catch { return false; } };

  function renderFamilyChips() {
    const box = $('familyChips'); clear(box);
    [['all', t('all')], ['11', 'Windows 11'], ['10', 'Windows 10'], ['8', 'Windows 8.1'], ['old', t('oldChip')]].forEach(([k, label]) => {
      box.append(el('button', { class: 'chip', type: 'button', 'aria-pressed': String(family === k), text: label, onclick: () => { family = k; renderProducts(); renderFamilyChips(); } }));
    });
  }

  function renderProducts() {
    const grid = $('productGrid'); clear(grid);
    const old = family === 'old';
    $('oldTools').hidden = !old; $('oldNote').hidden = !old;
    const q = query.trim().toLowerCase();
    let list = catalog.consumer.filter((p) => (old ? !!p.legacy : !p.legacy && (family === 'all' || familyOf(p) === family))
      && (showChina || !/China/.test(p.name)) && (!old || !q || `${p.name} ${p.id}`.toLowerCase().includes(q)));
    // x64 trước ARM64, mới nhất trước
    const arm = (p) => ((p.archs || []).includes('ARM64') ? 1 : 0);
    list.sort((a, b) => arm(a) - arm(b) || Number(b.id) - Number(a.id));
    const ext = old ? (catalog.archived || []).filter((p) => isExternalOk(p.url) && (!q || p.name.toLowerCase().includes(q))) : [];
    if (old) $('oldCount').textContent = `${list.length + ext.length} ${t('oldCount')}`;
    for (const p of list) {
      grid.append(el('button', {
        class: 'card pcard', type: 'button', 'aria-pressed': String(selected === p.id), onclick: () => selectProduct(p),
      }, el('span', { class: 'pname', text: p.name }),
      el('span', { class: 'meta' }, el('span', { class: `badge ${p.badge}`, text: p.badge }), ...(p.archs || []).map((a) => el('span', { class: 'arch', text: a })), el('span', { class: 'arch', text: `ID ${p.id}` }))));
    }
    for (const p of ext) {
      grid.append(el('button', { class: 'card pcard ext', type: 'button', onclick: () => selectArchived(p) },
        el('span', { class: 'pname', text: p.name }),
        el('span', { class: 'meta' }, el('span', { class: 'badge ARCHIVE', text: 'ARCHIVE' }), el('span', { class: 'arch', text: 'os.click' }))));
    }
  }

  function selectArchived(p) {
    selected = null;
    const picker = $('picker'); picker.hidden = false;
    $('pickerTitle').textContent = `${p.name} — ${t('extTitle')}`;
    $('langRow').hidden = true; clear($('result')); clearInterval(timer); setMsg($('pickerMsg'), '');
    $('archText').textContent = t('extText');
    $('archLink').href = p.url; $('archBox').hidden = false;
    picker.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function setMsg(node, text, cls = '') { node.className = `msg ${cls}`; node.textContent = text; }

  async function selectProduct(p) {
    selected = p.id; renderProducts();
    $('archBox').hidden = true; $('langRow').hidden = false;
    const picker = $('picker'); picker.hidden = false;
    $('pickerTitle').textContent = p.name;
    const sel = $('langSel'), btn = $('getBtn'), msg = $('pickerMsg');
    sel.disabled = true; btn.disabled = true; clear($('result')); clearInterval(timer);
    clear(sel); sel.append(el('option', { value: '', text: t('pickLang') }));
    setMsg(msg, t('loadingLang'));
    picker.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    try {
      const r = await api({ action: 'skuinfo', product_id: p.id });
      if (selected !== p.id) return;
      r.languages.forEach((l) => sel.append(el('option', { value: l.id, text: l.name })));
      const en = r.languages.find((l) => /English \(United States\)|^English$/.test(l.name));
      if (en) sel.value = en.id;
      sel.disabled = false; btn.disabled = !sel.value; setMsg(msg, '');
    } catch (e) { setMsg(msg, `${t('err')}: ${e.message}`, 'err'); }
  }

  async function fetchLinks(force = false) {
    const p = catalog.consumer.find((x) => x.id === selected), sku = $('langSel').value;
    if (!p || !sku) return;
    const msg = $('pickerMsg'), btn = $('getBtn');
    btn.disabled = true; clear($('result'));
    msg.className = 'msg'; msg.textContent = ''; msg.append(el('span', { class: 'spin' }), t('loadingLinks'));
    try {
      const r = await api(force ? { action: 'links', product_id: p.id, sku_id: sku, force: '1' } : { action: 'links', product_id: p.id, sku_id: sku });
      let note = '', cls = 'ok';
      if (r.lockdown) { note = t('lockdown'); cls = 'warn'; }
      else if (r.cache === 'stale') { note = t('stale'); cls = 'warn'; }
      else if (r.cache === 'cached') { note = t('cached'); cls = ''; }
      setMsg(msg, note, cls);
      renderLinks($('result'), r, { expiry: true, onRefresh: () => fetchLinks(true) });
    } catch (e) { setMsg(msg, `${t('err')}: ${e.message}`, 'err'); }
    finally { btn.disabled = !$('langSel').value; }
  }

  // ---------- Eval ----------
  function renderEval() {
    const grid = $('evalGrid'); clear(grid);
    catalog.eval.forEach((p) => grid.append(el('button', { class: 'card pcard', type: 'button', onclick: () => openEval(p), text: p.name })));
  }
  async function openEval(p) {
    const box = $('evalOut'); box.hidden = false; $('evalTitle').textContent = p.name;
    clear($('evalResult')); setMsg($('evalMsg'), t('loading'));
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    try {
      const r = await api({ action: 'evallinks', product: p.slug });
      evalLinksAll = r.links;
      const sel = $('evalLang'); clear(sel);
      [...new Set(r.links.map((l) => l.lang || '—'))].forEach((c) => sel.append(el('option', { value: c, text: c })));
      if ([...sel.options].some((o) => o.value === 'en-us')) sel.value = 'en-us';
      setMsg($('evalMsg'), r.cache === 'stale' ? t('stale') : '', r.cache === 'stale' ? 'warn' : '');
      paintEval();
    } catch (e) { setMsg($('evalMsg'), `${t('err')}: ${e.message}`, 'err'); }
  }
  function paintEval() {
    const c = $('evalLang').value;
    renderLinks($('evalResult'), { links: evalLinksAll.filter((l) => (l.lang || '—') === c) });
  }

  // ---------- wiring ----------
  function showTab(win) {
    $('tab-win').setAttribute('aria-selected', String(win)); $('tab-eval').setAttribute('aria-selected', String(!win));
    $('panel-win').hidden = !win; $('panel-eval').hidden = win;
  }

  async function init() {
    applyI18n(); renderFamilyChips();
    document.querySelectorAll('.seg button').forEach((btn) => {
      btn.onclick = () => { lang = btn.dataset.lang; localStorage.setItem('msdl.lang', lang); applyI18n(); renderFamilyChips(); renderProducts(); };
    });
    $('tab-win').onclick = () => showTab(true);
    $('tab-eval').onclick = () => showTab(false);
    $('oldSearch').oninput = (e) => { query = e.target.value; renderProducts(); };
    $('showChina').onchange = (e) => { showChina = e.target.checked; renderProducts(); };
    $('langSel').onchange = () => { $('getBtn').disabled = !$('langSel').value; };
    $('getBtn').onclick = () => fetchLinks(false);
    $('evalLang').onchange = paintEval;
    try {
      const me = await api({ action: 'me' });
      $('whoName').textContent = me.username; $('whoAvatar').textContent = me.username.slice(0, 1); $('whoBox').title = me.username; $('whoBox').hidden = false; $('logoutCsrf').value = me.csrf;
      catalog = await api({ action: 'catalog' });
    }
    catch (e) { $('productGrid').append(el('p', { class: 'msg err', text: `${t('err')}: ${e.message}` })); return; }
    renderProducts(); renderEval();
  }
  init();
})();

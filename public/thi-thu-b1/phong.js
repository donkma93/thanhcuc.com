/* Phòng thi thử B1: phần chạy trong trình duyệt. Không dùng thư viện ngoài. */
(() => {
  'use strict';

  /* ===== Công cụ chung ===== */
  const $ = (s, g = document) => g.querySelector(s);
  const $$ = (s, g = document) => [...g.querySelectorAll(s)];

  /** h('button.btn', {onclick}, 'chữ', nút con…). Thuộc tính null/undefined/false thì bỏ qua. */
  function h(ten, tt, ...con) {
    const [tag, ...lop] = ten.split('.');
    const el = document.createElement(tag || 'div');
    if (lop.length) el.className = lop.join(' ');
    for (const [k, v] of Object.entries(tt || {})) {
      if (v == null || v === false) continue;
      if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (k === 'value') el.value = v;
      else el.setAttribute(k, v === true ? '' : v);
    }
    el.append(...con.flat(9).filter((c) => c != null && c !== false).map((c) => (c instanceof Node ? c : String(c))));
    return el;
  }
  const ICON = {
    check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    lock: '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    vol: '<path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16 9a4 4 0 0 1 0 6M18.5 6.5a8 8 0 0 1 0 11"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    back: '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    grid: '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
    alert: '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17h.01"/>',
    play: '<path d="M8 5v14l11-7z" fill="currentColor"/>',
  };
  function icon(ten, co = 20, mau = 'currentColor') {
    const s = h('span', { style: 'display:inline-flex' });
    s.innerHTML = `<svg width="${co}" height="${co}" viewBox="0 0 24 24" fill="none" stroke="${mau}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICON[ten]}</svg>`;
    return s.firstChild;
  }
  const logo = () => h('span.logo.toi', null, h('span.logo-o.head', null, (window.B1 && B1.cap) || 'B1', h('i')));
  const laViet = (p) => p.kind.startsWith('letter'); // B1 "letter", B2 "letter_b2"
  const CHON_VIET = '0'; // B2: đề Viết đã chọn (A/B), lưu cùng bài làm như "câu 0"
  const soTu = (s) => (s.trim() ? s.trim().split(/\s+/).length : 0);
  const hai = (n) => String(n).padStart(2, '0');
  const trang = (v) => { try { return v(); } catch { return null; } };

  /** POST JSON. Mã phiên cũ (419) thì lấy mã mới rồi gửi lại một lần, để bài đang làm không bị mất. */
  async function gui(url, duLieu, them = {}) {
    const the = $('meta[name="csrf-token"]');
    const goi = () => fetch(url, {
      method: 'POST', credentials: 'same-origin', body: JSON.stringify(duLieu),
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': the.content }, ...them,
    });
    let r = await goi();
    if (r.status === 419) {
      the.content = (await (await fetch(B1.maPhien, { credentials: 'same-origin', headers: { Accept: 'application/json' } })).json()).ma;
      r = await goi();
    }
    const j = await r.json().catch(() => ({}));
    if (r.status === 401) throw Object.assign(new Error(j.error || 'Cần đăng nhập lại.'), { dangNhap: true });
    if (!r.ok) throw Object.assign(new Error(j.error || 'Máy chủ báo lỗi ' + r.status + '.'), { ma: r.status });
    return j;
  }

  window.B1 = Object.assign(window.B1 || {}, { h, gui, icon }); // khu Phòng học & thi dùng lại

  /* ===== Tô câu chứa đáp án ===== */
  const chuan = (c) => (/\s/.test(c) ? ' ' : /[„“”"«»]/.test(c) ? '"' : /[‚‘’']/.test(c) ? "'" : /[–—]/.test(c) ? '-' : c.toLowerCase());
  function timCum(text, cum) {
    let nt = '';
    const map = [];
    for (let i = 0; i < text.length; i++) {
      const c = chuan(text[i]);
      if (c === '"' || (c === ' ' && nt.endsWith(' '))) continue;
      nt += c;
      map.push(i);
    }
    let np = '';
    for (const ch of cum.trim()) { const c = chuan(ch); if (c !== '"' && !(c === ' ' && np.endsWith(' '))) np += c; }
    const at = np ? nt.indexOf(np) : -1;
    return at < 0 ? null : { s: map[at], e: map[at + np.length - 1] + 1 };
  }
  function to(text, cum) {
    if (!cum || !cum.length) return [text];
    const vung = cum.map((p) => { const r = timCum(text, p.text); return r && { ...r, n: p.n }; }).filter(Boolean).sort((a, b) => a.s - b.s);
    const out = [];
    let pos = 0;
    for (const r of vung) {
      if (r.s < pos) continue;
      if (r.s > pos) out.push(text.slice(pos, r.s));
      out.push(h('mark.hl', { 'data-n': r.n }, h('sup.hl-n', null, r.n), text.slice(r.s, r.e)));
      pos = r.e;
    }
    out.push(text.slice(pos));
    return out;
  }
  const doan = (text, cum) => text.split('\n').map((l) => (l.trim() ? h('p', { style: 'margin-bottom:10px' }, to(l, cum)) : h('div', { style: 'height:6px' })));

  /* ===== Các dạng câu hỏi =====
     phan(part, st) dựng một phần. st = { answers, chon(n, v), marks, phrases, writing, viet(s), note }.
     Trả về { el, dongBo } ; dongBo() chỉ cập nhật ô đã chọn, không dựng lại bài đọc (giữ chỗ đã bôi vàng). */
  function phan(part, st) {
    const cap = [];
    const dongBo = () => cap.forEach((f) => f());
    const co = (n) => st.answers[n] || '';
    const dung = () => new Set(part.items.map((it) => co(it.n)).filter(Boolean));
    const qn = (n) => {
      const m = st.marks && st.marks[n];
      const el = h('span.qn.num', { title: m === true ? 'Đúng' : m === false ? 'Sai' : null }, n);
      cap.push(() => { el.className = 'qn num' + (m === true ? ' ok' : m === false ? ' bad' : co(n) ? ' done' : ''); });
      return el;
    };
    const nut = (n, v, lop, tt, ...con) => {
      const el = h('button.' + lop, { type: 'button', ...tt, onclick: () => st.chon(n, tt && tt['data-bo'] && co(n) === v ? '' : v) }, con);
      cap.push(() => el.setAttribute('aria-pressed', co(n) === v));
      return el;
    };
    const chonO = (n, nhan, goi) => {
      const el = h('select.optsel', { 'aria-label': nhan, onchange: () => st.chon(n, el.value) },
        h('option', { value: '' }, goi), part.options.map((o) => h('option', { value: o.key }, `${o.key} — ${o.text}`)));
      cap.push(() => { el.value = co(n); el.className = 'optsel' + (co(n) ? ' done' : ''); });
      return el;
    };
    const hai2 = (trai, phai) => h('div.panes', null, trai, phai);

    const dang = {
      headings() {
        const hang = part.options.map((o) => {
          const chu = h('span.serif', { style: 'font-size:16px' }, o.text);
          const el = h('div.qrow', { style: 'padding:10px 12px' }, h('span.adkey', { style: 'width:26px;height:26px;font-size:13px' }, o.key), chu);
          cap.push(() => { const u = dung().has(o.key); el.style.opacity = u ? .45 : 1; chu.style.textDecoration = u ? 'line-through' : 'none'; });
          return el;
        });
        return hai2(
          h('div.pane-text', { style: 'display:grid;gap:14px' }, part.items.map((it) => h('article.paper', { style: 'padding:18px 22px' },
            h('div', { style: 'display:flex;align-items:center;gap:10px;margin-bottom:8px;font-family:var(--f-ui)' }, qn(it.n), chonO(it.n, `Tiêu đề cho văn bản ${it.n}`, 'Chọn tiêu đề…')),
            h('p', null, to(it.text || '', st.phrases && st.phrases.filter((x) => x.n === it.n))),
            it.source && h('p.muted', { style: 'font-size:13px;margin-top:6px;font-style:italic' }, `(${it.source})`)))),
          h('aside.pane-q.card', { style: 'padding:8px' }, h('h3', { style: 'font-size:15px;padding:10px 12px' }, 'Überschriften a–j'), hang));
      },
      mc_text() {
        return hai2(
          h('div.pane-text', { style: 'display:grid;gap:14px' }, part.passages.map((ps) => h('article.paper', { style: 'padding:20px 24px' },
            h('h3', { style: 'font-size:21px;font-family:var(--f-serif)' }, ps.title),
            ps.byline && h('p.muted', { style: 'font-size:14px;font-style:italic;margin-bottom:10px' }, ps.byline),
            doan(ps.text, st.phrases),
            ps.source && h('p.muted', { style: 'font-size:13px' }, `(${ps.source})`)))),
          h('aside.pane-q.card', null, part.items.map((it) => h('div.qrow', { style: 'flex-direction:column;align-items:stretch' },
            h('div', { style: 'display:flex;gap:10px;align-items:center' }, qn(it.n), h('span.serif', { style: 'font-size:16px;font-weight:600' }, it.stem)),
            h('div', { style: 'display:grid;gap:6px' }, Object.entries(it.options).map(([k, v]) => nut(it.n, k, 'opt.wide', null, h('b', null, k), h('span', null, v))))))));
      },
      ads() {
        return hai2(
          h('div.pane-text', { style: 'display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(min(260px,100%),1fr))' }, part.options.map((o) => {
            const el = h('article.ad', null, h('div', { style: 'display:flex;gap:10px;align-items:flex-start' }, h('span.adkey', null, o.key),
              h('div', { style: 'min-width:0' }, o.title && h('h4', null, o.title), h('p', null, to(o.text, st.phrases)))));
            cap.push(() => { el.style.opacity = dung().has(o.key) ? .6 : 1; });
            return el;
          })),
          h('aside.pane-q.card', null, part.items.map((it) => h('div.qrow', { style: 'flex-direction:column;align-items:stretch;gap:8px' },
            h('div', { style: 'display:flex;gap:10px' }, qn(it.n), h('span.serif', { style: 'font-size:16px' }, it.text)),
            h('div.opts', { role: 'group', 'aria-label': `Đáp án câu ${it.n}` }, [...part.options.map((o) => o.key), 'x'].map((k) =>
              nut(it.n, k, 'opt', { 'data-bo': '1', style: 'min-width:40px;padding:0;justify-content:center' }, k)))))));
      },
      gap() {
        const bank = part.kind === 'gap_bank';
        const tu = (n) => {
          const a = co(n);
          if (!a) return '';
          if (bank) return (part.options.find((o) => o.key === a) || {}).text || a;
          return ((part.items.find((i) => i.n === n) || {}).options || {})[a] || a;
        };
        let dangO = null;
        const hang = {};
        const mo = (n) => { dangO = n; dongBo(); };
        const khe = part.text.split(/(\[\[\d+\]\])/).map((s) => {
          const m = s.match(/^\[\[(\d+)\]\]$/);
          if (!m) return s;
          const n = Number(m[1]), chu = h('span');
          const el = h('button.gap', { type: 'button', onclick: () => { mo(n); hang[n] && hang[n].scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } }, h('span.gn.num', null, n), chu);
          cap.push(() => {
            el.className = 'gap' + (co(n) ? ' filled' : '') + (dangO === n ? ' active' : '');
            chu.textContent = tu(n) || ' ';
            el.setAttribute('aria-label', `Chỗ trống ${n}${co(n) ? ': ' + tu(n) : ''}`);
          });
          return el;
        });
        return hai2(
          h('div.pane-text', { style: 'display:grid;gap:14px' },
            part.context && h('div.ad', null, h('p.serif', { style: 'font-size:15px' }, part.context)),
            h('article.paper', { style: 'padding:22px 26px;line-height:2.1;white-space:pre-wrap' }, khe)),
          h('aside.pane-q.card', null,
            bank && h('div', { style: 'padding:14px 16px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;gap:6px' }, part.options.map((o) => {
              const el = h('span.chip.gray', null, h('b', null, o.key), ' ' + o.text);
              cap.push(() => { const u = dung().has(o.key); el.style.opacity = u ? .4 : 1; el.style.textDecoration = u ? 'line-through' : 'none'; });
              return el;
            })),
            part.items.map((it) => {
              const el = hang[it.n] = h('div.qrow', { style: 'align-items:center', onfocusin: () => { if (dangO !== it.n) mo(it.n); } }, qn(it.n),
                bank ? chonO(it.n, `Từ cho chỗ trống ${it.n}`, 'Chọn từ…')
                  : h('div.opts', { role: 'group', 'aria-label': `Đáp án chỗ trống ${it.n}` }, Object.entries(it.options).map(([k, v]) =>
                    nut(it.n, k, 'opt', null, h('b', null, k), h('span.serif', { style: 'font-weight:500;font-size:16px' }, v)))));
              cap.push(() => { el.style.background = dangO === it.n ? 'var(--amber-soft)' : ''; });
              return el;
            })));
      },
      true_false() {
        return h('div.panes', null, h('aside.card', { style: 'flex:1 1 100%;max-width:900px' }, part.items.map((it) => h('div.qrow', { style: 'align-items:center' }, qn(it.n),
          h('span.serif', { style: 'flex:1;font-size:16px' }, it.text),
          h('div.tf', { role: 'group', 'aria-label': `Câu ${it.n} đúng hay sai` }, nut(it.n, '+', 'opt', { 'aria-label': 'richtig' }, '+'), nut(it.n, '-', 'opt', { 'aria-label': 'falsch' }, '–'))))));
      },
      letter() {
        const dem = h('span.num', { style: 'font-weight:600' }), mau = h('i'), thanh = h('div.thanh-tu', { 'aria-hidden': 'true' }, mau, h('b', { style: 'left:' + (100 / 180 * 100) + '%' }), h('b', { style: 'left:' + (150 / 180 * 100) + '%' }));
        const o = h('textarea.letter', { id: 'letter', spellcheck: 'false', lang: 'de', placeholder: `Ort, Datum\n\n${loiChao(part.letter || '', part.intro || '')}\n\n…`,
          oninput: () => { st.viet(o.value); ve(); } });
        const ve = () => {
          const n = soTu(o.value), mauSac = n < 70 ? 'var(--muted)' : n < 100 ? 'var(--orange, #F57F25)' : n <= 160 ? 'var(--green)' : 'var(--orange, #F57F25)';
          dem.textContent = n + ' từ' + (n < 100 ? ` · còn ${100 - n} từ nữa là đủ` : n <= 160 ? ' · độ dài vừa đẹp' : ' · hơi dài, nên gọn lại');
          dem.style.color = mauSac;
          mau.style.width = Math.min(100, n / 180 * 100) + '%';
          mau.style.background = mauSac;
        };
        o.value = st.writing || '';
        ve();
        return hai2(
          h('div.pane-text', { style: 'display:grid;gap:14px' },
            h('p.serif', { style: 'font-style:italic;font-size:16px' }, part.intro),
            h('article.paper', { style: 'padding:22px 26px' }, doan(part.letter)),
            h('div.card', { style: 'padding:18px' }, h('b', null, 'Viết về 4 ý sau:'), h('ul', { style: 'margin:8px 0 0;padding-left:20px;font-family:var(--f-serif);font-size:16px' }, part.points.map((x) => h('li', null, x))))),
          h('div.pane-q', { style: 'flex-basis:560px' },
            h('label', { for: 'letter', style: 'font-weight:600;display:block;margin-bottom:8px' }, 'Bài viết của bạn'), o,
            thanh,
            h('div', { style: 'display:flex;justify-content:space-between;margin-top:8px;font-size:14px;gap:10px;flex-wrap:wrap' }, h('span.muted', null, st.note || 'Tự động lưu. Tắt kiểm tra chính tả như khi thi thật.'), dem)));
      },
    };
    /* B2: chọn 1 trong 2 đề (A/B), ít nhất 150 từ. st.doiDuoc() cho biết còn được đổi đề không (5 phút đầu). */
    dang.letter_b2 = () => {
      const MIN = part.minWords || 150, MAX = MIN + 100, o = h('div', { style: 'display:grid;gap:14px' });
      const doiDuoc = () => !st.doiDuoc || st.doiDuoc();
      const ve = () => {
        const t = part.tasks.find((x) => x.id === co(CHON_VIET));
        o.replaceChildren(t ? viet(t) : chonDe());
      };
      const chonDe = () => h('div.panes', { style: 'display:grid;gap:14px' },
        h('p', { style: 'font-weight:600' }, 'Chọn một trong hai đề. Trong 5 phút đầu bạn vẫn đổi được đề.'),
        h('div', { style: 'display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(340px,100%),1fr))' }, part.tasks.map((t) => h('article.card', { style: 'padding:18px;display:grid;gap:10px;align-content:start' },
          h('div', { style: 'display:flex;gap:10px;align-items:center' }, h('span.adkey', null, t.id), h('h3', { style: 'font-size:17px' }, t.label)),
          h('p.serif', { style: 'font-style:italic;font-size:16px', lang: 'de' }, t.intro),
          h('article.paper', { style: 'padding:16px 20px;font-size:15px', lang: 'de' }, doan(t.letter || '')),
          h('ul', { style: 'margin:0;padding-left:20px;font-family:var(--f-serif);font-size:15.5px', lang: 'de' }, (t.points || []).map((x) => h('li', null, x))),
          h('button.btn', { type: 'button', style: 'justify-self:start', onclick: () => { st.chon(CHON_VIET, t.id); ve(); } }, 'Chọn đề này ', icon('arrow', 18))))));
      const viet = (t) => {
        const dem = h('span.num', { style: 'font-weight:600' }), mau = h('i'), thanh = h('div.thanh-tu', { 'aria-hidden': 'true' }, mau, h('b', { style: 'left:' + (MIN / MAX * 100) + '%' }));
        const o2 = h('textarea.letter', { id: 'letter', spellcheck: 'false', lang: 'de', placeholder: `Absender\nAnschrift\n\nOrt, Datum\n\nBetreff: …\n\n${loiChao(t.letter || '', t.intro || '')}\n\n…`,
          oninput: () => { st.viet(o2.value); dem2(); } });
        const dem2 = () => {
          const n = soTu(o2.value), mauSac = n < MIN * 0.7 ? 'var(--muted)' : n < MIN ? 'var(--orange, #F57F25)' : n <= MAX ? 'var(--green)' : 'var(--orange, #F57F25)';
          dem.textContent = n + ' từ' + (n < MIN ? ` · còn ${MIN - n} từ nữa là đủ ${MIN}` : n <= MAX ? ' · độ dài ổn' : ' · hơi dài, nên gọn lại');
          dem.style.color = mauSac;
          mau.style.width = Math.min(100, n / MAX * 100) + '%';
          mau.style.background = mauSac;
        };
        o2.value = st.writing || '';
        dem2();
        const khac = part.tasks.find((x) => x.id !== t.id);
        const doi = doiDuoc() && khac && h('button.btn.sm.ghost', { type: 'button', onclick: () => {
          if (o2.value.trim() && !confirm(`Đổi sang đề ${khac.id}? Bài đang viết vẫn giữ nguyên trong ô viết.`)) return;
          st.chon(CHON_VIET, ''); ve();
        } }, 'Đổi đề');
        return hai2(
          h('div.pane-text', { style: 'display:grid;gap:14px' },
            h('div', { style: 'display:flex;gap:10px;align-items:center;flex-wrap:wrap' }, h('span.adkey', null, t.id), h('h3', { style: 'font-size:17px;flex:1' }, t.label), doi),
            h('p.serif', { style: 'font-style:italic;font-size:16px', lang: 'de' }, t.intro),
            h('article.paper', { style: 'padding:22px 26px', lang: 'de' }, doan(t.letter || '')),
            h('div.card', { style: 'padding:18px' }, h('b', null, 'Viết ít nhất 2 ý sau và thêm 1 ý của riêng bạn:'),
              h('div', { style: 'display:grid;gap:6px;margin-top:8px;font-family:var(--f-serif);font-size:16px', lang: 'de' }, (t.points || []).map((x) => h('label', { style: 'display:flex;gap:10px;align-items:flex-start' }, h('input', { type: 'checkbox', style: 'margin-top:5px' }), h('span', null, x)))),
              h('p.muted', { style: 'font-size:13.5px;margin-top:8px' }, 'Tự đánh dấu ý đã viết. Đừng quên người gửi, địa chỉ, ngày, dòng Betreff, lời chào và lời kết.'))),
          h('div.pane-q', { style: 'flex-basis:560px' },
            h('label', { for: 'letter', style: 'font-weight:600;display:block;margin-bottom:8px' }, 'Bài viết của bạn'), o2,
            thanh,
            h('div', { style: 'display:flex;justify-content:space-between;margin-top:8px;font-size:14px;gap:10px;flex-wrap:wrap' }, h('span.muted', null, st.note || 'Tự động lưu. Tắt kiểm tra chính tả như khi thi thật.'), dem)));
      };
      ve();
      return o;
    };
    dang.gap_mc = dang.gap_bank = dang.gap;
    const el = dang[part.kind]();
    dongBo();
    return { el, dongBo };
  }

  /** Lời chào gợi ý theo người viết thư trong đề. */
  function loiChao(letter, intro) {
    const dong = letter.trim().split('\n').map((l) => l.trim()).filter(Boolean);
    const cuoi = dong[dong.length - 1] || '';
    const f = cuoi.match(/^(Ihre|Ihr)\s+(?:\S+\s+)*?(\S+)$/);
    if (f) return f[1] === 'Ihre' ? `Liebe Frau ${f[2]},` : `Lieber Herr ${f[2]},`;
    const ten = cuoi.replace(/^(Deine|Dein|Eure|Euer)\s+/, '');
    if (/^[A-ZÄÖÜ][a-zäöüß]+$/.test(ten)) {
      const nu = /^(Deine|Eure)\s/.test(cuoi) || /Freundin|Bekannte\b|Kollegin|Nachbarin|Schwester|Tante|Cousine/.test(intro);
      const nam = /^(Dein|Euer)\s/.test(cuoi) || /Freund\b|Bekannter|Kollege\b|Nachbar\b|Bruder|Onkel|Cousin\b/.test(intro);
      return nu && !nam ? `Liebe ${ten},` : nam && !nu ? `Lieber ${ten},` : `Liebe/r ${ten},`;
    }
    return 'Sehr geehrte Damen und Herren,';
  }

  /* ===== Bài nghe khi thi: phát một lượt, không tua, các file nối tiếp nhau như ở phòng thi ===== */
  const NGHI = 10;    // giây nghỉ giữa hai file
  const RA_LAI = 120; // giây rà lại đáp án sau bản ghi cuối

  function baiNghe({ exam, parts, partId, times, doiGio, sangPhan, bayGio }) {
    const nguon = new Map();
    for (const pid of parts) {
      const p = exam.parts[pid];
      if (!p.audio) continue;
      const e = nguon.get(p.audio) || { plays: p.plays || 1, note: p.playsNote, ten: [], pids: [], pos: 0, dur: 0, cuoi: 0 };
      e.ten.push(p.name);
      e.pids.push(pid);
      nguon.set(p.audio, e);
    }
    const el = h('div', { style: 'max-width:1400px;margin:0 auto;padding:20px 20px 0' });
    if (!nguon.size) return { el: h('div'), ve() {}, dung() {}, conLai: () => 0 };
    const ds = [...nguon.keys()];
    let dangPhat = null, cho = null, tat = false;
    const daNghe = (s) => times['play_' + s] || 0;
    const conSau = (s) => ds.slice(ds.indexOf(s) + 1).filter((x) => daNghe(x) < nguon.get(x).plays);
    const choPhat = (a) => a.play().catch(() => { dangPhat = null; ve(); });

    function batDau(s) {
      const e = nguon.get(s);
      e.audio.currentTime = 0;
      e.cuoi = 0;
      times['play_' + s] = daNghe(s) + 1;
      // Giữ đồng hồ phần Nghe đủ cho phần bản ghi còn lại và thời gian rà lại
      const can = (e.dur || 0) + conSau(s).reduce((t, x) => t + (nguon.get(x).dur || 0) + NGHI, 0) + RA_LAI;
      times.H_until = Math.max(times.H_until || 0, bayGio() + can * 1000);
      doiGio();
      choPhat(e.audio);
      ve();
    }
    for (const [s, e] of nguon) {
      e.audio = h('audio', { src: s, preload: 'auto' });
      const a = e.audio;
      a.onplay = () => { dangPhat = s; ve(); };
      a.onended = () => {
        dangPhat = null;
        const sau = conSau(s)[0];
        if (sau && !tat) cho = { s: sau, luc: Date.now() + NGHI * 1000 };
        ve();
      };
      a.onpause = () => { if (!a.ended && !tat) choPhat(a); };
      a.onseeking = () => { if (Math.abs(a.currentTime - e.cuoi) > 1.5) a.currentTime = e.cuoi; }; // chặn tua
      a.ontimeupdate = () => { if (!a.seeking) e.cuoi = a.currentTime; e.pos = a.currentTime; ve(); };
      a.onloadedmetadata = () => { e.dur = a.duration; ve(); };
    }
    const dem = setInterval(() => {
      if (!cho) return;
      if (Date.now() >= cho.luc) {
        const { s } = cho;
        cho = null;
        if (daNghe(s) < nguon.get(s).plays) { sangPhan && sangPhan(nguon.get(s).pids[0]); batDau(s); }
      }
      ve();
    }, 250);

    const nutPhat = h('button.playbtn', { type: 'button', onclick: () => { const s = hienTai(); if (duoc(s)) batDau(s); } });
    const ten = h('b'), luot = h('span.chip.amber'), thanh = h('span'), gio = h('div.muted.num', { style: 'font-size:13px;margin-top:6px' });
    const bao = h('p.alert', { role: 'status', style: 'margin:0 16px 12px;background:var(--blue-soft)', hidden: true });
    const ghi = h('p.muted', { style: 'font-size:13.5px;padding:0 16px 14px' });
    el.append(h('div.card', { style: 'max-width:900px' },
      h('div.player', null, nutPhat, h('div', { style: 'flex:1;min-width:0' },
        h('div', { style: 'display:flex;justify-content:space-between;gap:10px;margin-bottom:8px;flex-wrap:wrap' }, ten, luot),
        h('div.prog', { 'aria-hidden': 'true' }, thanh), gio)), bao, ghi), ...[...nguon.values()].map((e) => e.audio));

    const hienTai = () => exam.parts[partId()].audio || ds[0];
    const duoc = (s) => daNghe(s) < nguon.get(s).plays && !dangPhat && !cho;
    const pp = (s) => `${Math.floor(s / 60)}:${hai(Math.floor(s % 60))}`;
    let hinh = '', chuGhi = '';
    function ve() {
      const s = hienTai(), e = nguon.get(s);
      nutPhat.disabled = !duoc(s);
      const moi = dangPhat === s ? 'vol' : 'play';
      if (moi !== hinh) { hinh = moi; nutPhat.replaceChildren(icon(moi, 24)); nutPhat.setAttribute('aria-label', moi === 'vol' ? 'Đang phát' : 'Phát bài nghe'); }
      ten.textContent = 'Bài nghe: ' + e.ten.join(' · ');
      luot.textContent = `Lần nghe ${Math.min(daNghe(s), e.plays)} / ${e.plays}`;
      thanh.style.width = e.dur ? (e.pos / e.dur) * 100 + '%' : '0%';
      gio.textContent = `${pp(e.pos)} / ${e.dur ? pp(e.dur) : '–:––'}`;
      const khac = dangPhat && dangPhat !== s;
      bao.hidden = !cho && !khac;
      if (cho) bao.textContent = `Bài nghe tiếp theo (${nguon.get(cho.s).ten.join(' · ')}) tự phát sau ${Math.max(0, Math.ceil((cho.luc - Date.now()) / 1000))} giây. Đọc trước câu hỏi.`;
      else if (khac) bao.textContent = `Đang phát: ${nguon.get(dangPhat).ten.join(' · ')}.`;
      const g = (e.ten.length > 1 ? `Một bản ghi liền cho ${e.ten.length} phần, phát liên tục như phòng thi thật; chuyển tab câu hỏi khi đến phần tiếp theo. `
        : ds.length > 1 ? 'Bấm phát một lần: các bài nghe sau tự phát nối tiếp và tự chuyển sang câu hỏi tương ứng. ' : '')
        + `Không tua được, phát ${e.plays === 1 ? 'một lần' : e.plays + ' lần'}${e.note ? ` (${e.note.toLowerCase()})` : ''}. Đọc trước các câu hỏi.`;
      if (g !== chuGhi) ghi.textContent = chuGhi = g;
    }
    ve();
    return { el, ve, conLai: () => ds.filter((s) => daNghe(s) < 1).length, dung() { tat = true; cho = null; clearInterval(dem); nguon.forEach((e) => e.audio.pause()); } };
  }

  /* ===== Cỡ chữ, nút nhảy bài đọc ↔ câu hỏi ===== */
  const CO = [['', 'Cỡ chữ thường'], ['fs-l', 'Cỡ chữ lớn'], ['fs-xl', 'Cỡ chữ rất lớn']];
  function coChu() {
    let i = Number(trang(() => localStorage.getItem('b1-fs')) || 0);
    if (!CO[i]) i = 0;
    const dau = h('span.num', { style: 'font-size:12px' });
    const el = h('button.btn.dark', { type: 'button', onclick: () => { i = (i + 1) % CO.length; ve(); } }, h('span', { style: 'font-size:13px' }, 'A'), h('span', { style: 'font-size:18px;font-weight:700' }, 'A'), dau);
    const ve = () => {
      CO.forEach(([c], k) => c && document.documentElement.classList.toggle(c, k === i));
      trang(() => localStorage.setItem('b1-fs', i));
      dau.textContent = '+'.repeat(i);
      el.title = `${CO[i][1]} · bấm để đổi sang ${CO[(i + 1) % CO.length][1].toLowerCase()}`;
      el.setAttribute('aria-label', `Đổi cỡ chữ (đang: ${CO[i][1].toLowerCase()})`);
    };
    ve();
    return el;
  }
  function nutNhay() {
    let che = null;
    const el = h('button.btn.pane-jump', { type: 'button', hidden: true, onclick: () => {
      const d = $(che === 'q' ? '.pane-q' : '.pane-text'), dau = $('.exam-top');
      window.scrollTo({ top: d.getBoundingClientRect().top + scrollY - (dau ? dau.offsetHeight : 0) - 8, behavior: 'smooth' });
    } });
    const ve = () => {
      const t = $('.pane-text'), q = $('.pane-q');
      che = null;
      if (t && q && innerWidth <= 900 && t.textContent.trim()) {
        const qr = q.getBoundingClientRect();
        if (qr.top > t.getBoundingClientRect().top + 10) che = qr.top > innerHeight * .6 ? 'q' : 't';
      }
      el.hidden = !che;
      if (che) { el.textContent = che === 'q' ? 'Câu hỏi ↓' : 'Bài đọc ↑'; el.setAttribute('aria-label', che === 'q' ? 'Đến phần câu hỏi' : 'Về bài đọc'); }
    };
    addEventListener('scroll', ve, { passive: true });
    addEventListener('resize', ve);
    return { el, ve };
  }

  /* ===== Chọn chữ trong đề: bôi vàng; khi luyện có thêm tra từ và lưu Sổ từ ===== */
  function boiVang(luyen) {
    const duoc = window.CSS && CSS.highlights && typeof Highlight !== 'undefined';
    let vung = [], chon = null;
    const bar = h('div.hl-bar', { role: 'toolbar', 'aria-label': 'Công cụ với chữ đã chọn', hidden: true, onmousedown: (e) => e.preventDefault() });
    document.body.append(bar);
    const dong = () => { bar.hidden = true; bar.classList.remove('tra'); };
    const son = () => CSS.highlights.set('hv-mark', new Highlight(...vung.filter((r) => r.startContainer.isConnected)));
    const voiVung = (f) => () => { const s = getSelection(); if (s.rangeCount) { f(s.getRangeAt(0)); son(); s.removeAllRanges(); } dong(); };
    const boi = voiVung((r) => vung.push(r.cloneRange()));
    const bo = voiVung((r) => { vung = vung.filter((x) => !(x.compareBoundaryPoints(Range.END_TO_START, r) < 0 && x.compareBoundaryPoints(Range.START_TO_END, r) > 0)); });
    const luu = async (e) => {
      e.currentTarget.disabled = true;
      let loi = 'Đã lưu vào Sổ từ';
      try { const r = await gui(B1.soTu, { word: chon.text, context: chon.cau, exam: luyen.exam, part: luyen.part, meaning: chon.nghia || '' }); if (r.error) loi = r.error; } catch { loi = 'Chưa lưu được'; }
      bar.classList.remove('tra');
      bar.replaceChildren(h('span', { style: 'padding:0 8px' }, loi));
      setTimeout(dong, 1800);
    };
    const glosbe = () => open('https://glosbe.com/de/vi/' + encodeURIComponent(chon.text), '_blank', 'noopener,noreferrer');
    // Tra nghĩa ngay tại chỗ: hiện ô nghĩa thay cho thanh công cụ, đặt lại vị trí cho vừa màn hình
    const dat = (o) => {
      bar.hidden = false;
      const nua = bar.offsetWidth / 2 + 8, cao = bar.offsetHeight;
      bar.style.left = Math.min(innerWidth - nua, Math.max(nua, o.left + o.width / 2)) + 'px';
      bar.style.top = (o.top - cao - 10 >= 8 ? o.top - cao - 10 : Math.min(innerHeight - cao - 8, o.bottom + 10)) + 'px';
    };
    const dich = async () => {
      const o = chon.o, hoi = chon;
      bar.classList.add('tra');
      bar.replaceChildren(h('div.tra-dang', null, h('span.tra-cham'), ' Đang tra “', hoi.text.slice(0, 40), '”…'));
      dat(o);
      let r;
      try { r = await gui(B1.traTu, { word: hoi.text, context: hoi.cau }); } catch (e) { r = { error: e.message || 'Chưa tra được, thử lại.' }; }
      if (chon !== hoi || bar.hidden) return; // học viên đã chọn chữ khác
      if (r.error) {
        bar.replaceChildren(h('div.tra-loi', null, r.error), h('div.tra-nut', null, h('button', { type: 'button', onclick: glosbe }, 'Mở Glosbe ↗'), h('button', { type: 'button', onclick: dong }, 'Đóng')));
        return dat(o);
      }
      hoi.nghia = [r.goc && r.goc !== hoi.text ? r.goc : '', r.nghia].filter(Boolean).join(': ').slice(0, 300);
      bar.replaceChildren(
        h('div.tra-dau', null, h('b', { lang: 'de' }, r.goc || hoi.text), r.loai ? h('span', null, r.loai) : ''),
        r.nghia ? h('div.tra-nghia', null, r.nghia) : '',
        r.trong_cau ? h('div.tra-cau', null, h('small', null, 'Trong câu này'), r.trong_cau) : '',
        r.ghi_chu ? h('div.tra-ghi', null, '💡 ', r.ghi_chu) : '',
        h('div.tra-nut', null, h('button', { type: 'button', onclick: luu }, '+ Lưu Sổ từ'), h('button', { type: 'button', onclick: glosbe }, 'Glosbe ↗'), h('button', { type: 'button', onclick: dong, 'aria-label': 'Đóng' }, '✕')));
      dat(o);
    };
    const nha = (ev) => {
      if (bar.contains(ev.target)) return;
      setTimeout(() => {
        const s = getSelection();
        if (!s || s.isCollapsed || !s.rangeCount) return dong();
        const r = s.getRangeAt(0), c = r.commonAncestorContainer, goc = c.nodeType === 1 ? c : c.parentElement;
        if (!goc || !goc.closest('.pane-text, .pane-q, .paper, .ad, [data-tra-tu] .serif') || goc.closest('button, select, textarea')) return dong();
        const text = s.toString().trim();
        if (!text || text.length > 300) return dong();
        const day = (goc.closest('p, article, .ad, li, span') || goc).textContent;
        chon = { text, o: r.getBoundingClientRect(), cau: (day.split(/(?<=[.!?])\s+/).find((x) => x.includes(text.split(/\s+/)[0])) || '').trim().slice(0, 300) };
        bar.classList.remove('tra');
        bar.replaceChildren(...[
          luyen && B1.traTu && h('button.tra-mo', { type: 'button', title: 'Xem nghĩa tiếng Việt ngay tại đây', onclick: dich }, 'Dịch'),
          duoc && h('button', { type: 'button', onclick: boi }, 'Bôi vàng'),
          duoc && vung.length > 0 && h('button', { type: 'button', onclick: bo }, 'Bỏ bôi'),
          luyen && !B1.traTu && h('button', { type: 'button', title: 'Mở từ điển Đức–Việt (Glosbe) ở thẻ mới', onclick: glosbe }, 'Tra từ ↗'),
          luyen && h('button', { type: 'button', onclick: luu }, 'Lưu Sổ từ'),
        ].filter(Boolean));
        if (!bar.childNodes.length) return dong();
        bar.hidden = false;
        const o = chon.o, nua = bar.offsetWidth / 2 + 8;
        bar.style.left = Math.min(innerWidth - nua, Math.max(nua, o.left + o.width / 2)) + 'px';
        bar.style.top = Math.max(8, o.top - 48) + 'px';
      }, 10);
    };
    document.addEventListener('mouseup', nha);
    document.addEventListener('touchend', nha);
    addEventListener('scroll', (e) => { if (!bar.classList.contains('tra') || !bar.contains(e.target)) dong(); }, { passive: true, capture: true }); // cả khi cuộn riêng trong cột đề, cột câu hỏi
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') dong(); });
    return { tat(v) { if (v) dong(); } };
  }

  /* ===== Nút "Báo lỗi" một câu ===== */
  function baoLoi(exam, part, n) {
    const hop = h('div');
    const nho = () => hop.replaceChildren(h('button.linkbtn', { type: 'button', onclick: mo, 'aria-label': `Báo lỗi câu ${n}` }, icon('alert', 14), ' Báo lỗi'));
    const mo = () => {
      const id = `rp-${part}-${n}`, o = h('textarea.input', { id, style: 'min-height:64px;padding:10px', maxlength: 1000 }), loi = h('div.alert.err', { hidden: true }), nut = h('button.btn.sm', { type: 'submit' }, 'Gửi');
      hop.replaceChildren(h('form', { style: 'display:grid;gap:6px;margin-top:6px;max-width:520px', onsubmit: async (e) => {
        e.preventDefault();
        nut.disabled = true;
        let r;
        try { r = await gui(B1.baoLoi, { exam, part, n, message: o.value }); } catch (x) { r = { error: x.dangNhap ? x.message : 'Chưa gửi được. Thử lại.' }; }
        nut.disabled = false;
        if (r.ok) hop.replaceChildren(h('span.muted', { style: 'font-size:13px', role: 'status' }, '✓ ' + r.ok));
        else { loi.hidden = false; loi.textContent = r.error; }
      } }, h('label', { for: id, style: 'font-size:13px;font-weight:600' }, `Lỗi bạn thấy ở câu ${n} (đáp án, chính tả, file nghe…)`), o, loi,
      h('div', { style: 'display:flex;gap:8px' }, nut, h('button.btn.sm.ghost', { type: 'button', onclick: nho }, 'Huỷ'))));
      o.focus();
    };
    nho();
    return hop;
  }

  /* ===== Khung chung của màn thi ===== */
  const chiDan = (part, them) => [h('span.chip', { style: 'background:var(--amber);color:var(--ink)' }, part.title), h('span.de', { lang: 'de' }, part.instruction), them];
  function hoi(tieuDe, noiDung, nutDongY, khiDongY) {
    const dong = () => { o.remove(); removeEventListener('keydown', phim); truoc && truoc.focus && truoc.focus(); };
    const phim = (e) => { if (e.key === 'Escape') dong(); };
    const truoc = document.activeElement;
    const tiep = h('button.btn.ghost', { type: 'button', onclick: dong }, 'Làm tiếp');
    const o = h('div.mo-phu', { role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'hoi-t' }, h('div.card', { style: 'max-width:460px;width:100%;padding:28px' },
      h('h2', { id: 'hoi-t' }, tieuDe), h('p.muted', { style: 'margin-top:10px' }, noiDung),
      h('div', { style: 'display:flex;gap:10px;margin-top:20px;justify-content:flex-end' }, tiep, h('button.btn.amber', { type: 'button', onclick: () => { dong(); khiDongY(); } }, nutDongY))));
    addEventListener('keydown', phim);
    document.body.append(o);
    tiep.focus();
    return dong;
  }
  function dongHo(nguong) {
    const t = h('div.t.num'), nhan = h('div', { style: 'font-size:11px;color:#A8CDD1' }, 'Còn lại');
    const el = h('div.timer', { role: 'timer' }, icon('clock', 20, 'var(--amber)'), h('div', null, nhan, t));
    return { el, nhan(s) { nhan.textContent = s; }, dat(left) {
      const m = hai(Math.floor(left / 60)), s = hai(left % 60);
      t.textContent = `${m}:${s}`;
      el.className = 'timer' + (left < nguong ? ' low' : '');
      el.setAttribute('aria-label', `Còn lại ${m} phút ${s} giây`);
    } };
  }
  function tab(ten, khiBam) {
    const so = h('span.cnt.num'), day = h('span.fill'), nhan = h('span', { style: 'display:inline-flex;align-items:center;gap:5px' }, ten);
    const el = h('button.tab', { type: 'button', onclick: khiBam }, h('span.row', null, nhan, so), h('span.track', null, day));
    return { el, dat({ c, t, dangMo, khoa }) {
      so.textContent = `${c}/${t}`;
      day.style.width = (c / t) * 100 + '%';
      el.setAttribute('aria-current', !!dangMo);
      el.disabled = !!khoa;
      el.title = khoa || '';
      nhan.replaceChildren(...(khoa ? [icon('lock', 13)] : []), ten);
    } };
  }
  /** Nộp bài: lỗi mạng thì tự thử lại tới khi được, bài vẫn còn trong máy. */
  async function nopBai(url, duLieu, bao) {
    for (let lan = 0; ; lan++) {
      try { const r = await gui(url, duLieu); if (r.den) { location.href = r.den; return; } throw new Error('Máy chủ trả lời lạ.'); } catch (e) {
        bao(e.dangNhap ? [e.message + ' ', h('a', { href: B1.dangNhap, target: '_blank' }, 'Đăng nhập')] : ['Chưa nộp được bài. ' + (navigator.onLine ? '' : 'Máy đang mất mạng. ') + 'Đang thử lại, đừng đóng trang này.']);
        await new Promise((r) => setTimeout(r, Math.min(15000, 3000 * (lan + 1))));
      }
    }
  }
  const thanhBao = () => h('div.alert.err', { role: 'alert', hidden: true, style: 'border-radius:0;text-align:center' });

  /* ===== Phiếu trả lời kiểu telc ===== */
  function phieu({ exam, parts, answers, chon, dangMo, sang, dong }) {
    const cap = [], con = h('div.muted', { style: 'font-size:13px' });
    const lua = (p, it) => ({ headings: 1, gap_bank: 1 }[p.kind] ? p.options.map((o) => o.key) : p.kind === 'ads' ? [...p.options.map((o) => o.key), 'x'] : p.kind === 'true_false' ? ['+', '-'] : Object.keys(it.options || {}));
    const el = h('aside.sheet', { id: 'answer-sheet', 'aria-label': 'Phiếu trả lời' },
      h('div.sheet-head', null, h('div', null, h('b.head', { style: 'font-size:16px' }, 'Antwortbogen · Phiếu trả lời'), con), h('button.btn.sm.ghost', { type: 'button', onclick: dong, 'aria-label': 'Đóng phiếu trả lời' }, 'Đóng')),
      h('div.sheet-body', null, parts.map((pid) => {
        const p = exam.parts[pid], t = h('h3.sheet-part', null, p.title);
        cap.push(() => t.setAttribute('aria-current', pid === dangMo()));
        return h('section', { style: 'margin-bottom:14px' }, t, p.items.map((it) => {
          const so = h('button', { type: 'button', onclick: () => sang(pid), title: 'Mở ' + p.name }, it.n);
          cap.push(() => { so.className = 'sheet-n num' + (answers[it.n] ? '' : ' blank'); });
          return h('div.sheet-row', { role: 'radiogroup', 'aria-label': `Câu ${it.n}` }, so, h('div.bubbles', null, lua(p, it).map((o) => {
            const b = h('button.bubble', { type: 'button', role: 'radio', 'aria-label': `Câu ${it.n}: ${o === '+' ? 'richtig' : o === '-' ? 'falsch' : o}`, onclick: () => chon(it.n, answers[it.n] === o ? '' : o) }, o === '-' ? '–' : o);
            cap.push(() => b.setAttribute('aria-checked', answers[it.n] === o));
            return b;
          })));
        }));
      })),
      h('p.muted', { style: 'font-size:12px;padding:8px 16px;border-top:1px solid var(--line)' }, icon('check', 12), ' Ô tô ở đây và ở câu hỏi là một. Thi thật phải tô phiếu bằng bút chì trước khi hết giờ.'));
    const dongBo = () => {
      cap.forEach((f) => f());
      const n = parts.reduce((s, pid) => s + exam.parts[pid].items.filter((it) => !answers[it.n]).length, 0);
      con.textContent = (n ? `Còn ${n} câu chưa tô.` : 'Đã tô đủ mọi câu.') + ' Bấm số câu để mở phần đó.';
    };
    dongBo();
    return { el, dongBo };
  }

  /* Máy tính: màn thi vừa khít màn hình, cột đề và cột câu hỏi cuộn riêng, không kéo theo nhau (luật ở phong.css) */
  const khit = (man, oPhan, chan) => { man.classList.add('khit'); oPhan.classList.add('o-phan'); chan.classList.add('o-chan'); };

  /* ===== Thi thử ===== */
  const GOI_Y = { L1: 15, L2: 20, L3: 20, S1: 20, S2: 15 }; // phút gợi ý, tổng 90

  function manThi(man, dl) {
    const { exam } = dl, blocks = exam.blocks, KHOA = 'b1-thi-' + dl.luu;
    const lech = dl.bayGio - Date.now(); // đồng hồ máy học viên có thể sai, tính theo máy chủ
    const bayGio = () => Date.now() + lech;
    const answers = { ...dl.answers }, times = { ...dl.times };
    let writing = dl.writing || '';
    // Lần trước chưa kịp lưu lên máy chủ (mất mạng, đóng máy): lấy lại bản giữ trong trình duyệt
    const nhap = trang(() => JSON.parse(localStorage.getItem(KHOA)));
    if (nhap && Date.now() - nhap.luc < 3 * 3600e3) { Object.assign(answers, nhap.answers); Object.assign(times, nhap.times); writing = nhap.writing; }

    const dauTien = blocks.find((b) => !times[b.id + '_end']);
    if (dauTien && !times[dauTien.id]) times[dauTien.id] = bayGio();
    let bi = Math.max(0, blocks.findIndex((b) => !times[b.id + '_end'])), block = blocks[bi], pid = block.parts[0];
    let khung = null, nghe = null, to2 = null, dangNop = false, hop = null;
    const dung = Object.fromEntries(Object.entries(times).filter(([k]) => k.startsWith('t_')).map(([k, v]) => [k.slice(2), v])); // giây đã dùng từng phần

    const dem = (p) => (laViet(exam.parts[p]) ? (writing.trim() ? 1 : 0) : exam.parts[p].items.filter((it) => answers[it.n]).length);
    const tong = (p) => (laViet(exam.parts[p]) ? 1 : exam.parts[p].items.length);
    const cuoi = () => bi === blocks.length - 1;

    /* Tự lưu: 2 giây sau thay đổi cuối, từng lượt một để lượt cũ không đè lượt mới */
    let hen = null, dangLuu = false, canLuu = false;
    const giu = () => trang(() => localStorage.setItem(KHOA, JSON.stringify({ answers, times, writing, luc: Date.now() })));
    const doi = () => { canLuu = true; giu(); clearTimeout(hen); hen = setTimeout(luu, 2000); };
    async function luu() {
      if (dangLuu || dangNop || !canLuu) return;
      dangLuu = true;
      canLuu = false;
      gio.nhan('Còn lại · đang lưu');
      let cho = 0;
      try {
        const r = await gui(dl.luu, { answers, writing, times });
        if (r.daNop) { trang(() => localStorage.removeItem(KHOA)); location.reload(); return; }
        if (!canLuu) trang(() => localStorage.removeItem(KHOA));
        gio.nhan('Còn lại');
        baoDong(null);
      } catch (e) {
        canLuu = true;
        cho = 5000;
        gio.nhan('Còn lại · chưa lưu');
        baoDong(e.dangNhap ? [e.message + ' Bài vẫn được giữ trong máy này. ', h('a', { href: B1.dangNhap, target: '_blank' }, 'Đăng nhập')] : ['Chưa lưu được lên máy chủ, đang thử lại. Bài vẫn được giữ trong máy này, cứ làm tiếp.']);
      }
      dangLuu = false;
      if (canLuu) { clearTimeout(hen); hen = setTimeout(luu, cho || 2000); }
    }
    addEventListener('pagehide', () => { if (canLuu && !dangNop) gui(dl.luu, { answers, writing, times }, { keepalive: true }).catch(() => {}); });
    const gomGio = () => { for (const [k, v] of Object.entries(dung)) times['t_' + k] = v; doi(); };
    setInterval(() => { if (!dangNop) gomGio(); }, 30000);

    /* Khung */
    const gio = dongHo(300), bao = thanhBao(), baoDong = (x) => { bao.hidden = !x; if (x) bao.replaceChildren(...x); };
    const tabs = blocks.flatMap((b, i) => b.parts.map((p) => ({ i, p, t: tab(exam.parts[p].name, () => sang(p)) })));
    const dong2 = h('div', { style: 'font-size:12.5px;color:#A8CDD1' });
    const nutPhieu = h('button.btn.dark', { type: 'button', 'aria-controls': 'answer-sheet', title: 'Phiếu trả lời: xem và tô nhanh mọi câu của phần thi này', onclick: () => moPhieu(!to2) }, icon('grid', 18), ' ', h('span.hide-sm', null, 'Phiếu trả lời'));
    const nutNop = h('button.btn.amber', { type: 'button', onclick: () => hoiNop() });
    const cd = h('div.in'), oNghe = h('div'), oPhan = h('div'), chan = h('div.wrap', { style: 'display:flex;justify-content:space-between;gap:12px;padding:8px 20px 40px;max-width:1400px' }), oPhieu = h('div');
    const nhay = nutNhay();
    const goiY = h('span', { title: 'Thời gian gợi ý để kịp làm hết 90 phút; không bị khoá' });
    man.replaceChildren(
      h('header.gridbg.exam-top', null, h('div.bar', null,
        h('div.exam-id', { style: 'display:flex;align-items:center;gap:12px' }, logo(), h('div', { style: 'line-height:1.3' }, h('div.head', { style: 'font-weight:600;font-size:15px' }, exam.title), dong2)),
        h('nav.tabs', { 'aria-label': 'Các phần thi' }, tabs.map((x) => x.t.el)),
        h('div.exam-ctl', { style: 'display:flex;align-items:center;gap:12px' }, coChu(), gio.el, nutPhieu, nutNop)), bao),
      nhay.el, h('div.instr', null, cd), oNghe, oPhan, oPhieu, chan);
    khit(man, oPhan, chan);
    const cong = boiVang(null);

    function chon(n, v) { answers[n] = v; doi(); capNhat(); }
    function capNhat() {
      khung && khung.dongBo();
      to2 && to2.dongBo();
      for (const { i, p, t } of tabs) t.dat({ c: dem(p), t: tong(p), dangMo: p === pid, khoa: i === bi ? '' : i < bi ? 'Đã nộp' : 'Chưa mở' });
    }
    function moPhieu(mo) {
      to2 = mo ? phieu({ exam, parts: block.parts.filter((p) => !laViet(exam.parts[p])), answers, chon, dangMo: () => pid, sang, dong: () => moPhieu(false) }) : null;
      oPhieu.replaceChildren(...(to2 ? [to2.el] : []));
      nutPhieu.setAttribute('aria-expanded', !!to2);
    }
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && to2 && !$('.mo-phu')) moPhieu(false); });
    function veGoiY() {
      const g = GOI_Y[pid];
      goiY.hidden = !g;
      if (!g) return;
      const d = dung[pid] || 0, qua = d > g * 60;
      goiY.className = 'chip ' + (qua ? 'red' : 'gray');
      goiY.style.background = qua ? '' : '#fff';
      goiY.replaceChildren(icon('clock', 13), ` Gợi ý ~${g} phút · đã dùng `, h('span.num', null, `${Math.floor(d / 60)}:${hai(d % 60)}`), qua ? ' · nên chuyển phần' : '');
    }
    function sang(p) { if (!block.parts.includes(p)) return; pid = p; gomGio(); vePhan(); scrollTo({ top: 0 }); }
    function vePhan() {
      const p = exam.parts[pid];
      khung = phan(p, { answers, chon, writing, viet: (s) => { writing = s; doi(); capNhat(); }, doiDuoc: () => bayGio() - (times.W || 0) < 5 * 60e3 });
      oPhan.replaceChildren(khung.el);
      cd.replaceChildren(...chiDan(p, goiY));
      veGoiY();
      nghe && nghe.ve();
      const k = block.parts.indexOf(pid), truoc = block.parts[k - 1], sau = block.parts[k + 1];
      chan.replaceChildren(
        truoc ? h('button.btn.ghost', { type: 'button', onclick: () => sang(truoc) }, icon('back', 18), ' ' + exam.parts[truoc].name) : h('span'),
        sau ? h('button.btn', { type: 'button', onclick: () => sang(sau) }, exam.parts[sau].name + ' ', icon('arrow', 18)) : h('button.btn.amber', { type: 'button', onclick: () => hoiNop() }, cuoi() ? 'Nộp bài' : 'Nộp phần thi'));
      capNhat();
      setTimeout(nhay.ve, 100);
    }
    function veKhoi() {
      block = blocks[bi];
      pid = block.parts[0];
      dong2.textContent = `${block.label} · phần ${bi + 1}/${blocks.length}`;
      nutNop.textContent = cuoi() ? 'Nộp bài' : 'Nộp phần thi';
      nutPhieu.hidden = block.id === 'W';
      cong.tat(block.id === 'W');
      moPhieu(false);
      if (nghe) nghe.dung();
      nghe = block.id === 'H' ? baiNghe({ exam, parts: block.parts, partId: () => pid, times, doiGio: doi, sangPhan: sang, bayGio }) : null;
      oNghe.replaceChildren(...(nghe ? [nghe.el] : []));
      vePhan();
    }
    function hoiNop() {
      const trong = block.parts.reduce((s, p) => s + tong(p) - dem(p), 0);
      const chuaNghe = nghe ? nghe.conLai() : 0, dangPhat = nghe && (times.H_until || 0) - RA_LAI * 1000 > bayGio();
      hop = hoi(cuoi() ? 'Nộp toàn bộ bài thi?' : `Nộp phần ${block.label}?`, [
        trong ? ['Còn ', h('b', { style: 'color:var(--red)' }, trong), block.id === 'W' ? ' bài chưa viết. ' : ' câu chưa trả lời. '] : 'Bạn đã trả lời đủ các câu. ',
        (chuaNghe > 0 || dangPhat) && h('b', { style: 'color:var(--red)' }, `Bài nghe chưa phát hết${chuaNghe ? ` (còn ${chuaNghe} bài chưa nghe)` : ''}. `),
        'Sau khi nộp sẽ không quay lại phần này được.'], 'Nộp', xongKhoi);
    }
    function xongKhoi() {
      if (dangNop) return;
      if (hop) { hop(); hop = null; }
      if (cuoi()) {
        dangNop = true;
        clearTimeout(hen);
        if (nghe) nghe.dung();
        nutNop.disabled = true;
        nutNop.textContent = 'Đang nộp…';
        giu();
        nopBai(dl.nop, { answers, writing }, baoDong).then(() => trang(() => localStorage.removeItem(KHOA)));
        return;
      }
      times[block.id + '_end'] = times[blocks[bi + 1].id] = bayGio();
      bi++;
      veKhoi();
      doi();
      scrollTo({ top: 0 });
    }
    function nhip() {
      if (dangNop) return;
      // Phần Nghe: đồng hồ không hết trước khi bản ghi phát xong
      const left = Math.max(0, Math.round(block.minutes * 60 - (bayGio() - times[block.id]) / 1000), block.id === 'H' && times.H_until ? Math.round((times.H_until - bayGio()) / 1000) : 0);
      gio.dat(left);
      if (!left) xongKhoi();
    }
    setInterval(() => {
      if (document.visibilityState === 'visible') { dung[pid] = (dung[pid] || 0) + 1; veGoiY(); }
      nhip();
    }, 1000);
    veKhoi();
    nhip();
    doi();
  }

  /* ===== Luyện một phần ===== */
  function manLuyen(man, dl) {
    const { part } = dl;
    let answers = {}, kq = null, khung = null;
    const nhay = nutNhay(), oPhan = h('div'), duoi = h('div.wrap', { style: 'max-width:1400px;padding:0 20px 56px' });
    const { sai, dung: daDung } = dl.on, coOn = sai.length + daDung.length > 0;
    const oOn = h('div.mode-bar', { hidden: !coOn }, h('div', { style: 'max-width:1400px;margin:0 auto;padding:10px 20px;font-size:14px' }, h('b', null, 'Ôn lại cả phần: '),
      sai.length > 0 && ['cần chú ý câu ', h('b', { style: 'color:var(--red)' }, sai.join(', ')), ' (đang sai)'], sai.length > 0 && daDung.length > 0 && '; ',
      daDung.length > 0 && ['câu ', h('b', { style: 'color:var(--green)' }, daDung.join(', ')), ' đã từng đúng, làm lại để chắc là còn nhớ'], '.'));
    const tieu = h('div.head', { style: 'font-weight:600;font-size:15px' }, 'Luyện: ' + part.title);
    man.replaceChildren(
      h('header.gridbg.exam-top', null, h('div.bar', null,
        h('div', { style: 'display:flex;align-items:center;gap:12px;flex:1 1 auto;min-width:0' }, h('a', { href: B1.phong, 'aria-label': 'Về trang của tôi', style: 'color:#fff;display:flex' }, logo()), h('div', { style: 'line-height:1.3;min-width:0' }, tieu, h('div', { style: 'font-size:12.5px;color:#A8CDD1' }, dl.examTitle))),
        h('span.chip.green.hide-sm', null, 'Chế độ Luyện · không tính giờ, không tính điểm thi'), coChu(), h('a.btn.dark.sm', { href: B1.phong }, icon('back', 16), ' Trang của tôi'))),
      nhay.el, h('div.instr', null, h('div.in', null, chiDan(part))), oOn,
      part.audio ? h('div', { style: 'max-width:1400px;margin:0 auto;padding:20px 20px 0' }, h('div.card', { style: 'max-width:900px;padding:16px' }, h('audio', { controls: true, preload: 'metadata', src: part.audio, style: 'width:100%' }),
        h('p.muted', { style: 'font-size:13.5px;margin-top:8px' }, `Ở chế độ Luyện được tua và nghe lại thoải mái. Khi thi thử, bài nghe khoá như phòng thi thật: không tua, phát ${part.plays === 1 ? 'một lần' : (part.plays || 2) + ' lần'}${part.playsNote ? ` (${part.playsNote.toLowerCase()})` : ''}.${dl.ngheChung ? ' File này dùng chung cho cả 3 phần Nghe: tua đến đoạn của phần này.' : ''}`))) : '',
      oPhan, duoi);
    khit(man, oPhan, duoi);
    boiVang({ exam: dl.examId, part: dl.partId });

    const nut = h('button.btn.amber', { type: 'button', onclick: kiemTra }), dem = h('span.muted.num'), loi = h('span.alert.err', { hidden: true });
    const daChon = () => part.items.filter((it) => answers[it.n]).length;
    const capNhat = () => { khung.dongBo(); nut.disabled = !daChon(); dem.textContent = `${daChon()}/${part.items.length} câu đã chọn`; };
    function ve() {
      khung = phan(part, { answers, chon: (n, v) => { if (!kq) { answers[n] = v; } capNhat(); }, marks: kq && Object.fromEntries(kq.items.map((i) => [i.n, i.ok])), phrases: kq && kq.phrases });
      oPhan.replaceChildren(khung.el);
      oOn.hidden = !coOn || !!kq;
      man.classList.toggle('khit', !kq);
      man.classList.toggle('co-kq', !!kq);
      nut.replaceChildren(icon('check', 18), ' Kiểm tra');
      duoi.replaceChildren(kq ? ketQua() : h('div', { style: 'display:flex;gap:12px;align-items:center;flex-wrap:wrap' }, nut, dem, loi));
      capNhat();
      setTimeout(nhay.ve, 100);
    }
    async function kiemTra() {
      loi.hidden = true;
      nut.disabled = true;
      nut.textContent = 'Đang kiểm tra…';
      try {
        kq = await gui(dl.kiemTra, { answers });
        ve();
        setTimeout(() => $('#ket-qua-luyen').scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
      } catch (e) {
        nut.disabled = false;
        nut.replaceChildren(icon('check', 18), ' Kiểm tra');
        loi.hidden = false;
        loi.textContent = e.dangNhap || e.ma === 409 ? e.message : 'Chưa kiểm tra được. Thử lại sau giây lát.';
      }
    }
    function nhan(it, v) {
      if (!v) return '—';
      const o = (part.options || []).find((x) => x.key === v);
      if (part.kind === 'true_false') return v === '+' ? 'richtig (+)' : 'falsch (–)';
      if (part.kind === 'gap_mc' || part.kind === 'mc_text') return `${v}) ${(it.options || {})[v] || ''}`;
      if (part.kind === 'ads') return v === 'x' ? 'x (không có quảng cáo phù hợp)' : `${v}) ${o ? o.title || o.text.slice(0, 60) : ''}`;
      return `${v}) ${o ? o.text : ''}`;
    }
    function ketQua() {
      const quen = kq.items.filter((r) => r.truoc === true && !r.ok).map((r) => r.n);
      return h('section.card', { id: 'ket-qua-luyen', style: 'padding:20px;scroll-margin-top:100px' },
        h('div', { style: 'display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between' },
          h('div', null, h('h2', null, `Đúng ${kq.correct}/${kq.total} câu`), h('p.muted', { style: 'font-size:14px' }, (kq.phrases.length ? 'Câu chứa đáp án được tô vàng trong bài, có số câu nhỏ ở đầu. ' : '') + 'Cả câu đúng và câu sai đều nằm trong bộ ôn.'),
            quen.length > 0 && h('p.alert.err', { style: 'margin-top:8px' }, `Câu ${quen.join(', ')}: lần trước đúng, lần này sai. Xem kỹ giải thích các câu này.`)),
          h('div', { style: 'display:flex;gap:8px;flex-wrap:wrap' }, h('button.btn.ghost', { type: 'button', onclick: () => { answers = {}; kq = null; ve(); scrollTo({ top: 0 }); } }, 'Làm lại phần này'), dl.sau && h('a.btn', { href: dl.sau.url }, dl.sau.ten + ' ', icon('arrow', 18)))),
        h('div', { style: 'display:grid;gap:10px;margin-top:16px' }, kq.items.map((r) => {
          const it = part.items.find((x) => x.n === r.n), cau = it.stem || (part.kind !== 'headings' && it.text);
          return h('div.fb.' + (r.ok ? 'ok' : 'bad'), null, h('div', { style: 'display:flex;gap:10px;align-items:flex-start' }, h('span.qn.num.' + (r.ok ? 'ok' : 'bad'), null, r.n), h('div', { style: 'flex:1;min-width:0' },
            cau && h('p.serif', { style: 'font-size:15.5px' }, cau),
            h('p', { style: 'font-size:14px;margin-top:2px' }, h('span.muted', null, 'Bạn chọn:'), ' ', h('b', { style: `color:var(--${r.ok ? 'green' : 'red'})` }, nhan(it, r.given)), !r.ok && [' · ', h('span.muted', null, 'Đáp án:'), ' ', h('b', null, nhan(it, r.key))]),
            r.truoc != null && r.truoc !== r.ok && h('span.chip.' + (r.ok ? 'green' : 'red'), { style: 'margin-top:6px' }, r.ok ? 'Lần trước sai, nay đã đúng' : 'Lần trước đúng, lần này sai'),
            r.explain && h('p', { style: `font-size:14px;white-space:pre-wrap;margin-top:6px;padding:8px 12px;background:var(--${r.ok ? 'ground' : 'amber-soft'});border-radius:10px` }, r.explain),
            h('div', { style: 'display:flex;gap:14px;flex-wrap:wrap;margin-top:4px' },
              !part.audio && $(`mark[data-n="${r.n}"]`, oPhan) && h('button.linkbtn', { type: 'button', onclick: () => $(`mark[data-n="${r.n}"]`, oPhan).scrollIntoView({ behavior: 'smooth', block: 'center' }) }, 'Xem trong bài'),
              baoLoi(dl.examId, dl.partId, r.n)))));
        })),
        kq.transcript && h('details', { style: 'margin-top:14px', open: true }, h('summary.dam', null, 'Lời thoại bài nghe (tô câu chứa đáp án)'), h('div.paper', { style: 'padding:16px;margin-top:8px;font-size:15.5px' }, doan(kq.transcript, kq.phrases))));
    }
    ve();
  }

  /* ===== Bài chẩn đoán ===== */
  function manChanDoan(man, dl) {
    const { exam, parts } = dl, KHOA = 'b1-cd-' + dl.khoa;
    let answers = {}, times = {}, batDau = Date.now(), pid = parts[0], khung = null, dangNop = false, hop = null;
    const cu = trang(() => JSON.parse(sessionStorage.getItem(KHOA)));
    if (cu && Date.now() - cu.batDau < dl.minutes * 60000) ({ answers, times, batDau } = cu);
    const giu = () => trang(() => sessionStorage.setItem(KHOA, JSON.stringify({ answers, times, batDau })));
    const dem = (p) => exam.parts[p].items.filter((it) => answers[it.n]).length;
    const gio = dongHo(180), bao = thanhBao(), nhay = nutNhay();
    const tabs = parts.map((p) => ({ p, t: tab(exam.parts[p].name, () => sang(p)) }));
    const cd = h('div.in'), oNghe = h('div'), oPhan = h('div'), chan = h('div.wrap', { style: 'display:flex;justify-content:space-between;gap:12px;padding:8px 20px 40px;max-width:1400px' });
    const nutNop = h('button.btn.amber', { type: 'button', onclick: () => hoiNop() }, 'Nộp bài');
    man.replaceChildren(
      h('header.gridbg.exam-top', null, h('div.bar', null,
        h('div.exam-id', { style: 'display:flex;align-items:center;gap:12px' }, logo(), h('div', { style: 'line-height:1.3' }, h('div.head', { style: 'font-weight:600;font-size:15px' }, 'Bài chẩn đoán'), h('div', { style: 'font-size:12.5px;color:#A8CDD1' }, `30 câu · ${dl.minutes} phút · không tính điểm thi`))),
        h('nav.tabs', { 'aria-label': 'Các phần' }, tabs.map((x) => x.t.el)), h('div.exam-ctl', { style: 'display:flex;align-items:center;gap:12px' }, coChu(), gio.el, nutNop)), bao),
      nhay.el, h('div.instr', null, cd), oNghe, oPhan, chan);
    khit(man, oPhan, chan);
    // Trình phát gắn một lần, chuyển phần không làm dừng bài nghe
    const pNghe = parts.find((p) => exam.parts[p].audio);
    const nghe = pNghe && !dl.ngheChung ? baiNghe({ exam, parts: [pNghe], partId: () => pNghe, times, doiGio: giu, bayGio: Date.now }) : null;
    if (pNghe) oNghe.append(nghe ? nghe.el : h('div', { style: 'max-width:1400px;margin:0 auto;padding:20px 20px 0' }, h('div.card', { style: 'max-width:900px;padding:16px' }, h('audio', { controls: true, preload: 'auto', src: exam.parts[pNghe].audio, style: 'width:100%' }),
      h('p.muted', { style: 'font-size:13.5px;margin-top:8px' }, 'Nghe một lần như thi thật. File này có cả phần 2 và 3: dừng lại khi hết phần 1.'))));

    const capNhat = () => { khung.dongBo(); tabs.forEach(({ p, t }) => t.dat({ c: dem(p), t: exam.parts[p].items.length, dangMo: p === pid })); };
    const sang = (p) => { pid = p; ve(); scrollTo({ top: 0 }); };
    function ve() {
      const p = exam.parts[pid], k = parts.indexOf(pid);
      khung = phan(p, { answers, chon: (n, v) => { answers[n] = v; giu(); capNhat(); } });
      oPhan.replaceChildren(khung.el);
      oNghe.hidden = !p.audio;
      cd.replaceChildren(...chiDan(p).filter(Boolean));
      chan.replaceChildren(
        k ? h('button.btn.ghost', { type: 'button', onclick: () => sang(parts[k - 1]) }, icon('back', 18), ' ' + exam.parts[parts[k - 1]].name) : h('span'),
        parts[k + 1] ? h('button.btn', { type: 'button', onclick: () => sang(parts[k + 1]) }, exam.parts[parts[k + 1]].name + ' ', icon('arrow', 18)) : h('button.btn.amber', { type: 'button', onclick: () => hoiNop() }, 'Nộp bài'));
      capNhat();
      setTimeout(nhay.ve, 100);
    }
    function hoiNop() {
      const trong = parts.reduce((s, p) => s + exam.parts[p].items.length - dem(p), 0);
      hop = hoi('Nộp bài chẩn đoán?', trong ? ['Còn ', h('b', { style: 'color:var(--red)' }, trong), ' câu chưa trả lời.'] : 'Bạn đã trả lời đủ 30 câu.', 'Nộp', nop);
    }
    function nop() {
      if (dangNop) return;
      dangNop = true;
      if (hop) hop();
      if (nghe) nghe.dung();
      nutNop.disabled = true;
      nutNop.textContent = 'Đang nộp…';
      nopBai(dl.nop, { exam: exam.id, answers }, (x) => { bao.hidden = false; bao.replaceChildren(...x); }).then(() => trang(() => sessionStorage.removeItem(KHOA)));
    }
    const nhip = () => { const left = Math.max(0, Math.round(dl.minutes * 60 - (Date.now() - batDau) / 1000)); if (!dangNop) { gio.dat(left); if (!left) nop(); } };
    ve();
    giu();
    nhip();
    setInterval(nhip, 1000);
  }

  /* ===== Luyện Viết ===== */
  function manViet(man, dl) {
    const KHOA = 'b1-viet-' + dl.id;
    let bai = trang(() => localStorage.getItem(KHOA)) || '', con = dl.con;
    const giu = (s) => { bai = s; trang(() => localStorage.setItem(KHOA, s)); nut.disabled = !s.trim() || (dl.ai && con === 0); };
    const nut = h('button.btn', { type: 'button', onclick: nop }), tin = h('span.muted', { style: 'font-size:14px' }), oViet = h('div', { style: 'display:grid;gap:18px' }), oKq = h('div', { 'aria-live': 'polite' });
    man.replaceChildren(oViet, oKq);
    boiVang({ exam: 'luyen-viet', part: String(dl.id).split('-').pop().slice(0, 8) });
    const KGIO = KHOA + '-gio', dongHo = h('button.dong-ho', { type: 'button', onclick: () => { trang(() => (dangDem() ? localStorage.removeItem(KGIO) : localStorage.setItem(KGIO, Date.now()))); chay(); } });
    const dangDem = () => +(trang(() => localStorage.getItem(KGIO)) || 0);
    let hen;
    function chay() {
      clearInterval(hen);
      const tick = () => {
        const bd = dangDem();
        if (!bd) { dongHo.className = 'dong-ho'; dongHo.replaceChildren(icon('clock', 16), ' Bấm giờ 30 phút như thi thật'); return clearInterval(hen); }
        const con = Math.round(30 * 60 - (Date.now() - bd) / 1000), m = Math.floor(Math.abs(con) / 60), s = String(Math.abs(con) % 60).padStart(2, '0');
        dongHo.className = 'dong-ho chay' + (con <= 300 ? ' gap' : '') + (con <= 0 ? ' het' : '');
        dongHo.replaceChildren(icon('clock', 16), con > 0 ? ` Còn ${m}:${s}` : ` Hết giờ ${m}:${s} trước · thi thật phải dừng bút`, h('small', null, ' · bấm để tắt'));
      };
      tick();
      if (dangDem()) hen = setInterval(tick, 1000);
    }
    chay();
    function ve() {
      nut.textContent = dl.ai ? 'Nộp bài và chấm' : 'Nộp bài';
      tin.textContent = !dl.ai ? 'AI chấm chưa bật: bài được lưu để giáo viên xem.' : con == null ? '' : `Hôm nay còn ${con}/${dl.moiNgay} lượt AI chấm.`;
      oViet.hidden = false;
      oViet.replaceChildren(h('div', { style: 'display:flex;justify-content:flex-end' }, dongHo), phan(dl.part, { answers: {}, writing: bai, viet: giu, note: 'Bản nháp tự lưu trên máy này. Tắt kiểm tra chính tả như khi thi thật.' }).el, h('div', { style: 'display:flex;gap:10px;align-items:center;flex-wrap:wrap' }, nut, tin));
      nut.disabled = !bai.trim() || (dl.ai && con === 0);
    }
    async function nop() {
      const n = soTu(bai), o = $('#letter');
      if (n < 40 && !confirm(`Bài mới có ${n} từ (nên khoảng 100–150 từ). Vẫn nộp?`)) return;
      nut.disabled = o.readOnly = true;
      nut.textContent = dl.ai ? 'AI đang đọc từng câu… (khoảng 1 phút)' : 'Đang nộp…';
      let r;
      try { r = await gui(dl.nop, { writing: bai }); } catch (e) { r = { error: e.dangNhap ? e.message : 'Chưa nộp được. Kiểm tra mạng rồi thử lại.' }; }
      o.readOnly = false;
      if (r.error) {
        ve();
        oKq.replaceChildren(h('p.alert.err', { role: 'alert' }, r.error + ' Bài của bạn vẫn còn trong ô viết, có thể nộp lại.'));
      } else if (r.noAi) {
        giu('');
        ve();
        oKq.replaceChildren(h('p.alert.ok', { role: 'status' }, 'Đã lưu bài. AI chấm chưa bật nên chưa có điểm.'));
      } else {
        giu('');
        if (con != null) con--;
        oViet.hidden = true;
        oKq.innerHTML = r.html;
        $('[data-viet-lai]', oKq).onclick = () => { oKq.replaceChildren(); ve(); };
      }
      oKq.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    ve();
  }

  /* ===== Các trang khác ===== */
  function chamTay(f) { // giáo viên chấm bài Viết: tính điểm ngay khi chọn mức
    const D = { A: 5, B: 3, C: 1, D: 0 }, muc = (k) => (f.querySelector(`[name=${k}]:checked`) || {}).value;
    const ve = () => {
      const g = [muc('c1'), muc('c2'), muc('c3')], du = g.every(Boolean), raw = du ? g.reduce((s, x) => s + D[x], 0) : 0;
      const duocCong = du && raw < 15 && !g.some((x) => x === 'C' || x === 'D');
      $('#b1-cong').disabled = !duocCong;
      $('#b1-thieu').hidden = du;
      $('#b1-diem').textContent = !du ? '–' : Math.min(45, raw * 3 + (duocCong ? f.b1.checked + f.b2.checked : 0));
    };
    f.addEventListener('change', ve);
    ve();
  }
  /* ===== Pháo giấy khi thi thử đạt (chỉ lần đầu mở phiếu) ===== */
  function phaoGiay() {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const mauGiay = ['#F9D200', '#F57F25', '#3FA7A3', '#01505A', '#ffffff'];
    for (let i = 0; i < 90; i++) {
      const g = h('i.giay', { style: `left:${Math.random() * 100}vw;background:${mauGiay[i % 5]};width:${6 + Math.random() * 6}px;height:${8 + Math.random() * 10}px` });
      document.body.append(g);
      const x = (Math.random() - 0.5) * 240, xoay = (Math.random() - 0.5) * 1080;
      g.animate([{ transform: 'translate(0,-20px) rotate(0)', opacity: 1 }, { transform: `translate(${x}px,${innerHeight + 40}px) rotate(${xoay}deg)`, opacity: 0.9 }],
        { duration: 2200 + Math.random() * 1800, delay: Math.random() * 500, easing: 'cubic-bezier(.2,.6,.4,1)' }).onfinish = () => g.remove();
    }
  }

  /* ===== Sổ từ: ôn bằng thẻ lật ===== */
  function theLat(ds) {
    const tron = (a) => { for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
    let hang = tron(ds.slice()), nho = 0, lat = false;
    const tong = ds.length, mat = h('div.the-mat'), sau = h('div.the-sau'), the = h('button.the', { type: 'button', 'aria-label': 'Lật thẻ', onclick: () => doi() }, mat, sau);
    const tien = h('div.the-tien'), dem = h('span.num'), nutCo = h('div.the-nut');
    const lop = h('div.the-lop', { role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Ôn Sổ từ bằng thẻ lật' },
      h('div.the-hop', null,
        h('div', { style: 'display:flex;justify-content:space-between;align-items:center;gap:10px' }, h('b', null, 'Ôn bằng thẻ lật'), dem, h('button.linkbtn', { type: 'button', onclick: () => tat() }, 'Đóng ✕')),
        h('div.the-thanh', null, tien), the,
        h('p.muted', { style: 'font-size:13px;text-align:center;margin:0' }, 'Bấm vào thẻ hoặc phím cách để lật · → nhớ rồi · ← chưa nhớ'), nutCo));
    const phim = (e) => { if (e.key === 'Escape') tat(); else if (e.key === ' ') { e.preventDefault(); doi(); } else if (lat && e.key === 'ArrowRight') tiep(true); else if (lat && e.key === 'ArrowLeft') tiep(false); };
    const tat = () => { lop.remove(); removeEventListener('keydown', phim); };
    const doi = () => { if (!hang.length) return; lat = !lat; the.classList.toggle('lat', lat); ve(); };
    const tiep = (thuoc) => { const w = hang.shift(); thuoc ? nho++ : hang.push(w); lat = false; the.classList.remove('lat'); setTimeout(ve, 160); };
    function ve() {
      dem.textContent = `${nho}/${tong} từ đã nhớ`;
      tien.style.width = (nho / tong * 100) + '%';
      if (!hang.length) {
        the.hidden = true;
        nutCo.replaceChildren(h('div', { style: 'text-align:center;display:grid;gap:10px;padding:20px 0' }, h('div', { style: 'font-size:44px' }, '🎉'), h('b', { style: 'font-size:19px' }, `Xong! Bạn đã nhớ cả ${tong} từ.`), h('button.btn', { type: 'button', onclick: () => { hang = tron(ds.slice()); nho = 0; the.hidden = false; ve(); } }, 'Ôn lại từ đầu')));
        return;
      }
      const w = hang[0];
      mat.replaceChildren(h('small', null, 'Tiếng Đức'), h('div.the-tu', { lang: 'de' }, w.w), w.c ? h('div.the-cau', { lang: 'de' }, '„' + w.c + '“') : '');
      const nghia = h('div.the-tu', null, w.m || '');
      sau.replaceChildren(h('small', null, 'Tiếng Việt'), nghia);
      if (!w.m) {
        nghia.replaceChildren(h('span.muted', { style: 'font-size:16px' }, 'Chưa ghi nghĩa'));
        if (B1.traTu) sau.append(h('span.btn.sm.ghost', { role: 'button', tabindex: 0, onclick: async (e) => {
          e.stopPropagation();
          e.currentTarget.textContent = 'Đang tra…';
          const r = await gui(B1.traTu, { word: w.w, context: w.c || '' }).catch(() => ({ error: 'Chưa tra được' }));
          w.m = r.error ? '' : [r.goc && r.goc !== w.w ? r.goc : '', r.nghia].filter(Boolean).join(': ');
          if (w.m && w.luu) fetch(w.luu, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content }, body: new URLSearchParams({ meaning: w.m }) });
          ve();
          if (r.error) sau.append(h('span.muted', { style: 'font-size:13px' }, r.error));
        } }, 'Tra nghĩa bằng AI'));
      }
      nutCo.replaceChildren(...(lat ? [h('button.btn.ghost', { type: 'button', onclick: () => tiep(false) }, '← Chưa nhớ'), h('button.btn', { type: 'button', onclick: () => tiep(true) }, 'Nhớ rồi →')] : [h('button.btn.amber', { type: 'button', onclick: doi }, 'Lật thẻ')]));
    }
    document.body.append(lop);
    addEventListener('keydown', phim);
    ve();
    the.focus();
  }

  async function choAi(el) { // trang kết quả: nhờ máy chủ gọi AI chấm, xong thì tải lại
    for (let i = 0; i < 30; i++) {
      try { if ((await gui(el.dataset.choAi, {})).xong) return location.reload(); } catch { /* thử lại */ }
      await new Promise((r) => setTimeout(r, 10000));
    }
  }
  async function chamSot(ds) { // trang giáo viên: chấm nốt bài còn sót, lần lượt từng bài
    let co = false;
    for (const u of ds) { try { if ((await gui(u, {})).xong) co = true; } catch { break; } }
    if (co) location.reload();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const o = $('#b1-dl');
    if (o) {
      const dl = JSON.parse(o.textContent);
      ({ thi: manThi, luyen: manLuyen, 'chan-doan': manChanDoan, viet: manViet })[dl.loai]($('#b1-man'), dl);
    }
    $$('[data-bao-loi]').forEach((x) => x.replaceWith(baoLoi(...JSON.parse(x.dataset.baoLoi))));
    $$('[data-cho-ai]').forEach(choAi);
    const xemLai = $('[data-tra-tu]');
    if (xemLai) boiVang({ exam: xemLai.dataset.traTu, part: '' });
    $$('[data-sot-ai]').forEach((x) => chamSot(JSON.parse(x.dataset.sotAi)));
    $$('[data-in]').forEach((x) => { x.onclick = () => print(); });
    $$('[data-the-lat]').forEach((x) => { x.onclick = () => theLat(JSON.parse($('#b1-the').textContent)); });
    $$('[data-in-giay]').forEach((x) => { x.onclick = () => {
      document.documentElement.classList.add('print-giay');
      print();
      setTimeout(() => document.documentElement.classList.remove('print-giay'), 500);
    }; });
    const mung = $('[data-mung]');
    if (mung && !trang(() => localStorage.getItem('b1-mung-' + mung.dataset.mung))) { trang(() => localStorage.setItem('b1-mung-' + mung.dataset.mung, 1)); phaoGiay(); }
    $$('[data-in-phieu]').forEach((x) => { x.onclick = () => {
      document.documentElement.classList.add('print-cards');
      print();
      setTimeout(() => document.documentElement.classList.remove('print-cards'), 500);
    }; });
    $$('[data-chep]').forEach((x) => { x.onclick = async () => {
      try { await navigator.clipboard.writeText(x.dataset.chep); x.textContent = 'Đã chép'; } catch { x.textContent = 'Trình duyệt không cho chép'; }
    }; });
    $$('[data-ai-cham]').forEach((x) => { x.onclick = async () => {
      const cu = x.textContent;
      x.disabled = true;
      x.textContent = 'AI đang đọc từng câu… (khoảng 1 phút)';
      let loi;
      try { loi = (await gui(x.dataset.aiCham, { lai: true })).loi; } catch (e) { loi = e.message; }
      if (!loi) return location.reload();
      x.disabled = false;
      x.textContent = cu;
      $('.alert.err', x.parentNode)?.remove();
      x.after(h('p.alert.err', { role: 'alert' }, loi));
    }; });
    $$('form[data-mot-lan]').forEach((f) => f.addEventListener('submit', () => { const b = $('button', f), cu = b.textContent; b.disabled = true; b.textContent = f.dataset.motLan; addEventListener('pageshow', () => { b.disabled = false; b.textContent = cu; }); }));
    const cham = $('#b1-cham');
    if (cham) chamTay(cham);
  });
})();

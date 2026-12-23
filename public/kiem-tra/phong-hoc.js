/* Khu Phòng học & thi: màn làm bài tại lớp, theo dõi buổi kiểm tra, chấm ngầm. Dùng công cụ của phong.js. */
(() => {
  'use strict';
  const { h, gui, icon } = window.B1;
  const $ = (s, g = document) => g.querySelector(s);
  const $$ = (s, g = document) => [...g.querySelectorAll(s)];
  const TEN = { H: 'Nghe', L: 'Đọc', S: 'Biểu mẫu', G: 'Từ vựng', W: 'Viết' };
  const kho = (k, v) => { try { return v === undefined ? JSON.parse(localStorage.getItem(k)) : v === null ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); } catch { return null; } };

  /** Đề là của trung tâm; chỉ nhận <b>, <i>, <u>, <br>, còn lại hiện như chữ thường */
  function chu(s, the = 'span', tt = null) {
    const el = h(the, tt);
    el.innerHTML = String(s).replace(/&(?!\w+;|#\d+;)/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/&lt;(\/?(?:b|i|u|em|strong|br)\s*\/?)&gt;/gi, '<$1>');
    return el;
  }

  function manLam(goc, dl) {
    const khoa = 'kt-bai-' + dl.id;
    const tam = kho(khoa); // bài chưa kịp gửi lên máy chủ trước khi đóng trang
    const tl = tam ? { ...dl.tl, ...tam.tl } : { ...dl.tl };
    let viet = tam && tam.viet != null ? tam.viet : dl.viet, roi = Math.max(dl.roi, tam ? tam.roi || 0 : 0), nghe = dl.nghe;
    let het = Date.now() + dl.con * 1000, dangNop = false, mat = false, canGui = !!tam, hen = null, am = null;
    const the = ['H', 'L', 'S', 'G', 'W'].filter((t) => t === 'W' || dl.de.phan.some((p) => p.the === t));
    const phan = (t) => dl.de.phan.filter((p) => p.the === t);
    const cau = (t) => phan(t).flatMap((p) => p.cau);
    const tong = (t) => (t === 'W' ? 1 : cau(t).length);
    const lam = (t) => (t === 'W' ? +!!viet.trim() : cau(t).filter((c) => (tl[c.n] || '').trim()).length);
    let o = the[0];

    /* ----- Lưu ----- */
    const baoLuu = h('span', { role: 'status' }, 'Câu trả lời được lưu ngay.');
    const goi = () => ({ tl, viet, nghe, roi });
    function doi() { canGui = true; kho(khoa, { tl, viet, roi }); clearTimeout(hen); hen = setTimeout(luu, 1200); veTab(); }
    let dangLuu = false;
    async function luu() {
      if (dangLuu || dangNop) return;
      dangLuu = true;
      const coMoi = canGui; canGui = false;
      try {
        const r = await gui(dl.luu, goi());
        if (!r.lam) { kho(khoa, null); location.href = dl.ve; return; }
        het = Date.now() + r.con * 1000;
        if (mat) baoLuu.textContent = 'Đã có mạng lại. Bài đã được lưu.';
        mat = false;
        if (coMoi && !canGui) kho(khoa, null);
      } catch (e) {
        canGui = canGui || coMoi;
        mat = true;
        baoLuu.textContent = e.ma === 409 || e.dangNhap ? e.message : 'Mất mạng. Cứ làm tiếp, bài được giữ trên máy này.';
      }
      dangLuu = false;
    }
    setInterval(luu, 10000); // cũng để nhận thêm giờ và biết giáo viên đã đóng bài

    /* ----- Đồng hồ, nộp ----- */
    const gio = h('span.t.num'), dongHo = h('div.timer', { role: 'timer', 'aria-label': 'Thời gian còn lại' }, icon('clock'), gio);
    setInterval(() => {
      const c = Math.max(0, Math.round((het - Date.now()) / 1000));
      gio.textContent = Math.floor(c / 60) + ':' + String(c % 60).padStart(2, '0');
      dongHo.classList.toggle('low', c < 300);
      if (!c) nop();
    }, 500);
    async function nop() {
      if (dangNop) return;
      dangNop = true;
      if (am) am.pause();
      goc.replaceChildren(h('main.wrap.trang', null, h('section.card.hop', { style: 'margin-top:40px' }, h('h1', null, 'Đang nộp bài…'), h('p.muted', { style: 'margin-top:8px', role: 'status', id: 'kt-nop' }, 'Đừng đóng trang này.'))));
      for (let lan = 1; ; lan++) {
        try { await gui(dl.nop, goi()); break; } catch (e) {
          if (e.dangNhap || e.ma === 409) { $('#kt-nop').textContent = e.message; dangNop = false; return; }
          $('#kt-nop').textContent = `Chưa gửi được, đang thử lại (lần ${lan}). Đừng đóng trang này, báo giáo viên nếu lâu.`;
          await new Promise((x) => setTimeout(x, 3000));
        }
      }
      kho(khoa, null);
      location.href = dl.ve;
    }
    function hoiNop() {
      const n = the.reduce((a, t) => a + tong(t) - lam(t), 0), cu = document.activeElement;
      const dong = () => { hop.remove(); cu && cu.focus(); };
      const hop = h('div.mo-phu', { role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'kt-hoi', onkeydown: (e) => { if (e.key === 'Escape') dong(); } },
        h('div.card.hop', { style: 'max-width:440px;display:grid;gap:14px' }, h('h2', { id: 'kt-hoi' }, 'Nộp bài?'), h('p', null, (n ? `Còn ${n} câu chưa trả lời. ` : 'Bạn đã trả lời hết. ') + 'Nộp rồi thì không sửa được nữa.'),
          h('div.cum', null, h('button.btn.amber', { type: 'button', onclick: () => { hop.remove(); nop(); } }, 'Nộp bài'), h('button.btn.ghost', { type: 'button', onclick: dong }, 'Làm tiếp'))));
      goc.append(hop);
      $('.btn.ghost', hop).focus();
    }

    /* ----- Phần Nghe: phát một lần, mở lại trang thì phát tiếp từ chỗ đang nghe ----- */
    const thanh = h('span', { style: 'width:0' }), ngheChu = h('b'), nutNghe = h('button.playbtn', { type: 'button', 'aria-label': 'Phát phần Nghe', onclick: phat }, icon('play', 24));
    function veNghe() {
      ngheChu.textContent = nghe === -1 ? 'Đã phát hết phần Nghe' : am && !am.paused ? 'Đang phát' : nghe > 0 ? 'Bấm để nghe tiếp' : 'Bấm một lần để phát phần Nghe';
      nutNghe.disabled = nghe === -1 || !!(am && !am.paused);
      if (nghe === -1) thanh.style.width = '100%';
    }
    function phat() {
      if (nghe === -1) return;
      if (!am) {
        am = new Audio(dl.amThanh);
        const tu = nghe;
        am.addEventListener('loadedmetadata', () => { if (tu > 0) am.currentTime = Math.max(0, tu - 2); }, { once: true });
        am.addEventListener('timeupdate', () => { nghe = Math.max(nghe, Math.floor(am.currentTime)); thanh.style.width = (am.currentTime / (am.duration || 1)) * 100 + '%'; });
        am.addEventListener('ended', () => { nghe = -1; veNghe(); luu(); });
        am.addEventListener('pause', veNghe);
        am.addEventListener('playing', veNghe);
        am.addEventListener('error', () => { am = null; veNghe(); ngheChu.textContent = 'Chưa tải được file nghe. Bấm lại để thử.'; });
      }
      am.play().then(veNghe, () => { ngheChu.textContent = 'Trình duyệt chưa cho phát tiếng. Bấm lại lần nữa.'; nutNghe.disabled = false; });
    }
    const mayNghe = dl.chung
      ? h('div.player', null, h('div', null, h('b', null, 'Nghe chung qua loa của lớp'), h('p.muted.s14', null, 'Giáo viên phát phần Nghe. Bạn chỉ cần chọn đáp án.')))
      : h('div.player', null, nutNghe, h('div', { style: 'flex:1;min-width:0' }, ngheChu, h('p.muted.s14', null, 'Không dừng, không tua lại. Bạn vẫn chuyển sang phần khác được khi đang nghe.'), h('div.prog', { style: 'margin-top:10px' }, thanh)));

    /* ----- Câu hỏi ----- */
    const soCau = {};
    function dat(n, v) { tl[n] = v; soCau[n] && soCau[n].classList.toggle('done', !!v.trim()); doi(); }
    function nut(c, v, ten, lop, noi) {
      return h('button.opt' + lop, { type: 'button', 'aria-pressed': tl[c.n] === v ? 'true' : 'false', 'aria-label': ten, onclick: (e) => {
        $$('.opt', e.currentTarget.parentNode).forEach((x) => x.setAttribute('aria-pressed', x === e.currentTarget ? 'true' : 'false'));
        dat(c.n, v);
      } }, noi);
    }
    function luaChon(p, c) {
      if (p.kieu === 'ds') return h('div.tf', null, nut(c, '+', 'Richtig', '', '+'), nut(c, '–', 'Falsch', '', '–'));
      if (p.kieu === 'ab') return h('div.opts', null, c.chon.map((x, i) => nut(c, 'ab'[i], null, '.wide', [h('b.chu', null, 'ab'[i]), h('span.web', null, chu(x[0], 'b'), chu(x[1]))])));
      return h('div.opts', null, c.chon.map((x, i) => nut(c, 'abc'[i], null, '', [h('b', null, 'abc'[i]), chu(x, 'span', { class: 'serif', style: 'font-weight:500' })])));
    }
    function hang(p, c) {
      soCau[c.n] = h('span.qn' + ((tl[c.n] || '').trim() ? '.done' : ''), null, c.n);
      return h('div.qrow', null, soCau[c.n], h('div', { style: 'display:grid;gap:10px;flex:1;min-width:0' }, chu(c.hoi, 'div', { class: 'serif', style: 'font-size:17px' }), luaChon(p, c)));
    }
    function viDu(p) {
      const v = p.vi_du;
      if (!v) return null;
      const da = v.mau === '+' ? 'richtig (+)' : v.mau === '–' ? 'falsch (–)' : v.mau + ') ' + [].concat(v.chon['abc'.indexOf(v.mau)])[0];
      return h('div.vi-du', null, h('b', null, 'Beispiel: '), v.bai_doc ? `„${v.bai_doc}“ ` : '', chu(v.hoi), ' → ', h('b', null, da));
    }
    function khoiPhan(p) {
      const dau = h('div.phan-dau', null, h('p.serif', { style: 'font-style:italic;font-size:16px' }, p.huong_dan));
      if (p.kieu === 'dien') {
        return [chu(p.bai_doc, 'div', { class: 'pane-text paper', style: 'padding:22px 26px' }), h('div.pane-q.card', null, h('div.phan-dau', null, h('h2.h18', null, p.ten_mau)), h('div.form2', null, p.o.map(([ten, v]) => (typeof v === 'number'
          ? h('div.field', null, h('label.serif', { for: 'o' + v }, `${v}. ${ten}`), h('input.input', { id: 'o' + v, value: tl[v] || '', maxlength: 120, autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', oninput: (e) => dat(v, e.target.value) }))
          : h('div.field', null, h('span.serif', null, ten), h('b.serif', null, v))))))];
      }
      const doc = [...new Set(p.cau.map((c) => c.bai_doc).filter(Boolean))];
      if (!doc.length) return [h('div.card.cot-mot', null, dau, viDu(p), p.cau.map((c) => hang(p, c)))];
      return [h('div.card.cot-mot', null, dau, viDu(p)), ...doc.flatMap((x) => [chu(x, 'div', { class: 'pane-text paper', style: 'padding:22px 26px' }), h('div.pane-q.card', { style: 'position:static' }, p.cau.filter((c) => c.bai_doc === x).map((c) => hang(p, c)))])];
    }
    function phanViet() {
      const oViet = h('textarea.letter', { id: 'kt-viet', style: 'min-height:300px', spellcheck: 'false', autocapitalize: 'off', autocomplete: 'off', maxlength: 6000, 'aria-label': 'Bài viết', value: viet, oninput: (e) => { viet = e.target.value; doi(); } });
      return [h('div.pane-text.paper', { style: 'padding:22px 26px' }, chu(dl.de.viet.de, 'p'), h('ul', { style: 'margin:12px 0 0;padding-left:20px' }, dl.de.viet.y.map((x) => chu(x, 'li')))), h('div.pane-q', { style: 'flex:1 1 560px;max-height:none;overflow:visible' }, oViet)];
    }

    /* ----- Vẽ ----- */
    const tabs = h('div.tabs'), than = h('div.panes'), duoi = h('div.panes', { style: 'padding-top:0;justify-content:space-between' });
    function veTab() {
      tabs.replaceChildren(...the.map((t) => h('button.tab', { type: 'button', 'aria-current': t === o ? 'true' : null, onclick: () => mo(t) }, h('span.row', null, h('span', null, TEN[t]), h('span.cnt.num', null, `${lam(t)}/${tong(t)}`)), h('span.track', null, h('span.fill', { style: `width:${(lam(t) / tong(t)) * 100}%` })))));
      const nay = tabs.querySelector('[aria-current]');
      if (nay) tabs.scrollLeft = nay.offsetLeft - tabs.offsetLeft - 40; // màn hẹp: phần đang làm luôn nhìn thấy
    }
    function mo(t) {
      o = t;
      veTab();
      than.replaceChildren(...(t === 'H' ? [h('div.card.cot-mot', null, mayNghe)] : []), ...(t === 'W' ? phanViet() : phan(t).flatMap(khoiPhan)));
      const i = the.indexOf(t);
      duoi.replaceChildren(i ? h('button.btn.ghost', { type: 'button', onclick: () => mo(the[i - 1]) }, icon('back', 18), 'Phần trước') : h('span'), the[i + 1] ? h('button.btn', { type: 'button', onclick: () => mo(the[i + 1]) }, 'Phần sau: ' + TEN[the[i + 1]], icon('arrow', 18)) : h('button.btn.amber', { type: 'button', onclick: hoiNop }, 'Nộp bài'));
      scrollTo(0, 0);
      veNghe();
    }
    goc.replaceChildren(h('div.exam-top.gridbg', null, h('div.bar', null, h('div.exam-id', { style: 'flex:1 1 220px' }, h('b.head', { style: 'font-size:17px' }, dl.de.ten), h('div.s13', { style: 'color:#A8CDD1' }, dl.ten + '. ', baoLuu)), tabs, dongHo, h('div.cum.exam-ctl', null, h('button.btn.amber', { type: 'button', onclick: hoiNop }, 'Nộp bài')))), than, duoi);
    mo(o);
    document.addEventListener('visibilitychange', () => { if (document.hidden && !dangNop) { roi++; canGui = true; gui(dl.luu, goi(), { keepalive: true }).catch(() => {}); } });
    addEventListener('pagehide', () => { if (canGui && !dangNop) gui(dl.luu, goi(), { keepalive: true }).catch(() => {}); });
    if (canGui) luu();
  }

  /* ===== Theo dõi buổi đang mở (giáo viên) ===== */
  function theoDoi(el) {
    setInterval(async () => {
      if (document.hidden || el.contains(document.activeElement)) return; // đang bấm nút thì không vẽ lại
      try {
        const r = await fetch(el.dataset.ktTheoDoi, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const j = await r.json();
        if (j.dong || r.status === 401) location.reload(); else if (j.html) el.innerHTML = j.html;
      } catch { /* mất mạng: lần sau thử lại */ }
    }, 5000);
  }

  /* ===== Chấm nốt bài viết còn chờ (giáo viên mở trang lớp) ===== */
  async function chamSot(el) {
    const { url } = el.dataset;
    let ket = 0;
    for (;;) {
      let j;
      try { j = await gui(url, {}); } catch { el.textContent = 'Mất kết nối lúc chấm bài viết. Tải lại trang để chấm tiếp.'; return; }
      if (!j.con) return location.reload();
      el.textContent = `AI đang chấm bài viết, còn ${j.con} bài. Bạn làm việc khác được.`;
      if (!j.xong && ++ket > 60) return;
      if (!j.xong) await new Promise((x) => setTimeout(x, 5000));
    }
  }

  const dl = $('#kt-dl');
  if (dl) manLam($('#kt-man'), JSON.parse(dl.textContent));
  $$('[data-kt-theo-doi]').forEach(theoDoi);
  $$('[data-kt-cham-sot]').forEach(chamSot);
  $$('[data-kt-cham]').forEach(async (x) => {
    for (let i = 0; i < 20; i++) {
      try { if ((await gui(x.dataset.ktCham, {})).xong) { if (x.dataset.lai) location.reload(); return; } } catch { return; }
      await new Promise((k) => setTimeout(k, 15000));
      if (!x.dataset.lai && i > 8) return; // phần còn lại do trang giáo viên chấm nốt
    }
  });
  $$('[data-kt-hoi]').forEach((f) => f.addEventListener('submit', (e) => { if (!confirm(f.dataset.ktHoi)) e.preventDefault(); }));
  $$('[data-kt-thu-tieng]').forEach((b) => { b.onclick = () => {
    const c = new (window.AudioContext || window.webkitAudioContext)();
    [523, 659, 784].forEach((f, i) => { const s = c.createOscillator(), g = c.createGain(); s.frequency.value = f; g.gain.value = 0.15; s.connect(g).connect(c.destination); s.start(c.currentTime + i * 0.3); s.stop(c.currentTime + i * 0.3 + 0.25); });
  }; });
})();

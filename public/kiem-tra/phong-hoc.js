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
    const the = (dl.de.thu_tu || ['H', 'L', 'S', 'G', 'W']).filter((t) => t === 'W' || dl.de.phan.some((p) => p.the === t));
    const phan = (t) => dl.de.phan.filter((p) => p.the === t);
    const cau = (t) => phan(t).flatMap((p) => p.cau);
    const tong = (t) => (t === 'W' ? 1 : cau(t).length);
    const lam = (t) => (t === 'W' ? +!!viet.trim() : cau(t).filter((c) => (tl[c.n] || '').trim()).length);
    let o = the[0];
    TEN.G = dl.de.phan.some((p) => p.van_ban) ? 'Ngữ pháp' : 'Từ vựng'; // B1: Sprachbausteine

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
    const gio = h('span.t.num', null, Math.floor(Math.max(0, dl.con) / 60) + ':' + String(Math.max(0, Math.round(dl.con)) % 60).padStart(2, '0')), dongHo = h('div.timer', { role: 'timer', 'aria-label': 'Thời gian còn lại' }, icon('clock'), gio);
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
    const cauHoi = (x, tt = {}) => chu(x, 'div', { class: 'serif', style: 'font-size:17px', ...tt });
    const so = (c) => (soCau[c.n] = h('span.qn' + ((tl[c.n] || '').trim() ? '.done' : ''), null, c.n));
    const giay = (con) => h('div.pane-text.paper', { style: 'padding:22px 26px' }, con);
    const cot = (...con) => h('div.pane-q.card', { style: 'position:static;max-height:none' }, con);
    const oChu = (id, v, nhan) => h('input.input', { id, value: tl[v] || '', maxlength: 120, 'aria-label': nhan, autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', oninput: (e) => dat(v, e.target.value) });
    /** Chọn một chữ cái: nút bấm khi trả lời theo quảng cáo hoặc danh sách ngắn, bấm lại để bỏ */
    function chonChu(p, c) {
      const nutChu = [...p.lua_chon.map((x) => x[0]), ...(p.x ? ['x'] : [])].map((k) => h('button.opt.o-chu', { type: 'button', 'aria-pressed': tl[c.n] === k ? 'true' : 'false', onclick: () => {
        const v = tl[c.n] === k ? '' : k;
        nutChu.forEach((x) => x.setAttribute('aria-pressed', v && x.textContent === v ? 'true' : 'false'));
        dat(c.n, v);
        danhDau(p);
      } }, k));
      return h('div.opts', { role: 'group', 'aria-label': `Đáp án câu ${c.n}` }, nutChu);
    }
    function chonTu(p, c, goi, sau) {
      const el = h('select.optsel', { 'aria-label': `Đáp án câu ${c.n}`, onchange: () => { el.classList.toggle('done', !!el.value); dat(c.n, el.value); danhDau(p); sau && sau(); } },
        h('option', { value: '' }, goi), p.lua_chon.map((x) => h('option', { value: x[0] }, `${x[0]}  ${x[1]}`)));
      el.value = tl[c.n] || '';
      el.classList.toggle('done', !!el.value);
      return el;
    }
    /** Chữ cái đã dùng thì mờ đi. Vẫn chọn lại được. */
    const theChu = {};
    function danhDau(p) {
      const da = new Set(p.cau.map((c) => tl[c.n]));
      Object.entries(theChu[p.ma] || {}).forEach(([k, el]) => el.classList.toggle('da-dung', da.has(k)));
    }
    function luaChonChu(p, ve) {
      theChu[p.ma] = {};
      const o = p.lua_chon.map((x) => (theChu[p.ma][x[0]] = ve(x)));
      danhDau(p);
      return o;
    }
    function hang(p, c) {
      return h('div.qrow', null, so(c), h('div', { style: 'display:grid;gap:10px;flex:1;min-width:0' }, cauHoi(c.hoi), p.kieu === 'chu' ? chonChu(p, c) : luaChon(p, c)));
    }
    function viDu(p) {
      const v = p.vi_du;
      if (!v) return null;
      const ten = p.kieu === 'chu' ? `${v.mau}) ${(p.lua_chon.find((x) => x[0] === v.mau) || [])[1]}` : p.kieu === 'dien' ? v.mau
        : v.mau === '+' ? 'richtig (+)' : v.mau === '–' ? 'falsch (–)' : v.mau + ') ' + [].concat(v.chon['abc'.indexOf(v.mau)])[0];
      return h('div.vi-du', null, h('b', null, 'Beispiel: '), v.bai_doc ? `„${v.bai_doc}“ ` : '', chu(v.hoi), ' → ', h('b', null, ten));
    }
    /** Bài điền chỗ trống: chữ đã chọn hiện ngay trong bài */
    function baiKhuyet(p, dau) {
      const o = {}, tu = (n) => { const c = p.cau.find((x) => x.n === n), v = tl[n]; return !v ? '' : p.kieu === 'chu' ? (p.lua_chon.find((x) => x[0] === v) || [])[1] : c.chon['abc'.indexOf(v)]; };
      const dien = (n) => { const t = tu(n); o[n].className = 'gap' + (t ? ' filled' : ''); o[n].lastChild.textContent = t || '\u00a0'; };
      const van = p.van_ban.split(/(\[\[\d+\]\])/).map((x) => {
        const m = x.match(/^\[\[(\d+)\]\]$/);
        if (!m) return chu(x);
        const n = +m[1];
        o[n] = h('button.gap', { type: 'button', 'aria-label': `Chỗ trống ${n}`, onclick: () => { const r = soCau[n].closest('.qrow'); r.scrollIntoView({ block: 'center', behavior: 'smooth' }); (r.querySelector('select, .opt') || r).focus({ preventScroll: true }); } }, h('span.gn.num', null, n), h('span'));
        dien(n);
        return o[n];
      });
      const ds = p.cau.map((c) => {
        const r = h('div.qrow', { style: 'align-items:center' }, so(c), p.kieu === 'chu' ? chonTu(p, c, 'Chọn từ…', () => dien(c.n)) : luaChon(p, c));
        r.addEventListener('click', () => dien(c.n));
        return r;
      });
      return [h('div.card.cot-mot', null, dau), h('div.pane-text.paper', { style: 'padding:22px 26px;line-height:2.1' }, van),
        h('div.pane-q.card', null, p.kieu === 'chu' && h('div.kho-tu', null, luaChonChu(p, (x) => h('span.chip.gray', null, h('b', null, x[0]), ' ' + x[1]))), ds)];
    }
    function khoiPhan(p) {
      const dau = h('div.phan-dau', null, h('p.serif', { style: 'font-style:italic;font-size:16px' }, p.huong_dan), p.dan && h('p.serif', { style: 'font-size:17px;font-weight:600;margin-top:6px' }, p.dan));
      if (p.van_ban) return baiKhuyet(p, dau);
      if (p.o) { // biểu mẫu
        return [giay(chu(p.bai_doc)), h('div.pane-q.card', null, h('div.phan-dau', null, h('p.serif', { style: 'font-style:italic;font-size:16px' }, p.huong_dan), h('h2.h18', { style: 'margin-top:6px' }, p.ten_mau)), h('div.form2', null, p.o.map(([ten, v]) => (typeof v === 'number'
          ? h('div.field', null, h('label.serif', { for: 'o' + v }, `${v}. ${ten}`), oChu('o' + v, v))
          : h('div.field', null, h('span.serif', null, ten), h('b.serif', null, v))))))];
      }
      if (p.kieu === 'dien') { // nghe rồi điền vào ghi chú
        return [h('div.card.cot-mot', null, dau, viDu(p), p.cau.map((c) => h('div.qrow', null, so(c), h('div.ghi-chu.serif', null, h('b', null, c.ghi_chu[0]), c.ghi_chu.slice(1).map((x) => h('span', null, x)),
          h('label', { for: 'o' + c.n }, c.o + (/\?$/.test(c.o) ? '' : ':')), oChu('o' + c.n, c.n)))))];
      }
      if (p.kieu === 'chu' && p.lua_chon[0][2]) { // tìm quảng cáo cho từng tình huống
        return [h('div.card.cot-mot', null, dau, viDu(p)), h('div.pane-text.luoi-qc', null, luaChonChu(p, (x) => h('article.ad', null, h('span.adkey', null, x[0]), h('div', { style: 'min-width:0' }, x[1] && chu(x[1], 'h4'), chu(x[2], 'p'))))),
          h('div.pane-q.card', null, p.cau.map((c) => hang(p, c)))];
      }
      if (p.the === 'L' && p.kieu === 'chu') { // tìm tiêu đề cho từng văn bản
        return [h('div.card.cot-mot', null, dau), h('div.pane-text', { style: 'display:grid;gap:14px' }, p.cau.map((c) => h('article.paper', { style: 'padding:18px 22px' },
          h('div.cum', { style: 'margin-bottom:8px;font-family:var(--f-ui)' }, so(c), chonTu(p, c, 'Chọn tiêu đề…')), cauHoi(c.hoi)))),
          h('div.pane-q.card', null, luaChonChu(p, (x) => h('div.qrow', { style: 'padding:10px 14px' }, h('span.adkey', null, x[0]), h('span.serif', null, x[1]))))];
      }
      if (p.kieu === 'chu') { // nghe rồi nối người với việc
        return [h('div.card.cot-mot', null, dau, viDu(p)), h('div.pane-text.card', null, p.cau.map((c) => hang(p, c))),
          h('div.pane-q.card', null, luaChonChu(p, (x) => h('div.qrow', { style: 'padding:10px 14px' }, h('span.adkey', null, x[0]), h('span.serif', null, x[1]))))];
      }
      if (p.bang) {
        return [h('div.card.cot-mot', null, dau, viDu(p)), giay([h('h3', { style: 'font-family:var(--f-serif);font-size:20px;margin-bottom:8px' }, p.bang.ten), h('dl.tang', null, p.bang.hang.flatMap(([t, x]) => [h('dt', null, t), h('dd', null, x)]))]), cot(p.cau.map((c) => hang(p, c)))];
      }
      const doc = [...new Set(p.cau.map((c) => c.bai_doc).filter(Boolean))];
      if (!doc.length) return [h('div.card.cot-mot', null, dau, viDu(p), p.cau.map((c) => hang(p, c)))];
      return [h('div.card.cot-mot', null, dau, viDu(p)), ...doc.flatMap((x) => {
        const ds = p.cau.filter((c) => c.bai_doc === x);
        return [giay([ds[0].noi && h('p.muted.s14', { style: 'font-family:var(--f-ui);font-weight:600;margin-bottom:4px' }, ds[0].noi), chu(x, 'div')]), cot(ds.map((c) => hang(p, c)))];
      })];
    }
    function phanViet() {
      const v = dl.de.viet;
      const oViet = h('textarea.letter', { id: 'kt-viet', style: 'min-height:300px', spellcheck: 'false', autocapitalize: 'off', autocomplete: 'off', maxlength: 6000, 'aria-label': 'Bài viết', value: viet, oninput: (e) => { viet = e.target.value; dem(); doi(); } });
      const soTu = h('p.muted.s14.num', { style: 'margin-top:6px' }), dem = () => { soTu.textContent = `${(viet.match(/\S+/g) || []).length} từ`; };
      dem();
      return [giay([v.vor && chu(v.vor, 'p'), v.brief && chu(v.brief, 'div', { class: 'thu-den' }), chu(v.de, 'p'), h('ul', { style: 'margin:12px 0 0;padding-left:20px' }, v.y.map((x) => chu(x, 'li')))]),
        h('div.pane-q', { style: 'flex:1 1 560px;max-height:none;overflow:visible;position:static' }, oViet, soTu)];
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
      const cs = t === 'W' ? [] : cau(t); // số câu tính theo đề và file nghe, nên phần đầu tiên không phải lúc nào cũng bắt đầu từ 1
      const dai = cs.length ? [h('p.muted.s14.cot-mot.dai-cau', null, `Phần ${TEN[t]}: câu ${cs[0].n} đến ${cs[cs.length - 1].n}` + (t === 'H' ? ', đúng số đọc trong bài nghe.' : '.'))] : [];
      than.replaceChildren(...dai, ...(t === 'H' ? [h('div.card.cot-mot', null, mayNghe)] : []), ...(t === 'W' ? phanViet() : phan(t).map((p) => h('div.khoi', null, khoiPhan(p)))));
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

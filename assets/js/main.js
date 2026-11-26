/* =====================================================================
   VILLA NILA · client-side behaviour
   Vanilla JS · no dependencies
   ===================================================================== */
(function () {
  'use strict';

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------------------------------------------------------
   | 1. Header: solid on scroll
   --------------------------------------------------------------- */
  const head = $('#siteHead');
  if (head && !head.classList.contains('is-solid')) {
    const onScroll = () => head.classList.toggle('is-solid', window.scrollY > 60);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------------------------------------------------------------
   | 2. Mobile drawer
   --------------------------------------------------------------- */
  const burger = $('#burger');
  if (burger) {
    const setOpen = (open) => {
      document.body.classList.toggle('nav-open', open);
      burger.setAttribute('aria-expanded', String(open));
      document.body.style.overflow = open ? 'hidden' : '';
    };
    burger.addEventListener('click', () => setOpen(!document.body.classList.contains('nav-open')));
    $$('#drawer a').forEach(a => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
  }

  /* ---------------------------------------------------------------
   | 3. Scroll reveal
   --------------------------------------------------------------- */
  const reveals = $$('.reveal');
  if (reveals.length) {
    if (reduceMotion || !('IntersectionObserver' in window)) {
      reveals.forEach(el => el.classList.add('is-in'));
    } else {
      const io = new IntersectionObserver((entries) => {
        entries.forEach(en => {
          if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
      reveals.forEach(el => io.observe(el));
    }
  }

  /* ---------------------------------------------------------------
   | 4. Lightbox gallery
   --------------------------------------------------------------- */
  const lightbox = $('#lightbox');
  if (lightbox) {
    const img = $('img', lightbox);
    const close = () => { lightbox.classList.remove('is-open'); document.body.style.overflow = ''; };
    $$('.gallery figure, [data-lightbox]').forEach(fig => {
      fig.addEventListener('click', () => {
        const src = fig.dataset.src || $('img', fig)?.src;
        if (!src) return;
        img.src = src;
        img.alt = $('img', fig)?.alt || '';
        lightbox.classList.add('is-open');
        document.body.style.overflow = 'hidden';
      });
    });
    lightbox.addEventListener('click', (e) => { if (e.target === lightbox || e.target.id === 'lightboxClose') close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
  }

  /* ---------------------------------------------------------------
   | 5. Date helpers + booking calculator
   --------------------------------------------------------------- */
  const today = new Date();
  const iso = (d) => d.toISOString().slice(0, 10);
  const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };

  // Prevent past dates everywhere
  $$('input[type="date"]').forEach(inp => {
    if (!inp.min) inp.min = iso(today);
    if (inp.dataset.checkout) {
      const inId = inp.dataset.checkin;
      const inEl = inId ? document.getElementById(inId) : null;
      const sync = () => {
        if (inEl && inEl.value) {
          const next = iso(addDays(new Date(inEl.value), 1));
          inp.min = next;
          if (inp.value && inp.value <= inEl.value) inp.value = next;
        }
      };
      sync();
      if (inEl) inEl.addEventListener('change', sync);
    }
  });

  /* --- The booking form page (booking.php) --- */
  const calc = $('#calc');
  if (calc) {
    const base = parseFloat(calc.dataset.price || '0');
    const peak = parseFloat(calc.dataset.peakRate || '0.15');
    const taxRate = parseFloat(calc.dataset.tax || '0');
    const inEl = $('#check_in'), outEl = $('#check_out'), guestsEl = $('#guests');
    const maxGuests = parseInt(calc.dataset.maxGuests || '9', 10);

    const isPeak = (isoDate) => {
      const md = isoDate.slice(5); // MM-DD
      return (md >= '12-15' || md <= '01-15') || (md >= '04-10' && md <= '04-20');
    };

    const setText = (sel, txt) => { const el = $(sel); if (el) el.textContent = txt; };
    const fmt = (n) => '$' + n.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });

    const render = () => {
      const ci = inEl?.value, co = outEl?.value;
      if (!ci || !co) {
        setText('[data-calc="nights"]', '—');
        setText('[data-calc="subtotal"]', '—');
        setText('[data-calc="total"]', '—');
        return;
      }
      const d1 = new Date(ci), d2 = new Date(co);
      const nights = Math.round((d2 - d1) / 86400000);
      if (nights < 1) {
        setText('[data-calc="nights"]', '0');
        setText('[data-calc="total"]', fmt(0));
        return;
      }
      let subtotal = 0, peakNights = 0;
      for (let i = 0; i < nights; i++) {
        const night = iso(addDays(d1, i));
        if (isPeak(night)) { peakNights++; subtotal += base * (1 + peak); }
        else { subtotal += base; }
      }
      const tax = subtotal * taxRate;
      const total = subtotal + tax;
      setText('[data-calc="nights"]', nights + (nights === 1 ? ' night' : ' nights'));
      setText('[data-calc="subtotal"]', fmt(Math.round(subtotal)));
      setText('[data-calc="taxRow"]', fmt(Math.round(tax)));
      setText('[data-calc="total"]', fmt(Math.round(total)));
      const peakBox = $('[data-calc="peakbox"]');
      if (peakBox) {
        peakBox.style.display = peakNights > 0 ? 'flex' : 'none';
        const ps = $('[data-calc="peakNights"]');
        if (ps) ps.textContent = peakNights + (peakNights === 1 ? ' night falls' : ' nights fall');
      }
      const summaryDates = $('[data-calc="dates"]');
      if (summaryDates) {
        const opts = { day: 'numeric', month: 'short', year: 'numeric' };
        summaryDates.textContent = d1.toLocaleDateString('en-GB', opts) + ' → ' + d2.toLocaleDateString('en-GB', opts);
      }
      // keep a hidden field in sync for server-side trust (server recalculates anyway)
      const hidden = $('#total_preview');
      if (hidden) hidden.value = total.toFixed(2);
    };

    [inEl, outEl].forEach(el => el?.addEventListener('change', render));
    render();

    // guest count vs capacity
    if (guestsEl && maxGuests) {
      guestsEl.addEventListener('change', () => {
        const v = parseInt(guestsEl.value, 10);
        const warn = $('#guestWarn');
        if (warn) warn.style.display = v > maxGuests ? 'block' : 'none';
      });
    }
  }

  /* ---------------------------------------------------------------
   | 6. Form validation (progressive enhancement)
   --------------------------------------------------------------- */
  const rules = {
    required: (v) => v.trim().length > 0,
    email: (v) => /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v.trim()),
    phone: (v) => /^[+()\d][\d\s\-()]{6,19}$/.test(v.trim()),
    min: (v, n) => v.trim().length >= parseInt(n, 10),
    password: (v) => /^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(v),
    date: (v) => !!v,
    number: (v) => /^\d+(\.\d+)?$/.test(v.trim()),
  };

  const validateField = (el) => {
    const row = el.closest('.form-row');
    if (!row || el.type === 'hidden') return true;
    let ok = true;
    const val = el.value ?? '';

    if (el.required && !rules.required(val)) ok = false;
    if (el.type === 'email' && val && !rules.email(val)) ok = false;
    if (el.dataset.rule && val) {
      const [name, arg] = el.dataset.rule.split(':');
      if (rules[name] && !rules[name](val, arg)) ok = false;
    }
    // date ordering
    if (el.dataset.checkout && val) {
      const inEl = document.getElementById(el.dataset.checkin);
      if (inEl && inEl.value && val <= inEl.value) ok = false;
    }
    // match another field (confirm password)
    if (el.dataset.match) {
      const other = document.getElementById(el.dataset.match);
      if (other && val !== other.value) ok = false;
    }

    row.classList.toggle('has-error', !ok);
    return ok;
  };

  $$('form[data-validate]').forEach((form) => {
    const fields = $$('input, select, textarea', form).filter(el =>
      el.type !== 'hidden' && el.type !== 'submit' && el.type !== 'button' && !el.disabled);

    fields.forEach(el => {
      el.addEventListener('blur', () => validateField(el));
      el.addEventListener('input', () => {
        if (el.closest('.form-row')?.classList.contains('has-error')) validateField(el);
      });
    });

    // password strength meter
    const pw = $('input[data-strength]', form);
    if (pw) {
      const meter = $('.pw-meter', form);
      pw.addEventListener('input', () => {
        const v = pw.value;
        let score = 0;
        if (v.length >= 8) score++;
        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
        if (/\d/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        if (meter) meter.dataset.score = String(Math.min(score, 4));
      });
    }

    // show/hide password
    $$('.pw-toggle', form).forEach(btn => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.target);
        if (!target) return;
        const show = target.type === 'password';
        target.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    });

    form.addEventListener('submit', (e) => {
      let firstBad = null;
      fields.forEach(el => {
        const ok = validateField(el);
        if (!ok && !firstBad) firstBad = el;
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus({ preventScroll: false });
        firstBad.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
      } else {
        const btn = $('button[type="submit"]', form);
        if (btn) { btn.dataset.label = btn.textContent; btn.textContent = 'Please wait…'; btn.disabled = true; }
      }
    });
  });

  /* ---------------------------------------------------------------
   | 7. Admin: confirm destructive actions
   --------------------------------------------------------------- */
  $$('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
      if (!window.confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  /* ---------------------------------------------------------------
   | 8. Auto-dismiss flash messages
   --------------------------------------------------------------- */
  $$('.alert[role="status"]').forEach((el) => {
    setTimeout(() => {
      el.style.transition = 'opacity .6s, transform .6s, margin .6s, max-height .6s';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-8px)';
    }, 6500);
  });

  /* ---------------------------------------------------------------
   | 9. "Show password" fallback for accessibility — keyboard nav on drop
   --------------------------------------------------------------- */
  $$('.head-user__toggle').forEach(t => {
    t.addEventListener('click', () => {
      const drop = t.parentElement.querySelector('.head-drop');
      if (!drop) return;
      const open = drop.style.visibility === 'visible';
      drop.style.visibility = open ? '' : 'visible';
      drop.style.opacity = open ? '' : '1';
      drop.style.transform = open ? '' : 'none';
    });
  });
})();

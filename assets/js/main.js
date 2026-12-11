/* =====================================================================
   MAISON HÉRITAGE — Interactions & animations (JavaScript natif, sans dépendance)
   ===================================================================== */
(() => {
    'use strict';

    window.__mh = true;
    const root = document.documentElement;
    root.classList.remove('no-js');
    root.classList.add('js');

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const $  = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
    const wait = (ms) => new Promise((r) => setTimeout(r, reduced.matches ? 0 : ms));

    /* ---------------------------------------------------------------
       1. Transitions entre les pages (fondu + barre de progression)
       --------------------------------------------------------------- */
    const bar = document.createElement('div');
    bar.className = 'nav-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.prepend(bar);

    const internal = (a) =>
        a.origin === location.origin && !a.hasAttribute('download') &&
        (!a.target || a.target === '_self') && !a.hasAttribute('data-no-transition');

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a || !internal(a)) return;
        if (a.getAttribute('href').startsWith('#')) return;
        if (a.pathname === location.pathname && a.search === location.search && a.hash) return;
        if (a.hasAttribute('data-close') || a.hasAttribute('data-confirm')) return;

        e.preventDefault();
        root.classList.add('is-leaving');
        const href = a.href;
        setTimeout(() => { location.href = href; }, reduced.matches ? 0 : 230);
    });

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            root.classList.remove('is-leaving');
            $$('.btn.is-loading').forEach((b) => b.classList.remove('is-loading'));
        }
    });

    /* ---------------------------------------------------------------
       2. Apparition progressive au défilement
       --------------------------------------------------------------- */
    $$('[data-reveal-group]').forEach((group) => {
        const pas = Number(group.dataset.revealGroup) || 90;
        Array.from(group.children).forEach((child, i) => {
            if (!child.hasAttribute('data-reveal')) child.setAttribute('data-reveal', '');
            child.style.setProperty('--delay', `${Math.min(i, 8) * pas}ms`);
        });
    });
    $$('[data-reveal][data-delay]').forEach((el) => el.style.setProperty('--delay', `${el.dataset.delay}ms`));

    const revealables = $$('[data-reveal]');
    if ('IntersectionObserver' in window && !reduced.matches) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((en) => {
                if (!en.isIntersecting) return;
                en.target.classList.add('is-visible');
                io.unobserve(en.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        revealables.forEach((el) => io.observe(el));
    } else {
        revealables.forEach((el) => el.classList.add('is-visible'));
    }

    /* ---------------------------------------------------------------
       3. Compteurs animés
       --------------------------------------------------------------- */
    const format = (n, dec, suffix) =>
        new Intl.NumberFormat('fr-FR', { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(n) + (suffix || '');

    const animateCount = (el) => {
        const cible = parseFloat(el.dataset.count);
        if (Number.isNaN(cible)) return;
        const dec = Number(el.dataset.decimals || 0);
        const suffix = el.dataset.suffix || '';
        if (reduced.matches) { el.textContent = format(cible, dec, suffix); return; }
        const duree = 1100;
        const debut = performance.now();
        const tick = (t) => {
            const p = Math.min((t - debut) / duree, 1);
            const eased = 1 - Math.pow(1 - p, 4);
            el.textContent = format(cible * eased, dec, suffix);
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };
    const compteurs = $$('[data-count]');
    if ('IntersectionObserver' in window) {
        const ioC = new IntersectionObserver((entries) => {
            entries.forEach((en) => { if (en.isIntersecting) { animateCount(en.target); ioC.unobserve(en.target); } });
        }, { threshold: 0.4 });
        compteurs.forEach((c) => ioC.observe(c));
    } else compteurs.forEach(animateCount);

    // Graphiques : déclenchés à l'entrée dans l'écran
    const charts = $$('[data-chart]');
    if ('IntersectionObserver' in window) {
        const ioG = new IntersectionObserver((entries) => {
            entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('is-visible'); ioG.unobserve(en.target); } });
        }, { threshold: 0.25 });
        charts.forEach((c) => ioG.observe(c));
    } else charts.forEach((c) => c.classList.add('is-visible'));

    /* ---------------------------------------------------------------
       4. Images : squelette puis fondu à l'affichage
       --------------------------------------------------------------- */
    $$('.media img').forEach((img) => {
        const done = () => img.closest('.media')?.classList.add('is-loaded');
        if (img.complete) done(); else { img.addEventListener('load', done, { once: true }); img.addEventListener('error', done, { once: true }); }
    });

    /* ---------------------------------------------------------------
       5. Effet d'ondulation sur les boutons
       --------------------------------------------------------------- */
    document.addEventListener('pointerdown', (e) => {
        const btn = e.target.closest('.btn');
        if (!btn || reduced.matches || btn.classList.contains('is-loading')) return;
        const r = btn.getBoundingClientRect();
        const size = Math.max(r.width, r.height);
        const span = document.createElement('span');
        span.className = 'ripple';
        span.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - r.left - size / 2}px;top:${e.clientY - r.top - size / 2}px`;
        btn.appendChild(span);
        span.addEventListener('animationend', () => span.remove());
    });

    /* ---------------------------------------------------------------
       6. Formulaires : état « envoi en cours » + mot de passe visible
       --------------------------------------------------------------- */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-no-loading')) return;
        const btn = e.submitter && e.submitter.classList.contains('btn') ? e.submitter : $('button[type=submit].btn', form);
        if (btn) setTimeout(() => btn.classList.add('is-loading'), 0);
    });

    $$('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            btn.setAttribute('aria-pressed', String(show));
        });
    });

    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form && el.form.requestSubmit()));

    /* ---------------------------------------------------------------
       7. Notifications (toasts)
       --------------------------------------------------------------- */
    const dismissToast = (toast) => {
        if (toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), reduced.matches ? 0 : 350);
    };
    $$('.toast').forEach((toast, i) => {
        const timeout = toast.classList.contains('toast-error') ? 8000 : 5000;
        toast.style.setProperty('--toast-time', `${timeout}ms`);
        toast.style.animationDelay = `${i * 90}ms`;
        let timer = setTimeout(() => dismissToast(toast), timeout + i * 90);
        toast.addEventListener('mouseenter', () => { clearTimeout(timer); toast.querySelector('.toast-bar')?.style.setProperty('animation-play-state', 'paused'); });
        toast.addEventListener('mouseleave', () => { toast.querySelector('.toast-bar')?.style.setProperty('animation-play-state', 'running'); timer = setTimeout(() => dismissToast(toast), 2200); });
        toast.querySelector('.toast-close')?.addEventListener('click', () => dismissToast(toast));
    });

    /* ---------------------------------------------------------------
       8. Modales (rendues côté serveur) + boîte de confirmation
       --------------------------------------------------------------- */
    const focusables = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])';

    const openOverlay = (overlay) => {
        document.body.classList.add('modal-open');
        const target = $('[autofocus], input:not([type=hidden]), select, textarea', overlay) || $(focusables, overlay);
        setTimeout(() => target && target.focus({ preventScroll: true }), 120);
    };

    const closeOverlay = async (overlay, after) => {
        if (overlay.classList.contains('is-closing')) return;
        overlay.classList.add('is-closing');
        await wait(230);
        overlay.remove();
        if (!$('.modal-overlay')) document.body.classList.remove('modal-open');
        if (after) after();
    };

    // Retire les paramètres d'ouverture (?ajouter, ?modifier...) de l'URL sans recharger
    const nettoyerUrl = () => {
        const u = new URL(location.href);
        ['ajouter', 'modifier', 'supprimer', 'voir', 'encaisser', 'annuler'].forEach((p) => u.searchParams.delete(p));
        history.replaceState(null, '', u.pathname + (u.search || '') + u.hash);
    };

    $$('.modal-overlay[data-modal]').forEach(openOverlay);

    document.addEventListener('click', (e) => {
        const overlay = e.target.closest('.modal-overlay[data-modal]');
        if (!overlay) return;
        const closer = e.target.closest('[data-close]');
        if (closer || e.target === overlay) {
            e.preventDefault();
            closeOverlay(overlay, nettoyerUrl);
        }
    });

    document.addEventListener('keydown', (e) => {
        const overlay = $$('.modal-overlay').pop();
        if (!overlay) return;
        if (e.key === 'Escape') {
            if (overlay.hasAttribute('data-modal')) closeOverlay(overlay, nettoyerUrl);
            else overlay.querySelector('[data-cancel]')?.click();
        }
        if (e.key === 'Tab') { // piège le focus dans la modale
            const items = $$(focusables, overlay).filter((n) => n.offsetParent !== null);
            if (!items.length) return;
            const first = items[0], last = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const confirmDialog = ({ title, message, ok, danger, withReason }) => new Promise((resolve) => {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="cf-title">
                <div class="modal-body">
                    <div class="confirm-text">
                        <div class="confirm-icon ${danger ? '' : 'is-info'}">${danger ? '!' : '?'}</div>
                        <h3 id="cf-title">${esc(title)}</h3>
                        <p>${esc(message)}</p>
                    </div>
                    ${withReason ? '<div class="field" style="margin-top:18px"><label for="cf-reason">Motif (facultatif)</label><input id="cf-reason" type="text" maxlength="200" placeholder="Ex. demande du client"></div>' : ''}
                    <div class="modal-actions" style="justify-content:center">
                        <button type="button" class="btn" data-cancel>Annuler</button>
                        <button type="button" class="btn ${danger ? 'btn-danger' : 'btn-primary'}" data-ok>${esc(ok)}</button>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(overlay);
        document.body.classList.add('modal-open');
        const okBtn = $('[data-ok]', overlay);
        setTimeout(() => okBtn.focus(), 120);
        const end = (val, reason) => closeOverlay(overlay).then(() => resolve({ ok: val, reason }));
        okBtn.addEventListener('click', () => end(true, $('#cf-reason', overlay)?.value || ''));
        $('[data-cancel]', overlay).addEventListener('click', () => end(false));
        overlay.addEventListener('mousedown', (e) => { if (e.target === overlay) end(false); });
    });

    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirmed === '1') return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const res = await confirmDialog({
            title: form.dataset.confirmTitle || 'Confirmer l’action',
            message: form.dataset.confirm,
            ok: form.dataset.confirmOk || 'Confirmer',
            danger: form.dataset.confirmVariant !== 'info',
            withReason: form.hasAttribute('data-confirm-reason'),
        });
        if (!res.ok) return;
        if (form.hasAttribute('data-confirm-reason')) {
            const champ = form.querySelector('input[name=motif]');
            if (champ) champ.value = res.reason;
        }
        form.dataset.confirmed = '1';
        const btn = form.querySelector('button[type=submit]');
        if (btn) btn.classList.add('is-loading');
        form.submit();
    }, true);

    /* ---------------------------------------------------------------
       9. Navigation : menu mobile, barre latérale, menu utilisateur
       --------------------------------------------------------------- */
    const header = $('.site-header');
    const onScroll = () => {
        if (header) header.classList.toggle('is-scrolled', window.scrollY > 24);
        $$('[data-parallax]').forEach((el) => {
            if (reduced.matches) return;
            const y = Math.min(window.scrollY, 900);
            el.style.transform = `translate3d(0, ${y * 0.18}px, 0) scale(1.08)`;
        });
    };
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { onScroll(); ticking = false; });
    }, { passive: true });
    onScroll();

    const toggleBody = (cls, on) => document.body.classList.toggle(cls, on);

    $$('[data-toggle="nav"]').forEach((btn) => btn.addEventListener('click', () => {
        const open = !document.body.classList.contains('nav-open');
        toggleBody('nav-open', open);
        btn.setAttribute('aria-expanded', String(open));
    }));
    $$('.main-nav a').forEach((a) => a.addEventListener('click', () => toggleBody('nav-open', false)));

    $$('[data-toggle="sidebar"]').forEach((btn) => btn.addEventListener('click', () => toggleBody('sidebar-open', !document.body.classList.contains('sidebar-open'))));
    $$('[data-sidebar-close]').forEach((el) => el.addEventListener('click', () => toggleBody('sidebar-open', false)));

    $$('[data-dropdown]').forEach((dd) => {
        const trigger = $('[data-dropdown-trigger]', dd);
        trigger?.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = !dd.classList.contains('is-open');
            $$('[data-dropdown].is-open').forEach((o) => o.classList.remove('is-open'));
            dd.classList.toggle('is-open', open);
            trigger.setAttribute('aria-expanded', String(open));
        });
    });
    document.addEventListener('click', () => $$('[data-dropdown].is-open').forEach((d) => d.classList.remove('is-open')));
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        $$('[data-dropdown].is-open').forEach((d) => d.classList.remove('is-open'));
        toggleBody('nav-open', false);
        toggleBody('sidebar-open', false);
    });

    /* ---------------------------------------------------------------
       10. Onglets avec indicateur animé
       --------------------------------------------------------------- */
    $$('[data-tabs]').forEach((tabs) => {
        const boutons = $$('[data-tab]', tabs);
        const panneaux = $$('[data-panel]', tabs);
        const indicateur = $('.tab-indicator', tabs);
        const placer = (btn) => {
            if (!indicateur) return;
            indicateur.style.width = `${btn.offsetWidth}px`;
            indicateur.style.transform = `translateX(${btn.offsetLeft}px)`;
        };
        const activer = (nom) => {
            boutons.forEach((b) => {
                const actif = b.dataset.tab === nom;
                b.classList.toggle('is-active', actif);
                b.setAttribute('aria-selected', String(actif));
                if (actif) placer(b);
            });
            panneaux.forEach((p) => {
                const actif = p.dataset.panel === nom;
                p.hidden = !actif;
                if (actif) { p.classList.remove('tab-in'); void p.offsetWidth; p.classList.add('tab-in'); }
            });
        };
        boutons.forEach((b) => b.addEventListener('click', () => {
            activer(b.dataset.tab);
            history.replaceState(null, '', `#${b.dataset.tab}`);
        }));
        const depart = boutons.find((b) => `#${b.dataset.tab}` === location.hash) || boutons.find((b) => b.classList.contains('is-active')) || boutons[0];
        if (depart) activer(depart.dataset.tab);
        window.addEventListener('resize', () => { const a = boutons.find((b) => b.classList.contains('is-active')); if (a) placer(a); });
    });

    /* ---------------------------------------------------------------
       11. Formulaire de réservation : dates, nuits et total
       --------------------------------------------------------------- */
    $$('[data-booking]').forEach((box) => {
        const prix = parseFloat(box.dataset.prix);
        const occupees = JSON.parse(box.dataset.busy || '[]');
        const arr = $('[name=date_arrivee]', box);
        const dep = $('[name=date_depart]', box);
        const nuitsEl = $('[data-nuits]', box);
        const totalEl = $('[data-total]', box);
        const msg = $('[data-booking-msg]', box);
        const submit = $('[type=submit]', box.closest('form') || box);

        const iso = (d) => d.toISOString().slice(0, 10);
        const ajouter = (s, n) => { const d = new Date(s + 'T12:00:00'); d.setDate(d.getDate() + n); return iso(d); };
        const aujourdhui = iso(new Date(Date.now() - new Date().getTimezoneOffset() * 60000));
        arr.min = aujourdhui;

        const maj = () => {
            if (arr.value) {
                dep.min = ajouter(arr.value, 1);
                if (dep.value && dep.value <= arr.value) dep.value = ajouter(arr.value, 1);
            }
            let erreur = '';
            if (arr.value && dep.value) {
                const n = Math.round((new Date(dep.value) - new Date(arr.value)) / 86400000);
                if (n > 0) {
                    nuitsEl.textContent = `${n} nuit${n > 1 ? 's' : ''}`;
                    totalEl.textContent = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2 }).format(n * prix) + '\u00A0DH';
                    if (occupees.some((p) => arr.value < p.fin && dep.value > p.debut)) {
                        erreur = 'Cette chambre est déjà réservée sur une partie de ces dates.';
                    }
                }
            } else { nuitsEl.textContent = '—'; totalEl.textContent = '—'; }
            if (msg) { msg.textContent = erreur; msg.hidden = !erreur; }
            if (submit) submit.disabled = Boolean(erreur);
        };
        arr.addEventListener('change', maj);
        dep.addEventListener('change', maj);
        maj();
    });

    $$('input[type=date][data-min-today]').forEach((i) => {
        i.min = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    });


    /* Choix « client existant / nouveau client » */
    $$('[data-segment]').forEach((seg) => {
        const form = seg.closest('form');
        const maj = () => {
            const val = $('input:checked', seg)?.value;
            $$('[data-segment-panel]', form).forEach((p) => { p.hidden = p.dataset.segmentPanel !== val; });
        };
        seg.addEventListener('change', maj);
        maj();
    });

    // Paiement : pré-remplit le montant avec le solde de la réservation choisie
    $$('select[data-solde-target]').forEach((sel) => {
        const cible = document.getElementById(sel.dataset.soldeTarget);
        const sync = () => {
            const opt = sel.selectedOptions[0];
            if (!cible || !opt || !opt.dataset.solde) return;
            cible.value = opt.dataset.solde;
            cible.max = opt.dataset.solde;
        };
        sel.addEventListener('change', sync);
        if (sel.value) sync();
    });
})();

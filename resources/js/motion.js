/**
 * Motion WashGo — GSAP + ScrollTrigger + Lenis
 * ----------------------------------------------------------------
 *  1. Lenis        : smooth scroll (disinkronkan dengan ScrollTrigger lewat ticker GSAP)
 *  2. Judul        : h1/h2 muncul per kata saat di-scroll ke viewport
 *  3. Kartu        : animasi masuk berurutan (batch) + hover mengangkat
 * Semua dilewati bila pengguna memilih "kurangi gerakan" (prefers-reduced-motion).
 * Hanya aktif di landing page (<body data-motion="landing">). Dashboard & halaman lain
 * sengaja dibiarkan tanpa animasi (hanya hover CSS ringan pada kartu yang bisa diklik).
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

const CARD = '.card, .glass, .glass-strong, [data-motion-card], [data-enter]';
const HOVER = '.card, [data-motion-card]';
const HEADING = 'h1, h2, [data-split]';
// Bagian yang tidak ikut dianimasikan: navigasi, modal, toast, sambutan.
const SKIP = 'header, aside, nav, footer, [role="dialog"], [role="alertdialog"], .wg-modal-panel, .wg-toast, .wg-welcome-card, [data-no-motion]';

const SHADOW_REST = '0 1px 2px 0 rgb(0 0 0 / 0.05)';
const SHADOW_HOVER = '0 14px 30px -14px rgba(14, 116, 144, 0.38)';

const isVisible = (el) => el.getClientRects().length > 0;

export function initMotion() {
    if (document.body.dataset.motion !== 'landing') return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    try {
        gsap.registerPlugin(ScrollTrigger);
        const lenis = initLenis();
        scan();
        initHover();
        // Posisi trigger dihitung ulang setelah font web selesai dimuat (mengubah tinggi halaman).
        document.fonts?.ready.then(() => ScrollTrigger.refresh());
        window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
        window.wgLenis = lenis;
    } catch (err) {
        console.error('Motion dinonaktifkan:', err);
    }
}

// ---------------------------------------------------------------- Lenis
function initLenis() {
    const lenis = new Lenis({
        duration: 1.1,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        allowNestedScroll: true,
    });

    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    // Tautan anchor di halaman yang sama (mis. Landing -> #layanan) ikut meluncur halus.
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href*="#"]');
        if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
        const url = new URL(a.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname || url.search !== window.location.search) return;
        if (url.hash.length < 2) return;
        const target = document.getElementById(decodeURIComponent(url.hash.slice(1)));
        // Panel dashboard (tab lewat hash) tidak di-scroll; biarkan Alpine yang menanganinya.
        if (!target || !isVisible(target) || target.getAttribute('role') === 'tabpanel') return;
        e.preventDefault();
        lenis.scrollTo(target, { offset: -84 });
        history.pushState(null, '', url.hash);
    });

    return lenis;
}

// ------------------------------------------------------- Judul per kata
function splitWords(heading) {
    const words = [];
    const walk = (node, inGradient) => {
        [...node.childNodes].forEach((child) => {
            if (child.nodeType === Node.TEXT_NODE) {
                const frag = document.createDocumentFragment();
                child.textContent.split(/(\s+)/).forEach((part) => {
                    if (!part) return;
                    if (/^\s+$/.test(part)) { frag.append(' '); return; }
                    const mask = document.createElement('span');
                    mask.className = 'wg-w';
                    mask.setAttribute('aria-hidden', 'true');
                    const word = document.createElement('span');
                    // bg-clip-text pada induk tidak menjalar ke inline-block, jadi kata diberi gradien sendiri.
                    word.className = 'wg-wi' + (inGradient ? ' gradient-text' : '');
                    word.textContent = part;
                    mask.append(word);
                    frag.append(mask);
                    words.push(word);
                });
                child.replaceWith(frag);
            } else if (child.nodeType === Node.ELEMENT_NODE && child.tagName !== 'BR') {
                walk(child, inGradient || child.classList.contains('gradient-text'));
            }
        });
    };
    walk(heading, heading.classList.contains('gradient-text'));
    return words;
}

function animateHeading(heading) {
    // Judul dinamis (diisi Alpine) dilewati agar teksnya tidak rusak.
    if (heading.matches('[x-text], [x-html]') || heading.querySelector('[x-text], [x-html]')) return;
    const label = heading.textContent.replace(/\s+/g, ' ').trim();
    if (!label) return;

    const words = splitWords(heading);
    if (!words.length) return;
    heading.setAttribute('aria-label', label);

    gsap.set(words, { yPercent: 115, opacity: 0 });
    ScrollTrigger.create({
        trigger: heading,
        start: 'top 88%',
        once: true,
        onEnter: () => gsap.to(words, {
            yPercent: 0,
            opacity: 1,
            duration: 0.85,
            ease: 'power3.out',
            stagger: 0.07,
            clearProps: 'opacity,transform',
        }),
    });
}

// ------------------------------------------------------- Kartu (masuk)
function animateCards(cards) {
    cards.forEach((el) => { el.style.animation = 'none'; });   // matikan fade-up CSS .wg-enter agar tidak bentrok
    gsap.set(cards, { autoAlpha: 0, y: 42, scale: 0.97 });

    ScrollTrigger.batch(cards, {
        start: 'top 92%',
        once: true,
        batchMax: 6,
        interval: 0.08,
        onEnter: (batch) => gsap.to(batch, {
            autoAlpha: 1,
            y: 0,
            scale: 1,
            duration: 0.75,
            ease: 'power3.out',
            stagger: 0.09,
            clearProps: 'opacity,visibility,transform',
        }),
    });
}

/** Cari elemen baru yang terlihat dan belum dianimasikan (dipanggil saat awal & saat panel tab dibuka). */
function scan() {
    const root = document.body;

    const headings = [...root.querySelectorAll(HEADING)]
        .filter((h) => !h.dataset.wgDone && !h.closest(SKIP) && isVisible(h));
    headings.forEach((h) => { h.dataset.wgDone = '1'; animateHeading(h); });

    const cards = [...root.querySelectorAll(CARD)].filter((el) =>
        !el.dataset.wgDone
        && !el.closest(SKIP)
        && isVisible(el)
        && ! el.parentElement?.closest(CARD)   // hanya kartu terluar; kartu di dalamnya ikut induknya
    );
    cards.forEach((el) => { el.dataset.wgDone = '1'; });
    if (cards.length) animateCards(cards);

    ScrollTrigger.refresh();
}

// ------------------------------------------------------- Kartu (hover)
function liftable(card) {
    // Kartu berisi tabel/form/peta tidak ikut terangkat (mengganggu saat mengisi atau menggulir).
    return !card.querySelector('table, form, textarea, input, select, .leaflet-container');
}

function initHover() {
    document.addEventListener('pointerover', (e) => {
        if (e.pointerType !== 'mouse') return;
        const card = e.target.closest(HOVER);
        if (!card || card.contains(e.relatedTarget) || !liftable(card)) return;
        gsap.to(card, { y: -5, boxShadow: SHADOW_HOVER, duration: 0.35, ease: 'power2.out', overwrite: 'auto' });
    });

    document.addEventListener('pointerout', (e) => {
        if (e.pointerType !== 'mouse') return;
        const card = e.target.closest(HOVER);
        if (!card || card.contains(e.relatedTarget) || !liftable(card)) return;
        gsap.to(card, {
            y: 0,
            boxShadow: SHADOW_REST,
            duration: 0.45,
            ease: 'power3.out',
            overwrite: 'auto',
            onComplete: () => gsap.set(card, { clearProps: 'y,boxShadow,transform' }),
        });
    });
}

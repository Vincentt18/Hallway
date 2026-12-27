import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

// Animate only what is on this page: GSAP warns in the console about selectors that match
// nothing (the login page has no feed, for example).
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const present = (selector) => document.querySelectorAll(selector).length > 0;

export function pageEnter(selector = '[data-page-enter]') {
    if (calm() || !present(selector)) return;

    gsap.fromTo(
        selector,
        { opacity: 0, y: 18 },
        { opacity: 1, y: 0, duration: 0.55, stagger: 0.08, ease: 'power2.out' },
    );
}

export function feedEnter(selector = '[data-feed-item]') {
    if (calm() || !present(selector)) return;

    gsap.from(selector, {
        opacity: 0,
        y: 24,
        duration: 0.45,
        stagger: 0.06,
        ease: 'power2.out',
    });
}

export function heartPop(element) {
    if (!element || calm()) return;

    gsap.fromTo(element, { scale: 0.75 }, {
        scale: 1,
        duration: 0.35,
        ease: 'back.out(2.5)',
    });
}

export function toastIn(element) {
    if (!element || calm()) return;

    gsap.fromTo(
        element,
        { opacity: 0, x: 40 },
        { opacity: 1, x: 0, duration: 0.35, ease: 'power2.out' },
    );
}

export function revealFeatures(selector = '[data-scroll-reveal]') {
    if (calm() || !present(selector)) return;

    gsap.utils.toArray(selector).forEach((element) => {
        gsap.from(element, {
            opacity: 0,
            y: 30,
            duration: 0.65,
            ease: 'power2.out',
            scrollTrigger: { trigger: element, start: 'top 85%', once: true },
        });
    });
}

export function notificationShake(selector = '[data-notification-bell]') {
    if (calm() || !present(selector)) return;
    gsap.fromTo(selector, { rotation: -5 }, {
        rotation: 5,
        duration: 0.08,
        repeat: 5,
        yoyo: true,
        ease: 'power1.inOut',
        clearProps: 'rotation',
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => pageEnter());
} else {
    pageEnter();
}

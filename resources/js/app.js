function clamp(v, min = 0, max = 1) {
    return Math.min(max, Math.max(min, v));
}

function mapRange(value, inMin, inMax, outMin, outMax) {
    const t = clamp((value - inMin) / (inMax - inMin), 0, 1);
    return outMin + t * (outMax - outMin);
}

function initKoraAnimations() {
    // 1. IntersectionObserver for scroll reveals & animated bars
    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const delay = el.dataset.revealDelay || '0';
                    el.style.transitionDelay = `${delay}ms`;
                    el.classList.add('is-visible');
                    revealObserver.unobserve(el);
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -60px 0px' }
    );

    document.querySelectorAll('[data-reveal]').forEach((el) => revealObserver.observe(el));

    const barObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    el.style.width = el.dataset.barTarget;
                    barObserver.unobserve(el);
                }
            });
        },
        { threshold: 0.25 }
    );

    document.querySelectorAll('[data-bar-target]').forEach((el) => barObserver.observe(el));

    // 2. Scroll-scrubbing choreography (Hero -> Problem + Before/After Comparison)
    const heroTrack = document.querySelector('[data-kora-hero]');
    const compareTrack = document.querySelector('[data-kora-compare]');

    if (!heroTrack && !compareTrack) return;

    const heroContent = heroTrack?.querySelector('[data-hero-content]');
    const heroDarkOverlay = heroTrack?.querySelector('[data-hero-dark-overlay]');
    const heroBlurOverlay = heroTrack?.querySelector('[data-hero-blur-overlay]');
    const problemWrap = heroTrack?.querySelector('[data-problem-wrap]');
    const scrubWords = heroTrack ? Array.from(heroTrack.querySelectorAll('[data-scrub-word]')) : [];

    const compareBefore = compareTrack?.querySelector('[data-compare-before]');
    const compareAfter = compareTrack?.querySelector('[data-compare-after]');

    let ticking = false;

    function updateScrollAnimations() {
        ticking = false;
        const vh = window.innerHeight || 800;

        // A. Hero -> Problem Scrub
        if (heroTrack) {
            const rect = heroTrack.getBoundingClientRect();
            const scrollable = Math.max(1, heroTrack.offsetHeight - vh);
            const progress = clamp(-rect.top / scrollable, 0, 1);

            if (heroContent) {
                const opacity = mapRange(progress, 0.0, 0.22, 1, 0);
                const y = mapRange(progress, 0.0, 0.26, 0, -100);
                heroContent.style.opacity = opacity.toFixed(3);
                heroContent.style.transform = `translate3d(0, ${y.toFixed(1)}px, 0)`;
                heroContent.style.pointerEvents = progress > 0.2 ? 'none' : 'auto';
            }

            if (heroDarkOverlay) {
                heroDarkOverlay.style.opacity = mapRange(progress, 0.06, 0.28, 0, 0.52).toFixed(3);
            }

            if (heroBlurOverlay) {
                heroBlurOverlay.style.opacity = mapRange(progress, 0.06, 0.28, 0, 1).toFixed(3);
            }

            if (problemWrap) {
                let pOpacity = 0;
                let pScale = 0.96;
                if (progress < 0.28) {
                    pOpacity = mapRange(progress, 0.16, 0.28, 0, 1);
                    pScale = mapRange(progress, 0.16, 0.28, 0.96, 1);
                } else if (progress <= 0.86) {
                    pOpacity = 1;
                    pScale = 1;
                } else {
                    pOpacity = mapRange(progress, 0.86, 0.98, 1, 0);
                    pScale = mapRange(progress, 0.86, 0.98, 1, 1.04);
                }
                problemWrap.style.opacity = pOpacity.toFixed(3);
                problemWrap.style.transform = `scale(${pScale.toFixed(3)})`;
            }

            const total = scrubWords.length;
            scrubWords.forEach((word, index) => {
                const start = 0.26 + (index / total) * 0.46;
                const end = start + (1 / total) * 0.46 * 0.9;
                const wOpacity = mapRange(progress, start, end, 0.18, 1);
                const wBlur = mapRange(progress, start, end, 3.5, 0);
                word.style.opacity = wOpacity.toFixed(3);
                word.style.filter = `blur(${wBlur.toFixed(2)}px)`;
            });
        }

        // B. Comparison Before/After Stacking
        if (compareTrack) {
            const rect = compareTrack.getBoundingClientRect();
            const scrollable = Math.max(1, compareTrack.offsetHeight - vh);
            const progress = clamp(-rect.top / scrollable, 0, 1);

            if (compareBefore) {
                const scale = mapRange(progress, 0.28, 0.75, 1, 0.95);
                compareBefore.style.transform = `scale(${scale.toFixed(4)})`;
            }

            if (compareAfter) {
                const yPct = mapRange(progress, 0.22, 0.74, 115, 0);
                compareAfter.style.transform = `translate3d(0, ${yPct.toFixed(2)}%, 0)`;
            }
        }
    }

    function onScroll() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(updateScrollAnimations);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    updateScrollAnimations();
}

document.addEventListener('DOMContentLoaded', initKoraAnimations);
document.addEventListener('livewire:navigated', initKoraAnimations);

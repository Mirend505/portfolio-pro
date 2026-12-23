import gsap from 'gsap';
import ScrollTrigger from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const header = document.querySelector('[data-header]');
const menuToggle = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-menu]');

const updateHeader = () => {
    header?.classList.toggle('is-scrolled', window.scrollY > 24);
};

updateHeader();
window.addEventListener('scroll', updateHeader, { passive: true });

menuToggle?.addEventListener('click', () => {
    const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.setAttribute('aria-expanded', String(!isOpen));
    menu?.classList.toggle('is-open', !isOpen);
});

menu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
        menuToggle?.setAttribute('aria-expanded', 'false');
        menu.classList.remove('is-open');
    });
});

const adminApp = document.querySelector('[data-admin-app]');
const adminMenuToggle = document.querySelector('[data-admin-menu-toggle]');
const adminBackdrop = document.querySelector('[data-admin-backdrop]');
const adminSidebar = document.querySelector('.admin-sidebar');

const closeAdminNavigation = () => {
    adminApp?.classList.remove('is-nav-open');
    adminMenuToggle?.setAttribute('aria-expanded', 'false');
    adminMenuToggle?.setAttribute('aria-label', 'Ouvrir la navigation');
    document.body.classList.remove('admin-nav-open');
};

adminMenuToggle?.addEventListener('click', () => {
    const isOpen = adminMenuToggle.getAttribute('aria-expanded') === 'true';
    adminApp?.classList.toggle('is-nav-open', !isOpen);
    adminMenuToggle.setAttribute('aria-expanded', String(!isOpen));
    adminMenuToggle.setAttribute('aria-label', isOpen ? 'Ouvrir la navigation' : 'Fermer la navigation');
    document.body.classList.toggle('admin-nav-open', !isOpen);

    if (!isOpen) {
        adminSidebar?.querySelector('a')?.focus();
    }
});

adminBackdrop?.addEventListener('click', closeAdminNavigation);
adminSidebar?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', closeAdminNavigation);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAdminNavigation();
    }
});

const confirmationDialog = document.querySelector('[data-confirm-dialog]');
const confirmationMessage = confirmationDialog?.querySelector('[data-confirm-message]');
const confirmationCancel = confirmationDialog?.querySelector('[data-confirm-cancel]');
const confirmationSubmit = confirmationDialog?.querySelector('[data-confirm-submit]');
let confirmationForm = null;

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
        return;
    }

    if (form.dataset.confirmed === 'true') {
        delete form.dataset.confirmed;

        return;
    }

    event.preventDefault();
    confirmationForm = form;

    if (!confirmationDialog || typeof confirmationDialog.showModal !== 'function') {
        if (window.confirm(form.dataset.confirm) && confirmationForm) {
            confirmationForm.dataset.confirmed = 'true';
            confirmationForm.requestSubmit();
        }

        confirmationForm = null;

        return;
    }

    if (confirmationMessage) {
        confirmationMessage.textContent = form.dataset.confirm || 'Cette action ne peut pas être annulée.';
    }

    confirmationDialog.showModal();
});

confirmationCancel?.addEventListener('click', () => confirmationDialog?.close());
confirmationSubmit?.addEventListener('click', () => {
    if (!confirmationForm) {
        return;
    }

    const form = confirmationForm;
    confirmationForm = null;
    confirmationDialog?.close();
    form.dataset.confirmed = 'true';
    form.requestSubmit();
});

confirmationDialog?.addEventListener('close', () => {
    confirmationForm = null;
});

const mediaFilesInput = document.querySelector('[data-media-files]');
const mediaPreviews = document.querySelector('[data-media-previews]');
let mediaPreviewUrls = [];

document.addEventListener('change', (event) => {
    const input = event.target;

    if (input instanceof HTMLInputElement && input.type === 'radio' && input.name === 'cover_media_id') {
        const mediaChoice = input.closest('.admin-media-choice');
        const checkbox = mediaChoice?.querySelector('input[type="checkbox"][name="media_ids[]"]');

        if (checkbox instanceof HTMLInputElement) {
            checkbox.checked = true;
        }
    }
});

mediaFilesInput?.addEventListener('change', () => {
    mediaPreviewUrls.forEach((url) => URL.revokeObjectURL(url));
    mediaPreviewUrls = [];

    if (!mediaPreviews || !(mediaFilesInput instanceof HTMLInputElement)) {
        return;
    }

    mediaPreviews.replaceChildren();

    Array.from(mediaFilesInput.files ?? []).forEach((file, index) => {
        const previewUrl = URL.createObjectURL(file);
        mediaPreviewUrls.push(previewUrl);

        const card = document.createElement('article');
        card.className = 'admin-upload-preview';

        const image = document.createElement('img');
        image.src = previewUrl;
        image.alt = '';

        const filename = document.createElement('p');
        filename.textContent = file.name;

        card.append(image, filename);

        for (const [locale, label] of [['fr', 'Texte alternatif (FR)'], ['en', 'Alt text (EN)']]) {
            const fieldLabel = document.createElement('label');
            fieldLabel.textContent = label;

            const input = document.createElement('input');
            input.type = 'text';
            input.name = `alt_texts[${index}][${locale}]`;
            input.maxLength = 255;

            fieldLabel.append(input);
            card.append(fieldLabel);
        }

        mediaPreviews.append(card);
    });
});

document.querySelectorAll('[data-auto-filter]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    let filterTimeout = null;
    const scheduleFilter = () => {
        window.clearTimeout(filterTimeout);
        filterTimeout = window.setTimeout(() => form.requestSubmit(), 240);
    };

    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', scheduleFilter);
    });

    form.querySelector('input[type="search"]')?.addEventListener('input', scheduleFilter);
});

document.querySelectorAll('[data-markdown-toolbar]').forEach((toolbar) => {
    const editor = toolbar.parentElement?.querySelector('[data-markdown-input]');

    if (!(editor instanceof HTMLTextAreaElement)) {
        return;
    }

    toolbar.querySelectorAll('[data-markdown-action]').forEach((button) => {
        button.addEventListener('click', () => {
            const start = editor.selectionStart;
            const end = editor.selectionEnd;
            const value = editor.value;
            const selection = value.slice(start, end);
            const action = button.dataset.markdownAction;

            if (action === 'wrap') {
                const before = button.dataset.markdownBefore ?? '';
                const after = button.dataset.markdownAfter ?? '';
                editor.setRangeText(`${before}${selection || 'texte'}${after}`, start, end, 'select');
            } else if (action === 'line') {
                const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
                const lineEnd = value.indexOf('\n', end);
                const rangeEnd = lineEnd === -1 ? value.length : lineEnd;
                const selectedLines = value.slice(lineStart, rangeEnd);
                const prefix = button.dataset.markdownPrefix ?? '';
                const formatted = selectedLines
                    .split('\n')
                    .map((line) => `${prefix}${line}`)
                    .join('\n');

                editor.setRangeText(formatted, lineStart, rangeEnd, 'select');
            } else if (action === 'link') {
                const label = selection || 'texte du lien';
                editor.setRangeText(`[${label}](https://example.com)`, start, end, 'select');
            }

            editor.focus();
        });
    });
});

const lightboxDialog = document.querySelector('[data-lightbox-dialog]');
const lightboxImage = lightboxDialog?.querySelector('[data-lightbox-image]');
const lightboxCaption = lightboxDialog?.querySelector('[data-lightbox-caption]');
const lightboxClose = lightboxDialog?.querySelector('[data-lightbox-close]');

document.addEventListener('click', (event) => {
    const trigger = event.target instanceof Element ? event.target.closest('[data-lightbox]') : null;

    if (!(trigger instanceof HTMLButtonElement) || !(lightboxImage instanceof HTMLImageElement)) {
        return;
    }

    lightboxImage.src = trigger.dataset.lightboxSrc ?? '';
    lightboxImage.alt = trigger.dataset.lightboxAlt ?? '';

    if (lightboxCaption) {
        lightboxCaption.textContent = trigger.dataset.lightboxCaption ?? '';
    }

    if (lightboxDialog instanceof HTMLDialogElement && !lightboxDialog.open) {
        lightboxDialog.showModal();
    }
});

lightboxClose?.addEventListener('click', () => {
    if (lightboxDialog instanceof HTMLDialogElement) {
        lightboxDialog.close();
    }
});

lightboxDialog?.addEventListener('click', (event) => {
    if (event.target === lightboxDialog && lightboxDialog instanceof HTMLDialogElement) {
        lightboxDialog.close();
    }
});

if (header) {
    const animationMedia = gsap.matchMedia();

    animationMedia.add(
        {
            all: 'all',
            reducedMotion: '(prefers-reduced-motion: reduce)',
            desktop: '(min-width: 981px)',
        },
        ({ conditions }) => {
            if (conditions.reducedMotion) {
                return;
            }

            const staggeredElements = new Set();
            const revealDuration = conditions.desktop ? 0.68 : 0.52;
            const revealStagger = conditions.desktop ? 0.085 : 0.055;
            const staggerContainers = gsap.utils.toArray(
                '.project-list, .skills-board, .service-list, .graphics-grid, .related-content-grid',
            );

            staggerContainers.forEach((container) => {
                const children = Array.from(container.children)
                    .filter((child) => child.matches('[data-reveal]'));

                if (children.length < 2) {
                    return;
                }

                children.forEach((child) => staggeredElements.add(child));

                gsap.fromTo(
                    children,
                    { y: 22, autoAlpha: 0 },
                    {
                        y: 0,
                        autoAlpha: 1,
                        duration: revealDuration,
                        stagger: revealStagger,
                        ease: 'power3.out',
                        clearProps: 'opacity,transform,visibility',
                        immediateRender: false,
                        scrollTrigger: {
                            trigger: container,
                            start: 'top 88%',
                            once: true,
                        },
                    },
                );
            });

            gsap.utils.toArray('[data-reveal]').forEach((element) => {
                if (staggeredElements.has(element)) {
                    return;
                }

                gsap.fromTo(
                    element,
                    { y: conditions.desktop ? 26 : 14, autoAlpha: 0 },
                    {
                        y: 0,
                        autoAlpha: 1,
                        duration: conditions.desktop ? 0.72 : 0.55,
                        ease: 'power3.out',
                        clearProps: 'opacity,transform,visibility',
                        immediateRender: false,
                        scrollTrigger: {
                            trigger: element,
                            start: 'top 88%',
                            once: true,
                        },
                    },
                );
            });

            const heroElements = gsap.utils.toArray('[data-hero-reveal]');

            if (heroElements.length > 0) {
                gsap.fromTo(
                    heroElements,
                    { y: conditions.desktop ? 26 : 14, autoAlpha: 0 },
                    {
                        y: 0,
                        autoAlpha: 1,
                        duration: conditions.desktop ? 0.82 : 0.55,
                        stagger: conditions.desktop ? 0.12 : 0.06,
                        delay: 0.08,
                        ease: 'power3.out',
                        clearProps: 'opacity,transform,visibility',
                    },
                );

                if (conditions.desktop) {
                    gsap.fromTo(
                        gsap.utils.toArray('.hero-orbit'),
                        { rotation: -8, scale: 0.94, autoAlpha: 0 },
                        {
                            rotation: 0,
                            scale: 1,
                            autoAlpha: 1,
                            duration: 1.4,
                            delay: 0.35,
                            stagger: 0.12,
                            ease: 'power2.out',
                            clearProps: 'opacity,transform,visibility',
                        },
                    );
                }
            }

            const progressIndicator = document.querySelector('[data-scroll-progress]');

            if (progressIndicator) {
                const setProgress = gsap.quickSetter(progressIndicator, 'scaleX');

                ScrollTrigger.create({
                    trigger: document.documentElement,
                    start: 'top top',
                    end: 'max',
                    onUpdate: (self) => setProgress(self.progress),
                });
            }

            let tickerTween = null;
            const tickerTrack = document.querySelector('[data-ticker] .ticker-track');

            if (conditions.desktop && tickerTrack) {
                tickerTween = gsap.to(tickerTrack, {
                    xPercent: -50,
                    duration: 42,
                    repeat: -1,
                    ease: 'none',
                    paused: true,
                });

                ScrollTrigger.create({
                    trigger: tickerTrack.closest('[data-ticker]'),
                    start: 'top bottom',
                    end: 'bottom top',
                    onEnter: () => tickerTween?.play(),
                    onEnterBack: () => tickerTween?.play(),
                    onLeave: () => tickerTween?.pause(),
                    onLeaveBack: () => tickerTween?.pause(),
                });

                const hero = document.querySelector('.hero');
                const heroVisual = hero?.querySelector('.hero-visual');

                if (hero && heroVisual) {
                    gsap.to(heroVisual, {
                        yPercent: 8,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: hero,
                            start: 'top top',
                            end: 'bottom top',
                            scrub: 0.35,
                        },
                    });
                }
            }

            const refreshScrollTriggers = () => ScrollTrigger.refresh();
            window.addEventListener('load', refreshScrollTriggers, { once: true });

            return () => {
                window.removeEventListener('load', refreshScrollTriggers);
                tickerTween?.kill();
            };
        },
    );
}

import * as pdfjsLib from 'pdfjs-dist';
import workerSrc from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = workerSrc;

const ZOOM_STEPS = [0.85, 1, 1.15];

async function initViewer(container) {
    const pdfUrl = container.dataset.pdfUrl;
    if (!pdfUrl) return;

    const pagesEl = container.querySelector('[data-pdf-pages]');
    const loaderEl = container.querySelector('[data-pdf-loader]');
    const fallbackEl = container.querySelector('[data-pdf-fallback]');
    const statusEl = document.querySelector('[data-pdf-status]');
    const zoomOutBtn = document.querySelector('[data-pdf-zoom-out]');
    const zoomInBtn = document.querySelector('[data-pdf-zoom-in]');
    const zoomResetBtn = document.querySelector('[data-pdf-zoom-reset]');

    if (!pagesEl) return;

    let zoomIndex = 1; // 100%
    let pdfDoc = null;
    let renderToken = 0;
    let lastWidth = 0;

    const setStatus = (text) => {
        if (statusEl) statusEl.textContent = text;
    };

    const showFallback = () => {
        if (loaderEl) loaderEl.hidden = true;
        if (pagesEl) pagesEl.hidden = true;
        if (fallbackEl) fallbackEl.hidden = false;
        setStatus('Document PDF officiel');
    };

    const updateZoomUi = () => {
        const pct = Math.round(ZOOM_STEPS[zoomIndex] * 100);
        if (zoomResetBtn) zoomResetBtn.textContent = `${pct}%`;
        if (zoomOutBtn) zoomOutBtn.disabled = zoomIndex <= 0;
        if (zoomInBtn) zoomInBtn.disabled = zoomIndex >= ZOOM_STEPS.length - 1;
    };

    const renderPages = async () => {
        if (!pdfDoc) return;

        const currentToken = ++renderToken;
        const containerWidth = Math.max(280, Math.floor(container.clientWidth || 794));
        lastWidth = containerWidth;

        const dpr = Math.min(window.devicePixelRatio || 1, 2.5);
        const isMobile = window.innerWidth < 640;
        const baseMaxWidth = isMobile ? containerWidth : Math.min(containerWidth, Math.round(860 * ZOOM_STEPS[zoomIndex]));

        const fragment = document.createDocumentFragment();

        for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
            const page = await pdfDoc.getPage(pageNum);
            if (currentToken !== renderToken) return;

            const baseViewport = page.getViewport({ scale: 1 });
            const cssScale = baseMaxWidth / baseViewport.width;
            const cssViewport = page.getViewport({ scale: cssScale });
            const renderViewport = page.getViewport({ scale: cssScale * dpr });

            const wrapper = document.createElement('div');
            wrapper.className = 'w-full flex flex-col items-center gap-2';

            const card = document.createElement('div');
            card.className = 'w-full bg-white rounded-2xl shadow-[0_18px_50px_rgba(13,17,24,0.12)] border border-black/[0.06] overflow-hidden';
            card.style.maxWidth = `${Math.round(cssViewport.width)}px`;

            const canvas = document.createElement('canvas');
            canvas.width = Math.ceil(renderViewport.width);
            canvas.height = Math.ceil(renderViewport.height);
            canvas.style.width = '100%';
            canvas.style.height = 'auto';
            canvas.style.display = 'block';
            canvas.setAttribute('role', 'img');
            canvas.setAttribute('aria-label', `Page ${pageNum} du CV`);

            card.appendChild(canvas);
            wrapper.appendChild(card);

            if (pdfDoc.numPages > 1) {
                const caption = document.createElement('p');
                caption.className = 'text-[11px] font-medium text-[#737373]';
                caption.textContent = `Page ${pageNum} / ${pdfDoc.numPages}`;
                wrapper.appendChild(caption);
            }

            fragment.appendChild(wrapper);

            const ctx = canvas.getContext('2d', { alpha: false });
            if (ctx) {
                await page.render({ canvasContext: ctx, viewport: renderViewport }).promise;
            }
            if (currentToken !== renderToken) return;
        }

        pagesEl.innerHTML = '';
        pagesEl.appendChild(fragment);
        if (loaderEl) loaderEl.hidden = true;
        pagesEl.hidden = false;
        setStatus(`${pdfDoc.numPages} ${pdfDoc.numPages > 1 ? 'pages' : 'page'} · Format officiel PDF`);
    };

    updateZoomUi();

    if (zoomOutBtn) {
        zoomOutBtn.addEventListener('click', () => {
            if (zoomIndex > 0) {
                zoomIndex--;
                updateZoomUi();
                renderPages().catch(showFallback);
            }
        });
    }

    if (zoomInBtn) {
        zoomInBtn.addEventListener('click', () => {
            if (zoomIndex < ZOOM_STEPS.length - 1) {
                zoomIndex++;
                updateZoomUi();
                renderPages().catch(showFallback);
            }
        });
    }

    if (zoomResetBtn) {
        zoomResetBtn.addEventListener('click', () => {
            zoomIndex = 1;
            updateZoomUi();
            renderPages().catch(showFallback);
        });
    }

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        if (!pdfDoc) return;
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            const newWidth = Math.max(280, Math.floor(container.clientWidth || 794));
            if (Math.abs(newWidth - lastWidth) > 24) {
                renderPages().catch(showFallback);
            }
        }, 180);
    });

    try {
        pdfDoc = await pdfjsLib.getDocument({
            url: pdfUrl,
            withCredentials: true,
        }).promise;
        await renderPages();
    } catch (err) {
        console.error('[CV PDF Viewer] fallback triggered:', err);
        showFallback();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-cv-pdf-viewer]').forEach((el) => initViewer(el));
});

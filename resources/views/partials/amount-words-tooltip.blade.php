{{-- Shared Clean Light Amount-In-Words Hover Tooltip (Delegated via data-amt-words) --}}
<script>
(function () {
    if (window.__erpAmtWordsTipInit) return;
    window.__erpAmtWordsTipInit = true;

    let tipEl = null;
    let tipTextEl = null;
    let activeTarget = null;

    function formatSentenceWords(raw) {
        if (raw === null || raw === undefined) return '';
        const cleaned = String(raw).replace(/[₹,\s]/g, '').trim();
        if (!cleaned || cleaned === 'null' || cleaned === 'undefined' || cleaned === 'false') return '';
        const num = parseFloat(cleaned);
        if (isNaN(num)) return '';
        if (Math.abs(num) < 0.005) return 'Zero rupees only';

        const absNum = Math.abs(num);
        let words = (typeof window.convertNumberToWords === 'function')
            ? window.convertNumberToWords(absNum)
            : '';
        if (!words) {
            words = absNum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Rupees Only';
        }
        const finalWords = num < 0 ? ('Minus ' + words) : words;
        const lower = finalWords.toLowerCase();
        return lower.charAt(0).toUpperCase() + lower.slice(1);
    }

    function ensureTooltipDom() {
        if (tipEl && document.body.contains(tipEl)) return;
        tipEl = document.createElement('div');
        tipEl.id = 'erpAmtWordsTooltip';
        tipEl.style.cssText = 'position:fixed;z-index:100005;max-width:280px;pointer-events:none;display:none;margin:0;';

        const card = document.createElement('div');
        card.className = 'rounded-lg bg-white border border-[#a38c29]/35 shadow-md px-3 py-1.5';

        tipTextEl = document.createElement('p');
        tipTextEl.className = 'font-sans text-[11px] font-semibold leading-snug text-black';
        tipTextEl.style.cssText = 'color:#000000;font-weight:600;margin:0;';

        card.appendChild(tipTextEl);
        tipEl.appendChild(card);
        document.body.appendChild(tipEl);
    }

    function positionTooltip(target) {
        if (!tipEl || !target) return;
        const rect = target.getBoundingClientRect();
        const tipW = 280;
        const tipH = 56;
        const vw = window.innerWidth || 1280;
        const vh = window.innerHeight || 720;

        const anchorX = rect.left + rect.width / 2;
        const belowY = rect.bottom + 6;
        const flipAbove = (belowY + tipH) > (vh - 10);
        const left = Math.max(12, Math.min(vw - tipW - 12, anchorX - tipW / 2));
        const top = flipAbove ? (rect.top - 6) : belowY;

        tipEl.style.left = `${left}px`;
        tipEl.style.top = `${top}px`;
        tipEl.style.transform = flipAbove ? 'translateY(-100%)' : 'translateY(0)';
    }

    function hideTooltip() {
        activeTarget = null;
        if (tipEl) tipEl.style.display = 'none';
    }

    document.addEventListener('mouseover', function (e) {
        const target = e.target && e.target.closest ? e.target.closest('[data-amt-words]') : null;
        if (!target) return;
        const raw = target.getAttribute('data-amt-words');
        const words = formatSentenceWords(raw);
        if (!words) {
            hideTooltip();
            return;
        }
        ensureTooltipDom();
        activeTarget = target;
        tipTextEl.textContent = words;
        tipEl.style.display = 'block';
        positionTooltip(target);
    });

    document.addEventListener('mouseout', function (e) {
        if (!activeTarget) return;
        const rel = e.relatedTarget;
        if (rel && activeTarget.contains(rel)) return;
        const nextTarget = rel && rel.closest ? rel.closest('[data-amt-words]') : null;
        if (nextTarget === activeTarget) return;
        hideTooltip();
    });

    window.addEventListener('scroll', hideTooltip, true);
    window.addEventListener('resize', hideTooltip);
})();
</script>

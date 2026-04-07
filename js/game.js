/**
 * game.js — Card Game client-side logic
 */

// ── Deck selection ───────────────────────────────────────────────────────────

const DECK_SIZE = 5;

/**
 * Initialise deck-selection behaviour on deck.php.
 * Reads previously selected IDs from a hidden input so PHP state is preserved.
 */
function initDeckSelection() {
    const cards      = document.querySelectorAll('.game-card.selectable');
    const hiddenInput = document.getElementById('selected-ids');
    const countEl    = document.getElementById('deck-count');
    const submitBtn  = document.getElementById('submit-deck');
    const warningEl  = document.getElementById('deck-warning');

    if (!cards.length || !hiddenInput) return;

    // Restore previously selected cards (PHP keeps them in session)
    let selected = new Set(
        hiddenInput.value.split(',').filter(Boolean).map(Number)
    );

    function sync() {
        // Reflect selection state on DOM
        cards.forEach(card => {
            const id = Number(card.dataset.id);
            if (selected.has(id)) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
        });

        // Update counter
        if (countEl) countEl.textContent = selected.size;

        // Update hidden input for form submit
        hiddenInput.value = [...selected].join(',');

        // Enable/disable submit
        const ready = selected.size === DECK_SIZE;
        if (submitBtn) submitBtn.disabled = !ready;

        // Warning message
        if (warningEl) {
            if (selected.size === 0) {
                warningEl.textContent = `Select exactly ${DECK_SIZE} cards to build your deck.`;
            } else if (selected.size < DECK_SIZE) {
                warningEl.textContent = `${DECK_SIZE - selected.size} more card(s) needed.`;
            } else {
                warningEl.textContent = 'Deck ready! Click "Confirm Deck" to proceed.';
                warningEl.style.color = '#2ecc71';
            }
        }
    }

    cards.forEach(card => {
        card.addEventListener('click', () => {
            const id = Number(card.dataset.id);
            if (selected.has(id)) {
                selected.delete(id);
            } else {
                if (selected.size >= DECK_SIZE) {
                    flashWarning(warningEl, `You can only select ${DECK_SIZE} cards.`);
                    return;
                }
                selected.add(id);
            }
            sync();
        });
    });

    sync();
}

function flashWarning(el, msg) {
    if (!el) return;
    const prev = el.textContent;
    el.textContent = msg;
    el.style.color = '#e74c3c';
    setTimeout(() => {
        el.textContent = prev;
        el.style.color = '';
    }, 2000);
}

// ── Trade page ───────────────────────────────────────────────────────────────

/**
 * Update card preview panel when user changes the selected card in a <select>.
 * @param {string} selectId   — id of the <select> element
 * @param {string} previewId  — id of the element where card HTML will be injected
 * @param {Object} cardMap    — { id: { name, attack_type, attack_power, level, image_url } }
 */
function initCardPreview(selectId, previewId, cardMap) {
    const sel     = document.getElementById(selectId);
    const preview = document.getElementById(previewId);
    if (!sel || !preview) return;

    function render() {
        const card = cardMap[sel.value];
        if (!card) { preview.innerHTML = ''; return; }
        preview.innerHTML = buildCardHTML(card, false);
    }

    sel.addEventListener('change', render);
    render(); // initial render
}

// ── Shared helpers ───────────────────────────────────────────────────────────

/**
 * Build the inner HTML for a game-card div.
 * @param {Object}  card       — card data object
 * @param {boolean} selectable — whether to add selectable class
 * @returns {string}
 */
function buildCardHTML(card, selectable = false) {
    const badge = getBadgeClass(card.attack_type);
    const stars = '★'.repeat(Math.min(card.level, 6)) + '☆'.repeat(Math.max(0, 6 - card.level));
    return `
        <div class="game-card${selectable ? ' selectable' : ''}" data-id="${card.id}">
            <img src="${escHtml(card.image_url)}" alt="${escHtml(card.name)}" loading="lazy">
            <div class="card-info">
                <div class="card-name">${escHtml(card.name)}</div>
                <div class="card-stats">
                    <div class="stat">
                        <span class="stat-label">Type</span>
                        <span class="badge ${badge}">${escHtml(card.attack_type)}</span>
                    </div>
                    <div class="stat">
                        <span class="stat-label">Power</span>
                        <span class="stat-value">${card.attack_power}</span>
                    </div>
                    <div class="stat">
                        <span class="stat-label">Level</span>
                        <span class="stat-value">${stars}</span>
                    </div>
                </div>
            </div>
        </div>`;
}

function getBadgeClass(type) {
    const known = ['Fire','Ice','Lightning','Dark','Earth','Water','Wind','Magic'];
    return known.includes(type) ? `badge-${type}` : 'badge-default';
}

function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;')
        .replace(/'/g,'&#39;');
}

// ── Boot ─────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initDeckSelection();
});

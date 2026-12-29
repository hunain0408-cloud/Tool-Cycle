// Back arrow: returns to the previous ToolCycle page, or follows its link when there is none.
document.querySelector('.back-link:not([data-fixed])')?.addEventListener('click', (event) => {
    const from = document.referrer ? new URL(document.referrer) : null;
    if (from && from.origin === location.origin && from.pathname + from.search !== location.pathname + location.search) {
        event.preventDefault();
        history.back();
    }
});

// Password eye show/hide buttons.
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        const icon = button.querySelector('i');
        if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});

// Live password policy tick checklist (8-16 chars, upper, lower, number, special, match).
document.querySelectorAll('[data-password-rules]').forEach((list) => {
    const input = document.getElementById(list.dataset.passwordRules);
    const confirm = list.dataset.confirm ? document.getElementById(list.dataset.confirm) : null;
    if (!input) return;

    const update = () => {
        const val = input.value;
        const checks = {
            len: val.length >= 8 && val.length <= 16,
            upper: /[A-Z]/.test(val),
            lower: /[a-z]/.test(val),
            num: /[0-9]/.test(val),
            sym: /[^A-Za-z0-9]/.test(val),
            match: confirm ? (val.length > 0 && val === confirm.value) : true,
        };
        list.querySelectorAll('[data-rule]').forEach((item) => {
            const ok = Boolean(checks[item.dataset.rule]);
            item.className = ok ? 'text-success fw-semibold' : (val.length > 0 ? 'text-danger' : 'text-muted');
            const icon = item.querySelector('i');
            if (icon) icon.className = ok ? 'bi bi-check-circle-fill me-1' : 'bi bi-circle me-1';
        });
    };

    input.addEventListener('input', update);
    confirm?.addEventListener('input', update);
    update();
});

// Forms that must not be sent twice, such as checkout.
document.querySelectorAll('form[data-submit-once]').forEach((form) => {
    const button = form.querySelector('button:not([type="button"])');
    form.addEventListener('submit', () => { button.disabled = true; });
    // The browser's back button can restore the page with the button still disabled.
    window.addEventListener('pageshow', () => { button.disabled = false; });
});

// Home page: Our Store / Sellers / Your Products tabs and chip filters.
document.querySelectorAll('[data-tab]').forEach((tab) => tab.addEventListener('click', () => {
    document.querySelectorAll('[data-tab]').forEach((other) => {
        other.classList.toggle('active', other === tab);
        other.setAttribute('aria-selected', other === tab);
    });
    document.querySelectorAll('[data-panel]').forEach((panel) => { panel.hidden = panel.dataset.panel !== tab.dataset.tab; });
}));
document.querySelectorAll('[data-chip]').forEach((chip) => chip.addEventListener('click', () => {
    const panel = chip.closest('[data-panel]');
    panel.querySelectorAll('[data-chip]').forEach((other) => other.classList.toggle('active', other === chip));
    let shown = 0;
    panel.querySelectorAll('[data-price]').forEach((card) => {
        const match = { all: true, featured: card.dataset.featured === '1', cheap: Number(card.dataset.price) < 5000 }[chip.dataset.chip];
        card.hidden = !match;
        shown += match ? 1 : 0;
    });
    const empty = panel.querySelector('[data-empty]');
    if (empty) empty.hidden = shown > 0;
}));

// Home page: Category slider arrows (desktop) with touch swipe on mobile.
const catRow = document.querySelector('.cat-row');
const catPrev = document.querySelector('.cat-prev');
const catNext = document.querySelector('.cat-next');
if (catRow && catPrev && catNext) {
    const syncArrows = () => {
        catPrev.disabled = catRow.scrollLeft <= 4;
        catNext.disabled = catRow.scrollLeft + catRow.clientWidth >= catRow.scrollWidth - 4;
    };
    catPrev.addEventListener('click', () => catRow.scrollBy({ left: -320, behavior: 'smooth' }));
    catNext.addEventListener('click', () => catRow.scrollBy({ left: 320, behavior: 'smooth' }));
    catRow.addEventListener('scroll', syncArrows, { passive: true });
    window.addEventListener('resize', syncArrows);
    syncArrows();
}

// Sliding Cart Drawer (WooCommerce/Shopify style).
const csrf = document.querySelector('meta[name=csrf-token]')?.content ?? '';
const cartDrawerEl = document.getElementById('cartDrawer');
const cartDrawerBody = document.getElementById('cartDrawerBody');
const cartDrawerFooter = document.getElementById('cartDrawerFooter');
const cartDrawerTotal = document.getElementById('cartDrawerTotal');
const cartDrawerAlert = document.getElementById('cartDrawerAlert');
const cartBadge = document.getElementById('cartBadge');

const showCartAlert = (msg) => {
    if (!cartDrawerAlert) return;
    if (!msg) {
        cartDrawerAlert.classList.add('d-none');
        cartDrawerAlert.textContent = '';
        return;
    }
    cartDrawerAlert.textContent = msg;
    cartDrawerAlert.classList.remove('d-none');
};

const renderCartDrawer = (data) => {
    if (!cartDrawerEl || !cartDrawerBody) return;
    if (cartBadge) {
        cartBadge.textContent = data.count;
        cartBadge.classList.toggle('d-none', !data.count);
    }
    cartDrawerBody.replaceChildren();
    if (!data.items || data.items.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'text-muted my-4 text-center';
        empty.textContent = 'Your cart is empty.';
        cartDrawerBody.append(empty);
        cartDrawerFooter?.classList.add('d-none');
        return;
    }

    data.items.forEach((item) => {
        const row = document.createElement('div');
        row.className = 'd-flex gap-3 align-items-center py-2 border-bottom';

        if (item.image) {
            const img = document.createElement('img');
            img.src = item.image;
            img.alt = item.title;
            img.className = 'rounded border flex-shrink-0';
            img.style.cssText = 'width: 56px; height: 56px; object-fit: cover;';
            row.append(img);
        } else {
            const box = document.createElement('span');
            box.className = 'rounded border bg-light text-muted d-inline-grid flex-shrink-0';
            box.style.cssText = 'width: 56px; height: 56px; place-items: center;';
            box.innerHTML = '<i class="bi bi-tools"></i>';
            row.append(box);
        }

        const info = document.createElement('div');
        info.className = 'flex-grow-1 min-w-0';
        const title = document.createElement('a');
        title.href = item.url;
        title.className = 'fw-semibold text-decoration-none d-block text-truncate';
        title.textContent = item.title;
        const price = document.createElement('div');
        price.className = 'small price';
        price.textContent = `Rs. ${Number(item.price).toLocaleString()}`;

        const controls = document.createElement('div');
        controls.className = 'd-flex align-items-center gap-1 mt-1';

        const makeQtyBtn = (label, nextQty) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-outline-secondary py-0 px-2';
            btn.textContent = label;
            btn.disabled = nextQty < 1 || nextQty > item.max;
            btn.addEventListener('click', () => mutateCart(item.update_url, 'PATCH', { quantity: nextQty }));
            return btn;
        };
        const qtySpan = document.createElement('span');
        qtySpan.className = 'px-2 small fw-bold';
        qtySpan.textContent = String(item.quantity);

        controls.append(makeQtyBtn('-', item.quantity - 1), qtySpan, makeQtyBtn('+', item.quantity + 1));
        info.append(title, price, controls);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-sm btn-outline-danger';
        removeBtn.setAttribute('aria-label', `Remove ${item.title}`);
        removeBtn.innerHTML = '<i class="bi bi-trash"></i>';
        removeBtn.addEventListener('click', () => mutateCart(item.destroy_url, 'DELETE'));

        row.append(info, removeBtn);
        cartDrawerBody.append(row);
    });

    if (cartDrawerTotal) cartDrawerTotal.textContent = `Rs. ${Number(data.total).toLocaleString()}`;
    cartDrawerFooter?.classList.remove('d-none');
};

const openCartDrawer = () => {
    if (cartDrawerEl && window.bootstrap) {
        bootstrap.Offcanvas.getOrCreateInstance(cartDrawerEl).show();
    }
};

const mutateCart = async (url, method, body = null) => {
    showCartAlert(null);
    const response = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: body ? JSON.stringify(body) : null,
    });
    if (response.status === 401) {
        location.href = '/login';
        return;
    }
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        showCartAlert(data.message || 'Could not update your cart.');
        openCartDrawer();
        return;
    }
    renderCartDrawer(data);
    openCartDrawer();
};

document.querySelectorAll('form[data-cart-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!cartDrawerEl || !window.bootstrap) return;
        event.preventDefault();
        mutateCart(form.action, 'POST');
    });
});

document.querySelectorAll('[data-open-cart]').forEach((button) => {
    button.addEventListener('click', async () => {
        showCartAlert(null);
        openCartDrawer();
        const url = cartDrawerEl?.dataset.summaryUrl;
        if (!url) return;
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (response.ok) renderCartDrawer(await response.json());
    });
});

// Auto-opening popups ("New since your last visit" & Admin unread notifications).
document.querySelectorAll('[data-auto-modal]').forEach((modalEl) => {
    if (!window.bootstrap) return;
    const dismissUrl = modalEl.dataset.dismissUrl;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    let sent = false;
    let submittingActionForm = false;

    const sendDismiss = () => {
        if (sent || submittingActionForm || !dismissUrl) return;
        sent = true;
        fetch(dismissUrl, {
            method: 'POST',
            keepalive: true,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        }).catch(() => {});
    };

    modalEl.querySelectorAll('form[data-dismiss-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            sendDismiss();
            modal.hide();
        });
    });

    modalEl.querySelectorAll('form:not([data-dismiss-form])').forEach((form) => {
        form.addEventListener('submit', () => {
            submittingActionForm = true;
        });
    });

    modalEl.querySelectorAll('[data-dismiss-trigger]').forEach((el) => {
        el.addEventListener('click', sendDismiss);
    });

    modalEl.addEventListener('hidden.bs.modal', sendDismiss);
    modal.show();
});

// Assistant
const assistant = document.getElementById('assistant');
const log = document.getElementById('assistantLog');
const bubble = (text, mine = false) => {
    const div = document.createElement('div');
    div.className = 'bubble' + (mine ? ' me' : '');
    div.textContent = text; // textContent keeps typed HTML harmless
    log.append(div);
    log.scrollTop = log.scrollHeight;
    return div;
};
const addLink = (parent, text, url) => {
    const link = document.createElement('a');
    link.href = url;
    link.textContent = text;
    link.className = 'd-block mt-2 fw-semibold';
    parent.append(link);
};
const addAssistantProduct = (parent, product) => {
    const card = document.createElement('a');
    card.href = product.url;
    card.className = 'assistant-item';
    if (product.image) {
        const img = document.createElement('img');
        img.src = product.image;
        img.alt = product.title;
        img.className = 'assistant-thumb';
        img.loading = 'lazy';
        card.append(img);
    } else {
        const icon = document.createElement('span');
        icon.className = 'assistant-thumb';
        icon.innerHTML = '<i class="bi bi-tools"></i>';
        card.append(icon);
    }
    const textWrap = document.createElement('div');
    textWrap.className = 'min-w-0';
    const title = document.createElement('div');
    title.className = 'fw-semibold small text-truncate';
    title.textContent = product.title;
    const price = document.createElement('div');
    price.className = 'small price';
    price.textContent = product.price;
    textWrap.append(title, price);
    card.append(textWrap);
    parent.append(card);
};
document.querySelectorAll('[data-assistant]').forEach((button) => button.addEventListener('click', () => {
    assistant.hidden = !assistant.hidden;
    if (!assistant.hidden) document.getElementById('question').focus();
}));
document.getElementById('assistantForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const input = document.getElementById('question');
    const question = input.value.trim();
    if (!question) return;
    bubble(question, true);
    input.value = '';
    try {
        const response = await fetch(event.target.action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ question }),
        });
        if (!response.ok) throw new Error(response.status);
        const answer = await response.json();
        const reply = bubble(answer.message);
        answer.products.forEach((product) => addAssistantProduct(reply, product));
        if (answer.request_url) addLink(reply, 'Yes, submit a request', answer.request_url);
        log.scrollTop = log.scrollHeight;
    } catch {
        bubble('Sorry, something went wrong. Please try again in a minute.');
    }
});

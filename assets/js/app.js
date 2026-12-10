/**
 * Hetxa OMS - Frontend Controller
 */

const state = {
    cities: [],
    products: [],
    couriers: [],
    customers: [],
    users: [],
    orderItems: [],
    prodPage: 1,
    custPage: 1,
};

const STATUS_OPTIONS = [
    'pending', 'confirmed', 'packing', 'ready_to_dispatch',
    'dispatched', 'delivered', 'returned', 'cancelled'
];

function canDo(permission) {
    const perms = window.CURRENT_USER && Array.isArray(window.CURRENT_USER.permissions)
        ? window.CURRENT_USER.permissions
        : [];
    return perms.includes(permission);
}

function applyRoleVisibility() {
    if (!canDo('manage_products')) {
        const el = document.getElementById('btnOpenAddProduct');
        if (el) el.style.display = 'none';
    }
    if (!canDo('manage_customers')) {
        const el = document.getElementById('btnOpenAddCustomer');
        if (el) el.style.display = 'none';
    }
    if (!canDo('manage_courier_api')) {
        const el = document.getElementById('btnToggleCourierApiBox');
        if (el) el.style.display = 'none';
    }
}

// --- Initialization ---
document.addEventListener('DOMContentLoaded', async () => {
    applyRoleVisibility();
    initWorkspaceShell();
    bindSharedModalsAndDrawers();
    refreshPendingBadge();

    if (document.getElementById('dashPeriod')) {
        bindDashboardEvents();
        loadDashboard();
    }
    if (document.getElementById('ordersTableBody')) {
        bindOrdersEvents();
        loadOrders();
    }
    if (document.getElementById('quickOrderForm')) {
        await loadMasterData();
        bindQuickOrderEvents();
    }
    if (document.getElementById('productsTableBody')) {
        bindProductsEvents();
        loadProducts();
    }
    if (document.getElementById('customersTableBody')) {
        await loadMasterData();
        bindCustomersEvents();
        loadCustomers();
    }
    if (document.getElementById('btnRunCalc')) {
        await loadMasterData();
        bindRateCalcEvents();
    }
    if (document.getElementById('dispatchTableBody')) {
        await loadMasterData();
        bindDispatchEvents();
        loadDispatchQueue();
        loadCourierApiSettings();
    }
    if (document.getElementById('returnsTableBody')) {
        bindReturnsEvents();
        loadReturnsPage();
    }
    if (document.getElementById('usersTableBody')) {
        bindUsersEvents();
        loadUsers();
    }
    if (document.getElementById('codTableBody')) {
        await loadMasterData();
        bindCodReconciliationEvents();
        loadCodReconciliation();
        loadPaymentLedger();
    }
    if (document.getElementById('invMovementsBody')) {
        bindInventoryEvents();
        loadInventoryPage();
    }
    if (document.getElementById('companySettingsForm')) {
        bindSettingsEvents();
        loadCompanySettings();
        loadDbBackupInfo();
    }
    if (document.getElementById('reportTableBody')) {
        await loadMasterData();
        bindReportsEvents();
        loadReportData();
    }
    if (document.getElementById('courierRatesContainer')) {
        bindCourierRatesEvents();
        loadCourierRateSlabs();
    }
    if (document.getElementById('profileDetailsForm')) {
        bindProfileEvents();
        loadMyProfile();
    }
    if (document.getElementById('scanPackForm')) {
        bindScanPackEvents();
    }
    if (document.getElementById('expensesTableBody')) {
        bindExpensesEvents();
        loadExpenses();
    }
    if (document.getElementById('auditLogTableBody')) {
        bindAuditLogEvents();
        loadAuditLogs();
    }
});

function bindSharedModalsAndDrawers() {
    const closeModalBtn = document.getElementById('btnCloseModal');
    const modalBackdrop = document.getElementById('modalBackdrop');
    if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
    if (modalBackdrop) modalBackdrop.addEventListener('click', closeModal);

    // Product Drawer shared handlers
    const btnCloseDrawer = document.getElementById('btnCloseDrawer');
    const btnBackProductDrawer = document.getElementById('btnBackProductDrawer');
    const drawerBackdrop = document.getElementById('drawerBackdrop');
    const btnClearProduct = document.getElementById('btnClearProduct');
    const productForm = document.getElementById('productForm');
    if (btnCloseDrawer) btnCloseDrawer.addEventListener('click', closeProductDrawer);
    if (btnBackProductDrawer) btnBackProductDrawer.addEventListener('click', closeProductDrawer);
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeProductDrawer);
    if (btnClearProduct) btnClearProduct.addEventListener('click', resetProductForm);
    if (productForm) productForm.addEventListener('submit', saveProduct);
    const btnAddProdVariant = document.getElementById('btnAddProdVariant');
    if (btnAddProdVariant) btnAddProdVariant.addEventListener('click', () => addProdVariantRow());

    // Customer Drawer shared handlers (works on both customers.php and add-order.php)
    const btnCloseCustDrawer = document.getElementById('btnCloseCustDrawer');
    const btnBackCustomerDrawer = document.getElementById('btnBackCustomerDrawer');
    const custDrawerBackdrop = document.getElementById('custDrawerBackdrop');
    const btnCloseCustomerView = document.getElementById('btnCloseCustomerView');
    const btnClearCustomer = document.getElementById('btnClearCustomer');
    const customerForm = document.getElementById('customerForm');
    if (btnCloseCustDrawer) btnCloseCustDrawer.addEventListener('click', closeCustomerDrawer);
    if (btnBackCustomerDrawer) btnBackCustomerDrawer.addEventListener('click', closeCustomerDrawer);
    if (custDrawerBackdrop) custDrawerBackdrop.addEventListener('click', closeCustomerDrawer);
    if (btnCloseCustomerView) btnCloseCustomerView.addEventListener('click', closeCustomerDrawer);
    if (btnClearCustomer) btnClearCustomer.addEventListener('click', () => resetCustomerForm(false));
    if (customerForm) customerForm.addEventListener('submit', saveCustomer);

    // WhatsApp / SMS Notification Modal handlers
    document.getElementById('btnCloseNotifyModal')?.addEventListener('click', closeNotifyModal);
    document.getElementById('notifyModalBackdrop')?.addEventListener('click', closeNotifyModal);
    document.getElementById('btnSendWaNotify')?.addEventListener('click', () => sendOrderNotification('whatsapp'));
    document.getElementById('btnSendSmsNotify')?.addEventListener('click', () => sendOrderNotification('sms'));
}

async function refreshPendingBadge() {
    const badge = document.getElementById('topbarPendingBadge');
    if (!badge) return;
    try {
        const res = await fetch('api/orders.php?page_size=1');
        const data = await res.json();
        if (data.status === 'success') {
            const pendingCount = Number(data.stats.pending_orders || 0);
            badge.textContent = pendingCount;
            badge.classList.toggle('hidden', pendingCount <= 0);
        }
    } catch (e) {
        // ignore badge fetch errors
    }
}

// --- Master Data ---
async function loadMasterData() {
    try {
        const res = await fetch('api/master_data.php');
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        state.cities = data.cities;
        state.products = data.products;
        state.couriers = data.couriers;
        state.customers = data.customers || [];
        state.users = data.users || [];

        populateCitySelect('cityId');
        populateCitySelect('calcCityId');
        populateCitySelect('editCustCity');
        syncCityComboboxFromHidden('cityId');
        populateOrderDropdowns();
    } catch (err) {
        showToast('Failed to load master data', 'error');
    }
}

function populateOrderDropdowns() {
    const custSel = document.getElementById('orderCustomerId');
    if (custSel) {
        custSel.innerHTML = '<option value="">Existing Customer (Optional)...</option>';
        state.customers.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = `${c.name} (${c.phone})`;
            custSel.appendChild(opt);
        });
    }

    const prodSel = document.getElementById('orderProductPicker');
    if (prodSel) {
        prodSel.innerHTML = '<option value="">+ Add from Product List...</option>';
        state.products.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = `${p.name} — Rs.${p.selling_price} (Avail: ${p.available_qty})`;
            prodSel.appendChild(opt);
        });
    }

    const chipsEl = document.getElementById('quickProductChips');
    if (chipsEl) {
        chipsEl.innerHTML = state.products.slice(0, 8).map(p => `
            <button type="button" class="prod-chip" onclick="quickAddProduct(${p.id})" title="Click to add to order">
                <span class="chip-add-plus">+</span>
                <span class="chip-name">${escapeHtml(p.name)}</span>
                <span class="chip-price">Rs.${formatMoney(p.selling_price)}</span>
                <span class="chip-stock">${p.available_qty} left</span>
            </button>
        `).join('');
    }

    const userSel = document.getElementById('orderAssignee');
    if (userSel) {
        userSel.innerHTML = '<option value="">Select Assignee...</option>';
        state.users.forEach((u, idx) => {
            const opt = document.createElement('option');
            opt.value = u.id;
            opt.textContent = `${u.name} (${u.role})`;
            if (idx === 0) opt.selected = true;
            userSel.appendChild(opt);
        });
    }
}

function populateCitySelect(elementId) {
    const sel = document.getElementById(elementId);
    if (!sel || sel.tagName !== 'SELECT') return;
    sel.innerHTML = '<option value="">Select City...</option>';
    state.cities.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = `${c.name} (${c.district_name})`;
        sel.appendChild(opt);
    });
}

function setCityComboboxValue(hiddenId, cityId) {
    const hidden = document.getElementById(hiddenId);
    const input = document.getElementById('citySearchInput');
    const clearBtn = document.getElementById('btnClearCity');
    if (!hidden) return;

    if (!cityId) {
        hidden.value = '';
        if (input) input.value = '';
        if (clearBtn) clearBtn.classList.add('hidden');
        return;
    }

    const found = state.cities.find(c => Number(c.id) === Number(cityId));
    hidden.value = String(cityId);
    if (input) {
        input.value = found ? `${found.name} (${found.district_name})` : '';
    }
    if (clearBtn) {
        clearBtn.classList.toggle('hidden', !(input && input.value.trim()));
    }
}

function syncCityComboboxFromHidden(hiddenId) {
    const hidden = document.getElementById(hiddenId);
    if (hidden && hidden.tagName === 'INPUT' && hidden.value) {
        setCityComboboxValue(hiddenId, hidden.value);
    }
}

function initCityCombobox() {
    const combobox = document.getElementById('orderCityCombobox');
    const hidden = document.getElementById('cityId');
    const input = document.getElementById('citySearchInput');
    const menu = document.getElementById('cityDropdownMenu');
    const clearBtn = document.getElementById('btnClearCity');
    if (!combobox || !hidden || !input || !menu) return;

    let activeIndex = -1;
    let currentMatches = [];

    function filterCities(query) {
        const q = query.trim().toLowerCase();
        if (!q) return state.cities.slice(0, 80);

        const scored = [];
        for (const c of state.cities) {
            const nameL = c.name.toLowerCase();
            const distL = (c.district_name || '').toLowerCase();
            const postalL = (c.postal_code || '').toLowerCase();
            if (nameL.includes(q) || distL.includes(q) || postalL.includes(q)) {
                const rank = nameL.startsWith(q) ? 0 : (distL.startsWith(q) ? 1 : 2);
                scored.push({ city: c, rank });
            }
        }
        scored.sort((a, b) => a.rank - b.rank || a.city.name.localeCompare(b.city.name));
        return scored.map(s => s.city);
    }

    function highlightMatch(text, query) {
        const safe = escapeHtml(text);
        const q = query.trim();
        if (!q) return safe;
        const idx = text.toLowerCase().indexOf(q.toLowerCase());
        if (idx === -1) return safe;
        return (
            escapeHtml(text.slice(0, idx)) +
            '<mark class="city-hl">' + escapeHtml(text.slice(idx, idx + q.length)) + '</mark>' +
            escapeHtml(text.slice(idx + q.length))
        );
    }

    function renderMenu(query) {
        currentMatches = filterCities(query);
        activeIndex = currentMatches.length > 0 ? 0 : -1;

        if (!currentMatches.length) {
            menu.innerHTML = '<div class="city-option-empty">No matching city found. Try another town or district.</div>';
            menu.classList.remove('hidden');
            return;
        }

        const selectedId = Number(hidden.value);
        menu.innerHTML = currentMatches.map((c, idx) => `
            <div class="city-option ${idx === activeIndex ? 'highlighted' : ''} ${c.id === selectedId ? 'selected' : ''}"
                 data-idx="${idx}" data-city-id="${c.id}">
                <div class="city-opt-main">
                    <span class="city-opt-name">${highlightMatch(c.name, query)}</span>
                    ${c.postal_code ? `<span class="city-opt-postal">${escapeHtml(c.postal_code)}</span>` : ''}
                </div>
                <span class="city-dist-tag">${highlightMatch(c.district_name || '', query)}</span>
            </div>
        `).join('');
        menu.classList.remove('hidden');
    }

    function selectCity(city) {
        setCityComboboxValue('cityId', city.id);
        menu.classList.add('hidden');
        calculateOrderRates();
    }

    function updateHighlight() {
        const items = menu.querySelectorAll('.city-option');
        items.forEach((el, idx) => {
            el.classList.toggle('highlighted', idx === activeIndex);
        });
        if (activeIndex >= 0 && items[activeIndex]) {
            items[activeIndex].scrollIntoView({ block: 'nearest' });
        }
    }

    input.addEventListener('focus', () => {
        // Show full list or filtered matches on focus
        const q = hidden.value ? '' : input.value;
        renderMenu(q);
    });

    input.addEventListener('input', () => {
        hidden.value = '';
        if (clearBtn) clearBtn.classList.toggle('hidden', !input.value.trim());
        renderMenu(input.value);
    });

    input.addEventListener('keydown', e => {
        if (menu.classList.contains('hidden')) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                renderMenu(input.value);
            }
            return;
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (currentMatches.length) {
                activeIndex = (activeIndex + 1) % currentMatches.length;
                updateHighlight();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (currentMatches.length) {
                activeIndex = (activeIndex - 1 + currentMatches.length) % currentMatches.length;
                updateHighlight();
            }
        } else if (e.key === 'Enter') {
            if (activeIndex >= 0 && currentMatches[activeIndex]) {
                e.preventDefault();
                selectCity(currentMatches[activeIndex]);
            }
        } else if (e.key === 'Escape') {
            menu.classList.add('hidden');
        }
    });

    menu.addEventListener('mousedown', e => {
        const opt = e.target.closest('.city-option');
        if (!opt) return;
        e.preventDefault();
        const cid = parseInt(opt.dataset.cityId, 10);
        const city = state.cities.find(c => Number(c.id) === cid);
        if (city) selectCity(city);
    });

    input.addEventListener('blur', () => {
        setTimeout(() => {
            menu.classList.add('hidden');
            const val = input.value.trim();
            if (!val) {
                if (hidden.value) {
                    hidden.value = '';
                    calculateOrderRates();
                }
                if (clearBtn) clearBtn.classList.add('hidden');
                return;
            }

            if (!hidden.value) {
                const q = val.toLowerCase();
                const exact = state.cities.find(c =>
                    c.name.toLowerCase() === q ||
                    `${c.name} (${c.district_name})`.toLowerCase() === q
                );
                if (exact) {
                    selectCity(exact);
                } else if (currentMatches.length === 1) {
                    selectCity(currentMatches[0]);
                }
            }
        }, 120);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            setCityComboboxValue('cityId', '');
            calculateOrderRates();
            input.focus();
            renderMenu('');
        });
    }
}

// --- Analytics Dashboard ---
function bindDashboardEvents() {
    const periodEl = document.getElementById('dashPeriod');
    document.querySelectorAll('#dashPeriodPills .px-period-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#dashPeriodPills .px-period-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            if (periodEl) periodEl.value = btn.dataset.period || 'all';
            loadDashboard();
        });
    });
}

async function loadDashboard() {
    const periodEl = document.getElementById('dashPeriod');
    const period = periodEl ? periodEl.value : 'all';

    try {
        const res = await fetch(`api/dashboard.php?period=${encodeURIComponent(period)}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        const s = data.summary || {};
        const pr = data.profit || {};
        const totalOrders = Number(s.total_count) || 0;
        const salesCount = Number(s.converted_count) || 0;
        const pendingCnt = Number(s.pending_count) || 0;
        const inProgCnt = Number(s.inprogress_count) || 0;
        const delivCnt = Number(s.delivered_count) || 0;
        const retCnt = Number(s.returned_count) || 0;
        const cancCnt = Number(s.lost_count) || 0;
        const pct = (n, d) => (d > 0 ? Math.round((Number(n) / d) * 100) : 0);
        const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

        // Row 1: 4 Essential Executive KPI Cards
        setTxt('kpiTotalRevenue', `Rs. ${formatMoney(s.converted_amount || 0)}`);
        setTxt('kpiConvertedOrders', `${salesCount} sales`);
        setTxt('kpiDeliveredRate', `${pct(delivCnt, salesCount)}% delivered`);

        setTxt('kpiNetProfit', `Rs. ${formatMoney(pr.net_profit || 0)}`);
        setTxt('kpiProfitMargin', `${pr.profit_margin_pct || 0}% margin`);
        setTxt('kpiCogsNote', `COGS: Rs. ${formatMoney(pr.total_cogs || 0)}`);

        setTxt('kpiActiveCount', String(pendingCnt + inProgCnt));
        setTxt('kpiPendingPill', `${pendingCnt} pending`);
        setTxt('kpiInProgressNote', `${inProgCnt} in progress`);

        setTxt('kpiCodPending', `Rs. ${formatMoney(pr.cod_pending_amount || 0)}`);
        const lowBadge = document.getElementById('dashLowStockBadge');
        if (lowBadge) {
            const lc = Number(pr.low_stock_count || 0);
            lowBadge.textContent = `${lc} Low Stock`;
            lowBadge.classList.toggle('hidden', lc <= 0);
        }

        // Row 2 Left: 14-Day Trend + Fulfillment Pipeline Strip
        renderTrendChart(data.trend || []);
        const pipeEl = document.getElementById('dashPipelineStrip');
        if (pipeEl) {
            const stages = [
                { label: 'Pending', count: pendingCnt, dot: '#d97706', href: 'orders.php?status=pending' },
                { label: 'In Progress', count: inProgCnt, dot: '#2563eb', href: 'orders.php?status=confirmed' },
                { label: 'Delivered', count: delivCnt, dot: '#15803d', href: 'orders.php?status=delivered' },
                { label: 'Returned', count: retCnt, dot: '#dc2626', href: 'orders.php?status=returned' },
                { label: 'Cancelled', count: cancCnt, dot: '#94a3b8', href: 'orders.php?status=cancelled' },
            ];
            pipeEl.innerHTML = stages.map(st => `
                <a href="${st.href}" class="px-pipe-cell">
                    <span class="px-pipe-lbl"><i class="px-pipe-dot" style="background:${st.dot};"></i>${st.label}</span>
                    <strong class="px-pipe-val">${st.count}</strong>
                </a>
            `).join('');
        }

        // Row 2 Right: Recent Orders Live Feed
        const recEl = document.getElementById('dashRecentOrders');
        if (recEl) {
            const recent = data.recent_orders || [];
            if (!recent.length) {
                recEl.innerHTML = '<div class="empty-widget">No orders yet. Click + New Order to start.</div>';
            } else {
                recEl.innerHTML = recent.map(o => `
                    <a href="orders.php?q=${encodeURIComponent(o.order_number)}" class="px-recent-row">
                        <div class="px-recent-left">
                            <strong class="px-recent-name">${escapeHtml(o.customer_name)}</strong>
                            <span class="px-recent-meta">${escapeHtml(o.order_number)} &bull; ${escapeHtml(o.city_name || '-')}</span>
                        </div>
                        <div class="px-recent-right">
                            <strong class="px-recent-amt">Rs. ${formatMoney(o.total_amount)}</strong>
                            <span class="status-pill status-${escapeHtml(o.status)}" style="font-size:10px; padding:2px 8px;">${escapeHtml(String(o.status).replace(/_/g, ' '))}</span>
                        </div>
                    </a>
                `).join('');
            }
        }

        // Row 3: Operational Insights
        const maxCour = Math.max(1, ...(data.couriers || []).map(c => Number(c.total_amount)));
        renderDistList('dashCourierDist', (data.couriers || []).slice(0, 5).map(c => ({
            label: c.courier_name,
            right: `Rs. ${formatMoney(c.total_amount)} (${c.order_count})`,
            pct: Math.round((Number(c.total_amount) / maxCour) * 100),
        })), 'No courier data yet');

        const maxCity = Math.max(1, ...(data.top_cities || []).map(c => Number(c.order_count)));
        renderDistList('dashTopCities', (data.top_cities || []).slice(0, 6).map(c => ({
            label: c.city_name,
            right: `${c.order_count} orders`,
            pct: Math.round((Number(c.order_count) / maxCity) * 100),
        })), 'No city data yet');

        const maxPay = Math.max(1, ...(data.payments || []).map(p => Number(p.total_amount)));
        renderDistList('dashPaymentDist', (data.payments || []).map(p => ({
            label: p.payment_method.replace(/_/g, ' ').toUpperCase(),
            right: `Rs. ${formatMoney(p.total_amount)} (${p.order_count})`,
            pct: Math.round((Number(p.total_amount) / maxPay) * 100),
        })), 'No payment data yet');

        const srcEl = document.getElementById('dashSourcesList');
        if (srcEl) {
            const sources = data.sources || [];
            srcEl.innerHTML = sources.length ? sources.map(x => `
                <span class="px-src-chip">${escapeHtml(x.source_channel)} <strong>${pct(x.order_count, totalOrders)}%</strong></span>
            `).join('') : '';
        }
    } catch (err) {
        showToast('Failed to load dashboard', 'error');
    }
}

function renderDistList(containerId, items, emptyText) {
    const el = document.getElementById(containerId);
    if (!el) return;
    if (!items.length) {
        el.innerHTML = `<div class="empty-widget">${escapeHtml(emptyText)}</div>`;
        return;
    }
    el.innerHTML = `<div class="dist-list">${items.map(i => `
        <div>
            <div class="dist-row-head"><span>${escapeHtml(i.label)}</span><span class="px-dist-val">${escapeHtml(i.right)}</span></div>
            <div class="dist-bar-bg"><div class="dist-bar-fill" style="width:${i.pct}%;"></div></div>
        </div>
    `).join('')}</div>`;
}

function renderTrendChart(trend) {
    const el = document.getElementById('dashTrendChart');
    if (!el) return;
    if (!trend.length) {
        el.innerHTML = '<div class="empty-widget">No Trend Data</div>';
        return;
    }
    const w = 520, h = 175, padL = 22, padR = 16, padT = 16, padB = 26;
    const plotW = w - padL - padR;
    const plotH = h - padT - padB;
    const maxY = Math.max(1, ...trend.map(t => Math.max(t.total_orders, t.sales_orders)));
    const stepX = plotW / Math.max(1, trend.length - 1);

    const xyOrder = trend.map((t, i) => [padL + i * stepX, padT + plotH - (t.total_orders / maxY) * plotH]);
    const xySales = trend.map((t, i) => [padL + i * stepX, padT + plotH - (t.sales_orders / maxY) * plotH]);

    const ptsOrder = xyOrder.map(p => `${p[0].toFixed(1)},${p[1].toFixed(1)}`).join(' ');
    const ptsSales = xySales.map(p => `${p[0].toFixed(1)},${p[1].toFixed(1)}`).join(' ');
    const areaSales = `${padL},${padT + plotH} ${ptsSales} ${(padL + (trend.length - 1) * stepX).toFixed(1)},${padT + plotH}`;

    el.innerHTML = `
        <svg viewBox="0 0 ${w} ${h}" style="width:100%; height:180px; display:block;">
            <defs>
                <linearGradient id="pxSalesAreaGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#ff5a00" stop-opacity="0.22"/>
                    <stop offset="100%" stop-color="#ff5a00" stop-opacity="0.01"/>
                </linearGradient>
            </defs>
            ${[0, 0.5, 1].map(f => {
                const y = (padT + plotH * f).toFixed(1);
                return `<line x1="${padL}" y1="${y}" x2="${w - padR}" y2="${y}" stroke="#f1f3f6" stroke-width="1"/>`;
            }).join('')}
            <polygon fill="url(#pxSalesAreaGrad)" points="${areaSales}"/>
            <polyline fill="none" stroke="#cbd5e1" stroke-width="2" stroke-dasharray="4 3" points="${ptsOrder}"/>
            <polyline fill="none" stroke="#ff5a00" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round" points="${ptsSales}"/>
            ${xySales.map((p, i) => trend[i].sales_orders > 0 ? `<circle cx="${p[0].toFixed(1)}" cy="${p[1].toFixed(1)}" r="3.4" fill="#ffffff" stroke="#ff5a00" stroke-width="2.2"><title>${escapeHtml(trend[i].day)}: ${trend[i].sales_orders} sales / ${trend[i].total_orders} orders</title></circle>` : '').join('')}
            ${trend.map((t, i) => i % 2 === 0 ? `<text x="${(padL + i * stepX).toFixed(1)}" y="${h - 6}" font-size="10" fill="#94a3b8" text-anchor="middle">${escapeHtml(t.day)}</text>` : '').join('')}
        </svg>
    `;
}

// --- Orders Dashboard ---
function bindOrdersEvents() {
    const urlParams = new URLSearchParams(window.location.search);
    const urlStatus = urlParams.get('status');
    const urlQ = urlParams.get('q');
    if (urlStatus) {
        document.getElementById('filterStatus').value = urlStatus;
    }
    if (urlQ) {
        document.getElementById('filterSearch').value = urlQ;
    }

    document.getElementById('filterStatus').addEventListener('change', loadOrders);
    document.getElementById('filterChannel').addEventListener('change', loadOrders);
    document.getElementById('orderFilterBy').addEventListener('change', loadOrders);
    document.getElementById('orderPageSize').addEventListener('change', loadOrders);
    document.getElementById('filterSearch').addEventListener('input', debounce(loadOrders, 300));
    const btnReset = document.getElementById('btnResetOrderFilters');
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            document.getElementById('orderFilterBy').value = 'all';
            document.getElementById('filterSearch').value = '';
            document.getElementById('filterStatus').value = '';
            loadOrders();
        });
    }

    // Orders Batch Print selection bindings
    document.getElementById('selectAllOrders')?.addEventListener('change', e => {
        document.querySelectorAll('.order-row-check').forEach(cb => { cb.checked = e.target.checked; });
        updateOrdersSelectionUI();
    });
    document.getElementById('btnOrdersBatchLabels')?.addEventListener('click', () => openBatchPrint('label', 'orders'));
    document.getElementById('btnOrdersBatchInvoices')?.addEventListener('click', () => openBatchPrint('invoice', 'orders'));
    document.getElementById('btnOrdersBarLabels')?.addEventListener('click', () => openBatchPrint('label', 'orders'));
    document.getElementById('btnOrdersBarInvoices')?.addEventListener('click', () => openBatchPrint('invoice', 'orders'));
    document.getElementById('btnOrdersClearSel')?.addEventListener('click', () => {
        document.querySelectorAll('.order-row-check').forEach(cb => { cb.checked = false; });
        const selAll = document.getElementById('selectAllOrders');
        if (selAll) selAll.checked = false;
        updateOrdersSelectionUI();
    });

    // View mode toggle (Table vs Kanban Board)
    state.ordersViewMode = localStorage.getItem('oms_orders_view') || 'table';
    const btnTbl = document.getElementById('btnOrdersTableView');
    const btnKbn = document.getElementById('btnOrdersKanbanView');
    const applyViewBtnState = () => {
        if (btnTbl) btnTbl.classList.toggle('active', state.ordersViewMode === 'table');
        if (btnKbn) btnKbn.classList.toggle('active', state.ordersViewMode === 'kanban');
        document.getElementById('ordersTableCard')?.classList.toggle('hidden', state.ordersViewMode !== 'table');
        document.getElementById('ordersKanbanBoard')?.classList.toggle('hidden', state.ordersViewMode !== 'kanban');
    };
    applyViewBtnState();
    if (btnTbl) {
        btnTbl.addEventListener('click', () => {
            state.ordersViewMode = 'table';
            localStorage.setItem('oms_orders_view', 'table');
            applyViewBtnState();
        });
    }
    if (btnKbn) {
        btnKbn.addEventListener('click', () => {
            state.ordersViewMode = 'kanban';
            localStorage.setItem('oms_orders_view', 'kanban');
            applyViewBtnState();
            renderOrdersKanban(state.ordersList || []);
        });
    }

    document.getElementById('btnCloseSplitInspector')?.addEventListener('click', closeSplitInspector);
    document.getElementById('btnExpandOrderModal')?.addEventListener('click', () => {
        if (state.inspectedOrderId) viewOrder(state.inspectedOrderId);
    });
}

async function loadOrders() {
    const params = new URLSearchParams();
    const status = document.getElementById('filterStatus').value;
    const channel = document.getElementById('filterChannel').value;
    const filterBy = document.getElementById('orderFilterBy').value;
    const pageSize = document.getElementById('orderPageSize').value;
    const q = document.getElementById('filterSearch').value.trim();

    if (status) params.set('status', status);
    if (channel) params.set('channel', channel);
    if (filterBy) params.set('filter_by', filterBy);
    if (pageSize) params.set('page_size', pageSize);
    if (q) params.set('q', q);

    try {
        const res = await fetch(`api/orders.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        document.getElementById('statTotal').textContent = data.stats.total_orders || 0;
        document.getElementById('statWin').textContent = data.stats.win_orders || 0;

        const pendingCount = Number(data.stats.pending_orders || 0);
        const badge = document.getElementById('topbarPendingBadge');
        if (badge) {
            badge.textContent = pendingCount;
            badge.classList.toggle('hidden', pendingCount <= 0);
        }

        const tbody = document.getElementById('ordersTableBody');
        state.ordersList = data.orders || [];
        renderOrdersKanban(state.ordersList);

        if (!data.orders.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center muted" style="padding:36px;"><strong>No Results Found</strong><br>Try a different search or click + Add New Order.</td></tr>';
            updateOrdersSelectionUI();
            return;
        }

        tbody.innerHTML = data.orders.map(o => `
            <tr class="order-list-row ${Number(state.inspectedOrderId) === Number(o.id) ? 'order-row-selected' : ''}" data-order-id="${o.id}" style="cursor:pointer;" onclick="if (!event.target.closest('select,button,a,input')) inspectOrderSplit(${o.id});">
                <td style="text-align:center;">
                    <input type="checkbox" class="order-row-check" value="${o.id}" onchange="updateOrdersSelectionUI()" aria-label="Select order ${escapeHtml(o.order_number)}">
                </td>
                <td>
                    <div class="order-date-col">
                        <span class="order-date-main">${escapeHtml(String(o.created_at).slice(0, 10))}</span>
                        <span class="order-date-time">${escapeHtml(String(o.created_at).slice(11, 16))}</span>
                    </div>
                </td>
                <td>
                    <span class="order-code-badge">${escapeHtml(o.order_number)}</span>
                </td>
                <td>
                    <div class="cust-info-cell">
                        <span class="cust-name-main">${escapeHtml(o.customer_name)}</span>
                        ${Number(o.rto_count) > 0 ? `<span class="rto-tag">RTO: ${o.rto_count}</span>` : ''}
                    </div>
                    <div class="cust-meta-sub">
                        <span>&#128222; ${escapeHtml(o.customer_phone)}</span>
                        ${o.city_name ? ` &bull; <span class="muted">${escapeHtml(o.city_name)}</span>` : ''}
                    </div>
                </td>
                <td style="text-align:right;">
                    <strong class="order-amount-text">Rs. ${formatMoney(o.total_amount)}</strong>
                </td>
                <td style="text-align:center;">
                    ${canDo('update_order_status') ? `
                    <select class="status-badge-select status-${o.status}"
                            onchange="updateOrderStatus(${o.id}, this.value)">
                        ${STATUS_OPTIONS.map(s => `<option value="${s}" ${o.status === s ? 'selected' : ''}>${s.replace(/_/g, ' ')}</option>`).join('')}
                    </select>` : `<span class="status-pill status-${o.status}">${escapeHtml(String(o.status || '').replace(/_/g, ' '))}</span>`}
                </td>
                <td style="text-align:center;">
                    <div class="table-action-group">
                        <button type="button" class="btn btn-view-pill btn-action-icon-only" onclick="inspectOrderSplit(${o.id})" title="Inspect Order">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                        ${canDo('edit_order') && ['pending', 'confirmed', 'packing', 'ready_to_dispatch'].includes(o.status) ? `
                        <a href="add-order.php?edit=${o.id}" class="btn btn-edit-pill btn-action-icon-only" title="Edit Order">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        </a>` : ''}
                        <a href="print-label.php?id=${o.id}" target="_blank" class="btn btn-label-pill btn-action-icon-only" title="Print 4x6 Shipping Label">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                        </a>
                    </div>
                </td>
            </tr>
        `).join('');
        const selAll = document.getElementById('selectAllOrders');
        if (selAll) selAll.checked = false;
        updateOrdersSelectionUI();
    } catch (err) {
        showToast('Error loading orders', 'error');
    }
}

function getSelectedOrderIds(fallbackToVisible = false) {
    const checked = Array.from(document.querySelectorAll('.order-row-check:checked'))
        .map(cb => parseInt(cb.value, 10))
        .filter(id => id > 0);
    if (checked.length > 0 || !fallbackToVisible) return checked;
    return (state.ordersList || []).map(o => parseInt(o.id, 10)).filter(id => id > 0);
}

function updateOrdersSelectionUI() {
    const selected = getSelectedOrderIds(false);
    const bar = document.getElementById('ordersBatchBar');
    const badge = document.getElementById('ordersSelectedCountBadge');
    const lblBtnTxt = document.getElementById('btnOrdersBatchLabelsTxt');
    const invBtnTxt = document.getElementById('btnOrdersBatchInvoicesTxt');
    if (bar) bar.classList.toggle('hidden', selected.length === 0);
    if (badge) badge.textContent = `${selected.length} selected`;
    if (lblBtnTxt) lblBtnTxt.textContent = selected.length ? `Labels (${selected.length})` : 'Batch Labels';
    if (invBtnTxt) invBtnTxt.textContent = selected.length ? `Invoices (${selected.length})` : 'Batch Invoices';
}

function openBatchPrint(type, source = 'orders') {
    const ids = source === 'dispatch'
        ? (getSelectedDispatchIds().length
            ? getSelectedDispatchIds()
            : Array.from(document.querySelectorAll('.disp-row-check')).map(cb => parseInt(cb.value, 10)).filter(id => id > 0))
        : getSelectedOrderIds(true);

    if (!ids.length) {
        showToast('No orders available to batch print.', 'error');
        return;
    }
    const page = type === 'invoice' ? 'print-invoice.php' : 'print-label.php';
    window.open(`${page}?ids=${encodeURIComponent(ids.join(','))}`, '_blank');
}

async function updateOrderStatus(orderId, newStatus) {
    try {
        const res = await fetch('api/orders.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId, status: newStatus }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(`Order status updated to ${newStatus}`, 'success');
        loadOrders();
        loadMasterData(); // refresh available stock
    } catch (err) {
        showToast(err.message || 'Status update failed', 'error');
        loadOrders();
    }
}

async function viewOrder(orderId) {
    try {
        const res = await fetch(`api/orders.php?id=${orderId}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        const o = data.data;
        const phoneClean = String(o.customer_phone || '').replace(/[^0-9]/g, '');
        const waPhone = phoneClean.startsWith('0') ? '94' + phoneClean.slice(1) : phoneClean;
        const waLink = phoneClean ? `https://wa.me/${waPhone}` : '#';

        // Customer initials
        const nameParts = String(o.customer_name || 'Customer').trim().split(/\s+/);
        const initials = nameParts.length >= 2 
            ? (nameParts[0][0] + nameParts[1][0]).toUpperCase() 
            : (nameParts[0][0] || 'C').toUpperCase();

        const itemCount = (o.items || []).reduce((sum, i) => sum + Number(i.quantity || 1), 0);
        const weightKg = ((Number(o.total_weight_grams) || 0) / 1000).toFixed(3);

        document.getElementById('modalOrderTitle').innerHTML = `
            <div class="modal-title-main">
                <span class="view-order-pill">ORDER</span>
                <span class="view-order-num">#${escapeHtml(o.order_number)}</span>
                <span class="status-pill status-${o.status}">${escapeHtml(o.status.replace(/_/g, ' '))}</span>
            </div>
        `;
        const subTitleEl = document.getElementById('modalOrderSubtitle');
        if (subTitleEl) {
            subTitleEl.innerHTML = `
                <div class="modal-sub-details">
                    <span>&#128197; Placed: <strong>${escapeHtml(o.created_at)}</strong></span>
                    <span class="sub-sep">&bull;</span>
                    <span>Channel: <span class="channel-badge channel-${o.source_channel}">${escapeHtml(o.source_channel)}</span></span>
                </div>
            `;
        }

        document.getElementById('modalOrderBody').innerHTML = `
            <div class="order-view-container">
                <!-- 1. Top Executive Metric Strip (4 at-a-glance KPI cards) -->
                <div class="view-kpi-strip">
                    <div class="view-kpi-card kpi-total">
                        <div class="kpi-icon-wrap">&#128176;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">TOTAL PAYABLE</span>
                            <strong class="kpi-value">Rs. ${formatMoney(o.total_amount)}</strong>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128179;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">PAYMENT METHOD</span>
                            <strong class="kpi-value text-uppercase">${escapeHtml(o.payment_method || 'COD')}</strong>
                            <span class="kpi-sub-pill ${o.payment_method === 'cod' ? 'sub-cod' : 'sub-paid'}">
                                ${o.payment_method === 'cod' ? 'Cash on Delivery' : 'Prepaid'}
                            </span>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128666;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">COURIER PARTNER</span>
                            <strong class="kpi-value">${escapeHtml(o.courier_name || 'Unassigned')}</strong>
                            <span class="kpi-sub-pill">${o.tracking_number ? escapeHtml(o.tracking_number) : 'Pending Dispatch'}</span>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128230;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">PARCEL PACKAGE</span>
                            <strong class="kpi-value">${itemCount} ${itemCount === 1 ? 'Item' : 'Items'}</strong>
                            <span class="kpi-sub-pill">${weightKg} kg</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Two Balanced Core Cards (Recipient & Fulfillment) -->
                <div class="order-view-grid">
                    <!-- Recipient Information Card -->
                    <div class="order-view-card recipient-card">
                        <div class="view-card-head">
                            <div class="view-card-head-title">
                                <span class="head-icon">&#128100;</span>
                                <strong>Customer &amp; Shipping Destination</strong>
                            </div>
                            ${Number(o.rto_count) > 0 
                                ? `<span class="badge-rto-risk" title="Customer has returned orders">&#9888; ${o.rto_count} Returns (RTO Risk)</span>` 
                                : `<span class="badge-rto-clean" title="Good delivery history">&#10003; Safe Customer (0 RTO)</span>`}
                        </div>
                        <div class="view-card-body">
                            <div class="customer-hero-row">
                                <div class="customer-avatar-badge">${initials}</div>
                                <div class="customer-hero-details">
                                    <h4 class="cust-hero-name">${escapeHtml(o.customer_name)}</h4>
                                    <div class="cust-phone-actions">
                                        <a href="tel:${escapeHtml(o.customer_phone)}" class="btn-phone-link" title="Click to call">
                                            <span>&#128222;</span>
                                            <strong>${escapeHtml(o.customer_phone)}</strong>
                                        </a>
                                        ${phoneClean ? `
                                            <a href="${waLink}" target="_blank" class="btn-wa-action" title="Open WhatsApp chat">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.42-.101.825z"/></svg>
                                                <span>WhatsApp</span>
                                            </a>
                                        ` : ''}
                                    </div>
                                    ${o.customer_alt_phone ? `<div class="cust-alt-phone"><span class="muted">Alt Phone:</span> ${escapeHtml(o.customer_alt_phone)}</div>` : ''}
                                </div>
                            </div>

                            <div class="address-highlight-box">
                                <div class="address-city-bar">
                                    <span class="city-icon">&#128205;</span>
                                    <strong>${escapeHtml(o.city_name || 'City not specified')}</strong>
                                </div>
                                <p class="address-text">${escapeHtml(o.shipping_address || 'No address provided')}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Fulfillment & Order Control Card -->
                    <div class="order-view-card fulfillment-card">
                        <div class="view-card-head">
                            <div class="view-card-head-title">
                                <span class="head-icon">&#128203;</span>
                                <strong>Logistics &amp; Status Controls</strong>
                            </div>
                            <span class="channel-dot-badge dot-${o.source_channel || 'default'}">${escapeHtml(o.source_channel || 'Direct')}</span>
                        </div>
                        <div class="view-card-body">
                            <div class="control-status-box">
                                <label class="status-box-label">Current Status &amp; Quick Update:</label>
                                <div class="status-quick-row">
                                    <select class="input status-select-highlight status-${o.status}" onchange="updateOrderStatusModal(${o.id}, this.value)">
                                        ${STATUS_OPTIONS.map(s => `<option value="${s}" ${o.status === s ? 'selected' : ''}>${s.replace(/_/g, ' ').toUpperCase()}</option>`).join('')}
                                    </select>
                                    <span class="status-hint-text">&#8635; Auto-saves instantly</span>
                                </div>
                            </div>

                            <div class="logistics-detail-grid">
                                <div class="logistics-item">
                                    <span class="log-label">Assigned Courier</span>
                                    <strong class="log-val courier-pill-bold">${escapeHtml(o.courier_name || 'Not Assigned')}</strong>
                                </div>
                                <div class="logistics-item">
                                    <span class="log-label">Payment Type</span>
                                    <strong class="log-val text-uppercase">${escapeHtml(o.payment_method || 'COD')}</strong>
                                </div>
                                <div class="logistics-item" style="grid-column:1 / -1;">
                                    <span class="log-label">Tracking / Waybill Number ${o.courier_tracking_status ? `<span class="courier-sync-pill">${escapeHtml(o.courier_tracking_status)}</span>` : ''}</span>
                                    <div class="tracking-action-row">
                                        <input type="text" id="modalTrackingInput" class="input" value="${escapeHtml(o.tracking_number || '')}" placeholder="Enter AWB or Auto-Generate via API...">
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="saveOrderTracking(${o.id})">Save</button>
                                        <button type="button" class="btn btn-primary btn-sm" onclick="autoCreateWaybill(${o.id})" title="Create Waybill via Courier API">&#9889; Waybill</button>
                                        ${o.tracking_number ? `<button type="button" class="btn btn-outline-primary btn-sm" onclick="syncCourierStatus(${o.id})" title="Sync delivery status from courier">&#8635; Sync</button>` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Notes & Special Remarks (if present) -->
                ${o.notes ? `
                <div class="order-notes-banner">
                    <span class="notes-icon">&#128221;</span>
                    <div class="notes-body">
                        <strong>Order Remark &amp; Delivery Instructions:</strong>
                        <p>${escapeHtml(o.notes)}</p>
                    </div>
                </div>` : ''}

                <!-- 4. Products Table (Clean & Distinct) -->
                <div class="view-products-card">
                    <div class="products-card-head">
                        <div class="prod-head-left">
                            <span class="head-icon">&#128722;</span>
                            <strong>Ordered Products</strong>
                            <span class="prod-count-pill">${(o.items || []).length} SKU</span>
                        </div>
                        <span class="prod-head-hint">Package Weight: <strong>${weightKg} kg</strong></span>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table view-products-table">
                            <thead>
                                <tr>
                                    <th>PRODUCT DETAILS</th>
                                    <th style="width:130px; text-align:right;">UNIT PRICE</th>
                                    <th style="width:100px; text-align:center;">QUANTITY</th>
                                    <th style="width:140px; text-align:right;">LINE TOTAL</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${(o.items || []).map(i => `
                                    <tr>
                                        <td>
                                            <div class="prod-title-wrap">
                                                <div class="prod-box-icon">&#128230;</div>
                                                <div>
                                                    <strong class="v-prod-name">${escapeHtml(i.product_name)}</strong>
                                                    ${i.variant_label ? `<span class="brand-tag-pill" style="margin-left:6px; font-size:11px;">${escapeHtml(i.variant_label)}</span>` : ''}
                                                    <div class="v-prod-sku">SKU: <code>${escapeHtml(i.sku || 'N/A')}</code></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="text-align:right; font-weight:600; color:#334155;">Rs. ${formatMoney(i.unit_price)}</td>
                                        <td style="text-align:center;">
                                            <span class="qty-pill">&times; ${i.quantity}</span>
                                        </td>
                                        <td style="text-align:right; font-weight:800; color:var(--primary); font-size:14.5px;">Rs. ${formatMoney(i.line_total)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 5. Financial Receipt Summary -->
                <div class="view-receipt-layout">
                    <div class="receipt-card">
                        <div class="receipt-header">Payment &amp; Cost Breakdown</div>
                        <div class="receipt-row">
                            <span class="rc-label">Products Subtotal:</span>
                            <strong class="rc-val">Rs. ${formatMoney(o.subtotal)}</strong>
                        </div>
                        <div class="receipt-row">
                            <span class="rc-label">Delivery Fee:</span>
                            <span class="rc-val">+ Rs. ${formatMoney(o.delivery_fee)}</span>
                        </div>
                        ${Number(o.discount) > 0 ? `
                        <div class="receipt-row discount-row">
                            <span class="rc-label">Special Discount:</span>
                            <span class="rc-val text-danger">- Rs. ${formatMoney(o.discount)}</span>
                        </div>` : ''}
                        <div class="receipt-divider"></div>
                        <div class="receipt-row total-highlight-row">
                            <span class="rc-total-label">Total Payable:</span>
                            <strong class="rc-total-amount">Rs. ${formatMoney(o.total_amount)}</strong>
                        </div>
                        <div class="receipt-sub-footer">
                            <span>Settlement: <strong>${o.payment_method === 'cod' ? 'Collect on Delivery' : 'Prepaid'}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- 6. Status History Timeline -->
                ${o.history && o.history.length ? `
                <div class="view-timeline-card">
                    <div class="timeline-card-head">
                        <span class="head-icon">&#9200;</span>
                        <strong>Order Activity &amp; Status Timeline</strong>
                    </div>
                    <div class="timeline-flow">
                        ${o.history.map(h => `
                            <div class="timeline-node">
                                <div class="node-marker"></div>
                                <div class="node-body">
                                    <div class="node-header">
                                        <span class="status-badge-mini status-${h.new_status}">${escapeHtml(h.new_status ? h.new_status.replace(/_/g, ' ') : 'Updated')}</span>
                                        <span class="node-date">${escapeHtml(h.changed_at)}</span>
                                    </div>
                                    ${h.remark ? `<div class="node-desc">${escapeHtml(h.remark)}</div>` : ''}
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>` : ''}

                <!-- 7. Bottom Modal Actions -->
                <div class="view-modal-footer">
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="print-label.php?id=${o.id}" target="_blank" class="btn btn-primary btn-sm">
                            &#127991; 4&times;6 Label
                        </a>
                        <a href="print-invoice.php?id=${o.id}" target="_blank" class="btn btn-outline-primary btn-sm">
                            &#128424; Invoice PDF
                        </a>
                        ${canDo('edit_order') && ['pending', 'confirmed', 'packing', 'ready_to_dispatch'].includes(o.status) ? `
                        <a href="add-order.php?edit=${o.id}" class="btn btn-secondary btn-sm">
                            &#9998; Edit Order
                        </a>` : ''}
                        ${canDo('manage_payments') ? `
                        <a href="cod-reconciliation.php?order_id=${o.id}" class="btn btn-outline-primary btn-sm">
                            &#128179; Record Payment / Slip
                        </a>` : ''}
                        <button type="button" class="btn btn-primary btn-sm" style="background:#16a34a;" onclick="closeModal(); openNotifyModal(${o.id})">
                            &#128172; WhatsApp / SMS
                        </button>
                        ${canDo('manage_returns') && ['dispatched', 'delivered', 'returned'].includes(o.status) ? `
                        <a href="returns.php?order_id=${o.id}" class="btn btn-delete-pill-lg" style="padding:5px 11px; font-size:12px;">
                            &#8617; Process Return / RTO
                        </a>` : ''}
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
                </div>
            </div>
        `;
        document.getElementById('orderModal').classList.remove('hidden');
    } catch (err) {
        showToast('Failed to load order details', 'error');
    }
}

async function saveOrderTracking(orderId) {
    const inp = document.getElementById('modalTrackingInput');
    if (!inp) return;
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'save_tracking', order_id: orderId, tracking_number: inp.value.trim() }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message || 'Tracking number saved', 'success');
        if (document.getElementById('ordersTableBody')) loadOrders();
        viewOrder(orderId);
    } catch (err) {
        showToast(err.message || 'Failed to save tracking number', 'error');
    }
}

async function autoCreateWaybill(orderId) {
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'create_waybill', order_id: orderId }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message || 'Waybill created!', 'success');
        if (document.getElementById('ordersTableBody')) loadOrders();
        viewOrder(orderId);
    } catch (err) {
        showToast(err.message || 'Failed to create waybill', 'error');
    }
}

async function syncCourierStatus(orderId) {
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'sync_status', order_id: orderId }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message || 'Courier status synced', 'success');
        if (document.getElementById('ordersTableBody')) loadOrders();
        viewOrder(orderId);
    } catch (err) {
        showToast(err.message || 'Failed to sync status', 'error');
    }
}

function printOrderModal() {
    window.print();
}

async function updateOrderStatusModal(orderId, newStatus) {
    await updateOrderStatus(orderId, newStatus);
    viewOrder(orderId);
}

function closeModal() {
    document.getElementById('orderModal').classList.add('hidden');
}

// --- Add New Order Form ---
function bindQuickOrderEvents() {
    resetOrderDefaults();

    document.getElementById('btnToggleSmartPaste').addEventListener('click', () => {
        document.getElementById('smartPasteBox').classList.toggle('hidden');
    });
    document.getElementById('btnApplySmartPaste').addEventListener('click', applySmartPaste);
    document.getElementById('btnClearOrderTop').addEventListener('click', clearOrderForm);

    document.getElementById('orderCustomerId').addEventListener('change', onOrderCustomerChange);
    document.getElementById('btnLookupPhone').addEventListener('click', () => lookupInlineCustomerByPhone(false));
    const phoneInputEl = document.getElementById('custPhoneInput');
    phoneInputEl.addEventListener('input', debounce(() => {
        const digits = phoneInputEl.value.replace(/\D+/g, '');
        if (digits.length >= 9) {
            lookupInlineCustomerByPhone(true);
        }
    }, 450));
    phoneInputEl.addEventListener('blur', () => {
        const digits = phoneInputEl.value.replace(/\D+/g, '');
        if (digits.length >= 9 && !document.getElementById('orderCustomerId').value) {
            lookupInlineCustomerByPhone(true);
        }
    });
    // High-RTO Risk Popup modal buttons
    const closeRtoPopup = () => document.getElementById('rtoRiskModal')?.classList.add('hidden');
    document.getElementById('btnRtoDismiss')?.addEventListener('click', closeRtoPopup);
    document.getElementById('rtoRiskBackdrop')?.addEventListener('click', closeRtoPopup);
    document.getElementById('btnRtoRequireAdvance')?.addEventListener('click', () => {
        closeRtoPopup();
        const payBody = document.getElementById('addPaymentBody');
        const payCaret = document.getElementById('addPaymentCaret');
        if (payBody && payBody.classList.contains('hidden')) {
            payBody.classList.remove('hidden');
            if (payCaret) payCaret.classList.remove('collapsed');
        }
        const payMethodSel = document.getElementById('payMethod');
        if (payMethodSel && !payMethodSel.value) payMethodSel.value = 'bank_transfer';
        const payAmt = document.getElementById('payAmount');
        if (payAmt) {
            payAmt.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => { payAmt.focus(); payAmt.select(); }, 250);
        }
        showToast('Advance payment section opened — enter deposit amount.', 'success');
    });
    document.getElementById('btnInlineAddCustomer').addEventListener('click', () => openCustomerDrawer(null, 'add'));
    document.getElementById('orderProductPicker').addEventListener('change', onProductPicked);

    bindPillGroup('sourcePillGroup', 'sourceChannel');
    bindPillGroup('paymentPillGroup', 'paymentMethod', calculateOrderRates);

    initCityCombobox();
    document.getElementById('manualWeightToggle').addEventListener('change', e => {
        const inp = document.getElementById('orderWeightKg');
        inp.readOnly = !e.target.checked;
        if (!e.target.checked) updateOrderSummary();
        calculateOrderRates();
    });
    document.getElementById('orderWeightKg').addEventListener('input', calculateOrderRates);
    document.getElementById('orderDeliveryFee').addEventListener('input', updateOrderSummary);
    document.getElementById('orderDiscount').addEventListener('input', updateOrderSummary);
    document.getElementById('payAmount').addEventListener('input', updateOrderSummary);

    document.getElementById('autoGenProdDesc').addEventListener('change', syncAutoDescription);
    document.getElementById('orderDescription').addEventListener('input', e => {
        document.getElementById('orderDescCount').textContent = e.target.value.length;
    });
    document.getElementById('orderRemark').addEventListener('input', e => {
        document.getElementById('orderRemarkCount').textContent = e.target.value.length;
    });
    document.querySelectorAll('.remark-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            const el = document.getElementById('orderRemark');
            const tag = btn.dataset.tag;
            const current = el.value.trim();
            if (!current.includes(tag)) {
                const next = current ? `${current}, ${tag}` : tag;
                el.value = next.slice(0, 50);
                document.getElementById('orderRemarkCount').textContent = el.value.length;
            }
        });
    });

    document.getElementById('addPaymentHeader').addEventListener('click', () => {
        const body = document.getElementById('addPaymentBody');
        const header = document.getElementById('addPaymentHeader');
        body.classList.toggle('hidden');
        if (header) header.classList.toggle('collapsed', body.classList.contains('hidden'));
    });

    document.getElementById('btnClearOrder').addEventListener('click', () => {
        const editId = parseInt(document.getElementById('editOrderId')?.value || '0', 10);
        if (editId > 0) {
            window.location.href = 'orders.php';
        } else {
            clearOrderForm();
        }
    });
    document.getElementById('btnSaveAsSale').addEventListener('click', () => submitQuickOrder(null, 'confirmed'));
    document.getElementById('quickOrderForm').addEventListener('submit', e => submitQuickOrder(e, 'pending'));

    const editOrderId = parseInt(document.getElementById('editOrderId')?.value || '0', 10);
    if (editOrderId > 0) {
        loadOrderForEdit(editOrderId);
    }
}

async function loadOrderForEdit(orderId) {
    try {
        const res = await fetch(`api/orders.php?id=${orderId}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Order not found');
        const o = data.data;

        const editable = ['pending', 'confirmed', 'packing', 'ready_to_dispatch'];
        if (!editable.includes(o.status)) {
            showToast(`Order #${o.order_number} cannot be edited (Status: ${o.status})`, 'error');
            setTimeout(() => { window.location.href = 'orders.php'; }, 1200);
            return;
        }

        const pageTitleEl = document.getElementById('pageTitle');
        if (pageTitleEl) pageTitleEl.textContent = `Edit Order #${o.order_number}`;
        const bcEl = document.getElementById('orderFormBreadcrumbCurrent');
        if (bcEl) bcEl.textContent = `Edit #${o.order_number}`;
        const subEl = document.getElementById('orderFormSubtitle');
        if (subEl) subEl.textContent = `Editing order placed on ${o.created_at} (Status: ${o.status.replace(/_/g, ' ')}). Stock reservations adjust automatically.`;

        document.getElementById('btnSaveAsSale').classList.add('hidden');
        document.getElementById('btnSubmitOrder').textContent = 'Update Order ✓';
        document.getElementById('btnClearOrder').textContent = 'Cancel';

        document.getElementById('custPhoneInput').value = o.customer_phone || '';
        document.getElementById('custNameInput').value = o.customer_name || '';
        document.getElementById('shippingAddress').value = o.shipping_address || '';
        if (o.customer_id) document.getElementById('orderCustomerId').value = o.customer_id;
        setCityComboboxValue('cityId', o.city_id);

        state.orderItems = (o.items || []).map(i => {
            const prod = state.products.find(p => Number(p.id) === Number(i.product_id));
            return {
                product_id: Number(i.product_id),
                variant_id: i.variant_id ? Number(i.variant_id) : null,
                variant_label: i.variant_label || '',
                name: i.product_name,
                sku: i.sku || (prod ? prod.sku : ''),
                base_sku: prod ? (prod.sku || '') : (i.sku || ''),
                selling_price: parseFloat(i.unit_price),
                base_selling_price: prod ? parseFloat(prod.selling_price) : parseFloat(i.unit_price),
                weight_grams: Number(i.unit_weight_grams || 0),
                quantity: Number(i.quantity || 1),
                variants: prod && Array.isArray(prod.variants) ? prod.variants : [],
            };
        });
        renderOrderItemsTable();

        // Channel & payment pills
        document.getElementById('sourceChannel').value = o.source_channel || 'whatsapp';
        document.querySelectorAll('#sourcePillGroup .seg-pill').forEach(b => b.classList.toggle('active', b.dataset.val === o.source_channel));

        document.getElementById('paymentMethod').value = o.payment_method || 'cod';
        document.querySelectorAll('#paymentPillGroup .seg-pill').forEach(b => b.classList.toggle('active', b.dataset.val === o.payment_method));

        if (o.created_by) document.getElementById('orderAssignee').value = o.created_by;
        if (o.courier_id) document.getElementById('orderCourierId').value = o.courier_id;
        document.getElementById('orderDiscount').value = parseFloat(o.discount || 0);
        document.getElementById('orderDeliveryFee').value = parseFloat(o.delivery_fee || 0);

        const autoDescCb = document.getElementById('autoGenProdDesc');
        if (autoDescCb) autoDescCb.checked = false;
        const descEl = document.getElementById('orderDescription');
        if (descEl) {
            descEl.value = o.notes || '';
            document.getElementById('orderDescCount').textContent = descEl.value.length;
        }

        const savedFee = parseFloat(o.delivery_fee || 0);
        await calculateOrderRates();
        if (savedFee > 0) {
            document.getElementById('orderDeliveryFee').value = savedFee;
            updateOrderSummary();
        }
    } catch (err) {
        showToast(err.message || 'Failed to load order for editing', 'error');
    }
}

function bindPillGroup(groupId, hiddenInputId, onChange = null) {
    const group = document.getElementById(groupId);
    const hidden = document.getElementById(hiddenInputId);
    if (!group || !hidden) return;
    group.querySelectorAll('.seg-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            group.querySelectorAll('.seg-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            hidden.value = btn.dataset.val;
            if (onChange) onChange();
        });
    });
}

function applySmartPaste() {
    const raw = document.getElementById('smartPasteText').value.trim();
    if (!raw) {
        showToast('Paste a customer message first', 'error');
        return;
    }

    // Extract Sri Lankan phone number
    const phoneMatch = raw.match(/(?:\+94|0)?\s*7\d[\s-]?\d{3}[\s-]?\d{4}/);
    let phone = '';
    if (phoneMatch) {
        phone = phoneMatch[0].replace(/[\s-]/g, '');
        if (phone.startsWith('+94')) phone = '0' + phone.slice(3);
        else if (phone.length === 9 && phone.startsWith('7')) phone = '0' + phone;
        document.getElementById('custPhoneInput').value = phone;
    }

    // Split remaining parts by newline or comma
    const cleaned = phoneMatch ? raw.replace(phoneMatch[0], '') : raw;
    const parts = cleaned.split(/[\n,]+/).map(s => s.trim()).filter(Boolean);
    if (parts.length > 0 && !document.getElementById('custNameInput').value.trim()) {
        document.getElementById('custNameInput').value = parts[0];
    }
    if (parts.length > 1) {
        document.getElementById('shippingAddress').value = parts.slice(1).join(', ');
    }

    // Auto-detect city from seeded cities list
    const lowerRaw = raw.toLowerCase();
    const matchedCity = state.cities.find(c => lowerRaw.includes(c.name.toLowerCase().split(' - ')[0]));
    if (matchedCity) {
        setCityComboboxValue('cityId', matchedCity.id);
    }

    if (phone) lookupInlineCustomerByPhone(true);
    calculateOrderRates();
    showToast('Smart Paste applied!', 'success');
}

async function lookupInlineCustomerByPhone(silentNotFound = false) {
    const phone = document.getElementById('custPhoneInput').value.trim();
    if (!phone) return;

    const foundPill = document.getElementById('customerFoundPill');
    const warnEl = document.getElementById('rtoWarning');
    foundPill.classList.add('hidden');
    warnEl.classList.add('hidden');

    try {
        const res = await fetch(`api/master_data.php?phone=${encodeURIComponent(phone)}`);
        const data = await res.json();
        if (data.customer) {
            fillCustomerFields(data.customer);
            const matchedOpt = state.customers.find(c => Number(c.id) === Number(data.customer.id));
            if (matchedOpt) document.getElementById('orderCustomerId').value = matchedOpt.id;
            foundPill.textContent = `Existing Customer Loaded: ${data.customer.name} (${data.customer.phone})`;
            foundPill.classList.remove('hidden');
        } else if (!silentNotFound) {
            showToast('New customer — fill name & address to auto-save on order');
        }
    } catch (err) {
        if (!silentNotFound) showToast('Lookup failed', 'error');
    }
}

function resetOrderDefaults() {
    document.getElementById('orderDateDisplay').value = new Date().toLocaleString('en-GB', {
        day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true
    });
    document.getElementById('payDate').value = new Date().toISOString().slice(0, 10);
    document.getElementById('payRefId').value = 'PAY-' + Math.random().toString(36).substring(2, 10).toUpperCase();
}

function syncAutoDescription() {
    const cb = document.getElementById('autoGenProdDesc');
    const descEl = document.getElementById('orderDescription');
    if (cb.checked) {
        const text = state.orderItems.map(i => `${i.quantity}x ${i.name}`).join(', ').slice(0, 500);
        descEl.value = text;
        document.getElementById('orderDescCount').textContent = text.length;
    }
}

function clearOrderForm() {
    document.getElementById('quickOrderForm').reset();
    state.orderItems = [];
    setCityComboboxValue('cityId', '');
    document.getElementById('orderCourierId').value = '';
    document.querySelectorAll('#sourcePillGroup .seg-pill').forEach(b => b.classList.toggle('active', b.dataset.val === 'whatsapp'));
    document.querySelectorAll('#paymentPillGroup .seg-pill').forEach(b => b.classList.toggle('active', b.dataset.val === 'cod'));
    document.getElementById('orderCourierCards').innerHTML = `
        <div class="empty-courier-hint">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ff5a00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
            <span>Select <strong>Delivery City</strong> &amp; add <strong>Products</strong> to compare live courier rates automatically.</span>
        </div>`;
    document.getElementById('customerFoundPill').classList.add('hidden');
    document.getElementById('rtoWarning').classList.add('hidden');
    document.getElementById('customerMiniMeta').classList.add('hidden');
    renderOrderItemsTable();
    resetOrderDefaults();
    document.getElementById('orderDescCount').textContent = '0';
    document.getElementById('orderRemarkCount').textContent = '0';
    updateOrderSummary();
}

function fillCustomerFields(cust) {
    const warnEl = document.getElementById('rtoWarning');
    const miniMeta = document.getElementById('customerMiniMeta');
    warnEl.classList.add('hidden');

    document.getElementById('custPhoneInput').value = cust.phone || '';
    document.getElementById('custNameInput').value = cust.name || '';
    document.getElementById('shippingAddress').value = cust.address || '';

    document.getElementById('infoRefId').textContent = cust.reference_id || '-';
    document.getElementById('infoEmail').textContent = cust.email || '-';
    document.getElementById('infoPhone2').textContent = cust.alt_phone || '-';
    miniMeta.classList.remove('hidden');

    if (cust.city_id) {
        setCityComboboxValue('cityId', cust.city_id);
        calculateOrderRates();
    }
    const rtoCount = Math.max(Number(cust.rto_count || 0), Number(cust.returned_orders || 0));
    const totalOrd = Number(cust.total_orders || 0);
    const rtoPct = cust.rto_rate_pct !== undefined
        ? Number(cust.rto_rate_pct)
        : (totalOrd > 0 ? Math.round((rtoCount / totalOrd) * 1000) / 10 : (rtoCount > 0 ? 100 : 0));

    if (rtoCount > 0) {
        warnEl.innerHTML = `<strong>&#9888; High RTO Risk:</strong> ${escapeHtml(cust.name || 'Customer')} has <strong>${rtoCount} returned order(s)</strong>${totalOrd > 0 ? ` out of ${totalOrd} (${rtoPct}% RTO rate)` : ''}. Consider taking an advance deposit before dispatching COD.`;
        warnEl.classList.remove('hidden');
        showRtoRiskPopup(cust, rtoCount, totalOrd, rtoPct);
    }
}

function showRtoRiskPopup(cust, rtoCount, totalOrd, rtoPct) {
    const modal = document.getElementById('rtoRiskModal');
    const body  = document.getElementById('rtoRiskBody');
    const sub   = document.getElementById('rtoRiskSubtitle');
    if (!modal || !body) return;

    const key = String(cust.id || cust.phone || '');
    if (key && state.lastRtoPopupKey === key) return;
    state.lastRtoPopupKey = key;

    if (sub) {
        sub.textContent = `${cust.name || 'Customer'} (${cust.phone || ''}) — ${rtoCount} returned parcel(s) on record`;
    }

    const recentReturns = Array.isArray(cust.recent_returns) ? cust.recent_returns : [];
    const returnsListHtml = recentReturns.length
        ? `<div class="px-rto-returns-list">
                <div style="font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Recent Returned / Cancelled Orders</div>
                ${recentReturns.map(r => `
                    <div class="px-rto-ret-row">
                        <span style="font-family:var(--font-mono); font-weight:700;">${escapeHtml(r.order_number)}</span>
                        <span class="muted" style="font-size:11.5px;">${escapeHtml(String(r.created_at || '').slice(0, 10))}</span>
                        <span class="status-pill status-${escapeHtml(r.status)}" style="font-size:10px; padding:2px 8px;">${escapeHtml(r.status)}</span>
                        <strong style="font-family:var(--font-mono);">Rs. ${formatMoney(r.total_amount)}</strong>
                    </div>
                `).join('')}
           </div>`
        : '';

    body.innerHTML = `
        <div class="px-rto-stats-grid">
            <div class="px-rto-stat-box is-danger">
                <span>RETURNS / RTO</span>
                <strong>${rtoCount}</strong>
            </div>
            <div class="px-rto-stat-box">
                <span>TOTAL ORDERS</span>
                <strong>${totalOrd || rtoCount}</strong>
            </div>
            <div class="px-rto-stat-box is-warn">
                <span>RTO RATE</span>
                <strong>${rtoPct}%</strong>
            </div>
        </div>
        ${returnsListHtml}
        <p style="margin:14px 0 0; font-size:12.5px; color:#475569; line-height:1.5;">
            <strong>Recommendation:</strong> Confirm delivery address via phone/WhatsApp or collect a partial <strong>Advance Bank Transfer</strong> before shipping COD.
        </p>
    `;
    modal.classList.remove('hidden');
}

function onOrderCustomerChange() {
    const custId = parseInt(document.getElementById('orderCustomerId').value, 10);
    const cust = state.customers.find(c => Number(c.id) === custId);
    document.getElementById('customerFoundPill').classList.add('hidden');

    if (!cust) {
        document.getElementById('customerMiniMeta').classList.add('hidden');
        document.getElementById('rtoWarning').classList.add('hidden');
        return;
    }
    fillCustomerFields(cust);
}

function quickAddProduct(prodId) {
    const prod = state.products.find(p => Number(p.id) === Number(prodId));
    if (!prod) return;

    const variants = Array.isArray(prod.variants) ? prod.variants : [];
    const defaultVar = variants.length ? (variants.find(v => Number(v.available_qty) > 0) || variants[0]) : null;
    const defaultVarId = defaultVar ? Number(defaultVar.id) : null;

    const existing = state.orderItems.find(i =>
        i.product_id === Number(prodId) && (i.variant_id || null) === defaultVarId
    );
    if (existing) {
        existing.quantity += 1;
    } else {
        const varPrice = (defaultVar && defaultVar.price_override !== null && defaultVar.price_override !== '')
            ? parseFloat(defaultVar.price_override)
            : (parseFloat(prod.selling_price) || 0);
        state.orderItems.push({
            product_id: Number(prodId),
            variant_id: defaultVarId,
            variant_label: defaultVar ? defaultVar.variant_name : '',
            name: prod.name,
            sku: (defaultVar && defaultVar.sku) ? defaultVar.sku : (prod.sku || ''),
            base_sku: prod.sku || '',
            selling_price: varPrice,
            base_selling_price: parseFloat(prod.selling_price) || 0,
            weight_grams: parseInt(prod.weight_grams, 10) || 500,
            quantity: 1,
            variants,
        });
    }
    renderOrderItemsTable();
    calculateOrderRates();
}

function onProductPicked(e) {
    const prodId = parseInt(e.target.value, 10);
    e.target.value = '';
    if (prodId) quickAddProduct(prodId);
}

function renderOrderItemsTable() {
    const tbody = document.getElementById('orderItemsTableBody');
    if (!state.orderItems.length) {
        tbody.innerHTML = `<tr>
            <td colspan="5" class="empty-table-cell">
                <div class="empty-cart-hint">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                    <p>No products added yet</p>
                    <span>Tap a quick-add chip above or choose from the dropdown</span>
                </div>
            </td>
        </tr>`;
        updateOrderSummary();
        return;
    }

    tbody.innerHTML = state.orderItems.map((item, idx) => {
        const hasVariants = Array.isArray(item.variants) && item.variants.length > 0;
        const variantSelectHtml = hasVariants ? `
            <div style="margin-top:5px;">
                <select class="input item-variant-select" onchange="changeOrderItemVariant(${idx}, this.value)" style="padding:4px 8px; font-size:12px; height:auto; max-width:240px;">
                    ${item.variants.map(v => `
                        <option value="${v.id}" ${Number(item.variant_id) === Number(v.id) ? 'selected' : ''}>
                            ${escapeHtml(v.variant_name)} (Avail: ${v.available_qty})
                        </option>
                    `).join('')}
                </select>
            </div>
        ` : '';
        return `
        <tr>
            <td>
                <div style="font-weight:700; color:#0f172a; font-size:13.5px;">${escapeHtml(item.name)}</div>
                <div style="font-size:11.5px; color:#64748b;">SKU: ${escapeHtml(item.sku || 'N/A')}</div>
                ${variantSelectHtml}
            </td>
            <td style="text-align:center;">
                <div class="qty-stepper">
                    <button type="button" class="qty-btn" onclick="stepOrderItemQty(${idx}, -1)" title="Decrease quantity">-</button>
                    <input type="number" class="qty-val" min="1" value="${item.quantity}" onchange="updateOrderItemQty(${idx}, this.value)">
                    <button type="button" class="qty-btn" onclick="stepOrderItemQty(${idx}, 1)" title="Increase quantity">+</button>
                </div>
            </td>
            <td style="text-align:right; font-weight:600; color:#334155;">Rs. ${formatMoney(item.selling_price)}</td>
            <td style="text-align:right; font-weight:800; color:var(--primary); font-size:14.5px;">Rs. ${formatMoney(item.selling_price * item.quantity)}</td>
            <td style="text-align:center;">
                <button type="button" class="btn-icon-danger" onclick="removeOrderItem(${idx})" title="Remove item">&times;</button>
            </td>
        </tr>
    `;
    }).join('');
    updateOrderSummary();
}

function changeOrderItemVariant(idx, variantIdStr) {
    const item = state.orderItems[idx];
    if (!item || !Array.isArray(item.variants)) return;
    const vid = parseInt(variantIdStr, 10) || null;
    const v = item.variants.find(x => Number(x.id) === vid);
    if (!v) return;

    item.variant_id = Number(v.id);
    item.variant_label = v.variant_name;
    item.sku = v.sku || item.base_sku || item.sku;
    item.selling_price = (v.price_override !== null && v.price_override !== '')
        ? parseFloat(v.price_override)
        : (item.base_selling_price ?? item.selling_price);
    renderOrderItemsTable();
    calculateOrderRates();
}

function stepOrderItemQty(idx, delta) {
    if (!state.orderItems[idx]) return;
    const next = Math.max(1, state.orderItems[idx].quantity + delta);
    state.orderItems[idx].quantity = next;
    renderOrderItemsTable();
    calculateOrderRates();
}

function updateOrderItemQty(idx, val) {
    const qty = Math.max(1, parseInt(val, 10) || 1);
    if (state.orderItems[idx]) {
        state.orderItems[idx].quantity = qty;
        renderOrderItemsTable();
        calculateOrderRates();
    }
}

function removeOrderItem(idx) {
    state.orderItems.splice(idx, 1);
    renderOrderItemsTable();
    calculateOrderRates();
}

function getOrderTotals() {
    let subtotal = 0;
    let autoWeightGrams = 0;
    state.orderItems.forEach(i => {
        subtotal += i.selling_price * i.quantity;
        autoWeightGrams += i.weight_grams * i.quantity;
    });

    const isManual = document.getElementById('manualWeightToggle').checked;
    const totalWeightGrams = isManual
        ? Math.max(1, Math.round((parseFloat(document.getElementById('orderWeightKg').value) || 0) * 1000))
        : autoWeightGrams;

    const discount = parseFloat(document.getElementById('orderDiscount').value) || 0;
    return { subtotal, autoWeightGrams, totalWeightGrams, discount };
}

function updateOrderSummary() {
    const { subtotal, autoWeightGrams, discount } = getOrderTotals();
    if (!document.getElementById('manualWeightToggle').checked) {
        document.getElementById('orderWeightKg').value = (autoWeightGrams / 1000).toFixed(3);
    }
    const delivery = parseFloat(document.getElementById('orderDeliveryFee').value) || 0;
    const total = Math.max(0, subtotal - discount + delivery);
    const paid = Math.max(0, parseFloat(document.getElementById('payAmount').value) || 0);
    const balance = Math.max(0, total - paid);

    document.getElementById('sumSubtotal').textContent = `Rs. ${formatMoney(subtotal)}`;
    document.getElementById('sumTotal').textContent = `Rs. ${formatMoney(total)}`;
    document.getElementById('payTotalDisplay').textContent = `Rs ${formatMoney(total)}`;
    document.getElementById('payPaidDisplay').textContent = `Rs ${formatMoney(paid)}`;
    document.getElementById('payBalanceDisplay').textContent = `Rs ${formatMoney(balance)}`;

    const codHint = document.getElementById('codBalanceHint');
    if (codHint) {
        codHint.textContent = paid > 0 ? `Paid: Rs. ${formatMoney(paid)} · Balance: Rs. ${formatMoney(balance)}` : '';
    }
    syncAutoDescription();
}

async function calculateOrderRates() {
    updateOrderSummary();
    const cityId = parseInt(document.getElementById('cityId').value, 10);
    const { subtotal, totalWeightGrams, discount } = getOrderTotals();
    const container = document.getElementById('orderCourierCards');

    if (!cityId || totalWeightGrams <= 0) {
        container.innerHTML = '<div class="muted" style="font-size:12.5px; padding:10px; background:#f8fafc; border-radius:8px; border:1px dashed var(--border);">Select Delivery City &amp; Products to compare couriers automatically.</div>';
        return;
    }

    const codAmount = document.getElementById('paymentMethod').value === 'cod'
        ? Math.max(0, subtotal - discount)
        : 0;

    try {
        const res = await fetch(`api/calculate_rate.php?city_id=${cityId}&weight_grams=${totalWeightGrams}&cod_amount=${codAmount}`);
        const data = await res.json();
        if (data.status !== 'success' || !data.rates.length) {
            container.innerHTML = '<div class="muted" style="font-size:12.5px;">No courier rates mapped for this city.</div>';
            return;
        }

        const hiddenCour = document.getElementById('orderCourierId');
        let selectedId = parseInt(hiddenCour.value, 10);
        if (!selectedId || !data.rates.some(r => r.courier_id === selectedId)) {
            selectedId = data.rates[0].courier_id;
            hiddenCour.value = selectedId;
        }
        const matched = data.rates.find(r => r.courier_id === selectedId) || data.rates[0];
        document.getElementById('orderDeliveryFee').value = matched.total_fee;

        container.innerHTML = data.rates.map(r => `
            <div class="rate-option ${r.courier_id === selectedId ? 'selected' : ''}"
                 data-courier-id="${r.courier_id}" data-fee="${r.total_fee}">
                <div class="rate-radio-circle"></div>
                <div class="rate-details">
                    <div class="rate-title">
                        <span>${escapeHtml(r.courier_name)}</span>
                        ${r.is_cheapest ? '<span class="cheapest-pill">&#9733; CHEAPEST</span>' : ''}
                    </div>
                    <div class="rate-meta">${escapeHtml(r.zone_name)} &bull; Base Rs.${formatMoney(r.delivery_fee)}${r.cod_fee > 0 ? ` + COD Rs.${formatMoney(r.cod_fee)}` : ''}</div>
                </div>
                <div class="rate-price">Rs. ${formatMoney(r.total_fee)}</div>
            </div>
        `).join('');

        container.querySelectorAll('.rate-option').forEach(card => {
            card.addEventListener('click', () => {
                hiddenCour.value = card.dataset.courierId;
                document.getElementById('orderDeliveryFee').value = card.dataset.fee;
                container.querySelectorAll('.rate-option').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                updateOrderSummary();
            });
        });

        updateOrderSummary();
    } catch (err) {
        container.innerHTML = '';
    }
}

async function submitQuickOrder(e, initialStatus = 'pending') {
    if (e) e.preventDefault();
    const custPhone = document.getElementById('custPhoneInput').value.trim();
    const custName = document.getElementById('custNameInput').value.trim();
    const shippingAddr = document.getElementById('shippingAddress').value.trim();
    const cityId = parseInt(document.getElementById('cityId').value, 10);

    if (!custPhone || !custName || !shippingAddr || !cityId) {
        if (custPhone && custName && shippingAddr && !cityId) {
            const cityInp = document.getElementById('citySearchInput');
            if (cityInp) cityInp.focus();
            showToast('Please select a valid Delivery City from the list', 'error');
        } else {
            showToast('Please fill Customer Phone, Name, City, and Address', 'error');
        }
        return;
    }
    if (!state.orderItems.length) {
        showToast('Please add at least one product', 'error');
        return;
    }

    const { totalWeightGrams, discount } = getOrderTotals();
    const paidAmount = Math.max(0, parseFloat(document.getElementById('payAmount').value) || 0);
    const desc = document.getElementById('orderDescription').value.trim();
    const remark = document.getElementById('orderRemark').value.trim();
    const payNote = document.getElementById('payNote').value.trim();
    const combinedNotes = [desc, remark, paidAmount > 0 ? `Paid Rs.${paidAmount} (${document.getElementById('payRefId').value}) ${payNote}` : '']
        .filter(Boolean)
        .join(' | ');

    const payload = {
        company_id: 1,
        initial_status: initialStatus,
        source_channel: document.getElementById('sourceChannel').value,
        payment_method: document.getElementById('paymentMethod').value,
        city_id: cityId,
        courier_id: document.getElementById('orderCourierId').value || null,
        delivery_fee: parseFloat(document.getElementById('orderDeliveryFee').value) || 0,
        paid_amount: paidAmount,
        manual_weight_grams: document.getElementById('manualWeightToggle').checked ? totalWeightGrams : null,
        created_by: parseInt(document.getElementById('orderAssignee').value, 10) || null,
        customer_name: custName,
        customer_phone: custPhone,
        shipping_address: shippingAddr,
        discount: discount,
        notes: combinedNotes,
        items: state.orderItems.map(i => ({
            product_id: i.product_id,
            variant_id: i.variant_id || null,
            quantity: i.quantity,
        })),
    };

    const editOrderId = parseInt(document.getElementById('editOrderId')?.value || '0', 10);
    if (editOrderId > 0) {
        payload.order_id = editOrderId;
    }

    try {
        const endpoint = editOrderId > 0 ? 'api/update_order.php' : 'api/create_order.php';
        const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(
            editOrderId > 0
                ? (data.message || `Order ${data.data.order_number} updated!`)
                : `Order ${data.data.order_number} saved (${initialStatus})!`,
            'success'
        );
        if (data.data && data.data.warnings && data.data.warnings.length) {
            data.data.warnings.forEach(w => showToast(w, 'error'));
        }

        setTimeout(() => { window.location.href = 'orders.php'; }, 700);
    } catch (err) {
        showToast(err.message || (editOrderId > 0 ? 'Failed to update order' : 'Failed to create order'), 'error');
    }
}

// --- Products Management ---
function bindProductsEvents() {
    document.getElementById('prodSearch').addEventListener('input', debounce(() => { state.prodPage = 1; loadProducts(); }, 300));
    document.getElementById('prodPageSize').addEventListener('change', () => { state.prodPage = 1; loadProducts(); });
    document.getElementById('btnOpenAddProduct').addEventListener('click', () => openProductDrawer());
    const btnResetProd = document.getElementById('btnResetProdFilters');
    if (btnResetProd) {
        btnResetProd.addEventListener('click', () => {
            document.getElementById('prodSearch').value = '';
            state.prodPage = 1;
            loadProducts();
        });
    }

    document.getElementById('prodDescription').addEventListener('input', e => {
        document.getElementById('descCharCount').textContent = e.target.value.length;
    });

    document.getElementById('btnAddUnit').addEventListener('click', () => {
        const custom = prompt('Enter new unit name (e.g. Bottle, Dozen):');
        if (custom && custom.trim()) {
            const sel = document.getElementById('prodUnit');
            const opt = document.createElement('option');
            opt.value = custom.trim();
            opt.textContent = custom.trim();
            sel.appendChild(opt);
            sel.value = custom.trim();
        }
    });

    document.querySelectorAll('#imageUploadGrid .hidden-file').forEach(inp => {
        inp.addEventListener('change', () => {
            const file = inp.files[0];
            const preview = inp.parentElement.querySelector('.slot-preview');
            if (file) {
                const reader = new FileReader();
                reader.onload = ev => { preview.innerHTML = `<img src="${ev.target.result}" alt="Preview">`; };
                reader.readAsDataURL(file);
            }
        });
    });
}

async function loadProducts() {
    const q = document.getElementById('prodSearch').value.trim();
    const pageSize = document.getElementById('prodPageSize').value;
    const params = new URLSearchParams({ page: state.prodPage, page_size: pageSize });
    if (q) params.set('q', q);

    try {
        const res = await fetch(`api/products.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        if (data.stats) {
            const totalEl = document.getElementById('prodStatTotal');
            const unitsEl = document.getElementById('prodStatUnits');
            if (totalEl) totalEl.textContent = data.stats.total_products || 0;
            if (unitsEl) unitsEl.textContent = data.stats.total_available_units || 0;
        }

        const tbody = document.getElementById('productsTableBody');
        if (!data.products.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center muted" style="padding:36px;"><strong>No Products Found</strong><br>Try another search or click + Add New Product.</td></tr>';
        } else {
            tbody.innerHTML = data.products.map(p => {
                const thumb = (p.images && p.images.length)
                    ? `<img class="prod-thumb" src="${escapeHtml(p.images[0])}" alt="">`
                    : `<div class="prod-thumb">&#128230;</div>`;
                const globe = Number(p.share_online) === 1 ? `<span class="online-globe" title="Shared Online">&#127760;</span>` : '';
                const availQty = Number(p.available_qty || 0);
                const stockCls = availQty <= 0 ? 'stock-out' : (availQty <= 5 ? 'stock-low' : 'stock-ok');
                return `
                    <tr>
                        <td>
                            <div class="prod-cell">
                                ${thumb}
                                <div>
                                    <div class="prod-name-row">
                                        <strong>${escapeHtml(p.name)}</strong>${globe}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="brand-tag-pill">${escapeHtml(p.brand_name || 'No Brand')}</span>
                        </td>
                        <td style="text-align:center;">
                            <span class="stock-qty-pill ${stockCls}" title="On hand: ${p.stock_qty} | Reserved: ${p.reserved_qty}">
                                ${availQty} ${escapeHtml(p.unit_name || 'Pieces')}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <strong class="order-amount-text">Rs. ${formatMoney(p.selling_price)}</strong>
                        </td>
                        <td style="text-align:center;">
                            <div class="table-action-group">
                                <button type="button" class="btn btn-view-pill btn-action-icon-only" title="View Product Details" onclick="viewProduct(${p.id})">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </button>
                                ${canDo('manage_products') ? `
                                <button type="button" class="btn btn-edit-pill btn-action-icon-only" title="Edit Product" onclick="editProduct(${p.id})">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>` : ''}
                                ${canDo('delete_products') ? `
                                <button type="button" class="btn btn-delete-pill btn-action-icon-only" title="Delete Product" onclick="deleteProduct(${p.id}, '${escapeHtml(p.name).replace(/'/g, "\\'")}')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const start = data.total === 0 ? 0 : ((data.page - 1) * data.page_size) + 1;
        const end = Math.min(data.total, data.page * data.page_size);
        document.getElementById('prodShowingText').textContent = `Showing ${start} to ${end} of ${data.total} entries`;

        const totalPages = Math.max(1, Math.ceil(data.total / data.page_size));
        const pagEl = document.getElementById('prodPagination');
        let pagHtml = `<button class="page-btn" ${data.page <= 1 ? 'disabled' : ''} onclick="goProdPage(${data.page - 1})">&lsaquo;</button>`;
        for (let i = 1; i <= totalPages; i++) {
            pagHtml += `<button class="page-btn ${i === data.page ? 'active' : ''}" onclick="goProdPage(${i})">${i}</button>`;
        }
        pagHtml += `<button class="page-btn" ${data.page >= totalPages ? 'disabled' : ''} onclick="goProdPage(${data.page + 1})">&rsaquo;</button>`;
        pagEl.innerHTML = pagHtml;
    } catch (err) {
        showToast('Failed to load products', 'error');
    }
}

function goProdPage(page) {
    state.prodPage = page;
    loadProducts();
}

function openProductDrawer(product = null) {
    resetProductForm();
    if (product) {
        document.getElementById('drawerTitle').textContent = 'Edit Product';
        document.getElementById('prodId').value = product.id;
        document.getElementById('prodName').value = product.name;
        document.getElementById('prodUnit').value = product.unit_name || 'Pieces';
        document.getElementById('prodBrand').value = product.brand_name || 'No Brand';
        document.getElementById('prodCategory').value = product.category_name || 'No Category';
        document.getElementById('prodSku').value = product.sku || '';
        document.getElementById('prodPrice').value = product.selling_price;
        if (document.getElementById('prodCostPrice')) document.getElementById('prodCostPrice').value = product.cost_price ?? 0;
        if (document.getElementById('prodLowStock')) document.getElementById('prodLowStock').value = product.low_stock_threshold ?? 5;
        document.getElementById('prodShareOnline').checked = Number(product.share_online) === 1;
        document.getElementById('prodWeightKg').value = (Number(product.weight_grams || 500) / 1000).toFixed(3);
        document.getElementById('prodStockQty').value = product.stock_qty || 0;
        document.getElementById('prodDescription').value = product.description || '';
        document.getElementById('descCharCount').textContent = (product.description || '').length;

        renderProdVariantsEditor(product.variants || []);

        if (product.images && product.images.length) {
            const slots = document.querySelectorAll('#imageUploadGrid .slot-preview');
            product.images.forEach((imgPath, idx) => {
                if (slots[idx]) {
                    slots[idx].innerHTML = `<img src="${escapeHtml(imgPath)}" alt="Product">`;
                }
            });
        }
    } else {
        document.getElementById('drawerTitle').textContent = 'Add New Product';
    }
    document.getElementById('productDrawer').classList.remove('hidden');
}

function closeProductDrawer() {
    document.getElementById('productDrawer').classList.add('hidden');
}

function resetProductForm() {
    document.getElementById('productForm').reset();
    document.getElementById('prodId').value = '';
    if (document.getElementById('prodCostPrice')) document.getElementById('prodCostPrice').value = '0';
    if (document.getElementById('prodLowStock')) document.getElementById('prodLowStock').value = '5';
    renderProdVariantsEditor([]);
    document.getElementById('descCharCount').textContent = '0';
    document.querySelectorAll('#imageUploadGrid .slot-preview').forEach(el => {
        el.innerHTML = '+<small>click to upload</small><small>Max 5MB</small>';
    });
}

async function editProduct(id) {
    try {
        const res = await fetch(`api/products.php?id=${id}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        openProductDrawer(data.data);
    } catch (err) {
        showToast('Failed to load product', 'error');
    }
}

async function viewProduct(id) {
    try {
        const res = await fetch(`api/products.php?id=${id}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        const p = data.data;
        const weightKg = (Number(p.weight_grams || 0) / 1000).toFixed(3);
        const availQty = Number(p.available_qty || 0);
        const isOnline = Number(p.share_online) === 1;
        const safeNameAttr = escapeHtml(p.name).replace(/'/g, "\\'");

        document.getElementById('modalOrderTitle').innerHTML = `
            <div class="modal-title-main">
                <span class="view-order-pill">PRODUCT</span>
                <span class="view-order-num" style="font-family:inherit;">${escapeHtml(p.name)}</span>
                <span class="status-pill ${isOnline ? 'status-delivered' : 'status-cancelled'}">
                    ${isOnline ? '&#127760; Shared Online' : 'Internal Only'}
                </span>
            </div>
        `;
        const subTitleEl = document.getElementById('modalOrderSubtitle');
        if (subTitleEl) {
            subTitleEl.innerHTML = `
                <div class="modal-sub-details">
                    <span>SKU: <code>${escapeHtml(p.sku)}</code></span>
                    <span class="sub-sep">&bull;</span>
                    <span>Added: <strong>${escapeHtml(p.created_at || '-')}</strong></span>
                </div>
            `;
        }

        document.getElementById('modalOrderBody').innerHTML = `
            <div class="order-view-container">
                <!-- Top KPI Strip -->
                <div class="view-kpi-strip">
                    <div class="view-kpi-card kpi-total">
                        <div class="kpi-icon-wrap">&#128176;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">SELLING PRICE</span>
                            <strong class="kpi-value">Rs. ${formatMoney(p.selling_price)}</strong>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128230;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">AVAILABLE STOCK</span>
                            <strong class="kpi-value" style="color:${availQty <= 5 ? 'var(--danger)' : 'var(--success)'};">${availQty} ${escapeHtml(p.unit_name || 'Pieces')}</strong>
                            <span class="kpi-sub-pill">Total: ${p.stock_qty} &bull; Reserved: ${p.reserved_qty}</span>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#9878;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">PACKAGE WEIGHT</span>
                            <strong class="kpi-value">${weightKg} kg</strong>
                            <span class="kpi-sub-pill">${p.weight_grams} grams</span>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#127991;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">BRAND &amp; CATEGORY</span>
                            <strong class="kpi-value">${escapeHtml(p.brand_name || 'No Brand')}</strong>
                            <span class="kpi-sub-pill">${escapeHtml(p.category_name || 'No Category')}</span>
                        </div>
                    </div>
                </div>

                <!-- Details & Gallery Grid -->
                <div class="order-view-grid">
                    <div class="order-view-card">
                        <div class="view-card-head">
                            <div class="view-card-head-title">
                                <span class="head-icon">&#128203;</span>
                                <strong>Catalog &amp; Inventory Specs</strong>
                            </div>
                        </div>
                        <div class="view-card-body" style="gap:8px;">
                            <div class="view-detail-row">
                                <span class="v-label">Product SKU:</span>
                                <code class="v-value">${escapeHtml(p.sku)}</code>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Brand Name:</span>
                                <strong class="v-value">${escapeHtml(p.brand_name || 'No Brand')}</strong>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Category Name:</span>
                                <strong class="v-value">${escapeHtml(p.category_name || 'No Category')}</strong>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Unit Measure:</span>
                                <span class="v-value">${escapeHtml(p.unit_name || 'Pieces')}</span>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Cost Price / Profit:</span>
                                <span class="v-value">
                                    Rs. ${formatMoney(p.cost_price || 0)}
                                    &bull; <strong style="color:#16a34a;">+Rs. ${formatMoney(Math.max(0, Number(p.selling_price || 0) - Number(p.cost_price || 0)))} (${Number(p.selling_price) > 0 ? Math.round(((Number(p.selling_price) - Number(p.cost_price || 0)) / Number(p.selling_price)) * 100) : 0}%)</strong>
                                </span>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Low Stock Alert Level:</span>
                                <span class="v-value">&le; ${p.low_stock_threshold ?? 5} ${escapeHtml(p.unit_name || 'Pieces')}</span>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Stock On Hand:</span>
                                <span class="v-value">${p.stock_qty} (Reserved: ${p.reserved_qty})</span>
                            </div>
                            ${p.variants && p.variants.length ? `
                            <div style="margin-top:10px; padding-top:10px; border-top:1px solid #f1f5f9;">
                                <span class="v-label" style="display:block; margin-bottom:6px; font-weight:700;">Variants (${p.variants.length}):</span>
                                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                    ${p.variants.map(v => `
                                        <span class="brand-tag-pill" style="font-size:11.5px;">
                                            ${escapeHtml(v.variant_name)} &bull; Stock: <strong>${v.available_qty}</strong>
                                        </span>
                                    `).join('')}
                                </div>
                            </div>` : ''}
                            <div class="view-detail-row">
                                <span class="v-label">ERP Sync Status:</span>
                                <span class="v-value" style="text-transform:capitalize;">${escapeHtml(String(p.erp_sync_status || 'not_synced').replace(/_/g, ' '))}</span>
                            </div>
                        </div>
                    </div>

                    <div class="order-view-card">
                        <div class="view-card-head">
                            <div class="view-card-head-title">
                                <span class="head-icon">&#128444;</span>
                                <strong>Product Images &amp; Description</strong>
                            </div>
                        </div>
                        <div class="view-card-body">
                            ${p.images && p.images.length ? `
                                <div class="prod-gallery-grid">
                                    ${p.images.map(src => `
                                        <a href="${escapeHtml(src)}" target="_blank" class="prod-gallery-item" title="Click to view full image">
                                            <img src="${escapeHtml(src)}" alt="${escapeHtml(p.name)}">
                                        </a>
                                    `).join('')}
                                </div>
                            ` : `
                                <div class="prod-gallery-empty">
                                    <span>&#128247;</span>
                                    <small class="muted">No product images uploaded yet</small>
                                </div>
                            `}

                            <div class="prod-desc-box">
                                <span class="v-label" style="display:block; margin-bottom:4px;">Description:</span>
                                <p class="prod-desc-text">${p.description ? escapeHtml(p.description) : '<span class="muted">No description provided.</span>'}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer Actions -->
                <div class="view-modal-footer">
                    <div>
                        ${canDo('delete_products') ? `
                        <button type="button" class="btn btn-delete-pill-lg" onclick="closeModal(); deleteProduct(${p.id}, '${safeNameAttr}')">
                            &#128465; Delete Product
                        </button>` : ''}
                    </div>
                    <div style="display:flex; gap:10px;">
                        ${canDo('manage_products') ? `
                        <button type="button" class="btn btn-outline-primary" onclick="closeModal(); editProduct(${p.id})">
                            &#9998; Edit Product
                        </button>` : ''}
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
                    </div>
                </div>
            </div>
        `;
        document.getElementById('orderModal').classList.remove('hidden');
    } catch (err) {
        showToast('Failed to view product', 'error');
    }
}

async function deleteProduct(id, name) {
    if (!confirm(`Are you sure you want to delete product "${name}"?`)) return;

    try {
        const res = await fetch(`api/products.php?id=${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(data.message || 'Product deleted!', 'success');
        await loadProducts();
        await loadMasterData();
    } catch (err) {
        showToast(err.message || 'Failed to delete product', 'error');
    }
}

async function saveProduct(e) {
    e.preventDefault();
    const variantsInput = document.getElementById('prodVariantsJson');
    if (variantsInput) {
        variantsInput.value = JSON.stringify(collectProdVariants());
    }
    const form = document.getElementById('productForm');
    const formData = new FormData(form);
    if (!document.getElementById('prodShareOnline').checked) {
        formData.set('share_online', '0');
    }

    try {
        const res = await fetch('api/products.php', {
            method: 'POST',
            body: formData,
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(data.message || 'Product saved!', 'success');
        closeProductDrawer();
        if (document.getElementById('productsTableBody')) await loadProducts();
        await loadMasterData(); // keep Quick Order product dropdown updated
    } catch (err) {
        showToast(err.message || 'Failed to save product', 'error');
    }
}

// --- Customers Management ---
function bindCustomersEvents() {
    document.getElementById('custSearch').addEventListener('input', debounce(() => { state.custPage = 1; loadCustomers(); }, 300));
    document.getElementById('custFilterBy').addEventListener('change', () => { state.custPage = 1; loadCustomers(); });
    document.getElementById('custPageSize').addEventListener('change', () => { state.custPage = 1; loadCustomers(); });
    document.getElementById('btnOpenAddCustomer').addEventListener('click', () => openCustomerDrawer(null, 'add'));
    const btnResetCust = document.getElementById('btnResetCustFilters');
    if (btnResetCust) {
        btnResetCust.addEventListener('click', () => {
            document.getElementById('custFilterBy').value = 'all';
            document.getElementById('custSearch').value = '';
            state.custPage = 1;
            loadCustomers();
        });
    }
}

async function loadCustomers() {
    const q = document.getElementById('custSearch').value.trim();
    const filterBy = document.getElementById('custFilterBy').value;
    const pageSize = document.getElementById('custPageSize').value;
    const params = new URLSearchParams({ page: state.custPage, page_size: pageSize, filter_by: filterBy });
    if (q) params.set('q', q);

    try {
        const res = await fetch(`api/customers.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        if (data.stats) {
            const totalEl = document.getElementById('custStatTotal');
            const rtoEl = document.getElementById('custStatRto');
            if (totalEl) totalEl.textContent = data.stats.total_customers || 0;
            if (rtoEl) rtoEl.textContent = data.stats.rto_risk_count || 0;
        }

        const tbody = document.getElementById('customersTableBody');
        if (!data.customers.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center muted" style="padding:36px;"><strong>No Customers Found</strong><br>Try another search or click + Add New Customer.</td></tr>';
        } else {
            tbody.innerHTML = data.customers.map(c => {
                const nameParts = String(c.name || 'C').trim().split(/\s+/);
                const initials = nameParts.length >= 2
                    ? (nameParts[0][0] + nameParts[1][0]).toUpperCase()
                    : (nameParts[0][0] || 'C').toUpperCase();
                const rto = Number(c.rto_count || 0);
                const safeNameAttr = escapeHtml(c.name).replace(/'/g, "\\'");
                return `
                    <tr>
                        <td>
                            <span class="order-code-badge">${escapeHtml(c.reference_id || '-')}</span>
                        </td>
                        <td>
                            <div class="cust-table-profile">
                                <div class="cust-avatar-sm">${initials}</div>
                                <div>
                                    <div class="cust-name-main">${escapeHtml(c.name)}</div>
                                    ${c.email ? `<div class="cust-meta-sub">${escapeHtml(c.email)}</div>` : ''}
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="cust-phone-main">&#128222; ${escapeHtml(c.phone)}</div>
                            ${c.alt_phone ? `<div class="cust-meta-sub">Alt: ${escapeHtml(c.alt_phone)}</div>` : ''}
                        </td>
                        <td>
                            <span class="brand-tag-pill">&#128205; ${escapeHtml(c.city_name || '-')}</span>
                        </td>
                        <td style="text-align:center;">
                            ${rto > 0
                                ? `<span class="stock-qty-pill stock-out">&#9888; ${rto} RTO</span>`
                                : `<span class="stock-qty-pill stock-ok">&#10003; Safe (0)</span>`}
                        </td>
                        <td style="text-align:center;">
                            <div class="table-action-group">
                                <button type="button" class="btn btn-view-pill btn-action-icon-only" title="View Customer Details" onclick="viewCustomer(${c.id})">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </button>
                                ${canDo('manage_customers') ? `
                                <button type="button" class="btn btn-edit-pill btn-action-icon-only" title="Edit Customer" onclick="editCustomer(${c.id})">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>` : ''}
                                ${canDo('delete_customers') ? `
                                <button type="button" class="btn btn-delete-pill btn-action-icon-only" title="Delete Customer" onclick="deleteCustomer(${c.id}, '${safeNameAttr}')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const start = data.total === 0 ? 0 : ((data.page - 1) * data.page_size) + 1;
        const end = Math.min(data.total, data.page * data.page_size);
        document.getElementById('custShowingText').textContent = `Showing ${start} to ${end} of ${data.total} entries`;

        const totalPages = Math.max(1, Math.ceil(data.total / data.page_size));
        const pagEl = document.getElementById('custPagination');
        let pagHtml = `<button class="page-btn" ${data.page <= 1 ? 'disabled' : ''} onclick="goCustPage(${data.page - 1})">&lsaquo;</button>`;
        for (let i = 1; i <= totalPages; i++) {
            pagHtml += `<button class="page-btn ${i === data.page ? 'active' : ''}" onclick="goCustPage(${i})">${i}</button>`;
        }
        pagHtml += `<button class="page-btn" ${data.page >= totalPages ? 'disabled' : ''} onclick="goCustPage(${data.page + 1})">&rsaquo;</button>`;
        pagEl.innerHTML = pagHtml;
    } catch (err) {
        showToast('Failed to load customers', 'error');
    }
}

function goCustPage(page) {
    state.custPage = page;
    loadCustomers();
}

function openCustomerDrawer(customer = null, mode = 'add') {
    const isView = mode === 'view';
    resetCustomerForm(isView);

    const titles = { add: 'Add New Customer', edit: 'Edit Customer', view: 'View Customer' };
    document.getElementById('custDrawerTitle').textContent = titles[mode] || 'Customer';

    if (customer) {
        document.getElementById('editCustId').value = customer.id;
        document.getElementById('editCustName').value = customer.name || '';
        document.getElementById('editCustRefId').value = customer.reference_id || '';
        document.getElementById('editCustPhone1').value = customer.phone || '';
        document.getElementById('editCustPhone2').value = customer.alt_phone || '';
        document.getElementById('editCustAddress').value = customer.address || '';
        document.getElementById('editCustCity').value = customer.city_id || '';
        document.getElementById('editCustEmail').value = customer.email || '';
    }

    document.querySelectorAll('#customerForm input, #customerForm select').forEach(el => {
        if (el.type !== 'hidden') el.disabled = isView;
    });
    const backCustBtn = document.getElementById('btnBackCustomerDrawer');
    if (backCustBtn) backCustBtn.classList.toggle('hidden', isView);
    document.getElementById('btnClearCustomer').classList.toggle('hidden', isView);
    document.getElementById('btnSaveCustomer').classList.toggle('hidden', isView);
    document.getElementById('btnCloseCustomerView').classList.toggle('hidden', !isView);

    document.getElementById('customerDrawer').classList.remove('hidden');
}

function closeCustomerDrawer() {
    document.getElementById('customerDrawer').classList.add('hidden');
}

function resetCustomerForm(isView = false) {
    document.getElementById('customerForm').reset();
    document.getElementById('editCustId').value = '';
    if (!isView) {
        document.querySelectorAll('#customerForm input, #customerForm select').forEach(el => {
            el.disabled = false;
        });
    }
}

async function editCustomer(id) {
    try {
        const res = await fetch(`api/customers.php?id=${id}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        openCustomerDrawer(data.data, 'edit');
    } catch (err) {
        showToast('Failed to load customer', 'error');
    }
}

async function viewCustomer(id) {
    try {
        const res = await fetch(`api/customers.php?id=${id}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        const c = data.data;
        const phoneClean = String(c.phone || '').replace(/[^0-9]/g, '');
        const waPhone = phoneClean.startsWith('0') ? '94' + phoneClean.slice(1) : phoneClean;
        const waLink = phoneClean ? `https://wa.me/${waPhone}` : '#';
        const nameParts = String(c.name || 'Customer').trim().split(/\s+/);
        const initials = nameParts.length >= 2
            ? (nameParts[0][0] + nameParts[1][0]).toUpperCase()
            : (nameParts[0][0] || 'C').toUpperCase();
        const rto = Math.max(Number(c.rto_count || 0), Number(c.returned_orders || 0));
        const rtoPct = Number(c.rto_rate_pct || 0);
        const deliveredCnt = Number(c.delivered_orders || 0);
        const custOrders = Array.isArray(c.orders) ? c.orders : [];
        const safeNameAttr = escapeHtml(c.name).replace(/'/g, "\\'");

        document.getElementById('modalOrderTitle').innerHTML = `
            <div class="modal-title-main">
                <span class="view-order-pill">CUSTOMER</span>
                <span class="view-order-num" style="font-family:inherit;">${escapeHtml(c.name)}</span>
                <span class="status-pill ${rto > 0 ? 'status-returned' : 'status-delivered'}">
                    ${rto > 0 ? `&#9888; ${rto} RTO Risk` : '&#10003; Clean History'}
                </span>
            </div>
        `;
        const subTitleEl = document.getElementById('modalOrderSubtitle');
        if (subTitleEl) {
            subTitleEl.innerHTML = `
                <div class="modal-sub-details">
                    <span>Ref ID: <code>${escapeHtml(c.reference_id || 'N/A')}</code></span>
                    <span class="sub-sep">&bull;</span>
                    <span>Joined: <strong>${escapeHtml(c.created_at || '-')}</strong></span>
                </div>
            `;
        }

        document.getElementById('modalOrderBody').innerHTML = `
            <div class="order-view-container">
                <!-- Executive KPI Strip -->
                <div class="view-kpi-strip">
                    <div class="view-kpi-card kpi-total">
                        <div class="kpi-icon-wrap">&#128176;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">LIFETIME SPEND</span>
                            <strong class="kpi-value">Rs. ${formatMoney(c.lifetime_spend || 0)}</strong>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128230;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">TOTAL ORDERS</span>
                            <strong class="kpi-value">${c.total_orders || 0} Orders</strong>
                            <span class="kpi-sub-pill">${deliveredCnt} Delivered</span>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128205;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">DELIVERY LOCATION</span>
                            <strong class="kpi-value">${escapeHtml(c.city_name || '-')}</strong>
                            <span class="kpi-sub-pill">${escapeHtml(c.district_name || 'Sri Lanka')}</span>
                        </div>
                    </div>
                    <div class="view-kpi-card">
                        <div class="kpi-icon-wrap">&#128737;</div>
                        <div class="kpi-content">
                            <span class="kpi-label">RTO / RETURN RATE</span>
                            <strong class="kpi-value" style="color:${rto > 0 ? 'var(--danger)' : 'var(--success)'};">${rto} Returns (${rtoPct}%)</strong>
                            <span class="kpi-sub-pill">${rto > 0 ? 'Needs Verification' : 'Reliable Buyer'}</span>
                        </div>
                    </div>
                </div>

                <!-- Contact & Shipping Cards -->
                <div class="order-view-grid">
                    <div class="order-view-card recipient-card">
                        <div class="view-card-head">
                            <div class="view-card-head-title">
                                <span class="head-icon">&#128100;</span>
                                <strong>Contact Information</strong>
                            </div>
                        </div>
                        <div class="view-card-body">
                            <div class="customer-hero-row">
                                <div class="customer-avatar-badge">${initials}</div>
                                <div class="customer-hero-details">
                                    <h4 class="cust-hero-name">${escapeHtml(c.name)}</h4>
                                    <div class="cust-phone-actions">
                                        <a href="tel:${escapeHtml(c.phone)}" class="btn-phone-link">
                                            <span>&#128222;</span>
                                            <strong>${escapeHtml(c.phone)}</strong>
                                        </a>
                                        ${phoneClean ? `
                                            <a href="${waLink}" target="_blank" class="btn-wa-action" title="Chat on WhatsApp">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.42-.101.825z"/></svg>
                                                <span>WhatsApp</span>
                                            </a>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Alternate Phone:</span>
                                <span class="v-value">${escapeHtml(c.alt_phone || 'Not Provided')}</span>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Email Address:</span>
                                <span class="v-value">${escapeHtml(c.email || 'Not Provided')}</span>
                            </div>
                        </div>
                    </div>

                    <div class="order-view-card">
                        <div class="view-card-head">
                            <div class="view-card-head-title">
                                <span class="head-icon">&#127968;</span>
                                <strong>Delivery Destination</strong>
                            </div>
                        </div>
                        <div class="view-card-body">
                            <div class="address-highlight-box">
                                <div class="address-city-bar">
                                    <span class="city-icon">&#128205;</span>
                                    <strong>${escapeHtml(c.city_name || 'City not set')}${c.district_name ? ` (${escapeHtml(c.district_name)})` : ''}</strong>
                                </div>
                                <p class="address-text">${escapeHtml(c.address || 'No shipping address saved.')}</p>
                            </div>
                            <div class="view-detail-row">
                                <span class="v-label">Customer Reference ID:</span>
                                <code class="v-value">${escapeHtml(c.reference_id || '-')}</code>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Full Customer Order History Table -->
                <div class="order-view-card" style="margin-top:16px;">
                    <div class="view-card-head" style="justify-content:space-between;">
                        <div class="view-card-head-title">
                            <span class="head-icon">&#128203;</span>
                            <strong>Order History (${custOrders.length})</strong>
                        </div>
                        <span class="muted" style="font-size:12px;">Delivered Spend: <strong>Rs. ${formatMoney(c.lifetime_spend || 0)}</strong></span>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table orders-modern-table px-cust-history-table">
                            <thead>
                                <tr>
                                    <th>DATE</th>
                                    <th>ORDER #</th>
                                    <th>ITEMS &amp; COURIER</th>
                                    <th style="text-align:center;">STATUS</th>
                                    <th style="text-align:right;">TOTAL (LKR)</th>
                                    <th style="text-align:center; width:96px;">DOCS</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${custOrders.length ? custOrders.map(o => `
                                    <tr>
                                        <td style="white-space:nowrap; font-size:12px; color:#64748b;">${escapeHtml(String(o.created_at || '').slice(0, 10))}</td>
                                        <td><span class="order-code-badge">${escapeHtml(o.order_number)}</span></td>
                                        <td>
                                            <div style="font-size:12.5px; font-weight:600; color:#111317; max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="${escapeHtml(o.items_preview || '')}">
                                                ${escapeHtml(o.items_preview || (o.item_count + ' item(s)'))}
                                            </div>
                                            <div style="font-size:11px; color:#64748b;">
                                                ${escapeHtml(o.courier_name || 'Unassigned')}${o.tracking_number ? ' &bull; ' + escapeHtml(o.tracking_number) : ''}
                                            </div>
                                        </td>
                                        <td style="text-align:center;">
                                            <span class="status-pill status-${escapeHtml(o.status)}">${escapeHtml(String(o.status || '').replace(/_/g, ' '))}</span>
                                        </td>
                                        <td style="text-align:right; font-family:var(--font-mono); font-weight:700;">Rs. ${formatMoney(o.total_amount)}</td>
                                        <td style="text-align:center; white-space:nowrap;">
                                            <a href="print-label.php?id=${o.id}" target="_blank" class="btn btn-clean-ghost btn-sm" style="height:26px; padding:0 7px; font-size:11px;" title="Print 4x6 Label">Lbl</a>
                                            <a href="print-invoice.php?id=${o.id}" target="_blank" class="btn btn-clean-ghost btn-sm" style="height:26px; padding:0 7px; font-size:11px;" title="Print Invoice">Inv</a>
                                        </td>
                                    </tr>
                                `).join('') : '<tr><td colspan="6" class="empty-cell" style="padding:22px !important;">No orders placed by this customer yet.</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="view-modal-footer">
                    <div>
                        ${canDo('delete_customers') ? `
                        <button type="button" class="btn btn-delete-pill-lg" onclick="closeModal(); deleteCustomer(${c.id}, '${safeNameAttr}')">
                            &#128465; Delete Customer
                        </button>` : ''}
                    </div>
                    <div style="display:flex; gap:10px;">
                        ${canDo('manage_customers') ? `
                        <button type="button" class="btn btn-outline-primary" onclick="closeModal(); editCustomer(${c.id})">
                            &#9998; Edit Customer
                        </button>` : ''}
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
                    </div>
                </div>
            </div>
        `;
        document.getElementById('orderModal').classList.remove('hidden');
    } catch (err) {
        showToast('Failed to load customer', 'error');
    }
}

async function saveCustomer(e) {
    e.preventDefault();
    const payload = {
        id: document.getElementById('editCustId').value || null,
        name: document.getElementById('editCustName').value.trim(),
        reference_id: document.getElementById('editCustRefId').value.trim(),
        phone: document.getElementById('editCustPhone1').value.trim(),
        alt_phone: document.getElementById('editCustPhone2').value.trim(),
        address: document.getElementById('editCustAddress').value.trim(),
        city_id: document.getElementById('editCustCity').value || null,
        email: document.getElementById('editCustEmail').value.trim(),
    };

    try {
        const res = await fetch('api/customers.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(data.message || 'Customer saved!', 'success');
        closeCustomerDrawer();
        if (document.getElementById('customersTableBody')) await loadCustomers();
        await loadMasterData();
    } catch (err) {
        showToast(err.message || 'Failed to save customer', 'error');
    }
}

async function deleteCustomer(id, name) {
    if (!confirm(`Are you sure you want to delete customer "${name}"?`)) return;

    try {
        const res = await fetch(`api/customers.php?id=${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(data.message || 'Customer deleted!', 'success');
        await loadCustomers();
    } catch (err) {
        showToast(err.message || 'Failed to delete customer', 'error');
    }
}

function renderRateCards(container, rates) {
    container.innerHTML = rates.map(r => `
        <div class="rate-option" data-courier-id="${r.courier_id}" data-fee="${r.total_fee}">
            <div>
                <div class="rate-title">
                    ${escapeHtml(r.courier_name)}
                    ${r.is_cheapest ? '<span class="cheapest-pill">CHEAPEST</span>' : ''}
                </div>
                <div class="rate-meta">${escapeHtml(r.zone_name)} | Delivery: Rs. ${formatMoney(r.delivery_fee)} | COD Fee: Rs. ${formatMoney(r.cod_fee)}</div>
            </div>
            <div class="rate-price">Rs. ${formatMoney(r.total_fee)}</div>
        </div>
    `).join('');
}

// --- Standalone Rate Calculator ---
function bindRateCalcEvents() {
    document.getElementById('btnRunCalc').addEventListener('click', async () => {
        const cityId = document.getElementById('calcCityId').value;
        const weight = document.getElementById('calcWeight').value;
        const cod = document.getElementById('calcCod').value || 0;
        const resultEl = document.getElementById('standaloneRatesResult');

        if (!cityId || !weight) {
            showToast('Select city and enter weight', 'error');
            return;
        }

        try {
            const res = await fetch(`api/calculate_rate.php?city_id=${cityId}&weight_grams=${weight}&cod_amount=${cod}`);
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.error);
            renderRateCards(resultEl, data.rates, false);
        } catch (err) {
            resultEl.innerHTML = `<p class="alert alert-danger">${escapeHtml(err.message)}</p>`;
        }
    });
}

// --- Dispatch & Courier Manifest Hub ---
function bindDispatchEvents() {
    const courSel = document.getElementById('dispFilterCourier');
    if (courSel && state.couriers) {
        state.couriers.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.name;
            courSel.appendChild(opt);
        });
        courSel.addEventListener('change', loadDispatchQueue);
    }

    document.getElementById('dispFilterStatus').addEventListener('change', loadDispatchQueue);
    document.getElementById('btnToggleCourierApiBox').addEventListener('click', () => {
        document.getElementById('courierApiPanel').classList.toggle('hidden');
    });
    document.getElementById('selectAllDispatch').addEventListener('change', e => {
        document.querySelectorAll('.disp-row-check').forEach(cb => { cb.checked = e.target.checked; });
    });
    document.getElementById('btnBulkPrintLabels')?.addEventListener('click', () => openBatchPrint('label', 'dispatch'));
    document.getElementById('btnBulkPrintInvoices')?.addEventListener('click', () => openBatchPrint('invoice', 'dispatch'));
    document.getElementById('btnBulkCreateWaybill').addEventListener('click', bulkCreateWaybills);
    document.getElementById('btnBulkMarkDispatched').addEventListener('click', bulkMarkDispatched);
    document.getElementById('btnExportManifestCsv').addEventListener('click', () => triggerManifestExport(false));
    document.getElementById('btnPrintManifest').addEventListener('click', () => triggerManifestExport(true));
}

function getSelectedDispatchIds() {
    return Array.from(document.querySelectorAll('.disp-row-check:checked')).map(cb => parseInt(cb.value, 10));
}

function triggerManifestExport(isPrint) {
    const format = document.getElementById('dispCsvFormat').value || 'standard';
    const courierId = document.getElementById('dispFilterCourier').value || '';
    const status = document.getElementById('dispFilterStatus').value || '';
    const ids = getSelectedDispatchIds();

    const params = new URLSearchParams({ format });
    if (ids.length) {
        params.set('ids', ids.join(','));
    } else {
        if (courierId) params.set('courier_id', courierId);
        if (status) params.set('status', status);
    }
    if (isPrint) params.set('print', '1');

    const url = `api/export_manifest.php?${params.toString()}`;
    if (isPrint) {
        window.open(url, '_blank');
    } else {
        window.location.href = url;
    }
}

async function loadDispatchQueue() {
    const courierId = document.getElementById('dispFilterCourier').value;
    const status = document.getElementById('dispFilterStatus').value;
    const params = new URLSearchParams({ page_size: 100 });
    if (courierId) params.set('courier_id', courierId);
    if (status) params.set('status', status);

    try {
        const res = await fetch(`api/orders.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        const queue = status
            ? data.orders
            : data.orders.filter(o => ['confirmed', 'packing', 'ready_to_dispatch', 'dispatched'].includes(o.status));

        const trackedCount = queue.filter(o => o.tracking_number).length;
        document.getElementById('dispStatReady').textContent = queue.length;
        document.getElementById('dispStatTracked').textContent = trackedCount;

        const tbody = document.getElementById('dispatchTableBody');
        if (!queue.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center muted" style="padding:36px;">No orders in dispatch queue for the selected filters.</td></tr>';
            return;
        }

        tbody.innerHTML = queue.map(o => `
            <tr>
                <td style="text-align:center;"><input type="checkbox" class="disp-row-check" value="${o.id}"></td>
                <td>
                    <span class="order-code-badge">${escapeHtml(o.order_number)}</span>
                    <div class="order-date-time" style="margin-top:2px;">${escapeHtml(String(o.created_at).slice(0, 10))}</div>
                </td>
                <td>
                    <div class="cust-name-main">${escapeHtml(o.customer_name)}</div>
                    <div class="cust-meta-sub">&#128222; ${escapeHtml(o.customer_phone)} &bull; ${escapeHtml(o.city_name || '-')}</div>
                </td>
                <td><span class="brand-tag-pill">${escapeHtml(o.courier_name || 'Unassigned')}</span></td>
                <td>
                    ${o.tracking_number
                        ? `<code class="order-code-badge">${escapeHtml(o.tracking_number)}</code>`
                        : `<span class="muted" style="font-size:12px;">Not generated</span>`}
                    ${o.courier_tracking_status ? `<div class="order-date-time" style="margin-top:2px;">${escapeHtml(o.courier_tracking_status)}</div>` : ''}
                </td>
                <td style="text-align:right;">
                    <strong class="order-amount-text">${o.payment_method === 'cod' ? 'Rs. ' + formatMoney(o.cod_amount) : 'PREPAID'}</strong>
                </td>
                <td style="text-align:center;">
                    <span class="status-pill status-${o.status}" style="margin:0;">${escapeHtml(o.status.replace(/_/g, ' '))}</span>
                </td>
                <td style="text-align:center;">
                    <div class="table-action-group">
                        <button type="button" class="btn btn-view-pill btn-action-icon-only" title="Auto-Create Waybill (API)" onclick="dispatchSingleWaybill(${o.id})">&#9889;</button>
                        ${o.tracking_number ? `<button type="button" class="btn btn-edit-pill btn-action-icon-only" title="Sync Tracking Status" onclick="dispatchSyncSingle(${o.id})">&#8635;</button>` : ''}
                        <button type="button" class="btn btn-edit-pill btn-action-icon-only" style="background:#ecfdf5; color:#15803d; border-color:#bbf7d0;" title="Send Tracking via WhatsApp / SMS" onclick="openNotifyModal(${o.id}, 'dispatched')">&#128172;</button>
                        <a href="print-label.php?id=${o.id}" target="_blank" class="btn btn-label-pill btn-action-icon-only" title="Print 4x6 Label">&#127991;</a>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast('Failed to load dispatch queue', 'error');
    }
}

async function dispatchSingleWaybill(orderId) {
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'create_waybill', order_id: orderId }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message, 'success');
        loadDispatchQueue();
    } catch (err) {
        showToast(err.message || 'Waybill creation failed', 'error');
    }
}

async function dispatchSyncSingle(orderId) {
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'sync_status', order_id: orderId }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message, 'success');
        loadDispatchQueue();
    } catch (err) {
        showToast(err.message || 'Status sync failed', 'error');
    }
}

async function bulkCreateWaybills() {
    const ids = getSelectedDispatchIds();
    if (!ids.length) {
        showToast('Select at least one order first', 'error');
        return;
    }
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'create_waybill', order_ids: ids }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message, 'success');
        document.getElementById('selectAllDispatch').checked = false;
        loadDispatchQueue();
    } catch (err) {
        showToast(err.message || 'Bulk waybill creation failed', 'error');
    }
}

async function bulkMarkDispatched() {
    const ids = getSelectedDispatchIds();
    if (!ids.length) {
        showToast('Select at least one order first', 'error');
        return;
    }
    try {
        const res = await fetch('api/orders.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_ids: ids, status: 'dispatched', remark: 'Dispatched via Handover Manifest' }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(`Marked ${data.updated_count} order(s) as Dispatched`, 'success');
        document.getElementById('selectAllDispatch').checked = false;
        loadDispatchQueue();
    } catch (err) {
        showToast(err.message || 'Failed to mark dispatched', 'error');
    }
}

async function loadCourierApiSettings() {
    const container = document.getElementById('courierApiList');
    if (!container) return;
    try {
        const res = await fetch('api/courier_dispatch.php');
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        container.innerHTML = data.couriers.map(c => `
            <div class="courier-api-card">
                <div class="courier-api-head">
                    <strong>${escapeHtml(c.name)}</strong>
                    <span class="stock-qty-pill ${c.mode === 'live' ? 'stock-ok' : 'stock-low'}">${c.mode === 'live' ? 'LIVE API' : 'SANDBOX'}</span>
                </div>
                <div class="form-group" style="margin-bottom:8px;">
                    <label style="font-size:11.5px;">API Base URL</label>
                    <input type="text" id="courUrl_${c.id}" class="input" value="${escapeHtml(c.api_base_url || '')}" placeholder="https://api.${escapeHtml(c.code)}.lk/v1">
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label style="font-size:11.5px;">API Key / Token</label>
                    <input type="password" id="courKey_${c.id}" class="input" value="${escapeHtml(c.api_key || '')}" placeholder="Enter live API key...">
                </div>
                <button type="button" class="btn btn-secondary btn-sm" onclick="saveCourierApi(${c.id})">Save Credentials</button>
            </div>
        `).join('');
    } catch (err) {
        container.innerHTML = '<div class="muted">Failed to load courier settings.</div>';
    }
}

async function saveCourierApi(courierId) {
    const api_base_url = document.getElementById(`courUrl_${courierId}`).value.trim();
    const api_key = document.getElementById(`courKey_${courierId}`).value.trim();
    try {
        const res = await fetch('api/courier_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'save_courier_api', courier_id: courierId, api_base_url, api_key }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast(data.message, 'success');
        loadCourierApiSettings();
    } catch (err) {
        showToast(err.message || 'Failed to save API credentials', 'error');
    }
}

// --- Returns (RTO) & Stock Restocking ---
function bindReturnsEvents() {
    document.getElementById('btnToggleReturnForm').addEventListener('click', () => {
        document.getElementById('processReturnCard').classList.toggle('hidden');
    });
    document.getElementById('btnCloseReturnForm').addEventListener('click', () => {
        document.getElementById('processReturnCard').classList.add('hidden');
    });
    document.getElementById('retOrderSelect').addEventListener('change', e => {
        loadReturnOrderItems(e.target.value);
    });
    document.getElementById('returnProcessForm').addEventListener('submit', submitReturnProcess);
}

async function loadReturnsPage() {
    try {
        const res = await fetch('api/returns.php');
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        if (data.stats) {
            document.getElementById('retStatTotal').textContent = data.stats.total_returns || 0;
            document.getElementById('retStatGood').textContent = data.stats.total_good_qty || 0;
            document.getElementById('retStatDamaged').textContent = data.stats.total_damaged_qty || 0;
        }

        const sel = document.getElementById('retOrderSelect');
        sel.innerHTML = '<option value="">Select Order to Return...</option>';
        (data.eligible_orders || []).forEach(o => {
            const opt = document.createElement('option');
            opt.value = o.id;
            opt.textContent = `#${o.order_number} — ${o.customer_name} (${o.status}, Rs.${formatMoney(o.total_amount)})`;
            sel.appendChild(opt);
        });

        const preId = parseInt(document.getElementById('preselectReturnOrderId')?.value || '0', 10);
        if (preId > 0) {
            sel.value = String(preId);
            if (sel.value === String(preId)) {
                document.getElementById('processReturnCard').classList.remove('hidden');
                loadReturnOrderItems(preId);
            }
            document.getElementById('preselectReturnOrderId').value = '0';
        }

        const tbody = document.getElementById('returnsTableBody');
        if (!data.returns.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center muted" style="padding:36px;">No returns or RTOs processed yet. Click <strong>Process New Return / RTO</strong> above to log a returned parcel.</td></tr>';
            return;
        }

        tbody.innerHTML = data.returns.map(r => `
            <tr>
                <td>
                    <div class="order-date-col">
                        <span class="order-date-main">${escapeHtml(String(r.processed_at).slice(0, 10))}</span>
                        <span class="order-date-time">${escapeHtml(String(r.processed_at).slice(11, 16))}</span>
                    </div>
                </td>
                <td>
                    <span class="order-code-badge">${escapeHtml(r.order_number)}</span>
                    ${r.courier_name ? `<div class="order-date-time" style="margin-top:2px;">${escapeHtml(r.courier_name)}</div>` : ''}
                </td>
                <td>
                    <div class="cust-name-main">${escapeHtml(r.customer_name)}</div>
                    <div class="cust-meta-sub">${escapeHtml(r.return_reason)}${r.notes ? ' &bull; ' + escapeHtml(r.notes) : ''}</div>
                </td>
                <td style="text-align:center;">
                    <span class="brand-tag-pill" style="text-transform:uppercase;">${escapeHtml(r.resolution_type.replace(/_/g, ' '))}</span>
                </td>
                <td style="text-align:center;">
                    <div style="display:inline-flex; gap:6px; flex-wrap:wrap; justify-content:center;">
                        <span class="stock-qty-pill stock-ok">&#10003; ${r.total_good_qty} Good</span>
                        ${Number(r.total_damaged_qty) > 0 ? `<span class="stock-qty-pill stock-out">&#9888; ${r.total_damaged_qty} Dmg</span>` : ''}
                    </div>
                </td>
                <td style="text-align:right;">
                    <strong class="order-amount-text">Rs. ${formatMoney(r.refund_amount)}</strong>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast('Failed to load returns history', 'error');
    }
}

async function loadReturnOrderItems(orderId) {
    const tbody = document.getElementById('retItemsInspectBody');
    if (!orderId) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center muted" style="padding:24px;">Select an order above to inspect its items.</td></tr>';
        return;
    }

    try {
        const res = await fetch(`api/orders.php?id=${orderId}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        const o = data.data;

        tbody.innerHTML = (o.items || []).map(i => `
            <tr data-product-id="${i.product_id}" data-ordered-qty="${i.quantity}">
                <td>
                    <strong>${escapeHtml(i.product_name)}</strong>
                    <div class="cust-meta-sub">SKU: ${escapeHtml(i.sku || 'N/A')}</div>
                </td>
                <td style="text-align:center;"><strong>${i.quantity}</strong></td>
                <td style="text-align:center;">
                    <input type="number" class="input ret-good-inp" value="${i.quantity}" min="0" max="${i.quantity}" style="width:90px; text-align:center; margin:0 auto;">
                </td>
                <td style="text-align:center;">
                    <input type="number" class="input ret-dmg-inp" value="0" min="0" max="${i.quantity}" style="width:90px; text-align:center; margin:0 auto;">
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast('Failed to load order items', 'error');
    }
}

async function submitReturnProcess(e) {
    e.preventDefault();
    const orderId = parseInt(document.getElementById('retOrderSelect').value, 10);
    if (!orderId) {
        showToast('Select an order first', 'error');
        return;
    }

    const rows = Array.from(document.querySelectorAll('#retItemsInspectBody tr[data-product-id]'));
    const items = rows.map(tr => ({
        product_id: parseInt(tr.dataset.productId, 10),
        ordered_qty: parseInt(tr.dataset.orderedQty, 10),
        good_qty: parseInt(tr.querySelector('.ret-good-inp')?.value || '0', 10),
        damaged_qty: parseInt(tr.querySelector('.ret-dmg-inp')?.value || '0', 10),
    }));

    const payload = {
        order_id: orderId,
        resolution_type: document.getElementById('retResolution').value,
        return_reason: document.getElementById('retReason').value,
        refund_amount: parseFloat(document.getElementById('retRefundAmount').value) || 0,
        notes: document.getElementById('retNotes').value.trim(),
        items,
    };

    try {
        const res = await fetch('api/returns.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);

        showToast(data.message || 'Return processed!', 'success');
        document.getElementById('returnProcessForm').reset();
        document.getElementById('retItemsInspectBody').innerHTML = '<tr><td colspan="4" class="text-center muted" style="padding:24px;">Select an order above to inspect its items.</td></tr>';
        document.getElementById('processReturnCard').classList.add('hidden');
        loadReturnsPage();
    } catch (err) {
        showToast(err.message || 'Failed to process return', 'error');
    }
}

// --- Utilities ---
function formatMoney(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

function debounce(fn, delay) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}

function showToast(message, type = '') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}


// ============================================================
// --- Users & Roles Management (Admin Only) ---
// ============================================================
function bindUsersEvents() {
    const searchEl = document.getElementById('userSearchInput');
    const roleEl = document.getElementById('userRoleFilter');
    const btnReset = document.getElementById('btnResetUserFilters');
    const btnAdd = document.getElementById('btnOpenAddUser');
    const btnClose = document.getElementById('btnCloseUserModal');
    const btnCancel = document.getElementById('btnCancelUserModal');
    const backdrop = document.getElementById('userModalBackdrop');
    const form = document.getElementById('userForm');

    if (searchEl) searchEl.addEventListener('input', debounce(loadUsers, 250));
    if (roleEl) roleEl.addEventListener('change', loadUsers);
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            if (searchEl) searchEl.value = '';
            if (roleEl) roleEl.value = '';
            loadUsers();
        });
    }
    if (btnAdd) btnAdd.addEventListener('click', () => openUserModal(null));
    if (btnClose) btnClose.addEventListener('click', closeUserModal);
    if (btnCancel) btnCancel.addEventListener('click', closeUserModal);
    if (backdrop) backdrop.addEventListener('click', closeUserModal);
    if (form) form.addEventListener('submit', saveUser);
}

async function loadUsers() {
    const tbody = document.getElementById('usersTableBody');
    if (!tbody) return;

    const params = new URLSearchParams();
    const search = document.getElementById('userSearchInput')?.value.trim() || '';
    const role = document.getElementById('userRoleFilter')?.value || '';
    if (search) params.set('search', search);
    if (role) params.set('role', role);

    try {
        const res = await fetch(`api/users.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load users');

        state.users = data.users || [];
        const totalEl = document.getElementById('userStatTotal');
        const activeEl = document.getElementById('userStatActive');
        if (totalEl) totalEl.textContent = data.stats?.total_users ?? state.users.length;
        if (activeEl) activeEl.textContent = data.stats?.active_users ?? 0;

        const roleLabels = data.role_labels || {
            admin: 'Admin',
            operator: 'Order Operator',
            packing: 'Packing Staff',
            accounts: 'Accounts',
        };
        const currentUid = Number(data.current_user_id || 0);

        if (!state.users.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">No users match your filter.</td></tr>';
            return;
        }

        tbody.innerHTML = state.users.map(u => {
            const isSelf = Number(u.id) === currentUid;
            const initials = (u.name || 'U').split(/\s+/).map(w => w[0] || '').join('').slice(0, 2).toUpperCase();
            const safeNameAttr = escapeHtml(u.name).replace(/'/g, "\\'");
            const roleLabel = roleLabels[u.role] || u.role;
            return `
                <tr>
                    <td>
                        <div class="cust-table-profile">
                            <div class="cust-avatar-sm">${escapeHtml(initials)}</div>
                            <div>
                                <div class="cust-name-main">
                                    ${escapeHtml(u.name)}
                                    ${isSelf ? '<span class="self-tag-pill">You</span>' : ''}
                                </div>
                                <div class="cust-meta-sub">ID #${u.id}</div>
                            </div>
                        </div>
                    </td>
                    <td><strong>${escapeHtml(u.email)}</strong></td>
                    <td>
                        <span class="role-pill role-${escapeHtml(u.role)}">${escapeHtml(roleLabel)}</span>
                    </td>
                    <td style="text-align:center;">
                        ${Number(u.is_active) === 1
                            ? '<span class="stock-qty-pill stock-ok">&#10003; Active</span>'
                            : '<span class="stock-qty-pill stock-out">Disabled</span>'}
                    </td>
                    <td>
                        <span class="muted" style="font-size:12.5px;">${escapeHtml(u.last_login_at || 'Never logged in')}</span>
                    </td>
                    <td style="text-align:center;">
                        <div class="table-action-group">
                            <button type="button" class="btn btn-edit-pill btn-action-icon-only" title="Edit User" onclick="editUser(${u.id})">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            </button>
                            ${!isSelf ? `
                            <button type="button" class="btn btn-delete-pill btn-action-icon-only" title="Delete User" onclick="deleteUser(${u.id}, '${safeNameAttr}')">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            </button>` : ''}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message || 'Error loading users')}</td></tr>`;
        showToast(err.message || 'Failed to load users', 'error');
    }
}

function openUserModal(user = null) {
    const modal = document.getElementById('userFormModal');
    if (!modal) return;
    const isEdit = Boolean(user && user.id);

    document.getElementById('userModalTitle').textContent = isEdit ? 'Edit Staff User' : 'Add New User';
    document.getElementById('usrId').value = isEdit ? user.id : 0;
    document.getElementById('usrName').value = isEdit ? (user.name || '') : '';
    document.getElementById('usrEmail').value = isEdit ? (user.email || '') : '';
    document.getElementById('usrRole').value = isEdit ? (user.role || 'operator') : 'operator';
    document.getElementById('usrActive').value = isEdit ? String(user.is_active) : '1';
    document.getElementById('usrPassword').value = '';
    document.getElementById('usrPassword').required = !isEdit;
    document.getElementById('usrPasswordLabel').textContent = isEdit ? 'New Password (optional)' : 'Password *';
    document.getElementById('usrPasswordHint').textContent = isEdit
        ? 'Leave blank to keep the existing password.'
        : 'Minimum 6 characters required.';

    modal.classList.remove('hidden');
}

function editUser(id) {
    const user = (state.users || []).find(u => Number(u.id) === Number(id));
    if (!user) return;
    openUserModal(user);
}

function closeUserModal() {
    const modal = document.getElementById('userFormModal');
    if (modal) modal.classList.add('hidden');
}

async function saveUser(e) {
    e.preventDefault();
    const payload = {
        id: parseInt(document.getElementById('usrId').value || '0', 10),
        name: document.getElementById('usrName').value.trim(),
        email: document.getElementById('usrEmail').value.trim(),
        role: document.getElementById('usrRole').value,
        is_active: parseInt(document.getElementById('usrActive').value || '1', 10),
        password: document.getElementById('usrPassword').value,
    };

    const btn = document.getElementById('btnSaveUser');
    const origText = btn ? btn.textContent : 'Save User';
    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

    try {
        const res = await fetch('api/users.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to save user');

        showToast(data.message || 'User saved successfully', 'success');
        closeUserModal();
        await loadUsers();
    } catch (err) {
        showToast(err.message || 'Error saving user', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = origText; }
    }
}

async function deleteUser(id, name) {
    if (!confirm(`Are you sure you want to delete user "${name}"?`)) return;
    try {
        const res = await fetch(`api/users.php?id=${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to delete user');
        showToast(data.message || 'User deleted', 'success');
        await loadUsers();
    } catch (err) {
        showToast(err.message || 'Error deleting user', 'error');
    }
}


// ============================================================
// --- Product Variants Editor (Size / Color Stock) ---
// ============================================================
function renderProdVariantsEditor(variants = []) {
    const wrap = document.getElementById('prodVariantsWrap');
    if (!wrap) return;
    if (!variants.length) {
        wrap.innerHTML = '<div class="muted" style="font-size:12px;">No variants added. Single product stock will be used.</div>';
        return;
    }
    wrap.innerHTML = '';
    variants.forEach(v => addProdVariantRow(v));
}

function addProdVariantRow(v = null) {
    const wrap = document.getElementById('prodVariantsWrap');
    if (!wrap) return;
    const emptyMsg = wrap.querySelector('.muted');
    if (emptyMsg && !emptyMsg.closest('.variant-row-grid')) emptyMsg.remove();

    const row = document.createElement('div');
    row.className = 'variant-row-grid';
    row.dataset.variantId = v && v.id ? String(v.id) : '0';
    row.innerHTML = `
        <input type="text" class="input var-color" placeholder="Color (e.g. Black)" value="${escapeHtml(v?.color || '')}">
        <input type="text" class="input var-size" placeholder="Size (e.g. L)" value="${escapeHtml(v?.size || '')}">
        <input type="text" class="input var-sku" placeholder="Variant SKU" value="${escapeHtml(v?.sku || '')}">
        <input type="number" class="input var-stock" min="0" placeholder="Stock" value="${v?.stock_qty ?? 0}">
        <button type="button" class="btn btn-delete-pill btn-action-icon-only" title="Remove Variant" onclick="this.closest('.variant-row-grid').remove()">&times;</button>
    `;
    wrap.appendChild(row);
}

function collectProdVariants() {
    const rows = document.querySelectorAll('#prodVariantsWrap .variant-row-grid');
    const list = [];
    rows.forEach(r => {
        const color = r.querySelector('.var-color')?.value.trim() || '';
        const size = r.querySelector('.var-size')?.value.trim() || '';
        const sku = r.querySelector('.var-sku')?.value.trim() || '';
        const stockQty = parseInt(r.querySelector('.var-stock')?.value || '0', 10) || 0;
        const name = [color, size].filter(Boolean).join(' / ');
        if (!name) return;
        list.push({
            id: parseInt(r.dataset.variantId || '0', 10) || 0,
            variant_name: name,
            color,
            size,
            sku,
            stock_qty: Math.max(0, stockQty),
        });
    });
    return list;
}

// ============================================================
// --- Payments & COD Reconciliation ---
// ============================================================
function bindCodReconciliationEvents() {
    // Sub-tab switching
    document.querySelectorAll('.subtab-btn[data-codtab]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.subtab-btn[data-codtab]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const tab = btn.dataset.codtab;
            document.getElementById('codPanelSettlement')?.classList.toggle('hidden', tab !== 'settlement');
            document.getElementById('codPanelLedger')?.classList.toggle('hidden', tab !== 'ledger');
        });
    });

    // Populate courier filter
    const courSel = document.getElementById('codCourierFilter');
    if (courSel && state.couriers.length) {
        courSel.innerHTML = '<option value="">All Couriers</option>' +
            state.couriers.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
    }

    document.getElementById('codSearchInput')?.addEventListener('input', debounce(loadCodReconciliation, 250));
    document.getElementById('codCourierFilter')?.addEventListener('change', loadCodReconciliation);
    document.getElementById('codStatusFilter')?.addEventListener('change', loadCodReconciliation);
    document.getElementById('btnResetCodFilters')?.addEventListener('click', () => {
        document.getElementById('codSearchInput').value = '';
        document.getElementById('codCourierFilter').value = '';
        document.getElementById('codStatusFilter').value = '';
        loadCodReconciliation();
    });

    const selectAll = document.getElementById('codSelectAll');
    if (selectAll) {
        selectAll.addEventListener('change', () => {
            document.querySelectorAll('.cod-row-check').forEach(cb => { cb.checked = selectAll.checked; });
            updateCodSelectedCount();
        });
    }

    document.getElementById('btnBulkCodReceived')?.addEventListener('click', () => bulkUpdateCodStatus('received'));
    document.getElementById('btnBulkCodSettled')?.addEventListener('click', () => bulkUpdateCodStatus('settled'));

    // Payment Ledger search & modal
    document.getElementById('ledgerSearchInput')?.addEventListener('input', debounce(loadPaymentLedger, 250));
    document.getElementById('btnOpenRecordPayment')?.addEventListener('click', () => openPaymentModal());
    document.getElementById('btnClosePaymentModal')?.addEventListener('click', closePaymentModal);
    document.getElementById('btnCancelPaymentModal')?.addEventListener('click', closePaymentModal);
    document.getElementById('paymentModalBackdrop')?.addEventListener('click', closePaymentModal);
    document.getElementById('paymentLedgerForm')?.addEventListener('submit', savePaymentLedger);

    // If URL has ?order_id=X, auto-open payment modal for that order after data loads
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('order_id')) {
        state.pendingPaymentOrderId = parseInt(urlParams.get('order_id'), 10);
    }
}

function updateCodSelectedCount() {
    const cnt = document.querySelectorAll('.cod-row-check:checked').length;
    const el = document.getElementById('codSelectedCount');
    if (el) el.textContent = `${cnt} selected`;
}

async function loadCodReconciliation() {
    const tbody = document.getElementById('codTableBody');
    if (!tbody) return;

    const params = new URLSearchParams();
    const search = document.getElementById('codSearchInput')?.value.trim() || '';
    const courierId = document.getElementById('codCourierFilter')?.value || '';
    const codStatus = document.getElementById('codStatusFilter')?.value || '';
    if (search) params.set('search', search);
    if (courierId) params.set('courier_id', courierId);
    if (codStatus) params.set('cod_status', codStatus);

    try {
        const res = await fetch(`api/cod_reconciliation.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load COD data');

        const k = data.kpis || {};
        document.getElementById('codKpiPendingAmt').textContent = `Rs. ${formatMoney(k.pending_amount || 0)}`;
        document.getElementById('codKpiPendingCnt').textContent = `${k.pending_count || 0} orders`;
        document.getElementById('codKpiReceivedAmt').textContent = `Rs. ${formatMoney(k.received_amount || 0)}`;
        document.getElementById('codKpiReceivedCnt').textContent = `${k.received_count || 0} orders`;
        document.getElementById('codKpiSettledAmt').textContent = `Rs. ${formatMoney(k.settled_amount || 0)}`;
        document.getElementById('codKpiSettledCnt').textContent = `${k.settled_count || 0} orders`;
        document.getElementById('codKpiLedgerAmt').textContent = `Rs. ${formatMoney(k.total_recorded || 0)}`;
        document.getElementById('codKpiLedgerCnt').textContent = `${k.payment_count || 0} payments`;

        // Populate Record Payment order dropdown
        const payOrdSel = document.getElementById('payOrderId');
        if (payOrdSel && Array.isArray(data.recent_orders)) {
            payOrdSel.innerHTML = '<option value="">-- Choose Order --</option>' +
                data.recent_orders.map(o => `
                    <option value="${o.id}">
                        ${escapeHtml(o.order_number)} — ${escapeHtml(o.customer_name)} (Total: Rs. ${formatMoney(o.total_amount)} | Paid: Rs. ${formatMoney(o.paid_amount)})
                    </option>
                `).join('');
            if (state.pendingPaymentOrderId) {
                openPaymentModal(state.pendingPaymentOrderId);
                state.pendingPaymentOrderId = null;
            }
        }

        const orders = data.orders || [];
        if (!orders.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="empty-cell">No COD orders found for this filter.</td></tr>';
            updateCodSelectedCount();
            return;
        }

        tbody.innerHTML = orders.map(o => {
            const st = o.cod_settlement_status || 'pending';
            const badgeCls = st === 'settled' ? 'cod-settled' : (st === 'received' ? 'cod-received' : 'cod-pending');
            return `
                <tr>
                    <td style="text-align:center;">
                        <input type="checkbox" class="cod-row-check" value="${o.id}" onchange="updateCodSelectedCount()">
                    </td>
                    <td>
                        <div><strong class="order-code-badge">${escapeHtml(o.order_number)}</strong></div>
                        <div class="cust-meta-sub">${o.tracking_number ? `WB: ${escapeHtml(o.tracking_number)}` : escapeHtml(o.status)}</div>
                    </td>
                    <td>
                        <div class="cust-name-main">${escapeHtml(o.customer_name)}</div>
                        <div class="cust-meta-sub">${escapeHtml(o.customer_phone)}</div>
                    </td>
                    <td><span class="brand-tag-pill">${escapeHtml(o.courier_name || 'Unassigned')}</span></td>
                    <td style="text-align:right;">
                        <strong class="order-amount-text">Rs. ${formatMoney(o.cod_collectible)}</strong>
                        ${Number(o.paid_amount) > 0 ? `<div class="cust-meta-sub" style="color:#16a34a;">Adv: Rs. ${formatMoney(o.paid_amount)}</div>` : ''}
                    </td>
                    <td style="text-align:center;">
                        <span class="cod-status-pill ${badgeCls}">${escapeHtml(st.toUpperCase())}</span>
                    </td>
                    <td>
                        <div style="font-size:12.5px; font-weight:600;">${escapeHtml(o.cod_settlement_ref || '—')}</div>
                        ${o.cod_settled_at ? `<div class="cust-meta-sub">${escapeHtml(o.cod_settled_at)}</div>` : ''}
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex; gap:5px; justify-content:center;">
                            ${st === 'pending' ? `<button type="button" class="btn btn-outline-primary btn-sm" style="padding:4px 8px; font-size:11.5px;" onclick="singleUpdateCodStatus(${o.id}, 'received')">Received</button>` : ''}
                            ${st !== 'settled' ? `<button type="button" class="btn btn-primary btn-sm" style="padding:4px 8px; font-size:11.5px;" onclick="singleUpdateCodStatus(${o.id}, 'settled')">Settle</button>` : '<span class="muted" style="font-size:11.5px;">&#10003; Done</span>'}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
        updateCodSelectedCount();
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="8" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
        showToast(err.message || 'Failed to load COD orders', 'error');
    }
}

async function singleUpdateCodStatus(orderId, newStatus) {
    let ref = '';
    if (newStatus === 'settled') {
        ref = prompt('Enter Bank Deposit / Settlement Reference # (optional):', '') || '';
    }
    await submitCodStatusUpdate([orderId], newStatus, ref);
}

async function bulkUpdateCodStatus(newStatus) {
    const ids = Array.from(document.querySelectorAll('.cod-row-check:checked')).map(cb => parseInt(cb.value, 10));
    if (!ids.length) {
        showToast('Select at least one COD order first', 'error');
        return;
    }
    const ref = document.getElementById('codBulkRef')?.value.trim() || '';
    await submitCodStatusUpdate(ids, newStatus, ref);
}

async function submitCodStatusUpdate(orderIds, newStatus, settlementRef) {
    try {
        const res = await fetch('api/cod_reconciliation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                order_ids: orderIds,
                cod_settlement_status: newStatus,
                settlement_ref: settlementRef,
            }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Update failed');
        showToast(data.message || 'COD status updated', 'success');
        if (document.getElementById('codSelectAll')) document.getElementById('codSelectAll').checked = false;
        await loadCodReconciliation();
    } catch (err) {
        showToast(err.message || 'Failed to update COD status', 'error');
    }
}

async function loadPaymentLedger() {
    const tbody = document.getElementById('ledgerTableBody');
    if (!tbody) return;
    const search = document.getElementById('ledgerSearchInput')?.value.trim() || '';
    const params = new URLSearchParams();
    if (search) params.set('search', search);

    try {
        const res = await fetch(`api/order_payments.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        const rows = data.payments || [];
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty-cell">No payments recorded yet. Click "+ Record Payment / Slip" to add one.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(p => `
            <tr>
                <td><span style="font-size:12.5px;">${escapeHtml(p.paid_at || p.created_at)}</span></td>
                <td>
                    <div><strong class="order-code-badge">${escapeHtml(p.order_number)}</strong></div>
                    <div class="cust-meta-sub">${escapeHtml(p.customer_name)}</div>
                </td>
                <td>
                    <span class="brand-tag-pill" style="text-transform:capitalize;">${escapeHtml(String(p.payment_type).replace(/_/g, ' '))}</span>
                    <div class="cust-meta-sub" style="text-transform:capitalize;">${escapeHtml(String(p.payment_method).replace(/_/g, ' '))}</div>
                </td>
                <td>
                    <strong>${escapeHtml(p.reference_no || '—')}</strong>
                    ${p.notes ? `<div class="cust-meta-sub">${escapeHtml(p.notes)}</div>` : ''}
                </td>
                <td style="text-align:right;"><strong class="order-amount-text" style="color:#16a34a;">Rs. ${formatMoney(p.amount)}</strong></td>
                <td style="text-align:center;">
                    ${p.slip_path
                        ? `<a href="${escapeHtml(p.slip_path)}" target="_blank" class="btn btn-outline-primary btn-sm" style="padding:3px 9px; font-size:11.5px;">&#128206; View Slip</a>`
                        : '<span class="muted" style="font-size:11.5px;">No slip</span>'}
                </td>
                <td style="text-align:center;">
                    <button type="button" class="btn btn-delete-pill btn-action-icon-only" title="Delete Payment" onclick="deletePaymentEntry(${p.id})">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
    }
}

function openPaymentModal(preselectOrderId = null) {
    const form = document.getElementById('paymentLedgerForm');
    if (form) form.reset();
    if (preselectOrderId && document.getElementById('payOrderId')) {
        document.getElementById('payOrderId').value = String(preselectOrderId);
    }
    document.getElementById('paymentFormModal')?.classList.remove('hidden');
}

function closePaymentModal() {
    document.getElementById('paymentFormModal')?.classList.add('hidden');
}

async function savePaymentLedger(e) {
    e.preventDefault();
    const form = document.getElementById('paymentLedgerForm');
    const fd = new FormData(form);
    const btn = document.getElementById('btnSavePayment');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

    try {
        const res = await fetch('api/order_payments.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to save payment');
        showToast(data.message || 'Payment recorded!', 'success');
        closePaymentModal();
        await Promise.all([loadCodReconciliation(), loadPaymentLedger()]);
    } catch (err) {
        showToast(err.message || 'Error recording payment', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Save Payment'; }
    }
}

async function deletePaymentEntry(id) {
    if (!confirm('Remove this payment entry and recalculate order balance?')) return;
    try {
        const res = await fetch(`api/order_payments.php?id=${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        showToast('Payment entry removed', 'success');
        await Promise.all([loadCodReconciliation(), loadPaymentLedger()]);
    } catch (err) {
        showToast(err.message || 'Failed to delete payment', 'error');
    }
}

// ============================================================
// --- Inventory & Stock Movement Log ---
// ============================================================
function bindInventoryEvents() {
    document.getElementById('invSearchInput')?.addEventListener('input', debounce(loadInventoryPage, 250));
    document.getElementById('invTypeFilter')?.addEventListener('change', loadInventoryPage);
    document.getElementById('btnResetInvFilters')?.addEventListener('click', () => {
        document.getElementById('invSearchInput').value = '';
        document.getElementById('invTypeFilter').value = '';
        loadInventoryPage();
    });

    document.getElementById('btnOpenStockModal')?.addEventListener('click', () => openStockMoveModal());
    document.getElementById('btnCloseStockModal')?.addEventListener('click', closeStockMoveModal);
    document.getElementById('btnCancelStockModal')?.addEventListener('click', closeStockMoveModal);
    document.getElementById('stockMoveBackdrop')?.addEventListener('click', closeStockMoveModal);
    document.getElementById('stockMoveForm')?.addEventListener('submit', saveStockMovement);

    document.getElementById('smType')?.addEventListener('change', () => {
        const isAdj = document.getElementById('smType').value === 'adjustment';
        const dirGroup = document.getElementById('smDirGroup');
        if (dirGroup) dirGroup.style.display = isAdj ? 'block' : 'none';
    });

    document.getElementById('smProductId')?.addEventListener('change', () => {
        const pid = parseInt(document.getElementById('smProductId').value || '0', 10);
        const prod = (state.inventoryProducts || []).find(p => Number(p.id) === pid);
        const varGroup = document.getElementById('smVariantGroup');
        const varSel = document.getElementById('smVariantId');
        if (prod && prod.variants && prod.variants.length) {
            varSel.innerHTML = '<option value="">-- Main Product Stock --</option>' +
                prod.variants.map(v => `<option value="${v.id}">${escapeHtml(v.variant_name)} (Stock: ${v.stock_qty})</option>`).join('');
            varGroup?.classList.remove('hidden');
        } else {
            varGroup?.classList.add('hidden');
            if (varSel) varSel.innerHTML = '<option value="">-- Main Product Stock --</option>';
        }
        if (prod && document.getElementById('smUnitCost')) {
            document.getElementById('smUnitCost').value = prod.cost_price || '';
        }
    });
}

async function loadInventoryPage() {
    const mvBody = document.getElementById('invMovementsBody');
    const lowBody = document.getElementById('lowStockTableBody');
    if (!mvBody) return;

    const params = new URLSearchParams();
    const search = document.getElementById('invSearchInput')?.value.trim() || '';
    const type = document.getElementById('invTypeFilter')?.value || '';
    if (search) params.set('search', search);
    if (type) params.set('type', type);

    try {
        const res = await fetch(`api/inventory.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load inventory');

        const s = data.stats || {};
        document.getElementById('invKpiLowStock').textContent = s.low_stock_count ?? 0;
        document.getElementById('invKpiOutStock').textContent = s.out_of_stock_count ?? 0;
        document.getElementById('invKpiCostVal').textContent = `Rs. ${formatMoney(s.total_cost_value || 0)}`;
        document.getElementById('invKpiRetailVal').textContent = `Rs. ${formatMoney(s.total_retail_value || 0)}`;

        state.inventoryProducts = data.products || [];
        const prodSel = document.getElementById('smProductId');
        if (prodSel) {
            const prev = prodSel.value;
            prodSel.innerHTML = '<option value="">-- Select Product --</option>' +
                state.inventoryProducts.map(p => `<option value="${p.id}">${escapeHtml(p.name)} (${escapeHtml(p.sku)}) — Avail: ${p.available_qty}</option>`).join('');
            if (prev) prodSel.value = prev;
        }

        // Render Low Stock Alerts
        const lowList = data.low_stock_products || [];
        const subEl = document.getElementById('lowStockAlertSubtitle');
        if (subEl) subEl.textContent = lowList.length ? `${lowList.length} item(s) need attention` : 'All products are well stocked!';

        if (lowBody) {
            if (!lowList.length) {
                lowBody.innerHTML = '<tr><td colspan="6" class="empty-cell" style="color:#16a34a;">&#10003; All products are above their low-stock threshold.</td></tr>';
            } else {
                lowBody.innerHTML = lowList.map(p => {
                    const avail = Number(p.available_qty || 0);
                    return `
                        <tr>
                            <td><strong>${escapeHtml(p.name)}</strong></td>
                            <td><code>${escapeHtml(p.sku)}</code></td>
                            <td style="text-align:center;">
                                <span class="stock-qty-pill ${avail <= 0 ? 'stock-out' : 'stock-low'}">${avail} ${escapeHtml(p.unit_name || 'Pcs')}</span>
                            </td>
                            <td style="text-align:center;"><span class="muted">&le; ${p.low_stock_threshold}</span></td>
                            <td style="text-align:right;">
                                <span class="muted" style="font-size:12px;">Cost: Rs. ${formatMoney(p.cost_price)}</span><br>
                                <strong>Sell: Rs. ${formatMoney(p.selling_price)}</strong>
                            </td>
                            <td style="text-align:center;">
                                <button type="button" class="btn btn-primary btn-sm" style="padding:4px 10px; font-size:11.5px;" onclick="openStockMoveModal(${p.id})">+ Restock</button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        }

        // Render Stock Movements Log
        const movements = data.movements || [];
        if (!movements.length) {
            mvBody.innerHTML = '<tr><td colspan="6" class="empty-cell">No stock movements found.</td></tr>';
            return;
        }

        mvBody.innerHTML = movements.map(m => {
            const chg = Number(m.qty_change || 0);
            const chgSign = chg > 0 ? `+${chg}` : String(chg);
            const chgCls = chg > 0 ? 'mv-qty-pos' : 'mv-qty-neg';
            return `
                <tr>
                    <td><span style="font-size:12px;" class="muted">${escapeHtml(m.created_at)}</span></td>
                    <td>
                        <strong>${escapeHtml(m.product_name)}</strong>
                        ${m.variant_name ? `<span class="brand-tag-pill" style="margin-left:5px; font-size:11px;">${escapeHtml(m.variant_name)}</span>` : ''}
                        <div class="cust-meta-sub">SKU: ${escapeHtml(m.product_sku)}</div>
                    </td>
                    <td><span class="mv-badge mv-${escapeHtml(m.movement_type)}">${escapeHtml(String(m.movement_type).replace(/_/g, ' '))}</span></td>
                    <td style="text-align:center;"><strong class="${chgCls}">${chgSign}</strong></td>
                    <td style="text-align:center;"><strong>${m.balance_after}</strong></td>
                    <td>
                        <div style="font-size:12.5px;">${escapeHtml(m.note || '—')}</div>
                        ${m.created_by_name ? `<div class="cust-meta-sub">By ${escapeHtml(m.created_by_name)}</div>` : ''}
                    </td>
                </tr>
            `;
        }).join('');
    } catch (err) {
        mvBody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
        showToast(err.message || 'Failed to load inventory', 'error');
    }
}

function openStockMoveModal(preselectProductId = null) {
    const form = document.getElementById('stockMoveForm');
    if (form) form.reset();
    document.getElementById('smDirGroup').style.display = 'none';
    document.getElementById('smVariantGroup')?.classList.add('hidden');
    if (preselectProductId && document.getElementById('smProductId')) {
        document.getElementById('smProductId').value = String(preselectProductId);
        document.getElementById('smProductId').dispatchEvent(new Event('change'));
    }
    document.getElementById('stockMoveModal')?.classList.remove('hidden');
}

function closeStockMoveModal() {
    document.getElementById('stockMoveModal')?.classList.add('hidden');
}

async function saveStockMovement(e) {
    e.preventDefault();
    const payload = {
        product_id: parseInt(document.getElementById('smProductId').value || '0', 10),
        variant_id: document.getElementById('smVariantId')?.value ? parseInt(document.getElementById('smVariantId').value, 10) : null,
        movement_type: document.getElementById('smType').value,
        direction: document.getElementById('smDirection')?.value || 'in',
        qty: parseInt(document.getElementById('smQty').value || '0', 10),
        unit_cost: document.getElementById('smUnitCost')?.value || '',
        note: document.getElementById('smNote')?.value.trim() || '',
    };

    const btn = document.getElementById('btnSaveStockMove');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

    try {
        const res = await fetch('api/inventory.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to save stock movement');
        showToast(data.message || 'Stock updated!', 'success');
        closeStockMoveModal();
        await loadInventoryPage();
    } catch (err) {
        showToast(err.message || 'Error saving stock movement', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Save Movement'; }
    }
}


// ============================================================
// --- Company & Print Settings (Admin Only) ---
// ============================================================
function bindSettingsEvents() {
    document.getElementById('companySettingsForm')?.addEventListener('submit', saveCompanySettings);
    document.getElementById('setLogoFile')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = document.getElementById('setLogoPreview');
            if (img) img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}

async function loadCompanySettings() {
    try {
        const res = await fetch('api/settings.php');
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load settings');
        const s = data.settings || {};

        document.getElementById('setCompanyName').value = s.name || '';
        document.getElementById('setCompanyPhone').value = s.phone || '';
        document.getElementById('setCompanyEmail').value = s.email || '';
        document.getElementById('setCompanyAddress').value = s.address || '';
        document.getElementById('setInvoiceFooter').value = s.invoice_footer || '';
        document.getElementById('setLabelNote').value = s.label_note || '';
        if (document.getElementById('setSmsApiUrl')) document.getElementById('setSmsApiUrl').value = s.sms_api_url || '';
        if (document.getElementById('setSmsApiKey')) document.getElementById('setSmsApiKey').value = s.sms_api_key || '';
        if (document.getElementById('setSmsSenderId')) document.getElementById('setSmsSenderId').value = s.sms_sender_id || 'HetxaOMS';
        const img = document.getElementById('setLogoPreview');
        if (img && s.logo_path) img.src = s.logo_path;
    } catch (err) {
        showToast(err.message || 'Error loading settings', 'error');
    }
}

async function saveCompanySettings(e) {
    e.preventDefault();
    const form = document.getElementById('companySettingsForm');
    const fd = new FormData(form);
    const btn = document.getElementById('btnSaveSettings');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

    try {
        const res = await fetch('api/settings.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to save settings');

        showToast(data.message || 'Settings saved!', 'success');
        if (data.settings?.logo_path) {
            const img = document.getElementById('setLogoPreview');
            if (img) img.src = data.settings.logo_path;
        }
        document.getElementById('setResetLogo').checked = false;
        setTimeout(() => window.location.reload(), 650);
    } catch (err) {
        showToast(err.message || 'Error saving settings', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Save Company Settings'; }
    }
}


// ============================================================
// --- Workspace Shell: Sidebar Collapse, Mobile Drawer & Ctrl+K ---
// ============================================================
function initWorkspaceShell() {
    // 1. Dual-Column Sidebar: Rail Collapse, Accordion (+ / -) & Profile Popover
    const setSidebarCollapsed = (collapsed) => {
        document.body.classList.toggle('sidebar-is-collapsed', collapsed);
        try { localStorage.setItem('oms_sidebar_collapsed', collapsed ? '1' : '0'); } catch (e) {}
    };

    const btnRailBrand = document.getElementById('btnSidebarCollapse');
    const btnPanelClose = document.getElementById('btnPanelCollapse');
    if (btnRailBrand) {
        btnRailBrand.addEventListener('click', () => {
            setSidebarCollapsed(!document.body.classList.contains('sidebar-is-collapsed'));
        });
    }
    if (btnPanelClose) {
        btnPanelClose.addEventListener('click', () => setSidebarCollapsed(true));
    }

    const navMenu = document.getElementById('sidebarNavMenu');
    const saveOpenGroups = () => {
        if (!navMenu) return;
        try {
            const openKeys = Array.from(navMenu.querySelectorAll('.px-acc-group.is-open[data-group]'))
                .map(g => g.getAttribute('data-group'));
            localStorage.setItem('oms_px_open_groups', JSON.stringify(openKeys));
        } catch (e) {}
    };

    if (navMenu) {
        // + / - Accordion toggles
        navMenu.querySelectorAll('.px-acc-header').forEach(btn => {
            btn.addEventListener('click', () => {
                const grp = btn.closest('.px-acc-group');
                if (!grp) return;
                const isOpen = grp.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                saveOpenGroups();
            });
        });

        // Prevent redundant reload when clicking already-active link
        navMenu.querySelectorAll('a.px-sub-item, a.px-overview-link').forEach(link => {
            link.addEventListener('click', (e) => {
                if (
                    link.classList.contains('active') &&
                    !e.ctrlKey && !e.metaKey && !e.shiftKey &&
                    link.href === window.location.href
                ) {
                    e.preventDefault();
                }
            });
        });
    }

    // Left Rail section icon click -> expand panel & focus that section's accordion
    document.querySelectorAll('.px-rail-btn[data-rail-group]').forEach(btn => {
        if (btn.tagName === 'A') return; // Dashboard link navigates directly
        btn.addEventListener('click', () => {
            const targetKey = btn.getAttribute('data-rail-group');
            setSidebarCollapsed(false);
            if (!navMenu) return;
            navMenu.querySelectorAll('.px-acc-group[data-group]').forEach(grp => {
                const match = grp.getAttribute('data-group') === targetKey;
                grp.classList.toggle('is-open', match);
                const hdr = grp.querySelector('.px-acc-header');
                if (hdr) hdr.setAttribute('aria-expanded', match ? 'true' : 'false');
            });
            document.querySelectorAll('.px-rail-btn[data-rail-group]').forEach(b => {
                b.classList.toggle('active', b === btn);
            });
            saveOpenGroups();
        });
    });

    // Rail Bottom Quick Search & Floating Profile Popover
    document.getElementById('btnRailQuickSearch')?.addEventListener('click', openCommandPalette);
    const btnProfile = document.getElementById('btnRailProfile');
    const popEl = document.getElementById('railProfilePopover');
    if (btnProfile && popEl) {
        btnProfile.addEventListener('click', (e) => {
            e.stopPropagation();
            popEl.classList.toggle('hidden');
        });
        document.addEventListener('click', (e) => {
            if (!popEl.classList.contains('hidden') && !popEl.contains(e.target) && e.target !== btnProfile) {
                popEl.classList.add('hidden');
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !popEl.classList.contains('hidden')) {
                popEl.classList.add('hidden');
            }
        });
    }
    document.getElementById('btnPopShortcut')?.addEventListener('click', () => {
        popEl?.classList.add('hidden');
        openCommandPalette();
    });

    // Topbar Profile Dropdown Menu
    const btnTopProf = document.getElementById('btnTopbarProfile');
    const topProfMenu = document.getElementById('topbarProfileMenu');
    if (btnTopProf && topProfMenu) {
        btnTopProf.addEventListener('click', (e) => {
            e.stopPropagation();
            topProfMenu.classList.toggle('hidden');
        });
        document.addEventListener('click', (e) => {
            if (!topProfMenu.classList.contains('hidden') && !topProfMenu.contains(e.target) && !btnTopProf.contains(e.target)) {
                topProfMenu.classList.add('hidden');
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !topProfMenu.classList.contains('hidden')) {
                topProfMenu.classList.add('hidden');
            }
        });
    }

    // 2. Mobile Navigation Drawer
    const btnMob = document.getElementById('btnMobileNav');
    const mobBackdrop = document.getElementById('mobileSidebarBackdrop');
    if (btnMob) {
        btnMob.addEventListener('click', () => document.body.classList.toggle('mobile-sidebar-open'));
    }
    if (mobBackdrop) {
        mobBackdrop.addEventListener('click', () => document.body.classList.remove('mobile-sidebar-open'));
    }

    // 3. Global Ctrl+K / Cmd+K Command Palette
    const btnCmd = document.getElementById('btnOpenCmdPalette');
    const cmdModal = document.getElementById('cmdPaletteModal');
    const cmdInput = document.getElementById('cmdSearchInput');
    if (btnCmd) btnCmd.addEventListener('click', openCommandPalette);
    if (cmdModal) {
        cmdModal.addEventListener('click', (e) => {
            if (e.target === cmdModal) closeCommandPalette();
        });
    }
    if (cmdInput) {
        cmdInput.addEventListener('input', debounce(() => renderCommandResults(cmdInput.value), 180));
        cmdInput.addEventListener('keydown', handleCommandKeydown);
    }

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (cmdModal && cmdModal.classList.contains('hidden')) openCommandPalette();
            else closeCommandPalette();
        } else if (e.key === 'Escape' && cmdModal && !cmdModal.classList.contains('hidden')) {
            closeCommandPalette();
        }
    });
}

function getAllowedPagesForPalette() {
    const pages = [
        { label: 'Dashboard', desc: 'Net Profit, Sales & Alerts', href: 'index.php', icon: '📊', perm: 'view_dashboard' },
        { label: 'Reports & Export', desc: 'Sales, P&L, COD & Product Velocity CSV/PDF', href: 'reports.php', icon: '📑', perm: 'view_reports' },
        { label: 'Add New Order', desc: 'Create order with live courier rates', href: 'add-order.php', icon: '➕', perm: 'create_order' },
        { label: 'Orders Workspace', desc: 'Table, Kanban Pipeline & Inspector', href: 'orders.php', icon: '📦', perm: 'view_orders' },
        { label: 'Payments & COD', desc: 'COD Reconciliation & Bank Slips', href: 'cod-reconciliation.php', icon: '💳', perm: 'manage_payments' },
        { label: 'Expenses & True Profit', desc: 'Log FB/TikTok ads, packaging & net profit', href: 'expenses.php', icon: '💸', perm: 'manage_payments' },
        { label: 'Returns & RTO', desc: 'Process returns & good/damaged restock', href: 'returns.php', icon: '↩️', perm: 'manage_returns' },
        { label: 'Products Catalog', desc: 'Manage products, cost & variants', href: 'products.php', icon: '🏷️', perm: 'view_products' },
        { label: 'Inventory & Stock', desc: 'Low stock alerts & movement log', href: 'inventory.php', icon: '📈', perm: 'manage_inventory' },
        { label: 'Customers', desc: 'Customer directory & RTO risk', href: 'customers.php', icon: '👥', perm: 'view_customers' },
        { label: 'Dispatch & Manifest', desc: 'Waybills & Koombiyo/Domex CSV', href: 'dispatch.php', icon: '🚚', perm: 'dispatch_orders' },
        { label: 'Barcode Scan & Pack', desc: 'USB/Bluetooth scanner quick-pack & dispatch', href: 'scan-pack.php', icon: '🔫', perm: 'update_order_status' },
        { label: 'Rate Calculator', desc: 'Compare Sri Lankan courier rates', href: 'rate-calculator.php', icon: '⚖️', perm: null },
        { label: 'Courier Rate Slabs', desc: 'Edit 1st Kg, Extra Kg & COD % per zone', href: 'courier-rates.php', icon: '💲', perm: 'manage_settings' },
        { label: 'Users & Roles', desc: 'Staff accounts & RBAC matrix', href: 'users.php', icon: '🛡️', perm: 'manage_users' },
        { label: 'Activity & Audit Log', desc: 'Track edits, stock moves, COD & logins', href: 'audit-log.php', icon: '📜', perm: 'manage_users' },
        { label: 'Company Settings', desc: 'Store logo, address & invoice footer', href: 'settings.php', icon: '⚙️', perm: 'manage_settings' },
        { label: 'My Profile & Password', desc: 'Update your name, email & staff password', href: 'profile.php', icon: '🔐', perm: null },
    ];
    return pages.filter(p => !p.perm || canDo(p.perm));
}

function openCommandPalette() {
    const modal = document.getElementById('cmdPaletteModal');
    const input = document.getElementById('cmdSearchInput');
    if (!modal || !input) return;
    modal.classList.remove('hidden');
    input.value = '';
    renderCommandResults('');
    setTimeout(() => input.focus(), 20);
}

function closeCommandPalette() {
    document.getElementById('cmdPaletteModal')?.classList.add('hidden');
}

async function renderCommandResults(rawQuery) {
    const listEl = document.getElementById('cmdResultsList');
    if (!listEl) return;
    const q = (rawQuery || '').trim().toLowerCase();
    const pages = getAllowedPagesForPalette().filter(p =>
        !q || p.label.toLowerCase().includes(q) || p.desc.toLowerCase().includes(q)
    );

    let html = '';
    if (pages.length) {
        html += '<div class="cmd-group-title">Quick Navigation</div>';
        html += pages.slice(0, 6).map((p, idx) => `
            <a href="${p.href}" class="cmd-item-row ${idx === 0 ? 'active' : ''}">
                <div class="cmd-item-left">
                    <span class="cmd-item-icon">${p.icon}</span>
                    <div>
                        <div style="font-weight:700; font-size:13px;">${escapeHtml(p.label)}</div>
                        <div style="font-size:11.5px; color:#64748b;">${escapeHtml(p.desc)}</div>
                    </div>
                </div>
                <span class="cmd-item-meta">PAGE</span>
            </a>
        `).join('');
    }

    if (q.length >= 2 && canDo('view_orders')) {
        try {
            const res = await fetch(`api/orders.php?q=${encodeURIComponent(q)}&page_size=5`);
            const data = await res.json();
            if (data.status === 'success' && Array.isArray(data.orders) && data.orders.length) {
                html += '<div class="cmd-group-title">Matching Orders</div>';
                html += data.orders.map(o => `
                    <a href="orders.php?status=&q=${encodeURIComponent(o.order_number)}" class="cmd-item-row" onclick="if (document.getElementById('ordersTableBody')) { event.preventDefault(); closeCommandPalette(); inspectOrderSplit(${o.id}); }">
                        <div class="cmd-item-left">
                            <span class="cmd-item-icon">&#128230;</span>
                            <div>
                                <div style="font-weight:700; font-size:13px;">${escapeHtml(o.order_number)} &mdash; ${escapeHtml(o.customer_name)}</div>
                                <div style="font-size:11.5px; color:#64748b;">${escapeHtml(o.customer_phone)} &bull; ${escapeHtml(o.status)}</div>
                            </div>
                        </div>
                        <span class="cmd-item-meta">Rs. ${formatMoney(o.total_amount)}</span>
                    </a>
                `).join('');
            }
        } catch (e) {}
    }

    if (!html) {
        html = '<div style="text-align:center; padding:26px; color:#64748b;">No matching pages or orders found.</div>';
    }
    listEl.innerHTML = html;
}

function handleCommandKeydown(e) {
    const items = Array.from(document.querySelectorAll('#cmdResultsList .cmd-item-row'));
    if (!items.length) return;
    let cur = items.findIndex(el => el.classList.contains('active'));
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (cur >= 0) items[cur].classList.remove('active');
        cur = (cur + 1) % items.length;
        items[cur].classList.add('active');
        items[cur].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (cur >= 0) items[cur].classList.remove('active');
        cur = (cur - 1 + items.length) % items.length;
        items[cur].classList.add('active');
        items[cur].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && cur >= 0) {
        e.preventDefault();
        items[cur].click();
    }
}

// ============================================================
// --- Orders Kanban Pipeline & Split-Pane Order Inspector ---
// ============================================================
const KANBAN_STAGES = [
    { key: 'pending', label: 'Pending' },
    { key: 'confirmed', label: 'Confirmed' },
    { key: 'packing', label: 'Packing' },
    { key: 'ready_to_dispatch', label: 'Ready Dispatch' },
    { key: 'dispatched', label: 'Dispatched' },
    { key: 'delivered', label: 'Delivered' },
];

function renderOrdersKanban(orders) {
    const board = document.getElementById('ordersKanbanBoard');
    if (!board) return;

    const canUpdate = canDo('update_order_status');
    board.innerHTML = KANBAN_STAGES.map(st => {
        const colOrders = (orders || []).filter(o => o.status === st.key);
        return `
            <div class="kanban-col" data-status="${st.key}"
                 ondragover="event.preventDefault(); this.classList.add('drag-over');"
                 ondragleave="this.classList.remove('drag-over');"
                 ondrop="handleKanbanDrop(event, '${st.key}', this)">
                <div class="kanban-col-head">
                    <span class="kanban-col-title">${escapeHtml(st.label)}</span>
                    <span class="kanban-col-count">${colOrders.length}</span>
                </div>
                <div class="kanban-cards-wrap">
                    ${colOrders.length ? colOrders.map(o => `
                        <div class="kanban-card ${Number(state.inspectedOrderId) === Number(o.id) ? 'selected' : ''}"
                             draggable="${canUpdate ? 'true' : 'false'}"
                             ondragstart="event.dataTransfer.setData('text/plain', '${o.id}')"
                             onclick="inspectOrderSplit(${o.id})">
                            <div class="kanban-card-top">
                                <span class="order-code-badge" style="font-size:11.5px;">${escapeHtml(o.order_number)}</span>
                                <span class="channel-badge channel-${escapeHtml(o.source_channel)}" style="font-size:10px;">${escapeHtml(o.source_channel)}</span>
                            </div>
                            <div class="kanban-card-name">${escapeHtml(o.customer_name)}</div>
                            <div class="kanban-card-meta">
                                <span>${escapeHtml(o.city_name || '-')}</span>
                                <span>${escapeHtml(String(o.created_at).slice(5, 10))}</span>
                            </div>
                            <div class="kanban-card-foot">
                                <strong class="order-amount-text" style="font-size:13px;">Rs. ${formatMoney(o.total_amount)}</strong>
                                <span class="muted" style="font-size:11px; text-transform:uppercase;">${escapeHtml(o.payment_method)}</span>
                            </div>
                        </div>
                    `).join('') : '<div class="muted" style="font-size:11.5px; text-align:center; padding:24px 6px;">Drop orders here</div>'}
                </div>
            </div>
        `;
    }).join('');
}

async function handleKanbanDrop(e, newStatus, colEl) {
    e.preventDefault();
    colEl.classList.remove('drag-over');
    if (!canDo('update_order_status')) return;
    const orderId = parseInt(e.dataTransfer.getData('text/plain'), 10);
    if (!orderId) return;
    await updateOrderStatus(orderId, newStatus);
    if (Number(state.inspectedOrderId) === orderId) {
        inspectOrderSplit(orderId);
    }
}

async function inspectOrderSplit(orderId) {
    const grid = document.getElementById('ordersWorkspaceGrid');
    const pane = document.getElementById('orderSplitInspector');
    const body = document.getElementById('splitInspectorBody');
    const foot = document.getElementById('splitInspectorFoot');
    const numEl = document.getElementById('inspectorOrderNum');

    // Fallback to modal if not on orders workspace page
    if (!grid || !pane || !body) {
        return viewOrder(orderId);
    }

    state.inspectedOrderId = Number(orderId);
    document.querySelectorAll('.order-list-row').forEach(tr => {
        tr.classList.toggle('order-row-selected', Number(tr.dataset.orderId) === Number(orderId));
    });

    grid.classList.add('has-inspector');
    pane.classList.remove('hidden');
    body.innerHTML = '<div class="skeleton-line" style="margin-bottom:10px;"></div><div class="skeleton-line" style="width:75%; margin-bottom:10px;"></div><div class="skeleton-line" style="width:55%;"></div>';

    try {
        const res = await fetch(`api/orders.php?id=${orderId}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error);
        const o = data.data;

        if (numEl) numEl.textContent = `#${o.order_number}`;

        body.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <span class="status-pill status-${o.status}">${escapeHtml(String(o.status).replace(/_/g, ' '))}</span>
                <span class="muted" style="font-size:11.5px;">${escapeHtml(o.created_at)}</span>
            </div>

            <div style="padding:12px; background:#faf9f6; border:1px solid var(--border); border-radius:12px; margin-bottom:12px;">
                <div style="font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; margin-bottom:4px;">Customer &amp; Delivery</div>
                <strong style="font-size:14px; color:#111317;">${escapeHtml(o.customer_name)}</strong>
                <div style="font-size:12.5px; color:#475569; margin-top:2px;">&#128222; ${escapeHtml(o.customer_phone)} &bull; ${escapeHtml(o.city_name || '')}</div>
                <div style="font-size:12px; color:#64748b; margin-top:4px;">${escapeHtml(o.shipping_address)}</div>
            </div>

            <div style="padding:12px; background:#faf9f6; border:1px solid var(--border); border-radius:12px; margin-bottom:12px;">
                <div style="font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Items (${(o.items || []).length})</div>
                ${(o.items || []).map(i => `
                    <div style="display:flex; justify-content:space-between; font-size:12.5px; padding:4px 0; border-bottom:1px dashed var(--border);">
                        <div>
                            <strong>${i.quantity}&times;</strong> ${escapeHtml(i.product_name)}
                            ${i.variant_label ? `<span class="brand-tag-pill" style="font-size:10.5px; margin-left:4px;">${escapeHtml(i.variant_label)}</span>` : ''}
                        </div>
                        <strong style="font-family:var(--font-mono);">Rs. ${formatMoney(i.line_total)}</strong>
                    </div>
                `).join('')}
                <div style="display:flex; justify-content:space-between; margin-top:8px; font-size:14px;">
                    <strong>Total Payable:</strong>
                    <strong style="color:var(--primary); font-family:var(--font-mono);">Rs. ${formatMoney(o.total_amount)}</strong>
                </div>
                <div class="muted" style="font-size:11.5px; margin-top:3px;">
                    Payment: <strong style="text-transform:uppercase;">${escapeHtml(o.payment_method)}</strong>
                    ${o.courier_name ? ` &bull; Courier: <strong>${escapeHtml(o.courier_name)}</strong>` : ''}
                    ${o.tracking_number ? ` &bull; AWB: <code>${escapeHtml(o.tracking_number)}</code>` : ''}
                </div>
            </div>

            ${o.history && o.history.length ? `
            <div style="font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Recent Timeline</div>
            <div style="display:flex; flex-direction:column; gap:6px;">
                ${o.history.slice(0, 4).map(h => `
                    <div style="font-size:12px; padding:7px 10px; background:#ffffff; border:1px solid var(--border); border-radius:9px;">
                        <div style="display:flex; justify-content:space-between;">
                            <strong style="text-transform:capitalize;">${escapeHtml(String(h.new_status || '').replace(/_/g, ' '))}</strong>
                            <span class="muted" style="font-size:11px;">${escapeHtml(String(h.changed_at).slice(0, 16))}</span>
                        </div>
                        ${h.remark ? `<div class="muted" style="font-size:11.5px; margin-top:2px;">${escapeHtml(h.remark)}</div>` : ''}
                    </div>
                `).join('')}
            </div>` : ''}
        `;

        if (foot) {
            foot.innerHTML = `
                <a href="print-label.php?id=${o.id}" target="_blank" class="btn btn-primary btn-sm">&#127991; 4&times;6 Label</a>
                <a href="print-invoice.php?id=${o.id}" target="_blank" class="btn btn-outline-primary btn-sm">&#128424; Invoice</a>
                <button type="button" class="btn btn-primary btn-sm" style="background:#16a34a;" onclick="openNotifyModal(${o.id})">&#128172; Notify</button>
                ${canDo('edit_order') && ['pending', 'confirmed', 'packing', 'ready_to_dispatch'].includes(o.status) ? `<a href="add-order.php?edit=${o.id}" class="btn btn-secondary btn-sm">&#9998; Edit</a>` : ''}
                ${canDo('manage_payments') ? `<a href="cod-reconciliation.php?order_id=${o.id}" class="btn btn-outline-primary btn-sm">&#128179; Payment</a>` : ''}
            `;
        }
    } catch (err) {
        body.innerHTML = `<div class="muted">${escapeHtml(err.message || 'Failed to inspect order')}</div>`;
    }
}

function closeSplitInspector() {
    state.inspectedOrderId = null;
    document.getElementById('ordersWorkspaceGrid')?.classList.remove('has-inspector');
    document.getElementById('orderSplitInspector')?.classList.add('hidden');
    document.querySelectorAll('.order-row-selected').forEach(el => el.classList.remove('order-row-selected'));
}


// ============================================================
// --- WhatsApp / SMS Customer Notifications ---
// ============================================================
let activeNotifyTemplates = [];

async function openNotifyModal(orderId, preferredTemplateKey = null) {
    const modal = document.getElementById('notifyModal');
    if (!modal) return;
    document.getElementById('notifyOrderId').value = String(orderId);
    document.getElementById('notifyModalTitle').textContent = 'Send Customer Notification';
    document.getElementById('notifyMessage').value = 'Loading templates...';
    document.getElementById('notifyHistoryList').innerHTML = '<div class="muted" style="font-size:12px;">Loading history...</div>';
    modal.classList.remove('hidden');

    try {
        const res = await fetch(`api/notifications.php?order_id=${orderId}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load notification templates');

        const o = data.order;
        document.getElementById('notifyModalTitle').textContent = `Notify Customer — #${o.order_number}`;
        document.getElementById('notifyModalSub').textContent = `${o.customer_name} (${o.customer_phone})`;
        document.getElementById('notifyPhone').value = o.customer_phone || '';

        const modeBadge = document.getElementById('notifySmsModeBadge');
        if (modeBadge) {
            modeBadge.textContent = data.sms_mode === 'live' ? 'SMS Gateway: Live API' : 'SMS Mode: Sandbox (No Gateway URL)';
        }

        activeNotifyTemplates = data.templates || [];
        let defaultKey = preferredTemplateKey;
        if (!defaultKey) {
            if (o.status === 'dispatched') defaultKey = 'dispatched';
            else if (o.status === 'packing' || o.status === 'ready_to_dispatch') defaultKey = 'packing';
            else if (o.status === 'delivered') defaultKey = 'delivered';
            else defaultKey = 'confirmed';
        }

        const tabsEl = document.getElementById('notifyTemplateTabs');
        tabsEl.innerHTML = activeNotifyTemplates.map(t => `
            <button type="button" class="subtab-btn ${t.key === defaultKey ? 'active' : ''}" data-tpl="${escapeHtml(t.key)}" style="padding:5px 11px; font-size:12px;" onclick="selectNotifyTemplate('${escapeHtml(t.key)}')">
                ${escapeHtml(t.label)}
            </button>
        `).join('');

        selectNotifyTemplate(defaultKey);

        const logs = data.logs || [];
        const histEl = document.getElementById('notifyHistoryList');
        if (!logs.length) {
            histEl.innerHTML = '<div class="muted" style="font-size:12px;">No notifications sent for this order yet.</div>';
        } else {
            histEl.innerHTML = logs.map(l => `
                <div style="font-size:11.5px; padding:7px 10px; background:#faf9f6; border:1px solid var(--border); border-radius:8px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:2px;">
                        <strong style="text-transform:uppercase;">${escapeHtml(l.channel)} &bull; ${escapeHtml(l.delivery_status)}</strong>
                        <span class="muted">${escapeHtml(l.created_at)}</span>
                    </div>
                    <div class="muted">${escapeHtml(l.message_text.slice(0, 110))}${l.message_text.length > 110 ? '...' : ''}</div>
                </div>
            `).join('');
        }
    } catch (err) {
        showToast(err.message || 'Failed to load notifications', 'error');
    }
}

function selectNotifyTemplate(key) {
    document.getElementById('notifyTemplateKey').value = key;
    document.querySelectorAll('#notifyTemplateTabs .subtab-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.tpl === key);
    });
    const tpl = activeNotifyTemplates.find(t => t.key === key) || activeNotifyTemplates[0];
    if (tpl) {
        document.getElementById('notifyMessage').value = tpl.text;
    }
}

function closeNotifyModal() {
    document.getElementById('notifyModal')?.classList.add('hidden');
}

async function sendOrderNotification(channel) {
    const orderId = parseInt(document.getElementById('notifyOrderId').value || '0', 10);
    const phone = document.getElementById('notifyPhone').value.trim();
    const message = document.getElementById('notifyMessage').value.trim();
    const tplKey = document.getElementById('notifyTemplateKey').value || 'custom';

    if (!orderId || !phone || !message) {
        showToast('Phone and message cannot be empty', 'error');
        return;
    }

    try {
        const res = await fetch('api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                order_id: orderId,
                channel,
                template_key: tplKey,
                recipient_phone: phone,
                message_text: message,
            }),
        });
        const data = await res.json();
        if (channel === 'whatsapp' && data.wa_url) {
            window.open(data.wa_url, '_blank', 'noopener');
        }
        if (data.status !== 'success') throw new Error(data.error || 'Failed to send notification');
        showToast(data.message || 'Notification sent!', 'success');
        openNotifyModal(orderId, tplKey);
    } catch (err) {
        showToast(err.message || 'Notification failed', 'error');
    }
}

// ============================================================
// --- Reports & CSV / Excel / PDF Export Center ---
// ============================================================
function bindReportsEvents() {
    state.reportType = 'sales';

    document.querySelectorAll('.subtab-btn[data-reptype]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.subtab-btn[data-reptype]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            state.reportType = btn.dataset.reptype;
            const isVelocity = state.reportType === 'product_velocity';
            document.getElementById('repCourierGroup')?.classList.toggle('hidden', isVelocity);
            document.getElementById('repStatusGroup')?.classList.toggle('hidden', isVelocity || state.reportType === 'cod_settlement');
            loadReportData();
        });
    });

    const courSel = document.getElementById('repCourierFilter');
    if (courSel && state.couriers.length) {
        courSel.innerHTML = '<option value="">All Couriers</option>' +
            state.couriers.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
    }

    document.getElementById('repQuickRange')?.addEventListener('change', () => {
        const val = document.getElementById('repQuickRange').value;
        const fromEl = document.getElementById('repFromDate');
        const toEl = document.getElementById('repToDate');
        const today = new Date();
        const fmt = d => d.toISOString().slice(0, 10);

        if (val === 'all') {
            fromEl.value = '';
            toEl.value = '';
        } else if (val === 'today') {
            fromEl.value = fmt(today);
            toEl.value = fmt(today);
        } else if (val === '7days') {
            const d = new Date(today);
            d.setDate(d.getDate() - 6);
            fromEl.value = fmt(d);
            toEl.value = fmt(today);
        } else if (val === '30days') {
            const d = new Date(today);
            d.setDate(d.getDate() - 29);
            fromEl.value = fmt(d);
            toEl.value = fmt(today);
        } else if (val === 'month') {
            const d = new Date(today.getFullYear(), today.getMonth(), 1);
            fromEl.value = fmt(d);
            toEl.value = fmt(today);
        }
        loadReportData();
    });

    document.getElementById('btnRunReport')?.addEventListener('click', loadReportData);
    document.getElementById('btnExportReportCsv')?.addEventListener('click', () => {
        const qs = buildReportQueryParams().toString();
        window.location.href = `api/reports.php?${qs}&export=csv`;
    });
    document.getElementById('btnPrintReportPdf')?.addEventListener('click', () => window.print());
}

function buildReportQueryParams() {
    const params = new URLSearchParams();
    params.set('type', state.reportType || 'sales');
    const fromDate = document.getElementById('repFromDate')?.value || '';
    const toDate = document.getElementById('repToDate')?.value || '';
    const courierId = document.getElementById('repCourierFilter')?.value || '';
    const status = document.getElementById('repStatusFilter')?.value || '';
    if (fromDate) params.set('from_date', fromDate);
    if (toDate) params.set('to_date', toDate);
    if (courierId) params.set('courier_id', courierId);
    if (status) params.set('status', status);
    return params;
}

async function loadReportData() {
    const tbody = document.getElementById('reportTableBody');
    const thead = document.getElementById('reportTableHead');
    const kpiGrid = document.getElementById('reportKpiGrid');
    if (!tbody || !thead) return;

    const params = buildReportQueryParams();
    const titles = {
        sales: 'Sales Report',
        profit_loss: 'Profit & Loss Report',
        cod_settlement: 'Courier-wise COD Settlement Report',
        product_velocity: 'Top & Slow Moving Products Report',
    };
    const titleEl = document.getElementById('printReportTitle');
    if (titleEl) titleEl.textContent = titles[state.reportType] || 'Report';

    try {
        const res = await fetch(`api/reports.php?${params.toString()}`);
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load report');

        if (kpiGrid) {
            kpiGrid.innerHTML = (data.kpis || []).map(k => `
                <div class="kpi-card-clean">
                    <div class="kpi-clean-label">${escapeHtml(k.label)}</div>
                    <div class="kpi-clean-val" style="font-family:var(--font-mono);">${k.is_money ? 'Rs. ' + formatMoney(k.value) : escapeHtml(String(k.value))}</div>
                </div>
            `).join('');
        }

        const rows = data.rows || [];
        if (state.reportType === 'profit_loss') {
            thead.innerHTML = '<tr><th>DATE</th><th>ORDER #</th><th>CUSTOMER</th><th style="text-align:right;">NET SALES</th><th style="text-align:right;">COGS</th><th style="text-align:right;">NET PROFIT</th><th style="text-align:center;">MARGIN</th></tr>';
            tbody.innerHTML = rows.length ? rows.map(r => `
                <tr>
                    <td>${escapeHtml(r.order_date)}</td>
                    <td><span class="order-code-badge">${escapeHtml(r.order_number)}</span></td>
                    <td><strong>${escapeHtml(r.customer_name)}</strong></td>
                    <td style="text-align:right; font-family:var(--font-mono);">Rs. ${formatMoney(r.net_sales)}</td>
                    <td style="text-align:right; font-family:var(--font-mono);">Rs. ${formatMoney(r.total_cogs)}</td>
                    <td style="text-align:right; font-family:var(--font-mono); color:${Number(r.net_profit) >= 0 ? '#15803d' : '#dc2626'}; font-weight:800;">Rs. ${formatMoney(r.net_profit)}</td>
                    <td style="text-align:center;"><span class="stock-qty-pill ${Number(r.margin_pct) >= 20 ? 'stock-ok' : 'stock-low'}">${r.margin_pct}%</span></td>
                </tr>
            `).join('') : '<tr><td colspan="7" class="empty-cell">No records found for this date range.</td></tr>';
        } else if (state.reportType === 'cod_settlement') {
            thead.innerHTML = '<tr><th>COURIER</th><th style="text-align:center;">ORDERS</th><th style="text-align:right;">TOTAL COD</th><th style="text-align:right;">PENDING</th><th style="text-align:right;">RECEIVED</th><th style="text-align:right;">SETTLED TO BANK</th></tr>';
            tbody.innerHTML = rows.length ? rows.map(r => `
                <tr>
                    <td><strong>${escapeHtml(r.courier_name)}</strong></td>
                    <td style="text-align:center;">${r.total_cod_orders}</td>
                    <td style="text-align:right; font-family:var(--font-mono); font-weight:700;">Rs. ${formatMoney(r.total_cod_amount)}</td>
                    <td style="text-align:right; font-family:var(--font-mono); color:#b45309;">Rs. ${formatMoney(r.pending_amount)} (${r.pending_count})</td>
                    <td style="text-align:right; font-family:var(--font-mono); color:#1d4ed8;">Rs. ${formatMoney(r.received_amount)} (${r.received_count})</td>
                    <td style="text-align:right; font-family:var(--font-mono); color:#15803d; font-weight:800;">Rs. ${formatMoney(r.settled_amount)} (${r.settled_count})</td>
                </tr>
            `).join('') : '<tr><td colspan="6" class="empty-cell">No COD records found.</td></tr>';
        } else if (state.reportType === 'product_velocity') {
            thead.innerHTML = '<tr><th>SKU</th><th>PRODUCT</th><th style="text-align:center;">UNITS SOLD</th><th style="text-align:right;">REVENUE</th><th style="text-align:right;">PROFIT</th><th style="text-align:center;">AVAIL STOCK</th><th style="text-align:center;">VELOCITY</th></tr>';
            tbody.innerHTML = rows.length ? rows.map(r => `
                <tr>
                    <td><code>${escapeHtml(r.sku)}</code></td>
                    <td><strong>${escapeHtml(r.product_name)}</strong><div class="cust-meta-sub">${escapeHtml(r.category_name || '')}</div></td>
                    <td style="text-align:center;"><strong style="font-size:14px;">${r.units_sold}</strong></td>
                    <td style="text-align:right; font-family:var(--font-mono);">Rs. ${formatMoney(r.revenue)}</td>
                    <td style="text-align:right; font-family:var(--font-mono); color:#15803d; font-weight:700;">Rs. ${formatMoney(r.profit)}</td>
                    <td style="text-align:center;">${r.available_qty}</td>
                    <td style="text-align:center;"><span class="stock-qty-pill ${Number(r.units_sold) >= 5 ? 'stock-ok' : (Number(r.units_sold) >= 1 ? 'stock-low' : 'stock-out')}">${escapeHtml(r.velocity)}</span></td>
                </tr>
            `).join('') : '<tr><td colspan="7" class="empty-cell">No product data found.</td></tr>';
        } else {
            thead.innerHTML = '<tr><th>DATE</th><th>ORDER #</th><th>CUSTOMER</th><th>COURIER / AWB</th><th>STATUS</th><th style="text-align:right;">TOTAL (LKR)</th></tr>';
            tbody.innerHTML = rows.length ? rows.map(r => `
                <tr>
                    <td>${escapeHtml(r.order_date)}</td>
                    <td><span class="order-code-badge">${escapeHtml(r.order_number)}</span></td>
                    <td><strong>${escapeHtml(r.customer_name)}</strong><div class="cust-meta-sub">${escapeHtml(r.city_name)}</div></td>
                    <td>${escapeHtml(r.courier_name)}<div class="cust-meta-sub">${escapeHtml(r.tracking_number || '—')}</div></td>
                    <td><span class="status-pill status-${escapeHtml(r.status)}">${escapeHtml(String(r.status).replace(/_/g, ' '))}</span></td>
                    <td style="text-align:right;"><strong class="order-amount-text">Rs. ${formatMoney(r.total_amount)}</strong></td>
                </tr>
            `).join('') : '<tr><td colspan="6" class="empty-cell">No orders match your report filters.</td></tr>';
        }
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
        showToast(err.message || 'Failed to generate report', 'error');
    }
}

// ============================================================
// --- Courier Rate Slab Editor (Admin Only) ---
// ============================================================
function bindCourierRatesEvents() {
    document.getElementById('btnSaveAllCourierRates')?.addEventListener('click', saveCourierRateSlabs);
}

async function loadCourierRateSlabs() {
    const container = document.getElementById('courierRatesContainer');
    if (!container) return;

    try {
        const res = await fetch('api/courier_rates.php');
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to load courier rate slabs');

        const couriers = data.couriers || [];
        container.innerHTML = couriers.map(cr => `
            <div class="card orders-main-card">
                <div class="card-header" style="padding:14px 20px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="font-size:18px;">&#128666;</span>
                        <div>
                            <h2 style="margin:0; font-size:16px; font-weight:800; color:var(--obsidian);">${escapeHtml(cr.name)}</h2>
                            <span class="muted" style="font-size:12px;">Code: <code>${escapeHtml(cr.code)}</code></span>
                        </div>
                    </div>
                    <label style="display:inline-flex; align-items:center; gap:7px; font-size:12.5px; font-weight:700; cursor:pointer;">
                        <input type="checkbox" class="courier-active-toggle" data-courier-id="${cr.id}" ${Number(cr.is_active) === 1 ? 'checked' : ''}>
                        Active Courier
                    </label>
                </div>
                <div class="table-responsive">
                    <table class="data-table orders-modern-table">
                        <thead>
                            <tr>
                                <th>DELIVERY ZONE</th>
                                <th style="width:130px;">BASE WEIGHT (g)</th>
                                <th style="width:140px;">1ST KG RATE (Rs.)</th>
                                <th style="width:130px;">EXTRA STEP (g)</th>
                                <th style="width:140px;">EXTRA KG RATE (Rs.)</th>
                                <th style="width:110px;">COD %</th>
                                <th style="width:130px;">COD FIXED (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${(cr.slabs || []).map(s => `
                                <tr class="rate-slab-row" data-slab-id="${s.id}">
                                    <td><strong>${escapeHtml(s.zone_name)}</strong></td>
                                    <td><input type="number" min="100" step="50" class="form-control slab-base-w" value="${s.base_weight_grams}"></td>
                                    <td><input type="number" min="0" step="10" class="form-control slab-base-r" value="${s.base_rate}"></td>
                                    <td><input type="number" min="100" step="50" class="form-control slab-extra-w" value="${s.extra_weight_grams}"></td>
                                    <td><input type="number" min="0" step="10" class="form-control slab-extra-r" value="${s.extra_rate}"></td>
                                    <td><input type="number" min="0" max="25" step="0.1" class="form-control slab-cod-pct" value="${s.cod_percentage}"></td>
                                    <td><input type="number" min="0" step="10" class="form-control slab-cod-fixed" value="${s.cod_fixed_fee}"></td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        `).join('');
    } catch (err) {
        container.innerHTML = `<div class="card orders-main-card" style="padding:24px; color:var(--danger);">${escapeHtml(err.message)}</div>`;
    }
}

async function saveCourierRateSlabs() {
    const couriers = Array.from(document.querySelectorAll('.courier-active-toggle')).map(cb => ({
        id: parseInt(cb.dataset.courierId, 10),
        is_active: cb.checked ? 1 : 0,
    }));

    const slabs = Array.from(document.querySelectorAll('.rate-slab-row')).map(tr => ({
        id: parseInt(tr.dataset.slabId, 10),
        base_weight_grams: parseInt(tr.querySelector('.slab-base-w').value || '1000', 10),
        base_rate: parseFloat(tr.querySelector('.slab-base-r').value || '0'),
        extra_weight_grams: parseInt(tr.querySelector('.slab-extra-w').value || '1000', 10),
        extra_rate: parseFloat(tr.querySelector('.slab-extra-r').value || '0'),
        cod_percentage: parseFloat(tr.querySelector('.slab-cod-pct').value || '0'),
        cod_fixed_fee: parseFloat(tr.querySelector('.slab-cod-fixed').value || '0'),
    }));

    const btn = document.getElementById('btnSaveAllCourierRates');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

    try {
        const res = await fetch('api/courier_rates.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ couriers, slabs }),
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.error || 'Failed to save rate slabs');
        showToast(data.message || 'Courier rate slabs saved!', 'success');
    } catch (err) {
        showToast(err.message || 'Failed to save courier rates', 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Save All Rate Slabs'; }
    }
}

// ============================================================
// --- My Profile & Change Password (All Logged-In Staff) ---
// ============================================================
function bindProfileEvents() {
    const detailsForm = document.getElementById('profileDetailsForm');
    const pwdForm     = document.getElementById('profilePasswordForm');
    const newPwdInput = document.getElementById('profNewPwd');

    // Show/hide password toggles
    document.querySelectorAll('.px-pwd-eye').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const inp = targetId ? document.getElementById(targetId) : null;
            if (!inp) return;
            inp.type = inp.type === 'password' ? 'text' : 'password';
            inp.focus();
        });
    });

    // Live password strength indicator
    if (newPwdInput) {
        newPwdInput.addEventListener('input', () => {
            const val = newPwdInput.value || '';
            const box = document.getElementById('pwdStrengthBox');
            const lbl = document.getElementById('pwdStrengthText');
            if (!box || !lbl) return;

            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val) || val.length >= 12) score++;
            if (val.length > 0 && score === 0) score = 1;

            box.setAttribute('data-score', String(score));
            const labels = ['Enter a new password', 'Weak', 'Fair', 'Good', 'Strong'];
            lbl.textContent = labels[score] || 'Enter a new password';
        });
    }

    if (detailsForm) {
        detailsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name  = (document.getElementById('profName')?.value || '').trim();
            const email = (document.getElementById('profEmail')?.value || '').trim();
            const btn   = document.getElementById('btnSaveProfile');
            if (!name || !email) {
                showToast('Name and email are required.', 'error');
                return;
            }
            if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
            try {
                const res = await fetch('api/profile.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_profile', name, email }),
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    throw new Error(data.error || 'Failed to update profile');
                }
                const p = data.profile || {};
                const dispName = document.getElementById('profDisplayName');
                const dispEmail = document.getElementById('profDisplayEmail');
                const bigAv = document.getElementById('profAvatarInitials');
                if (dispName) dispName.textContent = p.name || name;
                if (dispEmail) dispEmail.textContent = p.email || email;
                if (bigAv && p.initials) bigAv.textContent = p.initials;

                // Live-sync Topbar & Sidebar identity pills
                document.querySelectorAll('.px-top-user-pill .user-store, .px-pop-info strong').forEach(el => {
                    el.textContent = p.name || name;
                });
                document.querySelectorAll('.px-pop-info span').forEach(el => {
                    el.textContent = p.email || email;
                });
                if (p.initials) {
                    document.querySelectorAll('.px-top-avatar, .px-pop-avatar, .px-rail-avatar').forEach(el => {
                        el.textContent = p.initials;
                    });
                }
                showToast(data.message || 'Profile updated successfully!', 'success');
            } catch (err) {
                showToast(err.message || 'Failed to update profile', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = 'Save Profile Changes'; }
            }
        });
    }

    if (pwdForm) {
        pwdForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const current_password = document.getElementById('profCurrentPwd')?.value || '';
            const new_password     = document.getElementById('profNewPwd')?.value || '';
            const confirm_password = document.getElementById('profConfirmPwd')?.value || '';
            const btn              = document.getElementById('btnChangePassword');

            if (new_password.length < 8) {
                showToast('New password must be at least 8 characters.', 'error');
                return;
            }
            if (new_password !== confirm_password) {
                showToast('New password and confirmation do not match.', 'error');
                return;
            }

            if (btn) { btn.disabled = true; btn.textContent = 'Updating...'; }
            try {
                const res = await fetch('api/profile.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'change_password',
                        current_password,
                        new_password,
                        confirm_password,
                    }),
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    throw new Error(data.error || 'Failed to change password');
                }
                if (data.csrf_token) {
                    window.OMS_CSRF_TOKEN = data.csrf_token;
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.setAttribute('content', data.csrf_token);
                }
                pwdForm.reset();
                const box = document.getElementById('pwdStrengthBox');
                const lbl = document.getElementById('pwdStrengthText');
                if (box) box.removeAttribute('data-score');
                if (lbl) lbl.textContent = 'Enter a new password';
                showToast(data.message || 'Password updated successfully!', 'success');
            } catch (err) {
                showToast(err.message || 'Failed to change password', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = 'Update Password'; }
            }
        });
    }
}

async function loadMyProfile() {
    try {
        const res = await fetch('api/profile.php');
        const data = await res.json();
        if (!res.ok || data.status !== 'ok' || !data.profile) return;
        const p = data.profile;
        const lastLoginEl = document.getElementById('profLastLogin');
        if (lastLoginEl) {
            lastLoginEl.textContent = 'Last login: ' + (p.last_login_at ? p.last_login_at : 'Current session');
        }
    } catch (e) {}
}

// ============================================================
// --- Warehouse Barcode Scanner Quick-Pack & Dispatch Mode ---
// ============================================================
const scanState = {
    mode: 'packing',
    soundOn: true,
    successCount: 0,
    alertCount: 0,
    sessionLog: [],
    scannedIds: [],
};

function playScanTone(type) {
    if (!scanState.soundOn) return;
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);

        if (type === 'ok') {
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(1180, ctx.currentTime + 0.07);
            gain.gain.setValueAtTime(0.14, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.22);
            osc.start();
            osc.stop(ctx.currentTime + 0.23);
        } else if (type === 'warn') {
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(520, ctx.currentTime);
            gain.gain.setValueAtTime(0.14, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.2);
            osc.start();
            osc.stop(ctx.currentTime + 0.21);
        } else {
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(220, ctx.currentTime);
            gain.gain.setValueAtTime(0.16, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.32);
            osc.start();
            osc.stop(ctx.currentTime + 0.34);
        }
    } catch (e) {}
}

function bindScanPackEvents() {
    const form = document.getElementById('scanPackForm');
    const input = document.getElementById('scanBarcodeInput');
    const keepFocusCb = document.getElementById('scanKeepFocus');
    const soundBtn = document.getElementById('btnToggleScanSound');
    const modeLabels = {
        packing: 'Packing',
        ready_to_dispatch: 'Ready to Dispatch',
        dispatched: 'Dispatched',
        verify: 'Verify Only (No Status Change)',
    };

    const refocusScanner = () => {
        if (keepFocusCb && keepFocusCb.checked && input && document.activeElement !== input) {
            if (!document.getElementById('cmdPaletteModal')?.classList.contains('hidden')) return;
            input.focus();
        }
    };

    document.querySelectorAll('#scanModeTabs .subtab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#scanModeTabs .subtab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            scanState.mode = btn.dataset.scanmode || 'packing';
            const hint = document.getElementById('scanStatusHint');
            if (hint) {
                hint.innerHTML = `Scanner Ready &mdash; Next scan will mark order as <strong>${escapeHtml(modeLabels[scanState.mode] || scanState.mode)}</strong>`;
            }
            refocusScanner();
        });
    });

    if (soundBtn) {
        soundBtn.addEventListener('click', () => {
            scanState.soundOn = !scanState.soundOn;
            const lbl = document.getElementById('scanSoundLabel');
            if (lbl) lbl.textContent = scanState.soundOn ? 'Sound: ON' : 'Sound: OFF';
            refocusScanner();
        });
    }

    document.getElementById('btnBatchPrintScanned')?.addEventListener('click', () => {
        if (!scanState.scannedIds.length) return;
        window.open(`print-label.php?ids=${encodeURIComponent(scanState.scannedIds.join(','))}`, '_blank');
    });

    // Keep USB/Bluetooth scanner focus locked on the input box
    document.addEventListener('click', (e) => {
        if (!document.getElementById('scanPackForm')) return;
        if (e.target.closest('button, a, input, select, textarea')) return;
        refocusScanner();
    });

    if (form && input) {
        input.focus();
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const code = input.value.trim();
            if (!code) return;

            input.value = '';
            input.disabled = true;

            try {
                const res = await fetch('api/scan_pack.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code, mode: scanState.mode }),
                });
                const data = await res.json();

                if (res.status === 409 && data.order) {
                    scanState.alertCount++;
                    playScanTone('error');
                    renderScannedOrderCard(data.order, 'danger', data.error);
                    appendScanSessionLog(data.order, 'danger', data.error);
                } else if (!res.ok || data.status !== 'ok') {
                    scanState.alertCount++;
                    playScanTone('error');
                    renderScanNotFound(code, data.error || 'Barcode not found');
                    appendScanSessionLog({ order_number: code, customer_name: 'Not Found' }, 'danger', data.error || 'Not Found');
                } else {
                    const o = data.order;
                    const tone = data.outcome === 'duplicate' ? 'warn' : 'ok';
                    if (tone === 'ok') scanState.successCount++;
                    else scanState.alertCount++;
                    playScanTone(tone);
                    renderScannedOrderCard(o, tone === 'ok' ? 'success' : 'warn', data.message);
                    appendScanSessionLog(o, tone === 'ok' ? 'success' : 'warn', data.message);

                    const oid = Number(o.id);
                    if (oid > 0 && !scanState.scannedIds.includes(oid)) {
                        scanState.scannedIds.unshift(oid);
                    }
                    if (document.getElementById('scanAutoPrint')?.checked && oid > 0) {
                        window.open(`print-label.php?id=${oid}`, '_blank');
                    }
                }
            } catch (err) {
                scanState.alertCount++;
                playScanTone('error');
                showToast('Scanner network error', 'error');
            } finally {
                document.getElementById('scanStatSuccess').textContent = String(scanState.successCount);
                document.getElementById('scanStatAlerts').textContent  = String(scanState.alertCount);
                const bpBtn = document.getElementById('btnBatchPrintScanned');
                if (bpBtn) {
                    bpBtn.classList.toggle('hidden', scanState.scannedIds.length === 0);
                    bpBtn.textContent = `Batch Print Labels (${scanState.scannedIds.length})`;
                }
                input.disabled = false;
                input.focus();
            }
        });
    }
}

function renderScanNotFound(code, errorMsg) {
    const body = document.getElementById('scanResultBody');
    const acts = document.getElementById('scanCardQuickActions');
    if (acts) acts.innerHTML = '';
    if (!body) return;
    body.innerHTML = `
        <div class="px-scan-banner is-danger">
            <strong>&#9888; Scan Rejected</strong>
            <span>${escapeHtml(errorMsg)}</span>
        </div>
        <div style="padding:18px 4px 6px; font-size:13px; color:#64748b;">
            Scanned value: <code style="font-family:var(--font-mono); color:#111317; font-weight:700;">${escapeHtml(code)}</code>
        </div>
    `;
}

function renderScannedOrderCard(o, tone, message) {
    const body = document.getElementById('scanResultBody');
    const acts = document.getElementById('scanCardQuickActions');
    if (!body) return;

    const items = Array.isArray(o.items) ? o.items : [];
    const isCod = o.payment_method === 'cod' && Number(o.cod_amount || 0) > 0;
    const canUndo = tone === 'success' && o.previous_status && o.previous_status !== o.status;

    if (acts) {
        acts.innerHTML = `
            <a href="print-label.php?id=${o.id}" target="_blank" class="btn btn-outline-primary btn-sm">4&times;6 Label</a>
            <a href="print-invoice.php?id=${o.id}" target="_blank" class="btn btn-clean-ghost btn-sm" style="height:32px;">Invoice</a>
            ${canUndo ? `<button type="button" class="btn btn-clean-ghost btn-sm" style="height:32px; color:#dc2626 !important;" onclick="undoScannedStatus(${o.id}, '${escapeHtml(o.previous_status)}')">Undo</button>` : ''}
        `;
    }

    const bannerTitle = tone === 'success'
        ? '&#10003; Scan Confirmed'
        : (tone === 'warn' ? '&#9888; Duplicate / Already Updated' : '&#9888; STOP — Order Blocked');

    body.innerHTML = `
        <div class="px-scan-banner is-${tone}">
            <strong>${bannerTitle}</strong>
            <span>${escapeHtml(message)}</span>
        </div>

        <div class="px-scan-order-meta">
            <div>
                <div class="px-scan-order-num">${escapeHtml(o.order_number)}</div>
                <div class="muted" style="font-size:12px;">
                    AWB: <strong>${escapeHtml(o.tracking_number || 'Not Assigned')}</strong> &bull;
                    Courier: <strong>${escapeHtml(o.courier_name || 'Unassigned')}</strong>
                </div>
            </div>
            <div style="text-align:right;">
                <span class="status-pill status-${escapeHtml(o.status)}">${escapeHtml(String(o.status || '').replace(/_/g, ' '))}</span>
                <div style="font-family:var(--font-mono); font-size:14px; font-weight:800; margin-top:4px; color:${isCod ? '#ff5a00' : '#15803d'};">
                    ${isCod ? 'COD Rs. ' + formatMoney(o.cod_amount) : 'PREPAID (Rs. ' + formatMoney(o.total_amount) + ')'}
                </div>
            </div>
        </div>

        <div class="px-scan-cust-box">
            <strong>${escapeHtml(o.customer_name)}</strong> &bull; ${escapeHtml(o.customer_phone)}
            <div class="muted" style="font-size:12px; margin-top:2px;">
                ${escapeHtml(o.shipping_address || '')} &mdash; <strong>${escapeHtml(o.city_name || '')}</strong>
            </div>
            ${o.notes ? `<div style="margin-top:6px; font-size:12px; color:#b45309; font-weight:700;">Note: ${escapeHtml(o.notes)}</div>` : ''}
        </div>

        <div class="px-scan-items-box">
            <div class="px-scan-items-title">Packing Checklist (${items.length} line item${items.length === 1 ? '' : 's'})</div>
            ${items.map(it => `
                <div class="px-scan-item-row">
                    <span class="px-scan-qty-badge">${it.quantity}&times;</span>
                    <div style="flex:1; min-width:0;">
                        <strong>${escapeHtml(it.product_name)}</strong>
                        ${it.variant_label ? `<span class="px-kpi-pill px-pill-orange" style="margin-left:6px;">${escapeHtml(it.variant_label)}</span>` : ''}
                        <div class="muted" style="font-size:11px; font-family:var(--font-mono);">${escapeHtml(it.sku || '')}</div>
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

function appendScanSessionLog(o, tone, message) {
    const now = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    scanState.sessionLog.unshift({
        time: now,
        order_number: o.order_number || '-',
        customer_name: o.customer_name || '-',
        tone,
        message,
    });
    if (scanState.sessionLog.length > 40) scanState.sessionLog.pop();

    const logEl = document.getElementById('scanSessionLog');
    const subEl = document.getElementById('scanLogSub');
    if (subEl) subEl.textContent = `${scanState.sessionLog.length} scan(s) this session`;
    if (!logEl) return;

    logEl.innerHTML = scanState.sessionLog.map(item => `
        <div class="px-scan-log-item is-${item.tone}">
            <div style="min-width:0;">
                <div style="display:flex; align-items:center; gap:7px;">
                    <strong style="font-family:var(--font-mono); font-size:12.5px;">${escapeHtml(item.order_number)}</strong>
                    <span class="muted" style="font-size:11px;">${escapeHtml(item.time)}</span>
                </div>
                <div style="font-size:12px; color:#334155; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    ${escapeHtml(item.customer_name)} &mdash; <span class="muted">${escapeHtml(item.message)}</span>
                </div>
            </div>
        </div>
    `).join('');
}

async function undoScannedStatus(orderId, previousStatus) {
    try {
        const res = await fetch('api/scan_pack.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'undo', order_id: orderId, previous_status: previousStatus }),
        });
        const data = await res.json();
        if (!res.ok || data.status !== 'ok') throw new Error(data.error || 'Undo failed');
        showToast(data.message || 'Status reverted.', 'success');
        document.getElementById('scanBarcodeInput')?.focus();
    } catch (err) {
        showToast(err.message || 'Failed to undo scan', 'error');
    }
}

// ============================================================
// --- Operating Expenses Tracker & True Net Profit ---
// ============================================================
let cachedExpenses = [];

function bindExpensesEvents() {
    const closeMod = () => document.getElementById('expenseFormModal')?.classList.add('hidden');
    document.getElementById('btnOpenExpenseModal')?.addEventListener('click', () => openExpenseModal(null));
    document.getElementById('btnCloseExpenseModal')?.addEventListener('click', closeMod);
    document.getElementById('btnCancelExpenseModal')?.addEventListener('click', closeMod);
    document.getElementById('expenseModalBackdrop')?.addEventListener('click', closeMod);

    document.getElementById('expSearchInput')?.addEventListener('input', debounce(loadExpenses, 300));
    document.getElementById('expCategoryFilter')?.addEventListener('change', loadExpenses);
    document.getElementById('expFromDate')?.addEventListener('change', loadExpenses);
    document.getElementById('expToDate')?.addEventListener('change', loadExpenses);
    document.getElementById('btnResetExpFilters')?.addEventListener('click', () => {
        document.getElementById('expSearchInput').value = '';
        document.getElementById('expCategoryFilter').value = '';
        document.getElementById('expFromDate').value = '';
        document.getElementById('expToDate').value = '';
        loadExpenses();
    });

    document.getElementById('expenseForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btnSaveExpense');
        const payload = {
            id: parseInt(document.getElementById('expId')?.value || '0', 10),
            expense_date: document.getElementById('expDate')?.value || '',
            category: document.getElementById('expCategory')?.value || 'other',
            title: (document.getElementById('expTitle')?.value || '').trim(),
            amount: parseFloat(document.getElementById('expAmount')?.value || '0'),
            payment_method: document.getElementById('expPayMethod')?.value || 'cash',
            reference_no: (document.getElementById('expRef')?.value || '').trim(),
            notes: (document.getElementById('expNotes')?.value || '').trim(),
        };
        if (!payload.title || !(payload.amount > 0)) {
            showToast('Please enter a description and valid amount.', 'error');
            return;
        }
        if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
        try {
            const res = await fetch('api/expenses.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'success') throw new Error(data.error || 'Failed to save expense');
            closeMod();
            showToast(data.message || 'Expense saved!', 'success');
            loadExpenses();
        } catch (err) {
            showToast(err.message || 'Failed to save expense', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Save Expense'; }
        }
    });
}

function openExpenseModal(expId) {
    const modal = document.getElementById('expenseFormModal');
    const titleEl = document.getElementById('expenseModalTitle');
    const form = document.getElementById('expenseForm');
    if (!modal || !form) return;
    form.reset();

    if (expId) {
        const row = cachedExpenses.find(x => Number(x.id) === Number(expId));
        if (row) {
            if (titleEl) titleEl.textContent = 'Edit Operating Expense';
            document.getElementById('expId').value = row.id;
            document.getElementById('expDate').value = row.expense_date || '';
            document.getElementById('expCategory').value = row.category || 'other';
            document.getElementById('expTitle').value = row.title || '';
            document.getElementById('expAmount').value = row.amount || '';
            document.getElementById('expPayMethod').value = row.payment_method || 'cash';
            document.getElementById('expRef').value = row.reference_no || '';
            document.getElementById('expNotes').value = row.notes || '';
        }
    } else {
        if (titleEl) titleEl.textContent = 'Record Operating Expense';
        document.getElementById('expId').value = '0';
        document.getElementById('expDate').value = new Date().toISOString().slice(0, 10);
    }
    modal.classList.remove('hidden');
}

async function loadExpenses() {
    const tbody = document.getElementById('expensesTableBody');
    if (!tbody) return;

    const params = new URLSearchParams();
    const q = (document.getElementById('expSearchInput')?.value || '').trim();
    const cat = document.getElementById('expCategoryFilter')?.value || '';
    const fromDate = document.getElementById('expFromDate')?.value || '';
    const toDate = document.getElementById('expToDate')?.value || '';
    if (q) params.set('q', q);
    if (cat) params.set('category', cat);
    if (fromDate) params.set('from_date', fromDate);
    if (toDate) params.set('to_date', toDate);

    try {
        const res = await fetch(`api/expenses.php?${params.toString()}`);
        const data = await res.json();
        if (!res.ok || data.status !== 'success') throw new Error(data.error || 'Failed to load expenses');

        const k = data.kpis || {};
        const cats = data.categories || {};
        cachedExpenses = data.expenses || [];

        document.getElementById('expKpiTotal').textContent = 'Rs. ' + formatMoney(k.total_expenses || 0);
        document.getElementById('expKpiCount').textContent = `${k.expense_count || 0} records in period`;
        document.getElementById('expKpiAds').textContent = 'Rs. ' + formatMoney(k.marketing_ads || 0);
        document.getElementById('expKpiGross').textContent = 'Rs. ' + formatMoney(k.gross_profit || 0);
        const trueNetEl = document.getElementById('expKpiTrueNet');
        if (trueNetEl) {
            const val = Number(k.true_net_profit || 0);
            trueNetEl.textContent = (val < 0 ? '-Rs. ' : 'Rs. ') + formatMoney(Math.abs(val));
            trueNetEl.style.color = val < 0 ? '#dc2626' : '#15803d';
        }

        const chipsEl = document.getElementById('expCategoryChips');
        if (chipsEl) {
            const bd = data.breakdown || [];
            chipsEl.innerHTML = bd.length
                ? bd.map(b => `
                    <span class="px-perm-chip">
                        <strong>${escapeHtml(b.label)}</strong>
                        <span style="font-family:var(--font-mono); color:#ff5a00; font-weight:800;">Rs. ${formatMoney(b.total)}</span>
                        <span class="muted">(${b.cnt})</span>
                    </span>
                `).join('')
                : '<span class="muted" style="font-size:12.5px;">No operating expenses recorded for this period yet.</span>';
        }

        tbody.innerHTML = cachedExpenses.length
            ? cachedExpenses.map(e => `
                <tr>
                    <td style="font-family:var(--font-mono); font-size:12px; color:#64748b;">${escapeHtml(e.expense_date)}</td>
                    <td>
                        <strong>${escapeHtml(e.title)}</strong>
                        <div class="cust-meta-sub">
                            ${e.reference_no ? `Ref: <code>${escapeHtml(e.reference_no)}</code> &bull; ` : ''}
                            ${e.notes ? escapeHtml(e.notes) : `Logged by ${escapeHtml(e.created_by_name || 'Staff')}`}
                        </div>
                    </td>
                    <td><span class="px-kpi-pill px-pill-orange">${escapeHtml(cats[e.category] || e.category)}</span></td>
                    <td style="text-transform:capitalize; font-size:12.5px; color:#475569;">${escapeHtml(String(e.payment_method || '').replace(/_/g, ' '))}</td>
                    <td style="text-align:right; font-family:var(--font-mono); font-weight:800; color:#dc2626;">Rs. ${formatMoney(e.amount)}</td>
                    <td style="text-align:center;">
                        <div class="table-action-group">
                            <button type="button" class="btn btn-edit-pill btn-action-icon-only" onclick="openExpenseModal(${e.id})" title="Edit Expense">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                            <button type="button" class="btn btn-delete-pill btn-action-icon-only" onclick="deleteExpense(${e.id})" title="Delete Expense">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('')
            : '<tr><td colspan="6" class="empty-cell">No operating expenses found. Click <strong>+ Record Expense</strong> to add ads, packaging, or salaries.</td></tr>';
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
    }
}

async function deleteExpense(id) {
    if (!confirm('Delete this operating expense record?')) return;
    try {
        const res = await fetch(`api/expenses.php?id=${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (!res.ok || data.status !== 'success') throw new Error(data.error || 'Failed to delete');
        showToast('Expense deleted.', 'success');
        loadExpenses();
    } catch (err) {
        showToast(err.message || 'Delete failed', 'error');
    }
}

// ============================================================
// --- Activity & Audit Trail Log Viewer (Admin Only) ---
// ============================================================
let auditUsersLoaded = false;

function bindAuditLogEvents() {
    document.getElementById('auditSearchInput')?.addEventListener('input', debounce(loadAuditLogs, 300));
    document.getElementById('auditModuleFilter')?.addEventListener('change', loadAuditLogs);
    document.getElementById('auditUserFilter')?.addEventListener('change', loadAuditLogs);
    document.getElementById('auditFromDate')?.addEventListener('change', loadAuditLogs);
    document.getElementById('btnRefreshAuditLog')?.addEventListener('click', loadAuditLogs);
    document.getElementById('btnResetAuditFilters')?.addEventListener('click', () => {
        document.getElementById('auditSearchInput').value = '';
        document.getElementById('auditModuleFilter').value = '';
        document.getElementById('auditUserFilter').value = '';
        document.getElementById('auditFromDate').value = '';
        loadAuditLogs();
    });
}

async function loadAuditLogs() {
    const tbody = document.getElementById('auditLogTableBody');
    if (!tbody) return;

    const params = new URLSearchParams();
    const q = (document.getElementById('auditSearchInput')?.value || '').trim();
    const mod = document.getElementById('auditModuleFilter')?.value || '';
    const uid = document.getElementById('auditUserFilter')?.value || '';
    const fromDate = document.getElementById('auditFromDate')?.value || '';
    if (q) params.set('q', q);
    if (mod) params.set('module', mod);
    if (uid) params.set('user_id', uid);
    if (fromDate) params.set('from_date', fromDate);

    try {
        const res = await fetch(`api/audit_log.php?${params.toString()}`);
        const data = await res.json();
        if (!res.ok || data.status !== 'success') throw new Error(data.error || 'Failed to load audit log');

        const s = data.stats || {};
        document.getElementById('auditStatTotal').textContent = s.total_events || 0;
        document.getElementById('auditStatToday').textContent = s.today_events || 0;

        if (!auditUsersLoaded && Array.isArray(data.users)) {
            const sel = document.getElementById('auditUserFilter');
            if (sel) {
                sel.innerHTML = '<option value="">All Staff</option>' + data.users.map(u =>
                    `<option value="${u.id}">${escapeHtml(u.name)} (${escapeHtml(u.role)})</option>`
                ).join('');
            }
            auditUsersLoaded = true;
        }

        const modPillMap = {
            orders: 'px-pill-orange',
            cod: 'px-pill-green',
            inventory: 'px-pill-amber',
            expenses: 'px-pill-red',
            settings: 'px-pill-neutral',
            auth: 'px-pill-neutral',
        };
        const logs = data.logs || [];
        tbody.innerHTML = logs.length
            ? logs.map(l => `
                <tr>
                    <td style="font-family:var(--font-mono); font-size:11.5px; color:#64748b; white-space:nowrap;">${escapeHtml(l.created_at || '')}</td>
                    <td>
                        <strong>${escapeHtml(l.user_name || 'System')}</strong>
                        <div class="cust-meta-sub" style="text-transform:capitalize;">${escapeHtml(l.user_role || '')}</div>
                    </td>
                    <td>
                        <span class="px-kpi-pill ${modPillMap[l.module] || 'px-pill-neutral'}" style="text-transform:uppercase; font-size:10px;">
                            ${escapeHtml(l.module)}
                        </span>
                    </td>
                    <td>
                        <strong style="font-size:12.5px; text-transform:capitalize;">${escapeHtml(String(l.action || '').replace(/_/g, ' '))}</strong>
                        ${l.entity_label ? `<div class="cust-meta-sub"><code>${escapeHtml(l.entity_label)}</code></div>` : ''}
                    </td>
                    <td style="font-size:12.5px; color:#334155;">${escapeHtml(l.details || '—')}</td>
                    <td style="font-family:var(--font-mono); font-size:11px; color:#94a3b8;">${escapeHtml(l.ip_address || '-')}</td>
                </tr>
            `).join('')
            : '<tr><td colspan="6" class="empty-cell">No activity logs recorded for these filters yet.</td></tr>';
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
    }
}

// ============================================================
// --- 1-Click SQL Database Backup Info & Download (Settings) ---
// ============================================================
async function loadDbBackupInfo() {
    const btn = document.getElementById('btnDownloadSqlBackup');
    if (btn && !btn.dataset.bound) {
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            const csrf = window.OMS_CSRF_TOKEN || '';
            window.location.href = `api/db_backup.php?download=1&csrf=${encodeURIComponent(csrf)}`;
            showToast('Generating SQL database backup...', 'success');
            setTimeout(loadDbBackupInfo, 1800);
        });
    }
    try {
        const res = await fetch('api/db_backup.php?info=1');
        const data = await res.json();
        if (!res.ok || data.status !== 'success') return;
        const nameEl = document.getElementById('dbInfoName');
        const tblEl  = document.getElementById('dbInfoTables');
        const sizeEl = document.getElementById('dbInfoSize');
        const lastEl = document.getElementById('dbInfoLastBackup');
        if (nameEl) nameEl.textContent = data.database || 'oms';
        if (tblEl)  tblEl.textContent = `${data.table_count || 0} tables · ~${data.approx_rows || 0} rows`;
        if (sizeEl) sizeEl.textContent = `${Number(data.size_mb || 0).toFixed(2)} MB`;
        if (lastEl) {
            lastEl.textContent = data.last_backup
                ? `${data.last_backup.created_at} (${data.last_backup.user_name})`
                : 'Never exported';
        }
    } catch (e) {}
}

/* ============================================================
   Lean & QMS Platform – main.js
   ============================================================ */

'use strict';

// ── CSRF Helper ──────────────────────────────────────────────
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

/**
 * Wrapper around fetch that injects CSRF header automatically.
 */
async function apiFetch(url, options = {}) {
    options.headers = Object.assign({
        'X-CSRF-Token': getCsrfToken(),
        'Content-Type': 'application/json',
    }, options.headers || {});
    const resp = await fetch(url, options);
    if (!resp.ok) throw new Error(`HTTP ${resp.status}: ${await resp.text()}`);
    return resp.json();
}

// ── Flash Messages ───────────────────────────────────────────
function showFlash(message, type = 'success') {
    const colors = {
        success: 'bg-teal-900 border-teal-600 text-teal-200',
        error:   'bg-red-950 border-red-700 text-red-200',
        warning: 'bg-amber-950 border-amber-700 text-amber-200',
    };
    const div = document.createElement('div');
    div.className = `flash-message fixed top-16 right-4 z-50 px-4 py-3 rounded-lg border text-sm max-w-sm shadow-lg ${colors[type] || colors.success}`;
    div.textContent = message;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 4000);
}

// ── Action Plan Matrix ───────────────────────────────────────
let actionPlanRowIndex = 0;

function initActionPlanIndex() {
    const rows = document.querySelectorAll('.action-plan-row');
    actionPlanRowIndex = rows.length;
}

function addActionPlanRow() {
    const template = document.getElementById('action-plan-template');
    if (!template) return;

    const clone = template.content.cloneNode(true);
    const row   = clone.querySelector('tr');
    const idx   = actionPlanRowIndex++;

    // Update all name attributes with correct index
    row.querySelectorAll('[name]').forEach(el => {
        el.name = el.name.replace('__IDX__', idx);
    });

    document.getElementById('action-plan-tbody').appendChild(row);

    // Attach remove handler
    row.querySelector('.remove-ap-row')?.addEventListener('click', () => row.remove());
}

// ── Form Field Builder (Admin) ───────────────────────────────
function initFieldBuilder() {
    document.querySelectorAll('.remove-field-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (confirm('Remove this field?')) {
                const fieldId = btn.dataset.fieldId;
                removeFormField(fieldId, btn.closest('tr'));
            }
        });
    });
}

async function removeFormField(fieldId, rowEl) {
    try {
        const data = await apiFetch('/admin/ajax_form_fields.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', field_id: fieldId }),
        });
        if (data.success) {
            rowEl.remove();
            showFlash('Field removed.');
        } else {
            showFlash(data.message || 'Could not remove field.', 'error');
        }
    } catch (e) {
        showFlash('Network error: ' + e.message, 'error');
    }
}

async function saveFieldOrder() {
    const rows  = document.querySelectorAll('#fields-tbody tr[data-field-id]');
    const order = Array.from(rows).map((r, i) => ({
        field_id: r.dataset.fieldId,
        order: i,
    }));

    try {
        const data = await apiFetch('/admin/ajax_form_fields.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'reorder', fields: order }),
        });
        if (data.success) showFlash('Order saved.');
        else showFlash(data.message || 'Failed to save order.', 'error');
    } catch (e) {
        showFlash('Network error: ' + e.message, 'error');
    }
}

// ── Inline Status Edit (Action Plan Tracker) ─────────────────
function initInlineStatusEdit() {
    document.querySelectorAll('.inline-status-select').forEach(sel => {
        sel.addEventListener('change', async () => {
            const planId = sel.dataset.planId;
            const status = sel.value;
            try {
                const data = await apiFetch('../admin/ajax_action_plan.php', {
                    method: 'POST',
                    body: JSON.stringify({ action: 'update_status', plan_id: planId, status }),
                });
                if (data.success) {
                    showFlash('Status updated.');
                    // Update badge color
                    const badge = sel.closest('td').querySelector('.status-badge');
                    if (badge) {
                        badge.className = badge.className.replace(/text-(red|amber|green)-\w+/, '');
                        const colors = { open:'text-red-400', in_progress:'text-amber-400', closed:'text-green-400' };
                        badge.classList.add(colors[status] || 'text-slate-400');
                        badge.textContent = status.replace('_', ' ').toUpperCase();
                    }
                } else {
                    showFlash(data.message || 'Failed to update.', 'error');
                }
            } catch (e) {
                showFlash('Network error: ' + e.message, 'error');
            }
        });
    });
}

// ── Simple Drag-and-Drop Row Reorder ─────────────────────────
function initSortableTable(tbodyId) {
    const tbody = document.getElementById(tbodyId);
    if (!tbody) return;

    let dragging = null;

    tbody.querySelectorAll('tr').forEach(row => {
        row.setAttribute('draggable', true);
        row.addEventListener('dragstart', () => {
            dragging = row;
            row.classList.add('sortable-ghost');
        });
        row.addEventListener('dragend', () => {
            row.classList.remove('sortable-ghost');
            dragging = null;
        });
        row.addEventListener('dragover', e => {
            e.preventDefault();
            if (dragging && dragging !== row) {
                const rect = row.getBoundingClientRect();
                const mid  = rect.top + rect.height / 2;
                if (e.clientY < mid) {
                    tbody.insertBefore(dragging, row);
                } else {
                    tbody.insertBefore(dragging, row.nextSibling);
                }
            }
        });
    });
}

// ── Modal helpers ─────────────────────────────────────────────
function openModal(id) {
    const m = document.getElementById(id);
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}
function closeModal(id) {
    const m = document.getElementById(id);
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}

// ── DOMContentLoaded init ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initActionPlanIndex();
    initFieldBuilder();
    initInlineStatusEdit();

    // Attach modal close on backdrop click
    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', e => {
            if (e.target === backdrop) {
                backdrop.classList.add('hidden');
                backdrop.classList.remove('flex');
            }
        });
    });

    // Confirm delete buttons
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', e => {
            if (!confirm(btn.dataset.confirm)) e.preventDefault();
        });
    });
});
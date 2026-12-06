const sidebar = document.getElementById("admin-sidebar");
const sidebarToggle = document.querySelector("[data-sidebar-toggle]");
const workspace = document.querySelector(".admin-workspace");
const mobile = window.matchMedia("(max-width: 768px)");
const account = document.querySelector(".admin-account");
const notificationToggle = document.querySelector('[data-admin-notification-toggle]');
const notificationPanel = document.querySelector('[data-admin-notification-panel]');
function closeAdminNotifications(restoreFocus = false) {
    if (!notificationToggle || !notificationPanel) return;
    notificationPanel.hidden = true;
    notificationToggle.setAttribute('aria-expanded', 'false');
    if (restoreFocus) notificationToggle.focus();
}
if (notificationToggle && notificationPanel) {
    notificationToggle.addEventListener('click', () => {
        const open = notificationPanel.hidden;
        notificationPanel.hidden = !open;
        notificationToggle.setAttribute('aria-expanded', String(open));
        if (open && account) account.open = false;
    });
    document.addEventListener('click', event => {
        if (!notificationPanel.hidden && !notificationPanel.contains(event.target) && !notificationToggle.contains(event.target)) closeAdminNotifications();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !notificationPanel.hidden) closeAdminNotifications(true);
    });
}
const queueMenus = [...document.querySelectorAll('.admin-queue-links')];
queueMenus.forEach(menu => menu.addEventListener('toggle', () => {
    if (menu.open) queueMenus.filter(other => other !== menu).forEach(other => { other.open = false; });
}));
document.addEventListener('click', event => queueMenus.forEach(menu => {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
}));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') queueMenus.filter(menu => menu.open).forEach(menu => {
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});
document.querySelectorAll('[data-nav-group]').forEach(group => {
    const toggle = group.querySelector('button');
    const submenu = group.querySelector('.admin-sidebar-submenu');
    if (!toggle || !submenu) return;
    const key = 'veltra_admin_nav:' + document.body.dataset.adminId + ':' + group.dataset.navGroup;
    const setOpen = open => {
        toggle.setAttribute('aria-expanded', String(open));
        submenu.hidden = !open;
    };
    let open = group.dataset.navActive === 'true';
    try { if (!open) open = sessionStorage.getItem(key) === 'true'; } catch {}
    setOpen(open);
    toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') !== 'true';
        setOpen(expanded);
        try { sessionStorage.setItem(key, String(expanded)); } catch {}
    });
});
if (sidebar) {
    const activeNavItem = sidebar.querySelector('[aria-current="page"]');
    if (activeNavItem) {
        activeNavItem.scrollIntoView({ block: 'nearest' });
    }
    sidebar.querySelectorAll('a[href]').forEach(link => link.addEventListener('click', () => {
        if (mobile.matches) setSidebar(false, false);
    }));
    sidebar.inert = mobile.matches;
}

function setSidebar(open, restoreFocus = true) {
    if (!sidebar || !sidebarToggle || !workspace) return;
    document.body.classList.toggle("admin-sidebar-open", open);
    sidebarToggle.setAttribute("aria-expanded", String(open));
    workspace.inert = open;
    sidebar.inert = mobile.matches && !open;
    if (open) {
        const navLabel = sidebar.querySelector('nav')?.getAttribute('aria-label') || 'Navigation';
        sidebar.setAttribute("role", "dialog");
        sidebar.setAttribute("aria-label", navLabel);
        sidebar.setAttribute("aria-modal", "true");
        (sidebar.querySelector('[data-sidebar-close]') || sidebar.querySelector('button'))?.focus();
    } else {
        sidebar.removeAttribute("role");
        sidebar.removeAttribute("aria-label");
        sidebar.removeAttribute("aria-modal");
        if (restoreFocus) sidebarToggle.focus();
    }
}

sidebarToggle?.addEventListener("click", () => {
    if (mobile.matches) setSidebar(true);
});
document.querySelectorAll("[data-sidebar-close]").forEach(control => {
    control.addEventListener("click", () => setSidebar(false));
});
mobile.addEventListener("change", () => setSidebar(false, false));

document.addEventListener("keydown", event => {
    if (sidebarToggle?.getAttribute("aria-expanded") === "true") {
        if (event.key === "Escape") setSidebar(false);
        if (event.key === "Tab") {
            const closedGroups = [...sidebar.querySelectorAll('details:not([open])')];
            const links = [...sidebar.querySelectorAll("button, a, summary, [tabindex]")].filter(n =>
                !n.disabled && n.tabIndex >= 0 && n.getClientRects().length && !n.closest('[hidden]') &&
                !closedGroups.some(group => group.contains(n) && group.querySelector(':scope > summary') !== n));
            const first = links[0];
            const last = links[links.length - 1];
            if (!first) return;
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    } else if (event.key === "Escape" && account?.open) {
        account.open = false;
        account.querySelector("summary").focus();
    }
});
document.addEventListener("click", event => {
    if (account.open && !account.contains(event.target)) account.open = false;
});

const dialog = document.querySelector(".admin-confirm");
// Keep keyboard focus inside modal controls, including at the browser's tab boundary.
document.querySelectorAll('dialog').forEach(modal => {
    modal.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const controls = [...modal.querySelectorAll('button, a[href], input, select, textarea, [tabindex]')]
            .filter(control => !control.disabled && control.tabIndex >= 0 && control.getClientRects().length);
        const first = controls[0], last = controls[controls.length - 1];
        if (!first) { event.preventDefault(); return; }
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault(); first.focus();
        }
    });
});
const confirmations = {
    inspection_issue: 'Pause this order for Admin inspection review?',
    delivery_issue: 'Record this delivery issue and pause the order for Admin review?',
    exception_continue: 'Authorize continuation? Staff must still pass inspection before production.',
    exception_retry: 'Approve a delivery retry? This does not mark the order delivered or paid.',
    exception_return: 'Arrange return to VELTRA? Receipt must be recorded before resolving a returned order.',
    return_received: 'Confirm that the returned shoes physically arrived? Stock and money will not change.',
    staff_account: "Apply this Staff access change? Active work must be reassigned before deactivation. Existing sessions will be invalidated.",
    reassign: "Reassign this order? The previous Staff member will lose access immediately.",
    delete_variant: "Remove this size from the selected color? Existing orders and their history will be preserved. Other sizes and their color photo stay available.",
    delete_color: "Remove this color and all of its sizes from the shop? Existing orders, reservations, and inventory history will be preserved.",
    delete_product: "Remove this product from the catalog and shop? Existing orders, reservations, and inventory history will be preserved.",
    cod_collect: "Record cash collected for this delivery? Confirm the amount and date before saving.",
    refund_record: "Record this completed external refund? This action does not transfer money or restock shoes.",
    payment_reconcile: "Record this exceptional external payment? Check that Stripe has not already confirmed it.",
    payment_verify: "Confirm that the money was actually received, or the refund was actually completed? This does not transfer funds.",
    payment_reject: "Reject this entry? A reason is required and the customer can resubmit.",
    cancel: "Cancel this order? Stock may be released; refunds remain a separate recorded action.",
    ready_stage: "Update this order's fulfillment stage?",
    quote_amend: "Withdraw this unaccepted quote? The customer must accept the replacement quote before payment.",
    reject: "Reject this customization request? A reason is required and its history will be retained.",
    quote: "Send this quote to the customer?",
    request_changes: "Send these revision instructions to the customer?",
    verify_payment: "Confirm that you received the payment for this request?",
    receive: "Confirm that the customer's shoes have arrived?",
    inspect: "Confirm that the shoes passed inspection?",
    produce: "Start production for this request?",
    quality_check: "Move this request to quality check?",
    shipped: "Mark this order as shipped?",
    ready_for_pickup: "Mark this order as ready for pickup?",
    complete: "Mark this order as completed?",
    qc_pass: "Confirm that the recorded checks passed quality control?",
    qc_fail: "Record this quality check as failed? Include findings so Admin can complete the rework.",
};
let pending = null;
let confirmed = false;

document.addEventListener("submit", event => {
    const button = event.submitter || event.target.querySelector('[data-admin-confirm]');
    const message = button?.hasAttribute("data-admin-confirm") ? confirmations[button.value] : null;
    if (!message || confirmed) return;
    event.preventDefault();
    pending = { form: event.target, button };
    const deleting = ['delete_product','delete_variant','delete_color'].includes(button.value);
    const destructive = deleting || ['cancel','reject','payment_reject','qc_fail'].includes(button.value)
        || (button.value === 'staff_account' && event.target.elements.account_action?.value === 'deactivate');
    const deleteHeading = button.value === 'delete_variant' ? 'Archive size?' : (button.value === 'delete_color' ? 'Archive color?' : 'Archive product?');
    dialog.querySelector('h2').textContent = deleting ? deleteHeading : button.textContent.trim();
    dialog.querySelector('[data-confirm-apply]').textContent = deleting ? 'Archive' : button.textContent.trim();
    dialog.querySelector("p").textContent = deleting ? 'Archive “' + button.dataset.productName + '”? ' + message : message;
    dialog.classList.toggle('admin-confirm--delete', destructive);
    dialog.showModal();
});
dialog.querySelector("[data-confirm-cancel]").addEventListener("click", () => dialog.close());
dialog.addEventListener("click", event => {
    if (event.target !== dialog) return;
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
});
dialog.querySelector("[data-confirm-apply]").addEventListener("click", () => {
    const { form, button } = pending;
    confirmed = true;
    dialog.close();
    form.requestSubmit(button);
    confirmed = false;
});
dialog.addEventListener("close", () => {
    pending?.button.focus();
    pending = null;
});
document.querySelectorAll("[data-admin-confirm]").forEach(button => { button.disabled = false; });

function quoteFeedback(form,message) {
    let notice=form.querySelector('[data-quote-feedback]');
    if(!notice){notice=document.createElement('p');notice.dataset.quoteFeedback='';notice.className='request-notice';notice.setAttribute('role','alert');notice.tabIndex=-1;form.prepend(notice);}
    notice.textContent=message;
    return notice;
}

// Keep quote failures on the form and send the action explicitly, including Enter submissions.
document.addEventListener('submit',async event=>{
    const form=event.target;
    if(event.defaultPrevented||!form.matches('[data-quote-form]'))return;
    event.preventDefault();
    if(form.getAttribute('aria-busy')==='true')return;
    const button=form.querySelector('button[value="quote"]');
    const label=button.textContent;const body=new FormData(form);body.set('action','quote');
    form.setAttribute('aria-busy','true');button.disabled=true;button.setAttribute('aria-disabled','true');button.textContent='Sending quote…';
    form.querySelector('[data-quote-feedback]')?.remove();
    try{
        const response=await fetch(form.getAttribute('action'),{method:'POST',body,credentials:'same-origin',headers:{Accept:'application/json'},signal:AbortSignal.timeout(20000)});
        const data=await response.json();
        if(!response.ok||!data.success){quoteFeedback(form,'Quote not sent. '+(data.message||'Check the details and try again.')).focus();return;}
        if(!data.redirect)throw Error('Missing confirmation');
        location.assign(data.redirect);
    }catch(error){
        quoteFeedback(form,'We couldn’t confirm that the quote was sent. Your details are still here. Refresh this order to check its status before retrying.').focus();
    }finally{
        form.removeAttribute('aria-busy');button.disabled=false;button.removeAttribute('aria-disabled');button.textContent=label;
    }
});

// Preserve list position when opening a record and returning to its filtered queue.
const scrollKey = 'veltra_admin_scroll:' + document.body.dataset.adminId + ':' + location.pathname + location.search;
document.querySelectorAll('.admin-queue a, .admin-product-list a').forEach(link => {
    link.addEventListener('click', () => { try { sessionStorage.setItem(scrollKey, String(scrollY)); } catch {} });
});
try {
    const saved = sessionStorage.getItem(scrollKey);
    if (saved !== null) {
        requestAnimationFrame(() => window.scrollTo(0, Number(saved) || 0));
        sessionStorage.removeItem(scrollKey);
    }
} catch {}

// Keep wide tables navigable by keyboard without widening the page.
document.querySelectorAll('.ops-table-wrap').forEach(wrapper => {
    wrapper.tabIndex = 0;
    wrapper.setAttribute('role', 'region');
    wrapper.setAttribute('aria-label', wrapper.querySelector('caption')?.textContent.trim() || 'Records. Scroll horizontally for more columns.');
});

// Native validation remains authoritative; add persistent feedback next to the field.
document.querySelectorAll('form[method="post"]').forEach(form => {
    const required = [...form.querySelectorAll('[required]:not([type="hidden"])')];
    required.forEach(field => {
        const label = field.id && [...form.querySelectorAll('label[for]')].find(label => label.htmlFor === field.id);
        if (label && !/optional|required/i.test(label.textContent)) {
            const labelHost = label.contains(field) ? label.querySelector('span') : label;
            const accessibleText = (labelHost || label).textContent.trim();
            // Keep the field's established accessible name stable as a visual hint is added.
            if (!field.hasAttribute('aria-label') && !field.hasAttribute('aria-labelledby')) field.setAttribute('aria-label', accessibleText);
            const mark = document.createElement('span');
            mark.className = 'admin-required-mark';
            mark.setAttribute('aria-hidden', 'true');
            mark.textContent = '(required)';
            if (labelHost) labelHost.append(mark);
            else label.insertBefore(mark, field);
        }
    });
    form.addEventListener('invalid', event => {
        if(form.matches('[data-quote-form]'))quoteFeedback(form,'Complete the highlighted fields before sending the quote.');
        const field = event.target;
        field.closest('details')?.setAttribute('open', '');
        field.setAttribute('aria-invalid', 'true');
        if (!field.id) return;
        const errorId = field.id + '-error';
        let error = document.getElementById(errorId);
        if (!error) {
            error = document.createElement('span'); error.id = errorId; error.className = 'admin-field-error';
            const anchor = field.closest('.admin-password-control, .profile-password-control, .tpl-price-input') || field;
            anchor.insertAdjacentElement('afterend', error);
        }
        error.textContent = field.validationMessage;
        const descriptions = new Set((field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
        descriptions.add(errorId); field.setAttribute('aria-describedby', [...descriptions].join(' '));
    }, true);
    form.addEventListener('input', event => {
        const field = event.target;
        if (field.validity?.valid) {
            field.removeAttribute('aria-invalid');
            const error = field.id && document.getElementById(field.id + '-error');
            if (error) error.textContent = '';
        }
    });
});
document.addEventListener('submit', event => {
    // Refund forms own their submit state in refunds.js; sharing aria-busy cancels their first POST.
    if (event.defaultPrevented || event.target.method.toLowerCase() !== 'post' || event.target.matches('[data-notification-action-form], .refund-form')) return;
    const form = event.target;
    if (form.getAttribute('aria-busy') === 'true') { event.preventDefault(); return; }
    form.setAttribute('aria-busy', 'true');
    // Keep name/value submitters enabled so PHP receives the intended action.
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach(button => button.setAttribute('aria-disabled', 'true'));
    if (event.submitter) {
        const labelNode = event.submitter.querySelector('.admin-sidebar-logout__label');
        const submittingText = event.submitter.dataset.submittingLabel || 'Saving…';
        if (labelNode) labelNode.textContent = submittingText;
        else event.submitter.textContent = submittingText;
    }
});
window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });

// Inspect proof and reference images without leaving an order.
const imageDialog = document.querySelector('.admin-image-dialog');
if (imageDialog) {
    let imageTrigger;
    document.querySelectorAll('.request-review-images a:has(img), a:has(img[src*="operation_image.php"]), a[href*="controllers/operation_image.php"]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            imageTrigger = link;
            const img = imageDialog.querySelector('img');
            img.src = link.href; img.alt = link.querySelector('img')?.alt || link.textContent.trim() || 'Order attachment';
            imageDialog.querySelector('h2').textContent = img.alt;
            imageDialog.showModal();
        });
    });
    imageDialog.querySelector('button').addEventListener('click', () => imageDialog.close());
    imageDialog.addEventListener('close', () => { imageDialog.querySelector('img').removeAttribute('src'); imageTrigger?.focus(); });
}

// Search small, fully loaded catalogs and logs; server queues retain their own filters.
document.querySelectorAll('[data-admin-local-search]').forEach(input => {
    const scope = document.getElementById(input.dataset.adminLocalSearch);
    if (!scope) return;
    const rows = [...scope.querySelectorAll('[data-search-row]')];
    const output = document.getElementById(input.getAttribute('aria-describedby'));
    const empty = document.getElementById(input.dataset.empty);
    const catGroup = scope.closest('section')?.querySelector('[data-audit-filters]');
    const catButtons = catGroup ? [...catGroup.querySelectorAll('[data-audit-cat]')] : [];
    let activeCat = 'all';
    const update = () => {
        const term = input.value.trim().toLocaleLowerCase();
        let count = 0;
        rows.forEach(row => {
            const catMatch = activeCat === 'all' || row.dataset.auditCategory === activeCat;
            const termMatch = term === '' || row.textContent.toLocaleLowerCase().includes(term);
            row.hidden = !(catMatch && termMatch);
            if (!row.hidden) count++;
        });
        if (output) output.textContent = count + ' of ' + rows.length + ' records';
        if (empty) empty.hidden = count > 0;
    };
    catButtons.forEach(button => button.addEventListener('click', () => {
        activeCat = button.dataset.auditCat || 'all';
        catButtons.forEach(btn => {
            const on = btn === button;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', String(on));
        });
        update();
    }));
    input.addEventListener('input', update);
    document.querySelectorAll('[data-search-reset]').forEach(button => {
        if (button.dataset.searchReset === input.id) button.addEventListener('click', () => {
            input.value = '';
            if (catButtons.length) {
                activeCat = 'all';
                catButtons.forEach(btn => {
                    const on = btn.dataset.auditCat === 'all';
                    btn.classList.toggle('is-active', on);
                    btn.setAttribute('aria-pressed', String(on));
                });
            }
            update();
            input.focus();
        });
    });
    update();
});

// Live swatch preview, active counts, quick jump, color filtering, and unsaved state in Templates & Options.
document.querySelectorAll('[data-tpl-color-select]').forEach(select => {
    const swatch = document.querySelector('[data-part-swatch="' + select.id + '"]');
    if (!swatch) return;
    const sync = () => {
        const hex = select.selectedOptions[0]?.dataset.hex;
        if (hex) swatch.style.background = hex;
    };
    select.addEventListener('change', sync);
});
document.querySelectorAll('[data-tpl-count-group]').forEach(group => {
    const badge = group.querySelector('[data-tpl-count]');
    const boxes = [...group.querySelectorAll('input[type="checkbox"]')];
    if (!badge || !boxes.length) return;
    const sync = () => {
        const active = boxes.filter(b => b.checked).length;
        badge.textContent = active + ' / ' + boxes.length + ' active';
    };
    group.addEventListener('change', event => { if (event.target.type === 'checkbox') sync(); });
    group.querySelectorAll('[data-tpl-bulk]').forEach(btn => btn.addEventListener('click', () => {
        const checkAll = btn.dataset.tplBulk === 'all';
        boxes.forEach(box => {
            const tile = box.closest('.tpl-color-tile');
            if (tile && tile.hidden) return;
            box.checked = checkAll;
        });
        sync();
        group.dispatchEvent(new Event('change', { bubbles: true }));
    }));
});
document.querySelectorAll('[data-tpl-color-filter]').forEach(input => {
    const body = input.closest('.tpl-accordion-body');
    const tiles = body ? [...body.querySelectorAll('.tpl-color-tile')] : [];
    if (!tiles.length) return;
    input.addEventListener('input', () => {
        const term = input.value.trim().toLocaleLowerCase();
        tiles.forEach(tile => {
            tile.hidden = term !== '' && !(tile.dataset.colorName || '').includes(term);
        });
    });
});
document.querySelectorAll('[data-tpl-jump]').forEach(link => {
    link.addEventListener('click', event => {
        const target = document.getElementById(link.dataset.tplJump);
        if (!target) return;
        event.preventDefault();
        if (target.tagName === 'DETAILS') target.open = true;
        target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
    });
});
const tplExpandBtn = document.querySelector('[data-tpl-expand-all]');
if (tplExpandBtn) {
    const accordions = [...document.querySelectorAll('.tpl-accordions > details')];
    tplExpandBtn.addEventListener('click', () => {
        const allOpen = accordions.every(d => d.open);
        accordions.forEach(d => { d.open = !allOpen; });
        tplExpandBtn.textContent = allOpen ? 'Expand all' : 'Collapse all';
        tplExpandBtn.setAttribute('aria-pressed', String(!allOpen));
    });
}
document.querySelectorAll('[data-tpl-dirty-form]').forEach(form => {
    const dirtyBadge = form.querySelector('[data-tpl-dirty-badge]');
    const availToggle = form.querySelector('[data-tpl-avail-toggle]');
    const availBadge = document.querySelector('[data-tpl-avail-badge]');
    const markDirty = () => { if (dirtyBadge) dirtyBadge.hidden = false; };
    form.addEventListener('input', markDirty);
    form.addEventListener('change', () => {
        markDirty();
        if (availToggle && availBadge) {
            const on = availToggle.checked;
            availBadge.textContent = on ? 'Accepting orders' : 'Paused';
            availBadge.classList.toggle('is-available', on);
            availBadge.classList.toggle('is-paused', !on);
        }
    });
});

// Accessible eye-icon password toggles for Admin forms outside Profile.
document.querySelectorAll('.admin-content input[type="password"]').forEach((input, index) => {
    if (input.closest('.profile-page, .admin-password-control, .profile-password-control')) return;
    if (!input.id) input.id = 'admin-password-' + index;
    const wrapper = document.createElement('span');
    wrapper.className = 'admin-password-control';
    input.replaceWith(wrapper);
    const toggle = document.createElement('button');
    toggle.type = 'button';
    const eye = document.createElement('i');
    eye.className = 'system-icon fa-solid fa-eye';
    eye.setAttribute('aria-hidden', 'true');
    toggle.append(eye);
    const nameLabel = (input.getAttribute('aria-label') || input.name || 'password').replaceAll('_', ' ');
    toggle.title = 'Show password';
    toggle.setAttribute('aria-controls', input.id);
    toggle.setAttribute('aria-label', 'Show ' + nameLabel);
    toggle.setAttribute('aria-pressed', 'false');
    toggle.addEventListener('click', event => {
        event.preventDefault();
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        eye.className = 'system-icon fa-solid ' + (reveal ? 'fa-eye-slash' : 'fa-eye');
        toggle.title = reveal ? 'Hide password' : 'Show password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute('aria-label', (reveal ? 'Hide ' : 'Show ') + nameLabel);
    });
    wrapper.append(input, toggle);
});

// Dashboard interactive recent-orders filter pills (instant, no reload).
document.querySelectorAll('[data-dash-recent]').forEach(section => {
    const buttons = [...section.querySelectorAll('[data-recent-filter]')];
    const rows = [...section.querySelectorAll('tbody tr[data-order-type]')];
    const emptyNote = section.querySelector('.dash-filter-empty');
    if (!buttons.length || !rows.length) return;
    buttons.forEach(button => button.addEventListener('click', () => {
        const target = button.dataset.recentFilter;
        buttons.forEach(btn => {
            const active = btn === button;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
        });
        let visible = 0;
        rows.forEach(row => {
            const show = target === 'all' || row.dataset.orderType === target;
            row.hidden = !show;
            if (show) visible++;
        });
        if (emptyNote) emptyNote.hidden = visible > 0;
    }));
});

// Accessible full-row navigation for dashboard attention, recent orders, and task rows.
document.querySelectorAll('[data-row-href]').forEach(row => {
    row.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.target.closest('a, button, input, select, textarea, summary, label')) return;
        if (window.getSelection && String(window.getSelection()).trim() !== '') return;
        const href = row.dataset.rowHref;
        if (!href) return;
        if (event.metaKey || event.ctrlKey) window.open(href, '_blank', 'noopener');
        else window.location.href = href;
    });
});

// Auto-submit Orders search on debounced typing or Enter (no Apply button needed).
document.querySelectorAll('form[data-auto-search]').forEach(form => {
    const input = form.querySelector('input[type="search"]');
    const clearBtn = form.querySelector('[data-search-clear]');
    if (!input) return;
    let timer = null;
    let lastSubmitted = input.value.trim();
    const focusKey = 'veltra_search_focus:' + (input.id || location.pathname);

    try {
        if (sessionStorage.getItem(focusKey) === '1') {
            sessionStorage.removeItem(focusKey);
            input.focus();
            const len = input.value.length;
            input.setSelectionRange(len, len);
        }
    } catch {}

    const syncClear = () => {
        if (clearBtn) clearBtn.hidden = input.value === '';
    };
    const submitNow = (restoreFocus) => {
        const current = input.value.trim();
        if (current === lastSubmitted) return;
        lastSubmitted = current;
        if (restoreFocus) {
            try { sessionStorage.setItem(focusKey, '1'); } catch {}
        }
        form.setAttribute('aria-busy', 'true');
        form.submit();
    };

    syncClear();
    input.addEventListener('input', () => {
        syncClear();
        clearTimeout(timer);
        timer = setTimeout(() => submitNow(true), 350);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            clearTimeout(timer);
            lastSubmitted = null;
            form.setAttribute('aria-busy', 'true');
        }
    });
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            clearTimeout(timer);
            input.value = '';
            syncClear();
            lastSubmitted = null;
            submitNow(true);
        });
    }
});





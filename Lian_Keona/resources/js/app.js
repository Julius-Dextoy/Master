import { Modal, Toast } from 'bootstrap';
import 'admin-lte';

const MAX_FILE_SIZE = 5 * 1024 * 1024;
const FILE_TYPES = ['image/jpeg', 'image/png', 'application/pdf'];

const money = (amount) => `₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

function notify(message) {
    const toast = document.getElementById('lk-toast');
    toast.querySelector('.toast-body').textContent = message;
    Toast.getOrCreateInstance(toast).show();
}

function closeModal(element) {
    const modal = element.closest('.modal');

    if (modal) {
        Modal.getOrCreateInstance(modal).hide();
    }
}

function notifyPreview(element) {
    closeModal(element);
    notify('Preview only: this action is not connected to the database yet, so nothing was saved.');
}

document.addEventListener('submit', (event) => {
    if (event.target.matches('[data-preview]')) {
        event.preventDefault();
        notifyPreview(event.target);
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-preview]');

    if (button) {
        notifyPreview(button);
    }
});

/* Password fields: the eye button shows or hides what was typed. */
function showPassword(toggle, isShown) {
    toggle.parentElement.querySelector('input').type = isShown ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(isShown));
}

const hidePasswords = (area) => area.querySelectorAll('[data-password-toggle]').forEach((toggle) => showPassword(toggle, false));

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (toggle) {
        showPassword(toggle, toggle.getAttribute('aria-pressed') !== 'true');
    }
});
/* Hidden again before sending, so that the browser does not remember it as ordinary text. */
document.addEventListener('submit', (event) => hidePasswords(event.target));
document.addEventListener('hidden.bs.modal', (event) => hidePasswords(event.target));

/* A trigger's data-values JSON fills the matching [data-value] elements of the modal it opens. */
document.addEventListener('show.bs.modal', (event) => {
    const trigger = event.relatedTarget;

    if (!trigger) {
        return;
    }

    const modal = event.target;
    const values = JSON.parse(trigger.dataset.values ?? '{}');

    const form = modal.querySelector('form');

    if (form) {
        const action = trigger.dataset.action ?? values[trigger.dataset.actionKey] ?? form.dataset.defaultAction;
        form.toggleAttribute('data-preview', !action);
        form.action = action;
        form.elements._method.value = trigger.dataset.method ?? form.dataset.defaultMethod;
    }

    if (trigger.dataset.mode) {
        const isView = trigger.dataset.mode === 'View';
        modal.querySelector('.modal-title').textContent = `${trigger.dataset.mode} ${modal.dataset.noun}`;
        modal.querySelector('[type="submit"]').hidden = isView;
        modal.querySelector('form').reset();
        modal.querySelectorAll('[name]').forEach((field) => {
            field.disabled = isView || (trigger.dataset.mode === 'Edit' && 'createOnly' in field.dataset);
        });
    }

    modal.querySelectorAll('[data-value]').forEach((element) => {
        const value = values[element.dataset.value];

        if (value === undefined) {
            return;
        }

        if ('value' in element) {
            element.value = value;
        } else {
            element.textContent = value;
        }

        if (element.dataset.value === 'status') {
            element.classList.remove('lk-green', 'lk-orange', 'lk-red');
            element.classList.add({ Pending: 'lk-orange', Rejected: 'lk-red' }[value] ?? 'lk-green');
        }
    });

    modal.querySelectorAll('[data-checked-by]').forEach((field) => {
        const checked = values[field.dataset.checkedBy];

        if (checked) {
            field.checked = checked.includes(field.value);
        }
    });

    modal.querySelectorAll('[data-show-when]').forEach((element) => {
        element.hidden = !element.dataset.showWhen.split(',').includes(values.status);
    });
    modal.querySelectorAll('[data-forward]').forEach((element) => {
        element.dataset.values = trigger.dataset.values;
    });
    modal.querySelectorAll('[data-link]').forEach((element) => {
        const url = values[element.dataset.link];
        element.hidden = !url;
        element.href = url ?? '#';
    });
    modal.querySelectorAll('[data-source]').forEach((element) => {
        const url = values[element.dataset.source];
        element.hidden = !url;

        if (url) {
            element.src = url;
        } else {
            element.removeAttribute('src');
        }
    });
});

/* Tables: search text and one dropdown filter are combined. */
function applyFilters(area) {
    const search = (area.querySelector('[data-search]')?.value ?? '').trim().toLowerCase();
    const filter = (area.dataset.filter ?? '').toLowerCase();
    let visible = 0;

    area.querySelectorAll('tbody tr').forEach((row) => {
        const text = row.textContent.toLowerCase();
        row.hidden = !(text.includes(search) && text.includes(filter));
        visible += row.hidden ? 0 : 1;
    });

    const empty = area.querySelector('[data-empty]');

    if (empty) {
        empty.hidden = visible > 0;
    }
}

document.querySelectorAll('[data-filter-area]').forEach((area) => {
    area.querySelector('[data-search]')?.addEventListener('input', () => applyFilters(area));
    area.querySelectorAll('[data-filter-value]').forEach((option) => {
        option.addEventListener('click', () => {
            area.dataset.filter = option.dataset.filterValue;
            option.parentElement.closest('[data-filter-group]')?.querySelectorAll('[data-filter-value]').forEach((other) => {
                other.classList.toggle('active', other === option);
                other.classList.toggle('lk-btn-outline', other.classList.contains('lk-btn') && other !== option);
            });
            applyFilters(area);
        });
    });
    area.querySelector('.lk-search:not([data-server])')?.addEventListener('submit', (event) => {
        event.preventDefault();
        applyFilters(area);
    });
});

/* Loan pickers: the loan list follows the chosen borrower. */
document.querySelectorAll('[data-loan-picker]').forEach((picker) => {
    const borrower = picker.querySelector('[data-picker-borrower]');
    const loan = picker.querySelector('[data-picker-loan]');
    const options = [...loan.options];
    const showLoans = () => {
        const previous = loan.value;
        const shown = options.filter((option) => !option.value || option.dataset.borrower === borrower.value);
        loan.replaceChildren(...shown);
        loan.value = shown.some((option) => option.value === previous) ? previous : '';

        if (shown.length === 2) {
            loan.value = shown[1].value;
        }
    };

    borrower.addEventListener('change', showLoans);
    showLoans();
});

/* Notification panel */
const panel = document.getElementById('lk-notifications');

if (panel) {
    const bell = document.querySelector('[aria-controls="lk-notifications"]');
    const toggle = (open) => {
        panel.hidden = !open;
        bell.setAttribute('aria-expanded', String(open));
    };

    bell.addEventListener('click', () => toggle(true));
    panel.querySelector('.lk-notifications-shade').addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            toggle(false);
            bell.focus();
        }
    });
    panel.querySelector('[data-mark-read]').addEventListener('click', async (event) => {
        const response = await fetch(event.currentTarget.dataset.markRead, {
            method: 'PUT',
            headers: { 'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value, Accept: 'application/json' },
        }).catch(() => null);

        if (!response?.ok) {
            notify('The notifications could not be updated. Please try again.');
            return;
        }

        panel.querySelectorAll('.unread').forEach((item) => item.classList.remove('unread'));
        document.querySelector('.lk-bell-count')?.remove();
    });
}

/* Document upload (FR-016: images or PDF, up to 5 MB) */
const dropzone = document.querySelector('.lk-dropzone');

if (dropzone) {
    const input = dropzone.querySelector('input');
    const card = document.querySelector('.lk-file');
    const error = document.querySelector('[data-file-error]');
    const showFile = () => {
        const file = input.files[0];
        const isValid = file && FILE_TYPES.includes(file.type) && file.size <= MAX_FILE_SIZE;
        card.hidden = !isValid;
        error.textContent = file && !isValid ? 'Choose a JPG, PNG, or PDF file of up to 5 MB.' : '';

        if (isValid) {
            card.querySelector('strong').textContent = file.name;
            card.querySelector('small').textContent = `${Math.max(file.size / 1024 / 1024, 0.1).toFixed(1)} MB`;
        } else {
            input.value = '';
        }
    };

    dropzone.querySelector('button').addEventListener('click', () => input.click());
    input.addEventListener('change', showFile);
    ['dragover', 'dragleave', 'drop'].forEach((name) => {
        dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            dropzone.classList.toggle('over', name === 'dragover');
        });
    });
    dropzone.addEventListener('drop', (event) => {
        input.files = event.dataTransfer.files;
        showFile();
    });
    dropzone.closest('form').addEventListener('submit', (event) => {
        if (!input.files.length) {
            event.preventDefault();
            event.stopImmediatePropagation();
            error.textContent = 'Choose a file to upload.';
        }
    });
}

/* Document preview */
const sheet = document.querySelector('.lk-doc-sheet');

if (sheet) {
    let zoom = 1;
    let angle = 0;
    const draw = () => {
        sheet.style.transform = `scale(${zoom}) rotate(${angle}deg)`;
    };

    document.querySelectorAll('[data-zoom]').forEach((button) => {
        button.addEventListener('click', () => {
            zoom = Math.min(2, Math.max(0.5, zoom + Number(button.dataset.zoom)));
            draw();
        });
    });
    document.querySelector('[data-rotate]').addEventListener('click', () => {
        angle += 90;
        draw();
    });
}

/* Counter payment: choose the borrower and loan, then preview what saving will change */
const payment = document.getElementById('payment-form');

if (payment) {
    const loans = JSON.parse(payment.dataset.loans);
    const amount = payment.querySelector('[name="amount"]');
    const borrowerSearch = payment.querySelector('[data-borrower-search]');
    const borrowerSelect = payment.querySelector('[data-borrower]');
    const loanSelect = payment.querySelector('[data-loan]');
    const showDate = (date) => (date ? date.replace(/(\d+)-(\d+)-(\d+)/, '$2/$3/$1') : '—');
    const show = (name, text) => payment.querySelectorAll(`[data-pay="${name}"]`).forEach((element) => {
        element.textContent = text;
    });
    /* Keeps the current choice. Otherwise nothing is chosen unless there is a single option to pick. */
    const setOptions = (select, options, pickSingle) => {
        const previous = select.value;
        select.replaceChildren(new Option('Select…', ''), ...options.map(([value, label]) => new Option(label, value)));

        if (options.some(([value]) => String(value) === previous)) {
            select.value = previous;
        } else if (pickSingle && options.length === 1) {
            select.value = options[0][0];
        }
    };

    const showSummary = () => {
        const loan = loans.find((item) => String(item.id) === loanSelect.value);

        if (!loan) {
            amount.setCustomValidity('');
            ['status', 'balance', 'fee', 'due', 'paid', 'after', 'weeks', 'nextDue', 'statusAfter'].forEach((name) => show(name, '—'));
            return;
        }

        const balance = Math.round(loan.balance * 100);
        const paid = Math.round((Number(amount.value) || 0) * 100);
        const isValid = paid > 0 && paid <= balance;
        const unpaid = loan.unpaid.map((week) => ({ ...week, remaining: Math.round(week.remaining * 100) }));
        const changes = [];
        let left = isValid ? paid : 0;

        while (left > 0 && unpaid.length) {
            const week = unpaid[0];
            const applied = Math.min(left, week.remaining);
            left -= applied;
            week.remaining -= applied;
            changes.push(`Week ${week.week} → ${week.remaining === 0 ? 'Paid' : 'Partly paid'}`);

            if (week.remaining === 0) {
                unpaid.shift();
            }
        }

        const nextDue = unpaid[0]?.due;
        const { today, overdueBefore } = payment.dataset;
        let statusAfter = 'Active';

        if (!nextDue) {
            statusAfter = 'Fully Paid';
        } else if (nextDue <= today) {
            statusAfter = nextDue < overdueBefore ? 'Overdue' : 'Due';
        }

        amount.setCustomValidity(isValid ? '' : `Enter an amount from ₱0.01 to ${money(balance / 100)}.`);
        show('status', loan.status);
        show('balance', money(loan.balance));
        show('fee', money(loan.weeklyFee));
        show('due', showDate(loan.unpaid[0]?.due));
        show('paid', `– ${money(paid / 100)}`);
        show('after', money(Math.max(balance - paid, 0) / 100));
        show('weeks', changes.length > 2 ? `${changes[0]} … ${changes.at(-1)}` : changes.join(', ') || '—');
        show('nextDue', showDate(nextDue));
        show('statusAfter', statusAfter);
    };
    const showLoans = () => {
        setOptions(loanSelect, loans.filter((loan) => String(loan.borrowerId) === borrowerSelect.value)
            .map((loan) => [loan.id, `${loan.number} – ${money(loan.amount)} (Weekly)`]), true);
        showSummary();
    };
    const showBorrowers = () => {
        const words = borrowerSearch.value.toLowerCase().split(/\s+/);
        const borrowers = new Map(loans.map((loan) => [loan.borrowerId, `${loan.borrower} (${loan.borrowerId})`]));
        setOptions(borrowerSelect, [...borrowers].filter(([, label]) => words.every((word) => label.toLowerCase().includes(word))), borrowerSearch.value.trim() !== '');
        showLoans();
    };

    borrowerSearch.addEventListener('input', showBorrowers);
    borrowerSearch.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });
    borrowerSelect.addEventListener('change', showLoans);
    loanSelect.addEventListener('change', showSummary);
    amount.addEventListener('input', showSummary);
    payment.addEventListener('reset', () => setTimeout(showBorrowers));
    showBorrowers();

    const rejectedLoan = loans.find((loan) => String(loan.id) === payment.dataset.oldLoan);

    if (rejectedLoan) {
        borrowerSelect.value = rejectedLoan.borrowerId;
        showLoans();
        loanSelect.value = rejectedLoan.id;
        showSummary();
    }
}

/* Report type selection: only the filters that the report uses can be set. */
const reportForm = document.getElementById('report-form');

if (reportForm) {
    const types = [...document.querySelectorAll('.lk-report-type')];
    const select = (type) => {
        const filters = type.dataset.filters.split(',');
        types.forEach((other) => {
            other.classList.toggle('active', other === type);
            other.setAttribute('aria-pressed', String(other === type));
        });
        reportForm.elements.type.value = type.dataset.report;
        reportForm.querySelectorAll('[data-report-filter]').forEach((field) => {
            field.disabled = !filters.includes(field.name);
        });
    };

    types.forEach((type) => type.addEventListener('click', () => select(type)));
    select(types.find((type) => type.dataset.report === reportForm.elements.type.value) ?? types[0]);
}

document.querySelectorAll('.modal[data-open]').forEach((modal) => Modal.getOrCreateInstance(modal).show());

document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
document.querySelectorAll('[data-reload]').forEach((button) => button.addEventListener('click', () => window.location.reload()));

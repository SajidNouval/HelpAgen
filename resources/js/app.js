import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

const initializeGlobalFeedback = () => {
    document.querySelectorAll('.app-toast').forEach((toast) => {
        window.setTimeout(() => {
            toast.classList.add('opacity-0', '-translate-y-2');
            window.setTimeout(() => toast.remove(), 300);
        }, 4000);
    });

    const confirmation = document.querySelector('[data-global-confirmation]');
    if (!confirmation) return;

    const noButton = confirmation.querySelector('[data-confirm-no]');
    const yesButton = confirmation.querySelector('[data-confirm-yes]');
    let pendingForm = null;
    let pendingSubmitter = null;

    const closeConfirmation = () => {
        confirmation.classList.add('hidden');
        confirmation.classList.remove('flex');
        pendingForm = null;
        pendingSubmitter = null;
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') return;
        if (form.dataset.confirmSkip === 'true') return;
        if (form.dataset.confirmApproved === 'true') {
            delete form.dataset.confirmApproved;
            return;
        }

        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        confirmation.classList.remove('hidden');
        confirmation.classList.add('flex');
        noButton.focus();
    }, true);

    noButton.addEventListener('click', closeConfirmation);
    yesButton.addEventListener('click', () => {
        if (!pendingForm || !pendingForm.reportValidity()) {
            closeConfirmation();
            return;
        }

        const form = pendingForm;
        const submitter = pendingSubmitter;
        closeConfirmation();
        form.dataset.confirmApproved = 'true';

        if (submitter && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !confirmation.classList.contains('hidden')) closeConfirmation();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeGlobalFeedback, { once: true });
} else {
    initializeGlobalFeedback();
}

Alpine.data('holidayCalendar', (savedHolidays) => ({
    holidays: savedHolidays || {},
    selectedDate: null,
    async init() {
        const year = Number(this.$el.dataset.year);
        const cacheKey = `helpagen.public-holidays.${year}`;
        const maxAge = 7 * 24 * 60 * 60 * 1000;

        try {
            const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
            if (cached && Date.now() - cached.savedAt < maxAge && Array.isArray(cached.items)) {
                this.mergeHolidays(cached.items);
                return;
            }
        } catch {
            // Ignore unavailable or malformed browser storage and try the API.
        }

        const sources = [
            `https://api-harilibur.vercel.app/api?year=${year}`,
            `https://date.nager.at/api/v3/PublicHolidays/${year}/ID`,
        ];

        for (const url of sources) {
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) continue;
                const payload = await response.json();
                const items = this.normalize(payload);
                if (!items.length) continue;

                this.mergeHolidays(items);
                try {
                    localStorage.setItem(cacheKey, JSON.stringify({ savedAt: Date.now(), items }));
                } catch {
                    // The calendar remains usable when storage is full or disabled.
                }
                return;
            } catch {
                // Try the next source; saved database holidays remain visible.
            }
        }
    },
    normalize(payload) {
        if (!Array.isArray(payload)) return [];
        return payload.flatMap((row) => {
            const date = row.holiday_date || row.date;
            const name = row.holiday_name || row.localName || row.name || row.summary;
            // The primary source also marks collective leave as non-national;
            // show those entries in the calendar too.
            return /^\d{4}-\d{2}-\d{2}$/.test(date || '') && name
                ? [{ date, name }]
                : [];
        });
    },
    mergeHolidays(items) {
        for (const item of items) {
            if (!this.holidays[item.date]) this.holidays[item.date] = item.name;
        }
    },
    holidayName(date) {
        return this.holidays[date] || '';
    },
    selectDate(date) {
        this.selectedDate = this.selectedDate === date ? null : date;
    },
}));

Alpine.start();

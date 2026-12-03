const formatThousand = (value) => {
    const digits = String(value ?? '').replace(/\D+/g, '');
    if (!digits) return '';
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
};

const parseThousand = (value) => {
    const digits = String(value ?? '').replace(/\D+/g, '');
    return digits ? Number(digits) : 0;
};

window.formatThousand = formatThousand;
window.parseThousand = parseThousand;

const applyThousandFormatting = (input) => {
    const raw = input.value;
    if (!raw) return;

    const selStart = input.selectionStart ?? raw.length;
    const digitsBeforeCursor = raw.slice(0, selStart).replace(/\D+/g, '').length;
    const formatted = formatThousand(raw);

    if (formatted === raw) return;
    input.value = formatted;

    if (document.activeElement === input && typeof input.setSelectionRange === 'function') {
        let pos = 0;
        let seenDigits = 0;
        while (pos < formatted.length && seenDigits < digitsBeforeCursor) {
            if (/\d/.test(formatted[pos])) seenDigits++;
            pos++;
        }
        input.setSelectionRange(pos, pos);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-thousand-format]').forEach((input) => {
        if (input.value) {
            input.value = formatThousand(input.value);
        }
    });
});

document.addEventListener('input', (event) => {
    const input = event.target;
    if (input instanceof HTMLInputElement && input.hasAttribute('data-thousand-format')) {
        applyThousandFormatting(input);
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    form.querySelectorAll('input[data-thousand-format]').forEach((input) => {
        input.value = input.value.replace(/\D+/g, '');
    });
});


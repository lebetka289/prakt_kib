function onlyDigits(text) {
    return String(text || '').replace(/\D/g, '');
}

function formatPhone(raw) {
    const digits = onlyDigits(raw).replace(/^8/, '7');
    const trimmed = digits.slice(0, 11);

    if (!trimmed.length) {
        return '';
    }

    let out = '+7';
    if (trimmed.length > 1) {
        out += ` (${trimmed.slice(1, 4)}`;
    }
    if (trimmed.length >= 4) {
        out += ') ';
    }
    if (trimmed.length > 4) {
        out += trimmed.slice(4, 7);
    }
    if (trimmed.length > 7) {
        out += `-${trimmed.slice(7, 9)}`;
    }
    if (trimmed.length > 9) {
        out += `-${trimmed.slice(9, 11)}`;
    }
    return out;
}

function mountPhoneMasks() {
    const phoneFields = document.querySelectorAll('input[name="phone"], input[name="child_phone"]');
    phoneFields.forEach((input) => {
        input.setAttribute('inputmode', 'tel');
        input.setAttribute('maxlength', '18');
        input.setAttribute('pattern', '^\\+7\\s\\(\\d{3}\\)\\s\\d{3}-\\d{2}-\\d{2}$');
        input.setAttribute('title', 'Введите номер в формате +7 (999) 123-45-67');

        const sync = () => {
            input.value = formatPhone(input.value);
        };

        input.addEventListener('input', sync);
        input.addEventListener('blur', sync);
        if (input.value) {
            sync();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountPhoneMasks);
} else {
    mountPhoneMasks();
}

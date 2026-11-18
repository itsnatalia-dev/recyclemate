import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Terjemahkan pesan validasi bawaan browser (HTML5) ke bahasa Indonesia.
 */
const validationMessage = (field) => {
    const validity = field.validity;

    if (validity.valueMissing) {
        return 'Mohon isi kolom ini.';
    }

    if (validity.typeMismatch) {
        if (field.type === 'email') {
            return 'Masukkan alamat email yang valid.';
        }

        if (field.type === 'url') {
            return 'Masukkan URL yang valid.';
        }

        return 'Format isian tidak sesuai.';
    }

    if (validity.patternMismatch) {
        return 'Format isian tidak sesuai.';
    }

    if (validity.tooShort) {
        return `Minimal ${field.minLength} karakter.`;
    }

    if (validity.tooLong) {
        return `Maksimal ${field.maxLength} karakter.`;
    }

    if (validity.rangeUnderflow) {
        return `Nilai minimal ${field.min}.`;
    }

    if (validity.rangeOverflow) {
        return `Nilai maksimal ${field.max}.`;
    }

    if (validity.stepMismatch || validity.badInput) {
        return 'Isian tidak valid.';
    }

    return 'Isian tidak valid.';
};

const isFormField = (element) => element instanceof HTMLInputElement
    || element instanceof HTMLSelectElement
    || element instanceof HTMLTextAreaElement;

document.addEventListener('invalid', (event) => {
    if (!isFormField(event.target)) {
        return;
    }

    event.target.setCustomValidity(validationMessage(event.target));
}, true);

const clearCustomValidity = (event) => {
    if (isFormField(event.target)) {
        event.target.setCustomValidity('');
    }
};

document.addEventListener('input', clearCustomValidity, true);
document.addEventListener('change', clearCustomValidity, true);

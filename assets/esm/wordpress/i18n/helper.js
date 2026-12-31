// assets/src/helpers/i18n.js

export function t8(text) {
    if (
        window.ccspI18n &&
        typeof window.ccspI18n === 'object' &&
        window.ccspI18n[text]
    ) {
        return window.ccspI18n[text];
    }

    return text;
}
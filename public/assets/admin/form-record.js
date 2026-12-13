(function (root) {
    'use strict';

    /**
     * Values for the edit form: the record plus the Persian translation (or the first one).
     *
     * A translation row has its own `id`. Spreading it over the record would replace the
     * record id, and saving would then update a different item (or none). The record id
     * always wins.
     */
    function mergeRecord(record) {
        const translations = record.translations || [];
        const translation = translations.find(row => row.locale === 'fa') || translations[0] || {};

        return Object.assign({}, record, translation, { id: record.id });
    }

    const api = { mergeRecord };

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = api;
    } else {
        root.AFPediaAdmin = api;
    }
})(typeof window !== 'undefined' ? window : globalThis);

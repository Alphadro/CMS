'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const { mergeRecord } = require('../../public/assets/admin/form-record.js');

test('keeps the record id when the translation has a different id', () => {
    // Application 2 whose Persian translation row has id 7 (other content types created translations in between).
    const record = {
        id: 2,
        version: '1.0.0',
        translations: [
            { id: 9, locale: 'en', title: 'Prayers', slug: 'prayers-en' },
            { id: 7, locale: 'fa', title: 'دعاها', slug: 'prayers', status: 'published' },
        ],
    };

    const merged = mergeRecord(record);

    assert.equal(merged.id, 2, 'saving must target the application, not its translation');
    assert.equal(merged.title, 'دعاها');
    assert.equal(merged.slug, 'prayers');
    assert.equal(merged.status, 'published');
    assert.equal(merged.version, '1.0.0');
});

test('falls back to the first translation when there is no Persian one', () => {
    const merged = mergeRecord({ id: 5, translations: [{ id: 11, locale: 'en', title: 'Only English' }] });

    assert.equal(merged.id, 5);
    assert.equal(merged.title, 'Only English');
});

test('works for records without translations', () => {
    assert.deepEqual(mergeRecord({ id: 3, name: 'x' }), { id: 3, name: 'x' });
});

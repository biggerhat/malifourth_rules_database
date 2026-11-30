import { describe, expect, it } from 'vitest';
import { diffMarkup, summarize, tokenize } from './diff';

describe('diffMarkup', () => {
    it('keeps tags whole', () => {
        expect(tokenize('a {{sectionLink=x y}}b{{/sectionLink}}<br />')).toEqual([
            'a',
            ' ',
            '{{sectionLink=x y}}',
            'b',
            '{{/sectionLink}}',
            '<br />',
        ]);
    });

    it('marks changed words and merges runs', () => {
        const parts = diffMarkup('The model moves 3 inches', 'The model moves 4 inches');

        expect(parts.filter((p) => p.kind !== 'same').map((p) => [p.kind, p.text])).toEqual([
            ['del', '3'],
            ['add', '4'],
        ]);
        expect(parts[0]).toEqual({ kind: 'same', text: 'The model moves ', tag: false });
    });

    it('shows formatting changes as tag changes', () => {
        const parts = diffMarkup('a bold word', 'a {{b}}bold{{/b}} word');

        expect(parts.filter((p) => p.kind === 'add').every((p) => p.tag)).toBe(true);
        expect(parts.filter((p) => p.kind === 'add').map((p) => p.text)).toEqual(['{{b}}', '{{/b}}']);
    });

    it('treats a new item as all additions', () => {
        expect(diffMarkup(null, 'New text')).toEqual([{ kind: 'add', text: 'New text', tag: false }]);
        expect(diffMarkup(null, '')).toEqual([]);
    });

    it('reports identical text as unchanged', () => {
        expect(diffMarkup('same', 'same')).toEqual([{ kind: 'same', text: 'same', tag: false }]);
    });
});

describe('summarize', () => {
    it('counts added and removed words but not tags', () => {
        const parts = diffMarkup('one two three', '{{b}}one{{/b}} two four five');

        expect(summarize(parts)).toEqual({ added: 2, removed: 1 });
    });
});

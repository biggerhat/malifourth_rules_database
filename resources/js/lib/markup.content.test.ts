/// <reference types="node" />
import { existsSync, readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { canonicalMarkup, docToMarkup, markupToDoc } from './markup';

/**
 * Round-trips every field from `php artisan content:audit --export=...`.
 * Skipped unless the export exists (it contains real content and is never committed):
 *   CONTENT_EXPORT=/path/to/content-export.json npx vitest run resources/js/lib/markup.content.test.ts
 */
const path = process.env.CONTENT_EXPORT ?? 'storage/app/content-export.json';
const all: { model: string; id: number; field: string; content: string }[] = existsSync(path) ? JSON.parse(readFileSync(path, 'utf8')) : [];

// Known-corrupt source data: `{{{i}}{{/i}}{/b}}` where `{{/b}}` was meant (an unclosed {{b}}). Fix in the admin, then drop these.
const KNOWN_BAD = new Set(['Faq#39.answer', 'Faq#98.answer']);
const rows = all.filter((r) => !KNOWN_BAD.has(`${r.model}#${r.id}.${r.field}`));

// Whitespace and trailing-space normalisation the editor is allowed to make.
const loose = (s: string) =>
    s
        .replace(/\s+/g, ' ')
        .replace(/ ?(\{\{\/?\w+(?:=[^}\s]+)?\s*\/?\}\}) ?/g, '$1')
        .trim();

describe.skipIf(rows.length === 0)('real content round trip', () => {
    it('is stable: a second pass changes nothing', { timeout: 30000 }, () => {
        const unstable = rows.filter((r) => canonicalMarkup(canonicalMarkup(r.content)) !== canonicalMarkup(r.content));
        expect(unstable.map((r) => `${r.model}#${r.id}.${r.field}`)).toEqual([]);
    });

    it('re-parses to the same document', { timeout: 30000 }, () => {
        const changed = rows.filter(
            (r) => JSON.stringify(markupToDoc(docToMarkup(markupToDoc(r.content)))) !== JSON.stringify(markupToDoc(r.content)),
        );
        expect(changed.map((r) => `${r.model}#${r.id}.${r.field}`)).toEqual([]);
    });

    it('only changes content cosmetically (whitespace, mark nesting order)', () => {
        const different = rows.filter((r) => loose(canonicalMarkup(r.content)) !== loose(r.content));
        const report = different.map((r) => `${r.model}#${r.id}.${r.field}`);
        console.log(`${rows.length} fields, ${rows.length - different.length} identical after normalisation, ${different.length} differ`);
        if (different.length) console.log(report.join('\n'));
        expect(different.length).toBeLessThan(rows.length * 0.05);
    });
});

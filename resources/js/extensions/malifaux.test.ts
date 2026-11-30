/// <reference types="node" />
import { canonicalMarkup, docToMarkup, markupToDoc } from '@/lib/markup';
import { Editor } from '@tiptap/core';
import { existsSync, readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { editorExtensions } from './malifaux';

/** Markup -> document -> real TipTap schema -> document -> markup. Catches any node/mark the schema would drop or rewrite. */
const throughEditor = (markup: string) => {
    const editor = new Editor({ extensions: editorExtensions(), content: markupToDoc(markup) as never });
    const result = docToMarkup(editor.getJSON() as never);
    editor.destroy();
    return result;
};

describe('editor schema matches the markup converter', () => {
    it.each([
        'Plain text',
        '{{b}}bold {{i}}both{{/i}}{{/b}} {{u}}u{{/u}} {{s}}s{{/s}} {{mark}}m{{/mark}}',
        '{{xl}}Big{{/xl}} {{sm}}small{{/sm}}',
        'Gain {{crow /}} and {{tome /}}',
        '{{sectionLink=a}}S{{/sectionLink}} {{pageLink=b}}P{{/pageLink}} {{indexTooltip=c}}I{{/indexTooltip}} {{Link=https://x.com}}L{{/Link}}',
        'one<br />two<br /><br />three',
        '{{h2}}A{{/h2}}{{h3}}B{{/h3}}{{h4}}C{{/h4}}',
        '{{ul}}{{li}}One{{ul}}{{li}}Nested{{/li}}{{/ul}}{{/li}}{{li}}Two{{/li}}{{/ul}}{{ol}}{{li}}x{{/li}}{{/ol}}',
        '{{quote}}Quoted{{/quote}}',
        '{{table}}{{tr}}{{th}}A{{/th}}{{th}}B{{/th}}{{/tr}}{{tr}}{{td}}1{{/td}}{{td}}2{{/td}}{{/tr}}{{/table}}',
        '{{center}}Centered{{/center}}{{right}}{{h2}}Right{{/h2}}{{/right}}',
        'a{{hr /}}b{{section=x /}}{{index=y /}}',
    ])('keeps %s intact', (markup) => {
        expect(throughEditor(markup)).toBe(canonicalMarkup(markup));
    });

    const path = process.env.CONTENT_EXPORT ?? 'storage/app/content-export.json';
    const rows: { model: string; id: number; field: string; content: string }[] = existsSync(path) ? JSON.parse(readFileSync(path, 'utf8')) : [];

    it.skipIf(rows.length === 0)('keeps every real content field intact', { timeout: 60000 }, () => {
        const changed = rows.filter((r) => throughEditor(r.content) !== canonicalMarkup(r.content));
        expect(changed.map((r) => `${r.model}#${r.id}.${r.field}`)).toEqual([]);
    });
});

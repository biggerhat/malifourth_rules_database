import { describe, expect, it } from 'vitest';
import { canonicalMarkup, docToMarkup, markupToDoc, visualEditingIssues } from './markup';

const roundTrip = (m: string) => docToMarkup(markupToDoc(m));

describe('markup <-> document', () => {
    it.each([
        'Plain text',
        'Some {{b}}bold{{/b}} and {{i}}italic{{/i}} and {{u}}underlined{{/u}}',
        '{{i}}italic {{b}}both{{/b}}{{/i}}',
        '{{b}}1. Used “{{sectionLink=once}}once per turn{{/sectionLink}}”{{/b}}',
        'detailed below: <br />{{index=a /}}{{index=b /}}',
        'Gain {{crow /}} and {{magic /}} symbols',
        'See {{sectionLink=line-of-sight}}Line of Sight{{/sectionLink}} and {{pageLink=movement}}Movement{{/pageLink}}',
        '{{indexTooltip=blast}}Blast{{/indexTooltip}} text',
        '{{Link=https://example.com/a?b=1}}external{{/Link}}',
        'line one<br />line two',
        'para one<br /><br />para two',
        '{{xl}}Big{{/xl}} {{sm}}small{{/sm}} {{s}}gone{{/s}} {{mark}}key{{/mark}}',
        'before{{hr /}}after',
        '{{section=line-of-sight /}}',
        '{{index=blast /}}',
        '{{h2}}Title{{/h2}}Body text',
        '{{h2}}Title{{/h2}}{{ul}}{{li}}One{{/li}}{{li}}Two {{crow /}}{{/li}}{{/ul}}',
        '{{ol}}{{li}}One{{ul}}{{li}}Nested{{/li}}{{/ul}}{{/li}}{{/ol}}',
        '{{quote}}Quoted {{b}}text{{/b}}{{/quote}}',
        '{{table}}{{tr}}{{th}}A{{/th}}{{th}}B{{/th}}{{/tr}}{{tr}}{{td}}1{{/td}}{{td}}{{pageLink=x}}2{{/pageLink}}{{/td}}{{/tr}}{{/table}}',
        '{{center}}Centered{{/center}}',
        '{{right}}{{h3}}Right heading{{/h3}}{{/right}}',
        '{{center}}one<br /><br />two{{/center}}',
    ])('round-trips %s', (markup) => {
        expect(roundTrip(markup)).toBe(markup);
    });

    it('lets bold and italic wrap links (the old HTML-substitution engine could not)', () => {
        const doc = markupToDoc('{{b}}see {{sectionLink=cover}}cover{{/sectionLink}} rules{{/b}}');
        const nodes = doc.content![0].content!;

        expect(nodes.map((n) => n.text)).toEqual(['see ', 'cover', ' rules']);
        expect(nodes[1].marks!.map((m) => m.type).sort()).toEqual(['bold', 'sectionLink']);
        // Existing nesting is kept: bold stays open around the link.
        expect(docToMarkup(doc)).toBe('{{b}}see {{sectionLink=cover}}cover{{/sectionLink}} rules{{/b}}');
    });

    it('is stable after the first pass', () => {
        const messy = '{{b}}{{i}}x{{/i}}{{/b}} {{sectionLink=a}}{{b}}y{{/b}}{{/sectionLink}}';
        const once = canonicalMarkup(messy);

        expect(canonicalMarkup(once)).toBe(once);
        expect(markupToDoc(once)).toEqual(markupToDoc(messy));
    });

    it('treats raw newlines and <br> variants as <br />', () => {
        expect(canonicalMarkup('a\nb')).toBe('a<br />b');
        expect(canonicalMarkup('a<br>b<br/>c')).toBe('a<br />b<br />c');
        expect(canonicalMarkup('a\n\nb')).toBe('a<br /><br />b');
    });

    it('keeps longer runs of breaks as empty paragraphs / leading breaks', () => {
        expect(roundTrip('a<br /><br /><br />b')).toBe('a<br /><br /><br />b');
        expect(roundTrip('a<br /><br /><br /><br />b')).toBe('a<br /><br /><br /><br />b');
    });

    it('drops whitespace and breaks around structural tags like the server does', () => {
        expect(canonicalMarkup('{{h2}} Title {{/h2}}\n<br />\n{{ul}}\n{{li}} One {{/li}}\n{{/ul}}\ntext')).toBe(
            '{{h2}}Title{{/h2}}{{ul}}{{li}}One{{/li}}{{/ul}}text',
        );
    });

    it('is lenient with unclosed, stray and empty tags', () => {
        expect(canonicalMarkup('{{b}}never closed')).toBe('{{b}}never closed{{/b}}');
        expect(canonicalMarkup('stray {{/b}} close')).toBe('stray  close');
        expect(canonicalMarkup('a{{b}}{{/b}}b')).toBe('ab');
        expect(canonicalMarkup('{{wobble}}kept{{/wobble}}')).toBe('kept');
    });

    it('produces a valid empty document', () => {
        expect(markupToDoc('')).toEqual({ type: 'doc', content: [{ type: 'paragraph' }] });
        expect(docToMarkup(markupToDoc(''))).toBe('');
        expect(docToMarkup(null)).toBe('');
    });

    it('keeps the raw body of non-self-closing embeds', () => {
        expect(roundTrip('{{section=line-of-sight}}some text{{/section}}')).toBe('{{section=line-of-sight}}some text{{/section}}');
    });

    it('gives list items a leading paragraph, as TipTap requires', () => {
        const doc = markupToDoc('{{ul}}{{li}}{{ul}}{{li}}x{{/li}}{{/ul}}{{/li}}{{/ul}}');
        const item = doc.content![0].content![0];

        expect(item.content![0].type).toBe('paragraph');
        expect(item.content![1].type).toBe('bulletList');
    });
});

describe('visualEditingIssues', () => {
    it('accepts ordinary content', () => {
        expect(visualEditingIssues('{{b}}ok{{/b}} {{crow /}} {{h2}}T{{/h2}}')).toEqual([]);
        expect(visualEditingIssues('')).toEqual([]);
    });

    it('flags unknown tags, broken braces and unstable markup', () => {
        expect(visualEditingIssues('{{wobble}}x{{/wobble}}')[0]).toContain('Unknown tag');
        expect(visualEditingIssues('a {{{i}}{{/i}}{/b}} b')).toContain('Stray or broken {{ }} braces');
    });
});

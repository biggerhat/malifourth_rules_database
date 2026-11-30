/**
 * Converts between the stored `{{tag}}` markup and a ProseMirror/TipTap document.
 *
 * The stored markup stays the source of truth (ContentBuilder, search, references and the API all
 * read it). The editor only ever sees the document produced by `markupToDoc()` and hands back
 * `docToMarkup()`. The conversion is deliberately lenient on the way in (unclosed tags, stray closers)
 * and canonical on the way out, so `docToMarkup(markupToDoc(x))` is stable after the first pass.
 *
 * Line breaks follow the stored convention: one `<br />` is a hard break, a run of two or more is a
 * paragraph boundary (so "a<br /><br />b" is two paragraphs). Raw newlines are treated as `<br />`.
 */

export interface DocNode {
    type: string;
    attrs?: Record<string, unknown>;
    content?: DocNode[];
    marks?: DocMark[];
    text?: string;
}

export interface DocMark {
    type: string;
    attrs?: Record<string, unknown>;
}

const SYMBOLS = new Set([
    'crow',
    'magic',
    'warding',
    'mask',
    'melee',
    'missile',
    'negative',
    'fortitude',
    'positive',
    'pulse',
    'ram',
    'signatureaction',
    'soulstone',
    'tome',
    'unusualdefense',
    'endofactivation',
    'endofturn',
    'specifictime',
]);

/** Tags that map to a simple mark. */
const SIMPLE_MARKS: Record<string, DocMark> = {
    b: { type: 'bold' },
    i: { type: 'italic' },
    u: { type: 'underline' },
    s: { type: 'strike' },
    mark: { type: 'highlight' },
    xl: { type: 'textSize', attrs: { size: 'xl' } },
    lg: { type: 'textSize', attrs: { size: 'lg' } },
    sm: { type: 'textSize', attrs: { size: 'sm' } },
    xs: { type: 'textSize', attrs: { size: 'xs' } },
};

/** Tags that map to a mark carrying a slug (or URL). */
const SLUG_MARKS: Record<string, string> = {
    sectionLink: 'sectionLink',
    pageLink: 'pageLink',
    indexTooltip: 'indexTooltip',
    Link: 'link',
};

const SLUG_MARK_TAGS: Record<string, string> = Object.fromEntries(Object.entries(SLUG_MARKS).map(([tag, mark]) => [mark, tag]));

const EMBEDS: Record<string, string> = { section: 'sectionEmbed', index: 'indexEmbed' };
const EMBED_TAGS: Record<string, string> = { sectionEmbed: 'section', indexEmbed: 'index' };

const STRUCTURE = new Set(['h2', 'h3', 'h4', 'ul', 'ol', 'li', 'quote', 'table', 'tr', 'th', 'td', 'center', 'right']);

// Outer-to-inner order used when several marks open at the same point, so output is deterministic.
// (Marks that are already open keep their nesting, so existing markup is not reshuffled.)
const MARK_ORDER = ['textSize', 'bold', 'italic', 'underline', 'strike', 'highlight', 'link', 'sectionLink', 'pageLink', 'indexTooltip'];

// --------------------------------------------------------------------------------------------
// Parsing: markup -> tree
// --------------------------------------------------------------------------------------------

interface TagNode {
    tag: string;
    slug?: string;
    selfClosing: boolean;
    children: (TagNode | string)[];
}

const TAG_PATTERN = /\{\{(\/?)(\w+)(?:=([^\s}]+))?\s*(\/?)\}\}/g;

function normalizeBreaks(markup: string): string {
    return markup.replace(/\r\n?|\n/g, '<br />').replace(/<br\s*\/?>/gi, '<br />');
}

function parseTree(markup: string): (TagNode | string)[] {
    const root: TagNode = { tag: '#root', selfClosing: false, children: [] };
    const stack: TagNode[] = [root];
    let last = 0;

    const top = () => stack[stack.length - 1];
    const pushText = (text: string) => {
        if (text) top().children.push(text);
    };

    for (const match of markup.matchAll(TAG_PATTERN)) {
        const [raw, closing, tag, slug, selfClose] = match;
        pushText(markup.slice(last, match.index));
        last = match.index + raw.length;

        if (closing) {
            const idx = stack.map((n) => n.tag).lastIndexOf(tag);
            if (idx > 0) stack.length = idx; // lenient: closes anything left open inside it
            continue;
        }

        if (selfClose || tag === 'hr') {
            top().children.push({ tag, slug, selfClosing: true, children: [] });
            continue;
        }

        const node: TagNode = { tag, slug, selfClosing: false, children: [] };
        top().children.push(node);
        stack.push(node);
    }

    pushText(markup.slice(last));

    return root.children;
}

// --------------------------------------------------------------------------------------------
// markup -> document
// --------------------------------------------------------------------------------------------

type Flow = { inline: DocNode } | { block: DocNode };

function sameMarks(a: DocMark[] | undefined, b: DocMark[] | undefined): boolean {
    return JSON.stringify(a ?? []) === JSON.stringify(b ?? []);
}

function pushInline(out: Flow[], node: DocNode) {
    const prev = out[out.length - 1];
    if (node.type === 'text' && prev && 'inline' in prev && prev.inline.type === 'text' && sameMarks(prev.inline.marks, node.marks)) {
        prev.inline.text = (prev.inline.text ?? '') + (node.text ?? '');
        return;
    }
    out.push({ inline: node });
}

function addText(out: Flow[], text: string, marks: DocMark[]) {
    const parts = text.split('<br />');
    parts.forEach((part, idx) => {
        if (idx > 0) pushInline(out, { type: 'hardBreak' });
        if (part) pushInline(out, { type: 'text', text: part, ...(marks.length ? { marks } : {}) });
    });
}

function walk(children: (TagNode | string)[], marks: DocMark[], out: Flow[], align: string | null) {
    for (const child of children) {
        if (typeof child === 'string') {
            addText(out, child, marks);
            continue;
        }

        const { tag } = child;

        if (SIMPLE_MARKS[tag]) {
            walk(child.children, withMark(marks, SIMPLE_MARKS[tag]), out, align);
        } else if (SLUG_MARKS[tag]) {
            const attrs = SLUG_MARKS[tag] === 'link' ? { href: child.slug ?? '' } : { slug: child.slug ?? '' };
            walk(child.children, withMark(marks, { type: SLUG_MARKS[tag], attrs }), out, align);
        } else if (SYMBOLS.has(tag)) {
            pushInline(out, { type: 'symbol', attrs: { type: tag } });
        } else if (tag === 'hr') {
            out.push({ block: { type: 'horizontalRule' } });
        } else if (EMBEDS[tag]) {
            const attrs: Record<string, unknown> = { slug: child.slug ?? '' };
            if (!child.selfClosing && child.children.length) attrs.body = serializeTree(child.children);
            out.push({ block: { type: EMBEDS[tag], attrs } });
        } else if (STRUCTURE.has(tag)) {
            out.push(...structureToFlow(child, align));
        } else {
            // Unknown tag: keep its content, drop the tag.
            walk(child.children, marks, out, align);
        }
    }
}

function withMark(marks: DocMark[], mark: DocMark): DocMark[] {
    if (marks.some((m) => JSON.stringify(m) === JSON.stringify(mark))) return marks;
    return [...marks, mark].sort((a, b) => MARK_ORDER.indexOf(a.type) - MARK_ORDER.indexOf(b.type));
}

function inlineOnly(children: (TagNode | string)[]): DocNode[] {
    const out: Flow[] = [];
    walk(children, [], out, null);
    return trimEdges(out.flatMap((f) => ('inline' in f ? [f.inline] : [])));
}

function structureToFlow(node: TagNode, align: string | null): Flow[] {
    switch (node.tag) {
        case 'h2':
        case 'h3':
        case 'h4':
            return [
                {
                    block: {
                        type: 'heading',
                        attrs: { level: Number(node.tag[1]), ...(align ? { textAlign: align } : {}) },
                        content: nonEmpty(inlineOnly(node.children)),
                    },
                },
            ];
        case 'ul':
        case 'ol':
            return [
                {
                    block: {
                        type: node.tag === 'ul' ? 'bulletList' : 'orderedList',
                        content: node.children.filter(isTag('li')).map((li) => listItem(li)),
                    },
                },
            ];
        case 'li':
            // A stray <li> outside a list: wrap it so nothing is lost.
            return [{ block: { type: 'bulletList', content: [listItem(node)] } }];
        case 'quote':
            return [{ block: { type: 'blockquote', content: blocksFrom(node.children, align, true) } }];
        case 'table':
            return [{ block: { type: 'table', content: node.children.filter(isTag('tr')).map((tr) => tableRow(tr)) } }];
        case 'center':
        case 'right':
            return blocksFrom(node.children, node.tag, true).map((block) => ({ block }));
        default:
            // tr/th/td outside a table: treat as plain content.
            return blocksFrom(node.children, align, true).map((block) => ({ block }));
    }
}

const isTag =
    (tag: string) =>
    (n: TagNode | string): n is TagNode =>
        typeof n !== 'string' && n.tag === tag;

function listItem(li: TagNode): DocNode {
    const content = blocksFrom(li.children, null, true);
    if (content[0]?.type !== 'paragraph') content.unshift({ type: 'paragraph' });
    return { type: 'listItem', content };
}

function tableRow(tr: TagNode): DocNode {
    const cells = tr.children.filter((c): c is TagNode => typeof c !== 'string' && (c.tag === 'th' || c.tag === 'td'));
    return {
        type: 'tableRow',
        content: cells.map((cell) => ({
            type: cell.tag === 'th' ? 'tableHeader' : 'tableCell',
            content: ensureBlocks(blocksFrom(cell.children, null, true)),
        })),
    };
}

function ensureBlocks(blocks: DocNode[]): DocNode[] {
    return blocks.length ? blocks : [{ type: 'paragraph' }];
}

function nonEmpty(nodes: DocNode[]): DocNode[] | undefined {
    return nodes.length ? nodes : undefined;
}

/**
 * Group a flow into blocks. `contained` means the content sits directly inside a structural tag,
 * so whitespace and breaks touching the container's edges are layout, not content.
 */
function blocksFrom(children: (TagNode | string)[], align: string | null, contained: boolean): DocNode[] {
    const flow: Flow[] = [];
    walk(children, [], flow, align);
    return flowToBlocks(flow, align, contained);
}

function flowToBlocks(flow: Flow[], align: string | null, contained: boolean): DocNode[] {
    const blocks: DocNode[] = [];
    let run: DocNode[] = [];

    let prevStructural = false;

    // Whitespace/breaks next to {{hr /}} and embeds are content (the server only swallows them next to
    // structural tags), so only trim at edges that touch a structural tag or its container.
    const flushRun = (nextStructural: boolean) => {
        const nodes = trimEdges(run, contained || prevStructural, contained || nextStructural);
        run = [];
        if (!nodes.length || nodes.every((n) => n.type === 'text' && !n.text!.trim())) return;
        blocks.push(...paragraphs(nodes, align));
    };

    for (const item of flow) {
        if ('inline' in item) {
            run.push(item.inline);
            continue;
        }
        const structural = !['horizontalRule', 'sectionEmbed', 'indexEmbed'].includes(item.block.type);
        flushRun(structural);
        blocks.push(applyAlign(item.block, align));
        prevStructural = structural;
    }
    flushRun(contained);

    return blocks;
}

function applyAlign(block: DocNode, align: string | null): DocNode {
    if (!align || (block.type !== 'paragraph' && block.type !== 'heading')) return block;
    return { ...block, attrs: { ...block.attrs, textAlign: align } };
}

/** Remove whitespace-only text and hard breaks from the start and/or end of an inline run. */
function trimEdges(nodes: DocNode[], start = true, end = true): DocNode[] {
    const result = [...nodes];
    const blank = (n?: DocNode) => !!n && (n.type === 'hardBreak' || (n.type === 'text' && !n.text!.trim()));

    while (start && blank(result[0])) result.shift();
    while (end && blank(result[result.length - 1])) result.pop();

    if (start && result[0]?.type === 'text') result[0] = { ...result[0], text: result[0].text!.replace(/^\s+/, '') };
    if (end && result.length && result[result.length - 1].type === 'text') {
        const lastNode = result[result.length - 1];
        result[result.length - 1] = { ...lastNode, text: lastNode.text!.replace(/\s+$/, '') };
    }

    return result;
}

/** Split an inline run into paragraphs: a run of n >= 2 hard breaks is floor(n/2) paragraph boundaries. */
function paragraphs(nodes: DocNode[], align: string | null): DocNode[] {
    const result: DocNode[] = [];
    let current: DocNode[] = [];
    let i = 0;

    const emit = () => {
        result.push(applyAlign({ type: 'paragraph', ...(current.length ? { content: current } : {}) }, align));
        current = [];
    };

    while (i < nodes.length) {
        if (nodes[i].type !== 'hardBreak') {
            current.push(nodes[i++]);
            continue;
        }

        let n = 0;
        while (i < nodes.length && nodes[i].type === 'hardBreak') {
            n++;
            i++;
        }

        if (n === 1) {
            current.push({ type: 'hardBreak' });
            continue;
        }

        for (let k = 0; k < Math.floor(n / 2); k++) emit();
        if (n % 2) current.push({ type: 'hardBreak' });
    }

    emit();

    return result;
}

export function markupToDoc(markup: string | null | undefined): DocNode {
    const tree = parseTree(normalizeBreaks(markup ?? ''));
    const blocks = blocksFrom(tree, null, false);

    return { type: 'doc', content: blocks.length ? blocks : [{ type: 'paragraph' }] };
}

// --------------------------------------------------------------------------------------------
// document -> markup
// --------------------------------------------------------------------------------------------

const markKey = (m: DocMark) => JSON.stringify([m.type, m.attrs ?? {}]);

function openTag(mark: DocMark): string {
    if (mark.type === 'textSize') return `{{${mark.attrs?.size}}}`;
    if (SLUG_MARK_TAGS[mark.type]) {
        const value = mark.type === 'link' ? mark.attrs?.href : mark.attrs?.slug;
        return `{{${SLUG_MARK_TAGS[mark.type]}=${value}}}`;
    }
    return `{{${simpleTag(mark.type)}}}`;
}

function closeTag(mark: DocMark): string {
    if (mark.type === 'textSize') return `{{/${mark.attrs?.size}}}`;
    if (SLUG_MARK_TAGS[mark.type]) return `{{/${SLUG_MARK_TAGS[mark.type]}}}`;
    return `{{/${simpleTag(mark.type)}}}`;
}

function simpleTag(markType: string): string {
    const tag = Object.entries(SIMPLE_MARKS).find(([, m]) => m.type === markType && markType !== 'textSize')?.[0];
    return tag ?? markType;
}

function orderedMarks(marks: DocMark[] | undefined): DocMark[] {
    return [...(marks ?? [])]
        .filter((m) => m.type !== 'link' || m.attrs?.href)
        .sort((a, b) => MARK_ORDER.indexOf(a.type) - MARK_ORDER.indexOf(b.type));
}

function inlineToMarkup(nodes: DocNode[] | undefined): string {
    let out = '';
    let open: DocMark[] = [];

    for (const node of nodes ?? []) {
        const marks = node.type === 'text' ? orderedMarks(node.marks) : [];
        const wanted = new Set(marks.map(markKey));

        // Close from the first open mark this node doesn't have (everything inside it closes too).
        let keep = open.findIndex((m) => !wanted.has(markKey(m)));
        if (keep === -1) keep = open.length;
        for (let k = open.length - 1; k >= keep; k--) out += closeTag(open[k]);
        open = open.slice(0, keep);

        // Open what's missing; marks that stayed open keep their original nesting.
        const stillOpen = new Set(open.map(markKey));
        for (const mark of marks) {
            if (stillOpen.has(markKey(mark))) continue;
            out += openTag(mark);
            open.push(mark);
        }

        if (node.type === 'text') out += node.text ?? '';
        else if (node.type === 'hardBreak') out += '<br />';
        else if (node.type === 'symbol') out += `{{${node.attrs?.type} /}}`;
    }

    for (let k = open.length - 1; k >= 0; k--) out += closeTag(open[k]);

    return out;
}

/** Blocks that are written as paragraphs (joined by a blank line) rather than as tags. */
function blocksToMarkup(blocks: DocNode[] | undefined): string {
    const list = (blocks ?? []).filter((b) => !(b.type === 'paragraph' && !b.content?.length && blocks!.length === 1));
    let out = '';
    let i = 0;

    while (i < list.length) {
        const block = list[i];
        const align = alignOf(block);

        // Consecutive same-aligned paragraphs/headings share one wrapper.
        let end = i + 1;
        if (align) while (end < list.length && alignOf(list[end]) === align) end++;
        const group = list.slice(i, end);

        let chunk = '';
        group.forEach((b, idx) => {
            const prev = group[idx - 1];
            if (prev && prev.type === 'paragraph' && b.type === 'paragraph') chunk += '<br /><br />';
            chunk += blockToMarkup(b);
        });

        const prevBlock = list[i - 1];
        if (prevBlock && prevBlock.type === 'paragraph' && block.type === 'paragraph' && !align && !alignOf(prevBlock)) out += '<br /><br />';

        out += align ? `{{${align}}}${chunk}{{/${align}}}` : chunk;
        i = end;
    }

    return out;
}

function alignOf(block: DocNode): 'center' | 'right' | null {
    if (block.type !== 'paragraph' && block.type !== 'heading') return null;
    const align = block.attrs?.textAlign;
    return align === 'center' || align === 'right' ? align : null;
}

function blockToMarkup(block: DocNode): string {
    switch (block.type) {
        case 'paragraph':
            return inlineToMarkup(block.content);
        case 'heading': {
            const level = Math.min(4, Math.max(2, Number(block.attrs?.level ?? 2)));
            return `{{h${level}}}${inlineToMarkup(block.content)}{{/h${level}}}`;
        }
        case 'bulletList':
        case 'orderedList': {
            const tag = block.type === 'bulletList' ? 'ul' : 'ol';
            return `{{${tag}}}${(block.content ?? []).map((li) => `{{li}}${blocksToMarkup(li.content)}{{/li}}`).join('')}{{/${tag}}}`;
        }
        case 'blockquote':
            return `{{quote}}${blocksToMarkup(block.content)}{{/quote}}`;
        case 'table':
            return `{{table}}${(block.content ?? []).map(rowToMarkup).join('')}{{/table}}`;
        case 'horizontalRule':
            return '{{hr /}}';
        case 'sectionEmbed':
        case 'indexEmbed': {
            const tag = EMBED_TAGS[block.type];
            const body = block.attrs?.body as string | undefined;
            return body ? `{{${tag}=${block.attrs?.slug}}}${body}{{/${tag}}}` : `{{${tag}=${block.attrs?.slug} /}}`;
        }
        default:
            return inlineToMarkup(block.content);
    }
}

function rowToMarkup(row: DocNode): string {
    const cells = (row.content ?? [])
        .map((cell) => {
            const tag = cell.type === 'tableHeader' ? 'th' : 'td';
            return `{{${tag}}}${blocksToMarkup(cell.content)}{{/${tag}}}`;
        })
        .join('');
    return `{{tr}}${cells}{{/tr}}`;
}

export function docToMarkup(doc: DocNode | null | undefined): string {
    return blocksToMarkup(doc?.content);
}

/** Serialize a parsed tree back to markup (used to keep the raw body of `{{section=x}}…{{/section}}` embeds). */
function serializeTree(children: (TagNode | string)[]): string {
    return children
        .map((child) => {
            if (typeof child === 'string') return child;
            const attr = child.slug ? `=${child.slug}` : '';
            if (child.selfClosing) return `{{${child.tag}${attr} /}}`;
            return `{{${child.tag}${attr}}}${serializeTree(child.children)}{{/${child.tag}}}`;
        })
        .join('');
}

/** The markup a field will actually be stored as after a round trip (raw newlines and <br> variants become `<br />`). */
export function canonicalMarkup(markup: string): string {
    return docToMarkup(markupToDoc(markup));
}

const KNOWN_TAGS = new Set([...Object.keys(SIMPLE_MARKS), ...Object.keys(SLUG_MARKS), ...Object.keys(EMBEDS), ...SYMBOLS, ...STRUCTURE, 'hr']);

/**
 * Reasons the visual editor could not load this markup without changing its meaning.
 * Empty means it is safe to edit visually (cosmetic changes such as mark nesting order are fine).
 */
export function visualEditingIssues(markup: string | null | undefined): string[] {
    const source = normalizeBreaks(markup ?? '');
    const issues: string[] = [];

    for (const match of source.matchAll(TAG_PATTERN)) {
        if (!KNOWN_TAGS.has(match[2])) issues.push(`Unknown tag ${match[0]}`);
    }

    const remainder = source.replace(TAG_PATTERN, '');
    if (remainder.includes('{{') || remainder.includes('}}')) issues.push('Stray or broken {{ }} braces');

    const once = canonicalMarkup(source);
    if (canonicalMarkup(once) !== once) issues.push('Markup does not convert back to itself');

    return issues;
}

import EmbedNodeView from '@/components/editor/EmbedNodeView.vue';
import SymbolNodeView from '@/components/editor/SymbolNodeView.vue';
import { SYMBOL_TAGS } from '@/lib/content-tags';
import { Mark, mergeAttributes, Node } from '@tiptap/core';
import Highlight from '@tiptap/extension-highlight';
import Placeholder from '@tiptap/extension-placeholder';
import { Table, TableCell, TableHeader, TableRow } from '@tiptap/extension-table';
import TextAlign from '@tiptap/extension-text-align';
import StarterKit from '@tiptap/starter-kit';
import { VueNodeViewRenderer } from '@tiptap/vue-3';

declare module '@tiptap/core' {
    interface Commands<ReturnType> {
        symbol: { insertSymbol: (type: string) => ReturnType };
        embed: { insertEmbed: (kind: 'section' | 'index', slug: string) => ReturnType };
        slugMark: {
            setSlugMark: (mark: 'sectionLink' | 'pageLink' | 'indexTooltip', slug: string) => ReturnType;
            unsetSlugMark: (mark: string) => ReturnType;
        };
        textSize: { setTextSize: (size: string) => ReturnType; unsetTextSize: () => ReturnType };
    }
}

/** Game symbols ({{crow /}} etc.) as inline atoms rendered with the real glyph. */
export const Symbol = Node.create({
    name: 'symbol',
    group: 'inline',
    inline: true,
    atom: true,
    selectable: true,
    addAttributes() {
        return { type: { default: 'crow' } };
    },
    parseHTML() {
        return [{ tag: 'span[data-symbol]', getAttrs: (el) => ({ type: (el as HTMLElement).dataset.symbol }) }];
    },
    renderHTML({ node }) {
        return ['span', { 'data-symbol': node.attrs.type }];
    },
    addNodeView() {
        return VueNodeViewRenderer(SymbolNodeView as never);
    },
    addCommands() {
        return {
            insertSymbol:
                (type: string) =>
                ({ commands }) =>
                    SYMBOL_TAGS.includes(type as never) &&
                    commands.insertContent([
                        { type: this.name, attrs: { type } },
                        { type: 'text', text: ' ' },
                    ]),
        };
    },
});

function embedNode(name: string, kind: 'section' | 'index') {
    return Node.create({
        name,
        group: 'block',
        atom: true,
        selectable: true,
        draggable: true,
        addAttributes() {
            // `body` keeps the raw markup of the rare non-self-closing form `{{section=x}}…{{/section}}`.
            return { slug: { default: '' }, body: { default: null } };
        },
        parseHTML() {
            return [{ tag: `div[data-embed="${kind}"]`, getAttrs: (el) => ({ slug: (el as HTMLElement).dataset.slug }) }];
        },
        renderHTML({ node }) {
            return ['div', { 'data-embed': kind, 'data-slug': node.attrs.slug }];
        },
        addNodeView() {
            return VueNodeViewRenderer(EmbedNodeView as never);
        },
    });
}

export const SectionEmbed = embedNode('sectionEmbed', 'section');
export const IndexEmbed = embedNode('indexEmbed', 'index');

const SLUG_MARK_STYLES: Record<string, string> = {
    sectionLink: 'cursor-pointer text-primary underline decoration-primary/40',
    pageLink: 'cursor-pointer text-primary underline decoration-primary/40',
    indexTooltip: 'cursor-help text-primary underline decoration-dotted decoration-primary',
};

function slugMark(name: string) {
    return Mark.create({
        name,
        inclusive: false,
        addAttributes() {
            return { slug: { default: '' } };
        },
        parseHTML() {
            return [{ tag: `span[data-mark="${name}"]`, getAttrs: (el) => ({ slug: (el as HTMLElement).dataset.slug }) }];
        },
        renderHTML({ mark, HTMLAttributes }) {
            return [
                'span',
                mergeAttributes(HTMLAttributes, {
                    'data-mark': name,
                    'data-slug': mark.attrs.slug,
                    title: `${name === 'indexTooltip' ? 'Tooltip' : name === 'pageLink' ? 'Page link' : 'Section link'}: ${mark.attrs.slug}`,
                    class: SLUG_MARK_STYLES[name],
                }),
                0,
            ];
        },
    });
}

export const SectionLink = slugMark('sectionLink');
export const PageLink = slugMark('pageLink');
export const IndexTooltip = slugMark('indexTooltip');

export const TextSize = Mark.create({
    name: 'textSize',
    addAttributes() {
        return { size: { default: 'lg' } };
    },
    parseHTML() {
        return [{ tag: 'span[data-size]', getAttrs: (el) => ({ size: (el as HTMLElement).dataset.size }) }];
    },
    renderHTML({ mark }) {
        return ['span', { 'data-size': mark.attrs.size, class: `text-${mark.attrs.size}` }, 0];
    },
    addCommands() {
        return {
            setTextSize:
                (size: string) =>
                ({ commands }) =>
                    commands.setMark(this.name, { size }),
            unsetTextSize:
                () =>
                ({ commands }) =>
                    commands.unsetMark(this.name),
        };
    },
});

export const malifauxExtensions = [Symbol, SectionEmbed, IndexEmbed, SectionLink, PageLink, IndexTooltip, TextSize];

/** Every extension the content editor uses, in one place so tests exercise the real schema. */
export function editorExtensions(placeholder = 'Start writing…') {
    return [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: { openOnClick: false, autolink: false },
            code: false,
            codeBlock: false,
            trailingNode: false,
        }),
        Highlight,
        Placeholder.configure({ placeholder }),
        Table.configure({ resizable: false }),
        TableRow,
        TableHeader,
        TableCell,
        TextAlign.configure({ types: ['heading', 'paragraph'], alignments: ['left', 'center', 'right'] }),
        ...malifauxExtensions,
    ];
}

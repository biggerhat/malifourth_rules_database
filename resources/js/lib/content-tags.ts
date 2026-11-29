import ExternalLink from '@/components/ExternalLink.vue';
import IndexContent from '@/components/IndexContent.vue';
import IndexTooltip from '@/components/IndexTooltip.vue';
import PageLink from '@/components/PageLink.vue';
import SectionContent from '@/components/SectionContent.vue';
import SectionLink from '@/components/SectionLink.vue';
import {
    Crow,
    EndOfActivation,
    EndOfTurn,
    Fortitude,
    Magic,
    Mask,
    Melee,
    Missile,
    Negative,
    Positive,
    Pulse,
    Ram,
    SignatureAction,
    Soulstone,
    SpecificTime,
    Tome,
    UnusualDefense,
    Warding,
} from '@/components/symbols';
import type { SymbolTag } from '@/types/content';
import { h, type Component } from 'vue';

export const SYMBOL_TAGS: SymbolTag[] = [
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
];

/**
 * Structural tags rendered as real block elements. Their children are parsed content, so links,
 * tooltips and symbols can nest inside them. `text` is either an HTML string (already escaped by
 * ContentBuilder) or a vnode of nested ParsedContent.
 */
export const STRUCTURE_TAGS = {
    h2: ['h2', 'mt-6 mb-2 text-2xl font-bold'],
    h3: ['h3', 'mt-5 mb-2 text-xl font-semibold'],
    h4: ['h4', 'mt-4 mb-1 text-lg font-semibold'],
    ul: ['ul', 'my-2 list-disc space-y-1 pl-6'],
    ol: ['ol', 'my-2 list-decimal space-y-1 pl-6'],
    li: ['li', ''],
    quote: ['blockquote', 'my-3 border-l-4 border-primary/40 bg-muted/40 py-1 pl-4 italic'],
    table: ['table', 'my-3 w-full border-collapse text-sm'],
    tr: ['tr', ''],
    th: ['th', 'border border-border bg-muted px-2 py-1 text-left font-semibold'],
    td: ['td', 'border border-border px-2 py-1 align-top'],
    center: ['div', 'text-center'],
    right: ['div', 'text-right'],
} as const;

function structureComponent(element: string, classes: string): Component {
    const render = (props: { text?: unknown }) =>
        typeof props.text === 'string'
            ? h(element, { class: classes || undefined, innerHTML: props.text })
            : h(element, { class: classes || undefined }, [props.text as never]);
    render.props = ['text'];
    return render as Component;
}

export const STRUCTURE_COMPONENTS: Record<string, Component> = Object.fromEntries(
    Object.entries(STRUCTURE_TAGS).map(([tag, [element, classes]]) => [tag, structureComponent(element, classes)]),
);

export function isStructureTag(tag: string): boolean {
    return tag in STRUCTURE_TAGS;
}

export const COMPONENT_MAP: Record<string, Component> = {
    ...STRUCTURE_COMPONENTS,
    indexTooltip: IndexTooltip,
    index: IndexContent,
    section: SectionContent,
    sectionLink: SectionLink,
    pageLink: PageLink,
    Link: ExternalLink,
    crow: Crow,
    magic: Magic,
    warding: Warding,
    mask: Mask,
    melee: Melee,
    missile: Missile,
    negative: Negative,
    fortitude: Fortitude,
    positive: Positive,
    pulse: Pulse,
    ram: Ram,
    signatureaction: SignatureAction,
    soulstone: Soulstone,
    tome: Tome,
    unusualdefense: UnusualDefense,
    endofactivation: EndOfActivation,
    endofturn: EndOfTurn,
    specifictime: SpecificTime,
};

export function isSymbolTag(tag: string): tag is SymbolTag {
    return SYMBOL_TAGS.includes(tag as SymbolTag);
}

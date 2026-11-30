<script setup lang="ts">
import EntityDialog, { type EntityKind, type EntityMode } from '@/components/editor/EntityDialog.vue';
import ToolbarButton from '@/components/editor/ToolbarButton.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Label } from '@/components/ui/label';
import { editorExtensions } from '@/extensions/malifaux';
import { SYMBOL_TAGS } from '@/lib/content-tags';
import { docToMarkup, markupToDoc, visualEditingIssues, type DocNode } from '@/lib/markup';
import { SYMBOL_COMPONENTS } from '@/lib/symbol-components';
import type { LinkableEntity } from '@/types/content';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    AlignCenter,
    AlignLeft,
    AlignRight,
    Bold,
    Code2,
    FileText,
    Highlighter,
    Italic,
    Link2,
    List,
    ListOrdered,
    MessageSquareText,
    Minus,
    Quote,
    Redo2,
    RemoveFormatting,
    Strikethrough,
    Table as TableIcon,
    Underline,
    Undo2,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, provide, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue?: string | null;
        label?: string;
        placeholder?: string;
        // Forms default these to `{}` until the server data arrives, so accept either shape.
        indices?: LinkableEntity[] | Record<string, LinkableEntity>;
        pages?: LinkableEntity[] | Record<string, LinkableEntity>;
        sections?: LinkableEntity[] | Record<string, LinkableEntity>;
        /** Smaller editing area, for short fields like change notes. */
        compact?: boolean;
        /** For titles and questions: inline formatting only, Enter does nothing. */
        singleLine?: boolean;
    }>(),
    {
        modelValue: '',
        label: '',
        placeholder: 'Start writing…',
        indices: () => [],
        pages: () => [],
        sections: () => [],
        compact: false,
        singleLine: false,
    },
);

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const toList = (value: unknown): LinkableEntity[] => (Array.isArray(value) ? value : Object.values((value as object) ?? {}));
const indexList = computed(() => toList(props.indices));
const pageList = computed(() => toList(props.pages));
const sectionList = computed(() => toList(props.sections));
provide('editorEntities', { sections: sectionList, indices: indexList });

// --- Loading: fall back to source mode when the markup can't be edited visually without changing it ---
const issues = ref<string[]>(visualEditingIssues(props.modelValue));
const sourceMode = ref(issues.value.length > 0);
const source = ref(props.modelValue ?? '');
let lastEmitted = props.modelValue ?? '';

const editor = useEditor({
    extensions: editorExtensions(props.placeholder),
    content: markupToDoc(props.modelValue) as never,
    editorProps: {
        handleKeyDown: (_view, event) => props.singleLine && event.key === 'Enter',
        attributes: { 'aria-label': props.label || 'Content', 'aria-multiline': 'true', class: 'rich-content focus:outline-none' },
    },
    onUpdate({ editor }) {
        const markup = docToMarkup(editor.getJSON() as DocNode);
        lastEmitted = markup;
        source.value = markup;
        emit('update:modelValue', markup);
    },
});

// External changes (form reset, restoring a version) replace the document.
watch(
    () => props.modelValue,
    (value) => {
        if ((value ?? '') === lastEmitted) return;
        lastEmitted = value ?? '';
        source.value = lastEmitted;
        issues.value = visualEditingIssues(lastEmitted);
        // Forms usually fill their fields after mounting, so this is where unsafe content is caught too.
        sourceMode.value = issues.value.length > 0;
        editor.value?.commands.setContent(markupToDoc(lastEmitted) as never, { emitUpdate: false });
    },
);

const onSourceInput = () => {
    lastEmitted = source.value;
    emit('update:modelValue', source.value);
};

const showSource = () => {
    // Show exactly what would be stored right now.
    source.value = lastEmitted;
    sourceMode.value = true;
};

const showVisual = () => {
    issues.value = visualEditingIssues(source.value);
    editor.value?.commands.setContent(markupToDoc(source.value) as never, { emitUpdate: false });
    sourceMode.value = false;
};

onBeforeUnmount(() => editor.value?.destroy());

// --- Toolbar state ---
const is = (name: string, attrs?: Record<string, unknown>) => !!editor.value?.isActive(name, attrs);
const chain = () => editor.value!.chain().focus();

const blockType = computed({
    get: () => {
        for (const level of [2, 3, 4]) if (is('heading', { level })) return `h${level}`;
        return 'p';
    },
    set: (value: string) => {
        if (value === 'p') chain().setParagraph().run();
        else
            chain()
                .setHeading({ level: Number(value[1]) as 2 | 3 | 4 })
                .run();
    },
});

const textSize = computed({
    get: () => (editor.value?.getAttributes('textSize').size as string | undefined) ?? '',
    set: (value: string) => (value ? chain().setTextSize(value).run() : chain().unsetTextSize().run()),
});

const alignment = (value: 'left' | 'center' | 'right') => chain().setTextAlign(value).run();

const symbolsOpen = ref(false);

// --- Links, tooltips, embeds ---
const dialogOpen = ref(false);
const dialogMode = ref<EntityMode>('link');
const initialUrl = ref('');

const openDialog = (mode: EntityMode) => {
    dialogMode.value = mode;
    initialUrl.value = mode === 'link' ? ((editor.value?.getAttributes('link').href as string | undefined) ?? '') : '';
    dialogOpen.value = true;
};

const titleFor = (kind: EntityKind, slug: string) => {
    const list = kind === 'section' ? sectionList.value : kind === 'page' ? pageList.value : indexList.value;
    return list.find((e) => e.slug === slug)?.title ?? slug;
};

/** Apply a mark to the selection, or insert the entity's title carrying that mark if nothing is selected. */
const applyMark = (name: string, attrs: Record<string, unknown>, fallbackText: string) => {
    const ed = editor.value!;
    if (ed.state.selection.empty && !ed.isActive(name)) {
        chain()
            .insertContent({ type: 'text', text: fallbackText, marks: [{ type: name, attrs }] })
            .run();
        return;
    }
    chain().extendMarkRange(name).setMark(name, attrs).run();
};

const onSelect = ({ kind, value }: { kind: EntityKind; value: string }) => {
    if (dialogMode.value === 'embed') {
        chain()
            .insertContent({ type: kind === 'section' ? 'sectionEmbed' : 'indexEmbed', attrs: { slug: value } })
            .run();
    } else if (dialogMode.value === 'tooltip') {
        applyMark('indexTooltip', { slug: value }, titleFor('index', value));
    } else if (kind === 'url') {
        applyMark('link', { href: value }, value);
    } else {
        applyMark(kind === 'section' ? 'sectionLink' : 'pageLink', { slug: value }, titleFor(kind, value));
    }
};

const LINK_MARKS = ['link', 'sectionLink', 'pageLink', 'indexTooltip'];

const removeLink = () => {
    let c = chain();
    for (const name of LINK_MARKS) if (is(name)) c = c.extendMarkRange(name).unsetMark(name);
    c.run();
};

const onKeydown = (event: KeyboardEvent) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        openDialog('link');
    }
};

const clearFormatting = () => chain().unsetAllMarks().run();

const symbolLabel = (tag: string) => tag.replace(/([a-z])([a-z]+)/, (_, a, b) => a.toUpperCase() + b);
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex items-end justify-between gap-2">
            <Label v-if="label">{{ label }}</Label>
            <div class="ml-auto inline-flex rounded-md border p-0.5 text-xs" role="group" aria-label="Editor mode">
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded px-2 py-1"
                    :class="!sourceMode ? 'bg-primary text-primary-foreground' : 'hover:bg-accent'"
                    :aria-pressed="!sourceMode"
                    @click="showVisual"
                >
                    <FileText class="h-3.5 w-3.5" /> Visual
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded px-2 py-1"
                    :class="sourceMode ? 'bg-primary text-primary-foreground' : 'hover:bg-accent'"
                    :aria-pressed="sourceMode"
                    @click="showSource"
                >
                    <Code2 class="h-3.5 w-3.5" /> Source
                </button>
            </div>
        </div>

        <Alert v-if="issues.length && sourceMode" variant="destructive">
            <AlertDescription>
                <p class="font-medium">This content can't be opened in the visual editor without changing it, so it's shown as source.</p>
                <ul class="mt-1 list-disc pl-5 text-xs">
                    <li v-for="issue in issues" :key="issue">{{ issue }}</li>
                </ul>
                <p class="mt-1 text-xs">Fix the markup below, then switch to Visual.</p>
            </AlertDescription>
        </Alert>

        <div v-if="editor" class="overflow-hidden rounded-md border bg-background" @keydown="onKeydown">
            <template v-if="!sourceMode">
                <div class="flex flex-wrap items-center gap-0.5 border-b bg-muted/40 p-1" role="toolbar" aria-label="Formatting">
                    <ToolbarButton label="Undo" shortcut="Ctrl+Z" :disabled="!editor.can().undo()" @click="chain().undo().run()"
                        ><Undo2 class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Redo" shortcut="Ctrl+Shift+Z" :disabled="!editor.can().redo()" @click="chain().redo().run()"
                        ><Redo2 class="h-4 w-4"
                    /></ToolbarButton>
                    <span class="mx-1 h-5 w-px bg-border" />

                    <select v-if="!singleLine" v-model="blockType" aria-label="Paragraph style" class="h-8 rounded border bg-background px-1 text-sm">
                        <option value="p">Paragraph</option>
                        <option value="h2">Heading 2</option>
                        <option value="h3">Heading 3</option>
                        <option value="h4">Heading 4</option>
                    </select>
                    <select v-model="textSize" aria-label="Text size" class="h-8 rounded border bg-background px-1 text-sm">
                        <option value="">Normal size</option>
                        <option value="xl">Extra large</option>
                        <option value="lg">Large</option>
                        <option value="sm">Small</option>
                        <option value="xs">Extra small</option>
                    </select>
                    <span class="mx-1 h-5 w-px bg-border" />

                    <ToolbarButton label="Bold" shortcut="Ctrl+B" :active="is('bold')" @click="chain().toggleBold().run()"
                        ><Bold class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Italic" shortcut="Ctrl+I" :active="is('italic')" @click="chain().toggleItalic().run()"
                        ><Italic class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Underline" shortcut="Ctrl+U" :active="is('underline')" @click="chain().toggleUnderline().run()"
                        ><Underline class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Strikethrough" :active="is('strike')" @click="chain().toggleStrike().run()"
                        ><Strikethrough class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Highlight" :active="is('highlight')" @click="chain().toggleHighlight().run()"
                        ><Highlighter class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Clear formatting" @click="clearFormatting"><RemoveFormatting class="h-4 w-4" /></ToolbarButton>
                    <span class="mx-1 h-5 w-px bg-border" />

                    <template v-if="!singleLine">
                        <ToolbarButton label="Bulleted list" :active="is('bulletList')" @click="chain().toggleBulletList().run()"
                            ><List class="h-4 w-4"
                        /></ToolbarButton>
                        <ToolbarButton label="Numbered list" :active="is('orderedList')" @click="chain().toggleOrderedList().run()"
                            ><ListOrdered class="h-4 w-4"
                        /></ToolbarButton>
                        <ToolbarButton label="Quote" :active="is('blockquote')" @click="chain().toggleBlockquote().run()"
                            ><Quote class="h-4 w-4"
                        /></ToolbarButton>
                        <ToolbarButton label="Horizontal line" @click="chain().setHorizontalRule().run()"><Minus class="h-4 w-4" /></ToolbarButton>
                        <ToolbarButton
                            label="Insert table"
                            :active="is('table')"
                            @click="chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()"
                        >
                            <TableIcon class="h-4 w-4" />
                        </ToolbarButton>
                        <span class="mx-1 h-5 w-px bg-border" />

                        <ToolbarButton
                            label="Align left"
                            :active="
                                is('paragraph', { textAlign: 'left' }) ||
                                (!is('paragraph', { textAlign: 'center' }) && !is('paragraph', { textAlign: 'right' }))
                            "
                            @click="alignment('left')"
                            ><AlignLeft class="h-4 w-4"
                        /></ToolbarButton>
                        <ToolbarButton
                            label="Center"
                            :active="is('paragraph', { textAlign: 'center' }) || is('heading', { textAlign: 'center' })"
                            @click="alignment('center')"
                            ><AlignCenter class="h-4 w-4"
                        /></ToolbarButton>
                        <ToolbarButton
                            label="Align right"
                            :active="is('paragraph', { textAlign: 'right' }) || is('heading', { textAlign: 'right' })"
                            @click="alignment('right')"
                            ><AlignRight class="h-4 w-4"
                        /></ToolbarButton>
                        <span class="mx-1 h-5 w-px bg-border" />
                    </template>

                    <ToolbarButton
                        label="Link"
                        shortcut="Ctrl+K"
                        :active="is('link') || is('sectionLink') || is('pageLink')"
                        @click="openDialog('link')"
                        ><Link2 class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Tooltip" :active="is('indexTooltip')" @click="openDialog('tooltip')"
                        ><MessageSquareText class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton v-if="!singleLine" label="Embed section or index" @click="openDialog('embed')"
                        ><FileText class="h-4 w-4"
                    /></ToolbarButton>
                    <ToolbarButton label="Symbols" :active="symbolsOpen" @click="symbolsOpen = !symbolsOpen">
                        <span class="font-[symbolFont] text-lg leading-none">c</span>
                    </ToolbarButton>
                    <ToolbarButton v-if="LINK_MARKS.some((name) => is(name))" label="Remove link" @click="removeLink"
                        ><span class="text-xs">Unlink</span></ToolbarButton
                    >
                </div>

                <div v-if="symbolsOpen" class="flex flex-wrap gap-1 border-b bg-muted/20 p-1" role="group" aria-label="Symbols">
                    <button
                        v-for="tag in SYMBOL_TAGS"
                        :key="tag"
                        type="button"
                        :aria-label="symbolLabel(tag)"
                        :title="symbolLabel(tag)"
                        class="min-w-8 rounded border bg-background px-1 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        @mousedown.prevent
                        @click="chain().insertSymbol(tag).run()"
                    >
                        <component :is="SYMBOL_COMPONENTS[tag]" />
                    </button>
                </div>

                <div v-if="is('table')" class="flex flex-wrap items-center gap-1 border-b bg-muted/20 p-1 text-xs" role="group" aria-label="Table">
                    <span class="px-1 text-muted-foreground">Table:</span>
                    <button type="button" class="rounded border px-2 py-1 hover:bg-accent" @mousedown.prevent @click="chain().addRowAfter().run()">
                        Add row
                    </button>
                    <button type="button" class="rounded border px-2 py-1 hover:bg-accent" @mousedown.prevent @click="chain().addColumnAfter().run()">
                        Add column
                    </button>
                    <button type="button" class="rounded border px-2 py-1 hover:bg-accent" @mousedown.prevent @click="chain().deleteRow().run()">
                        Delete row
                    </button>
                    <button type="button" class="rounded border px-2 py-1 hover:bg-accent" @mousedown.prevent @click="chain().deleteColumn().run()">
                        Delete column
                    </button>
                    <button
                        type="button"
                        class="rounded border border-destructive px-2 py-1 text-destructive hover:bg-destructive/10"
                        @mousedown.prevent
                        @click="chain().deleteTable().run()"
                    >
                        Delete table
                    </button>
                </div>

                <EditorContent :editor="editor" class="rich-content-wrapper" :class="compact ? 'compact' : ''" />
            </template>

            <textarea
                v-else
                v-model="source"
                :aria-label="`${label || 'Content'} (source)`"
                class="block w-full resize-y bg-background p-3 font-mono text-sm focus:outline-none"
                :class="compact ? 'min-h-32' : 'min-h-80'"
                spellcheck="false"
                @input="onSourceInput"
            />
        </div>

        <EntityDialog
            v-model:open="dialogOpen"
            :mode="dialogMode"
            :sections="sectionList"
            :pages="pageList"
            :indices="indexList"
            :initial-url="initialUrl"
            @select="onSelect"
            @remove="removeLink"
        />
    </div>
</template>

<style scoped>
.rich-content-wrapper :deep(.rich-content) {
    min-height: 20rem;
    padding: 0.75rem 1rem;
    line-height: 1.8;
}
.rich-content-wrapper.compact :deep(.rich-content) {
    min-height: 8rem;
}
.rich-content-wrapper :deep(p) {
    margin: 0 0 1rem;
}
.rich-content-wrapper :deep(h2) {
    margin: 1.25rem 0 0.5rem;
    font-size: 1.5rem;
    font-weight: 700;
}
.rich-content-wrapper :deep(h3) {
    margin: 1rem 0 0.5rem;
    font-size: 1.25rem;
    font-weight: 600;
}
.rich-content-wrapper :deep(h4) {
    margin: 0.75rem 0 0.25rem;
    font-size: 1.125rem;
    font-weight: 600;
}
.rich-content-wrapper :deep(ul) {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
    list-style: disc;
}
.rich-content-wrapper :deep(ol) {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
    list-style: decimal;
}
.rich-content-wrapper :deep(li > p) {
    margin: 0;
}
.rich-content-wrapper :deep(blockquote) {
    margin: 0.75rem 0;
    padding: 0.25rem 0 0.25rem 1rem;
    border-left: 4px solid color-mix(in srgb, currentColor 30%, transparent);
    font-style: italic;
}
.rich-content-wrapper :deep(hr) {
    margin: 1rem 0;
    border-color: color-mix(in srgb, currentColor 30%, transparent);
}
.rich-content-wrapper :deep(table) {
    width: 100%;
    margin: 0.75rem 0;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.rich-content-wrapper :deep(th),
.rich-content-wrapper :deep(td) {
    border: 1px solid color-mix(in srgb, currentColor 25%, transparent);
    padding: 0.25rem 0.5rem;
    vertical-align: top;
    min-width: 3rem;
}
.rich-content-wrapper :deep(th) {
    background: color-mix(in srgb, currentColor 8%, transparent);
    text-align: left;
}
.rich-content-wrapper :deep(.selectedCell) {
    background: color-mix(in srgb, var(--color-primary, #888) 20%, transparent);
}
.rich-content-wrapper :deep(mark) {
    border-radius: 0.25rem;
    background: rgb(253 224 71 / 0.5);
    padding: 0 0.125rem;
}
.rich-content-wrapper :deep(.is-editor-empty:first-child::before) {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
    color: var(--color-muted-foreground, #888);
}
.rich-content-wrapper :deep(.ProseMirror-selectednode) {
    outline: 2px solid var(--color-primary, #888);
}
</style>

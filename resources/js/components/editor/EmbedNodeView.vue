<script setup lang="ts">
import type { LinkableEntity } from '@/types/content';
import { NodeViewWrapper } from '@tiptap/vue-3';
import { BookOpen, ListTree } from 'lucide-vue-next';
import { computed, inject, type Ref } from 'vue';

const props = defineProps<{ node: { type: { name: string }; attrs: { slug: string } }; selected: boolean }>();

const entities = inject<{ sections: Ref<LinkableEntity[]>; indices: Ref<LinkableEntity[]> } | null>('editorEntities', null);

const isSection = computed(() => props.node.type.name === 'sectionEmbed');
const title = computed(() => {
    const list = (isSection.value ? entities?.sections.value : entities?.indices.value) ?? [];
    return list.find((e) => e.slug === props.node.attrs.slug)?.title ?? props.node.attrs.slug;
});
</script>

<template>
    <NodeViewWrapper>
        <div
            :class="[
                'my-2 flex items-center gap-2 rounded border border-dashed bg-muted/40 p-2 text-sm',
                selected ? 'ring-2 ring-primary' : 'border-border',
            ]"
            contenteditable="false"
            data-drag-handle
        >
            <component :is="isSection ? BookOpen : ListTree" class="h-4 w-4 shrink-0 text-primary" />
            <span class="text-muted-foreground">{{ isSection ? 'Section' : 'Index' }}</span>
            <span class="font-medium">{{ title }}</span>
        </div>
    </NodeViewWrapper>
</template>

<script setup lang="ts">
import { SYMBOL_COMPONENTS } from '@/lib/symbol-components';
import { NodeViewWrapper } from '@tiptap/vue-3';

defineProps<{ node: { attrs: { type: string } }; selected: boolean }>();
</script>

<template>
    <NodeViewWrapper as="span" class="inline">
        <span :class="['inline-block align-middle', selected ? 'rounded ring-2 ring-primary' : '']">
            <component :is="SYMBOL_COMPONENTS[node.attrs.type]" />
        </span>
    </NodeViewWrapper>
</template>

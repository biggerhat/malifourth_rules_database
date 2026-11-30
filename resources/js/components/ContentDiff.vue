<script setup lang="ts">
import { diffMarkup, summarize } from '@/lib/diff';
import { computed } from 'vue';

const props = defineProps<{ before: string | null; after: string }>();

const parts = computed(() => diffMarkup(props.before, props.after));
const summary = computed(() => summarize(parts.value));
const tagLabel = (text: string) => (/^<br/i.test(text) ? '↵' : text);
</script>

<template>
    <div>
        <p class="mb-1 text-xs text-muted-foreground">
            <span class="text-green-700 dark:text-green-400">+{{ summary.added }} words</span>
            <span class="mx-1">·</span>
            <span class="text-red-700 dark:text-red-400">−{{ summary.removed }} words</span>
        </p>
        <div class="rounded border bg-background p-3 leading-7 break-words whitespace-pre-wrap" aria-label="Changes">
            <template v-for="(part, i) in parts" :key="i">
                <template v-if="part.kind === 'same'">
                    <span v-if="!part.tag">{{ part.text }}</span>
                    <code v-else class="mx-0.5 rounded bg-muted px-1 text-xs text-muted-foreground">{{ tagLabel(part.text) }}</code>
                </template>
                <ins
                    v-else-if="part.kind === 'add'"
                    class="rounded bg-green-100 text-green-900 no-underline dark:bg-green-500/20 dark:text-green-100"
                    :class="part.tag ? 'mx-0.5 px-1 font-mono text-xs' : ''"
                    ><span class="sr-only">added: </span>{{ part.tag ? tagLabel(part.text) : part.text }}</ins
                >
                <del
                    v-else
                    class="rounded bg-red-100 text-red-900 line-through dark:bg-red-500/20 dark:text-red-100"
                    :class="part.tag ? 'mx-0.5 px-1 font-mono text-xs' : ''"
                    ><span class="sr-only">removed: </span>{{ part.tag ? tagLabel(part.text) : part.text }}</del
                >
            </template>
            <span v-if="!parts.length" class="text-muted-foreground">(empty)</span>
        </div>
    </div>
</template>

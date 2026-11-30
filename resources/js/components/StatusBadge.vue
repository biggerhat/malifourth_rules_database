<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: 'pending' | 'rejected' | 'approved' | 'published' | 'draft' | string }>();

const config = computed(
    () =>
        ({
            pending: { label: 'Needs review', class: 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200' },
            rejected: { label: 'Changes requested', class: 'bg-red-100 text-red-900 dark:bg-red-500/20 dark:text-red-200' },
            approved: { label: 'Ready to publish', class: 'bg-green-100 text-green-900 dark:bg-green-500/20 dark:text-green-200' },
            published: { label: 'Published', class: 'bg-blue-100 text-blue-900 dark:bg-blue-500/20 dark:text-blue-200' },
            draft: { label: 'Draft', class: 'bg-muted text-muted-foreground' },
        })[props.status] ?? { label: props.status, class: 'bg-muted text-muted-foreground' },
);
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap" :class="config.class">{{
        config.label
    }}</span>
</template>

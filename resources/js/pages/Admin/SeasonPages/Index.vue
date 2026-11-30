<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';

const extraColumns: ColumnDef<any>[] = [
    {
        accessorFn: (row) => row.season?.title ?? '',
        id: 'season',
        header: () => h('div', {}, 'Season'),
        cell: ({ row }) => h('div', {}, row.original.season?.title),
    },
    {
        accessorKey: 'sort_order',
        header: () => h('div', { class: 'text-center' }, 'Sort Order'),
        cell: ({ row }) => h('div', { class: 'text-center' }, row.getValue('sort_order')),
    },
];

defineProps<{
    seasonPages: any[];
}>();
</script>

<template>
    <ContentIndex
        title="Season Pages"
        label="Season Page"
        title-header="Title"
        :items="seasonPages"
        model="season_page"
        routes="admin.season-pages"
        :extra-columns="extraColumns"
    />
</template>

<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';

const extraColumns: ColumnDef<any>[] = [
    {
        accessorKey: 'suit',
        header: () => h('div', {}, 'Suit'),
        cell: ({ row }) => h('div', { class: 'capitalize' }, (row.getValue('suit') as string | null) ?? '-'),
    },
    {
        accessorFn: (row) => row.season?.title ?? '',
        id: 'season',
        header: () => h('div', {}, 'Season'),
        cell: ({ row }) => h('div', {}, row.original.season?.title),
    },
];

defineProps<{
    strategies: any[];
}>();
</script>

<template>
    <ContentIndex title="Strategies" label="Strategy" :items="strategies" model="strategy" routes="admin.strategies" :extra-columns="extraColumns" />
</template>

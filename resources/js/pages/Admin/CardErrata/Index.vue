<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import CardErrataView from '@/pages/Errata/CardErrata/CardErrataView.vue';

const extraColumns: ColumnDef<any>[] = [
    {
        accessorKey: 'faction',
        header: () => h('div', {}, 'Faction'),
        cell: ({ row }) => h('div', { class: 'capitalize' }, String(row.getValue('faction')).replace(/_/g, ' ')),
    },
    {
        accessorFn: (row) => row.entries?.length ?? 0,
        id: 'entries',
        enableGlobalFilter: false,
        header: () => h('div', { class: 'text-center' }, 'Errata Entries'),
        cell: ({ row }) => h('div', { class: 'text-center' }, row.original.entries?.length ?? 0),
    },
];

defineProps<{
    cardErratas: any[];
}>();
</script>

<template>
    <ContentIndex
        title="Card Errata"
        label="Card Errata"
        title-header="Card"
        title-key="card_name"
        :items="cardErratas"
        model="card_errata"
        routes="admin.card-errata"
        :extra-columns="extraColumns"
        :view-component="CardErrataView"
    />
</template>

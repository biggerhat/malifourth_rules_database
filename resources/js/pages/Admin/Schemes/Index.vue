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
];

defineProps<{
    schemes: any[];
}>();
</script>

<template>
    <ContentIndex title="Schemes" label="Scheme" :items="schemes" model="scheme" routes="admin.schemes" :extra-columns="extraColumns" />
</template>

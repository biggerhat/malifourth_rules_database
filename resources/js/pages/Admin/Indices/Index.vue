<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import IndexView from '@/pages/Rules/IndexView.vue';

const extraColumns: ColumnDef<any>[] = [
    {
        accessorKey: 'type',
        header: () => h('div', {}, 'Type'),
        cell: ({ row }) => h('div', {}, row.getValue('type')),
    },
];

defineProps<{
    indices: any[];
}>();
</script>

<template>
    <ContentIndex
        title="Indices"
        label="Index"
        :items="indices"
        model="index"
        routes="admin.indices"
        :extra-columns="extraColumns"
        :view-component="IndexView"
    />
</template>

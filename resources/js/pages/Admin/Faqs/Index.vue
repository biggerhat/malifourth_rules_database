<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import FaqView from '@/pages/Rules/FaqView.vue';

const extraColumns: ColumnDef<any>[] = [
    {
        accessorKey: 'category',
        header: () => h('div', {}, 'Category'),
        cell: ({ row }) => h('div', {}, row.getValue('category')),
    },
];

defineProps<{
    faqs: any[];
}>();
</script>

<template>
    <ContentIndex
        title="FAQs"
        label="FAQ"
        title-header="Question"
        :items="faqs"
        model="faq"
        routes="admin.faqs"
        :extra-columns="extraColumns"
        :view-component="FaqView"
        delete-published
    />
</template>

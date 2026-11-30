<script setup lang="ts">
import AdminActions from '@/components/AdminActions.vue';
import AdminInternalNotes from '@/components/AdminInternalNotes.vue';
import BulkActionBar from '@/components/BulkActionBar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { hasPermission } from '@/composables/hasPermission';
import { contentStatus, STATUS_FILTERS, type ContentStatus } from '@/lib/review-status';
import { valueUpdater } from '@/lib/utils';
import { Head, router } from '@inertiajs/vue3';
import { FlexRender, getCoreRowModel, getFilteredRowModel, getPaginationRowModel, useVueTable, type ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref, type Component } from 'vue';

/**
 * The admin list for any versioned content type: search, status filter, bulk approve/publish/delete,
 * and per-row actions. Type-specific columns are passed in; everything else is shared.
 */
const props = withDefaults(
    defineProps<{
        /** Plural page title, e.g. "Pages". */
        title: string;
        /** Singular name, used for the title column header and the create button, e.g. "Page". */
        label: string;
        items: any[];
        /** Snake-case model name used by permissions and bulk actions, e.g. "card_errata". */
        model: string;
        /** Route name prefix, e.g. "admin.card-errata". */
        routes: string;
        /** Column holding the display title. */
        titleKey?: string;
        titleHeader?: string;
        /** Columns shown between the title and the batch. */
        extraColumns?: ColumnDef<any>[];
        /** Component used to preview a row in the drawer. */
        viewComponent?: Component | null;
        /** Published items can't be deleted unless this is set (FAQs). */
        deletePublished?: boolean;
        createLabel?: string;
    }>(),
    { titleKey: 'title', titleHeader: undefined, extraColumns: () => [], viewComponent: null, deletePublished: false, createLabel: undefined },
);

const columns = computed<ColumnDef<any>[]>(() => [
    {
        id: 'select',
        header: ({ table }) =>
            h(Checkbox, {
                modelValue: table.getIsAllPageRowsSelected() || (table.getIsSomePageRowsSelected() && 'indeterminate'),
                'onUpdate:modelValue': (value: boolean | 'indeterminate') => table.toggleAllPageRowsSelected(!!value),
                'aria-label': 'Select all',
            }),
        cell: ({ row }) =>
            h(Checkbox, {
                modelValue: row.getIsSelected(),
                'onUpdate:modelValue': (value: boolean | 'indeterminate') => row.toggleSelected(!!value),
                'aria-label': `Select ${row.original[props.titleKey]}`,
            }),
        enableGlobalFilter: false,
    },
    {
        accessorKey: props.titleKey,
        header: () => h('div', {}, props.titleHeader ?? props.label),
        cell: ({ row }) => {
            const item = row.original;
            const title = row.getValue(props.titleKey) as string;

            return h(
                'div',
                {},
                item.internal_notes ? h(AdminInternalNotes, { title: item[props.titleKey], internal_note: item.internal_notes }) : title,
            );
        },
    },
    ...props.extraColumns,
    {
        accessorFn: (row) => row.batch?.title ?? '',
        id: 'batch',
        header: () => h('div', {}, 'Batch'),
        cell: ({ row }) => h('div', {}, row.original.batch?.title),
    },
    {
        id: 'status',
        accessorFn: (row) => contentStatus(row),
        enableGlobalFilter: false,
        header: () => h('div', {}, 'Status'),
        cell: ({ row }) => {
            const status = contentStatus(row.original);
            const reason = status === 'rejected' ? row.original.approval?.rejection_reason : null;

            return h('div', { title: reason ?? undefined }, h(StatusBadge, { status }));
        },
    },
    {
        id: 'actions',
        enableHiding: false,
        enableGlobalFilter: false,
        header: () => h('div', {}, 'Actions'),
        cell: ({ row }) => {
            const item = row.original;
            const slug = item.slug;
            const approvable = item.approval && !item.approval.approved_at;

            return h(
                'div',
                { class: 'relative' },
                h(AdminActions, {
                    name: item[props.titleKey],
                    modelName: props.model,
                    viewRoute: route(`${props.routes}.view`, slug),
                    viewComponent: props.viewComponent as never,
                    editRoute: route(`${props.routes}.edit`, slug),
                    deleteRoute: item.published_at && !props.deletePublished ? null : route(`${props.routes}.delete`, slug),
                    approvalRoute: approvable ? route('admin.approvals.update', item.approval.id) : null,
                    publishRoute: item.approval?.approved_at && !item.published_at ? route(`${props.routes}.publish`, slug) : null,
                }),
            );
        },
    },
]);

const globalFilter = ref('');
const statusFilter = ref<ContentStatus | 'all'>('all');
const rowSelection = ref({});

const rows = computed(() => (statusFilter.value === 'all' ? props.items : props.items.filter((item) => contentStatus(item) === statusFilter.value)));

const table = useVueTable({
    get data() {
        return rows.value;
    },
    get columns() {
        return columns.value;
    },
    getRowId: (row) => String(row.id),
    getCoreRowModel: getCoreRowModel(),
    getPaginationRowModel: getPaginationRowModel(),
    getFilteredRowModel: getFilteredRowModel(),
    globalFilterFn: 'includesString',
    enableRowSelection: true,
    onRowSelectionChange: (updaterOrValue) => valueUpdater(updaterOrValue, rowSelection),
    state: {
        get globalFilter() {
            return globalFilter.value;
        },
        get rowSelection() {
            return rowSelection.value;
        },
    },
});

// Row ids are the item ids, so selection survives searching and filtering.
const selectedIds = computed(() => Object.keys(rowSelection.value).map(Number));
const clearSelection = () => (rowSelection.value = {});
const bulk = (action: string) => route(`${props.routes}.bulk-${action}`);
</script>

<template>
    <Head :title="`${title} - Admin`" />

    <div class="container mx-auto mt-6">
        <div class="flex flex-wrap items-center justify-between gap-2 py-4">
            <div class="flex flex-wrap items-center gap-2">
                <Input class="w-64 max-w-sm" placeholder="Search..." aria-label="Search" v-model="globalFilter" />
                <select v-model="statusFilter" aria-label="Filter by status" class="h-9 rounded-md border bg-background px-2 text-sm">
                    <option v-for="filter in STATUS_FILTERS" :key="filter.value" :value="filter.value">{{ filter.label }}</option>
                </select>
            </div>
            <div class="flex gap-1">
                <slot name="actions" />
                <Button v-if="hasPermission(`add_${model}`)" @click="router.get(route(`${routes}.create`))">
                    {{ createLabel ?? `Create New ${label}` }}
                </Button>
            </div>
        </div>
        <BulkActionBar
            v-if="selectedIds.length > 0"
            :selected-count="selectedIds.length"
            :selected-ids="selectedIds"
            :model-name="model"
            :bulk-approve-route="bulk('approve')"
            :bulk-publish-route="bulk('publish')"
            :bulk-delete-route="bulk('delete')"
            class="mb-4"
            @clear="clearSelection"
        />
        <div class="rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id">
                        <TableHead v-for="header in headerGroup.headers" :key="header.id">
                            <FlexRender v-if="!header.isPlaceholder" :render="header.column.columnDef.header" :props="header.getContext()" />
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="table.getRowModel().rows?.length">
                        <TableRow v-for="row in table.getRowModel().rows" :key="row.id" :data-state="row.getIsSelected() ? 'selected' : undefined">
                            <TableCell v-for="cell in row.getVisibleCells()" :key="cell.id">
                                <FlexRender :render="cell.column.columnDef.cell" :props="cell.getContext()" />
                            </TableCell>
                        </TableRow>
                    </template>
                    <TableRow v-else>
                        <TableCell :colspan="columns.length" class="h-24 text-center"> No results. </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <div class="flex items-center justify-end space-x-2 py-4">
            <Button variant="outline" size="sm" :disabled="!table.getCanPreviousPage()" @click="table.previousPage()"> Previous </Button>
            <Button variant="outline" size="sm" :disabled="!table.getCanNextPage()" @click="table.nextPage()"> Next </Button>
        </div>
    </div>
</template>

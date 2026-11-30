<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import PageContent from '@/components/PageContent.vue';
import { Button } from '@/components/ui/button';
import { hasPermission } from '@/composables/hasPermission';
import { router } from '@inertiajs/vue3';

defineProps<{
    pages: any[];
}>();
</script>

<template>
    <ContentIndex title="Pages" label="Page" :items="pages" model="page" routes="admin.pages" :view-component="PageContent">
        <template #actions>
            <Button v-if="hasPermission('edit_page')" variant="outline" @click="router.get(route('admin.pages.order.index'))">Set Page Order</Button>
        </template>
    </ContentIndex>
</template>

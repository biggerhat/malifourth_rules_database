<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import ErrataView from '@/pages/Errata/ErrataView.vue';

defineProps<{
    errataItems: any[];
}>();
</script>

<template>
    <ContentIndex
        title="Errata"
        label="Errata"
        title-header="Title"
        :items="errataItems"
        model="errata"
        routes="admin.errata"
        :view-component="ErrataView"
    />
</template>

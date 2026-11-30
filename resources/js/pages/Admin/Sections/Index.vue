<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';
import SectionView from '@/pages/Rules/SectionView.vue';

defineProps<{
    sections: any[];
}>();
</script>

<template>
    <ContentIndex title="Sections" label="Section" :items="sections" model="section" routes="admin.sections" :view-component="SectionView" />
</template>

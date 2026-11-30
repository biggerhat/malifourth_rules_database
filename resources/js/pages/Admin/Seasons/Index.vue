<script setup lang="ts">
import ContentIndex from '@/components/admin/ContentIndex.vue';

defineProps<{
    seasons: any[];
}>();
</script>

<template>
    <ContentIndex title="Seasons" label="Season" :items="seasons" model="season" routes="admin.seasons" />
</template>

<script setup lang="ts">
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { MessageSquareWarning } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    // The `rejectedBy` relation serialises over the `rejected_by` column, so it is the user when loaded and an id otherwise.
    approval?: { rejected_at?: string | null; rejection_reason?: string | null; rejected_by?: { name: string } | number | null } | null;
}>();

const reviewer = computed(() => (typeof props.approval?.rejected_by === 'object' ? props.approval.rejected_by?.name : null));
</script>

<template>
    <Alert v-if="approval?.rejected_at" variant="destructive" class="mb-4">
        <MessageSquareWarning class="h-4 w-4" />
        <AlertTitle>Changes requested{{ reviewer ? ` by ${reviewer}` : '' }}</AlertTitle>
        <AlertDescription class="whitespace-pre-line">{{ approval.rejection_reason }}</AlertDescription>
    </Alert>
</template>

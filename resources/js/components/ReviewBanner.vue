<script setup lang="ts">
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { MessageSquareWarning } from 'lucide-vue-next';

defineProps<{
    approval?: {
        rejected_at?: string | null;
        rejection_reason?: string | null;
        rejected_by_user?: { name: string } | null;
        rejectedBy?: { name: string } | null;
    } | null;
}>();
</script>

<template>
    <Alert v-if="approval?.rejected_at" variant="destructive" class="mb-4">
        <MessageSquareWarning class="h-4 w-4" />
        <AlertTitle
            >Changes requested{{
                (approval.rejectedBy ?? approval.rejected_by_user)?.name ? ` by ${(approval.rejectedBy ?? approval.rejected_by_user)?.name}` : ''
            }}</AlertTitle
        >
        <AlertDescription class="whitespace-pre-line">{{ approval.rejection_reason }}</AlertDescription>
    </Alert>
</template>

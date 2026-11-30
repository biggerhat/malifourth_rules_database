<script setup lang="ts">
import ContentDiff from '@/components/ContentDiff.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import type { VersionChange } from '@/types/review';
import { Link } from '@inertiajs/vue3';

defineProps<{
    currentVersionUrl: string;
    /** Readable-text differences between this version and the current one (see VersionDiff). */
    changes?: VersionChange[];
}>();
</script>

<template>
    <Alert variant="destructive" class="print:hidden">
        <AlertDescription class="block">
            <p>
                You are viewing an older version of this content.
                <Link :href="currentVersionUrl" class="ml-1 font-medium underline">View the current version &rarr;</Link>
            </p>
            <details class="mt-2 text-foreground">
                <summary class="cursor-pointer text-sm font-medium">What changed since this version</summary>
                <div class="mt-2 space-y-3">
                    <p v-if="!changes?.length" class="text-sm">No wording changes. The differences are formatting, links or images.</p>
                    <div v-for="change in changes" :key="change.key">
                        <h3 class="mb-1 text-sm font-semibold">{{ change.label }}</h3>
                        <ContentDiff :before="change.before" :after="change.after" />
                    </div>
                    <p v-if="changes?.length" class="text-xs text-muted-foreground">
                        <ins class="rounded bg-green-100 px-1 no-underline dark:bg-green-500/20">Green</ins> was added in the current version;
                        <del class="rounded bg-red-100 px-1 dark:bg-red-500/20">red</del> was removed.
                    </p>
                </div>
            </details>
        </AlertDescription>
    </Alert>
</template>

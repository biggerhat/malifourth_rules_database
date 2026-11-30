<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { RichContentEditor } from '@/components/editor';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { LinkableEntity } from '@/types/content';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';

/** The Notes tab shared by every content form: change notes (shown for edits of published content) and internal notes. */
const props = withDefaults(
    defineProps<{
        form: InertiaForm<any>;
        existing?: Record<string, any> | null;
        indices?: LinkableEntity[] | Record<string, any>;
        pages?: LinkableEntity[] | Record<string, any>;
        sections?: LinkableEntity[] | Record<string, any>;
    }>(),
    { existing: null, indices: () => [], pages: () => [], sections: () => [] },
);

const showChangeNotes = computed(() => !!(props.existing?.published_at || props.existing?.approval?.change_notes));
const list = (value: unknown) => (Array.isArray(value) ? (value as LinkableEntity[]) : (Object.values(value ?? {}) as LinkableEntity[]));
</script>

<template>
    <!-- eslint-disable vue/no-mutating-props -- the Inertia form object is deliberately shared with the page that owns it -->
    <div class="grid w-full items-center gap-4 pt-4">
        <div v-if="showChangeNotes" class="flex flex-col space-y-1.5">
            <RichContentEditor
                v-model="form.change_notes"
                label="Change Notes"
                compact
                :indices="list(indices)"
                :sections="list(sections)"
                :pages="list(pages)"
            />
            <InputError :message="form.errors.change_notes" />
        </div>
        <div class="flex flex-col space-y-1.5">
            <Label for="internal_notes">Internal Notes</Label>
            <Textarea class="min-h-48" id="internal_notes" v-model="form.internal_notes" placeholder="Add Internal Notes" />
            <InputError :message="form.errors.internal_notes" />
        </div>
    </div>
</template>

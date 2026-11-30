import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { reactive } from 'vue';
import NotesFields from './NotesFields.vue';

const mountNotes = (existing: Record<string, unknown> | null) =>
    mount(NotesFields, { props: { form: reactive({ change_notes: '', internal_notes: '', errors: {} }) as never, existing } });

describe('NotesFields', () => {
    it('always offers internal notes', async () => {
        const wrapper = mountNotes(null);
        await flushPromises();

        expect(wrapper.find('textarea').exists()).toBe(true);
        expect(wrapper.text()).not.toContain('Change Notes');
    });

    it('offers change notes when editing published content or when notes already exist', async () => {
        expect(mountNotes({ published_at: '2026-01-01' }).text()).toContain('Change Notes');
        expect(mountNotes({ approval: { change_notes: 'Reworded' } }).text()).toContain('Change Notes');
        expect(mountNotes({ published_at: null, approval: null }).text()).not.toContain('Change Notes');
    });
});

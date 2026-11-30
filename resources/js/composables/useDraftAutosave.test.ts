import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick, reactive } from 'vue';
import { useDraftAutosave } from './useDraftAutosave';

describe('useDraftAutosave', () => {
    beforeEach(() => {
        localStorage.clear();
        vi.useFakeTimers();
    });
    afterEach(() => vi.useRealTimers());

    it('stores edits after a pause and offers them next time', async () => {
        const form = reactive({ title: 'A', content: 'x' });
        const first = useDraftAutosave('page:1', form, ['title', 'content']);
        first.start();

        form.content = 'edited';
        await nextTick();
        vi.advanceTimersByTime(900);

        const fresh = reactive({ title: 'A', content: 'x' });
        const second = useDraftAutosave('page:1', fresh, ['title', 'content']);
        second.start();

        expect(second.available.value?.values).toEqual({ title: 'A', content: 'edited' });
        second.restore();
        expect(fresh.content).toBe('edited');
        expect(second.available.value).toBeNull();
    });

    it('does not store or offer an untouched form', async () => {
        const form = reactive({ title: 'A', content: 'x' });
        const draft = useDraftAutosave('page:2', form, ['title', 'content']);
        draft.start();
        form.content = 'edited';
        await nextTick();
        form.content = 'x';
        await nextTick();
        vi.advanceTimersByTime(900);

        expect(localStorage.getItem('draft:page:2')).toBeNull();
    });

    it('clears the stored draft after a successful save', async () => {
        const form = reactive({ title: 'A', content: 'x' });
        const draft = useDraftAutosave('page:3', form, ['title', 'content']);
        draft.start();
        form.content = 'edited';
        await nextTick();
        vi.advanceTimersByTime(900);
        expect(localStorage.getItem('draft:page:3')).not.toBeNull();

        draft.clear();
        expect(localStorage.getItem('draft:page:3')).toBeNull();
    });
});

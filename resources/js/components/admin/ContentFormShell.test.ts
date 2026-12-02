import { flushPromises, mount } from '@vue/test-utils';
import { afterAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { markRaw, reactive, ref } from 'vue';
import ContentFormShell from './ContentFormShell.vue';

vi.mock('@/composables/hasPermission', () => ({ hasPermission: () => true }));
vi.mock('@/composables/useUnsavedChangesWarning', () => ({ useUnsavedChangesWarning: () => ({ markSubmitting: vi.fn() }) }));

const makeForm = (overrides = {}) =>
    reactive({ batch_id: null, approve_directly: false, publish_directly: false, errors: {}, post: vi.fn(), ...overrides });

const mountShell = (props = {}, slots = {}) =>
    mount(ContentFormShell, {
        props: { label: 'Season', model: 'season', form: makeForm() as never, submitUrl: '/admin/seasons/store', ...props },
        slots: { default: '<input class="field" />', ...slots },
        global: { stubs: { Drawer: false } },
    });

beforeEach(() => {
    vi.stubGlobal('route', (name: string) => `/${name}`);
    // The drawer library measures the viewport.
    vi.stubGlobal('matchMedia', (query: string) => ({
        matches: false,
        media: query,
        addEventListener: () => {},
        removeEventListener: () => {},
        addListener: () => {},
        removeListener: () => {},
    }));
});

// vaul-vue (the drawer) schedules a 200ms timer that touches `document`; let it fire while jsdom
// is still alive, or it surfaces as an unhandled "document is not defined" after teardown on slow CI.
afterAll(() => new Promise((resolve) => setTimeout(resolve, 300)));

describe('ContentFormShell', () => {
    it('shows the new-item warning only when creating', async () => {
        expect(mountShell().text()).toContain('Make sure you want an entirely NEW Season.');
        expect(mountShell({ existing: { slug: 'x' } }).text()).not.toContain('entirely NEW');
        expect(mountShell({ newWarning: 'Custom one.', editWarning: 'Custom two.' }).text()).toContain('Custom two.');
    });

    it('labels the submit button for create and update', () => {
        expect(mountShell().text()).toContain('Create Season');
        expect(mountShell({ existing: { slug: 'x' } }).text()).toContain('Update Season');
    });

    it('renders the fields and footer actions slots', () => {
        const wrapper = mountShell({}, { 'footer-actions': '<button class="preview">Preview</button>' });

        expect(wrapper.find('form .field').exists()).toBe(true);
        expect(wrapper.find('.preview').exists()).toBe(true);
    });

    it('shows the change request from the reviewer', () => {
        const wrapper = mountShell({
            existing: { slug: 'x', approval: { rejected_at: '2026-01-01', rejection_reason: 'Cite a source', rejected_by: { name: 'Sam' } } },
        });

        expect(wrapper.text()).toContain('Changes requested by Sam');
        expect(wrapper.text()).toContain('Cite a source');
    });

    it('offers to restore a local draft', async () => {
        const restore = vi.fn();
        const discard = vi.fn();
        const wrapper = mountShell({ autosave: markRaw({ available: ref({ savedAt: Date.now(), values: {} }), restore, discard, clear: vi.fn() }) });

        const buttons = wrapper.findAll('[role="status"] button');
        await buttons[0].trigger('click');
        await buttons[1].trigger('click');

        expect(restore).toHaveBeenCalledOnce();
        expect(discard).toHaveBeenCalledOnce();
    });

    it('describes what submitting will do, and submits to the given URL', async () => {
        const form = makeForm();
        const wrapper = mount(ContentFormShell, {
            props: { label: 'Season', model: 'season', form: form as never, submitUrl: '/admin/seasons/store' },
            slots: { default: '<input />' },
            attachTo: document.body,
        });

        await wrapper
            .findAll('button')
            .find((b) => b.text() === 'Create Season')!
            .trigger('click');
        await flushPromises();
        expect(document.body.textContent).toContain('Saved as a draft and sent for review.');

        form.approve_directly = true;
        await flushPromises();
        expect(document.body.textContent).toContain('Saved and approved.');

        form.publish_directly = true;
        await flushPromises();
        expect(document.body.textContent).toContain('Saved, approved and published immediately.');

        const submit = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.trim() === 'Submit')!;
        submit.click();
        expect(form.post).toHaveBeenCalledWith('/admin/seasons/store', expect.objectContaining({ onSuccess: expect.any(Function) }));
        wrapper.unmount();
    });
});

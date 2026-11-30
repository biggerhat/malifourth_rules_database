import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@/composables/hasPermission', () => ({ hasPermission: () => true }));
vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    router: { get: vi.fn(), post: vi.fn(), on: () => () => {} },
    usePage: () => ({ props: { auth: { permissions: [] }, workflow: null } }),
}));

const lists = import.meta.glob('./*/Index.vue');
const forms = import.meta.glob('./*/*Form.vue');

// Every admin list and content form should mount without a render error or an unresolved component.
const SKIP = new Set(['./Approvals/Index.vue', './Batches/Index.vue', './Navigation/Index.vue', './Roles/Index.vue', './Users/Index.vue']);
const SKIP_FORMS = new Set(['./Batches/BatchForm.vue', './Navigation/Form.vue', './Roles/RoleForm.vue', './Users/UserForm.vue']);

let errors: unknown[][] = [];

beforeEach(() => {
    errors = [];
    vi.stubGlobal('route', (name: string) => `/${name}`);
    vi.stubGlobal('matchMedia', () => ({
        matches: false,
        addEventListener: () => {},
        removeEventListener: () => {},
        addListener: () => {},
        removeListener: () => {},
    }));
    vi.spyOn(console, 'error').mockImplementation((...args) => void errors.push(args));
    vi.spyOn(console, 'warn').mockImplementation((...args) => void errors.push(args));
});
afterEach(() => vi.restoreAllMocks());

const problems = () => errors.map((e) => String(e[0])).filter((m) => /Failed to resolve|Unhandled|is not defined|Cannot read|Invalid prop/.test(m));

const globalOptions = { components: { Head: { render: () => null } }, stubs: { AdminActions: true, BulkActionBar: true } };

describe('admin content lists', () => {
    for (const [path, load] of Object.entries(lists).filter(([p]) => !SKIP.has(p))) {
        it(`mounts ${path}`, async () => {
            const component = ((await load()) as { default: never }).default;
            const items = [{ id: 1, title: 'A', card_name: 'A', slug: 'a', published_at: null, approval: null, batch: null }];
            const wrapper = mount(component, {
                props: {
                    pages: items,
                    sections: items,
                    indices: items,
                    faqs: items,
                    errataItems: items,
                    schemes: items,
                    strategies: items,
                    seasonPages: items,
                    seasons: items,
                    cardErratas: items,
                },
                global: globalOptions,
            });
            await flushPromises();

            expect(wrapper.find('table').exists()).toBe(true);
            expect(problems()).toEqual([]);
        });
    }
});

describe('admin content forms', () => {
    for (const [path, load] of Object.entries(forms).filter(([p]) => !SKIP_FORMS.has(p))) {
        it(`mounts ${path} for a new item`, async () => {
            const component = ((await load()) as { default: never }).default;
            const wrapper = mount(component, { global: globalOptions });
            await flushPromises();

            expect(wrapper.text()).toContain('Form');
            expect(wrapper.text()).toMatch(/Create .+/);
            expect(problems()).toEqual([]);
        });
    }
});

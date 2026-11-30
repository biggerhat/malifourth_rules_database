import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import ContentIndex from './ContentIndex.vue';

vi.mock('@/composables/hasPermission', () => ({ hasPermission: () => true }));
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { get: vi.fn(), post: vi.fn() } }));

const items = [
    { id: 1, title: 'Movement', slug: 'movement', published_at: '2026-01-01', approval: { id: 11, approved_at: '2026-01-01' } },
    { id: 2, title: 'Charging', slug: 'charging', published_at: null, approval: { id: 12, approved_at: null, rejected_at: null } },
    {
        id: 3,
        title: 'Cover',
        slug: 'cover',
        published_at: null,
        approval: { id: 13, approved_at: null, rejected_at: '2026-02-01', rejection_reason: 'Add source' },
    },
    { id: 4, title: 'Terrain', slug: 'terrain', published_at: null, approval: { id: 14, approved_at: '2026-02-02' } },
];

const mountIndex = (props = {}) =>
    mount(ContentIndex, {
        props: { title: 'Pages', label: 'Page', items, model: 'page', routes: 'admin.pages', ...props },
        global: {
            stubs: {
                AdminActions: { template: '<span class="actions" />' },
                BulkActionBar: { props: ['selectedIds'], template: '<div class="bulk">{{ selectedIds.join(",") }}</div>' },
            },
        },
    });

beforeEach(() => {
    vi.stubGlobal('route', (name: string) => `/${name}`);
});

describe('ContentIndex', () => {
    it('shows a status for every row', async () => {
        const wrapper = mountIndex();
        await flushPromises();

        const statuses = wrapper.findAll('tbody tr').map((row) => row.text());
        expect(statuses[0]).toContain('Published');
        expect(statuses[1]).toContain('Needs review');
        expect(statuses[2]).toContain('Changes requested');
        expect(statuses[3]).toContain('Ready to publish');
    });

    it('filters by status and by search text', async () => {
        const wrapper = mountIndex();
        await flushPromises();

        await wrapper.find('select').setValue('rejected');
        expect(wrapper.findAll('tbody tr')).toHaveLength(1);
        expect(wrapper.text()).toContain('Cover');

        await wrapper.find('select').setValue('all');
        await wrapper.find('input[aria-label="Search"]').setValue('terr');
        expect(wrapper.findAll('tbody tr')).toHaveLength(1);
        expect(wrapper.text()).toContain('Terrain');
    });

    it('selects by item id, so selection survives filtering', async () => {
        const wrapper = mountIndex();
        await flushPromises();

        await wrapper.find('select').setValue('approved');
        await wrapper.find('tbody tr [role="checkbox"], tbody tr input[type="checkbox"]').trigger('click');
        await flushPromises();

        expect(wrapper.find('.bulk').exists()).toBe(true);
        expect(wrapper.find('.bulk').text()).toBe('4');
    });

    it('uses a custom title column and header', async () => {
        const wrapper = mountIndex({
            items: [{ id: 9, card_name: 'Lady Justice', slug: 'lady', published_at: null, approval: null }],
            titleKey: 'card_name',
            titleHeader: 'Card',
        });
        await flushPromises();

        expect(wrapper.find('thead').text()).toContain('Card');
        expect(wrapper.find('tbody').text()).toContain('Lady Justice');
        expect(wrapper.find('tbody').text()).toContain('Draft');
    });

    it('renders extra columns and the actions slot', async () => {
        const wrapper = mount(ContentIndex, {
            props: {
                title: 'Pages',
                label: 'Page',
                items,
                model: 'page',
                routes: 'admin.pages',
                extraColumns: [{ id: 'x', header: () => 'Extra', cell: () => 'extra-cell' }],
            },
            slots: { actions: '<button class="slot-action">Order</button>' },
            global: { stubs: { AdminActions: true } },
        });
        await flushPromises();

        expect(wrapper.find('thead').text()).toContain('Extra');
        expect(wrapper.find('.slot-action').exists()).toBe(true);
    });
});

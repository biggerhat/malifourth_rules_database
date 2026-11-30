import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ReviewBanner from './ReviewBanner.vue';

describe('ReviewBanner', () => {
    it('shows the reviewer and reason for a change request', () => {
        const wrapper = mount(ReviewBanner, {
            props: { approval: { rejected_at: '2026-11-30T10:00:00Z', rejection_reason: 'Cite the page', rejected_by: { name: 'Sam' } } },
        });

        expect(wrapper.text()).toContain('Changes requested by Sam');
        expect(wrapper.text()).toContain('Cite the page');
    });

    it('still shows the reason when only the reviewer id is known', () => {
        const wrapper = mount(ReviewBanner, {
            props: { approval: { rejected_at: '2026-11-30T10:00:00Z', rejection_reason: 'Typo', rejected_by: 4 } },
        });

        expect(wrapper.text()).toContain('Changes requested');
        expect(wrapper.text()).not.toContain(' by ');
    });

    it('renders nothing for an approval that has not been rejected', () => {
        expect(mount(ReviewBanner, { props: { approval: { rejected_at: null } } }).text()).toBe('');
        expect(mount(ReviewBanner, { props: { approval: null } }).text()).toBe('');
    });
});

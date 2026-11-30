import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import OldVersionNotice from './OldVersionNotice.vue';

const mountNotice = (changes: { key: string; label: string; before: string; after: string }[]) =>
    mount(OldVersionNotice, {
        props: { currentVersionUrl: '/rules/pages/movement', changes },
        global: { stubs: { Link: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
    });

describe('OldVersionNotice', () => {
    it('links to the current version and shows what changed', () => {
        const wrapper = mountNotice([{ key: 'content', label: 'Content', before: 'Move 3 inches', after: 'Move 4 inches' }]);

        expect(wrapper.find('a').attributes('href')).toBe('/rules/pages/movement');
        expect(wrapper.text()).toContain('What changed since this version');
        expect(wrapper.find('h3').text()).toBe('Content');
        expect(wrapper.find('del').text()).toContain('3');
        expect(wrapper.find('ins').text()).toContain('4');
    });

    it('says so when only formatting differs', () => {
        const wrapper = mountNotice([]);

        expect(wrapper.text()).toContain('No wording changes');
        expect(wrapper.find('ins').exists()).toBe(false);
    });
});

import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ContentDiff from './ContentDiff.vue';

describe('ContentDiff', () => {
    it('renders additions and removals with word counts', () => {
        const wrapper = mount(ContentDiff, { props: { before: 'The model moves 3 inches', after: 'The model moves 4 inches' } });

        expect(wrapper.find('del').text()).toContain('3');
        expect(wrapper.find('ins').text()).toContain('4');
        expect(wrapper.text()).toContain('+1 words');
        expect(wrapper.text()).toContain('−1 words');
    });

    it('shows formatting changes as tag chips, not prose', () => {
        const wrapper = mount(ContentDiff, { props: { before: 'plain', after: '{{b}}plain{{/b}}' } });

        expect(wrapper.findAll('ins').map((el) => el.text())).toEqual(['added: {{b}}', 'added: {{/b}}']);
        expect(wrapper.text()).toContain('+0 words');
    });

    it('treats a new item as all additions', () => {
        const wrapper = mount(ContentDiff, { props: { before: null, after: 'Brand new text' } });

        expect(wrapper.find('del').exists()).toBe(false);
        expect(wrapper.find('ins').text()).toContain('Brand new text');
    });
});

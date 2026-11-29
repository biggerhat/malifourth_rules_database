import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import RichContentEditor from './RichContentEditor.vue';

const entities = {
    sections: [{ id: 1, title: 'Line of Sight', slug: 'line-of-sight' }],
    pages: [{ id: 1, title: 'Movement', slug: 'movement' }],
    indices: [{ id: 1, title: 'Blast', slug: 'blast' }],
};

const mountEditor = (modelValue: string) => mount(RichContentEditor, { props: { modelValue, label: 'Content', ...entities } });

describe('RichContentEditor', () => {
    it('loads markup into the visual editor', async () => {
        const wrapper = mountEditor('{{h2}}Title{{/h2}}Some {{b}}bold{{/b}} text {{crow /}}');
        await flushPromises();

        expect(wrapper.find('h2').text()).toBe('Title');
        expect(wrapper.find('strong').text()).toBe('bold');
        expect(wrapper.find('[role="textbox"]').exists()).toBe(true);
    });

    it('opens in source mode, with the reasons, when the markup cannot be edited visually', async () => {
        const wrapper = mountEditor('broken {{{i}}{{/i}}{/b}} markup');
        await flushPromises();

        expect(wrapper.find('textarea').exists()).toBe(true);
        expect(wrapper.text()).toContain("can't be opened in the visual editor");
        expect((wrapper.find('textarea').element as HTMLTextAreaElement).value).toBe('broken {{{i}}{{/i}}{/b}} markup');
    });

    it('emits stored markup when the source is edited', async () => {
        const wrapper = mountEditor('{{b}}x{{/b}}');
        await flushPromises();

        const [, source] = wrapper.findAll('button').filter((b) => b.text().includes('Visual') || b.text().includes('Source'));
        await source.trigger('click');
        const textarea = wrapper.find('textarea');
        await textarea.setValue('{{i}}changed{{/i}}');

        expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['{{i}}changed{{/i}}']);
    });

    it('does not rewrite untouched content', async () => {
        const wrapper = mountEditor('plain');
        await flushPromises();

        expect(wrapper.emitted('update:modelValue')).toBeUndefined();
    });
});

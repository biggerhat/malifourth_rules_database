import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ParsedContent from './ParsedContent.vue';

describe('ParsedContent structural tags', () => {
    it('renders headings and lists as real elements with no wrapper div inside them', () => {
        const wrapper = mount(ParsedContent, {
            props: {
                content: [
                    { h2: { text: 'Title' } },
                    { ul: { text: [{ li: { text: 'One' } }, { li: { text: [{ text: 'Two ' }, { crow: { inline: true } }] } }] } },
                ],
            },
        });

        expect(wrapper.find('h2').text()).toBe('Title');
        const list = wrapper.find('ul');
        expect(list.element.children).toHaveLength(2);
        expect([...list.element.children].every((el) => el.tagName === 'LI')).toBe(true);
        expect(wrapper.find('li:nth-child(2)').text()).toContain('Two');
    });

    it('renders tables with rows directly under the table', () => {
        const wrapper = mount(ParsedContent, {
            props: {
                content: [
                    {
                        table: {
                            text: [
                                { tr: { text: [{ th: { text: 'A' } }, { th: { text: 'B' } }] } },
                                { tr: { text: [{ td: { text: '1' } }, { td: { text: '2' } }] } },
                            ],
                        },
                    },
                ],
            },
        });

        const table = wrapper.find('table').element;
        expect([...table.children].map((el) => el.tagName)).toEqual(['TR', 'TR']);
        expect(wrapper.findAll('td').map((td) => td.text())).toEqual(['1', '2']);
    });

    it('renders html strings (escaped by the server) inside block tags', () => {
        const wrapper = mount(ParsedContent, { props: { content: [{ quote: { text: 'a <strong>b</strong>' } }] } });

        expect(wrapper.find('blockquote strong').text()).toBe('b');
    });
});

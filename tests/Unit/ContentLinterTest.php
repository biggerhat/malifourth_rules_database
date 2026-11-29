<?php

use App\Services\ContentBuilder\ContentLinter;

function codes(string $content): array
{
    return array_column(ContentLinter::lint($content), 'code');
}

it('accepts well-formed markup', function () {
    expect(codes('Plain {{b}}bold {{i}}both{{/i}}{{/b}} {{crow /}} {{sectionLink=movement}}link{{/sectionLink}} {{section=abc /}}{{hr /}}'))->toBe([]);
});

it('ignores empty content', function () {
    expect(codes(''))->toBe([])->and(codes('   '))->toBe([]);
});

it('flags unknown, unclosed, stray and mismatched tags', function () {
    expect(codes('{{wobble}}x{{/wobble}}'))->toContain('unknown_tag');
    expect(codes('{{b}}never closed'))->toContain('unclosed');
    expect(codes('closed {{/b}}'))->toContain('stray_close');
    expect(codes('{{b}}{{i}}x{{/b}}{{/i}}'))->toContain('mismatched');
});

it('flags missing slugs and non self-closing embeds', function () {
    expect(codes('{{sectionLink}}x{{/sectionLink}}'))->toContain('missing_slug');
    expect(codes('{{section=abc}}'))->toContain('not_self_closed');
    expect(codes('{{crow}}'))->toContain('not_self_closed');
});

it('flags mixed line breaks, raw html, stray braces and empty tags', function () {
    expect(codes("one<br />\ntwo"))->toContain('mixed_breaks');
    expect(codes('a <div>b</div>'))->toContain('raw_html');
    expect(codes('a }} b'))->toContain('stray_braces');
    expect(codes('{{b}}{{/b}}'))->toContain('empty_tag');
});

it('accepts the structural, strikethrough and highlight tags', function () {
    expect(codes('{{h2}}T{{/h2}}{{ul}}{{li}}a{{/li}}{{/ul}}{{table}}{{tr}}{{td}}x{{/td}}{{/tr}}{{/table}}{{quote}}q{{/quote}}{{s}}x{{/s}}{{mark}}y{{/mark}}'))->toBe([]);
});

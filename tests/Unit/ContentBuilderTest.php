<?php

use App\Services\ContentBuilder\ContentBuilder;

it('converts basic bbcode-style tags into safe html', function () {
    $builder = new ContentBuilder('{{b}}bold{{/b}} and {{i}}italic{{/i}}');

    $content = $builder->getParsedContent();

    expect($content)->toBe([
        ['text' => '<strong>bold</strong> and <i>italic</i>'],
    ]);
});

it('parses self-closing symbol tags with inline flag', function () {
    $builder = new ContentBuilder('{{crow /}}');

    expect($builder->getParsedContent())->toBe([
        ['crow' => ['inline' => true]],
    ]);
});

it('parses the new scheme timing symbol tags with inline flag', function () {
    $builder = new ContentBuilder('{{endofactivation /}}{{endofturn /}}{{specifictime /}}');

    expect($builder->getParsedContent())->toBe([
        ['endofactivation' => ['inline' => true]],
        ['endofturn' => ['inline' => true]],
        ['specifictime' => ['inline' => true]],
    ]);
});

it('parses block reference tags with a slug and nested text', function () {
    $builder = new ContentBuilder('{{section=line-of-sight}}some text{{/section}}');

    expect($builder->getParsedContent())->toBe([
        ['section' => ['slug' => 'line-of-sight', 'text' => 'some text']],
    ]);
});

it('collects slugs referenced by block tags for hydration lookups', function () {
    $builder = new ContentBuilder('{{section=line-of-sight}}text{{/section}} {{pageLink=movement}}link{{/pageLink}}');

    expect($builder->getTagSlugs())->toBe([
        'section' => ['line-of-sight'],
        'pageLink' => ['movement'],
    ]);
});

it('converts literal br tags typed into content into real line breaks', function () {
    $builder = new ContentBuilder('30mm<br />When a friendly model declares an attack.');

    expect($builder->getParsedContent())->toBe([
        ['text' => '30mm<br />When a friendly model declares an attack.'],
    ]);
});

it('converts br tag variants (self-closing, no slash, with space) into real line breaks', function () {
    $builder = new ContentBuilder('one<br/>two<br>three<br />four');

    expect($builder->getParsedContent())->toBe([
        ['text' => 'one<br />two<br />three<br />four'],
    ]);
});

it('does not let a br tag typed into content smuggle other raw html', function () {
    $builder = new ContentBuilder('<br /><script>alert(1)</script>');

    expect($builder->getParsedContent())->toBe([
        ['text' => '<br />&lt;script&gt;alert(1)&lt;/script&gt;'],
    ]);
});

it('escapes raw html typed into content so it cannot execute as markup', function () {
    $builder = new ContentBuilder('<script>alert(1)</script>');

    $content = $builder->getParsedContent();

    expect($content)->toBe([
        ['text' => '&lt;script&gt;alert(1)&lt;/script&gt;'],
    ]);
});

it('escapes an html attribute injection attempt embedded in plain text', function () {
    $builder = new ContentBuilder('<img src=x onerror=alert(1)>');

    expect($builder->getParsedContent())->toBe([
        ['text' => '&lt;img src=x onerror=alert(1)&gt;'],
    ]);
});

it('still applies intentional bold/italic formatting around escaped text', function () {
    $builder = new ContentBuilder('{{b}}<script>bad</script>{{/b}}');

    expect($builder->getParsedContent())->toBe([
        ['text' => '<strong>&lt;script&gt;bad&lt;/script&gt;</strong>'],
    ]);
});

it('does not escape the custom tag delimiters themselves', function () {
    $builder = new ContentBuilder('{{index=some-index}}text{{/index}}');

    expect($builder->getParsedContent())->toBe([
        ['index' => ['slug' => 'some-index', 'text' => 'text']],
    ]);
});

it('escapes html in titles before substituting symbol-font spans', function () {
    $result = ContentBuilder::parseTitleTags('<script>alert(1)</script>{{crow /}}');

    expect($result)
        ->not->toContain('<script>')
        ->toContain('&lt;script&gt;')
        ->toContain('<span class="font-[symbolFont] text-2xl">c</span>');
});

it('leaves plain titles without markup untouched aside from escaping', function () {
    expect(ContentBuilder::parseTitleTags('Rules & Regulations'))
        ->toBe('Rules &amp; Regulations');
});

it('strips tags and normalizes whitespace for plain text output', function () {
    $result = ContentBuilder::toPlainText("{{b}}Line One{{/b}}\nLine   Two");

    expect($result)->toBe('Line One Line Two');
});

it('builds searchable text with tags and entities stripped', function () {
    $result = ContentBuilder::toSearchable('{{b}}Rules &amp; Regulations{{/b}}<br />More text');

    expect($result)->toBe('Rules & RegulationsMore text');
});

it('keeps structural tags in the tree so inline tags can nest inside them', function () {
    $builder = new ContentBuilder('{{ul}}{{li}}Move {{pageLink=movement}}here{{/pageLink}}{{/li}}{{li}}Second{{/li}}{{/ul}}');

    expect($builder->getParsedContent())->toBe([
        ['ul' => ['text' => [
            ['li' => ['text' => [
                ['text' => 'Move '],
                ['pageLink' => ['slug' => 'movement', 'text' => 'here']],
            ]]],
            ['li' => ['text' => 'Second']],
        ]]],
    ]);
});

it('drops newlines and br tags around structural tags but keeps them in text', function () {
    $builder = new ContentBuilder("{{h2}}Title{{/h2}}\n<br />\n{{ul}}\n{{li}}One{{/li}}\n{{li}}Two<br />lines{{/li}}\n{{/ul}}");

    expect($builder->getParsedContent())->toBe([
        ['h2' => ['text' => 'Title']],
        ['ul' => ['text' => [
            ['li' => ['text' => 'One']],
            ['li' => ['text' => 'Two<br />lines']],
        ]]],
    ]);
});

it('parses tables and quotes and collects slugs from inside them', function () {
    $builder = new ContentBuilder('{{table}}{{tr}}{{th}}Name{{/th}}{{/tr}}{{tr}}{{td}}{{sectionLink=cover}}Cover{{/sectionLink}}{{/td}}{{/tr}}{{/table}}{{quote}}Hi{{/quote}}');

    expect($builder->getTagSlugs())->toBe(['sectionLink' => ['cover']])
        ->and($builder->getParsedContent()[1])->toBe(['quote' => ['text' => 'Hi']]);
});

it('converts strikethrough and highlight tags into safe html', function () {
    $builder = new ContentBuilder('{{s}}gone{{/s}} {{mark}}key{{/mark}}');

    expect($builder->getParsedContent()[0]['text'])
        ->toContain('<s>gone</s>')
        ->toContain('<mark')
        ->toContain('key</mark>');
});

it('keeps list items and headings apart in searchable and plain text', function () {
    $content = '{{h2}}Title{{/h2}}{{ul}}{{li}}one{{/li}}{{li}}two{{/li}}{{/ul}}';

    expect(ContentBuilder::toSearchable($content))->toBe('Title one two')
        ->and(ContentBuilder::toPlainText($content))->toBe('Title one two');
});

it('produces readable text that keeps line, paragraph and list boundaries', function () {
    $content = '{{h2}}Title{{/h2}}Line one<br />line two<br /><br />Gain {{crow /}} &amp; {{b}}bold{{/b}}{{ul}}{{li}}One{{/li}}{{li}}Two{{/li}}{{/ul}}{{section=x /}}';

    expect(ContentBuilder::toReadableText($content))->toBe("Title\nLine one\nline two\n\nGain [crow] & bold\nOne\nTwo");
});

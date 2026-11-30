<?php

namespace App\Services\ContentBuilder;

use App\Models\Index;
use App\Models\Page;
use App\Models\Section;
use Illuminate\Support\Facades\Cache;

class ContentBuilder
{
    public const SYMBOL_TAGS = [
        'crow', 'magic', 'warding', 'mask', 'melee',
        'missile', 'negative', 'fortitude', 'positive', 'pulse',
        'ram', 'signatureaction', 'soulstone', 'tome', 'unusualdefense',
        'endofactivation', 'endofturn', 'specifictime',
    ];

    public const SYMBOL_FONT_MAP = [
        'crow' => 'c',
        'magic' => 'q',
        'warding' => 'x',
        'mask' => 'm',
        'melee' => 'y',
        'missile' => 'z',
        'negative' => '-',
        'fortitude' => 'u',
        'positive' => '+',
        'pulse' => 'p',
        'ram' => 'r',
        'signatureaction' => 'f',
        'soulstone' => 's',
        'tome' => 't',
        'unusualdefense' => 'v',
    ];

    public const SYMBOL_READABLE_MAP = [
        'crow' => '[crow]',
        'magic' => '[magic]',
        'warding' => '[warding]',
        'mask' => '[mask]',
        'melee' => '[melee]',
        'missile' => '[missile]',
        'negative' => '[negative]',
        'fortitude' => '[fortitude]',
        'positive' => '[positive]',
        'pulse' => '[pulse]',
        'ram' => '[ram]',
        'signatureaction' => '[signature action]',
        'soulstone' => '[soulstone]',
        'tome' => '[tome]',
        'unusualdefense' => '[unusual defense]',
        'endofactivation' => '[end of activation]',
        'endofturn' => '[end of turn]',
        'specifictime' => '[specific time]',
    ];

    /**
     * Structural tags. Unlike the inline formatting tags (which are swapped for HTML before
     * tokenizing), these stay in the AST so links, tooltips and symbols can nest inside them.
     */
    public const STRUCTURE_TAGS = [
        'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'quote',
        'table', 'tr', 'th', 'td', 'center', 'right',
    ];

    public array $parsedContent = [];

    public string $jsonContent;

    /** @var array<string, string> */
    public array $pluckedTagResults = [];

    public array $slugModelMap = [
        'index' => Index::class,
        'indexTooltip' => Index::class,
        'section' => Section::class,
        'sectionLink' => Section::class,
        'pageLink' => Page::class,
    ];

    public array $blockTags = [
        'index',
        'section',
    ];

    private ContentHydrationContext $hydrationContext;

    public function __construct(
        public string $stringContent,
        private int $depth = 0,
        ?ContentHydrationContext $hydrationContext = null,
    ) {
        $this->hydrationContext = $hydrationContext ?? new ContentHydrationContext;
        $this->parsedContent = $this->parseTaggedTextRecursive();
        $this->jsonContent = json_encode($this->parsedContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Replace structural tags with a space so adjacent items ("one{{/li}}{{li}}two") don't run together.
     */
    private static function separateStructure(string $content): string
    {
        return preg_replace('/\{\{\/?(?:'.implode('|', self::STRUCTURE_TAGS).')\}\}/', ' ', $content);
    }

    public static function toSearchable(string $content): string
    {
        $text = self::removeInlineTags(self::separateStructure($content));
        $text = preg_replace('/\{\{.*?\}\}/', '', $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    /**
     * Plain text for reading and diffing: tags removed, symbols spelled out, and line/paragraph/list
     * boundaries kept as newlines (unlike toSearchable/toPlainText, which flatten everything to one line).
     */
    public static function toReadableText(string $content): string
    {
        $text = str_replace(['<br />', '<br/>', '<br>', "\r\n", "\r"], ["\n", "\n", "\n", "\n", "\n"], $content);
        // A run of structural tags (e.g. "{{/li}}{{li}}") is one boundary.
        $text = preg_replace('/(?:\{\{\/?(?:'.implode('|', self::STRUCTURE_TAGS).')\}\})+/', "\n", $text);
        $text = self::removeInlineTags($text);
        $text = preg_replace('/\{\{.*?\}\}/', '', $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]*\n[ \t]*/', "\n", preg_replace('/[ \t]+/', ' ', $text));

        return trim(preg_replace('/\n{3,}/', "\n\n", $text));
    }

    public static function toPlainText(string $content): string
    {
        $text = preg_replace('/\{\{.*?\}\}/', '', self::separateStructure($content));
        $text = str_replace('<br />', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    public static function parseTitleTags(string $title): string
    {
        $escaped = htmlspecialchars($title, ENT_NOQUOTES, 'UTF-8');

        $search = [];
        $replace = [];

        foreach (self::SYMBOL_FONT_MAP as $tag => $char) {
            $search[] = "{{{$tag} /}}";
            $replace[] = '<span class="font-[symbolFont] text-2xl">'.$char.'</span>';
        }

        return str_replace($search, $replace, $escaped);
    }

    public static function removeInlineTags(string $content): string
    {
        $search = [];
        $replace = [];

        foreach (self::SYMBOL_READABLE_MAP as $tag => $readable) {
            $search[] = "{{{$tag} /}}";
            $replace[] = $readable;
        }

        $search[] = '<br />';
        $replace[] = '';

        return str_replace($search, $replace, $content);
    }

    /**
     * Cache the (potentially expensive, recursive) hydration of published content.
     *
     * The cache key embeds `$version` (typically the row's `published_at` timestamp), so a new
     * publish naturally produces a new key instead of requiring explicit invalidation — stale
     * entries just age out. Only cache published content: unpublished/draft previews change on
     * every keystroke in the admin editor and shouldn't be cached at all.
     */
    public static function hydrateCached(string $content, string $cacheKeyPrefix, \DateTimeInterface|string|null $version): array
    {
        if ($version === null) {
            return (new self($content))->getFullyHydratedContent();
        }

        $versionKey = $version instanceof \DateTimeInterface ? $version->getTimestamp() : $version;
        $cacheKey = "content-hydrated:{$cacheKeyPrefix}:{$versionKey}";

        // A short TTL (matching SitemapController's precedent) bounds staleness from cross-references:
        // this key only changes when the row itself republishes, not when a page/section *it links to*
        // is edited, so content embedded via {{pageLink=}}/{{section=}} can lag up to an hour.
        return Cache::remember($cacheKey, now()->addHour(), fn () => (new self($content))->getFullyHydratedContent());
    }

    public function getFullyHydratedContent(): array
    {
        $content = $this->getParsedContent();
        $slugs = $this->getTagSlugs();
        $atMaxDepth = $this->depth >= ContentHydrationContext::MAX_DEPTH;
        $nextDepth = $this->depth + 1;

        $this->hydrationContext->resolved[$this->depth] ??= [];

        $modelMap = [];
        foreach ($slugs as $key => $slugList) {
            if (! isset($this->slugModelMap[$key])) {
                continue;
            }

            $this->hydrationContext->resolved[$this->depth][$key] ??= [];
            $cached = $this->hydrationContext->resolved[$this->depth][$key];

            $uncachedSlugs = array_values(array_diff($slugList, array_keys($cached)));

            if ($uncachedSlugs !== []) {
                $resolved = $this->slugModelMap[$key]::whereIn('slug', $uncachedSlugs)
                    ->with('newestVersion')
                    ->withTrashed()
                    ->get()
                    ->keyBy('slug')
                    ->map(function ($model) use ($key, $atMaxDepth, $nextDepth) {
                        $title = $model->newestVersion->title ?? $model->newestVersion->name ?? $model->title ?? $model->name ?? null;

                        $this->hydrationContext->totalResolved++;
                        $skipNested = $atMaxDepth || $this->hydrationContext->totalResolved > ContentHydrationContext::MAX_TOTAL_RESOLVED;

                        return [
                            'slug' => $model->newestVersion->slug ?? $model->slug,
                            'type' => $model->newestVersion->type->value ?? $model->type->value ?? null,
                            'inline' => ! in_array($key, $this->blockTags),
                            'image' => $model->newestVersion->image ?? $model->image ?? null,
                            'title' => $title ? ContentBuilder::parseTitleTags($title) : $title,
                            'content' => $skipNested ? [] : (new ContentBuilder($model->newestVersion->content ?? $model->content ?? '', $nextDepth, $this->hydrationContext))->getFullyHydratedContent(),
                            'left_column' => $skipNested ? [] : (new ContentBuilder($model->newestVersion->left_column ?? $model->left_column ?? '', $nextDepth, $this->hydrationContext))->getFullyHydratedContent(),
                            'right_column' => $skipNested ? [] : (new ContentBuilder($model->newestVersion->right_column ?? $model->right_column ?? '', $nextDepth, $this->hydrationContext))->getFullyHydratedContent(),
                        ];
                    })
                    ->toArray();

                $cached = array_merge($cached, $resolved);
                $this->hydrationContext->resolved[$this->depth][$key] = $cached;
            }

            $modelMap[$key] = array_intersect_key($cached, array_flip($slugList));
        }

        return $this->hydrateParsedTags($content, $modelMap);
    }

    public function getParsedContent(): array
    {
        return $this->parsedContent;
    }

    public function getJsonContent(): string
    {
        return $this->jsonContent;
    }

    public function getTagSlugs(): array
    {
        $this->pluckTagSlugs($this->parsedContent);

        return $this->pluckedTagResults;
    }

    public function hydrateParsedTags(array $parsedContent, array $modelMap): array
    {
        $output = [];

        foreach ($parsedContent as $node) {
            if (isset($node['text'])) {
                $output[] = $node;

                continue;
            }

            foreach ($node as $tag => $data) {
                $slug = $data['slug'] ?? null;

                if ($slug && isset($modelMap[$tag][$slug])) {
                    // Merge model data into tag props
                    $modelData = $modelMap[$tag][$slug];
                    $data = array_merge($data, $modelData);
                }

                // Recurse if text is nested
                if (isset($data['text']) && is_array($data['text'])) {
                    $data['text'] = $this->hydrateParsedTags($data['text'], $modelMap);
                }

                $output[] = [$tag => $data];
            }
        }

        return $output;
    }

    private function parseTaggedTextRecursive(): array
    {
        $basicHtmlTags = $this->parseBasicElements();
        $tokens = $this->tokenize($basicHtmlTags);

        return $this->parseTokens($tokens);
    }

    private function parseBasicElements(): string
    {
        $escaped = htmlspecialchars($this->stringContent, ENT_NOQUOTES, 'UTF-8');
        // Line breaks around structural tags are layout, not content: drop them so lists,
        // tables and headings don't pick up stray <br /> elements.
        $gap = '(?:\s|&lt;br\s*\/?&gt;)*';
        $escaped = preg_replace(
            '/'.$gap.'(\{\{\/?(?:'.implode('|', self::STRUCTURE_TAGS).')\}\})'.$gap.'/',
            '$1',
            $escaped,
        );

        $nl2br = nl2br($escaped);

        return str_replace([
            '{{b}}',
            '{{/b}}',
            '{{i}}',
            '{{/i}}',
            '{{u}}',
            '{{/u}}',
            '{{s}}',
            '{{/s}}',
            '{{mark}}',
            '{{/mark}}',
            '{{hr /}}',
            '{{xl}}',
            '{{/xl}}',
            '{{lg}}',
            '{{/lg}}',
            '{{sm}}',
            '{{/sm}}',
            '{{xs}}',
            '{{/xs}}',
            '&lt;br /&gt;',
            '&lt;br/&gt;',
            '&lt;br&gt;',
        ], [
            '<strong>',
            '</strong>',
            '<i>',
            '</i>',
            '<u>',
            '</u>',
            '<s>',
            '</s>',
            '<mark class="rounded bg-yellow-200/70 px-0.5 dark:bg-yellow-500/30">',
            '</mark>',
            '<hr />',
            '<span class="text-xl">',
            '</span>',
            '<span class="text-lg">',
            '</span>',
            '<span class="text-sm">',
            '</span>',
            '<span class="text-xs">',
            '</span>',
            '<br />',
            '<br />',
            '<br />',
        ], $nl2br);
    }

    private function tokenize($text): array|false
    {
        $pattern = '/(\{\{\/?\w+(?:=[^}\s]+)?(?:\s+[^}\/]+)?\s*\/?\}\})/';

        return preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    }

    private function parseTokens(&$tokens, $expectedTag = null): array
    {
        $result = [];

        while (! empty($tokens)) {
            $token = array_shift($tokens);

            // Closing tag
            if (preg_match('/^\{\{\/(\w+)\}\}$/', $token, $closeMatch)) {
                if ($expectedTag && $closeMatch[1] === $expectedTag) {
                    return $result;
                }

                continue;
            }

            // Self-closing tag
            if (preg_match('/^\{\{(\w+)(=([^\s\/}]+))?((?:\s+\w+=(?:"[^"]*"|\'[^\']*\'|\S+))*)\s*\/\}\}$/', $token, $match)) {
                $tag = $match[1];
                $slug = $match[3];
                $attrString = trim($match[4]);
                $attrs = $this->parseAttributes($attrString);
                $attrs['inline'] = ! in_array($tag, $this->blockTags);
                if ($slug) {
                    $attrs['slug'] = $slug;
                }
                $result[] = [$tag => $attrs];

                continue;
            }

            // Opening tag
            if (preg_match('/^\{\{(\w+)(=([^\s}]+))?((?:\s+\w+=(?:"[^"]*"|\'[^\']*\'|\S+))*)\}\}$/', $token, $match)) {
                $tag = $match[1];
                $slug = $match[3];
                $attrString = trim($match[4]);
                $attrs = $this->parseAttributes($attrString);
                if ($slug) {
                    $attrs['slug'] = $slug;
                }

                $children = $this->parseTokens($tokens, $tag);
                $attrs['text'] = $this->flattenText($children);

                $result[] = [$tag => $attrs];

                continue;
            }

            // Plain text
            $result[] = ['text' => preg_replace('~[\r\n]+~', '', $token)];
        }

        return $result;
    }

    private function parseAttributes($attrString): array
    {
        $attrs = [];
        preg_match_all('/(\w+)=(".*?"|\'.*?\'|\S+)/', $attrString, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $key = $match[1];
            $value = trim($match[2], "\"'");
            $attrs[$key] = $value;
        }

        return $attrs;
    }

    private function flattenText($nodes): array|string
    {
        if (count($nodes) === 1 && isset($nodes[0]['text']) && is_string($nodes[0]['text'])) {
            return $nodes[0]['text'];
        }

        return $nodes;
    }

    /**
     * @param  array<string, mixed>  $parsed
     */
    private function pluckTagSlugs(array $parsed): self
    {
        foreach ($parsed as $node) {
            if (isset($node['text'])) {
                continue; // skip plain text
            }

            foreach ($node as $tag => $data) {
                if (isset($data['slug'])) {
                    $this->pluckedTagResults[$tag][] = $data['slug'];
                }

                // Recurse into nested content, whether or not this tag has a slug
                // (structural tags like lists and tables have none).
                if (isset($data['text']) && is_array($data['text'])) {
                    $this->pluckTagSlugs($data['text']);
                }
            }
        }

        foreach ($this->pluckedTagResults as $tag => $slugs) {
            $this->pluckedTagResults[$tag] = array_values(array_unique($slugs));
        }

        return $this;
    }
}

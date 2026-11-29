<?php

namespace App\Services\ContentBuilder;

/**
 * Structural checks for `{{tag}}` markup. Read-only: reports problems, never rewrites content.
 *
 * Used by `content:audit` to find content that a structured (rich-text) editor could not
 * load and save back without changing it.
 */
class ContentLinter
{
    public const FORMATTING_TAGS = ['b', 'i', 'u', 's', 'mark', 'xl', 'lg', 'sm', 'xs'];

    public const SLUG_TAGS = ['indexTooltip', 'sectionLink', 'pageLink', 'Link'];

    public const BLOCK_EMBED_TAGS = ['index', 'section'];

    /** Tags that never have a closing counterpart. */
    public const VOID_TAGS = ['hr', 'br'];

    /**
     * @return list<array{code: string, message: string}>
     */
    public static function lint(string $content): array
    {
        $issues = [];

        if (trim($content) === '') {
            return $issues;
        }

        $known = array_merge(
            self::FORMATTING_TAGS,
            self::SLUG_TAGS,
            self::BLOCK_EMBED_TAGS,
            self::VOID_TAGS,
            ContentBuilder::STRUCTURE_TAGS,
            ContentBuilder::SYMBOL_TAGS,
        );

        preg_match_all('/\{\{(\/?)([A-Za-z0-9_]+)([^}]*)\}\}/', $content, $matches, PREG_SET_ORDER);

        $stack = [];

        foreach ($matches as $match) {
            [$raw, $closing, $tag, $rest] = $match;
            $selfClosing = str_ends_with(trim($rest), '/');

            if (! in_array($tag, $known, true)) {
                $issues[] = ['code' => 'unknown_tag', 'message' => "Unknown tag {$raw}"];

                continue;
            }

            if ($closing === '/') {
                if (in_array($tag, self::VOID_TAGS, true) || in_array($tag, ContentBuilder::SYMBOL_TAGS, true)) {
                    $issues[] = ['code' => 'stray_close', 'message' => "Closing tag for self-closing tag {$raw}"];

                    continue;
                }

                $top = array_pop($stack);
                if ($top === null) {
                    $issues[] = ['code' => 'stray_close', 'message' => "Closing tag {$raw} with nothing open"];
                } elseif ($top !== $tag) {
                    $issues[] = ['code' => 'mismatched', 'message' => "Closing {$raw} while {{{$top}}} is open"];
                    // Recover: drop the matching opener further down if present.
                    $index = array_search($tag, array_reverse($stack, true), true);
                    if ($index !== false) {
                        $stack = array_slice($stack, 0, $index);
                    }
                }

                continue;
            }

            $isVoid = in_array($tag, self::VOID_TAGS, true)
                || in_array($tag, ContentBuilder::SYMBOL_TAGS, true)
                || in_array($tag, self::BLOCK_EMBED_TAGS, true);

            if ($isVoid) {
                if (! $selfClosing) {
                    $issues[] = ['code' => 'not_self_closed', 'message' => "{$raw} should be self-closing"];
                }

                if (in_array($tag, self::BLOCK_EMBED_TAGS, true) && ! str_contains($rest, '=')) {
                    $issues[] = ['code' => 'missing_slug', 'message' => "{$raw} has no slug"];
                }

                continue;
            }

            if ($selfClosing) {
                $issues[] = ['code' => 'self_closed_wrapper', 'message' => "{$raw} is self-closed but wraps text elsewhere"];

                continue;
            }

            if (in_array($tag, self::SLUG_TAGS, true) && ! str_contains($rest, '=')) {
                $issues[] = ['code' => 'missing_slug', 'message' => "{$raw} has no slug"];
            }

            $stack[] = $tag;
        }

        foreach ($stack as $tag) {
            $issues[] = ['code' => 'unclosed', 'message' => "{{{$tag}}} is never closed"];
        }

        // Braces that are not part of any recognised tag shape.
        $stripped = preg_replace('/\{\{(\/?)([A-Za-z0-9_]+)([^}]*)\}\}/', '', $content) ?? $content;
        if (str_contains($stripped, '{{') || str_contains($stripped, '}}')) {
            $issues[] = ['code' => 'stray_braces', 'message' => 'Stray {{ or }} outside any tag'];
        }

        if (preg_match('/<br\s*\/?>/i', $content) && preg_match('/\R/', $content)) {
            $issues[] = ['code' => 'mixed_breaks', 'message' => 'Contains both <br /> and raw newlines'];
        }

        if (preg_match('/<(?!br\s*\/?>)[a-z\/][^>]*>/i', $content)) {
            $issues[] = ['code' => 'raw_html', 'message' => 'Contains raw HTML other than <br />'];
        }

        foreach (self::FORMATTING_TAGS as $tag) {
            if (preg_match('/\{\{'.$tag.'\}\}\s*\{\{\/'.$tag.'\}\}/', $content)) {
                $issues[] = ['code' => 'empty_tag', 'message' => "Empty {{{$tag}}} tag"];
            }
        }

        return $issues;
    }
}

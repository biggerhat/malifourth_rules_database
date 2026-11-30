<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\Errata;
use App\Models\Faq;
use App\Models\Index;
use App\Models\Page;
use App\Models\Scheme;
use App\Models\Season;
use App\Models\SeasonPage;
use App\Models\Section;
use App\Models\Strategy;

/**
 * Which columns of each content model hold `{{tag}}` markup (and so can be audited, diffed and reviewed).
 */
class ContentFields
{
    /** @var array<class-string, list<string>> */
    public const MARKUP = [
        Page::class => ['content'],
        Section::class => ['left_column', 'right_column'],
        Index::class => ['content'],
        Faq::class => ['title', 'answer'],
        Errata::class => ['content'],
        Season::class => ['content'],
        SeasonPage::class => ['content'],
        Strategy::class => ['setup', 'rules', 'scoring', 'additional'],
        Scheme::class => ['prerequisites', 'reveal', 'scoring', 'additional'],
        Batch::class => ['release_notes'],
    ];

    /**
     * Fields to compare when reviewing a change: the title plus every markup field.
     *
     * @return list<string>
     */
    public static function reviewable(string $class): array
    {
        return array_values(array_unique(array_merge(['title'], self::MARKUP[$class] ?? [])));
    }
}

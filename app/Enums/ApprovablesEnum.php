<?php

namespace App\Enums;

use App\Models\Batch;
use App\Models\CardErrata;
use App\Models\Errata;
use App\Models\Faq;
use App\Models\Index;
use App\Models\Page;
use App\Models\Scheme;
use App\Models\Season;
use App\Models\SeasonPage;
use App\Models\Section;
use App\Models\Strategy;
use App\Traits\Attributes\UsesEnumLabel;
use App\Traits\UsesEnumSelectOptions;
use Illuminate\Database\Eloquent\Model;

enum ApprovablesEnum: string
{
    use UsesEnumLabel;
    use UsesEnumSelectOptions;

    case Batch = 'batch';
    case Index = 'index';
    case Page = 'page';
    case Season = 'season';
    case Section = 'section';
    case Scheme = 'scheme';
    case Strategy = 'strategy';
    case SeasonPage = 'season_page';
    case Faq = 'faq';
    case Errata = 'errata';
    case CardErrata = 'card_errata';

    public static function fromClass(string $className): ?self
    {
        return match ($className) {
            Batch::class => self::Batch,
            Errata::class => self::Errata,
            CardErrata::class => self::CardErrata,
            Faq::class => self::Faq,
            Index::class => self::Index,
            Page::class => self::Page,
            Season::class => self::Season,
            Section::class => self::Section,
            Scheme::class => self::Scheme,
            SeasonPage::class => self::SeasonPage,
            Strategy::class => self::Strategy,
            default => null,
        };
    }

    /** @return class-string<Model> */
    public function modelClass(): string
    {
        return match ($this) {
            self::Batch => Batch::class,
            self::Errata => Errata::class,
            self::CardErrata => CardErrata::class,
            self::Faq => Faq::class,
            self::Index => Index::class,
            self::Page => Page::class,
            self::Season => Season::class,
            self::Section => Section::class,
            self::Scheme => Scheme::class,
            self::SeasonPage => SeasonPage::class,
            self::Strategy => Strategy::class,
        };
    }

    public function routePrefix(): string
    {
        return match ($this) {
            self::Batch => 'admin.batches',
            self::Faq => 'admin.faqs',
            self::Index => 'admin.indices',
            self::Page => 'admin.pages',
            self::Season => 'admin.seasons',
            self::Section => 'admin.sections',
            self::Scheme => 'admin.schemes',
            self::SeasonPage => 'admin.season-pages',
            self::Strategy => 'admin.strategies',
            self::Errata => 'admin.errata',
            self::CardErrata => 'admin.card-errata',
        };
    }

    public function viewComponent(): ?string
    {
        return match ($this) {
            self::Index => 'indexView',
            self::Section => 'sectionView',
            self::Page => 'pageView',
            default => null,
        };
    }
}

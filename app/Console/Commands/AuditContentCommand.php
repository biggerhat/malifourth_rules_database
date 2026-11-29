<?php

namespace App\Console\Commands;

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
use App\Services\ContentBuilder\ContentLinter;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuditContentCommand extends Command
{
    protected $signature = 'content:audit
        {--export= : Write every non-empty content field to this JSON file (for the JS round-trip test)}
        {--details : List every problem instead of a summary}
        {--only= : Only audit this model (e.g. Page)}';

    protected $description = 'Read-only audit of {{tag}} markup across all content (including soft-deleted history)';

    /** @var array<class-string, list<string>> */
    private const FIELDS = [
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

    public function handle(): int
    {
        $export = [];
        $totals = ['fields' => 0, 'clean' => 0, 'problem' => 0];
        $byCode = [];
        $rows = [];

        foreach (self::FIELDS as $modelClass => $fields) {
            $label = class_basename($modelClass);

            if ($this->option('only') && strcasecmp($this->option('only'), $label) !== 0) {
                continue;
            }

            $query = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)
                ? $modelClass::withTrashed()
                : $modelClass::query();

            $query->each(function ($model) use ($fields, $label, &$export, &$totals, &$byCode, &$rows) {
                foreach ($fields as $field) {
                    $content = $model->{$field};
                    if (! is_string($content) || trim($content) === '') {
                        continue;
                    }

                    $totals['fields']++;
                    $export[] = ['model' => $label, 'id' => $model->id, 'field' => $field, 'content' => $content];

                    $issues = ContentLinter::lint($content);
                    if ($issues === []) {
                        $totals['clean']++;

                        continue;
                    }

                    $totals['problem']++;
                    foreach ($issues as $issue) {
                        $byCode[$issue['code']] = ($byCode[$issue['code']] ?? 0) + 1;
                        $rows[] = [$label, $model->id, $field, $issue['code'], $issue['message']];
                    }
                }
            });
        }

        $this->info("Audited {$totals['fields']} content fields: {$totals['clean']} clean, {$totals['problem']} with problems.");

        if ($byCode !== []) {
            arsort($byCode);
            $this->table(['Problem', 'Count'], collect($byCode)->map(fn ($n, $code) => [$code, $n])->values()->all());

            $this->table(
                ['Model', 'ID', 'Field', 'Code', 'Detail'],
                $this->option('details') ? $rows : array_slice($rows, 0, 25),
            );

            if (! $this->option('details') && count($rows) > 25) {
                $this->line('Showing 25 of '.count($rows).' problems. Use --details for all.');
            }
        }

        if ($path = $this->option('export')) {
            file_put_contents($path, json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->info('Exported '.count($export)." fields to {$path}");
        }

        return self::SUCCESS;
    }
}

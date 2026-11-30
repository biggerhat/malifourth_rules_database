<?php

namespace App\Http\Controllers\Rules;

use App\Http\Controllers\Controller;
use App\Models\Index;
use App\Services\ContentBuilder\ContentBuilder;
use App\Services\ContentReferencesService;
use App\Support\VersionDiff;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IndexController extends Controller
{
    public function glossary(Request $request)
    {
        $entries = Index::query()
            ->published()
            ->whereNull('newest')
            ->orderBy('title')
            ->get()
            ->map(fn (Index $index) => [
                'slug' => $index->slug,
                'title' => ContentBuilder::parseTitleTags($index->title),
                'title_text' => ContentBuilder::toPlainText($index->title),
                'type' => $index->type->value,
                'image' => $index->image,
                'content' => $index->type->value === 'text'
                    ? (new ContentBuilder($index->content ?? ''))->getFullyHydratedContent()
                    : null,
            ])
            ->values();

        return inertia('Rules/Glossary', [
            'entries' => $entries,
        ]);
    }

    public function view(Request $request, Index $index)
    {
        $index->loadMissing('newestVersion', 'publishedBy');
        $index = $index->newestVersion ?? $index;

        if (! $index->published_at) {
            return response('', 404);
        }

        return $this->renderIndex($index);
    }

    public function viewHistory(Request $request, Index $index)
    {
        $index->loadMissing('newestVersion', 'publishedBy');

        $currentVersion = $index->newestVersion ?? $index;

        if ($currentVersion->id === $index->id) {
            return redirect()->route('rules.index.view', $index->slug);
        }

        if (! $index->published_at) {
            return response('', 404);
        }

        return $this->renderIndex($index, [
            'viewing_old_version' => true,
            'changes' => VersionDiff::between($index, $currentVersion),
            'current_version_url' => route('rules.index.view', $currentVersion->slug),
        ]);
    }

    private function renderIndex(Index $index, array $extra = [])
    {
        $content = ContentBuilder::hydrateCached($index->content ?? '', "index:{$index->id}", $index->published_at);

        return inertia('Rules/IndexView', array_merge([
            'title' => ContentBuilder::parseTitleTags($index->title),
            'title_text' => ContentBuilder::toPlainText($index->title),
            'meta_description' => Str::limit(ContentBuilder::toSearchable($index->content ?? ''), 155),
            'type' => $index->type->value,
            'content' => $content,
            'image' => $index->image,
            'published_at' => $index->published_at->format('m-d-Y'),
            'published_by' => $index->publishedBy->name,
            'references' => ContentReferencesService::getForModel($index),
        ], $extra));
    }
}

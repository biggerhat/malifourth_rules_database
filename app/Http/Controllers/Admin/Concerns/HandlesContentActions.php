<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Actions\Approvals\ReviewApprovalAction;
use App\Enums\MessageTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The actions every versioned content controller shares: delete, publish and the three bulk actions.
 *
 * Controllers keep thin typed methods (so route-model binding still works) that call these, and set:
 *
 *   protected string $contentModel = Page::class;
 *   protected string $routePrefix = 'admin.pages';
 *   protected string $plural = 'page(s)';
 *   protected string $titleColumn = 'title';            // optional
 *   protected bool $bulkDeleteUnpublishedOnly = true;   // optional
 */
trait HandlesContentActions
{
    protected function titleOf(Model $item): string
    {
        return (string) ($item->{$this->titleColumn ?? 'title'} ?? '');
    }

    protected function deleteItem(Model $item): RedirectResponse
    {
        $name = $this->titleOf($item);

        $item->delete();

        return to_route($this->routePrefix.'.index')->withMessage($name.' has been deleted.');
    }

    protected function publishItem(Request $request, Model $item): RedirectResponse
    {
        try {
            $item->publish($request->user());
        } catch (\Exception $exception) {
            return redirect()->back()->withMessage($exception->getMessage(), messageType: MessageTypeEnum::destructive);
        }

        return to_route($this->routePrefix.'.index')->withMessage($this->titleOf($item).' has been published!');
    }

    /** Approves everything still waiting; goes through the review action so submitters are told. */
    protected function bulkApproveItems(Request $request): RedirectResponse
    {
        $items = $this->bulkItems($request);
        $count = 0;

        foreach ($items as $item) {
            if ($item->approval && ! $item->approval->approved_at) {
                ReviewApprovalAction::approve($item->approval, $request->user());
                $count++;
            }
        }

        return redirect()->back()->withMessage("{$count} {$this->plural} approved.");
    }

    protected function bulkPublishItems(Request $request): RedirectResponse
    {
        $count = 0;
        $errors = [];

        foreach ($this->bulkItems($request) as $item) {
            try {
                $item->publish($request->user());
                $count++;
            } catch (\Exception $e) {
                $errors[] = $this->titleOf($item).': '.$e->getMessage();
            }
        }

        $message = "{$count} {$this->plural} published.";
        if (! empty($errors)) {
            $message .= ' Errors: '.implode('; ', $errors);
        }

        return redirect()->back()->withMessage($message);
    }

    protected function bulkDeleteItems(Request $request): RedirectResponse
    {
        $validated = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);

        $query = $this->contentModel::whereIn('id', $validated['ids']);
        if ($this->bulkDeleteUnpublishedOnly ?? true) {
            $query->whereNull('published_at');
        }

        return redirect()->back()->withMessage("{$query->delete()} {$this->plural} deleted.");
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Model> */
    private function bulkItems(Request $request)
    {
        $validated = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);

        return $this->contentModel::with('approval')->whereIn('id', $validated['ids'])->get();
    }
}

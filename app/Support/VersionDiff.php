<?php

namespace App\Support;

use App\Services\ContentBuilder\ContentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * What changed between two published versions of the same content, as readable text for the public
 * "older version" pages. Fields that only differ in formatting or markup are left out.
 */
class VersionDiff
{
    /**
     * @return list<array{key: string, label: string, before: string, after: string}>
     */
    public static function between(Model $old, Model $current): array
    {
        if ($old->is($current)) {
            return [];
        }

        $changes = [];

        foreach (ContentFields::reviewable(get_class($old)) as $field) {
            if (! array_key_exists($field, $old->getAttributes()) || ! array_key_exists($field, $current->getAttributes())) {
                continue;
            }

            $before = ContentBuilder::toReadableText((string) ($old->{$field} ?? ''));
            $after = ContentBuilder::toReadableText((string) ($current->{$field} ?? ''));

            if ($before !== $after) {
                $changes[] = ['key' => $field, 'label' => Str::headline($field), 'before' => $before, 'after' => $after];
            }
        }

        return $changes;
    }
}

<?php

namespace ErnestDefoe\Postcards;

/**
 * Writes Postcards' settings for a tag. A row that ends up saying nothing
 * different from the defaults is deleted rather than kept, so "does this tag
 * have settings?" is always "does it have a row?".
 */
class TagStyles
{
    public function set(int $tagId, string $column, ?string $value): void
    {
        $style = TagStyle::query()->firstOrNew(['tag_id' => $tagId]);
        $style->setAttribute($column, $value ?? ($column === 'cover_mode' ? 'empty' : null));

        if (! $style->isEmpty()) {
            $style->save();
        } elseif ($style->exists) {
            $style->delete();
        }
    }
}

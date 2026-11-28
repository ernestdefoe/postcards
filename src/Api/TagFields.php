<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\TagStyle;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Tags\Tag;
use WeakMap;

/**
 * Postcards' settings on every tag: `postcardsCover` (the uploaded cover's
 * URL), `postcardsCoverMode` (empty | always), `postcardsCards` (on | off |
 * null) and `postcardsLayout` (grid | masonry | wide | null). The last three
 * are writable by admins through core's tag update.
 *
 * Every tag's row is read in ONE query per request (the tags list serializes
 * every tag at once), never a query per tag.
 */
class TagFields
{
    /** @var WeakMap<object, array<array-key, TagStyle>> */
    private WeakMap $styles;

    public function __construct(private CoverStore $covers)
    {
        $this->styles = new WeakMap();
    }

    public function __invoke(): array
    {
        return [
            Schema\Str::make('postcardsCover')
                ->nullable()
                ->get(fn (Tag $tag, Context $context) => $this->covers->url($this->style($tag, $context)?->cover_path)),

            $this->choice('postcardsCoverMode', 'cover_mode', TagStyle::MODES, false),
            $this->choice('postcardsCards', 'cards', TagStyle::CARDS, true),
            $this->choice('postcardsLayout', 'layout', TagStyle::LAYOUTS, true),
        ];
    }

    /** @param string[] $allowed */
    private function choice(string $name, string $column, array $allowed, bool $nullable): Schema\Str
    {
        return Schema\Str::make($name)
            ->nullable($nullable)
            ->get(fn (Tag $tag, Context $context) => $this->value($this->style($tag, $context), $column) ?? ($nullable ? null : $allowed[0]))
            ->writable(fn (Tag $tag, Context $context) => $context->getActor()->isAdmin())
            ->rule('nullable', $nullable)
            ->rule('in:'.implode(',', $allowed))
            ->save(fn (Tag $tag, ?string $value) => $this->store((int) $tag->id, $column, $value));
    }

    private function value(?TagStyle $style, string $column): ?string
    {
        $value = $style?->getAttribute($column);

        return is_string($value) ? $value : null;
    }

    private function store(int $tagId, string $column, ?string $value): void
    {
        $style = TagStyle::query()->firstOrNew(['tag_id' => $tagId]);
        $style->{$column} = $value ?? ($column === 'cover_mode' ? 'empty' : null);

        if (! $style->isEmpty()) {
            $style->save();
        } elseif ($style->exists) {
            $style->delete();
        }
    }

    private function style(Tag $tag, Context $context): ?TagStyle
    {
        $this->styles[$context->request] ??= TagStyle::query()->get()->keyBy('tag_id')->all();

        return $this->styles[$context->request][(int) $tag->id] ?? null;
    }
}

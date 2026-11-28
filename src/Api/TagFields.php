<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\TagStyle;
use ErnestDefoe\Postcards\TagStyles;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Tags\Tag;

/**
 * Postcards' settings on every tag: `postcardsCover` (the uploaded cover's
 * URL), `postcardsCoverMode` (empty | always), `postcardsCards` (on | off |
 * null) and `postcardsLayout` (grid | masonry | wide | null). The last three
 * are writable by admins through core's tag update.
 *
 * Every tag's settings come from one cached map (TagStyles), never a query
 * per tag.
 */
class TagFields
{
    public function __construct(
        private CoverStore $covers,
        private TagStyles $styles,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Str::make('postcardsCover')
                ->nullable()
                ->get(fn (Tag $tag) => $this->covers->url($this->value($tag, 'cover_path'))),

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
            ->get(fn (Tag $tag) => $this->value($tag, $column) ?? ($nullable ? null : $allowed[0]))
            ->writable(fn (Tag $tag, Context $context) => $context->getActor()->isAdmin())
            ->rule('nullable', $nullable)
            ->rule('in:'.implode(',', $allowed))
            ->save(fn (Tag $tag, ?string $value) => $this->styles->set((int) $tag->id, $column, $value));
    }

    private function value(Tag $tag, string $column): ?string
    {
        $value = $this->styles->all()[(int) $tag->id][$column] ?? null;

        return is_string($value) ? $value : null;
    }
}

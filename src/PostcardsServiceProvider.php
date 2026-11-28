<?php

namespace ErnestDefoe\Postcards;

use ErnestDefoe\Postcards\Cover\NoUploads;
use ErnestDefoe\Postcards\Cover\UploadResolver;
use Flarum\Foundation\AbstractServiceProvider;

/** Without fof/upload, uuid-only pictures resolve to nothing (Integration\FofUploadsProvider replaces this). */
class PostcardsServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->bind(UploadResolver::class, NoUploads::class);
    }
}

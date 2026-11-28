<?php

namespace ErnestDefoe\Postcards\Cover;

/** The resolver while fof/upload is not enabled: no file is ever found. */
class NoUploads implements UploadResolver
{
    public function resolveMany(array $uuids): array
    {
        return [];
    }
}

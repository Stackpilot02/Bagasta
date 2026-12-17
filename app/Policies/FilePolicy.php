<?php

namespace App\Policies;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Support\FileSource;
use App\Models\User;

class FilePolicy
{
    public function download(User $user, File $file): bool
    {
        return $user->hasPermissionTo('file.download')
            && FileSource::canView($user, $file);
    }

    public function preview(User $user, File $file): bool
    {
        return $this->download($user, $file);
    }
}

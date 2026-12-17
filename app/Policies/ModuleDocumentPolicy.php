<?php

namespace App\Policies;

use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Support\FileSource;
use App\Models\User;

class ModuleDocumentPolicy
{
    public function view(User $user, ModuleDocument $document): bool
    {
        $folder = $document->folder;

        return $folder !== null
            && ModuleFolder::userCanView($user, $folder->module_key);
    }

    public function download(User $user, ModuleDocument $document): bool
    {
        if (! $this->view($user, $document)) {
            return false;
        }

        if (! $document->file_id) {
            return true;
        }

        $file = $document->file;

        return $file !== null
            && $user->hasPermissionTo('file.download')
            && FileSource::canView($user, $file);
    }
}

<?php

namespace App\Policies;

use App\Domain\Shared\Models\ModuleFolder;
use App\Models\User;

class ModuleFolderPolicy
{
    public function view(User $user, ModuleFolder $folder): bool
    {
        return ModuleFolder::userCanView($user, $folder->module_key);
    }

    public function manage(User $user, ModuleFolder $folder): bool
    {
        return ModuleFolder::userCanManage($user, $folder->module_key);
    }
}

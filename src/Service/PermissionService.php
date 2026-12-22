<?php

namespace App\Service;

use App\Entity\User;

class PermissionService
{
   public function can(User $user, string $module, string $action): bool
    {
        foreach ($user->getPermissions() as $permission) {
            if ($permission->getModule()->getName() === $module) {
                return match($action) {
                    'show' => $permission->isCanShow(),
                    'add' => $permission->isCanAdd(),
                    'edit' => $permission->isCanEdit(),
                    'delete' => $permission->isCanDelete(),
                    'validate' => $permission->isCanValidate(),
                    default => false
                };
            }
        }

        return false;
    }
}

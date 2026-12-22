<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy extends CourseContentPolicy
{
    public function view(User $user, Material $material): bool
    {
        return $this->update($user, $material)
            || ($material->isOpen() && (bool) $user->student?->canStudy($material->course));
    }

    public function download(User $user, Material $material): bool
    {
        return $this->update($user, $material) || ($material->can_download && $this->view($user, $material));
    }

    public function delete(User $user, Material $material): bool
    {
        return $this->update($user, $material);
    }
}

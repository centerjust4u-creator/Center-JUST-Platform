<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\User;

class GamePolicy extends CourseContentPolicy
{
    public function view(User $user, Game $game): bool
    {
        return $this->update($user, $game) || ($game->is_published && (bool) $user->student?->canStudy($game->course));
    }

    public function delete(User $user, Game $game): bool
    {
        return $this->update($user, $game);
    }
}

<?php

namespace App\Policies;

use App\Models\DailyList;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DailyListPolicy
{
    /**
     * Only the user who owns a daily list can see it. Anyone else gets a not
     * found page, so they cannot tell it exists.
     */
    public function view(User $user, DailyList $dailyList): Response
    {
        return $dailyList->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Only the user who owns a daily list can change what is on it, on the same
     * terms as seeing it.
     */
    public function update(User $user, DailyList $dailyList): Response
    {
        return $this->view($user, $dailyList);
    }

    /**
     * Only the user who owns a daily list can delete it, on the same terms as
     * seeing it.
     */
    public function delete(User $user, DailyList $dailyList): Response
    {
        return $this->view($user, $dailyList);
    }
}

<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

/**
 * Activity-level access around the field tools (2026-11-27).
 *
 * Admin and Secretary keep the office-wide view. A faculty member may open an
 * activity they lead or are assigned to, so the person running the session can
 * take attendance and show the evaluation QR without asking the Secretary to
 * hold the screen.
 */
class ActivityPolicy
{
    public function viewEvaluation(User $user, Activity $activity): bool
    {
        return $this->leadsOrIsAssigned($user, $activity);
    }

    /**
     * The tablet roster and its PDF. Same scope as the QR: running the session
     * is what earns the write, not merely being able to see the project.
     */
    public function manageAttendance(User $user, Activity $activity): bool
    {
        return $this->leadsOrIsAssigned($user, $activity);
    }

    private function leadsOrIsAssigned(User $user, Activity $activity): bool
    {
        if ($user->isAdmin() || $user->isSecretary()) {
            return true;
        }

        if (! $user->isFaculty()) {
            return false;
        }

        $faculty = $user->faculty;

        if ($faculty === null) {
            return false;
        }

        $activity->loadMissing('program', 'faculty');

        if ($activity->program?->program_lead_id === $faculty->id) {
            return true;
        }

        return $activity->faculty->contains('id', $faculty->id);
    }
}

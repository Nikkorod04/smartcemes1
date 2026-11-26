<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

/**
 * Activity-level access around the anonymous evaluation QR (2026-11-27).
 *
 * Admin and Secretary keep the office-wide view. A faculty member may open the
 * QR page for an activity they lead or are assigned to, so the person running
 * the session can show the QR and watch responses arrive without asking the
 * Secretary to hold the screen.
 */
class ActivityPolicy
{
    public function viewEvaluation(User $user, Activity $activity): bool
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

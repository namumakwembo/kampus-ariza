<?php

namespace App\Policies;

use App\Models\CampusReport;
use App\Models\User;

class CampusReportPolicy
{
    public function view(User $user, CampusReport $report): bool
    {
        return $user->isStaff() || $report->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->isStaff();
    }

    public function update(User $user, CampusReport $report): bool
    {
        return ! $user->isStaff() && $report->user_id === $user->id && $report->isPending();
    }

    public function delete(User $user, CampusReport $report): bool
    {
        return $this->update($user, $report);
    }

    public function process(User $user, CampusReport $report): bool
    {
        return $user->isStaff();
    }
}

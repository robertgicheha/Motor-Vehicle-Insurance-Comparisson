<?php

namespace App\Reports\Datasets;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * One user's chronological activity timeline (same source as the User Story page).
 */
class UserStory extends ActivityLogs
{
    public function title(): string
    {
        return 'User Story Report';
    }

    public function prefix(): string
    {
        return 'STY';
    }

    public function rows(Request $request, int $limit): array
    {
        // Never fall back to "everyone" — a story is always about one user.
        if (! $request->filled('user_id')) {
            return [[], 0];
        }

        return parent::rows($request, $limit);
    }

    public function filters(Request $request): array
    {
        $name = User::whereKey($request->user_id)->value('username');

        return ['User' => $name ?? 'None selected'] + $this->dateFilters($request);
    }
}

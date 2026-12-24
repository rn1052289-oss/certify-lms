<?php

declare(strict_types=1);

namespace App\UseCases\Plan;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * プラン詳細表示用のデータを取得するユースケース。
 *
 * 受講者はプランごとに増え続けるため、全件ではなくページ単位で取得する。
 * 受講者数は件数だけを集計する(withCount)。
 */
final class ShowAction
{
    public const USERS_PER_PAGE = 20;

    /**
     * @return array{plan: Plan, users: LengthAwarePaginator<int, User>}
     */
    public function __invoke(Plan $plan): array
    {
        $plan->load(['createdBy', 'updatedBy'])->loadCount('users');

        $users = $plan->users()
            ->orderBy('id')
            ->paginate(self::USERS_PER_PAGE);

        return [
            'plan' => $plan,
            'users' => $users,
        ];
    }
}

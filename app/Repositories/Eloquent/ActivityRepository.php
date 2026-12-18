<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Activity;
use App\Models\User;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ActivityRepository implements ActivityRepositoryInterface
{
    public function forSubject(int $familyId, Model $subject, int $limit = 50): Collection
    {
        return Activity::query()
            ->where('family_id', $familyId)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function record(int $familyId, Model $subject, ?User $causer, string $event, string $description): void
    {
        Activity::query()->create([
            'family_id' => $familyId,
            'log_name' => 'family',
            'description' => $description,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'event' => $event,
            'causer_type' => $causer?->getMorphClass(),
            'causer_id' => $causer?->getKey(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Family;

use App\DTOs\Family\FamilyData;
use App\Enums\CategoryType;
use App\Enums\FamilyRole;
use App\Enums\WalletType;
use App\Models\Family;
use App\Models\User;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FamilyService
{
    public function __construct(
        private readonly FamilyRepositoryInterface $families,
        private readonly WalletRepositoryInterface $wallets,
        private readonly CategoryRepositoryInterface $categories,
        private readonly ActivityRepositoryInterface $activities,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * Create a family owned by $owner, with default wallet and categories,
     * and make it the owner's active family.
     */
    public function create(FamilyData $data, User $owner): Family
    {
        return DB::transaction(function () use ($data, $owner): Family {
            $family = $this->families->create([
                'name' => $data->name,
                'slug' => $this->uniqueSlug($data->name),
                'period_start_day' => $data->periodStartDay,
                'timezone' => $data->timezone,
            ]);

            $this->families->addMember($family, $owner, FamilyRole::Owner);
            $this->families->setCurrentFamily($owner, $family);

            $this->tenant->run($family, fn () => $this->seedDefaults());

            return $family;
        });
    }

    /**
     * @return Collection<int, Family>
     */
    public function familiesOf(User $user): Collection
    {
        return $this->families->forUser($user);
    }

    /**
     * The user's active family, falling back to their first family when the
     * stored one is gone or no longer theirs. Null when they have none.
     */
    public function resolveActive(User $user): ?Family
    {
        if ($user->current_family_id !== null) {
            $family = $this->families->findForMember($user->current_family_id, $user);

            if ($family !== null) {
                return $family;
            }
        }

        $family = $this->families->forUser($user)->first();
        $this->families->setCurrentFamily($user, $family);

        return $family;
    }

    /**
     * The family if the user is a member of it, otherwise null (BR-I06).
     */
    public function memberFamily(User $user, int $familyId): ?Family
    {
        return $this->families->findForMember($familyId, $user);
    }

    public function roleOf(Family $family, User $user): ?FamilyRole
    {
        return $this->families->roleOf($family, $user);
    }

    /**
     * Switch the active family; returns null when the user is not a member (BR-I06).
     */
    public function switchTo(User $user, int $familyId): ?Family
    {
        $family = $this->families->findForMember($familyId, $user);

        if ($family !== null) {
            $this->families->setCurrentFamily($user, $family);
        }

        return $family;
    }

    /**
     * @return array{weekly_summary_enabled: bool, monthly_summary_enabled: bool}
     */
    public function summaryPreferences(Family $family): array
    {
        $settings = $family->settings ?? [];

        return [
            'weekly_summary_enabled' => (bool) ($settings['weekly_summary_enabled'] ?? true),
            'monthly_summary_enabled' => (bool) ($settings['monthly_summary_enabled'] ?? true),
        ];
    }

    /**
     * @param  array<string, bool>  $preferences
     * @return array{weekly_summary_enabled: bool, monthly_summary_enabled: bool}
     */
    public function updateSummaryPreferences(Family $family, array $preferences): array
    {
        $current = $family->settings ?? [];
        $updated = [
            ...$current,
            ...array_intersect_key($preferences, array_flip(['weekly_summary_enabled', 'monthly_summary_enabled'])),
        ];

        $family = $this->families->update($family, ['settings' => $updated]);

        return $this->summaryPreferences($family);
    }

    /**
     * Soft-delete a family owned by $actor (30-day retention, BR-I08).
     * Returns false when the user is not a member of that family (BR-I06).
     */
    public function deleteFamily(User $actor, int $familyId): bool
    {
        $family = $this->families->findForMember($familyId, $actor);

        if ($family === null) {
            return false;
        }

        if ($this->families->roleOf($family, $actor) !== FamilyRole::Owner) {
            abort(403, 'Hanya pemilik keluarga yang dapat menghapus keluarga.');
        }

        DB::transaction(function () use ($family, $actor): void {
            $this->activities->record($family->id, $family, $actor, 'deleted', "Menghapus keluarga {$family->name}");
            $this->families->softDelete($family);
        });

        return true;
    }

    private function seedDefaults(): void
    {
        foreach (config('budgeting.default_wallets', []) as $index => $wallet) {
            $this->wallets->create([
                'name' => $wallet['name'],
                'type' => WalletType::from($wallet['type']),
                'icon' => $wallet['icon'] ?? null,
                'color' => $wallet['color'] ?? null,
                'sort_order' => $index,
            ]);
        }

        foreach (config('budgeting.default_categories', []) as $type => $items) {
            foreach ($items as $index => $category) {
                $this->categories->create([
                    'type' => CategoryType::from($type),
                    'name' => $category['name'],
                    'icon' => $category['icon'] ?? null,
                    'color' => $category['color'] ?? null,
                    'keywords' => $category['keywords'] ?? [],
                    'is_default' => true,
                    'sort_order' => $index,
                ]);
            }
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'keluarga';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while ($this->families->slugExists($slug));

        return $slug;
    }
}

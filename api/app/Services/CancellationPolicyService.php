<?php

namespace App\Services;

use App\Contracts\Repositories\CancellationPolicyRepositoryInterface;
use App\Models\CancellationPolicy;
use App\Models\Facility;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Each facility has at most one default policy, and it must be active.
 * The first policy a facility gets becomes its default.
 */
class CancellationPolicyService
{
    public function __construct(
        protected CancellationPolicyRepositoryInterface $cancellationPolicyRepository,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $facility->cancellationPolicies()
            ->with('rules')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public function create(Facility $facility, array $data): CancellationPolicy
    {
        return DB::transaction(function () use ($facility, $data) {
            $isFirst = !$facility->cancellationPolicies()->exists();
            $makeDefault = $isFirst || !empty($data['is_default']);

            $this->assertDefaultIsActive($makeDefault, $data['is_active'] ?? true);

            /** @var CancellationPolicy $policy */
            $policy = $this->cancellationPolicyRepository->create([
                ...collect($data)->except('rules')->all(),
                'facility_id' => $facility->id,
                'is_default' => $makeDefault,
            ]);

            $this->replaceRules($policy, $data['rules']);

            if ($makeDefault) {
                $this->unsetOtherDefaults($policy);
            }

            return $policy->refresh()->load('rules');
        });
    }

    /**
     * `rules`, when sent, replaces all of the policy's rules.
     */
    public function update(CancellationPolicy $policy, array $data): CancellationPolicy
    {
        DB::transaction(function () use ($policy, $data) {
            $isDefault = array_key_exists('is_default', $data) ? (bool) $data['is_default'] : $policy->is_default;
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $policy->is_active;

            if ($policy->is_default && !$isDefault) {
                throw ValidationException::withMessages([
                    'is_default' => ['Make another policy the default instead.'],
                ]);
            }

            $this->assertDefaultIsActive($isDefault, $isActive);

            $this->cancellationPolicyRepository->update($policy, collect($data)->except('rules')->all());

            if (isset($data['rules'])) {
                $this->replaceRules($policy, $data['rules']);
            }

            if ($isDefault) {
                $this->unsetOtherDefaults($policy);
            }
        });

        return $policy->refresh()->load('rules');
    }

    /**
     * Deleting the default promotes the facility's next active policy.
     */
    public function delete(CancellationPolicy $policy): void
    {
        DB::transaction(function () use ($policy) {
            $this->cancellationPolicyRepository->delete($policy);

            if ($policy->is_default) {
                $next = CancellationPolicy::query()
                    ->where('facility_id', $policy->facility_id)
                    ->where('is_active', true)
                    ->latest('id')
                    ->first();

                $next?->update(['is_default' => true]);
            }
        });
    }

    private function replaceRules(CancellationPolicy $policy, array $rules): void
    {
        $policy->rules()->delete();

        $sorted = collect($rules)->sortByDesc('hours_before_booking')->values();

        foreach ($sorted as $priority => $rule) {
            $policy->rules()->create([
                'hours_before_booking' => $rule['hours_before_booking'],
                'refund_percentage' => $rule['refund_percentage'],
                'priority' => $priority,
            ]);
        }

        $policy->unsetRelation('rules');
    }

    private function unsetOtherDefaults(CancellationPolicy $policy): void
    {
        CancellationPolicy::query()
            ->where('facility_id', $policy->facility_id)
            ->whereKeyNot($policy->id)
            ->update(['is_default' => false]);
    }

    private function assertDefaultIsActive(bool $isDefault, bool $isActive): void
    {
        if ($isDefault && !$isActive) {
            throw ValidationException::withMessages([
                'is_active' => ['The default policy must be active.'],
            ]);
        }
    }
}

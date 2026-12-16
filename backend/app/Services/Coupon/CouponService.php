<?php

namespace App\Services\Coupon;

use App\Models\Coupon;
use App\Models\CouponType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    // Create a coupon campaign and its reward rule
    public function create(array $data, User $user): Coupon
    {
        return DB::transaction(function () use ($data, $user) {
            // retrieve and lock coupon type
            // Lock coupon types in a consistent order.
            $couponTypes = CouponType::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Retrieve the selected coupon type.
            $couponType = $couponTypes->find(
                $data['coupon_type_id']
            );

            if (! $couponType || ! $couponType->is_active) {
                throw ValidationException::withMessages([
                    'coupon_type_id' => 'Invalid or inactive coupon type',
                ]);
            }

            // Separate reward rule data from coupon data
            $rewardData = $data['reward_rule'];

            unset($data['reward_rule']);

            // Normalize optional coupon field
            $data['branch_id'] = $data['branch_id'] ?? null;
            $data['minimum_amount'] = $data['minimum_amount'] ?? 0;
            $data['maximum_discount'] = $data['maximum_discount'] ?? null;
            $data['status'] = $data['status'] ?? 'active';

            // validate coupon scope
            $this->validateScope($couponType, $data['branch_id']);

            // Validate permissions and branch access.
            $this->validateAccess($user, $couponType, $data['branch_id']);

            // Validate coupon configuration.
            $this->validateConfiguration($data, $rewardData, $couponType);

            // Prevent conflicting campaigns.
            $this->ensureNoConflictingCampaign($data, $couponType);

            // assign to authenticated user as the creator
            $data['created_by'] = $user->id;

            // create the coupon compaign
            $coupon = Coupon::create($data);

            // create the associated reward rule
            $coupon->rewardRule()->create($rewardData);

            return $coupon->load([
                'couponType',
                'rewardRule',
                'branch',
                'createdBy',
            ]);
        });
    }

    // Update a coupon campaign and its reward rule.
    public function update(int $id, array $data, User $user): Coupon
    {
        return DB::transaction(function () use ($id, $data, $user) {

            // Lock coupon types in a consistent order.
            $couponTypes = CouponType::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Retrieve and lock the existing coupon.
            $coupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Retrieve the original coupon type.
            $originalCouponType = $couponTypes->find(
                $coupon->coupon_type_id
            );

            if (! $originalCouponType) {
                throw ValidationException::withMessages([
                    'coupon_type_id' => 'Invalid coupon type.',
                ]);
            }

            // Validate access to the original campaign.
            $this->validateAccess(
                $user,
                $originalCouponType,
                $coupon->branch_id
            );

            // Retrieve and lock the existing reward rule.
            $rewardRule = $coupon->rewardRule()
                ->lockForUpdate()
                ->firstOrFail();

            $coupon->setRelation('rewardRule', $rewardRule);

            // Define fields that can be updated.
            $couponFields = [
                'coupon_type_id',
                'branch_id',
                'name',
                'description',
                'discount_type',
                'discount_value',
                'minimum_amount',
                'maximum_discount',
                'start_date',
                'end_date',
                'usage_limit',
                'usage_per_customer',
                'status',
            ];

            $rewardFields = [
                'required_spending',
                'required_visits',
                'minimum_qualifying_amount',
                'validity_days',
            ];

            // Merge existing coupon data with incoming data.
            $couponData = array_replace(
                Arr::only($coupon->getRawOriginal(), $couponFields),
                Arr::only($data, $couponFields)
            );

            // Merge existing reward rules with incoming reward rules.
            $rewardData = array_replace(
                Arr::only($rewardRule->getRawOriginal(), $rewardFields),
                Arr::only($data['reward_rule'] ?? [], $rewardFields)
            );

            // Normalize optional coupon fields.
            $couponData['branch_id'] = $couponData['branch_id'] ?? null;
            $couponData['minimum_amount'] = $couponData['minimum_amount'] ?? 0;
            $couponData['maximum_discount'] = $couponData['maximum_discount'] ?? null;

            // Require a new discount value when changing discount type.
            if ($couponData['discount_type'] !== $coupon->discount_type) {
                if (! array_key_exists('discount_value', $data)) {
                    throw ValidationException::withMessages([
                        'discount_value' => 'A new discount value is required when changing the discount type.',
                    ]);
                }

                // Clear the old percentage cap when switching to fixed.
                if (
                    $couponData['discount_type'] === 'fixed'
                    && ! array_key_exists('maximum_discount', $data)
                ) {
                    $couponData['maximum_discount'] = null;
                }
            }

            // Retrieve the selected coupon type.
            $couponType = $couponTypes->find($couponData['coupon_type_id']);

            if (! $couponType || ! $couponType->is_active) {
                throw ValidationException::withMessages([
                    'coupon_type_id' => 'Invalid or inactive coupon type.',
                ]);
            }

            // Prevent changing the start date to a past date.
            $newStartDate = Carbon::parse($couponData['start_date']);

            if (! $newStartDate->equalTo($coupon->start_date) && $newStartDate->lessThan(now())) {
                throw ValidationException::withMessages([
                    'start_date' => 'The new start date cannot be in the past.',
                ]);
            }

            // Validate the new coupon scope.
            $this->validateScope($couponType, $couponData['branch_id']);

            // Validate access to the new configuration.
            $this->validateAccess($user, $couponType, $couponData['branch_id']);

            // Validate the complete coupon configuration.
            $this->validateConfiguration($couponData, $rewardData, $couponType);

            // Validate campaign status and end date changes.
            $this->validateLifecycleChanges($coupon, $couponData);

            // Protect existing coupon configuration.
            $this->ensureConfigurationEditable($coupon, $couponData, $rewardData);

            // Prevent overlapping campaigns.
            $this->ensureNoConflictingCampaign($couponData, $couponType, $coupon->id);

            // Update the coupon campaign.
            $coupon->fill($couponData);
            $coupon->save();

            // Update the associated reward rule.
            $rewardRule->fill($rewardData);
            $rewardRule->save();

            // Return the updated coupon with its relationships.
            return $coupon->load([
                'couponType',
                'rewardRule',
                'branch',
                'createdBy',
            ]);
        });
    }

    // Delete an unused coupon campaign.
    public function delete(int $id, User $user): void
    {
        DB::transaction(function () use ($id, $user) {

            // Lock coupon types in a consistent order.
            $couponTypes = CouponType::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Retrieve and lock the existing coupon.
            $coupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Retrieve the coupon type.
            $couponType = $couponTypes->find(
                $coupon->coupon_type_id
            );

            if (! $couponType) {
                throw ValidationException::withMessages([
                    'coupon_type_id' => 'Invalid coupon type.',
                ]);
            }

            // Validate permissions and branch access.
            $this->validateAccess(
                $user,
                $couponType,
                $coupon->branch_id
            );

            // Prevent deleting active campaigns.
            if ($coupon->status === 'active') {
                throw ValidationException::withMessages([
                    'status' => 'Deactivate the coupon campaign before deleting.',
                ]);
            }

            // Prevent deleting campaigns that have already started.
            if ($coupon->start_date->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'coupon' => 'Campaigns that have already started cannot be deleted.',
                ]);
            }

            // Prevent deleting campaigns with issued customer coupons.
            if ($coupon->customerCoupons()->exists()) {
                throw ValidationException::withMessages([
                    'coupon' => 'Cannot delete a campaign with issued customer coupons.',
                ]);
            }

            // Prevent deleting campaigns with usage history.
            if ($coupon->usages()->exists()) {
                throw ValidationException::withMessages([
                    'coupon' => 'Cannot delete a campaign with coupon usage history.',
                ]);
            }

            // Delete the coupon campaign.
            $coupon->delete();
        });
    }

    // Validate coupon scope and branch access
    private function validateScope(CouponType $couponType, ?int $branchId): void
    {
        // Global coupon types cannot belong to a branch
        if ($couponType->allowed_scope === 'global' && $branchId !== null) {
            throw ValidationException::withMessages([
                'branch_id' => 'This coupon type only supports global compaigns.',
            ]);
        }

        // Branch coupon type requires a branch
        if ($couponType->allowed_scope === 'branch' && $branchId === null) {
            throw ValidationException::withMessages([
                'branch_id' => 'A branch is required for this coupon type.',
            ]);
        }
    }

    // Validate campaign permissions and branch access.
    private function validateAccess(
        User $user,
        CouponType $couponType,
        ?int $branchId
    ): void {

        // Super Admin can only manage global campaigns.
        if ($user->isSuperAdmin()) {
            if ($branchId !== null) {
                throw new AuthorizationException(
                    'Super Admin can only manage global coupon campaigns.'
                );
            }

            return;
        }

        // Only admins with the required permission
        // can manage branch coupon campaigns.
        if (
            $user->role?->slug !== 'admin' ||
            ! $user->hasPermission('manage-branch-coupons')
        ) {
            throw new AuthorizationException(
                'You are not authorized to manage branch coupons.'
            );
        }

        // Branch campaigns require a branch.
        if ($branchId === null) {
            throw new AuthorizationException(
                'You cannot manage global coupon campaigns.'
            );
        }

        // Branch campaigns only support visit rewards.
        if ($couponType->code !== 'visit_reward') {
            throw new AuthorizationException(
                'Branch campaigns only support visit rewards.'
            );
        }

        // Check access to the selected branch.
        $hasBranchAccess = $user->branches()
            ->where('branches.id', $branchId)
            ->exists();

        if (! $hasBranchAccess) {
            throw new AuthorizationException(
                'You do not have access to this branch.'
            );
        }
    }

    // Validate coupon configuration and business rules.
    private function validateConfiguration(array $data, array $rewardData, CouponType $couponType): void
    {
        // Validate percentage discount.
        if ($data['discount_type'] === 'percentage' && $data['discount_value'] > 100) {
            throw ValidationException::withMessages([
                'discount_value' => 'Percentage discount cannot exceed 100%.',
            ]);
        }

        // Fixed discounts do not support a maximum discount.
        if (
            $data['discount_type'] === 'fixed' && ($data['maximum_discount'] ?? null) !== null
        ) {
            throw ValidationException::withMessages([
                'maximum_discount' => 'Maximum discount is only supported for percentage discounts.',
            ]);
        }

        // Validate campaign date range.
        if (Carbon::parse($data['end_date'])->lessThanOrEqualTo(Carbon::parse($data['start_date']))) {
            throw ValidationException::withMessages([
                'end_date' => 'End date must be after the start date.',
            ]);
        }

        // Retrieve optional usage limits.
        $usageLimit = $data['usage_limit'] ?? null;
        $usagePerCustomer = $data['usage_per_customer'] ?? null;

        // Validate usage limits.
        if ($usageLimit !== null && $usagePerCustomer !== null && $usagePerCustomer > $usageLimit) {
            throw ValidationException::withMessages([
                'usage_per_customer' => 'Usage per customer cannot exceed the total usage limit.',
            ]);
        }

        // Validate reward rules based on coupon type.
        $this->validateRewardRule($couponType, $rewardData);
    }

    // Validate reward rules based on coupon type.
    private function validateRewardRule(CouponType $couponType, array $rewardData): void
    {
        // Determine required fields for each coupon type.
        $requiredFields = match ($couponType->code) {
            'spending_reward' => ['required_spending'],

            'visit_reward' => ['required_visits', 'minimum_qualifying_amount'],

            'first_visit_reward' => ['minimum_qualifying_amount'],

            default => throw ValidationException::withMessages([
                'coupon_type_id' => 'Unsupported coupon type.',
            ]),
        };

        // Available reward condition fields.
        $fields = ['required_spending', 'required_visits', 'minimum_qualifying_amount'];

        foreach ($fields as $field) {
            $value = $rewardData[$field] ?? null;

            // Check required fields.
            if (in_array($field, $requiredFields, true)) {
                if ($value === null) {
                    throw ValidationException::withMessages([
                        "reward_rule.$field" => "$field is required.",
                    ]);
                }
            } else {
                // Reject unsupported reward fields.
                if ($value !== null) {
                    throw ValidationException::withMessages([
                        "reward_rule.$field" => "$field is not supported for this coupon type.",
                    ]);
                }
            }
        }

        // Validate coupon validity period.
        if (($rewardData['validity_days'] ?? 0) < 1) {
            throw ValidationException::withMessages([
                'reward_rule.validity_days' => 'Validity days must be at least 1.',
            ]);
        }
    }

    // Prevent overlapping active coupon campaigns.
    private function ensureNoConflictingCampaign(
        array $data,
        CouponType $couponType,
        ?int $ignoreCouponId = null
    ): void {
        // Inactive campaigns do not cause conflicts.
        if ($data['status'] !== 'active') {
            return;
        }

        // Find active campaigns with overlapping dates.
        $query = Coupon::query()
            ->where('status', 'active')
            ->where('start_date', '<=', $data['end_date'])
            ->where('end_date', '>=', $data['start_date']);

        // Exclude the current campaign during an update.
        if ($ignoreCouponId !== null) {
            $query->where('id', '!=', $ignoreCouponId);
        }

        if ($data['branch_id'] !== null) {
            // Branch visit campaigns conflict within the same branch.
            $query->where('branch_id', $data['branch_id'])
                ->where('coupon_type_id', $couponType->id);
        } else {
            // Global campaigns only conflict with global campaigns.
            $query->whereNull('branch_id');

            if ($couponType->code === 'first_visit_reward') {
                // First visit rewards conflict with the same type.
                $query->where('coupon_type_id', $couponType->id);
            } else {
                // Global spending and visit rewards cannot overlap.
                $query->whereHas('couponType', function ($query) {
                    $query->whereIn('code', [
                        'spending_reward',
                        'visit_reward',
                    ]);
                });
            }
        }

        // Reject conflicting campaigns.
        if ($query->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages([
                'start_date' => 'An active coupon campaign already exists within the selected date range.',
            ]);
        }
    }

    private function ensureConfigurationEditable(Coupon $coupon, array $data, array $rewardData): void
    {

        // Check whether the campaign has already started.
        $hasStarted = $coupon->start_date->lessThanOrEqualTo(now());

        // Check whether any personal coupons have been issued.
        $hasIssuedCoupons = $coupon->customerCoupons()->exists();

        // Allow configuration changes before the campaign starts.
        if (! $hasStarted && ! $hasIssuedCoupons) {
            return;
        }

        // Define protected campaign fields.
        $protectedFields = [
            'coupon_type_id',
            'branch_id',
            'discount_type',
            'discount_value',
            'minimum_amount',
            'maximum_discount',
            'start_date',
        ];

        // Check whether protected campaign fields have changed.
        $coupon->fill($data);

        foreach ($protectedFields as $field) {
            if ($coupon->isDirty($field)) {
                throw ValidationException::withMessages([
                    $field =>
                    'This field cannot be changed after the campaign has started or coupons have been issued.',
                ]);
            }
        }

        // Protect reward rule configuration.
        $rewardRule = $coupon->rewardRule;

        $rewardRule->fill($rewardData);

        if ($rewardRule->isDirty()) {
            throw ValidationException::withMessages([
                'reward_rule' =>
                'Reward rules cannot be changed after the campaign has started or coupons have been issued.',
            ]);
        }

        // Prevent reducing campaign usage limits.
        foreach (['usage_limit', 'usage_per_customer'] as $field) {
            $oldValue = $coupon->getOriginal($field);
            $newValue = $coupon->{$field};

            if ($newValue !== null && ($oldValue === null || $newValue < $oldValue)) {
                throw ValidationException::withMessages([
                    $field =>
                    'Usage limits cannot be reduced after the campaign has started or coupons have been issued.',
                ]);
            }
        }
    }

    // Validate campaign lifecycle changes.
    private function validateLifecycleChanges(Coupon $coupon, array $data): void
    {
        $now = now();

        $hasStarted = $coupon->start_date
            ->lessThanOrEqualTo($now);

        $hasEnded = $coupon->end_date
            ->lessThanOrEqualTo($now);

        $newEndDate = Carbon::parse($data['end_date']);

        // Prevent changing the end date of an expired campaign.
        if (
            $hasEnded
            && ! $newEndDate->equalTo($coupon->end_date)
        ) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date of an expired campaign cannot be changed.',
            ]);
        }

        // Prevent moving the end date into the past.
        if (
            ! $newEndDate->equalTo($coupon->end_date)
            && $newEndDate->lessThanOrEqualTo($now)
        ) {
            throw ValidationException::withMessages([
                'end_date' => 'The new end date must be in the future.',
            ]);
        }

        // Prevent reopening a campaign after it has started or ended.
        if (
            $coupon->status === 'inactive'
            && $data['status'] === 'active'
            && ($hasStarted || $hasEnded)
        ) {
            throw ValidationException::withMessages([
                'status' => 'A campaign cannot be reactivated after its start date.',
            ]);
        }
    }
}

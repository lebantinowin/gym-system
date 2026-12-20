<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\MembershipTerm;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Memberships
{
    public static function quote(PosItem $plan): array
    {
        return [
            'id' => $plan->id, 'name' => $plan->name, 'days' => $plan->membership_days,
            'price' => $plan->price, 'currency' => SystemSetting::getValue('currency', 'PHP'),
        ];
    }

    public static function endDate(string $start, int $days): string
    {
        return Carbon::parse($start)->addDays($days - 1)->toDateString();
    }

    public static function nextStart(User $member, string $today): string
    {
        $last = $member->membershipTerms->first();

        return $last && $last->ends_on >= $today
            ? Carbon::parse($last->ends_on)->addDay()->toDateString()
            : $today;
    }

    public static function summary(User $member, string $today): ?array
    {
        if (! $member->canUseCard() || $member->membershipTerms->isEmpty()) {
            return null;
        }

        $terms = $member->membershipTerms;
        $latest = $terms->first();
        $current = $terms->first(fn ($term) => $term->starts_on <= $today && $term->ends_on >= $today);
        $next = $terms->last(fn ($term) => $term->starts_on > $today);
        $shown = $current ?? $next ?? $latest;

        return [
            'state' => $current ? 'active' : ($next ? 'scheduled' : 'expired'),
            'name' => $shown->plan_name,
            'starts' => $shown->starts_on,
            'ends' => $shown->ends_on,
            // Early renewals are contiguous, so they extend the paid-through date.
            'through' => $latest->ends_on,
            'expiring' => $current && $latest->ends_on <= self::endDate($today, 7),
        ];
    }

    public static function filter(Builder $members, string $filter, string $today): Builder
    {
        $active = fn ($terms) => $terms->covering($today);
        $future = fn ($terms) => $terms->where('starts_on', '>', $today);

        return match ($filter) {
            'active' => $members->whereHas('membershipTerms', $active),
            'expiring' => $members->whereHas('membershipTerms', $active)
                ->whereDoesntHave('membershipTerms', fn ($q) => $q->where('ends_on', '>', self::endDate($today, 7))),
            'scheduled' => $members->whereHas('membershipTerms', $future)->whereDoesntHave('membershipTerms', $active),
            'expired' => $members->has('membershipTerms')
                ->whereDoesntHave('membershipTerms', fn ($q) => $q->where('ends_on', '>=', $today)),
            'unassigned' => $members->doesntHave('membershipTerms'),
            default => $members,
        };
    }

    /** Issue one term and its sale together, including any other items in a locked POS cart. */
    public static function issue(int $memberId, array $quote, string $start, string $payment, array $cart = [], ?string $checkoutToken = null): MembershipTerm
    {
        return DB::transaction(function () use ($memberId, $quote, $start, $payment, $cart, $checkoutToken) {
            $member = User::where('role', 'user')->lockForUpdate()->find($memberId);
            if (! $member?->canUseCard()) {
                throw ValidationException::withMessages(['membership' => 'Choose a gym member. Non-members must first be updated in Members.']);
            }

            $plan = PosItem::lockForUpdate()->find($quote['id']);
            if (! $plan?->membership_days || self::quote($plan) !== $quote) {
                throw ValidationException::withMessages(['membership' => 'The plan changed. Select it again to review the current price and dates.']);
            }

            $today = Attendance::todayAtGym()->toDateString();
            $latest = $member->membershipTerms()->lockForUpdate()->first();
            if (($latest && $start <= $latest->ends_on)
                || (($cart || ($latest && $latest->ends_on >= $today)) && self::nextStart($member, $today) !== $start)) {
                throw ValidationException::withMessages(['membership' => 'The dates conflict with existing coverage. Reopen the membership to review the start date.']);
            }

            $end = self::endDate($start, $plan->membership_days);
            $sale = null;
            if ($payment !== 'recorded' || $cart) {
                if (! in_array($payment, VisitLedger::METHODS, true)) {
                    throw ValidationException::withMessages(['membership' => 'Select a payment method.']);
                }
                $items = $cart ?: [[
                    'id' => $plan->id, 'name' => $plan->name, 'price' => $plan->price, 'quantity' => 1,
                    'icon' => $plan->icon, 'membership_days' => $plan->membership_days,
                ]];
                $sale = Sale::create([
                    'user_id' => auth()->id(), 'customer_id' => $memberId, 'checkout_token' => $checkoutToken,
                    'description' => mb_substr(collect($items)->pluck('name')->join(', '), 0, 255), 'items' => $items,
                    'subtotal' => collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']),
                    'currency' => $quote['currency'], 'payment_method' => $payment,
                ]);
            }

            return $member->membershipTerms()->create([
                'recorded_by' => auth()->id(), 'pos_item_id' => $plan->id,
                'plan_name' => $plan->name, 'price' => $plan->price, 'currency' => $quote['currency'],
                'starts_on' => $start, 'ends_on' => $end, 'sale_id' => $sale?->id,
            ]);
        }, 3);
    }
}

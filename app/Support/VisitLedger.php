<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VisitLedger
{
    public const METHODS = ['Cash', 'Card', 'GCash', 'Bank transfer', 'Other'];

    /** The caller supplies the server-locked check-in or settlement selection. */
    public static function confirm(array $selection, string $status, ?string $amount, string $method, string $walkIn): Attendance
    {
        return DB::transaction(function () use ($selection, $status, $amount, $method, $walkIn) {
            $settling = $selection['mode'] === 'settle';
            $customer = null;
            if ($settling) {
                $visit = VisitPayments::pending()->lockForUpdate()->find($selection['id']);
                if (! $visit) {
                    throw ValidationException::withMessages(['visit' => 'This visit is no longer pending. Close this window and check the records.']);
                }
                if ($visit->amount !== ($selection['originalAmount'] ?? null) || $visit->currency !== $selection['currency']
                    || $visit->date->toDateString() !== $selection['day'] || $visit->user_id !== $selection['customer']
                    || $visit->walk_in_name !== $selection['walkIn']) {
                    throw ValidationException::withMessages(['visit' => 'The visit changed. Close this window and review the payment again.']);
                }
            } else {
                if ($selection['mode'] !== 'walk-in') {
                    $customer = User::where('role', 'user')->lockForUpdate()->find($selection['id']);
                    if (! $customer || ($selection['mode'] === 'scan' && ! $customer->canUseCard())) {
                        throw ValidationException::withMessages(['visit' => 'This profile or card is no longer active.']);
                    }
                }

                $arrival = Attendance::nowAtGym();
                $day = $arrival->toDateString();
                if ($selection['day'] !== $day) {
                    throw ValidationException::withMessages(['visit' => 'The gym date changed. Close this window and start a new check-in.']);
                }

                if ($customer && Memberships::summary($customer, $day) !== ($selection['membership'] ?? null)) {
                    throw ValidationException::withMessages(['visit' => 'Membership changed. Close this window and check the payment status again.']);
                }

                // Locking the customer serializes two desks checking in the same person.
                // A walk-in has no account, so reuse the same token on a repeated submit.
                $key = $customer ? ['user_id' => $customer->id, 'date' => $day] : ['visit_token' => $selection['token']];
                $visit = Attendance::firstOrNew($key);
                if ($visit->exists && $visit->attended) {
                    throw ValidationException::withMessages(['visit' => 'Already checked in. No new sale was recorded.']);
                }

                $visit->fill([
                    'user_id' => $customer?->id, 'date' => $day, 'attended' => 1,
                    'check_in_time' => $arrival->toTimeString(),
                    'visitor_type' => $customer ? $customer->membership_status : 'walk_in',
                    'visit_token' => $selection['token'],
                    'walk_in_name' => $customer ? null : trim($walkIn),
                    'currency' => SystemSetting::getValue('currency', 'PHP'),
                ]);
            }

            $visit->payment_status = $status;
            $visit->amount = $status === 'covered' ? null : $amount;
            if ($status === 'paid') {
                $visit->sale_id = VisitPayments::record([$visit], $method)->id;
            }
            $visit->save();

            return $visit;
        }, 3);
    }
}

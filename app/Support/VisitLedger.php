<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Sale;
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
                $visit = Attendance::presentMembers()->lockForUpdate()->find($selection['id']);
                if (! $visit || $visit->payment_status !== 'pending') {
                    throw ValidationException::withMessages(['visit' => 'This visit is no longer pending. Close this window and check the records.']);
                }
            } else {
                if ($selection['mode'] !== 'walk-in') {
                    $customer = User::where('role', 'user')->lockForUpdate()->find($selection['id']);
                    if (! $customer || ($selection['mode'] === 'scan' && ! $customer->canUseCard())) {
                        throw ValidationException::withMessages(['visit' => 'This profile or card is no longer active.']);
                    }
                }

                $day = Attendance::todayAtGym()->toDateString();
                if ($selection['day'] !== $day) {
                    throw ValidationException::withMessages(['visit' => 'The gym date changed. Close this window and start a new check-in.']);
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
                    'visit_token' => $selection['token'],
                    'walk_in_name' => $customer ? null : trim($walkIn),
                    'currency' => SystemSetting::getValue('currency', 'PHP'),
                ]);
            }

            $visit->payment_status = $status;
            $visit->amount = $status === 'covered' ? null : $amount;
            if ($status === 'paid') {
                $description = 'Gym visit · '.$visit->date->format('Y-m-d');
                $sale = Sale::create([
                    'user_id' => auth()->id(), 'customer_id' => $visit->user_id,
                    'walk_in_name' => $visit->walk_in_name, 'description' => $description,
                    'items' => [['name' => $description, 'quantity' => 1, 'price' => $amount]],
                    'subtotal' => $amount, 'currency' => $visit->currency, 'payment_method' => $method,
                ]);
                $visit->sale_id = $sale->id;
            }
            $visit->save();

            return $visit;
        }, 3);
    }
}

<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\PosItem;
use App\Models\MembershipTerm;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class RecycleBin
{
    public const RETENTION_DAYS = 30;

    public static function graceUntil(): ?Carbon
    {
        $until = SystemSetting::getValue('trash_grace_until');

        return $until ? Carbon::parse($until) : null;
    }

    public static function deadline(Carbon $deleted, ?Carbon $grace): Carbon
    {
        $deadline = $deleted->copy()->addDays(self::RETENTION_DAYS);

        return $grace && $grace->greaterThan($deadline) ? $grace : $deadline;
    }

    public static function query(string $type)
    {
        return match ($type) {
            'user' => User::onlyTrashed()->where('role', 'user'),
            'item' => PosItem::onlyTrashed(),
        };
    }

    public static function purgeExpired(): int
    {
        if (self::graceUntil()?->isFuture()) {
            return 0;
        }

        $removed = 0;
        $cutoff = now()->subDays(self::RETENTION_DAYS);
        foreach (['user', 'item'] as $type) {
            self::query($type)->where('deleted_at', '<=', $cutoff)->chunkById(100,
                function ($rows) use ($type, &$removed, $cutoff) {
                    foreach ($rows as $row) {
                        $removed += (int) self::remove($type, $row->id, $row->getRawOriginal('deleted_at'), $cutoff);
                    }
                });
        }

        return $removed;
    }

    // Recheck under lock so a restore or a new deletion invalidates a stale confirmation.
    public static function remove(string $type, int $id, string $deletedAt, ?Carbon $cutoff = null): bool
    {
        return DB::transaction(function () use ($type, $id, $deletedAt, $cutoff) {
            $row = self::query($type)->where('deleted_at', $deletedAt)
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<=', $cutoff))
                ->lockForUpdate()->find($id);
            if (! $row) {
                return false;
            }

            if ($row instanceof User) {
                // The imported schema cascades user deletion into attendance and payments.
                Attendance::where('user_id', $id)->update(['user_id' => null, 'walk_in_name' => 'Deleted customer']);
                MembershipTerm::where('user_id', $id)->update(['user_id' => null]);
                Sale::where('customer_id', $id)->update(['customer_id' => null, 'walk_in_name' => 'Deleted customer']);
                if (Schema::hasColumn('payments', 'user_id')) {
                    DB::table('payments')->where('user_id', $id)->update(['user_id' => null]);
                }
                $photo = (string) $row->profile_picture;
                if (preg_match('~^profile_pictures/[a-zA-Z0-9_-]+\.(?:png|jpe?g|webp|gif|bmp)$~iD', $photo)) {
                    DB::afterCommit(function () use ($photo) {
                        if (! User::withTrashed()->where('profile_picture', $photo)->exists()
                            && SystemSetting::getValue('system_logo') !== $photo) {
                            Storage::disk('public')->delete($photo);
                        }
                    });
                }
            } elseif (! SystemSetting::getValue('pos_catalog_initialized')) {
                SystemSetting::setValue('pos_catalog_initialized', '1');
            }

            return (bool) $row->forceDelete();
        }, 3);
    }
}

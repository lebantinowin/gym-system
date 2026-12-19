<?php

namespace App\Support;

use App\Models\Attendance;
use Illuminate\Support\Carbon;

final class GymActivity
{
    public const SCALE = [5, 10, 15, 20, 25, 30];

    public static function calendar(Carbon $today): array
    {
        $start = $today->copy()->startOfYear();
        $end = $today->copy()->endOfYear()->endOfWeek(Carbon::SUNDAY);
        $counts = Attendance::presentMembers()
            ->whereBetween('date', [$start->toDateString(), $today->toDateString()])
            ->selectRaw('date, COUNT(*) as check_ins')
            ->groupBy('date')
            ->toBase()->pluck('check_ins', 'date');

        $days = collect();
        $months = [];
        for ($day = $start->copy()->startOfWeek(Carbon::MONDAY); $day->lte($end); $day->addDay()) {
            $inYear = $day->year === $today->year;
            if ($inYear && $day->day === 1) {
                $months[intdiv($days->count(), 7)] = $day->format('M');
            }

            $date = $day->toDateString();
            $days->push([
                'date' => $date,
                'label' => $day->format('M d, Y'),
                'count' => (int) ($counts[$date] ?? 0),
                'inYear' => $inYear,
            ]);
        }

        return [
            'gymActivity' => $days,
            'activityYear' => $today->year,
            'activityToday' => $today->toDateString(),
            'monthLabels' => $months,
        ];
    }

    public static function opacity(int $checkIns): float
    {
        if ($checkIns <= 0) {
            return 0;
        }

        // Keep the same intensity for the same turnout across all days and years.
        $low = self::SCALE[0];
        $high = self::SCALE[array_key_last(self::SCALE)];
        $value = min($high, max($low, $checkIns));

        return round(0.20 + 0.80 * ($value - $low) / ($high - $low), 3);
    }
}

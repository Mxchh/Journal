<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use Carbon\Carbon;

class StatisticController extends Controller
{
    public function entries()
    {
        $timezone = 'Asia/Kuala_Lumpur';
        $monthStart = Carbon::now($timezone)->startOfMonth()->setTimezone('UTC');
        $nextMonthStart = $monthStart->copy()->addMonth();

        $totalJournals = Journal::where('user_id', auth()->id())
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $nextMonthStart)
            ->count();

        return response()->json([
            "current_month_journals" => $totalJournals
        ], 200);
    }

    public function wordsWritten()
    {
        $totalWords = Journal::where('user_id', auth()->id())
            ->get()
            ->sum(function ($journal) {
                return str_word_count($journal->description);
            });

        return response()->json([
            "total_words_written" => $totalWords
        ], 200);
    }

    public function commonMoods()
    {
        $mostUsedMood = Journal::where('user_id', auth()->id())
            ->selectRaw('mood, COUNT(*) as total')
            ->groupBy('mood')
            ->orderByDesc('total')
            ->first();

        return response()->json([
            'mood' => $mostUsedMood?->mood ?? 'No entries yet',
            'count' => $mostUsedMood?->total ?? 0,
        ]);
    }

    public function writingRhythm()
    {
        $timezone = 'Asia/Kuala_Lumpur';
        $monthStart = Carbon::now($timezone)->startOfMonth()->setTimezone('UTC');
        $nextMonthStart = $monthStart->copy()->addMonth();
        $entries = Journal::where('user_id', auth()->id())
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $nextMonthStart)
            ->get(['created_at']);

        $data = $entries
            ->groupBy(fn ($journal) => Carbon::parse($journal->created_at, 'UTC')->setTimezone($timezone)->day)
            ->map(fn ($journals, $day) => [
                'day' => (int) $day,
                'total' => $journals->count(),
            ])
            ->values();

        return response()->json($data);
    }

    public function activeDays()
    {
        $days = Journal::where('user_id', auth()->id())
            ->get(['created_at'])
            ->map(fn ($journal) => Carbon::parse($journal->created_at, 'UTC')->setTimezone('Asia/Kuala_Lumpur')->toDateString())
            ->unique()
            ->values();

        return response()->json($days);
    }
}

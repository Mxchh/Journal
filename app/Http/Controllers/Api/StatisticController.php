<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use Carbon\Carbon;

class StatisticController extends Controller
{
    public function entries()
    {
        $totalJournals = Journal::where('user_id', auth()->id())
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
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
        $entries = Journal::where('user_id', auth()->id())
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->get(['date']);

        $data = $entries
            ->groupBy(fn ($journal) => Carbon::parse($journal->date)->day)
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
            ->get(['date'])
            ->map(fn ($journal) => Carbon::parse($journal->date)->toDateString())
            ->unique()
            ->values();

        return response()->json($days);
    }
}

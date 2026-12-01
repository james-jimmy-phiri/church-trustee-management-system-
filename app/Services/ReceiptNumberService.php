<?php

namespace App\Services;

use App\Models\ReceiptSequence;
use Illuminate\Support\Facades\DB;

class ReceiptNumberService
{
    public function next(string $prefix, ?int $year = null): string
    {
        $year ??= now()->year;

        return DB::transaction(function () use ($prefix, $year) {
            $sequence = ReceiptSequence::query()
                ->where('year', $year)
                ->where('prefix', $prefix)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = ReceiptSequence::query()->create([
                    'year' => $year,
                    'prefix' => $prefix,
                    'last_number' => 0,
                ]);
            }

            $sequence->increment('last_number');
            $sequence->refresh();

            return sprintf('%s-%d-%05d', $prefix, $year, $sequence->last_number);
        });
    }
}

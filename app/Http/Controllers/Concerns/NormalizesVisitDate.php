<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait NormalizesVisitDate
{
    /** Filter Dari-Sampai: bila sama = satu hari (peta rute). Link lama ?date= tetap jalan. */
    protected function normalizeVisitDate(Request $request): void
    {
        if ($request->filled('date')) {
            $request->merge(['from' => $request->date, 'to' => $request->date]);
        }

        if ($request->filled('from') && $request->from === $request->to) {
            $request->merge(['date' => $request->from]);
        } else {
            $request->query->remove('date');
        }
    }
}

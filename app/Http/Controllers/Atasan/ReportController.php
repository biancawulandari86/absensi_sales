<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Models\User;

/** Laporan tim: sama dengan admin, tapi hanya bawahan langsung (supervisor_id = atasan login). */
class ReportController extends AdminReportController
{
    protected string $routeBase = 'atasan.reports';

    protected function scopeIds(): ?array
    {
        return User::where('supervisor_id', auth()->id())->pluck('id')->all();
    }
}

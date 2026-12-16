<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\OpdScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Log aktivitas hanya dapat dibaca; tidak ada aksi ubah atau hapus. */
class ActivityLogController extends Controller
{
    public function index(Request $request, OpdScope $scope)
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(array_keys(ActivityLog::CATEGORIES))],
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'q' => 'nullable|string|max:100',
        ]);
        $unit = $scope->unitId($request);
        $logs = ActivityLog::with('workUnit')
            ->when($unit, fn ($q, $id) => $q->where('work_unit_id', $id))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('created_at', '>=', Carbon::parse($date, 'Asia/Jakarta')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('created_at', '<=', Carbon::parse($date, 'Asia/Jakarta')->endOfDay()->utc()))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('user_name', 'like', '%'.$term.'%')->orWhere('description', 'like', '%'.$term.'%')))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.activity', ['logs' => $logs, 'categories' => ActivityLog::CATEGORIES, 'units' => $scope->units()]);
    }
}

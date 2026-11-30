<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DayObservationController extends Controller
{
    private function admin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }
    public function index(Request $request)
    {
        $this->admin($request);
        $filters = $request->validate(['reason' => 'nullable|in:Vacaciones,Festivo,Permiso,Baja médica,Ausencia,Otro', 'user_id' => 'nullable|integer|exists:users,id']);
        return DB::table('day_observations')->leftJoin('users', 'users.id', '=', 'day_observations.user_id')
            ->when(!empty($filters['reason']), fn($q) => $q->where('day_observations.reason', $filters['reason']))
            ->when(!empty($filters['user_id']), fn($q) => $q->where('day_observations.user_id', $filters['user_id']))
            ->orderByDesc('date')->orderByDesc('day_observations.id')->limit(500)->get(['day_observations.*', 'users.name as employee_name']);
    }
    public function store(Request $request)
    {
        $this->admin($request);
        $data = $request->validate(['date' => 'required|date_format:Y-m-d', 'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:date', 'user_id' => 'nullable|integer|exists:users,id', 'reason' => 'required|in:Vacaciones,Festivo,Permiso,Baja médica,Ausencia,Otro', 'description' => 'nullable|string|max:255']);
        if (!empty($data['end_date']) && !in_array($data['reason'], ['Vacaciones', 'Baja médica'], true)) throw ValidationException::withMessages(['end_date' => 'Este motivo solo admite una fecha.']);
        $start = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $data['end_date'] ?? $data['date'])->startOfDay();
        if ($start->diffInDays($end) > 1825) throw ValidationException::withMessages(['end_date' => 'El rango no puede superar cinco años.']);
        $now = now();
        $rows = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) $rows[] = ['date' => $day->toDateString(), 'user_id' => $data['user_id'] ?? null, 'reason' => $data['reason'], 'description' => trim($data['description'] ?? ''), 'created_at' => $now, 'updated_at' => $now];
        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 500) as $chunk) DB::table('day_observations')->insert($chunk);
        });
        return response()->json(['ok' => true]);
    }
    public function destroy(Request $request, int $id)
    {
        $this->admin($request);
        abort_unless(DB::table('day_observations')->where('id', $id)->delete(), 404);
        return response()->json(['ok' => true]);
    }
}

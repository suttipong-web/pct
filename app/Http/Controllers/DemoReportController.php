<?php

namespace App\Http\Controllers;

use App\Support\DemoReports;
use App\Support\DemoExercises;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class DemoReportController extends Controller
{
    public function index(Request $request, DemoReports $reports)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'exercise' => ['nullable', Rule::in(array_keys(DemoExercises::ALL))],
        ]);
        $query = trim($validated['q'] ?? '');
        $exercise = $validated['exercise'] ?? DemoExercises::FIRST;
        $all = $reports->patients($exercise);
        $filtered = $all->filter(fn (array $patient) => $query === '' ||
            mb_stripos($patient['name'], $query) !== false ||
            mb_stripos($patient['id'], $query) !== false)->values();
        $page = max(1, LengthAwarePaginator::resolveCurrentPage());
        $patients = new LengthAwarePaginator($filtered->forPage($page, 10), $filtered->count(), 10, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('reports.index', [
            'patients' => $patients,
            'query' => $query,
            'total' => $all->count(),
            'met' => $all->where('today.status', 'met')->count(),
            'below' => $all->where('today.status', 'below')->count(),
            'unknown' => $all->where('today.status', 'unknown')->count(),
            'exercise' => $exercise,
            'exercises' => DemoExercises::ALL,
            'today' => now('Asia/Bangkok'),
        ]);
    }

    public function show(string $patient, Request $request, DemoReports $reports)
    {
        $validated = $request->validate(['exercise' => ['nullable', Rule::in(array_keys(DemoExercises::ALL))]]);
        $exercise = $validated['exercise'] ?? DemoExercises::FIRST;
        $patient = $reports->patients($exercise)->firstWhere('id', $patient);
        abort_if($patient === null, 404);

        return view('reports.show', [
            'patient' => $patient,
            'goal' => $patient['today']['goal'],
            'exercise' => $exercise,
            'exercises' => DemoExercises::ALL,
        ]);
    }
}

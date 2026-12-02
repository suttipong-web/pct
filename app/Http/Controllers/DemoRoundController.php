<?php

namespace App\Http\Controllers;

use App\Support\DemoReports;
use App\Support\DemoRoundStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemoRoundController extends Controller
{
    public function store(Request $request, DemoReports $reports, DemoRoundStore $rounds)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'string', Rule::in($reports->patients()->where('active', true)->pluck('id')->all())],
            'request_id' => ['required', 'string', 'regex:/\A[a-f0-9]{32}\z/'],
            'steps' => ['required', 'array', 'list', 'size:5'],
            'steps.*' => ['required', Rule::in(['camera', 'manual'])],
            'score' => ['required', 'integer', 'between:85,99'],
        ]);

        $rounds->record($validated['request_id'], $validated['patient_id'], $validated['steps'], $validated['score']);

        return response()->json(['saved' => true]);
    }
}

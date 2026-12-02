<?php

namespace App\Http\Controllers;

use App\Support\DemoRoundStore;
use App\Support\DemoWalkingReports;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WalkingDashboardController extends Controller
{
    public function index(DemoWalkingReports $reports)
    {
        return view('walking.index', $reports->dashboard());
    }

    public function simulate(Request $request, DemoRoundStore $store)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'string', Rule::in(collect($store->patients())
                ->where('active', true)
                ->pluck('id')
                ->all())],
            'duration_seconds' => ['required', 'integer', 'between:5,3600'],
        ]);
        $patient = collect($store->patients())->firstWhere('id', $validated['patient_id']);
        abort_if($patient === null || ! $patient['active'], 404);

        $end = CarbonImmutable::now('Asia/Bangkok');
        $store->recordWalkingCheckpointByCode(
            $patient['rfid_code'],
            1,
            'demo',
            $end->subSeconds($validated['duration_seconds'])
        );
        $store->recordWalkingCheckpointByCode($patient['rfid_code'], 2, 'demo', $end);

        return redirect()->route('walking.index')->with('success', "บันทึกการเดินจำลองของ {$patient['name']} แล้ว");
    }
}

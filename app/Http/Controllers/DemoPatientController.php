<?php

namespace App\Http\Controllers;

use App\Support\DemoExercises;
use App\Support\DemoReports;
use App\Support\DemoRoundStore;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DemoPatientController extends Controller
{
    public function index(DemoRoundStore $store)
    {
        return view('patients.index', ['patients' => $store->patients()]);
    }

    public function create()
    {
        return view('patients.form', [
            'patient' => null,
            'exercises' => DemoExercises::ALL,
            'goals' => array_fill_keys(array_keys(DemoExercises::ALL), DemoReports::DAILY_GOAL),
        ]);
    }

    public function edit(string $id, DemoRoundStore $store)
    {
        $patient = collect($store->patients())->firstWhere('id', $id);
        abort_if($patient === null, 404);
        $history = collect($store->goals())->where('patient_id', $id);
        $today = now('Asia/Bangkok')->toDateString();
        $goals = [];
        foreach (DemoExercises::ALL as $key => $name) {
            $goals[$key] = (int) ($history->where('exercise', $key)->filter(fn ($row) => $row['effective_date'] <= $today)->last()['goal'] ?? DemoReports::DAILY_GOAL);
        }

        return view('patients.form', compact('patient', 'goals') + ['exercises' => DemoExercises::ALL]);
    }

    public function store(Request $request, DemoRoundStore $store)
    {
        $data = $this->validated($request, $store);
        $id = $store->savePatient(null, $data['name'], true, $data['goals'], $data['room'], $data['rfid_code']);

        return redirect()->route('patients.edit', $id)->with('success', 'เพิ่มผู้ป่วยตัวอย่างและบันทึกเป้าหมายแล้ว');
    }

    public function update(string $id, Request $request, DemoRoundStore $store)
    {
        abort_unless(collect($store->patients())->contains('id', $id), 404);
        $data = $this->validated($request, $store, $id, true);
        $store->savePatient($id, $data['name'], (bool) $data['active'], $data['goals'], $data['room'], $data['rfid_code']);

        return redirect()->route('patients.edit', $id)->with('success', 'บันทึกข้อมูลและเป้าหมายแล้ว โดยมีผลตั้งแต่วันนี้');
    }

    private function validated(Request $request, DemoRoundStore $store, ?string $patientId = null, bool $editing = false): array
    {
        $request->merge([
            'room' => trim((string) $request->input('room')),
            'rfid_code' => strtoupper(trim((string) $request->input('rfid_code'))),
        ]);
        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'room' => ['required', 'string', 'max:30'],
            'rfid_code' => ['required', 'string', 'min:3', 'max:64', 'regex:/\A[A-Z0-9-]+\z/'],
            'goals' => ['required', 'array:'.implode(',', array_keys(DemoExercises::ALL))],
        ];
        foreach (DemoExercises::ALL as $key => $name) {
            $rules["goals.$key"] = ['required', 'integer', 'min:1', 'max:1000'];
        }
        if ($editing) {
            $rules['active'] = ['required', 'in:0,1'];
        }

        $data = $request->validate($rules);
        if ($store->rfidCodeInUse($data['rfid_code'], $patientId)) {
            throw ValidationException::withMessages(['rfid_code' => 'รหัสตรวจจับนี้ถูกใช้กับผู้ป่วยรายอื่นแล้ว']);
        }

        return $data;
    }
}

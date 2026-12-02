<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::query()->orderBy('name')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        unset($data['password_confirmation']);
        User::create($data + ['is_active' => true]);

        return redirect()->route('admin.users.index')->with('success', 'สร้างบัญชีเรียบร้อยแล้ว');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        $isActive = (bool) $data['is_active'];
        $isAdmin = $data['role'] === 'admin';

        if ($request->user()->is($user) && (! $isActive || ! $isAdmin)) {
            throw ValidationException::withMessages([
                'role' => 'ไม่สามารถปิดใช้งานหรือลดสิทธิ์บัญชีผู้ดูแลที่กำลังเข้าสู่ระบบได้',
            ]);
        }

        DB::transaction(function () use ($data, $user, $isActive, $isAdmin) {
            if ($user->is_active && $user->isAdmin() && (! $isActive || ! $isAdmin)) {
                $hasAnotherActiveAdmin = User::query()
                    ->where('role', 'admin')
                    ->where('is_active', true)
                    ->where('id', '!=', $user->id)
                    ->lockForUpdate()
                    ->exists();

                if (! $hasAnotherActiveAdmin) {
                    throw ValidationException::withMessages([
                        'role' => 'ต้องมีบัญชีผู้ดูแลที่เปิดใช้งานอย่างน้อยหนึ่งบัญชี',
                    ]);
                }
            }

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'is_active' => $isActive,
            ]);
            if (! empty($data['password'])) {
                $user->setAttribute('password', $data['password']);
            }
            $user->save();
        });

        return redirect()->route('admin.users.index')->with('success', 'บันทึกบัญชีเรียบร้อยแล้ว');
    }
}

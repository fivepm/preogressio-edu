<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OperatorManagementController extends Controller
{
    public function index(): View
    {
        $operators = Operator::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.operators.index', [
            'operators' => $operators,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'username' => strtolower(trim((string) $request->input('username'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', Rule::unique('operators', 'username')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Nama operator wajib diisi.',
            'username.required' => 'Username operator wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username operator sudah digunakan.',
            'password.required' => 'Password operator wajib diisi.',
            'password.confirmed' => 'Konfirmasi password operator tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        Operator::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.operators.index')
            ->with('status', "Akun operator {$validated['username']} berhasil dibuat.");
    }

    public function toggleActive(Operator $operator): RedirectResponse
    {
        $operator->forceFill([
            'is_active' => ! $operator->is_active,
        ])->save();

        $label = $operator->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.operators.index')
            ->with('status', "Akun operator {$operator->username} berhasil {$label}.");
    }

    public function resetPassword(Request $request, Operator $operator): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $operator->forceFill([
            'password' => $validated['new_password'],
        ])->save();

        return redirect()
            ->route('admin.operators.index')
            ->with('status', "Password operator {$operator->username} berhasil diatur ulang.");
    }
}

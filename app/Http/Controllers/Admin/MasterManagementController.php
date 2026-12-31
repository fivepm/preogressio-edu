<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Master;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class MasterManagementController extends Controller
{
    public function index(): View
    {
        $masters = Master::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.masters.index', [
            'masters' => $masters,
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
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', Rule::unique('masters', 'username')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Nama akun master wajib diisi.',
            'username.required' => 'Username akun master wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username akun master sudah digunakan.',
            'password.required' => 'Password akun master wajib diisi.',
            'password.confirmed' => 'Konfirmasi password akun master tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $master = Master::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'master.created',
            targetType: 'master',
            targetId: $master->id,
            metadata: [
                'name' => $master->name,
                'username' => $master->username,
            ],
        );

        return redirect()
            ->route('admin.masters.index')
            ->with('status', "Akun master {$validated['username']} berhasil dibuat.");
    }

    public function toggleActive(Master $master): RedirectResponse
    {
        $master->forceFill([
            'is_active' => ! $master->is_active,
        ])->save();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: $master->is_active ? 'master.activated' : 'master.deactivated',
            targetType: 'master',
            targetId: $master->id,
            metadata: [
                'username' => $master->username,
                'is_active' => $master->is_active,
            ],
        );

        $label = $master->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.masters.index')
            ->with('status', "Akun master {$master->username} berhasil {$label}.");
    }

    public function resetPassword(Request $request, Master $master): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $master->forceFill([
            'password' => $validated['new_password'],
        ])->save();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'master.password_reset',
            targetType: 'master',
            targetId: $master->id,
            metadata: [
                'username' => $master->username,
            ],
        );

        return redirect()
            ->route('admin.masters.index')
            ->with('status', "Password akun master {$master->username} berhasil diatur ulang.");
    }
}

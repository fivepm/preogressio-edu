<?php

namespace App\Http\Controllers;

use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $activePackagesCount = $user->entitlements()
            ->active()
            ->distinct('package_id')
            ->count('package_id');

        return view('profile.show', [
            'user' => $user,
            'activePackagesCount' => $activePackagesCount,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'phone' => PhoneNormalizer::normalize($request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'regex:/^62[0-9]{8,15}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_date' => ['required', 'date', 'before:today'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp tidak valid. Gunakan format 08 atau 62.',
            'phone.unique' => 'Nomor WhatsApp sudah terdaftar oleh akun lain.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin tidak valid.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

        $user->forceFill([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'gender' => $validated['gender'],
            'birth_date' => $validated['birth_date'],
        ])->save();

        return redirect()
            ->route('profile.show')
            ->with('status', 'Data profil berhasil diperbarui.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.required' => 'Pilih file foto profil terlebih dahulu.',
            'photo.image' => 'File foto profil harus berupa gambar.',
            'photo.mimes' => 'Format foto profil harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $oldPath = $user->profile_photo;
        $newPath = $this->storePhoto($request->file('photo'));

        $user->forceFill([
            'profile_photo' => $newPath,
        ])->save();

        $this->deletePhoto($oldPath);

        return redirect()
            ->route('profile.show')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->profile_photo;

        if ($oldPath) {
            $user->forceFill([
                'profile_photo' => null,
            ])->save();

            $this->deletePhoto($oldPath);
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Foto profil berhasil dihapus.');
    }

    public function showPhoto(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $path = $user?->profile_photo;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hasPassword = $user->hasPassword();

        $rules = [
            'new_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
        if ($hasPassword) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validate($rules, [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
        ]);

        if ($hasPassword && ! Hash::check($validated['current_password'], (string) $user->password)) {
            return redirect()
                ->route('profile.show')
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->forceFill([
            'password' => $validated['new_password'],
        ])->save();

        return redirect()
            ->route('profile.show')
            ->with('status', $hasPassword ? 'Password berhasil diperbarui.' : 'Password berhasil dibuat.');
    }

    private function storePhoto(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, ['jpg', 'png', 'webp'], true)) {
            $extension = 'png';
        }

        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $file->storeAs('profile-photos', $filename, ['disk' => 'local']);
    }

    private function deletePhoto(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}

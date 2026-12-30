<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DashboardBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardBannerManagementController extends Controller
{
    public function index(): View
    {
        $banners = DashboardBanner::query()
            ->ordered()
            ->get();

        return view('admin.banners.index', [
            'banners' => $banners,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBanner($request, isCreate: true);
        $imagePath = $this->storeImage($request->file('image'));

        $banner = DashboardBanner::query()->create([
            'title' => $validated['title'],
            'image' => $imagePath,
            'link_url' => $validated['link_url'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $validated['is_active'],
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'dashboard_banner.created',
            targetType: 'dashboard_banner',
            targetId: $banner->id,
            metadata: [
                'title' => $banner->title,
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
            ],
        );

        return redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner \"{$banner->title}\" berhasil ditambahkan.");
    }

    public function edit(DashboardBanner $banner): View
    {
        return view('admin.banners.edit', [
            'banner' => $banner,
        ]);
    }

    public function update(Request $request, DashboardBanner $banner): RedirectResponse
    {
        $validated = $this->validateBanner($request, isCreate: false);

        $imagePath = $banner->image;
        $oldImageToDelete = null;

        if ($request->hasFile('image')) {
            $oldImageToDelete = $imagePath;
            $imagePath = $this->storeImage($request->file('image'));
        }

        $banner->update([
            'title' => $validated['title'],
            'image' => $imagePath,
            'link_url' => $validated['link_url'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $validated['is_active'],
        ]);

        if ($oldImageToDelete && Storage::disk('local')->exists($oldImageToDelete)) {
            Storage::disk('local')->delete($oldImageToDelete);
        }

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'dashboard_banner.updated',
            targetType: 'dashboard_banner',
            targetId: $banner->id,
            metadata: [
                'title' => $banner->title,
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
            ],
        );

        return redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner \"{$banner->title}\" berhasil diperbarui.");
    }

    public function toggleActive(DashboardBanner $banner): RedirectResponse
    {
        $banner->update([
            'is_active' => ! $banner->is_active,
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'dashboard_banner.toggled',
            targetType: 'dashboard_banner',
            targetId: $banner->id,
            metadata: [
                'is_active' => $banner->is_active,
            ],
        );

        $label = $banner->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner \"{$banner->title}\" berhasil {$label}.");
    }

    public function destroy(DashboardBanner $banner): RedirectResponse
    {
        $title = $banner->title;
        $id = $banner->id;
        $imagePath = $banner->image;

        $banner->delete();

        if ($imagePath && Storage::disk('local')->exists($imagePath)) {
            Storage::disk('local')->delete($imagePath);
        }

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'dashboard_banner.deleted',
            targetType: 'dashboard_banner',
            targetId: $id,
            metadata: [
                'title' => $title,
            ],
        );

        return redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner \"{$title}\" berhasil dihapus.");
    }

    /**
     * @return array{
     *     title: string,
     *     link_url: ?string,
     *     sort_order: int,
     *     is_active: bool
     * }
     */
    private function validateBanner(Request $request, bool $isCreate): array
    {
        $imageRules = $isCreate
            ? ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']
            : ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'];

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'image' => $imageRules,
            'link_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $url = trim((string) $value);
                    if ($url === '') {
                        return;
                    }
                    $isRelative = str_starts_with($url, '/') && ! str_starts_with($url, '//');
                    $isHttp = preg_match('#^https?://#i', $url) === 1;
                    if (! $isRelative && ! $isHttp) {
                        $fail('Tautan banner harus diawali "/" (mis. /paket) atau "https://".');
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul banner wajib diisi.',
            'image.required' => 'Gambar banner wajib diunggah.',
            'image.image' => 'File banner harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar banner harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar banner maksimal 3 MB.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka.',
        ]);

        $linkUrl = trim((string) ($validated['link_url'] ?? ''));

        return [
            'title' => trim($validated['title']),
            'link_url' => $linkUrl !== '' ? $linkUrl : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function storeImage(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, ['jpg', 'png', 'webp'], true)) {
            $extension = 'png';
        }

        return (string) $file->storeAs(
            'dashboard-banners',
            Str::uuid()->toString().'.'.$extension,
            ['disk' => 'local']
        );
    }
}

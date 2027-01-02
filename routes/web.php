<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\BundleManagementController;
use App\Http\Controllers\Admin\DashboardBannerManagementController;
use App\Http\Controllers\Admin\EntitlementManagementController;
use App\Http\Controllers\Admin\MasterManagementController;
use App\Http\Controllers\Admin\OfflineClassManagementController;
use App\Http\Controllers\Admin\OperatorManagementController;
use App\Http\Controllers\Admin\PackageManagementController;
use App\Http\Controllers\Admin\PackagePdfExportController;
use App\Http\Controllers\Admin\PackageQuestionController;
use App\Http\Controllers\Admin\PromoCodeManagementController;
use App\Http\Controllers\Admin\SubMaterialManagementController;
use App\Http\Controllers\Admin\TransactionManagementController;
use App\Http\Controllers\Admin\TryoutAkbarManagementController;
use App\Http\Controllers\Admin\VideoManagementController;
use App\Http\Controllers\Auth\CompleteProfileController;
use App\Http\Controllers\Auth\EmailOtpVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BundleCatalogController;
use App\Http\Controllers\BunnyWebhookController;
use App\Http\Controllers\DashboardBannerMediaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamMediaController;
use App\Http\Controllers\ExamReportController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\OfflineClassController;
use App\Http\Controllers\Master\MasterAuthController;
use App\Http\Controllers\Master\MasterPackageReviewController;
use App\Http\Controllers\Master\MasterParticipantResultController;
use App\Http\Controllers\Operator\OperatorAuthController;
use App\Http\Controllers\Operator\OperatorDashboardController;
use App\Http\Controllers\Operator\QuestionController;
use App\Http\Controllers\Operator\QuestionImportController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackageCatalogController;
use App\Http\Controllers\PackageThumbnailController;
use App\Http\Controllers\PaycraftWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionMediaController;
use App\Http\Controllers\TryoutAkbarController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $landing = config('landing');
    $rawNumber = (string) ($landing['contact']['whatsapp_number'] ?? '');
    $digits = preg_replace('/\D+/', '', $rawNumber);
    $defaultMessage = (string) ($landing['contact']['whatsapp_default_message'] ?? '');

    $waUrl = static function (?string $message = null) use ($digits, $defaultMessage): string {
        $text = rawurlencode($message ?: $defaultMessage);

        if ($digits !== '' && ! str_contains($rawNumber = (string) config('landing.contact.whatsapp_number'), '[ISI')) {
            return "https://wa.me/{$digits}?text={$text}";
        }

        return "https://wa.me/?text={$text}";
    };

    return view('pages.landing', [
        'landing' => $landing,
        'waUrl' => $waUrl,
    ]);
})->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/verifikasi-otp', [EmailOtpVerificationController::class, 'show'])->name('verification.otp.show');
    Route::post('/verifikasi-otp', [EmailOtpVerificationController::class, 'verify'])->name('verification.otp.verify');
    Route::post('/verifikasi-otp/kirim-ulang', [EmailOtpVerificationController::class, 'resend'])->name('verification.otp.resend');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    Route::get('/lupa-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.email');
    Route::get('/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.reset.update');
});

Route::middleware(['auth', 'single.device'])->group(function () {
    Route::get('/lengkapi-profil', [CompleteProfileController::class, 'show'])->name('profile.complete.show');
    Route::post('/lengkapi-profil', [CompleteProfileController::class, 'store'])->name('profile.complete.store');

    Route::middleware('profile.complete')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profil/foto', [ProfileController::class, 'showPhoto'])->name('profile.photo.show');
        Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
        Route::delete('/profil/foto', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
        Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
        Route::get('/paket', [PackageCatalogController::class, 'index'])->name('packages.index');
        Route::get('/paket-belajar', [BundleCatalogController::class, 'index'])->name('bundles.index');
        Route::get('/paket-belajar/{bundle:slug}', [BundleCatalogController::class, 'show'])->name('bundles.show');
        Route::post('/paket-belajar/{bundle:slug}/cek-promo', [BundleCatalogController::class, 'checkPromo'])->name('bundles.promo.check');
        Route::post('/paket-belajar/{bundle:slug}/checkout', [BundleCatalogController::class, 'checkout'])->name('bundles.checkout');
        Route::get('/tryout-akbar', [TryoutAkbarController::class, 'index'])->name('akbar.index');
        Route::get('/tryout-akbar/{akbar:slug}', [TryoutAkbarController::class, 'show'])->name('akbar.show');
        Route::get('/tryout-akbar/{akbar:slug}/leaderboard', [LeaderboardController::class, 'akbar'])->name('leaderboard.akbar');
        Route::post('/tryout-akbar/{akbar:slug}/cek-promo', [TryoutAkbarController::class, 'checkPromo'])->name('akbar.promo.check');
        Route::post('/tryout-akbar/{akbar:slug}/checkout', [TryoutAkbarController::class, 'checkout'])->name('akbar.checkout');
        Route::get('/paket-saya', [PackageCatalogController::class, 'myPackages'])->name('packages.mine');
        Route::get('/paket/{package:slug}', [PackageCatalogController::class, 'show'])->name('packages.show');
        Route::get('/paket/{package:slug}/leaderboard', [LeaderboardController::class, 'package'])->name('leaderboard.package');
        Route::post('/paket/{package:slug}/cek-promo', [PackageCatalogController::class, 'checkPromo'])->name('packages.promo.check');
        Route::post('/paket/{package:slug}/checkout', [PackageCatalogController::class, 'checkout'])->name('packages.checkout');
        Route::post('/paket/{package:slug}/mulai', [ExamController::class, 'start'])->name('exam.start');

        Route::get('/ujian/{attempt}', [ExamController::class, 'show'])->name('exam.show');
        Route::post('/ujian/{attempt}/jawaban', [ExamController::class, 'saveAnswer'])->name('exam.answer');
        Route::post('/ujian/{attempt}/aktivitas', [ExamController::class, 'recordActivity'])->name('exam.activity');
        Route::post('/ujian/{attempt}/selesai', [ExamController::class, 'finish'])->name('exam.finish');
        Route::get('/ujian/{attempt}/hasil', [ExamController::class, 'result'])->name('exam.result');
        Route::get('/ujian/{attempt}/report', [ExamReportController::class, 'show'])->name('exam.report');
        Route::get('/ujian/{attempt}/pembahasan', [ExamController::class, 'review'])->name('exam.review');
        Route::get('/ujian/{attempt}/media/{position}/{slot}', [ExamMediaController::class, 'show'])
            ->whereNumber('position')
            ->where('slot', 'body|explanation|option-[A-E]')
            ->name('exam.media.show');
        Route::get('/transaksi', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/transaksi/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/transaksi/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::post('/transaksi/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/video/{video}', [VideoController::class, 'show'])->name('videos.show');
        Route::post('/video/{video}/progres', [VideoController::class, 'saveProgress'])->name('videos.progress.store');

        Route::get('/kelas-offline', [OfflineClassController::class, 'index'])->name('classes.index');
        Route::get('/kelas-saya', [OfflineClassController::class, 'mine'])->name('classes.mine');
        Route::get('/kelas-offline/{offlineClass:slug}', [OfflineClassController::class, 'show'])->name('classes.show');
        Route::post('/kelas-offline/{offlineClass:slug}/cek-promo', [OfflineClassController::class, 'checkPromo'])->name('classes.promo.check');
        Route::post('/kelas-offline/{offlineClass:slug}/checkout', [OfflineClassController::class, 'checkout'])->name('classes.checkout');
    });
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('webhooks/paycraft')->name('webhooks.paycraft.')->group(function () {
    Route::post('/va', [PaycraftWebhookController::class, 'handleVa'])->name('va');
    Route::post('/qris', [PaycraftWebhookController::class, 'handleQris'])->name('qris');
});

Route::post('/webhooks/bunny/stream', [BunnyWebhookController::class, 'handleStream'])
    ->name('webhooks.bunny.stream');

$adminPath = (string) config('progressio.admin.path', 'admin');
Route::prefix($adminPath)->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'store'])->name('login.store');

    Route::middleware('admin')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.operators.index'))->name('home');
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
        Route::get('/operators', [OperatorManagementController::class, 'index'])->name('operators.index');
        Route::post('/operators', [OperatorManagementController::class, 'store'])->name('operators.store');
        Route::patch('/operators/{operator}/toggle-active', [OperatorManagementController::class, 'toggleActive'])->name('operators.toggle');
        Route::patch('/operators/{operator}/reset-password', [OperatorManagementController::class, 'resetPassword'])->name('operators.reset-password');

        Route::get('/masters', [MasterManagementController::class, 'index'])->name('masters.index');
        Route::post('/masters', [MasterManagementController::class, 'store'])->name('masters.store');
        Route::patch('/masters/{master}/toggle-active', [MasterManagementController::class, 'toggleActive'])->name('masters.toggle');
        Route::patch('/masters/{master}/reset-password', [MasterManagementController::class, 'resetPassword'])->name('masters.reset-password');

        Route::get('/packages', [PackageManagementController::class, 'index'])->name('packages.index');
        Route::get('/packages/create', [PackageManagementController::class, 'create'])->name('packages.create');
        Route::post('/packages', [PackageManagementController::class, 'store'])->name('packages.store');
        Route::get('/packages/{package}/edit', [PackageManagementController::class, 'edit'])->name('packages.edit');
        Route::put('/packages/{package}', [PackageManagementController::class, 'update'])->name('packages.update');
        Route::patch('/packages/{package}/toggle-sale', [PackageManagementController::class, 'toggleSale'])->name('packages.toggle-sale');
        Route::delete('/packages/{package}', [PackageManagementController::class, 'destroy'])->name('packages.destroy');

        Route::get('/bundles', [BundleManagementController::class, 'index'])->name('bundles.index');
        Route::get('/bundles/create', [BundleManagementController::class, 'create'])->name('bundles.create');
        Route::post('/bundles', [BundleManagementController::class, 'store'])->name('bundles.store');
        Route::get('/bundles/{bundle}/edit', [BundleManagementController::class, 'edit'])->name('bundles.edit');
        Route::put('/bundles/{bundle}', [BundleManagementController::class, 'update'])->name('bundles.update');
        Route::patch('/bundles/{bundle}/toggle-sale', [BundleManagementController::class, 'toggleSale'])->name('bundles.toggle-sale');
        Route::delete('/bundles/{bundle}', [BundleManagementController::class, 'destroy'])->name('bundles.destroy');

        Route::get('/akbars', [TryoutAkbarManagementController::class, 'index'])->name('akbars.index');
        Route::get('/akbars/create', [TryoutAkbarManagementController::class, 'create'])->name('akbars.create');
        Route::post('/akbars', [TryoutAkbarManagementController::class, 'store'])->name('akbars.store');
        Route::get('/akbars/{akbar}', [TryoutAkbarManagementController::class, 'show'])->name('akbars.show');
        Route::get('/akbars/{akbar}/edit', [TryoutAkbarManagementController::class, 'edit'])->name('akbars.edit');
        Route::put('/akbars/{akbar}', [TryoutAkbarManagementController::class, 'update'])->name('akbars.update');
        Route::delete('/akbars/{akbar}', [TryoutAkbarManagementController::class, 'destroy'])->name('akbars.destroy');

        Route::get('/videos', [VideoManagementController::class, 'index'])->name('videos.index');
        Route::get('/videos/create', [VideoManagementController::class, 'create'])->name('videos.create');
        Route::post('/videos/init-upload', [VideoManagementController::class, 'initUpload'])->name('videos.init-upload');
        Route::post('/videos/{video}/upload-signature', [VideoManagementController::class, 'uploadSignature'])->name('videos.upload-signature');
        Route::post('/videos/{video}/sync-status', [VideoManagementController::class, 'syncStatus'])->name('videos.sync-status');
        Route::get('/videos/{video}/edit', [VideoManagementController::class, 'edit'])->name('videos.edit');
        Route::put('/videos/{video}', [VideoManagementController::class, 'update'])->name('videos.update');
        Route::delete('/videos/{video}', [VideoManagementController::class, 'destroy'])->name('videos.destroy');

        Route::get('/classes', [OfflineClassManagementController::class, 'index'])->name('classes.index');
        Route::get('/classes/create', [OfflineClassManagementController::class, 'create'])->name('classes.create');
        Route::post('/classes', [OfflineClassManagementController::class, 'store'])->name('classes.store');
        Route::get('/classes/{offlineClass}', [OfflineClassManagementController::class, 'show'])->name('classes.show');
        Route::get('/classes/{offlineClass}/edit', [OfflineClassManagementController::class, 'edit'])->name('classes.edit');
        Route::put('/classes/{offlineClass}', [OfflineClassManagementController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{offlineClass}', [OfflineClassManagementController::class, 'destroy'])->name('classes.destroy');
        Route::post('/classes/{offlineClass}/participants', [OfflineClassManagementController::class, 'addParticipant'])->name('classes.participants.store');
        Route::patch('/classes/{offlineClass}/enrollments/{enrollment}/extend', [OfflineClassManagementController::class, 'extendEnrollment'])->name('classes.enrollments.extend');

        Route::get('/packages/{package}/questions', [PackageQuestionController::class, 'edit'])->name('packages.questions.edit');
        Route::post('/packages/{package}/questions', [PackageQuestionController::class, 'attach'])->name('packages.questions.attach');
        Route::post('/packages/{package}/questions/random', [PackageQuestionController::class, 'attachRandom'])->name('packages.questions.random');
        Route::delete('/packages/{package}/questions/{question}', [PackageQuestionController::class, 'detach'])->name('packages.questions.detach');
        Route::put('/packages/{package}/questions/reorder', [PackageQuestionController::class, 'reorder'])->name('packages.questions.reorder');
        Route::post('/packages/{package}/publish', [PackageQuestionController::class, 'publish'])->name('packages.publish');
        Route::post('/packages/{package}/unpublish', [PackageQuestionController::class, 'unpublish'])->name('packages.unpublish');

        Route::get('/export-pdf', [PackagePdfExportController::class, 'index'])->name('package-exports.index');
        Route::get('/export-pdf/{package}', [PackagePdfExportController::class, 'show'])->name('package-exports.show');

        Route::get('/sub-materials', [SubMaterialManagementController::class, 'index'])->name('sub-materials.index');
        Route::post('/sub-materials', [SubMaterialManagementController::class, 'store'])->name('sub-materials.store');
        Route::put('/sub-materials/{subMaterial}', [SubMaterialManagementController::class, 'update'])->name('sub-materials.update');
        Route::delete('/sub-materials/{subMaterial}', [SubMaterialManagementController::class, 'destroy'])->name('sub-materials.destroy');

        Route::get('/promo-codes', [PromoCodeManagementController::class, 'index'])->name('promo-codes.index');
        Route::post('/promo-codes', [PromoCodeManagementController::class, 'store'])->name('promo-codes.store');
        Route::get('/promo-codes/{promoCode}/edit', [PromoCodeManagementController::class, 'edit'])->name('promo-codes.edit');
        Route::put('/promo-codes/{promoCode}', [PromoCodeManagementController::class, 'update'])->name('promo-codes.update');
        Route::patch('/promo-codes/{promoCode}/toggle-active', [PromoCodeManagementController::class, 'toggleActive'])->name('promo-codes.toggle');
        Route::delete('/promo-codes/{promoCode}', [PromoCodeManagementController::class, 'destroy'])->name('promo-codes.destroy');

        Route::get('/banners', [DashboardBannerManagementController::class, 'index'])->name('banners.index');
        Route::post('/banners', [DashboardBannerManagementController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}/edit', [DashboardBannerManagementController::class, 'edit'])->name('banners.edit');
        Route::put('/banners/{banner}', [DashboardBannerManagementController::class, 'update'])->name('banners.update');
        Route::patch('/banners/{banner}/toggle-active', [DashboardBannerManagementController::class, 'toggleActive'])->name('banners.toggle');
        Route::delete('/banners/{banner}', [DashboardBannerManagementController::class, 'destroy'])->name('banners.destroy');

        Route::get('/transactions', [TransactionManagementController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{order}', [TransactionManagementController::class, 'show'])->name('transactions.show');
        Route::post('/transactions/{order}/approve-review', [TransactionManagementController::class, 'approveReview'])->name('transactions.approve-review');

        Route::get('/entitlements', [EntitlementManagementController::class, 'index'])->name('entitlements.index');
        Route::post('/entitlements/grant', [EntitlementManagementController::class, 'grant'])->name('entitlements.grant');
        Route::patch('/entitlements/{entitlement}/revoke', [EntitlementManagementController::class, 'revoke'])->name('entitlements.revoke');
    });
});

Route::get('/media/paket/{package}/thumbnail', [PackageThumbnailController::class, 'show'])
    ->name('packages.thumbnail');

Route::get('/media/banner/{banner}', [DashboardBannerMediaController::class, 'show'])
    ->name('dashboard-banners.image');

Route::get('/media/soal/inline/{filename}', [QuestionMediaController::class, 'showInline'])
    ->where('filename', '[A-Za-z0-9\-]+\.(jpg|png|webp)')
    ->name('question.media.inline');

Route::get('/media/soal/{question}/{slot}', [QuestionMediaController::class, 'show'])
    ->where('slot', 'body|explanation|option-[A-E]')
    ->name('question.media.show');

$operatorPath = (string) config('progressio.operator.path', 'operator');
Route::prefix($operatorPath)->name('operator.')->group(function () {
    Route::get('/login', [OperatorAuthController::class, 'create'])->name('login');
    Route::post('/login', [OperatorAuthController::class, 'store'])->name('login.store');

    Route::middleware('operator.active')->group(function () {
        Route::get('/', [OperatorDashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [OperatorAuthController::class, 'destroy'])->name('logout');

        Route::get('/soal', [QuestionController::class, 'index'])->name('questions.index');
        Route::get('/soal/materi/{subtest}', [QuestionController::class, 'bySubtest'])
            ->whereIn('subtest', ['twk', 'tiu', 'tkp'])
            ->name('questions.subtest');
        Route::get('/soal/tambah', [QuestionController::class, 'create'])->name('questions.create');
        Route::post('/soal/media-inline', [QuestionController::class, 'uploadInlineMedia'])->name('questions.inline-media.store');
        Route::post('/soal', [QuestionController::class, 'store'])->name('questions.store');
        Route::patch('/soal/siap-dipakai-massal', [QuestionController::class, 'bulkMarkReady'])->name('questions.bulk-mark-ready');
        Route::get('/soal/import', [QuestionImportController::class, 'show'])->name('questions.import.show');
        Route::get('/soal/import/template', [QuestionImportController::class, 'downloadTemplate'])->name('questions.import.template');
        Route::post('/soal/import/preview', [QuestionImportController::class, 'preview'])->name('questions.import.preview');
        Route::post('/soal/import/confirm', [QuestionImportController::class, 'confirm'])->name('questions.import.confirm');
        Route::post('/soal/import/cancel', [QuestionImportController::class, 'cancel'])->name('questions.import.cancel');
        Route::get('/soal/{question}/ubah', [QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/soal/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::get('/soal/{question}/pratinjau', [QuestionController::class, 'preview'])->name('questions.preview');
        Route::patch('/soal/{question}/siap-dipakai', [QuestionController::class, 'markReady'])->name('questions.mark-ready');
        Route::patch('/soal/{question}/arsipkan', [QuestionController::class, 'archive'])->name('questions.archive');
        Route::delete('/soal/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    });
});

$masterPath = (string) config('progressio.master.path', 'master');
Route::prefix($masterPath)->name('master.')->group(function () {
    Route::get('/login', [MasterAuthController::class, 'create'])->name('login');
    Route::post('/login', [MasterAuthController::class, 'store'])->name('login.store');

    Route::middleware('master.active')->group(function () {
        Route::get('/', [MasterPackageReviewController::class, 'index'])->name('packages.index');
        Route::get('/paket/{package:slug}/pembahasan', [MasterPackageReviewController::class, 'show'])->name('packages.review');
        Route::get('/hasil-peserta', [MasterParticipantResultController::class, 'index'])->name('results.index');
        Route::get('/hasil-peserta/{attempt}/report', [MasterParticipantResultController::class, 'report'])->name('results.report');
        Route::get('/hasil-peserta/{attempt}/jawaban', [MasterParticipantResultController::class, 'review'])->name('results.review');
        Route::get('/hasil-peserta/{attempt}/media/{position}/{slot}', [MasterParticipantResultController::class, 'media'])
            ->whereNumber('position')
            ->where('slot', 'body|explanation|option-[A-E]')
            ->name('results.media');
        Route::post('/logout', [MasterAuthController::class, 'destroy'])->name('logout');
    });
});

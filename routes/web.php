<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetLifecycleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BastController;
use App\Http\Controllers\BastDeletionController;
use App\Http\Controllers\BastEvidenceController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1,reset-request')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->where('token', '[a-fA-F0-9]{64}')->middleware('throttle:30,1,reset-form')->name('password.reset');
    Route::post('/reset-password/{token}', [PasswordResetController::class, 'reset'])->where('token', '[a-fA-F0-9]{64}')->middleware('throttle:10,1,reset-submit')->name('password.update');
});
// Public, read-only verification. Administrative routes below remain protected.
Route::get('/track/{uuid}', [AssetController::class, 'track'])->middleware('throttle:60,1')->name('track');

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/imports/{kind}', [ImportController::class, 'form'])->whereIn('kind', ['assets', 'users', 'opds'])->name('imports.form');
    Route::get('/imports/{kind}/template', [ImportController::class, 'template'])->whereIn('kind', ['assets', 'users', 'opds'])->name('imports.template');
    Route::post('/imports/{kind}', [ImportController::class, 'store'])->whereIn('kind', ['assets', 'users', 'opds'])->middleware('throttle:10,1')->name('imports.store');
    Route::get('/', [AssetController::class, 'index'])->name('dashboard');
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
    Route::post('/assets', [AssetController::class, 'save'])->name('assets.store');
    Route::get('/assets/export', [AssetController::class, 'export'])->name('assets.export');
    Route::post('/labels', [AssetController::class, 'labels'])->name('assets.labels');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
    Route::put('/assets/{asset}', [AssetController::class, 'save'])->name('assets.update');
    Route::get('/disposals', [AssetLifecycleController::class, 'index'])->name('assets.disposals.index');
    Route::get('/assets/{asset}/lifecycle', [AssetLifecycleController::class, 'show'])->name('assets.lifecycle');
    Route::post('/assets/{asset}/lifecycle/{action}', [AssetLifecycleController::class, 'update'])->middleware('throttle:30,1')->name('assets.lifecycle.update');
    Route::get('/assets/{asset}/lifecycle/evidence/{evidence}', [AssetLifecycleController::class, 'evidence'])->whereNumber('evidence')->name('assets.lifecycle.evidence');
    Route::get('/assets/{asset}/bast', [BastController::class, 'create'])->name('basts.create');
    Route::get('/basts', [BastController::class, 'index'])->name('basts.index');
    Route::get('/pengembalian', [BastController::class, 'index'])->name('basts.returns');
    Route::get('/basts/report/{type}', [BastController::class, 'report'])->whereIn('type', ['handover','return'])->name('basts.report');
    Route::post('/basts', [BastController::class, 'store'])->name('basts.store');
    Route::post('/basts/bulk-delete', [BastDeletionController::class, 'bulk'])->name('basts.bulk-delete');
    Route::post('/basts/reset', [BastDeletionController::class, 'reset'])->name('basts.reset');
    Route::delete('/basts/{bast}', [BastDeletionController::class, 'destroy'])->name('basts.destroy');
    Route::get('/basts/{bast}', [BastController::class, 'show'])->name('basts.show');
    Route::post('/basts/{bast}/approve', [BastController::class, 'approve'])->name('basts.approve');
    Route::post('/basts/{bast}/cancel', [BastController::class, 'cancel'])->name('basts.cancel');
    Route::get('/basts/{bast}/preview', [BastController::class, 'preview'])->name('basts.preview');
    Route::get('/basts/{bast}/pdf', [BastController::class, 'pdf'])->name('basts.pdf');
    Route::post('/basts/{bast}/evidence', [BastEvidenceController::class, 'store'])->middleware('throttle:20,1')->name('basts.evidence.store');
    Route::post('/basts/{bast}/evidence/photo', [BastEvidenceController::class, 'photo'])->middleware('throttle:20,1')->name('basts.evidence.photo');
    Route::get('/basts/{bast}/evidence/{evidence}', [BastEvidenceController::class, 'download'])->whereNumber('evidence')->name('basts.evidence.download');
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::get('/admin/categories', [AssetCategoryController::class, 'index'])->name('admin.categories.index');
    Route::get('/admin/categories/create', [AssetCategoryController::class, 'create'])->name('admin.categories.create');
    Route::post('/admin/categories', [AssetCategoryController::class, 'save'])->name('admin.categories.store');
    Route::get('/admin/categories/{category}/edit', [AssetCategoryController::class, 'edit'])->name('admin.categories.edit');
    Route::put('/admin/categories/{category}', [AssetCategoryController::class, 'save'])->name('admin.categories.update');
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users.index');
    Route::get('/admin/users/create', [AdminController::class, 'createUser'])->name('admin.users.create');
    Route::get('/admin/users/{person}/edit', [AdminController::class, 'editUser'])->name('admin.users.edit');
    Route::post('/admin/users/{person}/password-reset', [PasswordResetController::class, 'adminSend'])->middleware('throttle:10,1,admin-reset')->name('admin.users.password-reset');
    Route::get('/admin/opds', [AdminController::class, 'opds'])->name('admin.opds.index');
    Route::get('/admin/opds/create', [AdminController::class, 'createOpd'])->name('admin.opds.create');
    Route::post('/admin/opds/coordinates/resolve', [AdminController::class, 'resolveOpdCoordinates'])->middleware('throttle:10,1')->name('admin.opds.coordinates.resolve');
    Route::get('/admin/opds/{opd}/edit', [AdminController::class, 'editOpd'])->name('admin.opds.edit');
    Route::post('/admin/users', [AdminController::class, 'user'])->name('admin.user');
    Route::post('/admin/opds', [AdminController::class, 'opd'])->name('admin.opd');
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::put('/profile', [AdminController::class, 'password'])->name('profile.password');
});

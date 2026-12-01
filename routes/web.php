<?php

use App\Http\Controllers\AdminAccessRequestController;
use App\Http\Controllers\AdminRegistrationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StudentEventController;
use App\Http\Controllers\StudentGoogleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class,'home'])->name('home');
Route::get('/akses-internal', [PublicController::class,'needLogin'])->name('public.need-login');

Route::middleware('guest')->group(function () {
    Route::get('/login',[AuthController::class,'showLogin'])->name('login');
    Route::post('/login',[AuthController::class,'authenticate'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/daftar-admin',[AdminRegistrationController::class,'create'])->name('admin-register');
    Route::post('/daftar-admin',[AdminRegistrationController::class,'store'])->middleware('throttle:5,1')->name('admin-register.store');
    Route::get('/auth/google/redirect',[StudentGoogleController::class,'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback',[StudentGoogleController::class,'callback'])->name('google.callback');
});

Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::get('/dokumen/{document}',[DocumentController::class,'show'])->middleware('auth')->name('documents.show');
Route::get('/dokumen/{document}/download',[DocumentController::class,'download'])->middleware('auth')->name('documents.download');

Route::middleware(['auth','role:student'])->prefix('mahasiswa')->name('student.')->group(function () {
    Route::get('/dashboard',[DashboardController::class,'index'])->name('dashboard');
    Route::get('/pengajuan',[StudentEventController::class,'submissions'])->name('submissions.index');
    Route::get('/pengajuan/buat',[StudentEventController::class,'create'])->name('events.create');
    Route::post('/pengajuan',[StudentEventController::class,'store'])->name('events.store');
    Route::get('/pengajuan/{event}',[StudentEventController::class,'show'])->name('events.show');
    Route::get('/pengajuan/{event}/proposal-final',[StudentEventController::class,'finalProposalForm'])->name('events.final.create');
    Route::post('/pengajuan/{event}/proposal-final',[StudentEventController::class,'storeFinalProposal'])->name('events.final.store');
    Route::get('/pengajuan/{event}/lpj',[StudentEventController::class,'lpjForm'])->name('events.lpj.create');
    Route::post('/pengajuan/{event}/lpj',[StudentEventController::class,'storeLpj'])->name('events.lpj.store');
    Route::get('/pengajuan/{event}/revisi',[StudentEventController::class,'revisionForm'])->name('events.revision.create');
    Route::put('/pengajuan/{event}/revisi',[StudentEventController::class,'updateRevision'])->name('events.revision.update');
    Route::get('/history',[StudentEventController::class,'history'])->name('history.index');
    Route::get('/history/{event}',[StudentEventController::class,'historyShow'])->name('history.show');
    Route::get('/profil',[ProfileController::class,'show'])->name('profile.show');
    Route::get('/profil/edit',[ProfileController::class,'edit'])->name('profile.edit');
    Route::put('/profil',[ProfileController::class,'update'])->name('profile.update');
    Route::view('/kontak-admin','student.contact')->name('contact');
});

foreach (['admin','kaprodi'] as $role) {
    Route::middleware(['auth','role:'.$role])->prefix($role)->name($role.'.')->group(function () {
        Route::get('/dashboard',[DashboardController::class,'index'])->name('dashboard');
        Route::get('/proposal',[ReviewController::class,'proposalQueue'])->name('proposals.index');
        Route::get('/proposal/{event}',[ReviewController::class,'showProposal'])->name('proposals.show');
        Route::post('/proposal/{event}/keputusan',[ReviewController::class,'decideProposal'])->name('proposals.decide');
        Route::get('/lpj',[ReviewController::class,'lpjQueue'])->name('lpj.index');
        Route::get('/lpj/{event}',[ReviewController::class,'showLpj'])->name('lpj.show');
        Route::post('/lpj/{event}/keputusan',[ReviewController::class,'decideLpj'])->name('lpj.decide');
        Route::get('/history',[ReviewController::class,'history'])->name('history.index');
        Route::get('/history/{event}',[ReviewController::class,'historyShow'])->name('history.show');
    });
}

Route::middleware(['auth','role:kaprodi'])->prefix('kaprodi')->name('kaprodi.')->group(function () {
    Route::get('/permohonan-admin',[AdminAccessRequestController::class,'index'])->name('admin-requests.index');
    Route::post('/permohonan-admin/{adminAccessRequest}/setujui',[AdminAccessRequestController::class,'approve'])->name('admin-requests.approve');
    Route::post('/permohonan-admin/{adminAccessRequest}/tolak',[AdminAccessRequestController::class,'reject'])->name('admin-requests.reject');
});

Route::middleware('auth')->get('/dashboard',fn()=>redirect()->to(auth()->user()->dashboardRoute()))->name('dashboard');

<?php

use App\Livewire;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// --- Pages publiques ---------------------------------------------------------
Route::get('/', Livewire\Home::class)->name('home');
Route::get('/cours', Livewire\Catalog::class)->name('courses.index');
Route::get('/cours/{course:slug}', Livewire\CourseShow::class)->name('courses.show');

// --- Authentification ------------------------------------------------------
Route::get('/connexion', Livewire\Auth\Login::class)->middleware('guest')->name('login');
Route::get('/inscription', Livewire\Auth\Register::class)->middleware('guest')->name('register');

Route::post('/deconnexion', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// --- Confirmation de l'adresse e-mail ---------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/email/verifier', Livewire\Auth\VerifyEmail::class)->name('verification.notice');

    Route::get('/email/verifier/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->intended(route('dashboard'))
            ->with('status', 'Adresse e-mail confirmée : votre compte est activé !');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
});

// --- Espaces connectés (compte confirmé) ------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/tableau-de-bord', function (Request $request) {
        return redirect()->route($request->user()->role->homeRoute());
    })->name('dashboard');

    Route::get('/profil', Livewire\Profile::class)->name('profile');

    // Espace étudiant (accessible à tous les comptes : un formateur peut aussi suivre des cours)
    Route::get('/mon-espace', Livewire\Student\Dashboard::class)->name('etudiant.dashboard');
    Route::get('/apprendre/{course:slug}/{lesson}', Livewire\Student\LessonPlayer::class)
        ->name('lessons.show');
    Route::get('/apprendre/{course:slug}/qcm/{quiz}', Livewire\Student\QuizTaker::class)->name('quizzes.show');

    // Espace formateur
    Route::middleware('role:formateur,admin')->prefix('formateur')->name('formateur.')->group(function () {
        Route::get('/', Livewire\Instructor\Dashboard::class)->name('dashboard');
        Route::get('/cours', Livewire\Instructor\Courses::class)->name('courses');
        Route::get('/cours/{course}', Livewire\Instructor\CourseEditor::class)->name('courses.edit');
        Route::get('/cours/{course}/sections/{section}/qcm', Livewire\Instructor\QuizEditor::class)->name('quiz.edit');
        Route::get('/etudiants', Livewire\Instructor\Students::class)->name('students');
    });

    // Espace administrateur
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/utilisateurs', Livewire\Admin\Users::class)->name('users');
        Route::get('/cours', Livewire\Admin\Courses::class)->name('courses');
        Route::get('/categories', Livewire\Admin\Categories::class)->name('categories');
    });
});

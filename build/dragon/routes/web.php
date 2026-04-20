<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Public\AccountPublicController;
use App\Http\Controllers\uploads\Profile as ProfileImage;

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [AccountController::class, 'index'])->name('dashboard');
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
}); 

Route::get('/account/{token}', [AccountPublicController::class, 'show'])->name('account.public');
Route::post('/account/{token}/check-password', [AccountPublicController::class, 'checkPassword'])->name('account.check_password');
Route::post('/account/{token}/update-member', [AccountPublicController::class, 'updateMember'])->name('account.update_member');
Route::get('/account/{token}/otp', [AccountPublicController::class, 'getOtp'])->name('account.otp');
Route::get('/account/{token}/otp/account', [AccountPublicController::class, 'getOtpAccount'])->name('account.otp.account');
Route::get('/account/logout/{token}', [AccountPublicController::class, 'logout'])->name('account.logout');


Route::prefix('upload')->middleware('auth')->group(function () {
    Route::post('photo', [ProfileImage::class, 'photo'])->name('uploads.profile.photo');
    Route::post('images', [Images::class, 'images'])->name('uploads.images');
    Route::post('files', [Images::class, 'uploadFiles'])->name('uploads.files');
    Route::post('delete', [Images::class, 'delete'])->name('uploads.delete');
});
  
Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [AccountController::class, 'index'])->name('dashboard');
        Route::resource('accounts', AccountController::class);
        Route::resource('members', MemberController::class);
        
        Route::post('members/bulk-delete', [MemberController::class, 'bulkDelete'])->name('members.bulkDelete');
        Route::post('members/bulk-store', [MemberController::class, 'bulkStore'])->name('members.bulkStore');

    });
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::resource('users', UsersController::class);
        Route::get('users/{user}/accounts', [UsersController::class, 'accounts'])->name('users.accounts');
        Route::get('users/{user}/members', [UsersController::class, 'members'])->name('users.members');

    });

 



require __DIR__.'/auth.php';

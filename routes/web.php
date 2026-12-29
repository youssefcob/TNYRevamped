<?php

use App\Http\Controllers\Content\SitemapController;
use App\Http\Controllers\UserAuthController;
use App\Http\Controllers\Views\Auth\LoginController;
use App\Http\Controllers\Views\ArticlesController;
use App\Http\Controllers\Views\Auth\RegisterController;
use App\Http\Controllers\Views\DashboardController;
use App\Http\Controllers\Views\HomeController;
use App\Http\Controllers\Views\ProfileController;
use App\Http\Controllers\Views\SolutionsController;
use App\Http\Controllers\Views\TalentsController;
use Illuminate\Support\Facades\Route;

// Route::get('{any}', [HomeController::class, 'view'])
// ->name('home');

require __DIR__.'/web/auth-routes.php';

require __DIR__.'/web/employer-web.php';
require __DIR__.'/web/job-seeker-web.php';
require __DIR__.'/web/content-routes.php';
require __DIR__.'/web/text-style-routes.php';
require __DIR__.'/web/meta-tag-routes.php';
require __DIR__.'/web/sitemap-routes.php';
require __DIR__.'/web/redirect-routes.php';

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::get('/services', [HomeController::class, 'solutions'])
    ->name('services');

Route::get('/about', [HomeController::class, 'about'])
    ->name('about');

Route::get('/employers', [HomeController::class, 'employers'])
    ->name('employers');

Route::get('/candidates', [HomeController::class, 'candidates'])
    ->name('candidates');

Route::get('/campaigns', [HomeController::class, 'campaigns'])
    ->name('campaigns');

// Landing page for the campaign ads; submits to the same API as /apply.
Route::get('/campaign/booking', [HomeController::class, 'campaignBooking'])
    ->name('campaign-booking');

Route::get('/apply/{position?}', [HomeController::class, 'apply'])
    ->name('apply');

Route::get('/requestService/{service?}', [HomeController::class, 'requestService'])
    ->name('request-service');

Route::get('/solutions', [HomeController::class, 'solutions'])
    ->name('solutions');

// Standalone per-solution detail pages (not linked from anywhere yet).
Route::get('/solutions/{slug}', [SolutionsController::class, 'show'])
    ->name('solution');

Route::get('/contact', [HomeController::class, 'contact'])
    ->name('contact');

Route::get('/thank-you/{type}', [HomeController::class, 'thankYou'])
    ->where('type', 'contact|apply|request-service')
    ->name('thank-you');

// Articles: listed from the news table, body fetched from Studio (headless CMS).
Route::get('/articles', [HomeController::class, 'articles'])
    ->name('articles');

// The index used to be /resources and articles lived at /news/<slug>;
// keep old links working.
Route::permanentRedirect('/resources', '/articles');
Route::permanentRedirect('/news/{url}', '/articles/{url}');
Route::permanentRedirect('/news', '/articles');

Route::get('/articles/{slug}', [ArticlesController::class, 'show'])
    ->name('article');

Route::post('/register', [RegisterController::class, 'submit'])
    ->name('register.submit');

// Route::get('/login', [LoginController::class, 'login'])
// ->name('login.submit');

Route::get('/job-seekers', [HomeController::class, 'jobSeekers'])
    ->name('job-seekers')
    ->middleware('auth.view:job-seeker');

// Route::post('/web-login', [UserAuthController::class, 'loginWeb'])
// ->name('login.web');
Route::get('/talents', [TalentsController::class, 'talents'])->name('talents');

Route::get('/profile', [ProfileController::class, 'index'])
    ->middleware('auth.view:any')
    ->name('profile');

Route::get('/profile/edit', [ProfileController::class, 'editView'])
    ->middleware('auth.view:any')
    ->name('profile.edit');

Route::get('/', [HomeController::class, 'view'])
    ->name('home');

Route::get('/home-v2', [HomeController::class, 'homeV2'])
    ->name('home-v2');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')
    ->middleware('auth.view:any');

Route::get('/{any?}', [HomeController::class, 'view'])
    ->where('any', '.*');

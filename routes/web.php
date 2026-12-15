<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BrandMediaController;
use App\Http\Controllers\Web\AdmissionsPublicController;
use App\Http\Controllers\Web\PublicDownloadController;
use App\Http\Controllers\Web\PublicFormsController;
use App\Http\Controllers\Web\PublicMediaController;
use App\Http\Controllers\Web\PublicSiteController;
use App\Support\Brand\Contrast;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/manifest.webmanifest', function () {
    $manifestPath = public_path('build/manifest.webmanifest');
    abort_unless(is_file($manifestPath), 404);

    return response()->file($manifestPath, ['Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'no-cache']);
});
Route::get('/build/fonts/{font}', function (string $font) {
    abort_unless(preg_match('/^[A-Za-z0-9_-]+\.woff2$/', $font) === 1, 404);
    $fontPath = public_path('fonts/'.$font);
    abort_unless(is_file($fontPath), 404);

    return response()->file($fontPath, ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->where('font', '[A-Za-z0-9_.-]+');
Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [PublicSiteController::class, 'robots'])->name('public.robots');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
Route::get('/apply', [AdmissionsPublicController::class, 'form'])->name('public.admissions.apply');
Route::get('/admissions/track', [AdmissionsPublicController::class, 'track'])->name('public.admissions.track');
Route::post('/contact', [PublicSiteController::class, 'submitEnquiry'])->middleware('throttle:contact-enquiry')->name('public.contact.submit');
Route::post('/newsletter', [PublicFormsController::class, 'subscribe'])->middleware('throttle:contact-enquiry')->name('public.newsletter.subscribe');
Route::get('/newsletter/confirm/{token}', [PublicFormsController::class, 'confirmNewsletter'])->middleware('signed')->name('public.newsletter.confirm');
Route::get('/newsletter/unsubscribe/{id}', [PublicFormsController::class, 'unsubscribe'])->middleware('signed')->name('public.newsletter.unsubscribe');
Route::post('/privacy/consent', [PublicFormsController::class, 'consent'])->middleware('throttle:contact-enquiry')->name('public.privacy.consent');
Route::post('/support-koreng/pledge', [PublicFormsController::class, 'support'])->middleware('throttle:contact-enquiry')->name('public.support.submit');
Route::get('/news', fn (PublicSiteController $site) => $site->listing('news'))->name('public.news');
Route::get('/news/{slug}', fn (string $slug, PublicSiteController $site) => $site->detail('news', $slug))->name('public.news.show');
Route::get('/vacancies', fn (PublicSiteController $site) => $site->listing('vacancies'))->name('public.vacancies');
Route::get('/vacancies/{slug}', fn (string $slug, PublicSiteController $site) => $site->detail('vacancies', $slug))->name('public.vacancies.show');
Route::get('/events.ics', [PublicSiteController::class, 'calendarFeed'])->name('public.events.ics');
Route::get('/media/{id}/{width?}', [PublicMediaController::class, 'image'])->whereUlid('id')->whereNumber('width')->name('public.media.image');
Route::get('/brand-media/{id}', [BrandMediaController::class, 'publicImage'])->whereUlid('id')->name('public.brand-media.image');
Route::get('/downloads/{slug}/file', [PublicDownloadController::class, 'download'])->name('public.downloads.file');
foreach (['events', 'gallery', 'downloads', 'staff', 'leadership'] as $publicList) {
    Route::get('/'.$publicList, fn (PublicSiteController $site) => $site->listing($publicList))->name('public.'.$publicList);
}
Route::get('/gallery/{slug}', [PublicSiteController::class, 'galleryAlbum'])->name('public.gallery.show');
foreach (['about', 'history', 'academics', 'admissions', 'fees', 'student-life', 'results', 'friends-and-partners', 'support-koreng', 'privacy'] as $publicPage) {
    Route::get('/'.$publicPage, fn (PublicSiteController $site) => $site->page($publicPage))->name('public.'.str_replace('-', '.', $publicPage));
}

require __DIR__.'/styleguide.php';

Route::get('/portal/{path?}', fn () => response()->view('portal')->header('Cache-Control', 'public, max-age=0, must-revalidate'))
    ->withoutMiddleware([AddQueuedCookiesToResponse::class, EncryptCookies::class, PreventRequestForgery::class, ShareErrorsFromSession::class, StartSession::class])
    ->where('path', '.*')->name('portal');
Route::get('/sw.js', function () {
    $workerPath = public_path('build/sw.js');
    abort_unless(is_file($workerPath), 404);

    return response()->file($workerPath, [
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache',
    ]);
});
Route::get('/workbox-{workboxFile}.js', function (string $workboxFile) {
    $runtimePath = public_path('build/workbox-'.$workboxFile.'.js');
    abort_unless(preg_match('/^[A-Za-z0-9_-]+$/', $workboxFile) === 1 && is_file($runtimePath), 404);

    return response()->file($runtimePath, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('workboxFile', '[A-Za-z0-9_-]+');

Route::get('/password/reset/{token}', fn (string $token) => view('identity.password-reset', [
    'token' => $token,
    'email' => request()->query('email', ''),
]))->name('password.reset');

require __DIR__.'/theme.php';

Route::get('/_brand', function () {
    abort_unless(app()->environment(['local', 'testing']), 404);

    $colors = config('kss.brand.colors');
    $contrast = app(Contrast::class);
    $swatches = [];

    foreach ($colors as $name => $hex) {
        $swatches[] = [
            'name' => $name,
            'hex' => $hex,
            'white_ratio' => $contrast->ratio($hex, '#FFFFFF'),
        ];
    }

    return view('public.brand', ['swatches' => $swatches]);
})->name('brand.preview');

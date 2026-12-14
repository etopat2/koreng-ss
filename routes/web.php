<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BrandMediaController;
use App\Http\Controllers\Web\PublicDownloadController;
use App\Http\Controllers\Web\PublicFormsController;
use App\Http\Controllers\Web\PublicMediaController;
use App\Http\Controllers\Web\PublicSiteController;
use App\Support\Brand\Contrast;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [PublicSiteController::class, 'robots'])->name('public.robots');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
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

Route::view('/portal/{path?}', 'portal')->where('path', '.*')->name('portal');
Route::get('/sw.js', function () {
    abort_unless(is_file(public_path('portal-sw.js')), 404);
    $contents = file_get_contents(public_path('portal-sw.js'));
    abort_if($contents === false, 404);

    return response($contents, 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache',
    ]);
});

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

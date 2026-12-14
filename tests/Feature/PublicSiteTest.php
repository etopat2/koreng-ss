<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PublicSiteSeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['kss.school_id' => null, 'app.url' => 'https://koreng.example.test']);
    $this->seed([SchoolSeeder::class, SettingsSeeder::class, PublicSiteSeeder::class]);
});

it('serves every public page with page-specific metadata and no private settings', function (): void {
    $paths = ['/', '/about', '/history', '/leadership', '/staff', '/academics', '/admissions', '/fees', '/student-life', '/news', '/events', '/gallery', '/downloads', '/vacancies', '/results', '/friends-and-partners', '/support-koreng', '/contact', '/privacy'];
    foreach ($paths as $path) {
        $this->get($path)->assertOk()->assertSee('<title', false)->assertSee('name="description"', false)->assertSee('rel="canonical"', false)->assertDontSee('private-provider-secret');
    }
});

it('shows documented Koreng facts and labelled photo placeholders', function (): void {
    $this->get('/')->assertOk()->assertSee('Unity Fosters Change')->assertSee('School photo to be added')->assertSee('ACEM')
        ->assertSee('Staff sign in')->assertSee('portal/login');
    $this->get('/history')->assertOk()->assertSee('March 2020')->assertSee('second UCE cohort');
    $this->get('/friends-and-partners')->assertOk()->assertSee('Ojilong family');
});

it('serves published news and public vacancies with structured data', function (): void {
    $schoolId = DB::table('schools')->value('id');
    $newsId = (string) Str::ulid();
    DB::table('news_posts')->insert([
        'id' => $newsId, 'school_id' => $schoolId, 'title' => 'Community learning day', 'slug' => 'community-learning-day',
        'excerpt' => 'Families visited the school.', 'body' => 'A public school update.', 'status' => 'published',
        'published_at' => now(), 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('cms_vacancies')->insert([
        'id' => (string) Str::ulid(), 'school_id' => $schoolId, 'slug' => 'teacher-vacancy', 'title' => 'Teacher vacancy',
        'description' => 'A placeholder vacancy description for review.', 'is_public' => true, 'status' => 'published', 'published_at' => now(),
        'closes_at' => now()->addMonth()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->get('/news/community-learning-day')->assertOk()->assertSee('A public school update.');
    $this->get('/vacancies/teacher-vacancy')->assertOk()->assertSee('JobPosting')->assertSee('Teacher vacancy');
});

it('keeps scheduled news and unapproved vacancies off the public website', function (): void {
    $schoolId = DB::table('schools')->value('id');
    DB::table('news_posts')->insert(['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'title' => 'Future story', 'slug' => 'future-story', 'body' => 'Not public yet.', 'status' => 'published', 'published_at' => now()->addDay(), 'scheduled_at' => now()->addDay(), 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('cms_vacancies')->insert(['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'title' => 'Draft vacancy', 'slug' => 'draft-vacancy', 'description' => 'Still under review.', 'status' => 'pending_approval', 'is_public' => true, 'created_at' => now(), 'updated_at' => now()]);

    $this->get('/news/future-story')->assertNotFound();
    $this->get('/vacancies/draft-vacancy')->assertNotFound();
});

it('shows only consented photos in an accessible gallery lightbox', function (): void {
    $schoolId = DB::table('schools')->value('id');
    $albumId = (string) Str::ulid();
    DB::table('cms_gallery_albums')->insert([
        'id' => $albumId, 'school_id' => $schoolId, 'slug' => 'school-life', 'title' => 'School life',
        'description' => 'A look around school.', 'is_public' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('cms_gallery_photos')->insert([
        ['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'album_id' => $albumId, 'image_url' => '/photos/cleared.jpg', 'caption' => 'School garden', 'is_public' => true, 'consent_public' => true, 'created_at' => now(), 'updated_at' => now()],
        ['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'album_id' => $albumId, 'image_url' => '/photos/hidden.jpg', 'caption' => 'Not cleared', 'is_public' => true, 'consent_public' => false, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->get('/gallery')->assertOk()->assertSee('/gallery/school-life');
    $this->get('/gallery/school-life')->assertOk()->assertSee('School garden')->assertSee('showModal')->assertDontSee('Not cleared')->assertDontSee('hidden.jpg');
});

it('invalidates cached CMS pages after a content change', function (): void {
    $this->get('/about')->assertOk()->assertSee('founded in 2017');
    $pageId = DB::table('cms_pages')->where('slug', 'about')->value('id');
    DB::table('cms_page_blocks')->where('page_id', $pageId)->where('sort_order', 0)->update([
        'body' => 'Updated public story text.', 'updated_at' => now()->addMinute(),
    ]);
    $this->get('/about')->assertOk()->assertSee('Updated public story text.');
});

it('rebuilds the public news cache when it contains a stale class value', function (): void {
    $stamp = '';
    foreach (['academic_calendar_events', 'cms_pages', 'cms_page_blocks', 'cms_staff_profiles', 'cms_partners', 'cms_gallery_albums', 'cms_gallery_photos', 'cms_downloads', 'cms_vacancies', 'news_posts'] as $table) {
        if (Schema::hasTable($table)) {
            $stamp .= (string) DB::table($table)->max('updated_at');
        }
    }

    $schoolId = DB::table('schools')->value('id');
    $newsCacheKey = 'public:news:'.$schoolId.':'.md5($stamp);
    $partnersCacheKey = 'public:cms_partners:'.$schoolId.':'.md5($stamp);
    $staleValue = unserialize('O:15:"Old\\NewsPostSet":0:{}');
    Cache::store()->put($newsCacheKey, $staleValue, now()->addMinutes(15));
    Cache::store()->put($partnersCacheKey, $staleValue, now()->addMinutes(15));

    $this->get('/')->assertOk()->assertSee('Unity Fosters Change');

    expect(Cache::store()->get($newsCacheKey))->toBeInstanceOf(Collection::class)
        ->and(Cache::store()->get($partnersCacheKey))->toBeInstanceOf(SupportCollection::class);
});

it('stores valid contact enquiries and does not expose submitted details in the response', function (): void {
    $response = $this->from('/contact')->post('/contact', [
        'name' => 'A Parent', 'email' => 'parent@example.test', 'subject' => 'Admissions question',
        'message' => 'Please share the admission dates.', 'website' => '',
    ]);
    $response->assertRedirect('/contact')->assertSessionHas('success');
    expect(DB::table('enquiries')->count())->toBe(1);
    $this->get('/contact')->assertDontSee('parent@example.test')->assertDontSee('Please share the admission dates.');
});

it('rejects enquiries without a reply channel and accepts the honeypot quietly', function (): void {
    $this->from('/contact')->post('/contact', ['name' => 'Parent', 'subject' => 'Question', 'message' => 'Hello'])
        ->assertRedirect('/contact')->assertSessionHasErrors(['email', 'phone']);
    $this->from('/contact')->post('/contact', ['name' => 'Bot', 'subject' => 'Spam', 'message' => 'Spam', 'website' => 'filled'])
        ->assertRedirect('/contact')->assertSessionHas('success');
    expect(DB::table('enquiries')->count())->toBe(0);
});

it('limits repeated contact submissions from the same address', function (): void {
    $payload = ['name' => 'Parent', 'email' => 'parent@example.test', 'subject' => 'Question', 'message' => 'Please call me.'];
    foreach (range(1, 5) as $attempt) {
        $this->post('/contact', $payload)->assertRedirect();
    }
    $this->post('/contact', $payload)->assertTooManyRequests();
    expect(DB::table('enquiries')->count())->toBe(5);
});

it('serves sitemap and robots directives for the configured domain', function (): void {
    $this->get('/sitemap.xml')->assertOk()->assertHeader('content-type', 'application/xml; charset=UTF-8')->assertSee('https://koreng.example.test/about')->assertSee('https://koreng.example.test/vacancies');
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://koreng.example.test/sitemap.xml');
});

it('shows configurable homepage sections and publishes an ICS calendar feed', function (): void {
    $schoolId = DB::table('schools')->value('id');
    DB::table('settings')->updateOrInsert(['group' => 'website', 'key' => 'hero_heading', 'school_id' => $schoolId], ['id' => (string) Str::ulid(), 'value' => json_encode('A place to grow'), 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('settings')->updateOrInsert(['group' => 'website', 'key' => 'show_values', 'school_id' => $schoolId], ['id' => (string) Str::ulid(), 'value' => json_encode(false), 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('academic_calendar_events')->insert([
        'id' => (string) Str::ulid(), 'school_id' => $schoolId, 'version' => 1, 'kind' => 'Term event', 'name' => 'School open day',
        'starts_on' => now()->addDays(12)->toDateString(), 'ends_on' => null, 'description' => 'Meet our teachers.', 'is_public' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->get('/')->assertOk()->assertSee('A place to grow')->assertDontSee('Why Koreng');
    $this->get('/events')->assertOk()->assertSee('School open day')->assertSee('application/ld+json', false)->assertSee('/events.ics');
    $this->get('/events.ics')->assertOk()->assertHeader('content-type', 'text/calendar; charset=UTF-8')->assertSee('SUMMARY:School open day');
});

it('stores support follow-up requests and consent choices without echoing personal details', function (): void {
    $this->from('/support-koreng')->post('/support-koreng/pledge', [
        'name' => 'Community supporter', 'email' => 'supporter@example.test', 'interest' => 'learning_materials', 'message' => 'I can help with books.',
    ])->assertRedirect('/support-koreng')->assertSessionHas('success');
    expect(DB::table('support_pledges')->count())->toBe(1);
    $this->get('/support-koreng')->assertDontSee('supporter@example.test')->assertSee('Offer support');

    $this->withCookie('kss_visitor', 'visitor-token')->from('/privacy')->post('/privacy/consent', ['choice' => 'essential'])->assertRedirect('/privacy');
    expect(DB::table('privacy_consents')->value('choice'))->toBe('essential')
        ->and(DB::table('privacy_consents')->value('visitor_key'))->toBe(hash('sha256', 'visitor-token'));
});

it('requires valid consent and keeps newsletter signups pending confirmation', function (): void {
    Mail::fake();
    $this->from('/')->post('/newsletter', ['email' => 'reader@example.test', 'website' => ''])->assertRedirect('/')->assertSessionHas('newsletter_status');
    $subscriber = DB::table('newsletter_subscribers')->where('email', 'reader@example.test')->first();
    expect($subscriber)->not->toBeNull()->and($subscriber->confirmed_at)->toBeNull()->and($subscriber->confirmation_hash)->not->toBeNull();
    $this->post('/privacy/consent', ['choice' => 'tracking'])->assertSessionHasErrors('choice');
});

it('requires a signed expiring URL for private public-site downloads', function (): void {
    Storage::fake('local');
    $schoolId = DB::table('schools')->value('id');
    $uploadId = (string) Str::ulid();
    Storage::disk('local')->put('sync-uploads/'.$schoolId.'/notice.pdf', 'private file contents');
    DB::table('sync_uploads')->insert([
        'id' => $uploadId, 'school_id' => $schoolId, 'user_id' => User::factory()->create(['school_id' => $schoolId])->id, 'path' => 'sync-uploads/'.$schoolId.'/notice.pdf',
        'original_name' => 'notice.pdf', 'mime_type' => 'application/pdf', 'size' => 21, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('cms_downloads')->insert([
        'id' => (string) Str::ulid(), 'school_id' => $schoolId, 'slug' => 'staff-notice', 'title' => 'Staff notice', 'file_url' => $uploadId,
        'is_public' => false, 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->get('/downloads/staff-notice/file')->assertForbidden();
    $signed = URL::temporarySignedRoute('public.downloads.file', now()->addMinutes(5), ['slug' => 'staff-notice']);
    $this->get(parse_url($signed, PHP_URL_PATH).'?'.parse_url($signed, PHP_URL_QUERY))->assertOk();
});

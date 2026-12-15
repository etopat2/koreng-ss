<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Admissions\Models\AdmissionIntake;
use App\Domain\Cms\Models\NewsPost;
use App\Models\AcademicCalendarEvent;
use App\Models\School;
use Illuminate\Cache\CacheManager;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicSiteController
{
    public function __construct(private readonly CacheManager $cache) {}

    public function home(): View
    {
        $heroPhoto = trim((string) setting('website.hero_photo_url', ''));
        if (Str::isUlid($heroPhoto) && ! $this->approvedGalleryPhoto($heroPhoto)) {
            $heroPhoto = '';
        }

        return view('public.home', [
            'news' => $this->news()->take((int) setting('website.news_count', 3)),
            'partners' => $this->rows('cms_partners'),
            'vacancies' => $this->vacancies()->take((int) setting('website.vacancy_count', 2)),
            'events' => $this->events()->take(4),
            'story' => $this->homeStory(),
            'heroPhotoUrl' => $this->imageUrl($heroPhoto !== '' ? $heroPhoto : null, 960),
        ]);
    }

    public function page(string $slug): View
    {
        abort_unless(Schema::hasTable('cms_pages'), 404);
        $schoolId = School::currentId();
        abort_if($schoolId === null, 404);
        $cacheKey = 'public:page:'.$schoolId.':'.$slug.':'.$this->cacheStamp();
        $this->forgetStaleCacheValue($cacheKey, \stdClass::class);
        $page = $this->cache->store()->remember($cacheKey, now()->addMinutes(15), fn (): ?\stdClass => DB::table('cms_pages')->where('school_id', $schoolId)->where('slug', $slug)->where('status', 'published')->whereNull('deleted_at')->where(fn ($query) => $query->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()))->first());
        abort_if($page === null, 404);
        $blocks = DB::table('cms_page_blocks')->where('school_id', $schoolId)->where('page_id', $page->id)->whereNull('deleted_at')->orderBy('sort_order')->get();
        $extra = $slug === 'friends-and-partners' ? ['partners' => $this->rows('cms_partners')] : [];
        if ($slug === 'support-koreng') {
            $extra['impactReports'] = $this->rows('cms_downloads')->filter(fn (object $download) => str_contains(mb_strtolower((string) ($download->category ?? '')), 'impact'))->values();
        }
        if ($slug === 'academics') {
            $extra['subjects'] = DB::table('subjects')->where('school_id', School::currentId())->where('active', true)->orderBy('name')->get()
                ->filter(function (object $subject): bool {
                    $levels = is_array($subject->level_availability) ? $subject->level_availability : json_decode((string) $subject->level_availability, true);

                    return is_array($levels) && array_intersect($levels, ['S1', 'S2', 'S3', 'S4']) !== [];
                })->values();
        }
        if ($slug === 'admissions') {
            $extra['admissionIntakes'] = AdmissionIntake::query()->withCount('applications')->where('school_id', $schoolId)->where('published', true)->where(fn ($q) => $q->whereNull('opens_on')->orWhere('opens_on', '<=', today()))->where(fn ($q) => $q->whereNull('closes_on')->orWhere('closes_on', '>=', today()))->orderBy('year')->get();
        }
        if ($slug === 'student-life') {
            $extra['houses'] = DB::table('houses')->where('school_id', School::currentId())->orderBy('name')->get();
            $extra['clubs'] = DB::table('clubs')->where('school_id', School::currentId())->orderBy('name')->get();
        }

        return view('public.page', ['page' => $page, 'blocks' => $blocks] + $extra);
    }

    public function listing(string $type): View
    {
        $allowed = ['news', 'events', 'gallery', 'downloads', 'staff', 'leadership', 'vacancies'];
        abort_unless(in_array($type, $allowed, true), 404);
        $data = match ($type) {
            'news' => $this->news(),
            'events' => $this->events(),
            'vacancies' => $this->vacancies(),
            'gallery' => $this->rows('cms_gallery_albums'),
            'downloads' => $this->rows('cms_downloads'),
            'staff', 'leadership' => $this->rows('cms_staff_profiles'),
        };
        if ($type === 'news' || $type === 'vacancies') {
            $data->each(function (object $item) use ($type): void {
                $reference = $type === 'news' && ! ($item->cover_consent_public ?? false) ? null : ($type === 'news' ? ($item->cover_media ?? null) : ($item->image_url ?? null));
                $item->image_url = $this->imageUrl(is_string($reference) ? $reference : null, 480);
            });
        }

        return view('public.listing', ['type' => $type, 'items' => $data]);
    }

    public function detail(string $type, string $slug): View
    {
        abort_unless(in_array($type, ['news', 'vacancies'], true), 404);
        abort_if($type === 'news' && ! Schema::hasTable('news_posts'), 404);
        $item = $type === 'news'
            ? NewsPost::query()->where('status', 'published')->where('slug', $slug)->whereNotNull('published_at')->where('published_at', '<=', now())->first()
            : $this->vacancies()->firstWhere('slug', $slug);
        abort_if($item === null, 404);
        $coverReference = $type === 'news' && ! ($item->cover_consent_public ?? false) ? null : ($type === 'news' ? ($item->cover_media ?? null) : ($item->image_url ?? null));
        $item->public_cover_url = $this->imageUrl(is_string($coverReference) ? $coverReference : null, 960);

        return view('public.detail', ['type' => $type, 'item' => $item]);
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function galleryAlbum(string $slug): View
    {
        abort_unless(Schema::hasTable('cms_gallery_albums') && Schema::hasTable('cms_gallery_photos'), 404);
        $album = DB::table('cms_gallery_albums')->where('school_id', School::currentId())->where('slug', $slug)->where('is_public', true)->whereNull('deleted_at')->first();
        abort_if($album === null, 404);
        $photos = DB::table('cms_gallery_photos')->where('school_id', School::currentId())->where('album_id', $album->id)->where('is_public', true)->where('consent_public', true)->whereNull('deleted_at')->orderBy('sort_order')->get()->map(function (object $photo): object {
            $photo->avif_url = null;
            if (Str::isUlid((string) $photo->image_url)) {
                $uploadId = (string) $photo->image_url;
                $photo->image_url = route('public.media.image', ['id' => $uploadId, 'width' => 480]);
                $photo->webp_url = route('public.media.image', ['id' => $uploadId, 'width' => 960]);
                $variants = json_decode((string) DB::table('sync_uploads')->where('id', $uploadId)->value('image_variants'), true);
                if (isset($variants['avif'][960])) {
                    $photo->avif_url = route('public.media.image', ['id' => $uploadId, 'width' => 960, 'format' => 'avif']);
                }
                $photo->srcset = $photo->image_url.' 480w, '.$photo->webp_url.' 960w';
            }

            return $photo;
        });

        return view('public.gallery-album', ['album' => $album, 'photos' => $photos]);
    }

    public function submitEnquiry(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thank you. Your message has been sent to the school office.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:40', 'required_without:email'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'email.required_without' => 'Please leave an email address or phone number so the school can reply.',
            'phone.required_without' => 'Please leave an email address or phone number so the school can reply.',
        ]);
        $schoolId = School::currentId();
        abort_if($schoolId === null, 503, 'The school contact form is not ready yet.');
        DB::table('enquiries')->insert($data + ['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);

        $secretary = (string) setting('school.secretary_email', setting('school.email', ''));
        if ($secretary !== '' && filter_var($secretary, FILTER_VALIDATE_EMAIL)) {
            Mail::raw("A new website enquiry was received.\nName: {$data['name']}\nReply to: ".($data['email'] ?? $data['phone'])."\nSubject: {$data['subject']}\n\n{$data['message']}", function ($mail) use ($secretary): void {
                $mail->to($secretary)->subject('New Koreng SS website enquiry');
            });
        }

        return back()->with('success', 'Thank you. Your message has been sent to the school office.');
    }

    public function sitemap(): Response
    {
        $paths = ['/', '/about', '/history', '/leadership', '/staff', '/academics', '/admissions', '/fees', '/student-life', '/news', '/events', '/gallery', '/downloads', '/vacancies', '/results', '/friends-and-partners', '/support-koreng', '/contact', '/privacy'];
        $base = $this->canonicalBase();
        $urls = collect($paths)->map(fn (string $path) => '<url><loc>'.e($base.$path).'</loc></url>')->implode('');
        foreach ($this->news() as $post) {
            $urls .= '<url><loc>'.e($base.'/news/'.$post->slug).'</loc></url>';
        }
        foreach ($this->vacancies() as $vacancy) {
            $urls .= '<url><loc>'.e($base.'/vacancies/'.$vacancy->slug).'</loc></url>';
        }
        foreach ($this->rows('cms_gallery_albums') as $album) {
            $urls .= '<url><loc>'.e($base.'/gallery/'.$album->slug).'</loc></url>';
        }

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function calendarFeed(): Response
    {
        $events = $this->events();
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Koreng Secondary School//Public Calendar//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];
        foreach ($events as $event) {
            $start = Carbon::parse($event->starts_on)->format('Ymd');
            $end = Carbon::parse($event->ends_on ?: $event->starts_on)->addDay()->format('Ymd');
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.preg_replace('/[^A-Za-z0-9-]/', '', (string) $event->id).'@koreng-ss';
            $lines[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART;VALUE=DATE:'.$start;
            $lines[] = 'DTEND;VALUE=DATE:'.$end;
            $lines[] = 'SUMMARY:'.$this->escapeCalendar((string) $event->name);
            if ($event->description) {
                $lines[] = 'DESCRIPTION:'.$this->escapeCalendar((string) $event->description);
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="koreng-school-calendar.ics"',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }

    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nSitemap: ".$this->canonicalBase()."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** @return EloquentCollection<int, NewsPost> */
    private function news(): EloquentCollection
    {
        if (! Schema::hasTable('news_posts')) {
            return new EloquentCollection;
        }

        $key = 'public:news:'.School::currentId().':'.$this->cacheStamp();

        return $this->cachedModelCollection($key, fn (): EloquentCollection => NewsPost::query()->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->orderByDesc('featured')->latest('published_at')->limit(30)->get());
    }

    /** @return Collection<int, \stdClass> */
    private function vacancies(): Collection
    {
        return $this->rows('cms_vacancies')->filter(fn ($row) => ($row->status ?? 'published') === 'published' && (! isset($row->published_at) || $row->published_at <= now()->toDateTimeString()) && (! isset($row->scheduled_at) || $row->scheduled_at <= now()->toDateTimeString()) && (! isset($row->closes_at) || $row->closes_at >= now()->toDateString()))->values();
    }

    /** @return Collection<int, AcademicCalendarEvent> */
    /** @return Collection<int, \stdClass> */
    private function events(): Collection
    {
        if (! Schema::hasTable('academic_calendar_events')) {
            return collect();
        }

        $key = 'public:events:'.School::currentId().':'.$this->cacheStamp();

        $events = $this->cachedModelCollection($key, fn (): EloquentCollection => AcademicCalendarEvent::query()->where('is_public', true)->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', now()->toDateString()))->orderByDesc('featured')->orderBy('starts_on')->limit(40)->get());

        return $events->map(function (AcademicCalendarEvent $event): \stdClass {
            $row = (object) $event->getAttributes();
            $row->category = $event->kind;
            $row->featured = (bool) $event->featured;

            return $row;
        });
    }

    /** @return Collection<int, object> */
    private function homeStory(): Collection
    {
        if (! Schema::hasTable('cms_pages') || ! Schema::hasTable('cms_page_blocks')) {
            return collect();
        }
        $pageId = DB::table('cms_pages')->where('school_id', School::currentId())->where('slug', 'history')->where('status', 'published')->whereNull('deleted_at')->value('id');

        return $pageId ? DB::table('cms_page_blocks')->where('school_id', School::currentId())->where('page_id', $pageId)->whereNull('deleted_at')->orderBy('sort_order')->get() : collect();
    }

    private function escapeCalendar(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'], $value);
    }

    private function imageUrl(?string $reference, int $width): ?string
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Str::isUlid($reference) ? route('public.media.image', ['id' => $reference, 'width' => $width]) : $reference;
    }

    private function approvedGalleryPhoto(string $id): bool
    {
        return Schema::hasTable('cms_gallery_photos') && DB::table('cms_gallery_photos')->join('cms_gallery_albums', 'cms_gallery_albums.id', '=', 'cms_gallery_photos.album_id')
            ->where('cms_gallery_photos.school_id', School::currentId())->where('cms_gallery_photos.image_url', $id)
            ->where('cms_gallery_photos.is_public', true)->where('cms_gallery_photos.consent_public', true)
            ->where('cms_gallery_albums.is_public', true)->whereNull('cms_gallery_photos.deleted_at')->whereNull('cms_gallery_albums.deleted_at')->exists();
    }

    private function canonicalBase(): string
    {
        $domain = trim((string) setting('school.website_domain', ''));
        if ($domain === '') {
            return rtrim((string) config('app.url'), '/');
        }

        return rtrim(str_starts_with($domain, 'http://') || str_starts_with($domain, 'https://') ? $domain : 'https://'.$domain, '/');
    }

    /** @return Collection<int, \stdClass> */
    private function rows(string $table): Collection
    {
        if (! Schema::hasTable($table)) {
            return collect();
        }

        $schoolId = School::currentId();
        if ($schoolId === null) {
            return collect();
        }
        $key = 'public:'.$table.':'.$schoolId.':'.$this->cacheStamp();
        $this->forgetStaleCacheValue($key, Collection::class);

        return $this->cache->store()->remember($key, now()->addMinutes(15), function () use ($table, $schoolId): Collection {
            $rows = DB::table($table)->where('school_id', $schoolId)->where('is_public', true)->whereNull('deleted_at')->orderBy('title')->get();
            if (in_array($table, ['cms_partners', 'cms_staff_profiles'], true)) {
                $rows->each(function (object $row): void {
                    if (Str::isUlid((string) ($row->image_url ?? ''))) {
                        $row->image_url = route('public.media.image', ['id' => $row->image_url, 'width' => 480]);
                    }
                });
            }

            return $rows;
        });
    }

    private function cacheStamp(): string
    {
        $stamp = '';
        foreach (['academic_calendar_events', 'cms_pages', 'cms_page_blocks', 'cms_staff_profiles', 'cms_partners', 'cms_gallery_albums', 'cms_gallery_photos', 'cms_downloads', 'cms_vacancies', 'news_posts'] as $table) {
            if (Schema::hasTable($table)) {
                $stamp .= (string) DB::table($table)->max('updated_at');
            }
        }

        return md5($stamp);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  \Closure(): EloquentCollection<int, TModel>  $query
     * @return EloquentCollection<int, TModel>
     */
    private function cachedModelCollection(string $key, \Closure $query): EloquentCollection
    {
        $store = $this->cache->store();
        $cached = $store->get($key);

        if ($cached instanceof EloquentCollection) {
            return $cached;
        }

        if ($cached !== null) {
            $store->forget($key);
        }

        return $store->remember($key, now()->addMinutes(15), $query);
    }

    /** @param class-string $expectedClass */
    private function forgetStaleCacheValue(string $key, string $expectedClass): void
    {
        $store = $this->cache->store();
        $cached = $store->get($key);

        if ($cached !== null && ! $cached instanceof $expectedClass) {
            $store->forget($key);
        }
    }
}

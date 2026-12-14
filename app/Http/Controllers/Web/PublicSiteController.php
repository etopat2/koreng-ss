<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Cms\Models\NewsPost;
use App\Models\AcademicCalendarEvent;
use App\Models\School;
use Illuminate\Cache\CacheManager;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
        return view('public.home', [
            'news' => $this->news()->take(3),
            'partners' => $this->rows('cms_partners'),
            'vacancies' => $this->vacancies()->take(2),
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
        if ($slug === 'academics') {
            $extra['subjects'] = DB::table('subjects')->where('school_id', School::currentId())->where('active', true)->orderBy('name')->get()
                ->filter(function (object $subject): bool {
                    $levels = is_array($subject->level_availability) ? $subject->level_availability : json_decode((string) $subject->level_availability, true);

                    return is_array($levels) && array_intersect($levels, ['S1', 'S2', 'S3', 'S4']) !== [];
                })->values();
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
        $photos = DB::table('cms_gallery_photos')->where('school_id', School::currentId())->where('album_id', $album->id)->where('is_public', true)->where('consent_public', true)->whereNull('deleted_at')->orderBy('sort_order')->get();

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
        $base = rtrim((string) config('app.url'), '/');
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

    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nSitemap: ".rtrim((string) config('app.url'), '/')."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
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
    private function events(): Collection
    {
        if (! Schema::hasTable('academic_calendar_events')) {
            return collect();
        }

        $key = 'public:events:'.School::currentId().':'.$this->cacheStamp();

        return $this->cachedModelCollection($key, fn (): EloquentCollection => AcademicCalendarEvent::query()->where('is_public', true)->whereDate('ends_on', '>=', now()->toDateString())->orderBy('starts_on')->limit(40)->get());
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

        return $this->cache->store()->remember($key, now()->addMinutes(15), fn (): Collection => DB::table($table)->where('school_id', $schoolId)->where('is_public', true)->whereNull('deleted_at')->orderBy('title')->get());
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

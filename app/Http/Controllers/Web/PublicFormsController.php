<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PublicFormsController
{
    public function consent(Request $request): RedirectResponse
    {
        $data = $request->validate(['choice' => ['required', 'in:essential,all']]);
        $schoolId = School::currentId();
        abort_if($schoolId === null, 503);
        $visitorToken = (string) $request->cookie('kss_visitor', Str::random(40));
        $visitorKey = hash('sha256', $visitorToken);
        DB::table('privacy_consents')->insert([
            'id' => (string) Str::ulid(), 'school_id' => $schoolId, 'visitor_key' => $visitorKey,
            'choice' => $data['choice'], 'policy_version' => (string) setting('privacy.policy_version', '1'),
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->withCookie(cookie('kss_visitor', $visitorToken, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax'));
    }

    public function subscribe(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back()->with('newsletter_status', 'Please check your inbox if the address can receive messages.');
        }
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $schoolId = School::currentId();
        abort_if($schoolId === null, 503);
        $token = Str::random(48);
        DB::table('newsletter_subscribers')->updateOrInsert(['email' => mb_strtolower($data['email'])], [
            'id' => DB::table('newsletter_subscribers')->where('email', mb_strtolower($data['email']))->value('id') ?: (string) Str::ulid(),
            'school_id' => $schoolId, 'confirmation_hash' => hash('sha256', $token), 'confirmed_at' => null,
            'unsubscribed_at' => null, 'updated_at' => now(), 'created_at' => now(),
        ]);
        $url = URL::temporarySignedRoute('public.newsletter.confirm', now()->addHours(48), ['token' => $token]);
        Mail::raw("Please confirm your Koreng school news subscription by opening this link:\n\n{$url}\n\nIf you did not request this, you can ignore this message.", fn ($mail) => $mail->to($data['email'])->subject('Confirm Koreng school news updates'));

        return back()->with('newsletter_status', 'Please check your inbox to confirm your subscription.');
    }

    public function confirmNewsletter(Request $request, string $token): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $subscriber = DB::table('newsletter_subscribers')->where('confirmation_hash', hash('sha256', $token))->first();
        abort_if($subscriber === null, 404);
        DB::table('newsletter_subscribers')->where('id', $subscriber->id)->update(['confirmed_at' => now(), 'confirmation_hash' => null, 'updated_at' => now()]);
        $unsubscribeUrl = URL::temporarySignedRoute('public.newsletter.unsubscribe', now()->addYears(5), ['id' => $subscriber->id]);
        Mail::raw("You are now subscribed to Koreng school news. You can unsubscribe at any time using this link:\n\n{$unsubscribeUrl}", fn ($mail) => $mail->to($subscriber->email)->subject('Koreng school news subscription confirmed'));

        return redirect('/')->with('newsletter_status', 'You are subscribed to Koreng school news.');
    }

    public function unsubscribe(Request $request, string $id): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        DB::table('newsletter_subscribers')->where('id', $id)->update(['unsubscribed_at' => now(), 'updated_at' => now()]);

        return redirect('/')->with('newsletter_status', 'You have been unsubscribed from Koreng school news.');
    }

    public function support(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thank you. The school office will follow up with you.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:255', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:40', 'required_without:email'],
            'interest' => ['required', 'in:school_support,learner_sponsorship,learning_materials,other'],
            'message' => ['nullable', 'string', 'max:3000'],
        ]);
        $schoolId = School::currentId();
        abort_if($schoolId === null, 503);
        DB::table('support_pledges')->insert($data + ['id' => (string) Str::ulid(), 'school_id' => $schoolId, 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Thank you. The school office will follow up with you. No payment has been taken.');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Communication\Models\SmsMessage;
use App\Http\Controllers\Controller;
use App\Support\Settings\SettingStore;
use App\Support\Sms\AfricasTalkingGateway;
use App\Support\Sms\SimulationGateway;
use App\Support\Sms\SmsGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index(Request $request, SettingStore $settings): JsonResponse
    {
        abort_unless($request->user()?->can('settings.view') || $request->user()?->can('settings.manage'), 403);
        abort_unless((bool) $settings->get('sms.enabled', false), 404);

        return response()->json(['data' => SmsMessage::query()->latest()->limit(200)->get(), 'meta' => []]);
    }

    public function store(Request $request, SmsGuard $guard, SettingStore $settings, AfricasTalkingGateway $live, SimulationGateway $simulation): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage') || $request->user()?->can('communication.send'), 403);
        $data = $request->validate(['recipient' => ['required', 'string', 'max:40'], 'message' => ['required', 'string', 'max:2000'], 'event' => ['nullable', 'string', 'max:100']]);
        $isLive = (bool) $settings->get('sms.live_enabled', false);
        $decision = $guard->check($data['recipient'], $data['message'], $isLive);
        abort_unless($decision['allowed'], 422, $decision['reason']);
        $counts = $guard->segments($data['message']);
        $row = SmsMessage::query()->create([
            'created_by' => $request->user()->id,
            'recipient' => $data['recipient'],
            'message' => $data['message'],
            'event' => $data['event'] ?? 'general_notice',
            'status' => 'held_simulation',
            'segments' => $counts['segments'],
            'cost_estimate_ugx' => $counts['segments'] * (int) $settings->get('sms.price_per_sms_ugx', 0),
        ]);
        if ($isLive) {
            try {
                $result = $live->send($row->recipient, $row->message);
            } catch (\Throwable) {
                $result = ['accepted' => false, 'provider_message_id' => null, 'detail' => 'The provider could not accept this message. It can be retried from the outbox.'];
            }
            $row->status = $result['accepted'] ? 'sent' : 'failed';
            $row->provider_message_id = $result['provider_message_id'];
            $row->failure_reason = $result['accepted'] ? null : $result['detail'];
            $row->attempts = 1;
            $row->version++;
            $row->save();
        } else {
            $simulation->send($row->recipient, $row->message);
        }

        return response()->json(['data' => $row, 'meta' => ['message' => $row->status === 'held_simulation' ? 'Not sent - live SMS is off' : 'Message queued for the SMS provider.']], 201);
    }

    public function retry(string $id, Request $request, SettingStore $settings, SmsGuard $guard, AfricasTalkingGateway $gateway): JsonResponse
    {
        abort_unless($request->user()?->can('settings.manage') || $request->user()?->can('communication.send'), 403);
        abort_unless((bool) $settings->get('sms.live_enabled', false), 409, 'Not sent - live SMS is off. Turn on live sending only after the safety checks are complete.');
        $row = SmsMessage::query()->findOrFail($id);
        abort_unless($row->status === 'failed', 409, 'Only a failed message can be retried.');
        $decision = $guard->check($row->recipient, $row->message, true);
        abort_unless($decision['allowed'], 422, $decision['reason']);
        try {
            $result = $gateway->send($row->recipient, $row->message);
        } catch (\Throwable) {
            $result = ['accepted' => false, 'provider_message_id' => null, 'detail' => 'The provider could not accept this message. It can be retried from the outbox.'];
        }
        $row->status = $result['accepted'] ? 'sent' : 'failed';
        $row->provider_message_id = $result['provider_message_id'];
        $row->failure_reason = $result['accepted'] ? null : $result['detail'];
        $row->attempts++;
        $row->version++;
        $row->save();

        return response()->json(['data' => $row, 'meta' => []]);
    }

    public function deliveryReport(Request $request, SettingStore $settings): JsonResponse
    {
        $expected = (string) $settings->get('sms.delivery_report_secret', '');
        abort_if($expected === '' || ! hash_equals($expected, (string) $request->header('X-Delivery-Secret')), 404);
        $data = $request->validate(['messageId' => ['required', 'string', 'max:255'], 'reportId' => ['required', 'string', 'max:255'], 'status' => ['required', 'string', 'max:40']]);
        $row = SmsMessage::query()->where('provider_message_id', $data['messageId'])->firstOrFail();
        if ($row->delivery_report_id === $data['reportId']) {
            return response()->json(['data' => ['received' => true], 'meta' => []]);
        }
        $status = strtolower($data['status']);
        $row->status = in_array($status, ['success', 'delivered'], true) ? 'delivered' : (in_array($status, ['failed', 'rejected'], true) ? 'failed' : $row->status);
        $row->delivery_report_id = $data['reportId'];
        $row->version++;
        $row->save();

        return response()->json(['data' => ['received' => true], 'meta' => []]);
    }
}

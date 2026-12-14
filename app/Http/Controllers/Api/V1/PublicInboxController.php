<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PublicInboxController extends Controller
{
    public function enquiries(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('cms.view'), 403);

        return response()->json(['data' => DB::table('enquiries')->where('school_id', $request->user()->school_id)->orderByDesc('created_at')->limit(300)->get(), 'meta' => []]);
    }

    public function updateEnquiry(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403);
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'in:new,reviewing,waiting,replied,closed'],
            'assigned_to' => ['sometimes', 'nullable', 'ulid', 'exists:users,id'],
            'staff_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'replied_at' => ['sometimes', 'nullable', 'date'],
        ]);
        if (isset($data['assigned_to'])) {
            abort_unless(DB::table('users')->where('id', $data['assigned_to'])->where('school_id', $request->user()->school_id)->exists(), 422, 'Choose a staff member from this school.');
        }
        $count = DB::table('enquiries')->where('school_id', $request->user()->school_id)->where('id', $id)->update($data + ['updated_at' => now()]);
        abort_unless($count === 1, 404);

        return response()->json(['data' => DB::table('enquiries')->where('school_id', $request->user()->school_id)->where('id', $id)->first(), 'meta' => []]);
    }

    public function pledges(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('cms.view'), 403);

        return response()->json(['data' => DB::table('support_pledges')->where('school_id', $request->user()->school_id)->orderByDesc('created_at')->limit(300)->get(), 'meta' => []]);
    }

    public function updatePledge(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->can('cms.edit'), 403);
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'in:new,contacted,planning,completed,closed'],
            'assigned_to' => ['sometimes', 'nullable', 'ulid', 'exists:users,id'],
            'staff_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ]);
        if (isset($data['assigned_to'])) {
            abort_unless(DB::table('users')->where('id', $data['assigned_to'])->where('school_id', $request->user()->school_id)->exists(), 422, 'Choose a staff member from this school.');
        }
        $count = DB::table('support_pledges')->where('school_id', $request->user()->school_id)->where('id', $id)->update($data + ['updated_at' => now()]);
        abort_unless($count === 1, 404);

        return response()->json(['data' => DB::table('support_pledges')->where('school_id', $request->user()->school_id)->where('id', $id)->first(), 'meta' => []]);
    }

    public function impactReport(Request $request): Response
    {
        abort_unless($request->user()->can('cms.view'), 403);
        $rows = DB::table('support_pledges')->where('school_id', $request->user()->school_id)->orderBy('created_at')->get(['created_at', 'interest', 'status', 'assigned_to']);
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Received', 'Support area', 'Status', 'Assigned staff ID']);
        foreach ($rows as $row) {
            fputcsv($stream, [$row->created_at, $row->interest, $row->status, $row->assigned_to]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="koreng-support-follow-ups.csv"']);
    }
}

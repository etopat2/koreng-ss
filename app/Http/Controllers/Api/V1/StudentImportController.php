<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Students\Actions\FindStudentDuplicates;
use App\Domain\Students\Imports\StudentsSpreadsheetImport;
use App\Domain\Students\Jobs\CommitStudentImport;
use App\Http\Controllers\Controller;
use App\Support\Identity\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function template(): StreamedResponse
    {
        abort_unless(request()->user()->can('students.import'), 403);

        return response()->streamDownload(static function (): void {
            echo "admission_no,first_name,middle_name,last_name,sex,date_of_birth,student_type,enrolled_on,village,parish,religion,previous_school,guardian_name,guardian_phone,guardian_relationship\r\n";
        }, 'students-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request, FindStudentDuplicates $duplicates): JsonResponse
    {
        abort_unless($request->user()->can('students.import'), 403);
        [$headers, $rows] = $this->readFile($request);
        $mapped = $this->mapRows($headers, $rows, $request->input('mapping', []));
        $seen = [];
        $preview = [];
        foreach ($mapped as $index => $item) {
            $validator = Validator::make($item, [
                'admission_no' => ['nullable', 'string', 'max:80'], 'first_name' => ['required', 'string', 'max:100'],
                'middle_name' => ['nullable', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
                'sex' => ['nullable', 'in:female,male,other'], 'date_of_birth' => ['nullable', 'date', 'before:today'],
                'student_type' => ['nullable', 'in:day,boarding'], 'enrolled_on' => ['nullable', 'date'],
                'village' => ['nullable', 'string', 'max:120'], 'parish' => ['nullable', 'string', 'max:120'],
                'religion' => ['nullable', 'string', 'max:120'], 'previous_school' => ['nullable', 'string', 'max:200'],
                'guardian_name' => ['nullable', 'string', 'max:200'], 'guardian_phone' => ['nullable', 'string', 'max:40'],
                'guardian_relationship' => ['nullable', 'string', 'max:80'],
            ]);
            $errors = $validator->errors()->toArray();
            $data = ($validator->passes() ? $validator->validated() : $item) + ['student_type' => $item['student_type'] ?: 'day'];
            if (! empty($data['guardian_phone'])) {
                try {
                    $data['guardian_phone'] = PhoneNumber::normalize((string) $data['guardian_phone']);
                } catch (ValidationException) {
                    $errors['guardian_phone'] = ['Enter a valid Uganda phone number.'];
                }
            }
            $warnings = [];
            if ($errors === []) {
                $key = mb_strtolower(trim($data['first_name']).'|'.trim($data['last_name']).'|'.($data['date_of_birth'] ?? '').'|'.($data['guardian_phone'] ?? ''));
                if (isset($seen[$key])) {
                    $warnings[] = 'This row repeats the same learner details as row '.$seen[$key].'.';
                }
                $seen[$key] = $index + 2;
                $matches = $duplicates->execute($data['first_name'], $data['middle_name'] ?? null, $data['last_name'], $data['date_of_birth'] ?? null, $data['guardian_phone'] ?? null);
                if ($matches->isNotEmpty()) {
                    $warnings[] = 'A similar learner record already exists. Check it before committing.';
                }
            }
            $preview[] = ['row' => $index + 2, 'data' => $data, 'errors' => $errors, 'warnings' => $warnings];
        }

        return response()->json(['data' => $preview, 'meta' => ['headers' => $headers, 'valid_rows' => count(array_filter($preview, fn ($row) => $row['errors'] === [])), 'invalid_rows' => count(array_filter($preview, fn ($row) => $row['errors'] !== [])), 'dry_run' => true]]);
    }

    public function commit(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('students.import'), 403);
        [$headers, $rows] = $this->readFile($request);
        $mapped = $this->mapRows($headers, $rows, $request->input('mapping', []));
        $valid = [];
        foreach ($mapped as $index => $item) {
            $validated = Validator::make($item, [
                'admission_no' => ['nullable', 'string', 'max:80'], 'first_name' => ['required', 'string', 'max:100'], 'middle_name' => ['nullable', 'string', 'max:100'],
                'last_name' => ['required', 'string', 'max:100'], 'sex' => ['nullable', 'in:female,male,other'], 'date_of_birth' => ['nullable', 'date', 'before:today'],
                'student_type' => ['nullable', 'in:day,boarding'], 'enrolled_on' => ['nullable', 'date'], 'village' => ['nullable', 'string', 'max:120'],
                'parish' => ['nullable', 'string', 'max:120'], 'religion' => ['nullable', 'string', 'max:120'], 'previous_school' => ['nullable', 'string', 'max:200'],
                'guardian_name' => ['nullable', 'string', 'max:200'], 'guardian_phone' => ['nullable', 'string', 'max:40'], 'guardian_relationship' => ['nullable', 'string', 'max:80'],
            ])->validate();
            if (! empty($validated['guardian_phone'])) {
                $validated['guardian_phone'] = PhoneNumber::normalize((string) $validated['guardian_phone']);
            }
            $valid[] = ['row' => $index + 2, 'data' => $validated + $item + ['student_type' => $item['student_type'] ?: 'day']];
        }
        abort_if($valid === [], 422, 'There are no valid learner rows to import.');
        $id = (string) Str::ulid();
        DB::table('student_import_batches')->insert(['id' => $id, 'school_id' => $request->user()->school_id, 'created_by' => $request->user()->id, 'status' => 'queued', 'rows' => json_encode($valid, JSON_THROW_ON_ERROR), 'total_rows' => count($valid), 'processed_rows' => 0, 'created_at' => now(), 'updated_at' => now()]);
        CommitStudentImport::dispatch($id);

        return response()->json(['data' => ['id' => $id, 'status' => 'queued', 'total_rows' => count($valid)], 'meta' => []], 202);
    }

    public function status(Request $request, string $id): JsonResponse
    {
        $batch = DB::table('student_import_batches')->where('id', $id)->where('school_id', $request->user()->school_id)->first();
        abort_if($batch === null, 404);

        return response()->json(['data' => ['id' => $batch->id, 'status' => $batch->status, 'total_rows' => $batch->total_rows, 'processed_rows' => $batch->processed_rows, 'report' => json_decode($batch->report ?? '[]', true)], 'meta' => []]);
    }

    public function report(Request $request, string $id): StreamedResponse
    {
        abort_unless($request->user()->can('students.import'), 403);
        $batch = DB::table('student_import_batches')->where('id', $id)->where('school_id', $request->user()->school_id)->first();
        abort_if($batch === null, 404);
        $rows = json_decode($batch->report ?? '[]', true) ?: [];

        return response()->streamDownload(static function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['row', 'status', 'admission_no', 'message']);
            foreach ($rows as $row) {
                fputcsv($stream, [$row['row'] ?? '', $row['status'] ?? '', $row['admission_no'] ?? '', $row['message'] ?? '']);
            }
            fclose($stream);
        }, 'student-import-'.$id.'-report.csv', ['Content-Type' => 'text/csv']);
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    private function readFile(Request $request): array
    {
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240']])['file'];
        $sheet = Excel::toArray(new StudentsSpreadsheetImport, $file)[0] ?? [];
        $headers = array_map(static fn ($value) => trim((string) $value), array_shift($sheet) ?? []);

        return [$headers, array_values(array_filter($sheet, static fn ($row) => array_filter($row, fn ($value) => $value !== null && $value !== '') !== []))];
    }

    /** @param list<string> $headers
     * @param  list<array<int, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function mapRows(array $headers, array $rows, mixed $mapping): array
    {
        $headersByKey = array_combine(array_map(static fn ($value) => Str::snake($value), $headers), $headers) ?: [];
        $mapping = is_array($mapping) ? $mapping : [];
        $items = [];
        foreach ($rows as $row) {
            $source = array_combine($headers, array_pad(array_slice($row, 0, count($headers)), count($headers), null)) ?: [];
            $item = [];
            foreach (['admission_no', 'first_name', 'middle_name', 'last_name', 'sex', 'date_of_birth', 'student_type', 'enrolled_on', 'village', 'parish', 'religion', 'previous_school', 'guardian_name', 'guardian_phone', 'guardian_relationship'] as $field) {
                $header = $mapping[$field] ?? ($headersByKey[$field] ?? null);
                $item[$field] = $header ? ($source[$header] ?? null) : null;
                if (is_string($item[$field])) {
                    $item[$field] = trim($item[$field]) ?: null;
                }
                if (in_array($field, ['date_of_birth', 'enrolled_on'], true) && is_numeric($item[$field])) {
                    try {
                        $item[$field] = Date::excelToDateTimeObject((float) $item[$field])->format('Y-m-d');
                    } catch (\Throwable) { /* Validation below will report the invalid date. */
                    }
                }
            }
            $items[] = $item;
        }

        return $items;
    }
}

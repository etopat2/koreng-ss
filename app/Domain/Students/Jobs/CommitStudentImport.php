<?php

declare(strict_types=1);

namespace App\Domain\Students\Jobs;

use App\Domain\Students\Actions\AssignAdmissionNumber;
use App\Domain\Students\Models\Guardian;
use App\Domain\Students\Models\Student;
use App\Support\Identity\PhoneNumber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class CommitStudentImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly string $batchId) {}

    public function handle(): void
    {
        $batch = DB::table('student_import_batches')->where('id', $this->batchId)->first();
        if (! $batch || $batch->status === 'completed') {
            return;
        }
        DB::table('student_import_batches')->where('id', $this->batchId)->update(['status' => 'processing', 'updated_at' => now()]);
        $rows = json_decode($batch->rows, true, flags: JSON_THROW_ON_ERROR);
        $report = json_decode($batch->report ?? '[]', true) ?: [];
        $processed = (int) $batch->processed_rows;
        foreach (array_slice($rows, $processed) as $entry) {
            $row = $entry['data'];
            try {
                DB::transaction(function () use ($row, $batch, &$report, $entry): void {
                    $student = ! empty($row['admission_no'])
                        ? Student::query()->firstOrNew(['admission_no' => $row['admission_no']])
                        : Student::query()->whereRaw('LOWER(first_name) = ?', [mb_strtolower($row['first_name'])])->whereRaw('LOWER(last_name) = ?', [mb_strtolower($row['last_name'])])->whereDate('date_of_birth', $row['date_of_birth'])->first() ?? new Student;
                    $isNew = ! $student->exists;
                    $student->fill(array_intersect_key($row, array_flip(['admission_no', 'first_name', 'middle_name', 'last_name', 'sex', 'date_of_birth', 'village', 'parish', 'religion', 'previous_school', 'student_type', 'enrolled_on'])));
                    if ($isNew) {
                        $student->setAttribute('school_id', $batch->school_id);
                    }
                    $student->save();
                    if (! empty($row['guardian_name']) || ! empty($row['guardian_phone'])) {
                        $phone = empty($row['guardian_phone']) ? null : PhoneNumber::normalize((string) $row['guardian_phone']);
                        $guardian = $phone ? Guardian::query()->firstOrCreate(['phone' => $phone], ['first_name' => $row['guardian_name'] ?: 'Guardian']) : Guardian::query()->create(['first_name' => $row['guardian_name'] ?: 'Guardian']);
                        DB::table('student_guardians')->updateOrInsert(['school_id' => $batch->school_id, 'student_id' => $student->id, 'guardian_id' => $guardian->id], ['relationship' => $row['guardian_relationship'] ?? null, 'primary_contact' => true, 'sponsor' => false, 'emergency_contact' => true, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
                    }
                    if ($student->admission_no === null) {
                        app(AssignAdmissionNumber::class)->execute($student);
                    }
                    $report[] = ['row' => $entry['row'], 'status' => $isNew ? 'created' : 'updated', 'admission_no' => $student->fresh()->admission_no];
                });
            } catch (Throwable $exception) {
                report($exception);
                $report[] = ['row' => $entry['row'], 'status' => 'error', 'message' => 'This row could not be saved. Check the student and guardian details.'];
            }
            $processed++;
            DB::table('student_import_batches')->where('id', $this->batchId)->update(['processed_rows' => $processed, 'report' => json_encode($report, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }
        DB::table('student_import_batches')->where('id', $this->batchId)->update(['status' => 'completed', 'updated_at' => now()]);
    }
}

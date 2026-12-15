<?php

declare(strict_types=1);

namespace App\Domain\Students\Actions;

use App\Domain\Students\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssignAdmissionNumber
{
    public function execute(Student $student): string
    {
        if ($student->admission_no !== null) {
            return $student->admission_no;
        }

        return DB::transaction(function () use ($student): string {
            $year = (int) now()->format('y');
            $schoolId = $student->school_id;
            $counter = DB::table('admission_number_counters')->where('school_id', $schoolId)->where('year', $year)->lockForUpdate()->first();
            if ($counter === null) {
                DB::table('admission_number_counters')->insert([
                    'id' => (string) str()->ulid(), 'school_id' => $schoolId, 'year' => $year, 'last_sequence' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $counter = DB::table('admission_number_counters')->where('school_id', $schoolId)->where('year', $year)->lockForUpdate()->first();
            }
            $sequence = (int) $counter->last_sequence + 1;
            DB::table('admission_number_counters')->where('id', $counter->id)->update(['last_sequence' => $sequence, 'updated_at' => now()]);
            $format = (string) setting('students.admission_format', 'KSS/{YY}/{SEQ:4}');
            $number = str_replace(['{YY}', '{SEQ:4}', '{SEQ:5}', '{SEQ}'], [(string) $year, str_pad((string) $sequence, 4, '0', STR_PAD_LEFT), str_pad((string) $sequence, 5, '0', STR_PAD_LEFT), (string) $sequence], $format);
            if (str_contains($number, '{')) {
                throw ValidationException::withMessages(['admission_format' => 'The admission number format contains an unsupported placeholder.']);
            }

            $student->forceFill(['admission_no' => $number, 'provisional_ref' => null, 'version' => $student->version + 1])->save();

            return $number;
        }, 3);
    }
}

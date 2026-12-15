<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Actions;

use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Admissions\Models\AdmissionIntake;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateAdmissionApplication
{
    /** @param array<string, mixed> $data */
    public function execute(AdmissionIntake $intake, array $data, bool $walkIn = false, ?string $recordId = null): AdmissionApplication
    {
        return DB::transaction(function () use ($intake, $data, $walkIn, $recordId): AdmissionApplication {
            $id = $recordId ?? (string) Str::ulid();
            $data['application_no'] = 'KSS-'.substr((string) $intake->year, -2).'-'.Str::upper(substr($id, -8));
            $data['status'] = 'received';
            $data['is_walk_in'] = $walkIn;
            $data['custom_data'] = $data['custom_data'] ?? [];
            $application = new AdmissionApplication($data);
            $application->id = $id;
            $application->school_id = $intake->school_id;
            $application->intake_id = $intake->id;
            $application->save();
            $sameApplication = AdmissionApplication::query()->whereKeyNot($application->id)->where('guardian_phone', $application->guardian_phone)->whereRaw('LOWER(first_name) = ?', [mb_strtolower($application->first_name)])->whereRaw('LOWER(last_name) = ?', [mb_strtolower($application->last_name)])->when($application->date_of_birth, fn ($query) => $query->whereDate('date_of_birth', $application->date_of_birth))->exists();
            $sameStudent = DB::table('students')->where('school_id', $application->school_id)->whereRaw('LOWER(first_name) = ?', [mb_strtolower($application->first_name)])->whereRaw('LOWER(last_name) = ?', [mb_strtolower($application->last_name)])->when($application->date_of_birth, fn ($query) => $query->whereDate('date_of_birth', $application->date_of_birth))->whereExists(fn ($query) => $query->selectRaw('1')->from('student_guardians')->join('guardians', 'guardians.id', '=', 'student_guardians.guardian_id')->whereColumn('student_guardians.student_id', 'students.id')->where('guardians.phone', $application->guardian_phone))->exists();
            if ($sameApplication || $sameStudent) {
                $application->setAttribute('possible_duplicate', true)->save();
            }

            return $application;
        });
    }
}

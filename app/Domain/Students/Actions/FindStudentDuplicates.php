<?php

declare(strict_types=1);

namespace App\Domain\Students\Actions;

use App\Domain\Students\Models\Student;
use Illuminate\Database\Eloquent\Collection;

final class FindStudentDuplicates
{
    /** @return Collection<int, Student> */
    public function execute(string $firstName, ?string $middleName, string $lastName, ?string $dateOfBirth, ?string $phone = null): Collection
    {
        $query = Student::query()->whereRaw('LOWER(first_name) = ?', [mb_strtolower(trim($firstName))])
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower(trim($lastName))]);
        if ($dateOfBirth !== null && trim($dateOfBirth) !== '') {
            $query->whereDate('date_of_birth', $dateOfBirth);
        }
        if ($middleName !== null && trim($middleName) !== '') {
            $query->whereRaw('LOWER(COALESCE(middle_name, "")) = ?', [mb_strtolower(trim($middleName))]);
        }
        if ($phone !== null && trim($phone) !== '') {
            $query->whereHas('guardians', fn ($guardians) => $guardians->where('phone', trim($phone))->orWhere('whatsapp_phone', trim($phone)));
        }

        return $query->limit(20)->get();
    }
}

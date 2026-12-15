<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Admissions\Models\AdmissionIntake;
use App\Models\School;
use Illuminate\View\View;

class AdmissionsPublicController
{
    public function form(): View
    {
        return view('public.apply', [
            'intakes' => AdmissionIntake::query()->where('school_id', School::currentId())->where('published', true)->where(fn ($q) => $q->whereNull('opens_on')->orWhere('opens_on', '<=', today()))->where(fn ($q) => $q->whereNull('closes_on')->orWhere('closes_on', '>=', today()))->orderBy('year')->get(),
            'fields' => setting('workflows.student_application_form', []),
        ]);
    }

    public function track(): View
    {
        return view('public.admission-track');
    }
}

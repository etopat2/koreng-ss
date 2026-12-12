<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Club;
use App\Models\ColourSet;
use App\Models\House;
use App\Models\Level;
use App\Models\School;
use App\Models\Stream;
use App\Models\Subject;
use App\Models\SubjectCombination;
use App\Models\Term;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        if (! School::current()) {
            return;
        }

        foreach (range(1, 6) as $number) {
            $code = 'S'.$number;
            $level = Level::query()->firstOrCreate(['code' => $code], [
                'name' => 'Senior '.$number,
                'stage' => $number < 5 ? 'O' : 'A',
                'active' => $number < 5,
                'sort_order' => $number,
            ]);
            foreach (['A', 'B'] as $stream) {
                Stream::query()->firstOrCreate(['level_id' => $level->id, 'name' => $stream], ['code' => $code.$stream]);
            }
        }

        $subjects = [
            ['ENG', 'English', 'compulsory', ['S1', 'S2', 'S3', 'S4']], ['MTC', 'Mathematics', 'compulsory', ['S1', 'S2', 'S3', 'S4']],
            ['PHY', 'Physics', 'compulsory', ['S1', 'S2', 'S3', 'S4']], ['CHE', 'Chemistry', 'compulsory', ['S1', 'S2', 'S3', 'S4']],
            ['BIO', 'Biology', 'compulsory', ['S1', 'S2', 'S3', 'S4']], ['GEO', 'Geography', 'compulsory', ['S1', 'S2', 'S3', 'S4']],
            ['HPE', 'History and Political Education', 'compulsory', ['S1', 'S2', 'S3', 'S4']], ['CRE', 'Christian Religious Education', 'elective', ['S1', 'S2', 'S3', 'S4']],
            ['IRE', 'Islamic Religious Education', 'elective', ['S1', 'S2', 'S3', 'S4']], ['ENT', 'Entrepreneurship Education', 'compulsory', ['S1', 'S2', 'S3', 'S4']],
            ['KIS', 'Kiswahili', 'elective', ['S1', 'S2', 'S3', 'S4']], ['AGR', 'Agriculture', 'elective', ['S1', 'S2', 'S3', 'S4']],
            ['ICT', 'Information and Communication Technology', 'elective', ['S1', 'S2', 'S3', 'S4']], ['PE', 'Physical Education', 'compulsory', ['S1', 'S2', 'S3', 'S4']],
            ['ART', 'Art and Design', 'elective', ['S1', 'S2', 'S3', 'S4']], ['LUG', 'Luganda', 'optional', ['S1', 'S2', 'S3', 'S4']],
            ['ATE', 'Ateso', 'optional', ['S1', 'S2', 'S3', 'S4']],
        ];
        foreach ($subjects as [$code,$name,$type,$levels]) {
            Subject::query()->firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'level_availability' => $levels]);
        }

        foreach (['MTC', 'PHY', 'CHE', 'BIO', 'GEO', 'HPE'] as $code) {
            $subject = Subject::query()->where('code', $code)->first();
            if ($subject) {
                $availability = array_values(array_unique([...($subject->level_availability ?? []), 'S5', 'S6']));
                if ($subject->level_availability !== $availability || $subject->a_level_kind !== 'principal') {
                    $subject->update(['level_availability' => $availability, 'a_level_kind' => 'principal']);
                }
            }
        }
        foreach ([['GP', 'General Paper'], ['S-ICT', 'Subsidiary ICT'], ['S-MTC', 'Subsidiary Mathematics']] as [$code, $name]) {
            Subject::query()->firstOrCreate(['code' => $code], [
                'name' => $name,
                'type' => 'compulsory',
                'level_availability' => ['S5', 'S6'],
                'a_level_kind' => 'subsidiary',
            ]);
        }

        foreach ([['PCM', 'Physics, Chemistry, Mathematics', ['PHY', 'CHE', 'MTC']], ['BCG', 'Biology, Chemistry, Geography', ['BIO', 'CHE', 'GEO']]] as [$code,$name,$subjects]) {
            SubjectCombination::query()->firstOrCreate(['code' => $code], ['name' => $name, 'subjects' => $subjects]);
        }

        $year = AcademicYear::query()->firstOrCreate(['name' => (string) now()->year], ['starts_on' => now()->startOfYear()->toDateString(), 'ends_on' => now()->endOfYear()->toDateString(), 'active' => true]);
        foreach ([1, 2, 3] as $number) {
            Term::query()->firstOrCreate(['academic_year_id' => $year->id, 'number' => $number], ['name' => 'Term '.$number]);
        }

        foreach (['class', 'house', 'club', 'sport', 'other'] as $kind) {
            ColourSet::query()->firstOrCreate(['kind' => $kind, 'name' => ucfirst($kind)]);
        }
        House::query()->firstOrCreate(['name' => 'House 1']);
        Club::query()->firstOrCreate(['name' => 'School Club']);
    }
}

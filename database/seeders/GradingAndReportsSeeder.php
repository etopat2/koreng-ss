<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AggregationRule;
use App\Models\GradingBand;
use App\Models\GradingScheme;
use App\Models\ReportFormat;
use App\Models\School;
use Illuminate\Database\Seeder;

class GradingAndReportsSeeder extends Seeder
{
    public function run(): void
    {
        if (! School::current()) {
            return;
        }
        $schemes = [
            ['G1', 'O-Level 9-point (D1-F9)', 'Legacy UCE style', ['aggregate_best_subjects' => 8, 'division_defaults' => ['I' => [8, 32], 'II' => [33, 45], 'III' => [46, 58], 'IV' => [59, 72], 'U' => [73, null]]]],
            ['G2', 'Lower Secondary Curriculum A-E', 'Competency-based lower secondary', ['ca_weight' => 20, 'exam_weight' => 80, 'competency_scale' => ['3' => 'Outstanding', '2' => 'Moderate', '1' => 'Basic']]],
            ['G3', 'A-Level UACE points', 'Principal and subsidiary subject points', ['principal_points' => ['A' => 6, 'B' => 5, 'C' => 4, 'D' => 3, 'E' => 2, 'O' => 1, 'F' => 0], 'subsidiary_points' => ['pass' => 1, 'fail' => 0], 'default_max_points' => 20]],
        ];
        $bands = [
            'G1' => [['D1', 80, 100, 1, 'Excellent'], ['D2', 75, 79, 2, 'Very good'], ['C3', 70, 74, 3, 'Very good'], ['C4', 65, 69, 4, 'Good'], ['C5', 60, 64, 5, 'Good'], ['C6', 55, 59, 6, 'Satisfactory'], ['P7', 50, 54, 7, 'Pass'], ['P8', 45, 49, 8, 'Weak'], ['F9', 0, 44, 9, 'Needs support']],
            'G2' => [['A', 80, 100, null, 'Outstanding'], ['B', 70, 79, null, 'Very good'], ['C', 60, 69, null, 'Good'], ['D', 50, 59, null, 'Satisfactory'], ['E', 0, 49, null, 'Needs support']],
            'G3' => [['A', 80, 100, 6, 'Excellent'], ['B', 70, 79, 5, 'Very good'], ['C', 60, 69, 4, 'Good'], ['D', 50, 59, 3, 'Satisfactory'], ['E', 45, 49, 2, 'Pass'], ['O', 40, 44, 1, 'Subsidiary pass'], ['F', 0, 39, 0, 'Fail']],
        ];
        foreach ($schemes as [$code,$name,$description,$configuration]) {
            $scheme = GradingScheme::query()->firstOrCreate(['code' => $code], ['name' => $name, 'description' => $description, 'configuration' => $configuration]);
            foreach ($bands[$code] as $order => [$bandCode,$minimum,$maximum,$points,$label]) {
                GradingBand::query()->firstOrCreate(['grading_scheme_id' => $scheme->id, 'code' => $bandCode], ['label' => $label, 'minimum' => $minimum, 'maximum' => $maximum, 'points' => $points, 'descriptor' => $label, 'sort_order' => $order]);
            }
            $rule = $code === 'G1' ? ['best_subjects' => 8, 'compulsory_subjects' => []] : ($code === 'G2' ? ['ca_weight' => 20, 'exam_weight' => 80, 'rounding' => 'nearest'] : ['principal_subjects' => 3, 'subsidiary_subjects' => 2]);
            AggregationRule::query()->firstOrCreate(['grading_scheme_id' => $scheme->id, 'code' => 'default'], ['configuration' => $rule]);
        }

        $formats = [
            ['R1', 'Classic Term Report', 'One-page term report with learner, subjects, attendance and comments.', ['paper' => 'A4', 'orientation' => 'portrait', 'sections' => ['learner', 'subjects', 'attendance', 'comments', 'signatures', 'qr']]],
            ['R2', 'UNEB-Style O-Level Report', 'Scores, grades, points, aggregate and division.', ['paper' => 'A4', 'orientation' => 'portrait', 'sections' => ['scores', 'grades', 'points', 'aggregate', 'division', 'comments']]],
            ['R3', 'Competency-Based Lower Secondary Report', 'Subject descriptors, projects, skills and reflections.', ['paper' => 'A4', 'orientation' => 'portrait', 'sections' => ['subject_grades', 'projects', 'skills', 'values', 'reflections', 'comments']]],
            ['R4', 'Compact Progress Report', 'Compact progress view for mid-term or weekly meetings.', ['paper' => 'A5', 'orientation' => 'landscape', 'sections' => ['assessments', 'trends', 'attendance', 'comment']]],
        ];
        foreach ($formats as [$code,$name,$description,$configuration]) {
            ReportFormat::query()->firstOrCreate(['code' => $code], ['name' => $name, 'description' => $description, 'configuration' => $configuration]);
        }
    }
}

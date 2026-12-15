<?php

declare(strict_types=1);

namespace App\Support\Identity;

final class Permissions
{
    /** @return array<string, list<string>> */
    public static function registry(): array
    {
        return [
            'settings' => ['settings.view', 'settings.manage'], 'users' => ['users.view', 'users.manage', 'users.import'],
            'audit' => ['audit.view'], 'cms' => ['cms.view', 'cms.edit', 'cms.publish'],
            'admissions' => ['admissions.view', 'admissions.manage', 'admissions.review', 'admissions.approve'], 'recruitment' => ['recruitment.view', 'recruitment.manage'],
            'students' => ['students.view', 'students.manage', 'students.import', 'students.sensitive.view'], 'staff' => ['staff.view', 'staff.manage'],
            'academics' => ['academics.view', 'academics.manage'], 'assessment' => ['assessment.view', 'assessment.manage'],
            'marks' => ['marks.view', 'marks.enter', 'marks.approve', 'marks.unlock'],
            'fees' => ['fees.view', 'fees.record', 'fees.manage', 'fees.reverse'], 'reports' => ['reports.view', 'reports.export'],
            'learning' => ['learning.view', 'learning.manage'],
            'library' => ['library.manage'], 'health' => ['health.manage'], 'boarding' => ['boarding.manage'],
            'inventory' => ['inventory.manage'], 'transport' => ['transport.manage'], 'alumni' => ['alumni.manage'],
            'donations' => ['donations.view', 'donations.manage'], 'communication' => ['sms.manage'],
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_merge(...array_values(self::registry()));
    }
}

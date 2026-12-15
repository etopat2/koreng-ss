<?php

declare(strict_types=1);

namespace App\Domain\Students\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

class StudentsSpreadsheetImport implements ToArray
{
    public function array(array $array): void {}
}

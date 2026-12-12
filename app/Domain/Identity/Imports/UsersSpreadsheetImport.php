<?php

declare(strict_types=1);

namespace App\Domain\Identity\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

class UsersSpreadsheetImport implements ToArray
{
    /** @param array<int, array<int, mixed>> $array */
    public function array(array $array): void {}
}

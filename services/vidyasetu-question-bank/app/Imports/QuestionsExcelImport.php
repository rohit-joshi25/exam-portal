<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionsExcelImport implements ToModel, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    private QuestionsImport $mapper;

    public function __construct(protected object $admin, protected int $maxRows = 2000)
    {
        $this->mapper = new QuestionsImport($admin, $maxRows);
    }

    public function model(array $row)
    {
        $this->mapper->assertWithinRowLimit();

        $beforeImported = $this->mapper->imported;
        $beforeSkipped = $this->mapper->skipped;

        $question = $this->mapper->mapRow($row);

        $this->imported += $this->mapper->imported - $beforeImported;
        $this->skipped += $this->mapper->skipped - $beforeSkipped;

        return $question;
    }
}

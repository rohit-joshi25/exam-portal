<?php

namespace App\Imports;

use App\Models\Question;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionsExcelImport implements ToModel, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    private QuestionsImport $mapper;

    public function __construct(protected object $admin)
    {
        $this->mapper = new QuestionsImport($admin);
    }

    public function model(array $row)
    {
        $beforeImported = $this->mapper->imported;
        $beforeSkipped = $this->mapper->skipped;

        $question = $this->mapper->mapRow($row);

        $this->imported += $this->mapper->imported - $beforeImported;
        $this->skipped += $this->mapper->skipped - $beforeSkipped;

        return $question;
    }
}

<?php

namespace App\Imports;

use App\Models\Topic;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TopicsImport implements ToCollection, WithHeadingRow
{
    protected $chapter_id;
    public $created = 0;
    public $errors = [];

    public function __construct($chapter_id)
    {
        $this->chapter_id = $chapter_id;
    }

    public function collection(Collection $rows)
    {
        $rowNumber = 1;
        foreach ($rows as $row) {
            $rowNumber++;
            $title = isset($row['title']) ? trim($row['title']) : null;
            $description = isset($row['description']) ? trim($row['description']) : null;
            $pdf_filename = isset($row['pdf_filename']) ? trim($row['pdf_filename']) : null;

            if (empty($title)) {
                $this->errors[] = "Row {$rowNumber}: title is required";
                continue;
            }

            $topic = new Topic();
            $topic->chapter_id = $this->chapter_id;
            $topic->title = $title;
            $topic->description = $description;

            if ($pdf_filename) {
                $pdf_path = public_path('manual_storage/topic/' . $pdf_filename);
                if (file_exists($pdf_path)) {
                    $topic->pdf = 'topic/' . $pdf_filename;
                } else {
                    $this->errors[] = "Row {$rowNumber}: PDF file not found on server - {$pdf_filename}";
                }
            }

            try {
                $topic->save();
                $this->created++;
            } catch (\Exception $e) {
                $this->errors[] = "Row {$rowNumber}: failed to save ({$e->getMessage()})";
            }
        }
    }

    public function getResults()
    {
        return ['created' => $this->created, 'errors' => $this->errors];
    }
}

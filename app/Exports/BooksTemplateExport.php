<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BooksTemplateExport implements FromArray, WithHeadings
{
    public function array(): array
    {
        return [
            ['9780141439518', 'Sample Book', 'Jane Author', '299.00', '10', 'Fiction', 'Optional description'],
        ];
    }

    public function headings(): array
    {
        return ['isbn', 'title', 'author', 'price', 'stock', 'category', 'description'];
    }
}

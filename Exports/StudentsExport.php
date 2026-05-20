<?php

namespace App\Exports;

use App\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use Carbon\Carbon;

class StudentsExport implements FromCollection,WithHeadings,WithMapping,WithEvents
{
    use RegistersEventListeners;

    public function collection()
    {
        return Student::all();
    }

    public function headings(): array
    {
        return [
            'Name',
            'Contact',
            'Email',
            'DOB',
            'Gender',
            'Address',
            'State',
            'City',
            'Registration Number',
            'Status',
            'Added Date',
        ];
    }

    public function map($student): array
    {
       
        return [
            $student->name,
            $student->contact,
            $student->email,
            $student->dob,
            $student->gender,
            $student->address,
            $student->state->name ?? '-',
            $student->city->name ?? '-',
            $student->registration_number,
            $student->status,
            carbon::parse($student->created_at),
        ];
    }
    
   public static function afterSheet(AfterSheet $event)
    {
        $event->sheet->getDelegate()->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4);
    }
    
    

}
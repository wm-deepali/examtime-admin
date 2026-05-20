<?php

namespace App\Exports;

use App\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentserrorExport implements FromCollection, WithHeadings
{
    protected $error;
    function __construct($error) {
        $this->errordata=$error;
    }
    use Exportable;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        for($i=0;$i<count($this->errordata);$i++){
            $data[$i]=array(
                'row'=>$this->errordata[$i]['row'],
                'attribute'=>$this->errordata[$i]['attribute'],
                'error'=>$this->errordata[$i]['error'][0],
                'value'=>$this->errordata[$i]['value'][$this->errordata[$i]['attribute']],
            );
        }
        return collect($data);
    }

    public function headings(): array
    {
        return [
            'Row Number',
            'Field',
            'Error Encountered',
            'Inserted Value',
        ];
    }
}

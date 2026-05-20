<?php

namespace App\Imports;

use App\Student;
use App\Studentpackage;
use App\Studentpackagedetail;
use App\Testpackage;
use App\TestSeries;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\Importable;

class StudentsImport implements ToModel,WithValidation, WithHeadingRow , SkipsOnFailure
{
    protected $data;
    function __construct($data) {
        
    }

    use Importable, SkipsFailures;
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */

    public function model(array $row)
    {
        while(true) {
            $registration_number = 'SRN-'.random_int(1000000, 9999999);
            if (!Student::where('registration_number',$registration_number)->exists()) {
                break;
            }
        }
        $get_name = mb_substr(str_replace(' ', '', $row['name']), 0, 5);
        $get_contact = mb_substr($row['contact'],-5);
        $student = array(
            'name' => $row['name'],
            'contact' => $row['contact'],
            'email' => $row['email'],
            'gender' => $row['gender'],
            'address' => $row['address'],
            'password' => Hash::make($row['password']),
            'registration_number' => $registration_number,
            'referral_code' => $get_name.$get_contact,
            'wallet_amount' => 0,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        );
        $student = Student::create($student);
        return $student;
    }

    public function batchSize(): int
    {
        return 200;
    }

    public function chunkSize(): int
    {
        return 200;
    }
    public function rules(): array
    {
        return [
            'name' => 'required|max:255',
            'contact' => 'required|digits:10|unique:students',
            'email' => 'required|email|unique:students',
            'gender' => [
                'required',
                Rule::in(['male','female']),
            ],
            'address' => 'required',
            'password' => 'required',
        ];
    }
}

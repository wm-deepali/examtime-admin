<?php

namespace App\Imports;

use App\Question;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\Importable;

//SkipsOnFailure,
class QuestionsImport implements ToModel, WithHeadingRow, WithBatchInserts,WithChunkReading,WithValidation
{
    private $rows = 0;
    protected $data;
    private $saveRowCount = 0;
    private $successCount = 0;
    private $pendingCount = 0;
    private $rejectedCount = 0;
    private $successdata = [];
    private $pendingdata = [];
    private $rejecteddata = [];
    function __construct($data) {
        $this->exam_type = $data['exam_type'];
        $this->competitive_commission_id = $data['competitive_commission_id'];
        $this->exam_category_id = $data['exam_category_id'];
        $this->competitive_topic_id = $data['competitive_topic_id'];
        $this->board_id = $data['board_id'];
        $this->grade_id = $data['grade_id'];
        $this->university_id = $data['university_id'];
        $this->course_id = $data['course_id'];
        $this->semester_id = $data['semester_id'];
        $this->subject_id = $data['subject_id'];
        $this->topic_id = $data['topic_id'];
        $this->has_year = $data['has_year'];
        $this->year = $data['year'];
        $this->question_type = $data['question_type'];
        $this->test_level_id = $data['test_level_id'];
        $this->status = $data['status'];
        $this->language = $data['language'];
        $this->passage_question_type = $data['passage_question_type'];
        $this->teacher_id = $data['teacher_id'];
        $this->marked_for_approval = $data['marked_for_approval'];
        $this->is_approved = $data['is_approved'];
        $this->approval_date = $data['approval_date'];
        $this->payment_status = $data['payment_status'];
    }

    use Importable, SkipsFailures;

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        
        ++$this->rows;
        if($this->isquesNull($row))
        {
            $this->saveRowCount++;
            $questions=([
                'exam_type' => $this->exam_type,
                'competitive_commission_id' => $this->competitive_commission_id,
                'exam_category_id' => $this->exam_category_id,
                'competitive_topic_id' => $this->competitive_topic_id,
                'board_id' => $this->board_id,
                'grade_id' => $this->grade_id,
                'university_id' => $this->university_id,
                'course_id' => $this->course_id,
                'semester_id' => $this->semester_id,
                'subject_id' => $this->subject_id,
                'topic_id' => $this->topic_id,
                'has_year' => $this->has_year,
                'year' => $this->year,
                'question_type' => $this->question_type,
                'test_level_id' => $this->test_level_id,
                'status' => $this->status,
                'language' => $this->language,
                'question' => $row['question'],
                'solution' => $row['solution'] ?? Null,
                'has_solution' => $row['solution'] ? 'yes':'no',
                'instruction' => $row['instruction'] ?? Null,
                'has_instruction' => $row['instruction'] ? 'yes':'no',
                'passage_question_type' => $this->passage_question_type,
                'teacher_id' => $this->teacher_id,
                'marked_for_approval' => $this->marked_for_approval,
                'is_approved' => $this->is_approved,
                'approval_date' => $this->approval_date,
                'payment_status' => $this->payment_status,
            ]);
            //dd($row);
        
            if($this->question_type == 'multiple_choice' || $this->question_type == 'multiple_answer'){
                $questions['option_a'] = $row['option_a'];
                $questions['option_b'] = $row['option_b'];
                $questions['option_c'] = $row['option_c'];
                $questions['option_d'] = $row['option_d'];
                $questions['option_e'] = $row['option_e'] ?? Null;
                $questions['has_option_e'] = $row['option_e'] ? 'yes':'no';
                $questions['answer'] = strtoupper($row['answer']);
            }
            if($this->question_type == 'digit_numeric' || $this->question_type == 'true_false' || $this->question_type == 'fill_in_the_blank') {
                $questions['answer'] = strtoupper($row['answer']);
            }
    
            if($this->question_type == 'practical_assignment' || $this->question_type == 'reasoning_subjective') {
                $questions['answer_format'] = $row['answer_format'];
            }
            if ($this->isValid($row)) {
                $this->successCount++;
                $this->successdata[] = $questions;
                return new Question($questions);
            } else {
                $this->rejectedCount++;
                $questions['reason'] = "Already Exists Question.";
                $this->rejecteddata[] = $questions;
                return null;
            }
        }
        // return new Question($questions);
    }

    public function batchSize(): int
    {
        return 200;
    }

    public function chunkSize(): int
    {
        return 200;
    }

    public function getRowCount(): int
    {
        return $this->rows;
    }
    public function getSuccessCount()
    {
        return $this->successCount;
    }

    public function getPendingCount()
    {
        return $this->pendingCount;
    }

    public function getRejectedCount()
    {
        return $this->rejectedCount;
    }
    
    public function getsaveRowCount()
    {
        return $this->saveRowCount;
    }
    
    public function getSuccessData()
    {
        return $this->successdata;
    }

    public function getPendingData()
    {
        return $this->pendingdata;
    }

    public function getRejectedData()
    {
        return $this->rejecteddata;
    }
    public function isquesNull($row)
    {
        if($row['question'] !='')
        {
            return true;
        }
        else
        {
            return false;
        }
        
    }
    private function isValid($row)
    {
      $que =   Question::where('question',$row['question'])->first();
        if($que){
            return false;
        }else{
            return true;
        }
    }
    public function rules(): array
    {
        return [
            //'question' => 'required',
        ];
    }
}

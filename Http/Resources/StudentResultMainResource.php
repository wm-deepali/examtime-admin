<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
class StudentResultMainResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        
        $start = $this->student_test->start_time ?? NULL;
        $end   = $this->student_test->end_time ?? NULL;
        
        if ($start && $end) {
            $start = Carbon::parse($start);
            $end   = Carbon::parse($end);
            $totalTime = $start->diff($end)->format('%H:%I:%S');
        } else {
            $totalTime = null; // or "00:00:00" if you prefer
        }
        
        
         $labels = [
            'digit_numeric'                 => 'Digit Numeric',
            'mca'                           => 'MCA',
            'mcq'                           => 'MCQ',
            'passage'                       => 'Passage',
            'fill_in_the_blanks'            => 'Fill in tha blanks',
            'true_false'                    => 'True/False',
            'reasoning'                    => 'Reasoning/Subjective',
        ];
        
        $values = [
            'digit_numeric'                 => $this->student_test->number_of_questions_digit_numeric,
            'mca'                           => $this->student_test->number_of_questions_mca,
            'mcq'                           => $this->student_test->number_of_questions_mcq,
            'passage'                       => $this->student_test->number_of_questions_passage,
            'fill_in_the_blanks'            => $this->student_test->number_of_questions_fill_in_the_blank,
            'true_false'                    => $this->student_test->number_of_questions_true_false,
            'reasoning'                     => $this->student_test->number_of_questions_reasoning,
        ];
        
        // Get active labels in one compact loop
        $active = [];
        foreach ($values as $key => $val) {
            if ($val > 0) $active[] = $labels[$key];
        }
        
        // Paper type
        $paper_type = count($active) > 1
            ? "Combined"
            : (count($active) === 1 ? $active[0] : "N/A");
        

       
       $resStatusArr = array('not_available' => 'not_available', 'pending'=>'Pending', 'under_review'=>'Under Review', 'generated'=>'Generated');
       
       
         $correctTotal = $this->student_test->student_test_details
            ->filter(function ($detail) {
                return in_array($detail->answer_status, ['correct', 'partially_correct']);
            })
            ->sum('marks');
        
        
        $negative_marks =
            ($this->student_test->negative_marks_per_question_mcq > 0 ? $this->student_test->negative_marks_per_question_mcq : null) ??
            ($this->student_test->negative_marks_per_question_mca > 0 ? $this->student_test->negative_marks_per_question_mcq : null) ??
            ($this->student_test->negative_marks_per_question_digit_numeric > 0 ? $this->student_test->negative_marks_per_question_digit_numeric : null) ??
            ($this->student_test->negative_marks_per_question_passage > 0 ? $this->student_test->negative_marks_per_question_passage : null) ??
            ($this->student_test->negative_marks_per_question_reasoning > 0 ? $this->student_test->negative_marks_per_question_reasoning : null) ??
            ($this->student_test->negative_marks_per_question_true_false > 0 ? $this->student_test->negative_marks_per_question_true_false : null) ??
            ($this->student_test->negative_marks_per_question_fill_in_the_blank > 0 ? $this->student_test->negative_marks_per_question_fill_in_the_blank : null) ??
            0;
        
        
        
        $incorrectTotal = $this->student_test->student_test_details->where('answer_status', 'incorrect')->count() * $negative_marks;
       
       
        $fmarks = $correctTotal - $incorrectTotal;
        $totalMarks = $this->student_test->total_marks ?? 1; // avoid division by zero
        
        $percentage = max(0, ($fmarks / $totalMarks) * 100); // not negative
        $percentage = round($percentage, 2); // optional: round to 2 decimals
        
        $grading = [
             ['min' => 0, 'max' => 34.99, 'label' => 'Fail'],
            ['min' => 35, 'max' => 39.99, 'label' => 'Poor'],
            ['min' => 40, 'max' => 59.99, 'label' => 'Average'],
            ['min' => 60, 'max' => 79.99, 'label' => 'Good'],
            ['min' => 80, 'max' => 100, 'label' => 'Excellent'],
        ];
        $result_info = 'Pending'; // default

        foreach ($grading as $grade) {
            if ($percentage >= $grade['min'] && $percentage <= $grade['max']) {
                $resultLabel = $grade['label'];
                break;
            }
        }
        
        if($this->student_test->result_status == "generated" && $this->student_test->result_generated_date !="")
       {
           $result_info = $resultLabel;
       }
       

        $incorrect = $this->student_test->student_test_details->where('answer_status', 'incorrect')->where('status', 'attempted')->count() ?? 0;
        $correct = $this->student_test->student_test_details->where('answer_status', 'correct')->where('status', 'attempted')->count() ?? 0;
        $pending_count = $this->student_test->student_test_details->where('status', 'attempted')->where('answer_status', 'pending')->count() ?? 0;
        $partCorrect = $this->student_test->student_test_details->where('answer_status', 'partially_correct')->where('status', 'attempted')->count() ?? 0;
        $attempted = $this->student_test->student_test_details->where('status', 'attempted')->count() ?? 0;
        $total = $this->student_test->student_test_details->count() ?? 0;
        $total_partially_correct_reasoning =  $this->student_test->student_test_details->where('questiontype', 'reasoning_subjective')->where('answer_status', 'partially_correct')->where('status', 'attempted')->count() ?? 0;
        
        $pdf_file = null;
        if(isset($this->student_test->test) && $this->student_test->test->generate_pdf == "yes")
        {
            $directory = 'test-paper-pdf';
            $fileName = "test-paper-{$this->student_test->test->id}.pdf";
            $path = "{$directory}/{$fileName}";
            if (Storage::exists($path)) {
                $pdf_file = asset("storage/test-paper-pdf/{$fileName}");
            }
        }
        
$min_students = 234;
$min_rank = 12;

// ==============================
// ✅ TOTAL UNIQUE STUDENTS
// ==============================
$total_student = \App\StudentTest::where('test_id', $this->student_test->test_id)
    ->where('test_status', 'submitted')
    ->select('student_id')
    ->distinct()
    ->count();

$total_student += $min_students;


// ==============================
// ✅ CURRENT MARKS
// ==============================
$currentMarks = round(($correctTotal - $incorrectTotal), 2);


// ==============================
// ✅ RANK (BEST ATTEMPT PER STUDENT)
// ==============================

$results = \App\StudentTestResult::whereHas('student_test', function ($q) {
        $q->where('test_id', $this->student_test->test_id)
          ->where('test_status', 'submitted');
    })
    ->select('student_id', \DB::raw('MAX(total_final_marks) as max_marks'))
    ->groupBy('student_id')
    ->get();
$realRank = $results
    ->where('student_id', '!=', $this->student_test->student_id) // exclude current student
    ->where('max_marks', '>', $currentMarks)
    ->count() + 1;



// ==============================
// ✅ FINAL RANK
// ==============================
$rank = $realRank + $min_rank;
    
        
        return [
             'test_paper_type'=>$paper_type,
            'id' => $this->id,
            'created_at' => $this->created_at,
            'test_name' => $this->student_package_test->name ??"",
            'total_questions' => $total ??"",
            'total_correct' => $correct ??"",
            'total_incorrect' => $incorrect ??"",
            'total_pending_review' => $pending_count ??"",
            'total_partially_correct' => $partCorrect ??"",
            'total_partially_correct_reasoning' => $total_partially_correct_reasoning,
            'total_attempted' => $attempted ??"",
            'total_not_attempted' => $total - $attempted,
            'total_marks' => $this->student_test->total_marks ??"",
            'total_marks_obtained' => round(($correctTotal - $incorrectTotal), 2),
            'total_marks_deducted' => $this->total_marks_deducted ??"",
            'total_final_marks' => round(($correctTotal - $incorrectTotal), 2),
            'position' => $rank,
            'position_out_of' => $total_student,
            'percentage' => round($percentage, 2),
            'result_status' => $this->student_test->result_status ??"",
            'test_uuid' => $this->student_test->test_uuid ??"",
            'duration' => $this->student_test->duration ??"",
            'total_time_taken' => $totalTime ??"",
            'test_status' => $this->student_test->test_status ??"",
            'test_language' => $this->student_test->test_language ??"",
            'start_time' => $this->student_test->start_time ??"",
            'end_time' => $this->student_test->end_time ??"",
            'result_info' =>  $result_info ??"",
            'comission_name' => $this->student_test->competitive_commission->name ??"",
            'examcategory_name' => $this->student_test->exam_category->name ??"",
            'test_solution_url' => $this->student_test->test_solution_url ??"",
            'test_paper_id' => $this->student_test->test_code ??"",
            'pdf_file'=>$pdf_file,
            
        ];
    }
}

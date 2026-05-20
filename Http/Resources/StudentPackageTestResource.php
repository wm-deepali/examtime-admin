<?php

namespace App\Http\Resources;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StudentPackageTestResource extends JsonResource
{
   
    public function toArray($request)
    {
        $detail = [];
        $question_type="Combined";
        $student = \App\Student::findOrFail(Auth::user()->id);
        $student_test = \App\StudentTest::where('student_package_test_id',$this->id)->where('student_id', $student->id)->first();
    
        if (isset($student_test)){
            if ($student_test->test_status == 'submitted'){
                 $student_test1 = \App\StudentTest::where('student_package_test_id',$this->id)->latest()->first();
                  $detail['solution'] = $student_test1->test_uuid;
                 if($student_test->re_attempt_number > $student_test->attempt_number && $student_test->re_attempt_allowed == 'yes'){
                   
                    $detail['reattempt'] = $student_test->test_uuid;
                 }
            }else if($student_test->test_status == 'started'){
            if ($student_test->re_attempt_allowed == 'no'){
                $detail['re_attempt_allowed'] = 'no';
            }else{
                if ($student_test->re_attempt_number > $student_test->attempt_number){
                    $detail['continuetest'] = $student_test->test_uuid;
                }else{
                    $detail['message'] = 'Re Attempt Limit Reached!';
                }
            }
        }
        }
         $detaila = [];
       
         if($this->studentpackagedetail){
            $data_details = json_decode($this->studentpackagedetail->data_details,true);
        if (isset($data_details) && count($data_details)>0){
		for ($i = 0; $i < count($data_details); $i++){
		if($data_details[$i]['test_level_id'] == 'previous_year'){
		
			$detaila[$i]['number_of_test'] =  $data_details[$i]['number_of_test'];
			$detaila[$i]['type'] =  'Previous Year';
		}
			
		else{
		    if(isset($data_details[$i]['number_of_test'])){
		        $testlevel = \App\TestLevel::find($data_details[$i]['test_level_id']);
	            $detaila[$i]['number_of_test'] =  $data_details[$i]['number_of_test'];
	            $detaila[$i]['type'] =  'Normal';
	            $detaila[$i]['label'] =  $testlevel->name ?? '';
		    }
				
			
		}
		}
    } 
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
            'digit_numeric'                 => $this->number_of_questions_digit_numeric,
            'mca'                           => $this->number_of_questions_mca,
            'mcq'                           => $this->number_of_questions_mcq,
            'passage'                       => $this->number_of_questions_passage,
            'fill_in_the_blanks'            => $this->number_of_questions_fill_in_the_blank,
            'true_false'                    => $this->number_of_questions_true_false,
            'reasoning'                     => $this->number_of_questions_reasoning,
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
            
            
        $questiontype = [];

        if ($this->number_of_questions_mcq > 0) {
            $questiontype[] = ['MCQ' => $this->number_of_questions_mcq];
        }
        
        if ($this->number_of_questions_mca > 0) {
            $questiontype[] = ['MCA' => $this->number_of_questions_mca];
        }
        
        if ($this->number_of_questions_digit_numeric > 0) {
            $questiontype[] = ['Digit Numeric' => $this->number_of_questions_digit_numeric];
        }
        
        if ($this->number_of_questions_true_false > 0) {
            $questiontype[] = ['True False' => $this->number_of_questions_true_false];
        }
        
        if ($this->number_of_questions_reasoning > 0) {
            $questiontype[] = ['Reasoning' => $this->number_of_questions_reasoning];
        }
        
        if ($this->number_of_questions_passage > 0) {
            $questiontype[] = ['Passage / Story' => $this->number_of_questions_passage];
        }
        
        if ($this->number_of_questions_fill_in_the_blank > 0) {
            $questiontype[] = ['Fill In The Blanks' => $this->number_of_questions_fill_in_the_blank];
        }
         
         

        
        $attemptcheck = \App\StudentTestAttempt::where('package_id', $this->studentpackage_id)->where('student_id',$student->id)
                                            ->where('purchase_type', 'single_paper')->where('test_id', $this->test_id)->latest()->first();
         
      $studentAttemptCount = optional($attemptcheck)->attempted_number 
    ?? optional($student_test)->attempt_number 
    ?? 0;

$allow_re_attempt = optional($attemptcheck)->re_attempt_allowed ?? $this->re_attempt_allowed;

$number_of_re_attempt_allowed = optional($attemptcheck)->re_attempt_number ?? $this->re_attempt_number;
        
        $pdf_file = null;
        if(isset($this->test->generate_pdf) && $this->test->generate_pdf == "yes")
        {
            $directory = 'test-paper-pdf';
            $fileName = "test-paper-{$this->test_id}.pdf";
            $path = "{$directory}/{$fileName}";
            if (Storage::exists($path)) {
                $pdf_file = asset("storage/test-paper-pdf/{$fileName}");
            }
        }
        
        return [
            'id' =>$this->id,
            'test_id' =>$this->test_id,
           'name' =>$this->name,
           'image' =>$this->testseries->image ?? "",
           'package_name' =>$this->studentpackagedetail->package_name ?? "",
           'package_description' =>$this->studentpackagedetail->package_description ?? "",
           'package_validity' =>$this->studentpackagedetail->package_validity ?? "",
           'test_language' =>$this->test_language,
           'total_questions' =>$this->total_questions,
           'cost' =>$this->cost,
           'discount' =>$this->cost - $this->cost_after_discount,
           'cost_after_discount' =>$this->cost_after_discount,
           'total_marks' =>$this->total_marks,
           'paper_type' =>$this->test->paper_type ?? "",
           'previous_year' =>$this->test->previous_year ?? "",
           'has_negative_marks' =>$this->has_negative_marks,
           'duration' =>$this->duration,
           'test_expiry_date' =>$this->test_expiry_date,
           'test_status' =>$this->test_status ?? "",
           'detail' =>$detail ?? "",
           'allow_re_attempt'=> $allow_re_attempt,
            'number_of_re_attempt_allowed'=> $number_of_re_attempt_allowed,
            'student_attempt_number'=>$studentAttemptCount,
           'detailpackage' =>$detaila ?? "",
           'comission_name' => $this->competitive_commission->name ?? "",
           'exam_category_name' => $this->eaxamcategory->name ?? "",
           'test_type' => $this->test->test_type ?? "",
           'question_type'=>$paper_type,
           'paper_question_type_count'=>$questiontype,
           'pdf_file'=>$pdf_file,
        ];
    }

}

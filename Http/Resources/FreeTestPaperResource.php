<?php

namespace App\Http\Resources;
use App\CompetitiveTopic;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FreeTestPaperResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $questiontype = [];

        if ($this->total_questions_mcq > 0) {
            $questiontype[] = ['MCQ' => $this->total_questions_mcq];
        }
        
        if ($this->total_questions_mca > 0) {
            $questiontype[] = ['MCA' => $this->total_questions_mca];
        }
        
        if ($this->total_questions_digit_numeric > 0) {
            $questiontype[] = ['Digit Numeric' => $this->total_questions_digit_numeric];
        }
        
        if ($this->total_questions_true_false > 0) {
            $questiontype[] = ['True False' => $this->total_questions_true_false];
        }
        
        if ($this->total_questions_reasoning > 0) {
            $questiontype[] = ['Reasoning' => $this->total_questions_reasoning];
        }
        
        if ($this->total_questions_passage > 0) {
            $questiontype[] = ['Passage / Story' => $this->total_questions_passage];
        }
        
        if ($this->total_questions_fill_in_the_blank > 0) {
            $questiontype[] = ['Fill In The Blanks' => $this->total_questions_fill_in_the_blank];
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
            'digit_numeric'                 => $this->total_questions_digit_numeric,
            'mca'                           => $this->total_questions_mca,
            'mcq'                           => $this->total_questions_mcq,
            'passage'                       => $this->total_questions_passage,
            'fill_in_the_blanks'            => $this->total_questions_fill_in_the_blank,
            'true_false'                    => $this->total_questions_true_false,
            'reasoning'                     => $this->total_questions_reasoning,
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
        
        $testtypes="Test";
        
        
        $cost =  $this->cost;
        $discount = $this->discount;
        $cost_after_discount  = $this->cost_after_discount;
        $final_cost = $this->final_cost;
        $testmode = $this->testmode;
        
        $studentAttemptCount = 0;
        $allow_re_attempt = $this->allow_re_attempt ?? "no";
        $number_of_re_attempt_allowed = $this->number_of_re_attempt_allowed;
        
        if ($request->filled('user_id')) {

            $user = \App\Student::find($request->input('user_id'));

            if ($user) {
                
                $packid = checkPremiumTest($this->id, $user->id);

                if ($packid) {
        
                    // $student_test = \App\StudentTest::where('student_package_test_id', $packid)
                    //     ->where('student_id', $user->id)
                    //     ->latest()
                    //     ->first();
        
                    // $studentAttemptCount = $student_test->attempt_number ?? 0;
                    // $allow_re_attempt = $student_test->re_attempt_allowed ?? $this->allow_re_attempt;
                    // $number_of_re_attempt_allowed = $student_test->re_attempt_number ?? $this->number_of_re_attempt_allowed;
                    
                    $student_test = \App\StudentTestAttempt::where('package_id', $packid)->where('student_id',$user->id)
                                            ->where('purchase_type', '!=' ,'free_test')->where('test_id', $this->id)->latest()->first();
                    $studentAttemptCount = $student_test->attempted_number ?? 0;
                    $allow_re_attempt = $student_test->re_attempt_allowed ?? $this->allow_re_attempt;
                    $number_of_re_attempt_allowed = $student_test->re_attempt_number ?? $this->number_of_re_attempt_allowed;
        
                } else {
        
                    $student_test = \App\StudentTestAttempt::where('test_id', $this->id)
                        ->where('student_id', $user->id)
                        ->where('purchase_type', 'free_test')
                        ->latest()
                        ->first();
        
                    if($student_test)
                    {
                    
                        if(isset($student_test->is_free_limit_use) && $student_test->is_free_limit_use == 1)
                        {
                            if($this->testmode == "free")
                            {
                                $cost =  $this->cost_after_free_limit;
                                $discount = $this->cost_discount_after_free_limit;
                                $cost_after_discount  = $this->cost_after_free_limit_discount;
                                $final_cost = $this->final_cost_after_free_limit;
                            }
                            $testmode = "paid";
                        }
                        else
                        {
                            $studentAttemptCount = $student_test->attempted_number ?? 0;
                            $allow_re_attempt = $student_test->re_attempt_allowed ?? $this->allow_re_attempt;
                            $number_of_re_attempt_allowed = $student_test->re_attempt_number ?? $this->number_of_re_attempt_allowed;
                            $testmode = "free";
                        }
                    }
                }
            }
        }
        
        $pdf_file = null;
        if($this->generate_pdf == "yes")
        {
            $directory = 'test-paper-pdf';
            $fileName = "test-paper-{$this->id}.pdf";
            $path = "{$directory}/{$fileName}";
            if (Storage::exists($path)) {
                $pdf_file = asset("storage/test-paper-pdf/{$fileName}");
            }
        }
        
         $topicIds = explode(',', $this->competitive_topic_ids);
        $testtypes="Test";
        return [
            'id' => $this->id,
            'name' => $this->name,
            'testmode' => $testmode,
             'testtypes_name' => $testtypes,
            'language' => $this->language,
            'slug' => $this->slug,
             'test_type' => $this->test_type,
             'has_negative_marks' => $this->has_negative_marks,
            'image' => $this->image,
            'duration'=>$this->duration,
            'total_questions'=>$this->total_questions,
            'total_marks'=>$this->total_marks,
            'validity' => $this->validity,
            'previous_year' => $this->paper_type ?? "",
            'previous_year' => $this->previous_year ?? "",
            'question_type'=>$questiontype,
            'allow_re_attempt'=> $allow_re_attempt,
            'number_of_re_attempt_allowed'=> $number_of_re_attempt_allowed,
            'student_attempt_number'=>$studentAttemptCount,
            'paper_type_name'=> CompetitiveTopic::whereIn('id', $topicIds)->pluck('name') ?? [],
            'test_paper_type'=>$paper_type,
            'generate_pdf' => $this->generate_pdf,
            'pdf_file'=>$pdf_file,
            'cost' => $cost,
            'discount' => $discount,
            'cost_after_discount' => $cost_after_discount,
            'final_cost' => $final_cost,
            
        ];
    }
}

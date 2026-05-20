<?php

namespace App\Http\Resources;
use App\CompetitiveTopic;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TestPaperPremiumResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {



        $labels = [
            'digit_numeric' => 'Digit Numeric',
            'mca' => 'MCA',
            'mcq' => 'MCQ',
            'passage' => 'Passage',
            'fill_in_the_blanks' => 'Fill in tha blanks',
            'true_false' => 'True/False',
            'reasoning' => 'Reasoning/Subjective',
        ];

        $values = [
            'digit_numeric' => $this->total_questions_digit_numeric,
            'mca' => $this->total_questions_mca,
            'mcq' => $this->total_questions_mcq,
            'passage' => $this->total_questions_passage,
            'fill_in_the_blanks' => $this->total_questions_fill_in_the_blank,
            'true_false' => $this->total_questions_true_false,
            'reasoning' => $this->total_questions_reasoning,
        ];

        // Get active labels in one compact loop
        $active = [];
        foreach ($values as $key => $val) {
            if ($val > 0)
                $active[] = $labels[$key];
        }

        // Paper type
        $paper_type = count($active) > 1
            ? "Combined"
            : (count($active) === 1 ? $active[0] : "N/A");


        $testtypes = "Test";

        if ($this->testmode == 'paid') {
            $generate_pdf = $this->generate_pdf;
            $pdf_cost = $this->pdf_cost;
        } else {
            $generate_pdf = $this->generate_pdf;
            $pdf_cost = 0;
        }
        $topicIds = explode(',', $this->competitive_topic_ids);

        if ($this->has_section === "yes") {
            $totalQues = 0;
            $totalQues = 0;
            $questiontype = [];
            $sectionDetails = json_decode($this->section_details);

            if (is_array($sectionDetails)) {
                foreach ($sectionDetails as $sectionDetail) {
                    $totalQues += $sectionDetail->section_questions_to_attempt ?? 0;

                    if (!empty($sectionDetail->section_question_details)) {
                        foreach ($sectionDetail->section_question_details as $masterDetail) {
                  
                            if (!empty($masterDetail->number_of_questions_mcq)) {
                                $questiontype[] = ['MCQ' => $masterDetail->number_of_questions_mcq];
                            }
                            if (!empty($masterDetail->number_of_questions_mca)) {
                                $questiontype[] = ['MCA' => $masterDetail->number_of_questions_mca];
                            }
                            if (!empty($masterDetail->number_of_questions_digit_numeric)) {
                                $questiontype[] = ['Digit Numeric' => $masterDetail->number_of_questions_digit_numeric];
                            }
                            if (!empty($masterDetail->number_of_questions_true_false)) {
                                $questiontype[] = ['True False' => $masterDetail->number_of_questions_true_false];
                            }
                            if (!empty($masterDetail->number_of_questions_reasoning)) {
                                $questiontype[] = ['Reasoning' => $masterDetail->number_of_questions_reasoning];
                            }
                            if (!empty($masterDetail->number_of_questions_passage)) {
                                $questiontype[] = ['Passage / Story' => $masterDetail->number_of_questions_passage];
                            }
                            if (!empty($masterDetail->number_of_questions_fill_in_the_blank)) {
                                $questiontype[] = ['Fill In The Blanks' => $masterDetail->number_of_questions_fill_in_the_blank];
                            }
                        }

                    }


                }
            }
        } else {
            $totalQues = $this->total_questions;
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

        }


        $totalQuestionsByType = 0;

        foreach ($questiontype as $type) {
            $totalQuestionsByType += reset($type);  // add the number (value)
        }


        $studentAttemptCount = 0;
        $allow_re_attempt = $this->allow_re_attempt ?? "no";
        $number_of_re_attempt_allowed = $this->number_of_re_attempt_allowed;


        $cost = $this->cost;
        $discount = $this->discount;
        $cost_after_discount = $this->cost_after_discount;
        $final_cost = $this->final_cost;
        $testmode = $this->testmode;

        if ($request->filled('user_id')) {

            $user = \App\Student::find($request->input('user_id'));

            if ($user) {

                $packid = checkPremiumTest($this->id, $user->id);

                if ($packid) {

                    $student_test = \App\StudentTestAttempt::where('package_id', $packid)->where('student_id', $user->id)
                        ->where('purchase_type', '!=', 'free_test')->where('test_id', $this->id)->latest()->first();

                    if ($student_test) {

                        if (
                            isset($student_test->attempted_number, $student_test->re_attempt_number) &&
                            $student_test->attempted_number >= $student_test->re_attempt_number
                        ) {
                            if ($this->testmode == "free") {
                                $cost = $this->cost_after_free_limit;
                                $discount = $this->cost_discount_after_free_limit;
                                $cost_after_discount = $this->cost_after_free_limit_discount;
                                $final_cost = $this->final_cost_after_free_limit;
                            }
                            $testmode = "paid";
                        } else {
                            $studentAttemptCount = $student_test->attempted_number ?? 0;
                            $allow_re_attempt = $student_test->re_attempt_allowed ?? $this->allow_re_attempt;
                            $number_of_re_attempt_allowed = $student_test->re_attempt_number ?? $this->number_of_re_attempt_allowed;
                            $testmode = "free";
                        }
                    }

                } else {

                    $student_test = \App\StudentTestAttempt::where('test_id', $this->id)
                        ->where('student_id', $user->id)
                        ->where('purchase_type', 'free_test')
                        ->latest()
                        ->first();


                    // $studentAttemptCount = $student_test->attempted_number ?? 0;
                    // $allow_re_attempt = $student_test->re_attempt_allowed ?? $this->allow_re_attempt;
                    // $number_of_re_attempt_allowed = $student_test->re_attempt_number ?? $this->number_of_re_attempt_allowed;
                    if ($student_test) {

                        if (
                            isset($student_test->attempted_number, $student_test->re_attempt_number) &&
                            $student_test->attempted_number >= $student_test->re_attempt_number
                        ) {
                            if ($this->testmode == "free") {
                                $cost = $this->cost_after_free_limit;
                                $discount = $this->cost_discount_after_free_limit;
                                $cost_after_discount = $this->cost_after_free_limit_discount;
                                $final_cost = $this->final_cost_after_free_limit;
                            }
                            $testmode = "paid";
                        } else {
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
        if ($this->generate_pdf == "yes") {
            $directory = 'test-paper-pdf';
            $fileName = "test-paper-{$this->id}.pdf";
            $path = "{$directory}/{$fileName}";
            if (Storage::exists($path)) {
                $pdf_file = asset("storage/test-paper-pdf/{$fileName}");
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'testmode' => $testmode,
            'testtypes_name' => $testtypes,
            'language' => $this->language,
            'slug' => $this->slug,
            'image' => $this->image,
            'duration' => $this->duration,
            'total_questions' => $totalQuestionsByType,
            'total_marks' => $this->total_marks,
            'validity' => $this->validity,
            'previous_year' => $this->paper_type ?? "",
            'previous_year' => $this->previous_year ?? "",
            'cost' => $cost,
            'discount' => $discount,
            'cost_after_discount' => $cost_after_discount,
            'final_cost' => $final_cost,
            'allow_re_attempt' => $allow_re_attempt,
            'number_of_re_attempt_allowed' => $number_of_re_attempt_allowed,
            'student_attempt_number' => $studentAttemptCount,
            'question_type' => $questiontype,
            'generate_pdf' => $generate_pdf,
            'pdf_cost' => $pdf_cost,
            'paper_type_name' => CompetitiveTopic::whereIn('id', $topicIds)->pluck('name') ?? [],
            'test_paper_type' => $paper_type,
            'pdf_file' => $pdf_file,
        ];
    }
}

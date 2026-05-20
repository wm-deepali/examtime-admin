<?php

namespace App\Http\Resources;
use App\StudentTest;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentTestDetailQuestionSolutionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */  
     
    private function normalize($text)
    {
        if ($text === null) return null;

        $text = strip_tags($text);
        $text = trim($text);
        $text = preg_replace('/\s+/u', ' ', $text);

        return $text;
    }

    public function toArray($request) 
    {
//         $answergiven = "";  // Initialize the variable

//         switch($this->answer_given) {
//     case "A":
//         $answergiven = $this->optiona;
//         break;
//     case "B":
//         $answergiven = $this->optionb;
//         break;
//     case "C":
//         $answergiven = $this->optionc;
//         break;
//     case "D":
//         $answergiven = $this->optiond;
//         break;
//     case "E":
//         $answergiven = $this->optione;
//         break;
//     default:
//         $answergiven = $this->answer_given;  // Handle invalid or empty answer
//         break;
// }

        
        
        
        $answergiven = null;

       
        $ansgiven = $this->normalize($this->answer_given);

        $options = [
            "A" => $this->normalize($this->optiona),
            "B" => $this->normalize($this->optionb),
            "C" => $this->normalize($this->optionc),
            "D" => $this->normalize($this->optiond),
            "E" => $this->normalize($this->optione),
        ];

        if ($this->questiontype === 'multiple_choice') {

         
            if (array_key_exists($ansgiven, $options)) {
                $answergiven = $ansgiven;
            }
        } 
        else {

            switch ($this->answer_given) {
                case "A": $answergiven = $this->optiona; break;
                case "B": $answergiven = $this->optionb; break;
                case "C": $answergiven = $this->optionc; break;
                case "D": $answergiven = $this->optiond; break;
                case "E": $answergiven = $this->optione; break;
                default:  $answergiven = $this->answer_given; break;
            }
        }

        
        
        
        

        $answer = null;

        // Use $this->normalize() instead of normalize()
        $ans = $this->normalize($this->answer);

        $options = [
            "A" => $this->normalize($this->optiona),
            "B" => $this->normalize($this->optionb),
            "C" => $this->normalize($this->optionc),
            "D" => $this->normalize($this->optiond),
            "E" => $this->normalize($this->optione),
        ];

        if ($this->questiontype === 'multiple_choice') {

         

            if (array_key_exists($ans, $options)) {
                $answer = $ans;
            }
        } 
        else {

            switch ($this->answer) {
                case "A": $answer = $this->optiona; break;
                case "B": $answer = $this->optionb; break;
                case "C": $answer = $this->optionc; break;
                case "D": $answer = $this->optiond; break;
                case "E": $answer = $this->optione; break;
                default:  $answer = $this->answer; break;
            }
        }

       
        $start = $this->start_time;
        $end   = $this->end_time;
        
        if ($start && $end) {
            $start = Carbon::parse($start);
            $end   = Carbon::parse($end);
            $totalTime = $start->diff($end)->format('%H:%I:%S');
        } else {
            $totalTime = null; // or "00:00:00" if you prefer
        }

        $studentTest = StudentTest::where('id', $this->student_test_id)->first();
        
        $subQuesCount = $this->student_test_detail_questions->count() ?? 0;
        $subQuestAttempt = $this->student_test_detail_questions
                    ->whereNotNull('answergiven')
                    ->count() ?? 0;
                    
        $subQuestAttemptMarks = $this->student_test_detail_questions()
                    ->sum('marks') ?? 0;
                    
        
       
        
        $negative_marks = 0;
        
        
        $max_marks = $this->max_marks ?? get_question_max_marks($this->questiontype, $studentTest);
        
        $negative_marks = get_question_negative_marks($this->questiontype, $studentTest);
        
        
        $eachsubquestionmarks = $subQuesCount > 0 ? $max_marks/$subQuesCount : 0;
        
        
        
        if($this->status == 'attempted')
        {
            if($max_marks == $this->marks) {
                $answer_status = 'correct';
            } elseif($this->marks == 0) {
                if($this->questiontype == 'reasoning_subjective' || $this->passagequestiontype == 'reasoning_subjective')
                {
                    $answer_status = $this->marks_assigned_by !="" ? 'incorrect': 'under review';
                }
                else
                {
                    $answer_status = 'incorrect';
                }
                
            } else {
                $answer_status = 'partially_correct';
            }
        }
        else
        {
            $answer_status = 'not_attempted';
        }
        
       $maxMarks = $eachsubquestionmarks;
        $qtype    = $this->passagequestiontype;
        return [
            'test_id' => $this->student_test_id,
            'test_detail_id' => $this->id,
            'questiontype' => $this->questiontype,
            'haveinstruction' => $this->haveinstruction,
            'instruction' => $this->instruction,
            'question' => $this->question,
            'optiona' => $this->optiona,
            'optionb' => $this->optionb,
            'optionc' => $this->optionc,
            'optiond' => $this->optiond,
            'optione' => $this->optione,
             'answer_given' => $answergiven,
             'audio_answer_given' => $this->audio_answer_given,
             'video_answer_given' => $this->video_answer_given,
             'document_answer_given' => $this->document_answer_given,
             'image_answer_given' => $this->image_answer_given,
             'answer_format' => $this->answer_format,
             'status' => $this->status,
             'answer_status' => $answer_status,
             'answer' => $answer,
            //  'answer_given' => $this->answer_given,
             'havesolution' => $this->havesolution,
             'solution' => $this->solution, 
             'time_taken' => $totalTime, 
             'positive_mark' => $this->positive_mark, 
             'negative_mark' => $this->negative_mark, 
             'marks' => $max_marks, 
             'marks_obtained' => $this->marks, 
             'remark' => $this->remark ?? "", 
             
            'marks_assigned_by' => $this->marks_assigned_by ?? "",
            'teacher_uploaded' => $this->teacher_uploaded ?? "",
            'admin_uploaded' => $this->admin_uploaded ?? "",
            'final_uploaded_file' => $this->final_uploaded_file ?? "",
             
             'sub_question_type'=> $this->passagequestiontype ?? NULL,
             'sub_question_count'=> $subQuesCount,
             'sub_question_attempted_count'=> $subQuestAttempt,
             'sub_question_skipped_count'=> $subQuesCount - $subQuestAttempt,
             'sub_question_obtained_marks_total'=> round($subQuestAttemptMarks, 2),
             'each_sub_question_marks'=> round($eachsubquestionmarks, 2),
             'sub_question_total_marks'=>round($eachsubquestionmarks*$subQuesCount, 2),
             'sub_questions'=>StudentTestDetailQuestionNewResource::collection(
                $this->student_test_detail_questions->map(function ($item) use ($maxMarks, $qtype) {
                    $item->max_marks = $maxMarks;
                    $item->qtype = $qtype;
                    return $item;
                })
            )
        ];
    }
}

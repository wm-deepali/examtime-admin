<?php
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use NumberFormatter;

if (!function_exists('numberToRomanNew')) {
    function numberToRomanNew($num) {
       $map = [
        'M' => 1000,
        'CM' => 900,
        'D' => 500,
        'CD' => 400,
        'C' => 100,
        'XC' => 90,
        'L' => 50,
        'XL' => 40,
        'X' => 10,
        'IX' => 9,
        'V' => 5,
        'IV' => 4,
        'I' => 1
    ];
    $result = '';

    foreach ($map as $roman => $value) {
        while ($num >= $value) {
            $result .= $roman;
            $num -= $value;
        }
    }

    return $result;
    }
}

if (!function_exists('changevalueKey')) {
function changeName($input) {
    $replacements = [
           'free_paper'=>'Free Paper',
           'full_test'=>'Full Test',
            'subject_wise'=>'Subject Wise',
            'chapter_wise'=>'Chapter Wise',
            'topic_wise'=>'Topic Wise',
            'current_affairs'=>'Current Affairs',
            'previous_year'=>'Previous Year',
        ];

    return str_replace(array_keys($replacements), array_values($replacements), $input);
}
}
if (!function_exists('sendNotification')) {
function sendNotification($userId, $message, $type = 'general',$subject,$link)
{
    \App\Notification::create([
        'student_id' => $userId,
        'type' => $type,
        'message' => $message,
        'status' => 'unread',
        'subject' => $subject,
        'link' => $link,
    ]);
}
}
if (!function_exists('markAsRead')) {
 function markAsRead($notificationId)
{
    $notification = \App\Notification::find($notificationId);
    if ($notification) {
        $notification->update(['status' => 'read','read_at'=>date('Y-m-d H:i:s')]);
    }
}
}
if (!function_exists('snakeToTitle')) {
    function snakeToTitle($string)
    {
        return ucwords(str_replace('_', ' ', $string));
    }
}
if (!function_exists('frontwebsiteURL')) {
 function frontwebsiteURL()
{
    return "https://website.theexamtime.com/";
}
}


if (!function_exists('getPaperQuestionType')) {
 function getPaperQuestionType($test)
{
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
            'digit_numeric'                 =>$test->number_of_questions_digit_numeric,
            'mca'                           =>$test->number_of_questions_mca,
            'mcq'                           =>$test->number_of_questions_mcq,
            'passage'                       =>$test->number_of_questions_passage,
            'fill_in_the_blanks'            =>$test->number_of_questions_fill_in_the_blank,
            'true_false'                    =>$test->number_of_questions_true_false,
            'reasoning'                     =>$test->number_of_questions_reasoning,
        ];
        
        // Get active labels in one compact loop
        $active = [];
        foreach ($values as $key => $val) {
            if ($val > 0) $active[] = $labels[$key];
        }
        
        // Paper type
        return $paper_type = count($active) > 1
            ? "Combined"
            : (count($active) === 1 ? $active[0] : "N/A");
}
}


if (!function_exists('gettestobtainedMarks')) {
    function gettestobtainedMarks($student_test)
    {
        $negativeMark = collect([
            $student_test->negative_marks_per_question_mcq,
            $student_test->negative_marks_per_question_mca,
            $student_test->negative_marks_per_question_digit_numeric,
            $student_test->negative_marks_per_question_passage,
            $student_test->negative_marks_per_question_reasoning,
            $student_test->negative_marks_per_question_true_false,
            $student_test->negative_marks_per_question_fill_in_the_blank,
        ])->first(function ($mark) {
            return $mark > 0;
        }) ?? 0;

        $correctMarks = $student_test->student_test_details()
            ->whereIn('answer_status', ['correct', 'partially_correct'])
            ->sum('marks');

        $incorrectCount = $student_test->student_test_details()
            ->where('answer_status', 'incorrect')
            ->count();
            
        $incorrectMarks = $student_test->student_test_details()
            ->where('answer_status', 'incorrect')
            ->whereNotNull('max_negative_marks')
            ->sum('max_negative_marks');
        $choosenegativemarks = $incorrectMarks > 0 ? $incorrectMarks : ($incorrectCount * $negativeMark);

        return $correctMarks - $choosenegativemarks;
    }
}

if (!function_exists('gettesttypeobtainedMarks')) {

    function gettesttypeobtainedMarks($student_test, $type, $stype)
    {
        $correctDetails = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'correct');

        $partialMarks = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'partially_correct')
            ->sum('marks') ?? 0;

        $useMaxMarks = $student_test->student_test_details
            ->where('questiontype', $type)
            ->whereNotNull('max_marks')
            ->count() > 0;

        if ($useMaxMarks) {
            $correctMarks = $correctDetails->sum('max_marks');
        } else {
            $correctMarks = $correctDetails->count()
                * $student_test->{"positive_marks_per_question_$stype"};
        }
        
        $incorrectMarks = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'incorrect')
            ->whereNotNull('max_negative_marks')
            ->sum('max_negative_marks');
            
        
        $negativeMark = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'incorrect')
            ->count()
            * $student_test->{"negative_marks_per_question_$stype"};
            
        $choosenegativemarks = $incorrectMarks > 0 ? $incorrectMarks : $negativeMark;

        return ($correctMarks + $partialMarks) - $choosenegativemarks;
    }
}

if (!function_exists('gettesttypeobtainedIncorrectMarks')) {
     function gettesttypeobtainedIncorrectMarks($student_test, $type, $stype)
    {
            
        $incorrectMarks_max = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'incorrect')
            ->whereNotNull('max_negative_marks')
            ->sum('max_negative_marks');
            
            $incorrectMarks = ($student_test->student_test_details
    ->where('questiontype', $type)
    ->where('answer_status', 'incorrect')
    ->count()
) * $student_test->{"negative_marks_per_question_$stype"};
        
        
        $choosenegativemarks = $incorrectMarks_max > 0 ? $incorrectMarks_max : $incorrectMarks;
                    return $choosenegativemarks;
    }
}

if (!function_exists('gettesttypeobtainedCorrectCount')) {
     function gettesttypeobtainedCorrectCount($student_test, $type, $stype)
    {
            
            $correctCount =   $student_test->student_test_details
    ->where('questiontype', $type)
    ->where('answer_status', 'correct')
    ->count();
                    
                    return $correctCount;
    }
}
if (!function_exists('gettesttypeobtainedInCorrectCount')) {
     function gettesttypeobtainedInCorrectCount($student_test, $type, $stype)
    {
            
            $incorrectCount = $student_test->student_test_details
    ->where('questiontype', $type)
    ->where('answer_status', 'incorrect')
    ->count();
                    
                    return $incorrectCount;
    }
}

if (!function_exists('gettesttypeobtainedPartiallyCorrectCount')) {
     function gettesttypeobtainedPartiallyCorrectCount($student_test, $type, $stype)
    {
            
            $incorrectCount = ($student_test->student_test_details
    ->where('questiontype', $type)
    ->where('answer_status', 'partially_correct')
    ->count()
);
                    
                    return $incorrectCount;
    }
}

if (!function_exists('getCorrectCountQuestions')) {
     function getCorrectCountQuestions($student_test)
    {
            
            $correctCount =  $student_test->student_test_details->where('questiontype', $type)
                ->filter(function ($detail) {
                    return in_array($detail->answer_status, ['correct']);
                })->count();
                    
                    return $correctCount;
    }
}

if (!function_exists('getPartiallyCorrectCountQuestions')) {
     function getPartiallyCorrectCountQuestions($student_test)
    {
            
            $correctCount =  $student_test->student_test_details->where('questiontype', $type)
                ->filter(function ($detail) {
                    return in_array($detail->answer_status, ['partially_correct']);
                })->count();
                    
                    return $correctCount;
    }
}

if (!function_exists('getpassageSubTypeCount')) {

    function getpassageSubTypeCount($student_test)
    {
        // List all passage subtypes
        $subtypes = [
            'multiple_choice',
            'multiple_answer',
            'fill_in_the_blank',
            'true_false',
            'reasoning_subjective',
            'passage',
            'digit_numeric'
        ];

        // Prepare final result array
        $results = [];

        // Filter only passage questions once
        $passageDetails = $student_test->student_test_details
                ->where('questiontype', 'passage')->where('status','attempted');
        
        $totalMarks = $student_test->student_test_details
                ->where('questiontype', 'passage')->where('status','attempted')
    ->sum(DB::raw('COALESCE(max_marks, 0)'));

        foreach ($subtypes as $type) {

            // IDs of all passage questions of this subtype
            $detailIds = $passageDetails
                ->where('passagequestiontype', $type)
                ->pluck('id');
                
            $partalCorrect = $passageDetails
                ->where('passagequestiontype', $type)
                ->where('answer_status', 'partially_correct')->count();

            // Fetch their question records
                $questions = App\StudentTestDetailQuestion::whereIn('studenttestdetail_id', $detailIds)->get();

            // Attempted → answergiven NOT NULL
            $attempt = $questions->whereNotNull('answergiven')->count();

            // Correct → answergiven > 0
            $correct = $questions->whereNotNull('answergiven')->where('marks', '>', 0)->count();

            // Incorrect → answergiven = 0
            $incorrect = $questions->whereNotNull('answergiven')->where('marks', 0)->count();
            
            // Obtained
            $obtained = $questions->whereNotNull('answergiven')->where('marks', '>', 0)->sum('marks');
            
            $negativeMarks = $student_test->negative_marks_per_question_passage;
            $totalNegativemarksSimilarpassage = $negativeMarks * count($detailIds);
            $persubquesNegatveMarks = $negativeMarks > 0 ? $totalNegativemarksSimilarpassage / $negativeMarks : 0;
            
            $negativeMarks = $incorrect * $persubquesNegatveMarks;
            
            
            // Save result for each subtype
            $results[$type] = [
                'skipped'   => $questions->count() - $attempt,
                'attempt'   => $attempt,
                'correct'   => $correct,
                 'partially_correct' => $partalCorrect,
                'incorrect' => $incorrect,
                'obtained' => $obtained,
                'total_question'     => $questions->count(),
                'negative_marks'     => $negativeMarks,
                'total_marks'     => $totalMarks == 0 ? $student_test->positive_marks_per_question_passage*count($detailIds): $totalMarks,
            ];
        }

        return $results;
    }
}

if (!function_exists('getPartiallytotalCorrectCountQuestionsmarks')) {
     function getPartiallytotalCorrectCountQuestionsmarks($student_test)
    {
            
            $correctCount =  $student_test->student_test_details
                ->filter(function ($detail) {
                    return in_array($detail->answer_status, ['partially_correct']);
                })->sum('marks');
                    
                    return $correctCount;
    }
}

if (!function_exists('checkPremiumTest')) {
        function checkPremiumTest($test_id, $student_id)
        {
            $student_single_tests = App\StudentPackageTest::where('student_id', $student_id)
            ->where('purchasing_type', 'single_paper')
            ->where('test_status', 'active')
            ->where('test_id', $test_id)
            ->whereHas('studentpackage', function ($query) {
                $query->where('payment_status', 'paid');
            })
            ->get(['id', 'test_id', 'studentpackage_id']);

            // Second collection
            $previous_year_tests = App\StudentPackageTest::where('student_id', $student_id)
                ->where('purchasing_type', 'single_paper')
                ->where('test_status', 'active')
                ->where('test_id', $test_id)
                ->where('paper_type', 'previous_year')
                ->whereHas('studentpackage', function ($query) {
                    $query->where('payment_status', 'paid');
                })
                ->get(['id', 'test_id', 'studentpackage_id']);
    
            // Find matching test_id
            $match = $student_single_tests->first(function ($item) use ($test_id) {
                return $item->test_id == $test_id;
            });

            return $match ? $match->studentpackage_id : null;
    }
}


if (!function_exists('checkPreviousYearPremiumTest')) {
    function checkPreviousYearPremiumTest($test_id, $student_id)
    {
        $previous_year_tests = App\StudentPackageTest::where('student_id', $student_id)
            ->where('purchasing_type', 'single_paper')
            ->where('test_status', 'active')
            ->where('test_id', $test_id)
            ->where('paper_type', 'previous_year')
            ->whereHas('studentpackage', function ($query) {
                $query->where('payment_status', 'paid');
            })
            ->get(['id', 'test_id', 'studentpackage_id']);

        $match = $previous_year_tests->firstWhere('test_id', $test_id);

        return $match ? $match->studentpackage_id : null;
    }
}

if (!function_exists('generate_transaction_number')) {
    /**
     * Generate a random transaction number with letters and numbers in random positions
     *
     * @param string $type  Prefix type, e.g. 'TRX'
     * @return string
     */
    function generate_transaction_number($type = '')
    {
        $letters1 = Str::upper(Str::random(3));
        $letters2 = Str::upper(Str::random(5));
        $numbers  = str_pad(random_int(0, 999), 3, '0', STR_PAD_LEFT);

        $parts = [$letters1, $numbers, $letters2];
        shuffle($parts);

        return $type . implode('', $parts);
    }
}


if (!function_exists('get_passage_max_marks')) {

    function get_passage_max_marks($q_type, $student_test)
    {
        $max_marks = 0; // default value

        switch ($q_type) {
            case 'multiple_choice':
                $max_marks = $student_test->positive_marks_per_question_mcq;
                break;

            case 'multiple_answer':
                $max_marks = $student_test->positive_marks_per_question_mca;
                break;

            case 'digit_numeric':
                $max_marks = $student_test->positive_marks_per_question_digit_numeric;
                break;

            case 'true_false':
                $max_marks = $student_test->positive_marks_per_question_true_false;
                break;

            case 'reasoning_subjective':
                $max_marks = $student_test->positive_marks_per_question_reasoning;
                break;

            case 'passage':
                $max_marks = $student_test->positive_marks_per_question_passage;
                break;

            case 'fill_in_the_blank':
                $max_marks = $student_test->positive_marks_per_question_fill_in_the_blank;
                break;
        }

        return $max_marks;
    }
}


if (!function_exists('get_question_max_marks')) {

    function get_question_max_marks($q_type, $student_test)
    {
        $max_marks = 0; // default value

        switch ($q_type) {
            case 'multiple_choice':
                $max_marks = $student_test->positive_marks_per_question_mcq;
                break;

            case 'multiple_answer':
                $max_marks = $student_test->positive_marks_per_question_mca;
                break;

            case 'digit_numeric':
                $max_marks = $student_test->positive_marks_per_question_digit_numeric;
                break;

            case 'true_false':
                $max_marks = $student_test->positive_marks_per_question_true_false;
                break;

            case 'reasoning_subjective':
                $max_marks = $student_test->positive_marks_per_question_reasoning;
                break;

            case 'passage':
                $max_marks = $student_test->positive_marks_per_question_passage;
                break;

            case 'fill_in_the_blank':
                $max_marks = $student_test->positive_marks_per_question_fill_in_the_blank;
                break;
        }

        return $max_marks;
    }
}


if (!function_exists('get_question_negative_marks')) {

    function get_question_negative_marks($q_type, $student_test)
    {
        $max_marks = 0; // default value

        switch ($q_type) {
            case 'multiple_choice':
                $max_marks = $student_test->negative_marks_per_question_mcq;
                break;

            case 'multiple_answer':
                $max_marks = $student_test->negative_marks_per_question_mca;
                break;

            case 'digit_numeric':
                $max_marks = $student_test->negative_marks_per_question_digit_numeric;
                break;

            case 'true_false':
                $max_marks = $student_test->negative_marks_per_question_true_false;
                break;

            case 'reasoning_subjective':
                $max_marks = $student_test->negative_marks_per_question_reasoning;
                break;

            case 'passage':
                $max_marks = $student_test->negative_marks_per_question_passage;
                break;

            case 'fill_in_the_blank':
                $max_marks = $student_test->negative_marks_per_question_fill_in_the_blank;
                break;
        }

        return $max_marks;
    }
}


function teacherlogActivity($userdata, $status, $busyReason, $action, $description = null)
{
    $teacherId = Auth::guard('teacher')->id();
    App\TeacherActivityLog::create([
        'teacher_id'    => $teacherId,
        'activity'      => $action,
        'student_id' => $userdata,
        'busy_reason'  => $busyReason,
        'status'       => $status,
        'description'  => $description,
        'ip_address'   => request()->ip(),
    ]);
    
    App\Teacher::where('id', $teacherId)->update([
        'busy_reason'  => $busyReason,
        'busy_status'  => $status,
    ]);
}


if (!function_exists('getcorrectmarksquestions')) {
     function getcorrectmarksquestions($student_test, $type, $stype)
    {
        
       $correctDetails = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'correct');

        $partialMarks = $student_test->student_test_details
            ->where('questiontype', $type)
            ->where('answer_status', 'partially_correct')
            ->sum('marks');
        
        // Check max_marks exists anywhere for this question type
        $useMaxMarks = $student_test->student_test_details
            ->where('questiontype', $type)
            ->whereNotNull('max_marks')
            ->count() > 0;
        
        if ($useMaxMarks) {
            $correctMarks = $correctDetails->sum('max_marks');
        } else {
            $correctMarks = $correctDetails->count()
                * $student_test->{"positive_marks_per_question_$stype"};
        }
        
        return $correctMarks + ($partialMarks ?? 0);
    }
}

if (!function_exists('getlistquestions')) {
    function getlistquestions($qids, $type)
    {
        $questions = App\Question::whereIn('id', $qids)->where('question_type', $type)->get();
        $html = '';

        foreach ($questions as $question) {
            $html .= '<li id="customquestionli">
                <label>
                    <span class="questn-he">
                        <input type="checkbox" name="question[]" class="question" value="'.$question->id.'">
                        <span class="question-text">'.$question->question.'</span>
                    </span>
                    <span class="questn-lab">'
                        .$question->questionlanguage.' '.
                        ($question->has_year == 'no'
                            ? 'Normal'
                            : 'Previous year ('.$question->year.')')
                    .'</span>
                </label>
            </li>';
        }

        return $html;
    }
}


if (!function_exists('amountInWords')) {
    function amountInWords($amount)
    {
        if (!is_numeric($amount)) {
            return '';
        }

        $formatter = new NumberFormatter("en_IN", NumberFormatter::SPELLOUT);
        return ucfirst($formatter->format($amount)) . ' rupees only';
    }
}

if (!function_exists('normalizeOrder')) {

    function normalizeOrder($order, string $type)
    {
        switch ($type) {

            case 'test-series':
            case 'single-papers':

                // Studentpackage already has most fields
                $order->order_type = $type;
                $order->order_cost               = (float) $order->order_cost;
                $order->order_discount_amount    = (float) $order->order_discount_amount;
                $order->extra_discount_amount    = (float) ($order->extra_discount_amount ?? 0);
                $order->total_gst_amount         = (float) $order->total_gst_amount;
                $order->order_cost_after_gst     = (float) $order->order_cost_after_gst;
                $order->order_status             = $order->order_status;
                break;

            case 'live-classes':
                $order->order_type = $type;
                $order->order_cost               = (float) $order->package_price;
                $order->order_discount_amount    = (float) ($order->discount_ammount ?? 0);
                $order->coupon_discount          =  (float) ($order->coupon_discount ?? 0);

                $order->order_cost_after_discount =
                    $order->order_cost - $order->order_discount_amount;

                $order->total_gst_amount         = (float) ($order->total_gst ?? 0);

                $order->total_gst_percentage =
                    $order->order_cost_after_discount > 0
                        ? round(($order->total_gst_amount * 100) / $order->order_cost_after_discount, 2)
                        : 0;

                $order->order_cost_after_gst =
                    (float) ($order->total_amount_paid ??
                        ($order->order_cost_after_discount + $order->total_gst_amount));

                $order->order_status = $order->status;
                $order->payment_status = $order->is_demo ? 'paid' :$order->payment_status;
                
                break;

            case 'teacher-on-call':
                $order->order_type = $type;
                $order->order_cost               = (float) $order->cost;
                $order->order_discount_amount    = (float) ($order->discount ?? 0);
                $order->coupon_discount          = (float) ($order->coupon_discount ?? 0);

                $order->order_cost_after_discount =
                    (float) ($order->cost_after_discount ?? $order->order_cost);

                $order->total_gst_amount         = (float) ($order->total_gst_amount ?? 0);
                $order->total_gst_percentage     = (float) ($order->total_gst_percentage ?? 0);

                $order->order_cost_after_gst =
                    (float) ($order->order_cost_after_gst ??
                        ($order->order_cost_after_discount + $order->total_gst_amount));

                $order->payment_method = $order->payment_method ?? $order->online_payment_mode;
                break;

            case 'interviews':
                $order->order_type = $type;
                $order->order_cost               = (float) $order->package_price;
                $order->order_discount_amount    = (float) ($order->discount_ammount ?? 0);
                $order->coupon_discount          =  (float) ($order->coupon_discount ?? 0);

                $order->order_cost_after_discount =
                    $order->order_cost - $order->order_discount_amount;

                $order->total_gst_amount         = (float) ($order->total_gst ?? 0);

                $order->total_gst_percentage =
                    $order->order_cost_after_discount > 0
                        ? round(($order->total_gst_amount * 100) / $order->order_cost_after_discount, 2)
                        : 0;

                $order->order_cost_after_gst =
                    (float) ($order->total_amount_paid ??
                        ($order->order_cost_after_discount + $order->total_gst_amount));

                $order->order_status = $order->status;
                break;
        }

        return $order;
    }
}



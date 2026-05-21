<?php

namespace App;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Authenticatable
{
    protected $hidden = [
        'password',
    ];
    protected $fillable = [
        'teacher_type',
        'language',
        'exam_type',
        'modules',
        'remuneration_type_for_question',
        'remuneration_amount_for_question',
        'first_name',
        'last_name',
        'gender',
        'dob',
        'mobile_number',
        'email',
        'phone_number',
        'password',
        'website',
        'address',
        'country_id',
        'teacher_bio',
        'state_id',
        'city_id',
        'pincode',
        'code',
        'qualification',
        'education_document',
        'experience',
        'experience_in_month',
        'experience_in_year',
        'pancard_number',
        'pancard_document',
        'aadhaar_number',
        'aadhaar_document_front',
        'aadhaar_document_back',
        'cancelled_cheque_document',
        'photograph',
        'other_document',
        'account_type',
        'account_name',
        'account_number',
        'ifsc_code',
        'bank_name',
        'bank_branch',
        'live_counselling',
        'role_id',
        'permission',
        'remuneration_type_for_test',
        'remuneration_amount_for_test',
        'board_details_exam_type',
        'university_details_exam_type',
        'exam_category_details_exam_type',
        'remuneration_type_for_counseling',
        'remuneration_amount_for_counseling',
        'remuneration_amount_for_counseling_student',
        'board_details_teacher_on_call',
        'university_details_teacher_on_call',
        'exam_category_details_teacher_on_call',
        'board_details_teacher_live_class',
        'university_details_teacher_live_class',
        'exam_category_details_teacher_live_class',
        'board_details_teacher_interview',
        'university_details_teacher_interview',
        'exam_category_details_teacher_interview',
        'remuneration_type_for_live_class',
        'remuneration_amount_for_live_class',
        'remuneration_type_for_interview',
        'remuneration_amount_for_interview',
        'question_creation',
        'test_paper_check',
        'teacher_on_call',
        'status',
        'teacher_on_call_status',
        'live_class',
        'interview',
        'call_status',
        'exam_category_id',
        'agrement_status',
        'is_premium',
        'busy_reason',
        'busy_status',
    ];

    public function country()
    {
        return $this->belongsTo('App\Country');
    }

    public function state()
    {
        return $this->belongsTo('App\State');
    }

    public function city()
    {
        return $this->belongsTo('App\City');
    }

    public function teacher_details()
    {
        return $this->hasMany('App\TeacherDetail');
    }

    public function teacher_documents()
    {
        return $this->hasMany('App\TeacherDocument');
    }
    public function teacher_educations()
    {
        return $this->hasMany('App\TeacherEducation');
    }

    public function teacher_exam_type_details()
    {
        return $this->hasMany('App\TeacherExamTypeDetail');
    }

    public function student_tests()
    {
        return $this->hasMany('App\StudentTest');
    }

    public function generated_student_tests()
    {
        return $this->hasMany('App\StudentTest')->where('result_status', 'generated');
    }

    public function pending_student_tests()
    {
        return $this->hasMany('App\StudentTest')->where('result_status', 'pending');
    }

    public function academic_student_tests()
    {
        return $this->hasMany('App\StudentTest')->where('exam_type', 'board_wise');
    }

    public function university_student_tests()
    {
        return $this->hasMany('App\StudentTest')->where('exam_type', 'course_wise');
    }

    public function competitive_student_tests()
    {
        return $this->hasMany('App\StudentTest')->where('exam_type', 'category_wise');
    }

    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function teacher_live_counselling_details()
    {
        return $this->hasMany('App\TeacherLiveCounsellingDetail');
    }

    public function student_teacher_on_call_live_streamings()
    {
        return $this->hasMany('App\StudentTeacherOnCallLiveStreaming');
    }
    public function student_teacher_live_class()
    {
        return $this->hasMany('App\LiveClassSchedule');
    }
    public function student_teacher_interview()
    {
        return $this->hasMany('App\InterviewScheduleDetailTeacher', 'teacher_id', 'id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)
            ->where('is_current_version', 1);
    }
    public function rating()
    {
        return $this->hasMany(TeacherOnCallReview::class, 'teacher_id');
    }
    public function type()
    {
        return $this->belongsTo('App\TeacherType', 'teacher_type', 'id');
    }

    public function interviewMarks()
    {
        return $this->hasMany(\App\Models\InterviewTeacherMark::class);
    }

    public function interviewPayments()
    {
        return $this->hasMany(\App\InterviewTeacherPayment::class, 'teacher_id');
    }

}

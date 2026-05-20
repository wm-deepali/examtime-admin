<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TrainingResourceUserDownloadModal extends Model
{
    protected $table = 'traing_resource_user_download';
    protected $fillable = [
        'student_id',
        'resource_id',
        'type',
        'date',
        'order_id',
    ];
    public function resources()
    {
        return $this->belongsTo('App\TrainingResource','resource_id','id');
    }
     public function order()
    {
        return $this->belongsTo('App\TrainingResourceMemberShipUserModal','order_id','id');
    }
}

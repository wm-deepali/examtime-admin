<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    use HasFactory;
    protected $table = 'wishlists';
    protected $fillable=[
        'student_id',
        'product_id',
        'type',
    ];
     public function package()
    {
        return $this->belongsTo('App\LiveClassPackage','product_id');
    }
}

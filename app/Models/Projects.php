<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Projects extends Model
{
    use HasFactory;
    protected $guarded = [];



    public function User()
    {
        return $this->belongsTo(User::class);
    }


    public function courses()
    {
        return $this->belongsTo(Courses::class, 'courses_id', 'id');
    }
}

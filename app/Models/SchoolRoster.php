<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolRoster extends Model
{
    protected $fillable = ['student_id', 'name', 'grade', 'section'];
}

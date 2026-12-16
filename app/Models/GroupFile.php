<?php

namespace App\Models;

use Database\Factories\GroupFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GroupFile extends Model
{
    /** @use HasFactory<GroupFileFactory> */
    use HasFactory;

    protected $fillable = ['group_id', 'uploaded_by', 'name', 'path', 'mime_type', 'size'];
}

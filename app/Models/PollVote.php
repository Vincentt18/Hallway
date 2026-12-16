<?php

namespace App\Models;

use Database\Factories\PollVoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PollVote extends Model
{
    /** @use HasFactory<PollVoteFactory> */
    use HasFactory;

    protected $fillable = ['poll_id', 'poll_option_id', 'user_id'];
}

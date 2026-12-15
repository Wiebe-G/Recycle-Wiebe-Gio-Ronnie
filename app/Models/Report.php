<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['listing_id', 'user_id', 'reason'])]
class Report extends Model
{
    protected $table = 'report';
}

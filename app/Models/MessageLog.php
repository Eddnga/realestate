<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageLog extends Model
{
    protected $fillable = ['account_id', 'to', 'channel', 'template', 'body', 'status', 'provider_id', 'cost_credits', 'segments', 'error'];
}

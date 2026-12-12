<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormOption extends Model
{
    protected $table = 'form_options';

    protected $fillable = ['group', 'label', 'label_si', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
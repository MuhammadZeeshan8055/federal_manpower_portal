<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteEnquiry extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'enquiry_type',
        'message',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }
}

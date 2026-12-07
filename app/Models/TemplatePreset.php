<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplatePreset extends Model
{
    use HasFactory;

    protected $fillable = [
        'dinas_id',
        'created_by',
        'name',
        'description',
        'paper_size',
        'orientation',
        'use_border',
        'border_type',
        'template_html',
        'template_word_path',
        'original_filename',
    ];

    protected $casts = [
        'use_border' => 'boolean',
    ];

    public function dinas()
    {
        return $this->belongsTo(Dinas::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

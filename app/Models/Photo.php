<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    protected $fillable = [
        'frame',
        'path',
    ];

    public function getFrameNameAttribute(): string
    {
        return config("photobooth.frames.{$this->frame}.name", 'Frame '.$this->frame);
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}

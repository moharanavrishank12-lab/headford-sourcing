<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'media';
    protected $fillable = ['path', 'original_name', 'alt', 'width', 'height', 'size', 'uploaded_by'];

    public function url(): string
    {
        return asset('uploads/' . $this->path);
    }
}

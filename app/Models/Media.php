<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Unggah dan validasi berkas milik F-04 (docs/21 §Unggah media).
#[Fillable(['path', 'mime', 'width', 'height', 'license', 'attribution', 'source_url', 'uploaded_by'])]
class Media extends Model
{
    protected $table = 'media';

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

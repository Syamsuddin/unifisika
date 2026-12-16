<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Unggah dan validasi berkas milik F-04 (docs/21 §Unggah media).
#[Fillable(['path', 'mime', 'width', 'height', 'license', 'attribution', 'source_url', 'uploaded_by'])]
class Media extends Model
{
    protected $table = 'media';

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Tokoh yang memakai berkas ini sebagai foto (docs/07 people.photo_media_id, FK SET NULL). */
    public function people(): HasMany
    {
        return $this->hasMany(Person::class, 'photo_media_id');
    }

    /** Teori yang memakai berkas ini sebagai gambar (docs/07 theories.image_media_id, FK SET NULL). */
    public function theories(): HasMany
    {
        return $this->hasMany(Theory::class, 'image_media_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['publication_id', 'disk', 'path', 'original_filename', 'mime_type', 'size', 'sha256', 'extraction_status', 'page_count'])]
class Attachment extends Model
{
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }
}

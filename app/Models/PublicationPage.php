<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['publication_id', 'page_number', 'content', 'ocr'])]
class PublicationPage extends Model
{
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }
}

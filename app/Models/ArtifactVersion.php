<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['artifact_id', 'version', 'content', 'disk', 'path', 'filename', 'mime_type', 'size', 'sha256', 'source'])]
class ArtifactVersion extends Model
{
    public function artifact(): BelongsTo
    {
        return $this->belongsTo(Artifact::class);
    }
}

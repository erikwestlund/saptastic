<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'title', 'kind', 'version'])]
class Artifact extends Model
{
    public const KINDS = [
        'sap' => 'Analysis plan',
        'protocol' => 'Protocol',
        'report' => 'Report',
        'note' => 'Note',
        'other' => 'Other',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArtifactVersion::class);
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(ArtifactVersion::class)->latestOfMany('version');
    }
}

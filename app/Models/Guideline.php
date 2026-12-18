<?php

namespace App\Models;

use Database\Factories\GuidelineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'title', 'category', 'instructions', 'source', 'source_url'])]
class Guideline extends Model
{
    /** @use HasFactory<GuidelineFactory> */
    use HasFactory;

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    public function ownedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'version' => 'integer'];
    }
}

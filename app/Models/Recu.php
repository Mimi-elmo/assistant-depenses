<?php

namespace App\Models;

use App\Enums\StatutRecu;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'texte_source', 'statut', 'payload_brut', 'total_estime', 'devise'])]
class Recu extends Model
{
    protected function casts(): array
    {
        return [
            'statut' => StatutRecu::class,
            'payload_brut' => 'array',
            'total_estime' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class);
    }
}

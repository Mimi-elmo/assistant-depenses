<?php

namespace App\Models;

use App\Enums\CategorieDepense;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['recu_id', 'libelle', 'quantite', 'prix_unitaire', 'categorie'])]
class Depense extends Model
{
    protected function casts(): array
    {
        return [
            'categorie' => CategorieDepense::class,
            'quantite' => 'integer',
            'prix_unitaire' => 'decimal:2',
        ];
    }

    public function recu(): BelongsTo
    {
        return $this->belongsTo(Recu::class);
    }
}

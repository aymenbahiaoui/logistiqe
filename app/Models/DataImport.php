<?php

namespace App\Models;

use App\Enums\DataImportStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataImport extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'user_id',
        'fichier',
        'type',
        'mapping_colonnes',
        'rapport',
        'lignes_ok',
        'lignes_ko',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'mapping_colonnes' => 'array',
            'rapport' => 'array',
            'lignes_ok' => 'integer',
            'lignes_ko' => 'integer',
            'statut' => DataImportStatus::class,
        ];
    }

    /**
     * The user who initiated this import ("auteur").
     *
     * @return BelongsTo<User, DataImport>
     */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

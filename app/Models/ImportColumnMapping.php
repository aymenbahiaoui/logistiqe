<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Remembers, per company and per import type, the column mapping the user
 * confirmed last time (e.g. "Désignation" -> designation), so future imports
 * of the same type pre-fill from this instead of relying solely on fuzzy
 * detection (see ColumnMatcher).
 */
class ImportColumnMapping extends Model
{
    use BelongsToCompany;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'type',
        'mapping',
    ];

    protected function casts(): array
    {
        return [
            'mapping' => 'array',
        ];
    }
}

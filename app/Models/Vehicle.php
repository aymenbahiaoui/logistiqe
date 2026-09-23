<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'nom',
        'capacite',
        'type',
        'cout_par_km_dh',
    ];

    protected function casts(): array
    {
        return [
            'capacite' => 'decimal:3',
            'cout_par_km_dh' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Delivery, Vehicle>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}

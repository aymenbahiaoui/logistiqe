<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * lecture/consommation côté client d'une table possédée par le dépôt
 * Console (voir la migration miroir et docs/architecture-console.md §2/§6
 * dans ce dépôt-là). `verificateur_hash` n'est jamais comparé qu'avec
 * `hash_equals()` (résistant aux attaques temporelles) contre un nouveau
 * hachage du secret reçu — jamais stocké ni comparé en clair.
 */
class ConsoleImpersonationToken extends Model
{
    protected $table = 'console_impersonation_tokens';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'console_user_id',
        'selecteur',
        'verificateur_hash',
        'motif',
        'ip_emission',
        'user_agent_hash_emission',
        'expire_le',
        'consomme_le',
        'ip_consommation',
        'revoque_le',
        'revoque_par',
    ];

    protected function casts(): array
    {
        return [
            'expire_le' => 'datetime',
            'consomme_le' => 'datetime',
            'revoque_le' => 'datetime',
        ];
    }

    public function verifierSecret(string $secret): bool
    {
        return hash_equals($this->verificateur_hash, hash('sha256', $secret));
    }

    public function estExpire(): bool
    {
        return now()->greaterThan($this->expire_le);
    }

    public function dejaConsomme(): bool
    {
        return $this->consomme_le !== null;
    }

    public function estRevoque(): bool
    {
        return $this->revoque_le !== null;
    }

    /**
     * Live re-check for an ALREADY-open support session — see
     * App\Http\Middleware\EnsureSupportSessionIsValid, called on every
     * request, never cached, so a revocation from either side takes effect
     * on the very next request rather than at the session's natural end.
     */
    public function sessionEncoreValide(): bool
    {
        return ! $this->estRevoque();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(string[] $array)
 */
#[Fillable(['id', 'name'])]
class Role extends Model
{
    public const KLANT = 'klant';

    public const MEDEWERKER = 'medewerker';

    public const ADMIN = 'admin';

    protected $table = 'role';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

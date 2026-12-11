<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name'])]
class Role extends Model
{
    public const KLANT = 'klant';

    public const MEDEWERKER = 'medewerker';

    public const ADMIN = 'admin';

    protected $table = 'role';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

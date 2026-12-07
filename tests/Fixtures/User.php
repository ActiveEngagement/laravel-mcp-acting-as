<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property string $email
 */
class User extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}

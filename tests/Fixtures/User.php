<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property string $email
 */
#[Unguarded]
#[Table(name: 'users')]
class User extends Authenticatable {}

<?php

declare(strict_types=1);

namespace AliDev\AiReports\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = ['name', 'email', 'password', 'is_admin', 'country'];

    protected $hidden = ['password', 'remember_token'];

    public function canManageAiReportRules(): bool
    {
        return (bool) $this->is_admin;
    }
}

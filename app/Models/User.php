<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use BJTheCod3r\Docket\Concerns\FilesReports; 
use BJTheCod3r\Docket\Concerns\ReceivesReports;
use BJTheCod3r\Docket\Concerns\IsReportable;

#[Fillable(['name', 'email', 'password', 'employee_id'])]
#[Hidden(['password', 'remember_token'])]
/**
 * @property int|null $tenant_id
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, FilesReports, ReceivesReports, IsReportable;

    /**
     * Get the employee linked to this user.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'employee_id',
            'employee_id'
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'status'];

    public function memberships()
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'organization_memberships')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}

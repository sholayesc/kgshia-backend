<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id', 'actor_type', 'action',
        'resource', 'resource_id', 'metadata', 'ip', 'created_at',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(
        string $actorId,
        string $actorType,
        string $action,
        string $resource,
        ?string $resourceId = null,
        ?array $metadata = null
    ): void {
        static::create([
            'actor_id'    => $actorId,
            'actor_type'  => $actorType,
            'action'      => $action,
            'resource'    => $resource,
            'resource_id' => $resourceId,
            'metadata'    => $metadata,
            'ip'          => request()->ip(),
            'created_at'  => now(),
        ]);
    }
}

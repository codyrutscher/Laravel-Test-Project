<?php

namespace App\Models;

use Database\Factories\AttendeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $event_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $reminder_3d_sent_at
 * @property Carbon|null $reminder_24h_sent_at
 */
class Attendee extends Model
{
    /** @use HasFactory<AttendeeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'name',
        'email',
        'reminder_3d_sent_at',
        'reminder_24h_sent_at',
    ];

    protected $casts = [
        'reminder_3d_sent_at' => 'datetime',
        'reminder_24h_sent_at' => 'datetime',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}

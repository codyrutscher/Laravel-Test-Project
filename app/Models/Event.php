<?php

namespace App\Models;

use App\Support\CityDirectory;
use App\Support\EventImages;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $type
 * @property string $status
 * @property int|null $created_time
 * @property float|null $latitude
 * @property float|null $longitude
 * @property array<string, mixed> $payload
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Attendee, $this>
     */
    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class);
    }

    public function title(): string
    {
        return $this->payload['name'] ?? 'Untitled Event';
    }

    public function description(): string
    {
        return $this->payload['description']
            ?? "Join us for {$this->title()} — a {$this->type} you won't want to miss.";
    }

    /**
     * `created_time` holds the event start as a Unix timestamp (UTC).
     */
    public function startsAt(): ?CarbonImmutable
    {
        return $this->created_time !== null
            ? CarbonImmutable::createFromTimestampUTC($this->created_time)
            : null;
    }

    public function endsAt(): ?CarbonImmutable
    {
        $ends = $this->payload['schedule']['ends_at'] ?? null;

        return $ends !== null
            ? CarbonImmutable::createFromTimestampUTC((int) $ends)
            : null;
    }

    /**
     * @return array{city: string, region: string, country: string, label: string, timezone: string}|null
     */
    public function location(): ?array
    {
        return CityDirectory::resolve($this->latitude, $this->longitude);
    }

    /**
     * Local placeholder image URLs for this event (two or more).
     *
     * @return list<string>
     */
    public function images(): array
    {
        return EventImages::forEvent($this->id, $this->type);
    }
}

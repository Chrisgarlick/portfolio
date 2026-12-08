<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Somebody who gave an email for a gated resource. One row per email.
 *
 * Marketing consent is kept as proof: the wording they agreed to (its
 * version, App\Support\GuideConsent), when, and on which page. Without it,
 * the row is deleted 90 days after the guide was last sent (gdpr:sweep).
 *
 * @property string $id
 * @property string $email
 * @property string|null $first_name
 * @property bool $marketing_consent
 * @property string|null $consent_wording_version
 * @property CarbonImmutable|null $consented_at
 * @property string|null $consent_page
 * @property CarbonImmutable|null $unsubscribed_at
 * @property CarbonImmutable|null $last_requested_at
 */
final class ResourceLead extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    /** Leads without marketing consent are kept this long after the guide was last sent. */
    public const RETENTION_DAYS = 90;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'marketing_consent' => 'boolean',
            'created_at' => 'immutable_datetime',
            'consented_at' => 'immutable_datetime',
            'unsubscribed_at' => 'immutable_datetime',
            'last_requested_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<ResourceDownload, $this> */
    public function downloads(): HasMany
    {
        return $this->hasMany(ResourceDownload::class, 'lead_id');
    }
}

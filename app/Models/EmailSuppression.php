<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An address that asked not to get marketing email again.
 *
 * Holds a SHA-256 of the lower-cased address, not the address, so the
 * record can outlive the lead it came from without being personal data in
 * the clear. Checked before anything other than an email the person has just
 * asked for (the guide itself) is sent.
 *
 * @property string $email_hash
 * @property string $reason
 */
final class EmailSuppression extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public static function hash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }

    public static function suppress(string $email, string $reason): void
    {
        self::query()->firstOrCreate(['email_hash' => self::hash($email)], ['reason' => $reason]);
    }

    public static function isSuppressed(string $email): bool
    {
        return self::query()->where('email_hash', self::hash($email))->exists();
    }

    public static function lift(string $email): void
    {
        self::query()->where('email_hash', self::hash($email))->delete();
    }

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}

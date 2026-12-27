<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\PaymentReminderFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A notice to a person that a unit has an overdue debt, with what it owed then. The database fills in its
 * `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $unit_id
 * @property int $reminder_no
 * @property int $person_id
 * @property string $overdue_amount
 * @property Carbon $oldest_due_on
 * @property string $channel
 * @property string $status
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property int $created_by The user who created it
 */
class PaymentReminder extends Model
{
    public const string CHANNEL_EMAIL = 'email';

    public const string CHANNEL_PORTAL = 'portal';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_SENT = 'sent';

    public const string STATUS_FAILED = 'failed';

    /** @use HasFactory<PaymentReminderFactory> */
    use HasFactory;

    protected $table = 'COL_payment_reminders';

    protected $fillable = ['reminder_no', 'overdue_amount', 'oldest_due_on', 'channel', 'status', 'error', 'sent_at'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'overdue_amount' => 'decimal:2',
            'oldest_due_on'  => 'date',
            'sent_at'        => 'datetime',
        ];
    }

    protected static function newFactory(): PaymentReminderFactory
    {
        return PaymentReminderFactory::new();
    }
}

<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\PaymentAgreementFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Person;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a person agrees to pay, in installments, for the debt of a unit. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $unit_id
 * @property int $person_id
 * @property Carbon $agreed_on
 * @property string $total_amount
 * @property string $status
 * @property string|null $notes
 * @property int $approved_by The user who approved it
 */
class PaymentAgreement extends Model
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_FULFILLED = 'fulfilled';

    public const string STATUS_BROKEN = 'broken';

    public const string STATUS_CANCELLED = 'cancelled';

    /** @use HasFactory<PaymentAgreementFactory> */
    use HasFactory;

    protected $table = 'COL_payment_agreements';

    protected $fillable = ['agreed_on', 'total_amount', 'status', 'notes'];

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
     * @return HasMany<PaymentAgreementInstallment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(PaymentAgreementInstallment::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'agreed_on'    => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function newFactory(): PaymentAgreementFactory
    {
        return PaymentAgreementFactory::new();
    }
}

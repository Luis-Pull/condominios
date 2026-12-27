<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\ExpenseFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * What a condominium spends, with its invoice. A credit note is an expense with a negative amount. The database
 * fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $period_id
 * @property int|null $supplier_id
 * @property int $expense_category_id
 * @property int $fund_id
 * @property int $sector_id
 * @property string $kind
 * @property string $allocation_method
 * @property string $description
 * @property string|null $invoice_number
 * @property Carbon|null $invoice_date
 * @property string $amount
 * @property string $distributable_amount
 * @property string|null $fixed_amount_per_unit
 * @property string $status
 * @property int $created_by The user who created it
 */
class Expense extends Model
{
    public const string KIND_ORDINARY = 'ordinary';

    public const string KIND_EXTRAORDINARY = 'extraordinary';

    public const string KIND_CREDIT_NOTE = 'credit_note';

    public const string ALLOCATION_METHOD_COEFFICIENT = 'coefficient';

    public const string ALLOCATION_METHOD_FIXED_AMOUNT = 'fixed_amount';

    public const string ALLOCATION_METHOD_NONE = 'none';

    public const string STATUS_DRAFT = 'draft';

    public const string STATUS_APPROVED = 'approved';

    public const string STATUS_VOID = 'void';

    /** @use HasFactory<ExpenseFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'BIL_expenses';

    protected $fillable = [
        'kind',
        'allocation_method',
        'description',
        'invoice_number',
        'invoice_date',
        'amount',
        'distributable_amount',
        'fixed_amount_per_unit',
        'status',
    ];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    /**
     * @return BelongsTo<Fund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    /**
     * @return BelongsTo<Sector, $this>
     */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /**
     * @return HasMany<ExpensePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date'          => 'date',
            'amount'                => 'decimal:2',
            'distributable_amount'  => 'decimal:2',
            'fixed_amount_per_unit' => 'decimal:2',
        ];
    }

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }
}

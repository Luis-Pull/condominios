<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\StatementLineFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a statement: the part of an expense, what the unit pays to a fund, or an adjustment. It keeps the
 * coefficient and the amount it was calculated with. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $statement_id
 * @property int $line_no
 * @property int|null $expense_id
 * @property int|null $expense_category_id
 * @property int $fund_id
 * @property string $type
 * @property string $description
 * @property string|null $base_amount
 * @property string|null $coefficient
 * @property string $amount
 * @property string $rounding_adjustment
 */
class StatementLine extends Model
{
    public const string TYPE_EXPENSE_SHARE = 'expense_share';

    public const string TYPE_FUND_CONTRIBUTION = 'fund_contribution';

    public const string TYPE_ADJUSTMENT = 'adjustment';

    /** @use HasFactory<StatementLineFactory> */
    use HasFactory;

    protected $table = 'BIL_statement_lines';

    protected $fillable = [
        'line_no',
        'type',
        'description',
        'base_amount',
        'coefficient',
        'amount',
        'rounding_adjustment',
    ];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Statement, $this>
     */
    public function statement(): BelongsTo
    {
        return $this->belongsTo(Statement::class);
    }

    /**
     * @return BelongsTo<Expense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_amount'         => 'decimal:2',
            'coefficient'         => 'decimal:6',
            'amount'              => 'decimal:2',
            'rounding_adjustment' => 'decimal:2',
        ];
    }

    protected static function newFactory(): StatementLineFactory
    {
        return StatementLineFactory::new();
    }
}

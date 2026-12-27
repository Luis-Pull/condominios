<?php

namespace App\Billing\Models;

use App\Billing\Database\Factories\ExpenseCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What an expense is for, like the elevator, the insurance or the cleaning. It is of the tenant, so its
 * condominiums can be compared. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $name
 * @property string|null $accounting_code Its code in the accounting system
 * @property bool $is_active
 */
class ExpenseCategory extends Model
{
    /** @use HasFactory<ExpenseCategoryFactory> */
    use HasFactory;

    protected $table = 'BIL_expense_categories';

    protected $fillable = ['name', 'accounting_code', 'is_active'];

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ExpenseCategoryFactory
    {
        return ExpenseCategoryFactory::new();
    }
}

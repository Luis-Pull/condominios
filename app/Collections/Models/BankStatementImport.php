<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\BankStatementImportFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A file with a statement of a bank account that is imported. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $bank_account_id
 * @property string $file_hash
 * @property string $file_name
 * @property Carbon|null $period_from
 * @property Carbon|null $period_to
 * @property int $rows_total
 * @property int $rows_imported
 * @property int $rows_duplicated
 * @property int $imported_by The user who imported it
 */
class BankStatementImport extends Model
{
    /** @use HasFactory<BankStatementImportFactory> */
    use HasFactory;

    protected $table = 'COL_bank_statement_imports';

    protected $fillable = [
        'file_hash',
        'file_name',
        'period_from',
        'period_to',
        'rows_total',
        'rows_imported',
        'rows_duplicated',
    ];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<BankAccount, $this>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * @return HasMany<BankTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to'   => 'date',
        ];
    }

    protected static function newFactory(): BankStatementImportFactory
    {
        return BankStatementImportFactory::new();
    }
}

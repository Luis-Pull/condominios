<?php

namespace App\Collections\Models;

use App\Collections\Database\Factories\BankTransactionFactory;
use App\OrgUnits\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A row of a bank statement. An unknown transfer is in review: it is not a payment until a person confirms it. The
 * database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $bank_account_id
 * @property string $fingerprint
 * @property int $bank_statement_import_id
 * @property Carbon $posted_on
 * @property string $amount
 * @property string|null $reference
 * @property string|null $description
 * @property string|null $counterparty_name
 * @property string|null $counterparty_account
 * @property string $status
 * @property array<array-key, mixed> $raw The row as it came in the file
 */
class BankTransaction extends Model
{
    public const string STATUS_UNMATCHED = 'unmatched';

    public const string STATUS_IN_REVIEW = 'in_review';

    public const string STATUS_MATCHED = 'matched';

    public const string STATUS_IGNORED = 'ignored';

    public const string STATUS_REVERSED = 'reversed';

    /** @use HasFactory<BankTransactionFactory> */
    use HasFactory;

    protected $table = 'COL_bank_transactions';

    protected $fillable = [
        'fingerprint',
        'posted_on',
        'amount',
        'reference',
        'description',
        'counterparty_name',
        'counterparty_account',
        'status',
        'raw',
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
     * @return BelongsTo<BankStatementImport, $this>
     */
    public function bankStatementImport(): BelongsTo
    {
        return $this->belongsTo(BankStatementImport::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posted_on' => 'date',
            'amount'    => 'decimal:2',
            'raw'       => 'array',
        ];
    }

    protected static function newFactory(): BankTransactionFactory
    {
        return BankTransactionFactory::new();
    }
}

<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\ImportBatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A spreadsheet that is loaded in the registry of a condominium. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property string $type
 * @property string $file_name
 * @property string $file_hash
 * @property string $status
 * @property int $rows_total
 * @property int $rows_rejected
 * @property int $imported_by The user who loaded it
 */
class ImportBatch extends Model
{
    public const string TYPE_REGISTRY = 'registry';

    public const string TYPE_BALANCES = 'balances';

    public const string STATUS_UPLOADED = 'uploaded';

    public const string STATUS_VALIDATED = 'validated';

    public const string STATUS_APPLIED = 'applied';

    public const string STATUS_DISCARDED = 'discarded';

    /** @use HasFactory<ImportBatchFactory> */
    use HasFactory;

    protected $table = 'REG_import_batches';

    protected $fillable = ['type', 'file_name', 'file_hash', 'status', 'rows_total', 'rows_rejected'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return HasMany<ImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }

    protected static function newFactory(): ImportBatchFactory
    {
        return ImportBatchFactory::new();
    }
}

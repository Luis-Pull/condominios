<?php

namespace App\Registry\Models;

use App\OrgUnits\Models\Site;
use App\Registry\Database\Factories\ImportRowFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A row of a spreadsheet, as it came, and the result of its validation. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property int $import_batch_id
 * @property int $row_number
 * @property array<array-key, mixed> $payload
 * @property string $status
 * @property string|null $error
 */
class ImportRow extends Model
{
    public const string STATUS_VALID = 'valid';

    public const string STATUS_DUPLICATE = 'duplicate';

    public const string STATUS_INCOMPLETE = 'incomplete';

    public const string STATUS_REJECTED = 'rejected';

    public const string STATUS_APPLIED = 'applied';

    /** @use HasFactory<ImportRowFactory> */
    use HasFactory;

    protected $table = 'REG_import_rows';

    protected $fillable = ['row_number', 'payload', 'status', 'error'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<ImportBatch, $this>
     */
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    protected static function newFactory(): ImportRowFactory
    {
        return ImportRowFactory::new();
    }
}

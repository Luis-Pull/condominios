<?php

namespace App\Documents\Models;

use App\Documents\Database\Factories\DocumentFactory;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A file of a condominium, like an invoice, a receipt or the minutes of a meeting. It can be attached to a record
 * of any module, and be private to a unit. The database fills in its `tenant_id`.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $site_id
 * @property string|null $documentable_type
 * @property int|null $documentable_id
 * @property int|null $unit_id
 * @property string $category
 * @property string $title
 * @property string $disk
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property string $checksum
 * @property string $visibility
 * @property int|null $uploaded_by The user who uploaded it
 */
class Document extends Model
{
    public const string CATEGORY_INVOICE = 'invoice';

    public const string CATEGORY_RECEIPT = 'receipt';

    public const string CATEGORY_REPORT = 'report';

    public const string CATEGORY_PAYMENT_PROOF = 'payment_proof';

    public const string CATEGORY_PHOTO = 'photo';

    public const string CATEGORY_BYLAW = 'bylaw';

    public const string CATEGORY_MINUTES = 'minutes';

    public const string CATEGORY_ATTACHMENT = 'attachment';

    public const string VISIBILITY_INTERNAL = 'internal';

    public const string VISIBILITY_COMMITTEE = 'committee';

    public const string VISIBILITY_OWNERS = 'owners';

    public const string VISIBILITY_RESIDENTS = 'residents';

    public const string VISIBILITY_UNIT = 'unit';

    /** @use HasFactory<DocumentFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'DOC_documents';

    protected $fillable = ['category', 'title', 'disk', 'path', 'mime_type', 'size', 'checksum', 'visibility'];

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
     * The record it is attached to, when there is one.
     *
     * @return MorphTo<Model, $this>
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function newFactory(): DocumentFactory
    {
        return DocumentFactory::new();
    }
}

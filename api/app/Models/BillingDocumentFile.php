<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $kind
 * @property string $disk
 * @property string $path
 * @property string $mime_type
 * @property int $size_bytes
 */
class BillingDocumentFile extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const KIND_PDF = 'pdf';

    public const KIND_EN16931 = 'en16931_xml';

    public const KIND_XRECHNUNG = 'xrechnung_ubl';

    public const UPDATED_AT = null;

    protected $fillable = [
        'document_id',
        'kind',
        'disk',
        'path',
        'mime_type',
        'size_bytes',
    ];

    /** @return BelongsTo<BillingDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'document_id');
    }
}

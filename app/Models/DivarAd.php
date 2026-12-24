<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class DivarAd
 *
 * @property int $id
 * @property int $divar_scrap_id
 * @property string $token
 * @property int|null $page
 * @property int|null $mileage_normalized
 * @property int|null $divar_ad_detail_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property DivarScrap $divarScrap
 * @property DivarAdDetail|null $divarAdDetail
 */
class DivarAd extends Model
{
    protected $table = 'divar_ads';

    protected $fillable = [
        'divar_scrap_id',
        'token',
        'page',
        'mileage_normalized',
        'divar_ad_detail_id',
    ];

    protected $casts = [
        'divar_scrap_id' => 'int',
        'page' => 'int',
        'mileage_normalized' => 'int',
        'divar_ad_detail_id' => 'int',
    ];

    public function divarScrap(): BelongsTo
    {
        return $this->belongsTo(DivarScrap::class);
    }

    public function divarAdDetail(): BelongsTo
    {
        return $this->belongsTo(DivarAdDetail::class);
    }
}

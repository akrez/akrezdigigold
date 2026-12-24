<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class DivarAdDetail
 *
 * @property int $id
 * @property string $token
 * @property string|null $title
 * @property int|null $price
 * @property int|null $mileage
 * @property int|null $year
 * @property string|null $district
 * @property string|null $published_at
 * @property string|null $url
 * @property string|null $image_url
 * @property string|null $description
 * @property Carbon|null $validity_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection|DivarAd[] $divarAds
 */
class DivarAdDetail extends Model
{
    protected $table = 'divar_ad_details';

    protected $fillable = [
        'token',
        'title',
        'price',
        'mileage',
        'year',
        'district',
        'published_at',
        'url',
        'image_url',
        'description',
        'validity_date',
    ];

    protected $casts = [
        'price' => 'int',
        'mileage' => 'int',
        'year' => 'int',
        'validity_date' => 'datetime',
    ];

    public function divarAds(): HasMany
    {
        return $this->hasMany(DivarAd::class);
    }
}

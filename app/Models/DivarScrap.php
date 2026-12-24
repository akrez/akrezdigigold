<?php

namespace App\Models;

use App\Enums\DivarCategoryEnum;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class DivarScrap
 *
 * @property int $id
 * @property DivarCategoryEnum $category
 * @property int $city_id
 * @property string|null $brand_model
 * @property string $scrap_key
 * @property Carbon|null $ads_saved_at
 * @property Carbon|null $ads_detail_saved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection|DivarAd[] $divarAds
 */
class DivarScrap extends Model
{
    protected $table = 'divar_scraps';

    protected $fillable = [
        'category',
        'city_id',
        'brand_model',
        'scrap_key',
        'ads_saved_at',
        'ads_detail_saved_at',
    ];

    protected $casts = [
        'category' => DivarCategoryEnum::class,
        'city_id' => 'int',
        'ads_saved_at' => 'datetime',
        'ads_detail_saved_at' => 'datetime',
    ];

    public function divarAds(): HasMany
    {
        return $this->hasMany(DivarAd::class);
    }

    public function cityName(): string
    {
        $cities = config('services.divar.cities', []);
        $city = $cities[$this->city_id] ?? null;

        return $city[app()->getLocale()] ?? $city['fa'] ?? (string) $this->city_id;
    }
}

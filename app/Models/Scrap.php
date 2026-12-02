<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Scrap
 *
 * @property int $id
 * @property string $source
 * @property string $scrap_key
 * @property string $category
 * @property int|null $total_pages
 * @property Carbon|null $products_saved_at
 * @property Carbon|null $variants_saved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection|Page[] $pages
 * @property Collection|Product[] $products
 * @property Collection|Variant[] $variants
 */
class Scrap extends Model
{
    protected $table = 'scraps';

    protected $fillable = [
        'source',
        'scrap_key',
        'category',
        'total_pages',
        'products_saved_at',
        'variants_saved_at',
    ];

    protected $casts = [
        'total_pages' => 'int',
        'products_saved_at' => 'datetime',
        'variants_saved_at' => 'datetime',
    ];

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class);
    }
}

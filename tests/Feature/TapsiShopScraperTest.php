<?php

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Events\ScrapCompletedEvent;
use App\Models\Product;
use App\Models\Scrap;
use App\Models\Variant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('source enum includes tapsishop with translations, favicon, and color', function () {
    expect(SourceEnum::TAPSISHOP->favicon())->toBe('https://tapsi.shop/favicon.ico')
        ->and(SourceEnum::TAPSISHOP->color())->toBe('#FF5B35');

    app()->setLocale('en');
    expect(SourceEnum::TAPSISHOP->trans())->toBe('Tapsishop');

    app()->setLocale('fa');
    expect(SourceEnum::TAPSISHOP->trans())->toBe('تپسی‌شاپ');
});

test('scrap analyze command scrapes tapsishop products and available variants', function () {
    Http::preventStrayRequests();
    Event::fake([ScrapCompletedEvent::class]);

    Http::fake([
        'https://qcommercegw.tapsi.shop/View/v3/SearchView' => function (Request $request) {
            $pageNumber = $request->data()['pageNumber'] ?? 1;

            $items = $pageNumber === 1
                ? [
                    [
                        'product' => [
                            'id' => '1582002410356715520',
                            'hsin' => '1582002410356715521',
                            'name' => 'سکه گرمی پارسیان پایتخت 18 عیار (0.350 گرمی)',
                            'imageUrl' => '/products/uploads/202612/1582002395935760384.jpg',
                        ],
                    ],
                ]
                : [
                    [
                        'product' => [
                            'id' => '1565830490751037441',
                            'hsin' => '1565830480533712901',
                            'name' => 'گوی طلا 18 عیار البرنادو تراش وزن 0.04',
                            'imageUrl' => 'https://assets.tapsi.shop/products/uploads/202610/ball.jpg',
                        ],
                    ],
                ];

            return Http::response([
                'data' => [
                    'searchResult' => [
                        'pageNumber' => $pageNumber,
                        'pageSize' => 1,
                        'totalItems' => 2,
                        'items' => $items,
                    ],
                ],
                'success' => true,
            ], 200);
        },
        'https://qcommercegw.tapsi.shop/Product/Fixed-Product-Content/1582002410356715521' => Http::response([
            'data' => [
                'store' => ['storeName' => 'ساره گالری'],
                'fixedUniqueProductContents' => [
                    [
                        'id' => '1582002410356715520',
                        'name' => 'سکه گرمی پارسیان پایتخت 18 عیار (0.350 گرمی)',
                        'attributes' => [
                            ['name' => 'وزن طلا (گرم)', 'values' => ['۰.۳۵۰']],
                            ['name' => 'عیار (طلا)', 'values' => ['۱۸']],
                        ],
                    ],
                ],
            ],
            'success' => true,
        ], 200),
        'https://qcommercegw.tapsi.shop/Product/Variable-Product-Content/1582002410356715521' => Http::response([
            'data' => [
                'variableUniqueProductContents' => [
                    [
                        'id' => '1582002410356715520',
                        'finalPrice' => 9800000.0,
                        'currency' => 'تومان',
                        'availability' => true,
                    ],
                ],
            ],
            'success' => true,
        ], 200),
        'https://qcommercegw.tapsi.shop/Product/Fixed-Product-Content/1565830480533712901' => Http::response([
            'data' => [
                'store' => ['storeName' => 'گالری سیلورین'],
                'fixedUniqueProductContents' => [
                    [
                        'id' => '1565830490751037441',
                        'name' => 'گوی طلا 18 عیار وزن 0.04',
                        'attributes' => [
                            ['name' => 'وزن طلا (گرم)', 'values' => ['0.04']],
                            ['name' => 'عیار (طلا)', 'values' => ['18']],
                        ],
                    ],
                    [
                        'id' => '1565830492562976769',
                        'name' => 'گوی طلا 18 عیار وزن 0.02',
                        'attributes' => [
                            ['name' => 'وزن طلا (گرم)', 'values' => ['0.02']],
                            ['name' => 'عیار (طلا)', 'values' => ['18']],
                        ],
                    ],
                ],
            ],
            'success' => true,
        ], 200),
        'https://qcommercegw.tapsi.shop/Product/Variable-Product-Content/1565830480533712901' => Http::response([
            'data' => [
                'variableUniqueProductContents' => [
                    [
                        'id' => '1565830490751037441',
                        'finalPrice' => 1633280.0,
                        'currency' => 'تومان',
                        'availability' => true,
                    ],
                    [
                        'id' => '1565830492562976769',
                        'finalPrice' => 867680.0,
                        'currency' => 'تومان',
                        'availability' => false,
                    ],
                ],
            ],
            'success' => true,
        ], 200),
    ]);

    $this->artisan('scrap:analyze', [
        'source' => 'tapsishop',
        'category' => '1300055178696421376',
        '--key' => '20261215200000',
    ])->assertSuccessful();

    $scrap = Scrap::query()
        ->where('source', SourceEnum::TAPSISHOP->name)
        ->where('category', '1300055178696421376')
        ->where('scrap_key', '20261215200000')
        ->first();

    expect($scrap)->not->toBeNull()
        ->and($scrap->total_pages)->toBe(2)
        ->and($scrap->products_saved_at)->not->toBeNull()
        ->and($scrap->variants_saved_at)->not->toBeNull();

    $firstProduct = Product::query()->where('external_id', '1582002410356715521')->first();
    expect($firstProduct)->not->toBeNull()
        ->and($firstProduct->image_url)->toBe('https://assets.tapsi.shop/products/uploads/202612/1582002395935760384.jpg')
        ->and($firstProduct->product_url)->toBe('https://tapsi.shop/product/1582002410356715521');

    $availableVariant = Variant::query()->where('external_id', '1582002410356715520')->first();
    expect($availableVariant)->not->toBeNull()
        ->and($availableVariant->carat)->toBe(CaratEnum::CARAT_18->name)
        ->and($availableVariant->seller)->toBe('ساره گالری')
        ->and($availableVariant->size)->toBe(0.35)
        ->and($availableVariant->price)->toBe(98000000)
        ->and($availableVariant->price_per_gram)->toBe(280000000);

    expect(Variant::query()->where('external_id', '1565830492562976769')->exists())->toBeFalse()
        ->and(Variant::query()->where('external_id', '1565830490751037441')->exists())->toBeTrue();

    Http::assertSent(function (Request $request): bool {
        if ($request->url() !== 'https://qcommercegw.tapsi.shop/View/v3/SearchView') {
            return false;
        }

        $data = $request->data();

        return $data['categoryIds'] === ['1300055178696421376']
            && $data['attributeFilters'] === [];
    });

    Event::assertDispatched(ScrapCompletedEvent::class, fn (ScrapCompletedEvent $event): bool => $event->scrap->is($scrap));
});

test('scrap analyze keeps tapsishop scrap pending when search view fails', function () {
    Http::preventStrayRequests();
    Event::fake([ScrapCompletedEvent::class]);

    Http::fake([
        'https://qcommercegw.tapsi.shop/View/v3/SearchView' => Http::failedConnection(),
    ]);

    $this->artisan('scrap:analyze', [
        'source' => 'tapsishop',
        'category' => '1300055178696421376',
        '--key' => '20261215210000',
    ])->assertSuccessful();

    $scrap = Scrap::query()
        ->where('source', SourceEnum::TAPSISHOP->name)
        ->where('scrap_key', '20261215210000')
        ->first();

    expect($scrap)->not->toBeNull()
        ->and($scrap->total_pages)->toBeNull()
        ->and($scrap->products_saved_at)->toBeNull()
        ->and($scrap->variants_saved_at)->toBeNull();

    Event::assertNotDispatched(ScrapCompletedEvent::class);
});

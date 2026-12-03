<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VariantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $price = intval($this->price);
        $pricePerGram = $this->size > 0 ? intval($price / $this->size) : 0;

        return [
            'id' => $this->id,
            //
            'ttl' => $this->title,
            'siz' => $this->size,
            'url' => $this->product_url,
            'img' => $this->image_url,
            'sel' => $this->seller,
            'src' => $this->source,
            'cat' => $this->category,
            'crt' => $this->carat,
            //
            'prcr' => $price,
            'prcf' => number_format(intval($price / 10)),
            //
            'ppgr' => $pricePerGram,
            'ppgf' => number_format(intval($pricePerGram / 10)),
        ];
    }
}

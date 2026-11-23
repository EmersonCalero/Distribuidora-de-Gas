<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockBalonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'stock_llenos' => $this->stock_llenos,
            'stock_vacios' => $this->stock_vacios,
            'stock_mantenimiento' => $this->stock_mantenimiento,
            'stock_mal_estado' => $this->stock_mal_estado,
            'balon'        => new BalonResource($this->whenLoaded('balon')),
            'almacen'      => new AlmacenResource($this->whenLoaded('almacen')),
        ];
    }
}

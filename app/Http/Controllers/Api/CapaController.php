<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CapaResource;
use App\Models\Capa;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CapaController extends Controller
{
    /**
     * Lista todas las capas con metadatos para el panel del mapa.
     */
    public function index(): AnonymousResourceCollection
    {
        $capas = Capa::query()
            ->withCount('features')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        return CapaResource::collection($capas);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Capa;
use App\Models\Feature;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Capa::class);

        $capas = Capa::query()
            ->withCount('features')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $totalFeatures = (int) Feature::query()->count();
        $ultimaActualizacion = Feature::query()
            ->max('updated_at');

        return view('admin.dashboard', [
            'capas' => $capas,
            'totalCapas' => $capas->count(),
            'totalFeatures' => $totalFeatures,
            'ultimaActualizacion' => $ultimaActualizacion,
        ]);
    }
}

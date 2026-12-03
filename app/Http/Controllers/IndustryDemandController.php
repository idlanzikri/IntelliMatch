<?php

namespace App\Http\Controllers;

use App\Models\IndustryDemand;
use Inertia\Inertia;
use Inertia\Response;

class IndustryDemandController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('discovery/IndustryDemand', [
            'demands' => IndustryDemand::with(['companies' => fn ($query) => $query->orderBy('name')])
                ->orderBy('sector')->orderBy('location')->orderBy('id')->get()
                ->map(fn ($demand) => [
                    'id' => $demand->id,
                    'sector' => $demand->sector,
                    'location' => $demand->location,
                    'demand' => $demand->demand,
                    'cluster' => $demand->cluster,
                    'source' => $demand->source,
                    'companies' => $demand->companies->map(fn ($company) => [
                        'id' => $company->id, 'name' => $company->name,
                    ]),
                ]),
        ]);
    }
}

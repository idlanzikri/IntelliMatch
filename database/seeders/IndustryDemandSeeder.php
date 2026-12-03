<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\IndustryDemand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IndustryDemandSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/industry-demand.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($data) {
            $demands = [];
            foreach ($data['demands'] as $row) {
                $demands[$row['source_id']] = IndustryDemand::updateOrCreate(
                    ['source' => $data['source'], 'source_id' => $row['source_id']],
                    $row,
                );
            }
            $companies = Company::all()->keyBy(fn ($company) => mb_strtolower(trim($company->name)));
            foreach ($data['companies'] as $row) {
                $demand = $demands[$row['source_id']];
                $key = mb_strtolower(trim($row['name']));
                $company = $companies->get($key);
                if (! $company) {
                    $company = new Company;
                    $company->fill([
                        'name' => $row['name'],
                        'industry' => $demand->sector,
                        'location' => $demand->location,
                    ]);
                    $company->save();
                    $companies->put($key, $company);
                }
                $company->industryDemands()->syncWithoutDetaching([$demand->id]);
            }
        });
    }
}

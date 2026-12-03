<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\IndustryDemand;
use App\Models\User;
use Database\Seeders\IndustryDemandSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IndustryDemandSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_preserves_accounts_and_companies_and_is_repeatable(): void
    {
        $user = User::factory()->create();
        $existing = new Company;
        $existing->user_id = $user->id;
        $existing->name = 'Existing company';
        $existing->save();

        $this->seed(IndustryDemandSeeder::class);
        $this->seed(IndustryDemandSeeder::class);

        $this->assertSame(116, Company::count());
        $this->assertSame(44, IndustryDemand::count());
        $this->assertSame(116, DB::table('company_industry_demand')->count());
        $this->assertSame(1, User::count());
        $this->assertSame(0, DB::table('vacancies')->count());
        $this->assertSame($user->id, $existing->fresh()->user_id);
        $this->assertSame(2, Company::where('name', 'Kulim (Malaysia) Berhad')->firstOrFail()->industryDemands()->count());
    }
}

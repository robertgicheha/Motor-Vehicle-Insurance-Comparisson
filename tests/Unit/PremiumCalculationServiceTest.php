<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\Rate;
use App\Services\PremiumCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function company(): Company
    {
        $company = Company::create(['name' => 'Test Co', 'slug' => 'test-co', 'is_active' => true]);

        $rows = [
            ['Premium Rate', 'Premium Rate', ['percentage' => 4, 'min_premium' => 50000, 'value_type' => 'percentage']],
            ['Premium Rate', 'PVT Rate', ['percentage' => 0.5, 'value_type' => 'percentage']],
            ['Premium Rate', 'PLL Per Person', ['value' => 250, 'value_type' => 'fixed']],
            ['Premium Rate', 'Training Levy Rate', ['percentage' => 0.25, 'value_type' => 'percentage']],
            ['Premium Rate', 'Policy Holder Fund Rate', ['percentage' => 0.25, 'value_type' => 'percentage']],
            ['Premium Rate', 'Stamp Duty', ['value' => 40, 'value_type' => 'fixed']],
        ];
        foreach ($rows as [$category, $item, $attrs]) {
            Rate::create(array_merge([
                'company_id' => $company->id,
                'category' => $category,
                'item_name' => $item,
                'vehicle_type' => 'private',
            ], $attrs));
        }

        return $company;
    }

    public function test_total_premium_is_sum_of_components(): void
    {
        $r = (new PremiumCalculationService)->calculate($this->company(), 2000000, 'private', true, 1);

        $this->assertEquals(80000.0, $r['basic_premium']);
        $this->assertEquals(10000.0, $r['pvt_premium']);
        $this->assertEquals(250.0, $r['pll_total']);
        // 0.5% of (80000 + 10000 + 250)
        $this->assertEquals(451.25, $r['levis']);
        $this->assertEquals(40.0, $r['stamp_duty']);
        $this->assertEquals(90741.25, $r['total_premium']);
    }

    public function test_minimum_premium_applies(): void
    {
        $r = (new PremiumCalculationService)->calculate($this->company(), 100000, 'private', false, 1);

        $this->assertEquals(50000.0, $r['basic_premium']);
        $this->assertEquals(0.0, $r['pvt_premium']);
    }

    public function test_company_without_rates_yields_zero_premium(): void
    {
        $company = Company::create(['name' => 'Empty', 'slug' => 'empty', 'is_active' => true]);
        $r = (new PremiumCalculationService)->calculate($company, 1000000, 'private');

        $this->assertEquals(0.0, $r['total_premium']);
    }
}

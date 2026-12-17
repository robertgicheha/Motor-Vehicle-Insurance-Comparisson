<?php

use App\Models\Company;
use App\Models\Rate;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // This is a data patch for an existing underwriting dataset. Fresh
        // databases (including the test database) have no companies yet.
        if (! Company::query()->exists()) {
            return;
        }

        $pioneer = Company::updateOrCreate(
            ['slug' => 'pioneer-insurance'],
            [
                'name' => 'Pioneer Insurance',
                'company_type' => 'psv',
                'is_active' => true,
                'min_sum_insured_psv' => 500000,
            ],
        );

        $upsert = function (int $companyId, string $vehicleType, string $category, string $item, array $attributes = []) {
            Rate::updateOrCreate(
                [
                    'company_id' => $companyId,
                    'vehicle_type' => $vehicleType,
                    'category' => $category,
                    'item_name' => $item,
                ],
                array_merge([
                    'value' => null,
                    'value_type' => 'text',
                    'min_value' => null,
                    'max_value' => null,
                    'percentage' => null,
                    'min_premium' => null,
                    'notes' => null,
                    'is_pvt_inclusive' => false,
                ], $attributes),
            );
        };

        // Corrections found in the Motor Private and Motor PSV sheets.
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'Emergency medical expenses - Occupants')->update(['value' => 75000, 'notes' => 'Kshs. 75,000']);
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'Emergency medical expenses - Third Party')->update(['value' => 75000, 'notes' => 'Kshs. 75,000']);
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'ATM Robbery following Hijacking')->update(['value' => 35000, 'notes' => 'Kshs. 35,000']);
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'Third Party Property Damage Limit')->update(['value' => 20000000, 'notes' => 'Kshs. 20,000,000']);
        Rate::where('company_id', 2)->where('vehicle_type', 'private')->where('item_name', 'Max Age New Business')->update(['value' => 15, 'notes' => 'Age Limit : 15yrs']);
        Rate::where('company_id', 3)->where('vehicle_type', 'psv')->where('item_name', 'Towing & Recovery Expenses')->update(['value' => 30000, 'notes' => 'Kes. 30,000/-']);
        Rate::where('company_id', 3)->where('vehicle_type', 'psv')->where('item_name', 'Authorized Repair')->update(['value' => 30000, 'notes' => 'Kes. 30,000/-']);
        Rate::where('company_id', 3)->where('vehicle_type', 'psv')->where('item_name', 'Premium Rate')->update(['percentage' => 7.5, 'min_premium' => 40000, 'notes' => '7.5% Min Premium- Kes. 40,000/-']);

        $upsert(3, 'psv', 'Additional Cover', 'Motor trade', ['notes' => 'Covered', 'value_type' => 'text']);
        $upsert(3, 'psv', 'Additional Cover', 'No blame, no excess', ['notes' => 'No Cover', 'value_type' => 'text']);

        // Pioneer Insurance - Motor PSV terms.
        $upsert($pioneer->id, 'psv', 'Cover Limits', 'Windscreen / Glass', ['value' => 50000, 'value_type' => 'fixed', 'notes' => 'Kes. 50,000/-']);
        $upsert($pioneer->id, 'psv', 'Cover Limits', 'Car Entertainment', ['value' => 50000, 'value_type' => 'fixed', 'notes' => 'Kes. 50,000/-']);
        $upsert($pioneer->id, 'psv', 'Cover Limits', 'Towing & Recovery Expenses', ['value' => 50000, 'value_type' => 'fixed', 'notes' => 'Kes. 50,000/-']);
        $upsert($pioneer->id, 'psv', 'Cover Limits', 'Authorized Repair', ['value' => 50000, 'value_type' => 'fixed', 'notes' => 'Kes. 50,000/-']);
        $upsert($pioneer->id, 'psv', 'Cover Limits', 'Medical Expenses', ['value' => 30000, 'value_type' => 'fixed', 'notes' => 'Kes. 30,000/-']);
        $upsert($pioneer->id, 'psv', 'Cover Limits', 'Geographical Area', ['notes' => 'East Africa', 'value_type' => 'text']);

        $upsert($pioneer->id, 'psv', 'Third Party Limits', 'Third Party Bodily Injury - Per Person', ['value' => 3000000, 'value_type' => 'fixed', 'notes' => 'Kshs. 3,000,000 per person']);
        $upsert($pioneer->id, 'psv', 'Third Party Limits', 'Third Party Bodily Injury - Per Event', ['value' => 20000000, 'value_type' => 'fixed', 'notes' => 'Kshs. 20,000,000 per event']);
        $upsert($pioneer->id, 'psv', 'Third Party Limits', 'Passenger Liability any one person', ['value' => 3000000, 'value_type' => 'fixed', 'notes' => 'Kshs. 3,000,000 any one person']);
        $upsert($pioneer->id, 'psv', 'Third Party Limits', 'Passenger Liability any one event', ['value' => 20000000, 'value_type' => 'fixed', 'notes' => 'Kshs. 20,000,000 any one event']);
        $upsert($pioneer->id, 'psv', 'Third Party Limits', 'Third Party Property Damage Limit', ['value' => 10000000, 'value_type' => 'fixed', 'notes' => 'Kshs. 10,000,000']);

        $upsert($pioneer->id, 'psv', 'Excess', 'Own Damage', ['percentage' => 5, 'min_value' => 30000, 'value_type' => 'percentage_min', 'notes' => '5% Min Kes. 30,000/-']);
        $upsert($pioneer->id, 'psv', 'Excess', 'Theft With Anti-Theft Device', ['percentage' => 10, 'min_value' => 30000, 'value_type' => 'percentage_min', 'notes' => '10% Min Kes. 30,000/-']);
        $upsert($pioneer->id, 'psv', 'Excess', 'Theft Without Anti-Theft Device', ['percentage' => 20, 'min_value' => 30000, 'value_type' => 'percentage_min', 'notes' => '20% Min Kes. 30,000/-']);
        $upsert($pioneer->id, 'psv', 'Excess', 'Theft with a tracking device', ['percentage' => 5, 'min_value' => 30000, 'value_type' => 'percentage_min', 'notes' => '5% Min Kes. 30,000/-']);
        $upsert($pioneer->id, 'psv', 'Excess', 'Third Party Property Damage', ['value' => 10000, 'value_type' => 'fixed', 'notes' => 'Kes. 10,000/-']);
        $upsert($pioneer->id, 'psv', 'Excess', 'Novice & Young Drivers', ['value' => 7500, 'value_type' => 'fixed', 'notes' => 'Kes. 7,500/- additional']);

        $upsert($pioneer->id, 'psv', 'Additional Cover', 'Including special perils', ['notes' => 'Covered', 'value_type' => 'text']);
        $upsert($pioneer->id, 'psv', 'Additional Cover', 'Motor trade', ['notes' => 'No Cover', 'value_type' => 'text']);
        $upsert($pioneer->id, 'psv', 'Additional Cover', 'No blame, no excess', ['notes' => 'No Cover', 'value_type' => 'text']);
        $upsert($pioneer->id, 'psv', 'Additional Cover', 'Riot, strike and civil commotion', ['notes' => 'Covered', 'value_type' => 'text']);
        $upsert($pioneer->id, 'psv', 'Additional Cover', 'Fatal Personal Accident', ['notes' => 'No Cover', 'value_type' => 'text']);

        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Premium Rate', ['percentage' => 6, 'min_premium' => 40000, 'value_type' => 'percentage', 'is_pvt_inclusive' => true, 'notes' => '6% Min Premium- Kes. 40,000/- Inclusive of PVT']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'PLL Per Person', ['value' => 500, 'value_type' => 'fixed', 'notes' => 'PLL per person - 500/-']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Minimum Sum Insured', ['notes' => 'Minimum Sum Insured- Kes. 500,000', 'value_type' => 'text']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Max Age New Business', ['value' => 15, 'value_type' => 'fixed', 'notes' => 'Maximum Age New business- 15 years']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Excess Protector', ['percentage' => 1.5, 'min_value' => 20000, 'value_type' => 'percentage_min', 'notes' => '1.5% Min Kes. 20,000 for units with 8 Years & below']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Training Levy Rate', ['percentage' => 0.2, 'value_type' => 'percentage', 'notes' => 'Training Levy — 0.2% of the premium']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Policy Holder Fund Rate', ['percentage' => 0.25, 'value_type' => 'percentage', 'notes' => 'Policy Holder Fund — 0.25% of the premium']);
        $upsert($pioneer->id, 'psv', 'Premium Rate', 'Stamp Duty', ['value' => 40, 'value_type' => 'fixed', 'notes' => 'Stamp Duty Kes. 40/-']);
    }

    public function down(): void
    {
        $pioneer = Company::where('slug', 'pioneer-insurance')->first();
        if ($pioneer) {
            Rate::where('company_id', $pioneer->id)->delete();
            $pioneer->delete();
        }

        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'Emergency medical expenses - Occupants')->update(['value' => 50000, 'notes' => 'Kshs. 50,000']);
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'Emergency medical expenses - Third Party')->update(['value' => 50000, 'notes' => 'Kshs. 50,000']);
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'ATM Robbery following Hijacking')->update(['value' => 20000, 'notes' => 'Kshs. 20,000']);
        Rate::where('company_id', 1)->where('vehicle_type', 'private')->where('item_name', 'Third Party Property Damage Limit')->update(['value' => 30000000, 'notes' => 'Kshs. 30,000,000']);
        Rate::where('company_id', 3)->where('vehicle_type', 'psv')->where('item_name', 'Towing & Recovery Expenses')->update(['value' => 50000, 'notes' => 'Kes. 50,000/-']);
        Rate::where('company_id', 3)->where('vehicle_type', 'psv')->where('item_name', 'Authorized Repair')->update(['value' => 50000, 'notes' => 'Kes. 50,000/-']);
        Rate::where('company_id', 3)->where('vehicle_type', 'psv')->where('item_name', 'Premium Rate')->update(['percentage' => 5.5, 'min_premium' => 37500, 'notes' => '5.5% Min Premium- Kes. 37,500/-']);
    }
};

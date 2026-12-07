<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineBatch;
use App\Models\Supplier;
use Carbon\Carbon;

class RealMedicinesSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $suppliers = Supplier::all()->keyBy('code');

        if ($suppliers->isEmpty()) {
            return;
        }

        // Simplify existing category names to everyday Cambodian Khmer & add missing categories
        $khmerCategories = [
            ['code' => 'CAT-ANTI', 'name' => 'ថ្នាំផ្សះ (Antibiotics)', 'description' => 'ថ្នាំផ្សះព្យាបាលរលាកបំពង់ក រលាកទងសួត រលាកផ្លូវទឹកនោម និងមុខរបួស'],
            ['code' => 'CAT-ANAL', 'name' => 'ថ្នាំបំបាត់ឈឺចាប់ និងបញ្ចុះកម្តៅ', 'description' => 'ថ្នាំបញ្ចុះកម្តៅ បំបាត់ឈឺក្បាល ឈឺធ្មេញ និងឈឺសន្លាក់'],
            ['code' => 'CAT-CARD', 'name' => 'ថ្នាំលើសឈាម និងបេះដូង', 'description' => 'ថ្នាំបញ្ចុះសម្ពាធឈាម ជំងឺបេះដូង និងលើសជាតិខ្លាញ់'],
            ['code' => 'CAT-GAST', 'name' => 'ថ្នាំក្រពះ ពោះវៀន និងរាក', 'description' => 'ថ្នាំព្យាបាលរលាកក្រពះ ច្រាលអាស៊ីត ក្អួតចង្អោរ និងរាក'],
            ['code' => 'CAT-RESP', 'name' => 'ថ្នាំផ្តាសាយ ក្អក និងផ្លូវដង្ហើម', 'description' => 'ថ្នាំផ្តាសាយ ក្អកមានស្លេស្ម ហឺត និងអាឡែស៊ី'],
            ['code' => 'CAT-VITA', 'name' => 'សេរ៉ូម វីតាមីន និងថ្នាំបំប៉ន', 'description' => 'សេរ៉ូមបង្គ្រប់ជាតិទឹក វីតាមីន និងជាតិដែក'],
            ['code' => 'CAT-DIAB', 'name' => 'ថ្នាំទឹកនោមផ្អែម', 'description' => 'ថ្នាំបញ្ចុះជាតិស្ករ និងអាំងស៊ុយលីន'],
            ['code' => 'CAT-ANES', 'name' => 'ថ្នាំស្ពឹក លាងរបួស និងសង្គ្រោះបន្ទាន់', 'description' => 'ថ្នាំស្ពឹក ទឹកថ្នាំលាងរបួស និងថ្នាំសង្គ្រោះបន្ទាន់'],
            ['code' => 'CAT-DERM', 'name' => 'ថ្នាំលាបស្បែក (សើស្បែក)', 'description' => 'ក្រែមលាបផ្សិតស្បែក កមរមាស់ រលាកស្បែក និងអាលែកហ្ស៊ី'],
            ['code' => 'CAT-EENT', 'name' => 'ថ្នាំបន្តក់ភ្នែក ត្រចៀក ច្រមុះ', 'description' => 'ថ្នាំបន្តក់ភ្នែកក្រហម រលាកត្រចៀក និងសេរ៉ូមលាងច្រមុះ'],
            ['code' => 'CAT-PARA', 'name' => 'ថ្នាំទម្លាក់សត្វល្អិត និងប៉ារ៉ាស៊ីត', 'description' => 'ថ្នាំទម្លាក់ព្រូនពោះវៀន និងសម្លាប់ប៉ារ៉ាស៊ីត'],
        ];

        foreach ($khmerCategories as $kc) {
            MedicineCategory::updateOrCreate(
                ['code' => $kc['code']],
                ['name' => $kc['name'], 'description' => $kc['description'], 'status' => 'active']
            );
        }

        $categories = MedicineCategory::all()->keyBy('code');

        $cms = $suppliers['SUP-CMS'] ?? $suppliers->first();
        $ppm = $suppliers['SUP-PPM'] ?? $suppliers->first();
        $zue = $suppliers['SUP-ZUE'] ?? $suppliers->first();
        $dksh = $suppliers['SUP-DKSH'] ?? $suppliers->first();

        $realMedicines = [
            // Antibiotics (CAT-ANTI)
            [
                'code' => 'MED-0011',
                'name' => 'Amoxicillin + Clavulanic Acid 1g (Augmentin)',
                'generic_name' => 'Amoxicillin / Clavulanate Potassium',
                'brand_name' => 'Augmentin',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Tablet',
                'strength' => '875mg / 125mg',
                'unit' => 'ប្រអប់ (Box of 14)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំផ្សះប្រឆាំងមេរោគផ្លូវដង្ហើម ផ្លូវទឹកនោម និងការឆ្លងមេរោគស្បែក',
                'batches' => [
                    ['batch_number' => 'AUG-2026-A1', 'supplier' => $zue, 'mfg' => 4, 'exp_months' => 18, 'qty' => 80, 'rem' => 80, 'cost' => 14.50],
                    ['batch_number' => 'AUG-2025-B2', 'supplier' => $dksh, 'mfg' => 14, 'exp_days' => 45, 'qty' => 40, 'rem' => 20, 'cost' => 13.80],
                ],
            ],
            [
                'code' => 'MED-0012',
                'name' => 'Azithromycin 500mg',
                'generic_name' => 'Azithromycin Dihydrate',
                'brand_name' => 'Zithromax',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 30)',
                'min_stock_level' => 25,
                'description' => 'ថ្នាំផ្សះក្រុម Macrolide សម្រាប់រលាកទងសួត និងបំពង់ក',
                'batches' => [
                    ['batch_number' => 'AZI-2026-01', 'supplier' => $zue, 'mfg' => 5, 'exp_months' => 20, 'qty' => 60, 'rem' => 60, 'cost' => 9.20],
                ],
            ],
            [
                'code' => 'MED-0013',
                'name' => 'Metronidazole 500mg',
                'generic_name' => 'Metronidazole',
                'brand_name' => 'Flagyl',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំសម្លាប់បាក់តេរី Anaerobic និងប៉ារ៉ាស៊ីតពោះវៀន',
                'batches' => [
                    ['batch_number' => 'MET-2026-03', 'supplier' => $cms, 'mfg' => 6, 'exp_months' => 16, 'qty' => 100, 'rem' => 100, 'cost' => 4.80],
                ],
            ],
            [
                'code' => 'MED-0014',
                'name' => 'Cefixime 200mg',
                'generic_name' => 'Cefixime Trihydrate',
                'brand_name' => 'Suprax / Cefix',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Capsule',
                'strength' => '200mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 20,
                'description' => 'ថ្នាំផ្សះ Cephalosporin ជំនាន់ទី ៣ លេបតាមមាត់',
                'batches' => [
                    ['batch_number' => 'CFX-2026-01', 'supplier' => $ppm, 'mfg' => 3, 'exp_months' => 22, 'qty' => 50, 'rem' => 50, 'cost' => 16.00],
                ],
            ],
            [
                'code' => 'MED-0015',
                'name' => 'Ampicillin 1g Injection',
                'generic_name' => 'Ampicillin Sodium',
                'brand_name' => 'Ampicillin CMS',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Vial',
                'strength' => '1g',
                'unit' => 'អំពូល (Vial)',
                'min_stock_level' => 40,
                'description' => 'ថ្នាំផ្សះចាក់តាមសរសៃ ឬសាច់ដុំ សម្រាប់អ្នកជំងឺសម្រាកពេទ្យ',
                'batches' => [
                    ['batch_number' => 'AMP-2026-02', 'supplier' => $cms, 'mfg' => 5, 'exp_months' => 15, 'qty' => 200, 'rem' => 180, 'cost' => 0.85],
                ],
            ],

            // Analgesics & Antipyretics (CAT-ANAL)
            [
                'code' => 'MED-0016',
                'name' => 'Ibuprofen 400mg',
                'generic_name' => 'Ibuprofen',
                'brand_name' => 'Brufen / Advil',
                'category_code' => 'CAT-ANAL',
                'dosage_form' => 'Tablet',
                'strength' => '400mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំបំបាត់ការឈឺចាប់ បញ្ចុះកម្តៅ និងប្រឆាំងការរលាក (NSAID)',
                'batches' => [
                    ['batch_number' => 'IBU-2026-11', 'supplier' => $ppm, 'mfg' => 4, 'exp_months' => 19, 'qty' => 120, 'rem' => 120, 'cost' => 5.20],
                    ['batch_number' => 'IBU-2025-04', 'supplier' => $cms, 'mfg' => 16, 'exp_days' => 55, 'qty' => 60, 'rem' => 35, 'cost' => 4.90],
                ],
            ],
            [
                'code' => 'MED-0017',
                'name' => 'Paracetamol 1000mg / 100ml IV',
                'generic_name' => 'Acetaminophen IV Infusion',
                'brand_name' => 'Perfalgan',
                'category_code' => 'CAT-ANAL',
                'dosage_form' => 'Bottle',
                'strength' => '10mg/ml (100ml)',
                'unit' => 'ដប (Bottle)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំបញ្ចុះកម្តៅ និងបំបាត់ការឈឺចាប់តាមសរសៃឈាម (សង្គ្រោះបន្ទាន់/ក្រោយវះកាត់)',
                'batches' => [
                    ['batch_number' => 'PER-2026-07', 'supplier' => $zue, 'mfg' => 3, 'exp_months' => 14, 'qty' => 100, 'rem' => 90, 'cost' => 2.40],
                ],
            ],
            [
                'code' => 'MED-0018',
                'name' => 'Tramadol HCl 50mg',
                'generic_name' => 'Tramadol Hydrochloride',
                'brand_name' => 'Ultram / Tramal',
                'category_code' => 'CAT-ANAL',
                'dosage_form' => 'Capsule',
                'strength' => '50mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 15,
                'description' => 'ថ្នាំបំបាត់ការឈឺចាប់កម្រិតមធ្យមទៅខ្លាំង',
                'batches' => [
                    ['batch_number' => 'TRA-2026-01', 'supplier' => $dksh, 'mfg' => 6, 'exp_months' => 18, 'qty' => 40, 'rem' => 40, 'cost' => 11.50],
                ],
            ],

            // Cardiovascular (CAT-CARD)
            [
                'code' => 'MED-0019',
                'name' => 'Losartan Potassium 50mg',
                'generic_name' => 'Losartan Potassium',
                'brand_name' => 'Cozaar',
                'category_code' => 'CAT-CARD',
                'dosage_form' => 'Tablet',
                'strength' => '50mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 25,
                'description' => 'ថ្នាំបញ្ចុះសម្ពាធឈាម (ARB) សម្រាប់អ្នកជំងឺលើសឈាម',
                'batches' => [
                    ['batch_number' => 'LOS-2026-05', 'supplier' => $zue, 'mfg' => 4, 'exp_months' => 20, 'qty' => 90, 'rem' => 90, 'cost' => 8.40],
                ],
            ],
            [
                'code' => 'MED-0020',
                'name' => 'Atorvastatin 20mg',
                'generic_name' => 'Atorvastatin Calcium',
                'brand_name' => 'Lipitor',
                'category_code' => 'CAT-CARD',
                'dosage_form' => 'Tablet',
                'strength' => '20mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 20,
                'description' => 'ថ្នាំបញ្ចុះជាតិខ្លាញ់ក្នុងឈាម (Statin)',
                'batches' => [
                    ['batch_number' => 'ATO-2026-02', 'supplier' => $dksh, 'mfg' => 5, 'exp_months' => 21, 'qty' => 70, 'rem' => 70, 'cost' => 10.20],
                ],
            ],
            [
                'code' => 'MED-0021',
                'name' => 'Furosemide 40mg',
                'generic_name' => 'Furosemide',
                'brand_name' => 'Lasix',
                'category_code' => 'CAT-CARD',
                'dosage_form' => 'Tablet',
                'strength' => '40mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 20,
                'description' => 'ថ្នាំបញ្ចុះទឹកនោម សម្រាប់ជំងឺខ្សោយបេះដូង និងហើម',
                'batches' => [
                    ['batch_number' => 'FUR-2026-04', 'supplier' => $cms, 'mfg' => 7, 'exp_months' => 17, 'qty' => 60, 'rem' => 60, 'cost' => 3.50],
                ],
            ],

            // Gastrointestinal (CAT-GAST)
            [
                'code' => 'MED-0022',
                'name' => 'Esomeprazole 40mg',
                'generic_name' => 'Esomeprazole Magnesium',
                'brand_name' => 'Nexium',
                'category_code' => 'CAT-GAST',
                'dosage_form' => 'Tablet',
                'strength' => '40mg',
                'unit' => 'ប្រអប់ (Box of 28)',
                'min_stock_level' => 25,
                'description' => 'ថ្នាំព្យាបាលដំបៅក្រពះ និងការច្រាលអាស៊ីតក្រពះ (PPI)',
                'batches' => [
                    ['batch_number' => 'ESO-2026-09', 'supplier' => $zue, 'mfg' => 3, 'exp_months' => 22, 'qty' => 85, 'rem' => 85, 'cost' => 12.80],
                ],
            ],
            [
                'code' => 'MED-0023',
                'name' => 'Domperidone 10mg',
                'generic_name' => 'Domperidone',
                'brand_name' => 'Motilium',
                'category_code' => 'CAT-GAST',
                'dosage_form' => 'Tablet',
                'strength' => '10mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 25,
                'description' => 'ថ្នាំបំបាត់អាការៈក្អួតចង្អោរ និងជួយរំលាយអាហារ',
                'batches' => [
                    ['batch_number' => 'DOM-2026-01', 'supplier' => $ppm, 'mfg' => 5, 'exp_months' => 18, 'qty' => 95, 'rem' => 95, 'cost' => 4.20],
                ],
            ],
            [
                'code' => 'MED-0024',
                'name' => 'ORS (Oral Rehydration Salts)',
                'generic_name' => 'Sodium Chloride + Glucose + Potassium',
                'brand_name' => 'Oresol / Hydrite',
                'category_code' => 'CAT-GAST',
                'dosage_form' => 'Sachet',
                'strength' => '20.5g / 1L',
                'unit' => 'ប្រអប់ (Box of 50)',
                'min_stock_level' => 40,
                'description' => 'ម្សៅអំបិលរ៉ែបង្គ្រប់ជាតិទឹកសម្រាប់អ្នកជំងឺរាក និងក្អួត',
                'batches' => [
                    ['batch_number' => 'ORS-2026-06', 'supplier' => $cms, 'mfg' => 4, 'exp_months' => 24, 'qty' => 150, 'rem' => 150, 'cost' => 3.80],
                ],
            ],

            // Respiratory (CAT-RESP)
            [
                'code' => 'MED-0025',
                'name' => 'Cetirizine 10mg',
                'generic_name' => 'Cetirizine Dihydrochloride',
                'brand_name' => 'Zyrtec',
                'category_code' => 'CAT-RESP',
                'dosage_form' => 'Tablet',
                'strength' => '10mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំបំបាត់អាឡែស៊ី រមាស់ និងហៀរសំបោរ',
                'batches' => [
                    ['batch_number' => 'CET-2026-03', 'supplier' => $ppm, 'mfg' => 3, 'exp_months' => 22, 'qty' => 110, 'rem' => 110, 'cost' => 3.90],
                ],
            ],
            [
                'code' => 'MED-0026',
                'name' => 'Ambroxol HCl 30mg',
                'generic_name' => 'Ambroxol Hydrochloride',
                'brand_name' => 'Mucosolvan',
                'category_code' => 'CAT-RESP',
                'dosage_form' => 'Tablet',
                'strength' => '30mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 25,
                'description' => 'ថ្នាំរំលាយស្លេស្ម សម្រាប់ក្អកមានស្លេស្ម',
                'batches' => [
                    ['batch_number' => 'AMB-2026-02', 'supplier' => $dksh, 'mfg' => 6, 'exp_months' => 16, 'qty' => 75, 'rem' => 75, 'cost' => 5.60],
                ],
            ],

            // Vitamins & IV Fluids (CAT-VITA)
            [
                'code' => 'MED-0027',
                'name' => "Ringer's Lactate Solution 500ml",
                'generic_name' => 'Lactated Ringer Injection',
                'brand_name' => 'Ringer Lactate CMS',
                'category_code' => 'CAT-VITA',
                'dosage_form' => 'Bottle',
                'strength' => '500ml',
                'unit' => 'ដបសេរ៉ូម (Bottle)',
                'min_stock_level' => 80,
                'description' => 'សេរ៉ូមបង្គ្រប់ជាតិទឹក និងអេឡិចត្រូលីត្រតាមសរសៃឈាម',
                'batches' => [
                    ['batch_number' => 'RL-2026-08', 'supplier' => $cms, 'mfg' => 3, 'exp_months' => 18, 'qty' => 250, 'rem' => 220, 'cost' => 0.95],
                    ['batch_number' => 'RL-2025-11', 'supplier' => $cms, 'mfg' => 15, 'exp_days' => 25, 'qty' => 100, 'rem' => 45, 'cost' => 0.90],
                ],
            ],
            [
                'code' => 'MED-0028',
                'name' => 'Dextrose 5% in Water (D5W) 500ml',
                'generic_name' => 'Glucose 5% Intravenous Infusion',
                'brand_name' => 'Dextrose 5%',
                'category_code' => 'CAT-VITA',
                'dosage_form' => 'Bottle',
                'strength' => '5% (500ml)',
                'unit' => 'ដបសេរ៉ូម (Bottle)',
                'min_stock_level' => 60,
                'description' => 'សេរ៉ូមផ្អែមសម្រាប់ផ្តល់ថាមពល និងលាយថ្នាំចាក់តាមសរសៃ',
                'batches' => [
                    ['batch_number' => 'D5W-2026-04', 'supplier' => $cms, 'mfg' => 4, 'exp_months' => 20, 'qty' => 180, 'rem' => 180, 'cost' => 0.95],
                ],
            ],
            [
                'code' => 'MED-0029',
                'name' => 'Vitamin B Complex (B1-B6-B12)',
                'generic_name' => 'Thiamine + Pyridoxine + Cyanocobalamin',
                'brand_name' => 'Neurobion',
                'category_code' => 'CAT-VITA',
                'dosage_form' => 'Tablet',
                'strength' => '100mg/200mg/200mcg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 30,
                'description' => 'វីតាមីនបំប៉នសរសៃប្រសាទ និងកម្លាំង',
                'batches' => [
                    ['batch_number' => 'VBC-2026-05', 'supplier' => $dksh, 'mfg' => 4, 'exp_months' => 21, 'qty' => 100, 'rem' => 100, 'cost' => 7.50],
                ],
            ],
            [
                'code' => 'MED-0030',
                'name' => 'Ferrous Sulfate + Folic Acid',
                'generic_name' => 'Iron 60mg + Folic Acid 400mcg',
                'brand_name' => 'Ferrofol',
                'category_code' => 'CAT-VITA',
                'dosage_form' => 'Tablet',
                'strength' => '60mg / 0.4mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 40,
                'description' => 'ថ្នាំជាតិដែក និងអាស៊ីតហ្វូលិក សម្រាប់ស្ត្រីមានផ្ទៃពោះ និងខ្វះគ្រាប់ឈាម',
                'batches' => [
                    ['batch_number' => 'FEF-2026-02', 'supplier' => $cms, 'mfg' => 5, 'exp_months' => 22, 'qty' => 140, 'rem' => 140, 'cost' => 2.80],
                ],
            ],

            // Antidiabetic (CAT-DIAB)
            [
                'code' => 'MED-0031',
                'name' => 'Gliclazide 80mg',
                'generic_name' => 'Gliclazide',
                'brand_name' => 'Diamicron',
                'category_code' => 'CAT-DIAB',
                'dosage_form' => 'Tablet',
                'strength' => '80mg',
                'unit' => 'ប្រអប់ (Box of 60)',
                'min_stock_level' => 20,
                'description' => 'ថ្នាំបញ្ចុះជាតិស្ករក្នុងឈាមសម្រាប់ជំងឺទឹកនោមផ្អែមប្រភេទ ២',
                'batches' => [
                    ['batch_number' => 'GLI-2026-03', 'supplier' => $zue, 'mfg' => 4, 'exp_months' => 18, 'qty' => 65, 'rem' => 65, 'cost' => 9.80],
                ],
            ],
            [
                'code' => 'MED-0032',
                'name' => 'Insulin Mixtard 30/70 (100 IU/ml)',
                'generic_name' => 'Human Insulin Biphasic Isophane',
                'brand_name' => 'Mixtard 30',
                'category_code' => 'CAT-DIAB',
                'dosage_form' => 'Vial',
                'strength' => '100 IU/ml (10ml)',
                'unit' => 'ដប (Vial)',
                'min_stock_level' => 15,
                'description' => 'អាំងស៊ុយលីនចាក់ក្រោមស្បែកសម្រាប់ព្យាបាលជំងឺទឹកនោមផ្អែម',
                'batches' => [
                    ['batch_number' => 'INS-2026-01', 'supplier' => $dksh, 'mfg' => 2, 'exp_months' => 12, 'qty' => 45, 'rem' => 45, 'cost' => 8.50],
                ],
            ],

            // Anesthetics & Surgery (CAT-ANES)
            [
                'code' => 'MED-0033',
                'name' => 'Lidocaine HCl 2% Injection 20ml',
                'generic_name' => 'Lidocaine Hydrochloride',
                'brand_name' => 'Xylocaine',
                'category_code' => 'CAT-ANES',
                'dosage_form' => 'Vial',
                'strength' => '2% (20ml)',
                'unit' => 'ដប (Vial)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំស្ពឹកសម្រាប់វះកាត់តូចៗ និងដេរមុខរបួស',
                'batches' => [
                    ['batch_number' => 'LID-2026-04', 'supplier' => $cms, 'mfg' => 5, 'exp_months' => 19, 'qty' => 90, 'rem' => 90, 'cost' => 1.25],
                ],
            ],
            [
                'code' => 'MED-0034',
                'name' => 'Povidone-Iodine 10% Solution 500ml',
                'generic_name' => 'Povidone-Iodine',
                'brand_name' => 'Betadine',
                'category_code' => 'CAT-ANES',
                'dosage_form' => 'Bottle',
                'strength' => '10% (500ml)',
                'unit' => 'ដប (Bottle)',
                'min_stock_level' => 25,
                'description' => 'ទឹកថ្នាំលាងសម្អាតមុខរបួស និងសម្លាប់មេរោគមុនវះកាត់',
                'batches' => [
                    ['batch_number' => 'BET-2026-07', 'supplier' => $dksh, 'mfg' => 3, 'exp_months' => 24, 'qty' => 70, 'rem' => 70, 'cost' => 4.50],
                ],
            ],
            [
                'code' => 'MED-0035',
                'name' => 'Hydrocortisone 100mg Injection',
                'generic_name' => 'Hydrocortisone Sodium Succinate',
                'brand_name' => 'Solu-Cortef',
                'category_code' => 'CAT-ANES',
                'dosage_form' => 'Vial',
                'strength' => '100mg',
                'unit' => 'អំពូល (Vial)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំប្រឆាំងការរលាក និងប្រតិកម្មអាឡែស៊ីធ្ងន់ធ្ងរ (សង្គ្រោះបន្ទាន់)',
                'batches' => [
                    ['batch_number' => 'HYD-2026-02', 'supplier' => $zue, 'mfg' => 4, 'exp_months' => 18, 'qty' => 80, 'rem' => 80, 'cost' => 1.80],
                ],
            ],

            // Dermatology / Skin Creams (CAT-DERM)
            [
                'code' => 'MED-0036',
                'name' => 'Clotrimazole 1% Cream 15g (Canesten)',
                'generic_name' => 'Clotrimazole',
                'brand_name' => 'Canesten',
                'category_code' => 'CAT-DERM',
                'dosage_form' => 'Cream',
                'strength' => '1% (15g)',
                'unit' => 'បំពង់ (Tube)',
                'min_stock_level' => 25,
                'description' => 'ក្រែមលាបព្យាបាលផ្សិតស្បែក កមរមាស់ និងស្រែង',
                'batches' => [
                    ['batch_number' => 'CLO-2026-01', 'supplier' => $dksh, 'mfg' => 3, 'exp_months' => 22, 'qty' => 90, 'rem' => 90, 'cost' => 1.45],
                ],
            ],
            [
                'code' => 'MED-0037',
                'name' => 'Hydrocortisone 1% Cream 15g',
                'generic_name' => 'Hydrocortisone Acetate',
                'brand_name' => 'Cortis',
                'category_code' => 'CAT-DERM',
                'dosage_form' => 'Cream',
                'strength' => '1% (15g)',
                'unit' => 'បំពង់ (Tube)',
                'min_stock_level' => 25,
                'description' => 'ក្រែមលាបបំបាត់រលាកស្បែក អាលែកហ្ស៊ី និងកន្ទួលរមាស់',
                'batches' => [
                    ['batch_number' => 'HYC-2026-02', 'supplier' => $ppm, 'mfg' => 4, 'exp_months' => 20, 'qty' => 80, 'rem' => 80, 'cost' => 1.20],
                ],
            ],

            // Eye / Ear / Nose Drops (CAT-EENT)
            [
                'code' => 'MED-0038',
                'name' => 'Chloramphenicol 0.5% Eye Drops 10ml',
                'generic_name' => 'Chloramphenicol',
                'brand_name' => 'Chloram Eye',
                'category_code' => 'CAT-EENT',
                'dosage_form' => 'Drops',
                'strength' => '0.5% (10ml)',
                'unit' => 'ដប (Bottle)',
                'min_stock_level' => 30,
                'description' => 'ថ្នាំបន្តក់ភ្នែកព្យាបាលរលាកភ្នែក និងភ្នែកក្រហម',
                'batches' => [
                    ['batch_number' => 'CHL-2026-03', 'supplier' => $cms, 'mfg' => 3, 'exp_months' => 16, 'qty' => 100, 'rem' => 100, 'cost' => 0.75],
                ],
            ],
            [
                'code' => 'MED-0039',
                'name' => 'Sodium Chloride 0.9% Nasal Drops 15ml',
                'generic_name' => 'Isotonic Saline Nasal Drops',
                'brand_name' => 'Physiomer / Sterimar',
                'category_code' => 'CAT-EENT',
                'dosage_form' => 'Drops',
                'strength' => '0.9% (15ml)',
                'unit' => 'ដប (Bottle)',
                'min_stock_level' => 30,
                'description' => 'ទឹកសេរ៉ូមលាង និងបន្តក់ច្រមុះសម្រាប់កុមារ និងមនុស្សធំ',
                'batches' => [
                    ['batch_number' => 'NAS-2026-01', 'supplier' => $ppm, 'mfg' => 2, 'exp_months' => 24, 'qty' => 120, 'rem' => 120, 'cost' => 0.90],
                ],
            ],

            // Deworming / Antiparasitics (CAT-PARA)
            [
                'code' => 'MED-0040',
                'name' => 'Albendazole 400mg (Zentel)',
                'generic_name' => 'Albendazole',
                'brand_name' => 'Zentel',
                'category_code' => 'CAT-PARA',
                'dosage_form' => 'Tablet',
                'strength' => '400mg',
                'unit' => 'ប្រអប់ (Box of 50)',
                'min_stock_level' => 20,
                'description' => 'ថ្នាំទម្លាក់ព្រូន និងសត្វល្អិតក្នុងពោះវៀន',
                'batches' => [
                    ['batch_number' => 'ALB-2026-04', 'supplier' => $cms, 'mfg' => 5, 'exp_months' => 22, 'qty' => 80, 'rem' => 80, 'cost' => 6.50],
                ],
            ],
            [
                'code' => 'MED-0041',
                'name' => 'Mebendazole 500mg (Vermox)',
                'generic_name' => 'Mebendazole',
                'brand_name' => 'Vermox',
                'category_code' => 'CAT-PARA',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 20,
                'description' => 'ថ្នាំទម្លាក់ព្រូនចង្កឹះ និងព្រូនមូល',
                'batches' => [
                    ['batch_number' => 'MEB-2026-02', 'supplier' => $cms, 'mfg' => 4, 'exp_months' => 20, 'qty' => 70, 'rem' => 70, 'cost' => 4.20],
                ],
            ],

            // Cold & Flu (CAT-RESP)
            [
                'code' => 'MED-0042',
                'name' => 'Tiffy Dey / Decolgen (Paracetamol + CPM + Phenylephrine)',
                'generic_name' => 'Paracetamol 500mg + Chlorpheniramine 2mg',
                'brand_name' => 'Tiffy Dey / Decolgen',
                'category_code' => 'CAT-RESP',
                'dosage_form' => 'Tablet',
                'strength' => '500mg / 2mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 40,
                'description' => 'ថ្នាំផ្តាសាយ បំបាត់ហៀរសំបោរ តឹងច្រមុះ និងគ្រុនក្តៅ',
                'batches' => [
                    ['batch_number' => 'TIF-2026-06', 'supplier' => $zue, 'mfg' => 3, 'exp_months' => 24, 'qty' => 150, 'rem' => 150, 'cost' => 7.80],
                ],
            ],
        ];

        foreach ($realMedicines as $item) {
            $cat = $categories[$item['category_code']] ?? $categories->first();
            $batches = $item['batches'];
            unset($item['category_code'], $item['batches']);
            $item['category_id'] = $cat->id;
            $item['status'] = 'active';

            $medicine = Medicine::firstOrCreate(
                ['code' => $item['code']],
                $item
            );

            foreach ($batches as $b) {
                $expDate = isset($b['exp_days'])
                    ? $today->copy()->addDays($b['exp_days'])
                    : $today->copy()->addMonths($b['exp_months']);

                MedicineBatch::firstOrCreate(
                    [
                        'medicine_id' => $medicine->id,
                        'batch_number' => $b['batch_number'],
                    ],
                    [
                        'supplier_id' => $b['supplier']->id,
                        'manufacturing_date' => $today->copy()->subMonths($b['mfg']),
                        'expiration_date' => $expDate,
                        'received_quantity' => $b['qty'],
                        'remaining_quantity' => $b['rem'],
                        'unit_cost' => $b['cost'],
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}

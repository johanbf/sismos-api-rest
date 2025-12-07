<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Amazonas',
                'code' => '01',
                'capital' => 'Chachapoyas',
                'latitude' => -6.2317,
                'longitude' => -77.8690,
                'population' => 379384,
                'area_km2' => 39249.13,
                'is_active' => true
            ],
            [
                'name' => 'Áncash',
                'code' => '02',
                'capital' => 'Huaraz',
                'latitude' => -9.5278,
                'longitude' => -77.5281,
                'population' => 1083519,
                'area_km2' => 35814.81,
                'is_active' => true
            ],
            [
                'name' => 'Apurímac',
                'code' => '03',
                'capital' => 'Abancay',
                'latitude' => -13.6339,
                'longitude' => -72.8814,
                'population' => 405759,
                'area_km2' => 20895.79,
                'is_active' => true
            ],
            [
                'name' => 'Arequipa',
                'code' => '04',
                'capital' => 'Arequipa',
                'latitude' => -16.4090,
                'longitude' => -71.5375,
                'population' => 1382730,
                'area_km2' => 63345.39,
                'is_active' => true
            ],
            [
                'name' => 'Ayacucho',
                'code' => '05',
                'capital' => 'Ayacucho',
                'latitude' => -13.1631,
                'longitude' => -74.2236,
                'population' => 616176,
                'area_km2' => 43814.80,
                'is_active' => true
            ],
            [
                'name' => 'Cajamarca',
                'code' => '06',
                'capital' => 'Cajamarca',
                'latitude' => -7.1644,
                'longitude' => -78.5006,
                'population' => 1341019,
                'area_km2' => 33247.85,
                'is_active' => true
            ],
            [
                'name' => 'Callao',
                'code' => '07',
                'capital' => 'Callao',
                'latitude' => -12.0566,
                'longitude' => -77.1181,
                'population' => 994494,
                'area_km2' => 146.98,
                'is_active' => true
            ],
            [
                'name' => 'Cusco',
                'code' => '08',
                'capital' => 'Cusco',
                'latitude' => -13.5319,
                'longitude' => -71.9675,
                'population' => 1205527,
                'area_km2' => 71986.50,
                'is_active' => true
            ],
            [
                'name' => 'Huancavelica',
                'code' => '09',
                'capital' => 'Huancavelica',
                'latitude' => -12.7875,
                'longitude' => -74.9736,
                'population' => 347639,
                'area_km2' => 22131.47,
                'is_active' => true
            ],
            [
                'name' => 'Huánuco',
                'code' => '10',
                'capital' => 'Huánuco',
                'latitude' => -9.9297,
                'longitude' => -76.2397,
                'population' => 721047,
                'area_km2' => 36848.85,
                'is_active' => true
            ],
            [
                'name' => 'Ica',
                'code' => '11',
                'capital' => 'Ica',
                'latitude' => -14.0680,
                'longitude' => -75.7255,
                'population' => 850765,
                'area_km2' => 21327.83,
                'is_active' => true
            ],
            [
                'name' => 'Junín',
                'code' => '12',
                'capital' => 'Huancayo',
                'latitude' => -12.0669,
                'longitude' => -75.2064,
                'population' => 1246038,
                'area_km2' => 44049.13,
                'is_active' => true
            ],
            [
                'name' => 'La Libertad',
                'code' => '13',
                'capital' => 'Trujillo',
                'latitude' => -8.1116,
                'longitude' => -79.0289,
                'population' => 1778080,
                'area_km2' => 25599.90,
                'is_active' => true
            ],
            [
                'name' => 'Lambayeque',
                'code' => '14',
                'capital' => 'Chiclayo',
                'latitude' => -6.7714,
                'longitude' => -79.8408,
                'population' => 1197260,
                'area_km2' => 14231.30,
                'is_active' => true
            ],
            [
                'name' => 'Lima',
                'code' => '15',
                'capital' => 'Lima',
                'latitude' => -12.0464,
                'longitude' => -77.0428,
                'population' => 9485405,
                'area_km2' => 34801.59,
                'is_active' => true
            ],
            [
                'name' => 'Loreto',
                'code' => '16',
                'capital' => 'Iquitos',
                'latitude' => -3.7491,
                'longitude' => -73.2538,
                'population' => 883510,
                'area_km2' => 368851.95,
                'is_active' => true
            ],
            [
                'name' => 'Madre de Dios',
                'code' => '17',
                'capital' => 'Puerto Maldonado',
                'latitude' => -12.5990,
                'longitude' => -69.1891,
                'population' => 141070,
                'area_km2' => 85182.63,
                'is_active' => true
            ],
            [
                'name' => 'Moquegua',
                'code' => '18',
                'capital' => 'Moquegua',
                'latitude' => -17.1956,
                'longitude' => -70.9353,
                'population' => 174863,
                'area_km2' => 15733.97,
                'is_active' => true
            ],
            [
                'name' => 'Pasco',
                'code' => '19',
                'capital' => 'Cerro de Pasco',
                'latitude' => -10.6881,
                'longitude' => -76.2572,
                'population' => 254065,
                'area_km2' => 25319.59,
                'is_active' => true
            ],
            [
                'name' => 'Piura',
                'code' => '20',
                'capital' => 'Piura',
                'latitude' => -5.1945,
                'longitude' => -80.6328,
                'population' => 1856809,
                'area_km2' => 35892.49,
                'is_active' => true
            ],
            [
                'name' => 'Puno',
                'code' => '21',
                'capital' => 'Puno',
                'latitude' => -15.8431,
                'longitude' => -70.0236,
                'population' => 1172697,
                'area_km2' => 71999.00,
                'is_active' => true
            ],
            [
                'name' => 'San Martín',
                'code' => '22',
                'capital' => 'Moyobamba',
                'latitude' => -6.0381,
                'longitude' => -76.9711,
                'population' => 813381,
                'area_km2' => 51253.31,
                'is_active' => true
            ],
            [
                'name' => 'Tacna',
                'code' => '23',
                'capital' => 'Tacna',
                'latitude' => -18.0066,
                'longitude' => -70.2461,
                'population' => 329332,
                'area_km2' => 16075.89,
                'is_active' => true
            ],
            [
                'name' => 'Tumbes',
                'code' => '24',
                'capital' => 'Tumbes',
                'latitude' => -3.5669,
                'longitude' => -80.4514,
                'population' => 224863,
                'area_km2' => 4669.20,
                'is_active' => true
            ],
            [
                'name' => 'Ucayali',
                'code' => '25',
                'capital' => 'Pucallpa',
                'latitude' => -8.3833,
                'longitude' => -74.5500,
                'population' => 496459,
                'area_km2' => 101830.55,
                'is_active' => true
            ]
        ];

        foreach ($departments as $department) {
            Department::create($department);
        }
    }
}

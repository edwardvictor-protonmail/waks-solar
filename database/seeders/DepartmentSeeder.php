<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['Hotels Department', 'hotels'],
            ['Hospitals Department', 'hospitals'],
            ['Rental Houses Department', 'rental-houses'],
            ['Rental Shops Department', 'rental-shops'],
            ['Vehicles Department', 'vehicles'],
            ['Farms Department', 'farms'],
            ['Livestock and Mammals Department', 'livestock-and-mammals'],
            ['Poultry and Chicken Farming Department', 'poultry-and-chicken-farming'],
            ['Pure Water Department', 'pure-water'],
            ['Pottery Department', 'pottery'],
            ['Book and Publishing Department', 'book-and-publishing'],
            ['Furniture Department', 'furniture'],
            ['Warehouses Department', 'warehouses'],
            ['Provision Stores Department', 'provision-stores'],
            ['Palm Oil Department', 'palm-oil'],
            ['Rice Farming Department', 'rice-farming'],
            ['Bakery Department', 'bakery'],
            ['Fishing Department', 'fishing'],
            ['Solar Energy Business Department', 'solar-energy-business'],
            ['Construction and Property Development Department', 'construction-and-property-development'],
        ];

        foreach ($departments as [$name, $slug]) {
            Department::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => 'Official department information is awaiting company approval.',
                    'status' => 'draft',
                    'is_published' => false,
                ],
            );
        }
    }
}

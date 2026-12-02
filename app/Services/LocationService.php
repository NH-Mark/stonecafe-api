<?php

namespace App\Services;

use App\Models\Location;
use App\Models\MenuCategory;
use App\Models\MenuItem;


class LocationService
{


    public function create(array $data): Location
    {
        $location = Location::create([

            'name' => $data['name'],

            'code' => $data['code'],

            'address' => $data['address'] ?? null,

            'phone' => $data['phone'] ?? null,

            'status' => $data['status'] ?? true,

        ]);


        foreach (MenuItem::query()->select(['id', 'active'])->cursor() as $menuItem) {

            $menuItem->locations()->syncWithoutDetaching([

                $location->id => ['active' => (bool) $menuItem->active],

            ]);

        }


        foreach (MenuCategory::query()->select(['id', 'active'])->cursor() as $category) {

            $category->locations()->syncWithoutDetaching([

                $location->id => ['active' => (bool) $category->active],

            ]);

        }


        return $location;

    }



    public function update(
        Location $location,
        array $data
    ): Location
    {

        $location->update([

            'name' => $data['name'],

            'code' => $data['code'],

            'address' => $data['address'] ?? null,

            'phone' => $data['phone'] ?? null,

            'status' => $data['status'] ?? true,

        ]);


        return $location;

    }



    public function delete(
        Location $location
    ): bool
    {

        return $location->delete();

    }


}
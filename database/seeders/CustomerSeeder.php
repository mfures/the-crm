<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * The list is fixed and matched by email, so seeding again adds no duplicates
     * and does not overwrite customers that were edited in the meantime.
     */
    public function run(): void
    {
        $customers = [
            ['Ana Horvat', 'ana.horvat@example.com', '+385 91 555 0101'],
            ['Marko Kovačević', 'marko.kovacevic@example.com', '+385 98 555 0102'],
            ['Ivana Babić', 'ivana.babic@example.com', '+385 95 555 0103'],
            ['Luka Marić', 'luka.maric@example.com', null],
            ['Petra Jurić', 'petra.juric@example.com', '+385 99 555 0105'],
            ['Tomislav Novak', 'tomislav.novak@example.com', '+385 91 555 0106'],
            ['Maja Knežević', 'maja.knezevic@example.com', '+385 92 555 0107'],
            ['Filip Vuković', 'filip.vukovic@example.com', null],
            ['Katarina Božić', 'katarina.bozic@example.com', '+385 98 555 0109'],
            ['Nikola Perić', 'nikola.peric@example.com', '+385 97 555 0110'],
            ['Emma Johnson', 'emma.johnson@example.com', '+1 202 555 0111'],
            ['Oliver Smith', 'oliver.smith@example.com', '+44 20 7946 0112'],
            ['Sophie Martin', 'sophie.martin@example.com', '+33 1 99 00 01 13'],
            ['Lukas Müller', 'lukas.mueller@example.com', '+49 30 23125 114'],
            ['Giulia Rossi', 'giulia.rossi@example.com', null],
            ['Carlos García', 'carlos.garcia@example.com', '+34 600 555 116'],
            ['Eva Svobodová', 'eva.svobodova@example.com', '+420 601 555 117'],
            ['Jan Kowalski', 'jan.kowalski@example.com', '+48 601 555 118'],
            ['Sara Zupančič', 'sara.zupancic@example.com', '+386 40 555 119'],
            ['Daniel Nagy', 'daniel.nagy@example.com', '+36 20 555 0120'],
        ];

        foreach ($customers as [$name, $email, $phone]) {
            Customer::firstOrCreate(['email' => $email], ['name' => $name, 'phone' => $phone]);
        }
    }
}

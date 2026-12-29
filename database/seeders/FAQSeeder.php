<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class FAQSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'question' => 'How do I select MBS medical items?',
                'answer' => 'You can browse or search the MBS list inside the app.Select one or more items and add them to your cart before submitting the bill.',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'question' => 'Can I add multiple MBS items to one bill?',
                'answer' => 'You can browse or search the MBS list inside the app.Select one or more items and add them to your cart before submitting the bill.',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'question' => 'Can I view details of each MBS item before adding it?',
                'answer' => 'You can browse or search the MBS list inside the app.Select one or more items and add them to your cart before submitting the bill.',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'question' => 'How do I create a medical bill after selecting items?',
                'answer' => 'You can browse or search the MBS list inside the app.Select one or more items and add them to your cart before submitting the bill.',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'question' => 'Can I delete an MBS item from my cart?',
                'answer' => 'You can browse or search the MBS list inside the app.Select one or more items and add them to your cart before submitting the bill.',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'question' => 'How do I create a medical bill after selecting items?',
                'answer' => 'You can browse or search the MBS list inside the app.Select one or more items and add them to your cart before submitting the bill.',
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        DB::table(config('tables.faq'))->insert($data);
    }
}

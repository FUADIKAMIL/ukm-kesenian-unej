<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Content;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        foreach (array_reverse(json_decode(file_get_contents(__DIR__.'/content.json'),true,512,JSON_THROW_ON_ERROR)) as $item) {
            unset($item['id']);
            $item['date'] = $item['date'] ?: null;
            Content::firstOrCreate(['section'=>$item['section'],'slug'=>$item['slug']],$item);
        }
    }
}

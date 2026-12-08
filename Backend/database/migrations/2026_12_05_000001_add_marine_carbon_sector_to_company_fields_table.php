<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $name = 'Marine Carbon Management and Markets';
        $nameId = 'Manajemen dan Pasar Karbon Kelautan';

        $existingByName = DB::table('company_fields')->where('name', $name)->first();

        if ($existingByName) {
            if (empty($existingByName->name_id)) {
                DB::table('company_fields')
                    ->where('id', $existingByName->id)
                    ->update(['name_id' => $nameId, 'updated_at' => now()]);
            }
        } else {
            $idTaken = DB::table('company_fields')->where('id', 14)->exists();
            $payload = [
                'name'       => $name,
                'name_id'    => $nameId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (!$idTaken) {
                $payload['id'] = 14;
            }
            DB::table('company_fields')->insert($payload);
        }

        Cache::forget('public_lookups');
    }

    public function down(): void
    {
        DB::table('company_fields')
            ->where('name', 'Marine Carbon Management and Markets')
            ->delete();

        Cache::forget('public_lookups');
    }
};

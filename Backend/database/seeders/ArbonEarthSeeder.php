<?php

namespace Database\Seeders;

use App\Enums\RoleId;
use App\Models\BecdexCategory;
use App\Models\Certificate;
use App\Models\CertificateUser;
use App\Models\CompanyDetail;
use App\Models\CompanyField;
use App\Models\Submission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ArbonEarthSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $email = 'arbonearth@becdex.com';
            $passwordPlain = 'ArbonEarth2026!';

            $fieldId = CompanyField::where('name', 'Marine Biotechnology and Bioproducts Processing')->value('id') ?? 10;
            $certId = Certificate::where('category', 'standard')->value('id') ?? 12;
            $categoryId = BecdexCategory::where('name', 'like', '%Standard%')->value('id') ?? 2;

            // Reuse existing user if PT Arbon Earth Indonesia already registered, otherwise create/update by email
            $user = User::where('email', $email)
                ->orWhere('name', 'PT Arbon Earth Indonesia')
                ->first();

            if ($user) {
                $user->update([
                    'name'              => 'PT Arbon Earth Indonesia',
                    'email'             => $user->email ?: $email,
                    'password'          => Hash::make($passwordPlain),
                    'role_id'           => RoleId::Company->value,
                    'is_active'         => 1,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            } else {
                $user = User::create([
                    'name'              => 'PT Arbon Earth Indonesia',
                    'email'             => $email,
                    'password'          => Hash::make($passwordPlain),
                    'role_id'           => RoleId::Company->value,
                    'is_active'         => 1,
                    'email_verified_at' => now(),
                ]);
            }

            CompanyDetail::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_phone'      => '0819-9774-0399',
                    'company_country'    => 'ID',
                    'company_field_id'   => $fieldId,
                    'pic_name'           => 'PIC PT Arbon Earth Indonesia',
                    'pic_position'       => 'Director',
                    'pic_email'          => $user->email,
                    'pic_phone'          => '0819-9774-0399',
                    'becdex_category_id' => $categoryId,
                    'address'            => '4FC5+JVM Red, Pemongkong, Jerowaru, Kabupaten Lombok Timur, Nusa Tenggara Bar. 83672',
                    'description'        => 'PT Arbon Earth Indonesia adalah perusahaan di sektor Bioteknologi Kelautan dan Pemrosesan Bioproduk yang berkomitmen terhadap praktik ekonomi biru berkelanjutan.',
                    'description_en'     => 'PT Arbon Earth Indonesia is a company operating in the Marine Biotechnology and Bioproducts Processing sector committed to sustainable blue economy practices.',
                ]
            );

            $submission = Submission::where('user_id', $user->id)->latest()->first();
            if (!$submission) {
                $submission = Submission::create([
                    'user_id'              => $user->id,
                    'submission_status_id' => 5, // Certified
                    'initial_score'        => 76.00,
                    'valid_score'          => 76.00,
                    'survey_score'         => 76.00,
                    'revision_count'       => 0,
                    'current_upload_phase' => 1,
                    'reason'               => 'Diterbitkan langsung ke katalog oleh Admin (Direct Issue)',
                ]);
            } else {
                $submission->update([
                    'submission_status_id' => 5,
                    'initial_score'        => $submission->initial_score > 0 ? $submission->initial_score : 76.00,
                    'valid_score'          => $submission->valid_score > 0 ? $submission->valid_score : 76.00,
                    'survey_score'         => $submission->survey_score > 0 ? $submission->survey_score : 76.00,
                ]);
            }

            CertificateUser::updateOrCreate(
                ['submission_id' => $submission->id],
                [
                    'certificate_id'   => $certId,
                    'user_id'          => $user->id,
                    'mmic'             => 'BICCID008112026',
                    'direktur'         => 'Kaisar Akhir',
                    'published_at'     => Carbon::parse('2026-12-04'),
                    'valid_until'      => Carbon::parse('2029-12-03'),
                    'is_approved'      => true,
                    'is_detail_public' => true,
                ]
            );
        });

        Cache::forget('verified_companies_p1');

        $this->command?->info('✓ PT Arbon Earth Indonesia (BICCID008112026) berhasil di-seed dan dipublikasikan ke katalog.');
    }
}

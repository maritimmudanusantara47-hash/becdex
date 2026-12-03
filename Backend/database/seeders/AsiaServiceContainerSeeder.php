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

class AsiaServiceContainerSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $email = 'asiaservicecontainer@becdex.com';
            $passwordPlain = 'AsiaService2026!';

            $fieldId = CompanyField::where('name', 'Maritime Transport, Shipping, and Ports')->value('id') ?? 11;
            $certId = Certificate::where('category', 'standard')->value('id') ?? 12;
            $categoryId = BecdexCategory::where('name', 'like', '%Standard%')->value('id') ?? 2;

            // Reuse existing user if PT. Asia Service Container already registered, otherwise create/update by email
            $user = User::where('email', $email)
                ->orWhere('name', 'PT. Asia Service Container')
                ->orWhere('name', 'PT Asia Service Container')
                ->first();

            if ($user) {
                $user->update([
                    'name'              => 'PT. Asia Service Container',
                    'email'             => $user->email ?: $email,
                    'password'          => Hash::make($passwordPlain),
                    'role_id'           => RoleId::Company->value,
                    'is_active'         => 1,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            } else {
                $user = User::create([
                    'name'              => 'PT. Asia Service Container',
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
                    'company_phone'      => '-',
                    'company_country'    => 'ID',
                    'company_field_id'   => $fieldId,
                    'pic_name'           => 'PIC PT. Asia Service Container',
                    'pic_position'       => 'Director',
                    'pic_email'          => $user->email,
                    'pic_phone'          => '-',
                    'becdex_category_id' => $categoryId,
                    'address'            => 'Bizpark Commercial Estate Blok A1 No. 5, Jalan Raya Bekasi KM 21,5 - Rawaterate, Jakarta Timur 13920',
                    'description'        => 'PT. Asia Service Container adalah perusahaan di sektor Transportasi Maritim, Pelayaran, dan Pelabuhan yang berkomitmen terhadap praktik ekonomi biru berkelanjutan.',
                    'description_en'     => 'PT. Asia Service Container is a company operating in the Maritime Transport, Shipping, and Ports sector committed to sustainable blue economy practices.',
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
                    'mmic'             => 'BICCID009122026',
                    'direktur'         => 'Kaisar Akhir',
                    'published_at'     => Carbon::parse('2026-12-04'),
                    'valid_until'      => Carbon::parse('2029-12-03'),
                    'is_approved'      => true,
                    'is_detail_public' => true,
                ]
            );
        });

        Cache::forget('verified_companies_p1');

        $this->command?->info('✓ PT. Asia Service Container (BICCID009122026) berhasil di-seed dan dipublikasikan ke katalog.');
    }
}

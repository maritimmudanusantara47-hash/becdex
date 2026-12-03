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

class AsdpIndonesiaFerrySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $email = 'asdp@becdex.com';
            $passwordPlain = 'AsdpFerry2026!';

            $fieldId = CompanyField::where('name', 'Maritime Transport, Shipping, and Ports')->value('id') ?? 11;
            $certId = Certificate::where('category', 'standard')->value('id') ?? 12;
            $categoryId = BecdexCategory::where('name', 'like', '%Standard%')->value('id') ?? 2;

            $user = User::where('email', $email)
                ->orWhere('name', 'PT ASDP Indonesia Ferry Persero')
                ->orWhere('name', 'PT ASDP Indonesia Ferry (Persero)')
                ->first();

            if ($user) {
                $user->update([
                    'name'              => 'PT ASDP Indonesia Ferry Persero',
                    'email'             => $user->email ?: $email,
                    'password'          => Hash::make($passwordPlain),
                    'role_id'           => RoleId::Company->value,
                    'is_active'         => 1,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            } else {
                $user = User::create([
                    'name'              => 'PT ASDP Indonesia Ferry Persero',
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
                    'pic_name'           => 'PIC PT ASDP Indonesia Ferry Persero',
                    'pic_position'       => 'Director',
                    'pic_email'          => $user->email,
                    'pic_phone'          => '-',
                    'becdex_category_id' => $categoryId,
                    'address'            => 'Jl. Jend. Ahmad Yani KAV. 52 A, Cempaka Putih Timur, Cempaka Putih, Jakarta Pusat 10510',
                    'description'        => 'PT ASDP Indonesia Ferry Persero adalah perusahaan di sektor Transportasi Maritim, Pelayaran, dan Pelabuhan yang berkomitmen terhadap praktik ekonomi biru berkelanjutan.',
                    'description_en'     => 'PT ASDP Indonesia Ferry Persero is a company operating in the Maritime Transport, Shipping, and Ports sector committed to sustainable blue economy practices.',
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
                    'mmic'             => 'BICCID010122026',
                    'direktur'         => 'Kaisar Akhir',
                    'published_at'     => Carbon::parse('2026-12-04'),
                    'valid_until'      => Carbon::parse('2029-12-03'),
                    'is_approved'      => true,
                    'is_detail_public' => true,
                ]
            );
        });

        Cache::forget('verified_companies_p1');

        $this->command?->info('✓ PT ASDP Indonesia Ferry Persero (BICCID010122026) berhasil di-seed dan dipublikasikan ke katalog.');
    }
}

<?php

namespace Database\Seeders;

use App\Enums\RoleId;
use App\Models\Answer;
use App\Models\BecdexCategory;
use App\Models\Certificate;
use App\Models\CertificateUser;
use App\Models\CompanyDetail;
use App\Models\CompanyField;
use App\Models\Document;
use App\Models\FieldSurvey;
use App\Models\Question;
use App\Models\Submission;
use App\Models\SubmissionPerIndicator;
use App\Models\User;
use App\Services\CertificateNumberService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SelarasLogistikCertificateSeeder extends Seeder
{
    /**
     * Seed a certified company account and approved BECdex certificate
     * for PT Selaras Logistik Indonesia.
     *
     * Run with:
     *   php artisan db:seed --class=SelarasLogistikCertificateSeeder
     */
    public function run(): void
    {
        $questions    = Question::all();
        $indicatorIds = $questions->pluck('indicator_id')->unique()->values();
        $adminUser    = User::whereIn('role_id', RoleId::adminRoleIds())->first();
        $publishedAt  = Carbon::now();

        // ── 1. Create or update Company User ────────────────────────────────────
        $user = User::updateOrCreate(
            ['email' => 'selaraslogistik@becdex.com'],
            [
                'name'              => 'PT Selaras Logistik Indonesia',
                'password'          => Hash::make('password123'),
                'role_id'           => RoleId::Company->value,
                'is_active'         => 1,
                'email_verified_at' => now(),
            ]
        );

        // ── 2. Create or update Company Detail ──────────────────────────────────
        $companyFieldId = CompanyField::where('name', 'like', '%Maritime Transport%')
            ->orWhere('name', 'like', '%Shipping%')
            ->orWhere('name', 'like', '%Logistik%')
            ->value('id')
            ?? CompanyField::query()->value('id');

        $becdexCategoryId = BecdexCategory::where('name', 'like', '%Excellent%')->value('id')
            ?? BecdexCategory::orderByDesc('max_score')->value('id');

        $companyDetailData = [
            'company_phone'      => '02143901234',
            'company_country'    => 'ID',
            'company_field_id'   => $companyFieldId,
            'pic_name'           => 'Hendra Wijaya',
            'pic_position'       => 'Direktur Operasional',
            'pic_email'          => 'selaraslogistik@becdex.com',
            'pic_phone'          => '081287654321',
            'becdex_category_id' => $becdexCategoryId,
            'brand_name'         => 'Selaras Logistik',
            'description'        => 'Perusahaan logistik dan transportasi maritim terpadu yang berkomitmen pada operasional pelayaran berkelanjutan dan ramah lingkungan.',
            'street_address'     => 'Jl. Yos Sudarso Kav. 28',
            'district'           => 'Tanjung Priok',
            'city'               => 'Jakarta Utara',
            'province'           => 'DKI Jakarta',
            'postal_code'        => '14320',
            'website'            => 'https://selaraslogistik.co.id',
        ];

        if (Schema::hasColumn('company_details', 'description_en')) {
            $companyDetailData['description_en'] = 'Integrated maritime logistics and transport company committed to sustainable and environmentally responsible shipping operations.';
        }

        CompanyDetail::updateOrCreate(
            ['user_id' => $user->id],
            $companyDetailData
        );

        // ── 3. Create or update Certified Submission (Status 5) ─────────────────
        $submission = Submission::firstOrCreate(
            ['user_id' => $user->id],
            [
                'submission_status_id' => 5, // Certified
                'initial_score'        => 94.00,
                'valid_score'          => 94.00,
                'survey_score'         => 94.00,
            ]
        );

        $submission->update([
            'submission_status_id' => 5,
            'initial_score'        => 94.00,
            'valid_score'          => 94.00,
            'survey_score'         => 94.00,
        ]);

        // ── 4. Seed SubmissionPerIndicator (all Verified = 4) ───────────────────
        foreach ($indicatorIds as $indicatorId) {
            SubmissionPerIndicator::updateOrCreate(
                ['submission_id' => $submission->id, 'indicator_id' => $indicatorId],
                ['per_indicator_status_id' => 4] // Verified
            );
        }

        // ── 5. Seed Answers ─────────────────────────────────────────────────────
        foreach ($questions as $question) {
            Answer::updateOrCreate(
                ['submission_id' => $submission->id, 'question_id' => $question->id],
                ['value' => 2, 'valid_value' => 2]
            );
        }

        // ── 6. Seed 35 Supporting Documents ─────────────────────────────────────
        $docIndicatorIds = $indicatorIds->take(35)->values();
        foreach ($docIndicatorIds as $i => $indicatorId) {
            Document::firstOrCreate(
                ['submission_id' => $submission->id, 'indicator_id' => $indicatorId],
                [
                    'file_path'     => 'documents/demo/selaras_doc_' . ($i + 1) . '.pdf',
                    'original_name' => 'Dokumen_Audit_Selaras_' . ($i + 1) . '.pdf',
                    'mime_type'     => 'application/pdf',
                    'file_size'     => 102400,
                ]
            );
        }

        // ── 7. Seed Settled Payment Transaction ─────────────────────────────────
        DB::table('payment_transactions')->updateOrInsert(
            ['submission_id' => $submission->id],
            [
                'user_id'            => $user->id,
                'order_id'           => 'ORDER-SLI-' . strtoupper(Str::random(6)),
                'amount'             => 3500000,
                'transaction_status' => 'settlement',
                'payment_type'       => 'bank_transfer',
                'paid_at'            => $publishedAt->copy()->subDays(5),
                'created_at'         => $publishedAt->copy()->subDays(5),
                'updated_at'         => now(),
            ]
        );

        // ── 8. Seed Completed Field Survey ──────────────────────────────────────
        FieldSurvey::updateOrCreate(
            ['submission_id' => $submission->id],
            [
                'assessor_id'  => $adminUser?->id ?? $user->id,
                'scheduled_at' => $publishedAt->copy()->subDays(3),
                'status'       => 'completed',
                'notes'        => 'Survei lapangan PT Selaras Logistik Indonesia selesai dengan hasil sangat baik dan seluruh indikator terverifikasi.',
            ]
        );

        // ── 9. Issue & Approve Certificate ──────────────────────────────────────
        $existingCert = CertificateUser::where('submission_id', $submission->id)->first();
        $certNumber   = $existingCert?->mmic
            ?? CertificateNumberService::generate($publishedAt->toDateString(), 'ID');

        $certificateId = Certificate::where('category', 'excellent')->value('id')
            ?? Certificate::query()->value('id');

        $certificateData = [
            'certificate_id' => $certificateId,
            'user_id'        => $user->id,
            'mmic'           => $certNumber,
            'direktur'       => 'Rahmat Ihsan, S.H.',
            'published_at'   => $publishedAt->toDateString(),
            'valid_until'    => $publishedAt->copy()->addYears(3)->toDateString(),
            'is_approved'    => true,
        ];

        if (Schema::hasColumn('certificate_users', 'is_detail_public')) {
            $certificateData['is_detail_public'] = true;
        }

        $certificateUser = CertificateUser::updateOrCreate(
            ['submission_id' => $submission->id],
            $certificateData
        );

        $this->command?->info('✓ PT Selaras Logistik Indonesia certificate seeded successfully.');
        $this->command?->info("  - Login      : {$user->email} / password123");
        $this->command?->info("  - Submission : {$submission->id}");
        $this->command?->info("  - Cert No.   : {$certificateUser->mmic}");
        $this->command?->info("  - Valid Until: {$certificateUser->valid_until?->toDateString()}");
    }
}

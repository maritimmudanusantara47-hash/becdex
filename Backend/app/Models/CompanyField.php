<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyField extends Model
{
    public const SECTOR_ID_MAP = [
        'Marine Fisheries and Aquaculture'                  => 'Perikanan dan Akuakultur Laut',
        'Maritime Transport, Shipping, and Ports'           => 'Transportasi Maritim, Pelayaran, dan Pelabuhan',
        'Marine Tourism and Cruise Ships'                   => 'Pariwisata Bahari dan Kapal Pesiar',
        'Biotechnology and Marine Bioproducts Processing'   => 'Bioteknologi dan Pengolahan Bioproduk Laut',
        'Marine Biotechnology and Bioproducts Processing'   => 'Bioteknologi Kelautan dan Pemrosesan Bioproduk',
        'Seawater Desalination'                             => 'Desalinasi Air Laut',
        'Deep Sea Mining, Oil, and Gas'                     => 'Pertambangan, Minyak, dan Gas Laut Dalam',
        'Marine Renewable Energy'                           => 'Energi Terbarukan Kelautan',
        'Ship and Boat Building'                            => 'Pembuatan Kapal dan Perahu',
        'Ocean Building'                                    => 'Gedung Ocean',
        'Marine Defense and Security'                       => 'Pertahanan dan Keamanan Laut',
        'Maritime Research and Education'                   => 'Penelitian dan Pendidikan Maritim',
        'Marine Communication, Equipment and Instrumentation' => 'Komunikasi, Peralatan, dan Instrumentasi Kelautan',
        'Marine Finance, Investment, and Banking'           => 'Keuangan, Investasi, dan Perbankan Kelautan',
        'Marine Carbon Management and Markets'              => 'Manajemen dan Pasar Karbon Kelautan',
    ];

    protected $fillable = ['name', 'name_id'];

    public function companyDetails(): HasMany { return $this->hasMany(CompanyDetail::class); }

    /**
     * Resolve the Indonesian sector label from the model or fallback dictionary.
     */
    public static function getIndonesianName(?self $field): string
    {
        if (!$field) {
            return 'Sektor Maritim';
        }

        return $field->name_id ?: (self::SECTOR_ID_MAP[$field->name ?? ''] ?? 'Sektor Maritim');
    }
}

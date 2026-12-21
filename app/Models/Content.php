<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Content extends Model {
    public const SECTIONS = ['hero'=>'Foto Hero','profil'=>'Tentang','pengurus'=>'Struktur Pengurus','bidang'=>'Bidang seni','karya'=>'Kegiatan','galeri'=>'Galeri Karya','agenda'=>'Agenda','berita'=>'Berita','rekrutmen'=>'Gabung UKM','pengaturan'=>'Kontak'];
    public const COLORS = ['primary'=>'#183b80','highlight'=>'#f2d34f','green'=>'#16704a','red'=>'#b9343b'];
    protected $guarded = ['id'];
    protected function casts(): array { return ['metadata'=>'array','date'=>'date']; }
    public static function publicPath(string $section): string {
        return ['karya'=>'kegiatan','galeri'=>'galeri-karya'][$section] ?? $section;
    }
    public function getLinkAttribute(): string { return '/'.self::publicPath($this->section).'/'.$this->slug; }
    public function video(): ?string {
        return preg_match('~^https://(?:www\.)?(?:youtube\.com/(?:watch\?v=|shorts/)|youtu\.be/)([\w-]{11})(?:[?&]|$)~',$this->metadata['url'] ?? '',$m) ? $m[1] : null;
    }
}



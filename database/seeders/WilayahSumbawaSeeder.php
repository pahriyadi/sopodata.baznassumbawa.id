<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\Kecamatan;
use Illuminate\Database\Seeder;

class WilayahSumbawaSeeder extends Seeder
{
    /**
     * Data resmi 24 Kecamatan dan 165 Desa/Kelurahan (157 Desa + 8 Kelurahan)
     * Kabupaten Sumbawa, Provinsi Nusa Tenggara Barat (BPS / Kemendagri).
     */
    public function run(): void
    {
        $wilayah = [
            '520402' => [
                'nama' => 'Lunyuk',
                'desa' => ['Emang Lestari', 'Jamu', 'Lunyuk Ode', 'Lunyuk Rea', 'Pada Suka', 'Perung', 'Suka Maju'],
            ],
            '520405' => [
                'nama' => 'Alas',
                'desa' => ['Baru', 'Dalam', 'Juran Alas', 'Kalimango', 'Labuhan Alas', 'Luar', 'Marente', 'Pulau Bungin'],
            ],
            '520406' => [
                'nama' => 'Utan',
                'desa' => ['Bale Brang', 'Jorok', 'Labuhan Bajo', 'Motong', 'Orong Bawa', 'Pukat', 'Sabedo', 'Stowe Brang', 'Tengah'],
            ],
            '520407' => [
                'nama' => 'Batu Lanteh',
                'desa' => ['Bao Desa', 'Batudulang', 'Baturotok', 'Kelungkung', 'Tangkan Pulit', 'Tepal'],
            ],
            '520408' => [
                'nama' => 'Sumbawa',
                'desa' => ['Brang Bara', 'Brang Biji', 'Bugis', 'Lempeh', 'Pekat', 'Samapuin', 'Seketeng', 'Uma Sima'],
            ],
            '520409' => [
                'nama' => 'Moyo Hilir',
                'desa' => ['Batu Bangka', 'Berare', 'Kakiang', 'Labuhan Ijuk', 'Moyo', 'Moyo Mekar', 'Ngeru', 'Olat Rawa', 'Poto', 'Serading'],
            ],
            '520410' => [
                'nama' => 'Moyo Hulu',
                'desa' => ['Batu Bulan', 'Batu Tering', 'Brang Rea', 'Leseng', 'Lito', 'Maman', 'Marga Karya', 'Mokong', 'Pernek', 'Sebasang', 'Semamung', 'Sempe'],
            ],
            '520411' => [
                'nama' => 'Ropang',
                'desa' => ['Lawin', 'Lebangkar', 'Lebin', 'Ranan', 'Ropang'],
            ],
            '520412' => [
                'nama' => 'Lantung',
                'desa' => ['Ai Mual', 'Lantung', 'Padesa', 'Sepukur'],
            ],
            '520413' => [
                'nama' => 'Plampang',
                'desa' => ['Brang Kolong', 'Muer', 'Plampang', 'Selante', 'Sepakat', 'Sepayung', 'SP I Prode', 'SP II Prode', 'SP III Prode', 'Teluk Santong', 'Usar'],
            ],
            '520414' => [
                'nama' => 'Empang',
                'desa' => ['Boal', 'Bunga Eja', 'Empang Atas', 'Empang Bawa', 'Gapit', 'Jotang', 'Jotang Beru', 'Lamenta', 'Ongko', 'Pamanto'],
            ],
            '520417' => [
                'nama' => 'Labuhan Badas',
                'desa' => ['Bajo Medang', 'Bugis Medang', 'Karang Dima', 'Labuhan Aji', 'Labuhan Badas', 'Labuhan Sumbawa', 'Sebotok'],
            ],
            '520418' => [
                'nama' => 'Unter Iwes',
                'desa' => ['Boak', 'Jorok', 'Kerato', 'Kerekeh', 'Nijang', 'Pelat', 'Pungka', 'Uma Beringin'],
            ],
            '520419' => [
                'nama' => 'Alas Barat',
                'desa' => ['Gontar', 'Gontar Baru', 'Labuhan Mapin', 'Lekong', 'Mapin Beru', 'Mapin Kebak', 'Mapin Rea', 'Usar Mapin'],
            ],
            '520420' => [
                'nama' => 'Lape',
                'desa' => ['Dete', 'Hijrah', 'Labuhan Kuris', 'Lape'],
            ],
            '520421' => [
                'nama' => 'Labangka',
                'desa' => ['Jaya Makmur', 'Labangka', 'Sekokat', 'Suka Damai', 'Suka Mulya'],
            ],
            '520422' => [
                'nama' => 'Rhee',
                'desa' => ['Luk', 'Rhee', 'Rhee Loka', 'Sampe'],
            ],
            '520423' => [
                'nama' => 'Buer',
                'desa' => ['Buin Baru', 'Juru Mapin', 'Kalabeso', 'Labuhan Burung', 'Pulau Kaung', 'Tarusa'],
            ],
            '520424' => [
                'nama' => 'Tarano',
                'desa' => ['Banda', 'Bantulanteh', 'Labuan Aji', 'Labuan Bontong', 'Labuan Jambu', 'Labuan Pidang', 'Mata', 'Tolo Oi'],
            ],
            '520425' => [
                'nama' => 'Moyo Utara',
                'desa' => ['Baru Tahan', 'Kukin', 'Penyaring', 'Pungkit', 'Sebewe', 'Songkar'],
            ],
            '520426' => [
                'nama' => 'Lopok',
                'desa' => ['Berora', 'Langam', 'Lopok', 'Lopok Beru', 'Mama', 'Pungkit', 'Tatede'],
            ],
            '520427' => [
                'nama' => 'Lenangguar',
                'desa' => ['Ledang', 'Lenangguar', 'Tatebal', 'Telaga'],
            ],
            '520428' => [
                'nama' => 'Orong Telu',
                'desa' => ['Kelawis', 'Mungkin', 'Sebeok', 'Senawang'],
            ],
            '520429' => [
                'nama' => 'Maronge',
                'desa' => ['Labuhan Sangoro', 'Maronge', 'Pemasar', 'Simu'],
            ],
        ];

        foreach ($wilayah as $kode => $data) {
            $kec = Kecamatan::updateOrCreate(
                ['kode_kecamatan' => $kode],
                ['nama_kecamatan' => $data['nama']]
            );

            foreach ($data['desa'] as $namaDesa) {
                Desa::firstOrCreate([
                    'kecamatan_id' => $kec->id,
                    'nama_desa' => $namaDesa,
                ]);
            }
        }
    }
}

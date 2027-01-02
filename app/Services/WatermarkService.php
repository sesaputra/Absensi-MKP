<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

class WatermarkService
{
    /**
     * Membuat foto watermark dan menyimpannya secara terpisah.
     */
    public function generate(
        UploadedFile $foto,
        Carbon $waktuAbsen,
        array $dataGps
    ): string {
        $manager = new ImageManager(new Driver());

        $image = $manager->read($foto->getRealPath());

        $fontPath = $this->getFontPath();

        $padding = max(20, (int) round($image->width() * 0.025));
        $fontSize = max(16, min(30, (int) round($image->width() * 0.025)));
        $lineHeight = (int) round($fontSize * 1.5);

        $lines = [
            $waktuAbsen->copy()
                ->locale('id')
                ->translatedFormat('d F Y'),

            $waktuAbsen->format('H:i:s') . ' WITA',
            '',
        ];

        if (($dataGps['status_gps'] ?? null) === 'tersedia') {
            $lines[] = 'Latitude: ' . number_format(
                (float) $dataGps['latitude'],
                6,
                '.',
                ''
            );

            $lines[] = 'Longitude: ' . number_format(
                (float) $dataGps['longitude'],
                6,
                '.',
                ''
            );

            $akurasi = number_format(
                (float) $dataGps['akurasi_gps'],
                0,
                ',',
                '.'
            );

            $lines[] = 'Akurasi GPS: ' . $akurasi . ' meter';
        } else {
            $lines[] = 'Lokasi: Lokasi tidak tersedia';
        }

        // Letakkan watermark di bagian bawah foto.
        $totalLines = count($lines);
        $startY = $image->height() - $padding;

        foreach ($lines as $index => $line) {
            if ($line === '') {
                continue;
            }

            $positionY = $startY - (($totalLines - 1 - $index) * $lineHeight);

            $image->text(
                $line,
                $padding,
                $positionY,
                function ($font) use ($fontPath, $fontSize) {
                    $font->filename($fontPath);
                    $font->size($fontSize);
                    $font->color('#FFFFFF');
                    $font->stroke('#000000', 2);
                    $font->align('left');
                    $font->valign('bottom');
                }
            );
        }

        $namaFile = 'absensi-karyawan/watermark/' . Str::uuid() . '.jpg';

        $hasilFoto = $image->toJpeg(85);

        $berhasilDisimpan = Storage::disk('public')->put(
            $namaFile,
            (string) $hasilFoto
        );

        if (!$berhasilDisimpan) {
            throw new RuntimeException('Foto watermark gagal disimpan.');
        }

        return $namaFile;
    }

    /**
     * Mencari font yang tersedia pada lingkungan server.
     */
    private function getFontPath(): string
    {
        $fontCandidates = [
            resource_path('fonts/DejaVuSans.ttf'),
            'C:/Windows/Fonts/arial.ttf',
            'C:/Windows/Fonts/Arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];

        foreach ($fontCandidates as $fontPath) {
            if (file_exists($fontPath)) {
                return $fontPath;
            }
        }

        throw new RuntimeException(
            'Font watermark tidak ditemukan. Sediakan DejaVuSans.ttf di resources/fonts/.'
        );
    }
}
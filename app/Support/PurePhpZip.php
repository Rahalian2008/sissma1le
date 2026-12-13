<?php

namespace App\Support;

use RuntimeException;

class PurePhpZip
{
    /**
     * Baca seluruh entri file dari file ZIP (.xlsx / .fbr / .zip) tanpa ketergantungan wajib ekstensi php_zip.
     *
     * @return array<string, string>
     */
    public static function readEntriesFromFile(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException('Berkas arsip ZIP tidak ditemukan atau tidak dapat dibaca.');
        }

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($filePath) === true) {
                $entries = [];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if ($name === false || str_ends_with($name, '/')) {
                        continue;
                    }
                    $content = $zip->getFromIndex($i);
                    if ($content !== false) {
                        $entries[$name] = $content;
                    }
                }
                $zip->close();

                return $entries;
            }
        }

        $binary = file_get_contents($filePath);
        if ($binary === false || $binary === '') {
            throw new RuntimeException('Berkas arsip ZIP kosong atau gagal dibaca.');
        }

        return self::readEntriesFromBinary($binary);
    }

    /**
     * Ekstrak seluruh entri dari string binary ZIP menggunakan Central Directory (mendukung metode Store & Deflate + Data Descriptor).
     *
     * @return array<string, string>
     */
    public static function readEntriesFromBinary(string $binary): array
    {
        $len = strlen($binary);
        if ($len < 22) {
            throw new RuntimeException('Format berkas ZIP tidak valid (ukuran terlalu kecil).');
        }

        $eocdOffset = self::findEocdOffset($binary, $len);
        if ($eocdOffset === null) {
            throw new RuntimeException('End of Central Directory ZIP tidak ditemukan. Pastikan file tidak rusak.');
        }

        $eocd = unpack(
            'vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen',
            substr($binary, $eocdOffset + 4, 18)
        );
        if (! is_array($eocd)) {
            throw new RuntimeException('Header Central Directory ZIP gagal diurai.');
        }

        $totalEntries = (int) $eocd['totalEntries'];
        $cursor = (int) $eocd['cdOffset'];
        $entries = [];

        for ($i = 0; $i < $totalEntries; $i++) {
            if ($cursor + 46 > $len || substr($binary, $cursor, 4) !== "\x50\x4b\x01\x02") {
                break;
            }

            $cd = unpack(
                'vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset',
                substr($binary, $cursor + 4, 42)
            );
            if (! is_array($cd)) {
                break;
            }

            $nameLen = (int) $cd['nameLen'];
            $extraLen = (int) $cd['extraLen'];
            $commentLen = (int) $cd['commentLen'];
            $name = substr($binary, $cursor + 46, $nameLen);
            $cursor += 46 + $nameLen + $extraLen + $commentLen;

            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }

            $localOffset = (int) $cd['localOffset'];
            if ($localOffset + 30 > $len || substr($binary, $localOffset, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }

            $lh = unpack('vnameLen/vextraLen', substr($binary, $localOffset + 26, 4));
            if (! is_array($lh)) {
                continue;
            }

            $dataStart = $localOffset + 30 + (int) $lh['nameLen'] + (int) $lh['extraLen'];
            $compSize = (int) $cd['compSize'];
            if ($dataStart + $compSize > $len) {
                continue;
            }

            $payload = substr($binary, $dataStart, $compSize);
            $method = (int) $cd['method'];

            if ($method === 0) {
                $entries[$name] = $payload;
            } elseif ($method === 8) {
                $inflated = @gzinflate($payload);
                if ($inflated === false) {
                    throw new RuntimeException("Gagal mendekompression entri '{$name}' dari arsip ZIP.");
                }
                $entries[$name] = $inflated;
            } else {
                throw new RuntimeException("Metode kompresi ZIP ({$method}) untuk '{$name}' belum didukung.");
            }
        }

        return $entries;
    }

    /**
     * Bangun binary arsip ZIP valid di memori dari map [nama_file => isi_string].
     *
     * @param  array<string, string>  $entries
     */
    public static function buildBinary(array $entries): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $rawName => $content) {
            $name = ltrim(str_replace('\\', '/', (string) $rawName), '/');
            $data = (string) $content;
            $uncompSize = strlen($data);
            $crc = crc32($data) & 0xFFFFFFFF;
            $compressed = @gzdeflate($data, 6);

            if ($compressed !== false && strlen($compressed) < $uncompSize) {
                $method = 8;
                $payload = $compressed;
            } else {
                $method = 0;
                $payload = $data;
            }

            $compSize = strlen($payload);
            $nameLen = strlen($name);

            $localHeader = "\x50\x4b\x03\x04"
                .pack('vvvvvVVVvv', 20, 0x0800, $method, 0, 0x5421, $crc, $compSize, $uncompSize, $nameLen, 0)
                .$name;

            $centralRecord = "\x50\x4b\x01\x02"
                .pack(
                    'vvvvvvVVVvvvvvVV',
                    20,
                    20,
                    0x0800,
                    $method,
                    0,
                    0x5421,
                    $crc,
                    $compSize,
                    $uncompSize,
                    $nameLen,
                    0,
                    0,
                    0,
                    0,
                    0,
                    $offset
                )
                .$name;

            $localData .= $localHeader.$payload;
            $centralDir .= $centralRecord;
            $offset += strlen($localHeader) + $compSize;
            $count++;
        }

        $eocd = "\x50\x4b\x05\x06"
            .pack('vvvvVVv', 0, 0, $count, $count, strlen($centralDir), $offset, 0);

        return $localData.$centralDir.$eocd;
    }

    /**
     * Tulis arsip ZIP ke berkas tujuan.
     *
     * @param  array<string, string>  $entries
     */
    public static function writeToFile(string $filePath, array $entries): void
    {
        $binary = self::buildBinary($entries);
        if (file_put_contents($filePath, $binary) === false) {
            throw new RuntimeException('Gagal menulis berkas arsip ZIP sementara.');
        }
    }

    protected static function findEocdOffset(string $binary, int $len): ?int
    {
        $searchStart = max(0, $len - 65557);
        $chunk = substr($binary, $searchStart);
        $pos = strrpos($chunk, "\x50\x4b\x05\x06");

        return $pos === false ? null : $searchStart + $pos;
    }
}

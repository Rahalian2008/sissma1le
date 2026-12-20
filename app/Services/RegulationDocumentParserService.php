<?php

namespace App\Services;

use App\Support\PurePhpZip;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class RegulationDocumentParserService
{
    /**
     * Ekstrak teks regulasi dari berkas PDF, DOCX, atau TXT Kementerian dan sorot bagian sesuai mapel/fase/kelas.
     *
     * @return array{
     *     file_name: string,
     *     extension: string,
     *     method: string,
     *     header_excerpt: string,
     *     relevant_excerpt: string,
     *     full_char_count: int,
     *     inline_pdf_base64: ?string
     * }
     */
    public function parseUploadedFile(UploadedFile $file, string $subjectName, string $fase, string $grade): array
    {
        $realPath = $file->getRealPath() ?: $file->getPathname();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $fileName = (string) ($file->getClientOriginalName() ?: 'dokumen_regulasi.'.$ext);

        $rawText = '';
        $method = 'plain_text';

        if (in_array($ext, ['txt', 'md', 'csv'], true)) {
            $rawText = (string) @file_get_contents($realPath);
            $method = 'plain_text';
        } elseif ($ext === 'docx') {
            $rawText = $this->extractDocxText($realPath);
            $method = 'docx_xml';
        } elseif ($ext === 'pdf') {
            [$rawText, $method] = $this->extractPdfText($realPath);
        }

        $normalized = $this->stripRecurringHeadersFooters($this->normalizeExtractedText($rawText));
        $headerExcerpt = mb_substr($normalized, 0, 1800);
        $relevantExcerpt = $normalized !== ''
            ? $this->extractRelevantSections($normalized, $subjectName, $fase, $grade)
            : '';

        $hasPedagogicalSignal = $relevantExcerpt !== '' && (bool) preg_match(
            '/\b(pada akhir fase|peserta didik|murid|capaian pembelajaran|tujuan pembelajaran)\b/i',
            $relevantExcerpt
        );

        if (! $hasPedagogicalSignal && $ext === 'pdf') {
            $relevantExcerpt = '';
        }

        $inlinePdfBase64 = null;
        if ($ext === 'pdf' && (mb_strlen($relevantExcerpt) < 400 || ! $hasPedagogicalSignal) && is_file($realPath)) {
            $size = @filesize($realPath) ?: 0;
            if ($size > 0 && $size <= 16 * 1024 * 1024) {
                $bin = @file_get_contents($realPath);
                if ($bin !== false) {
                    $inlinePdfBase64 = base64_encode($bin);
                    $method = $relevantExcerpt === '' ? 'pdf_multimodal' : $method.'+pdf_multimodal';
                }
            }
        }

        return [
            'file_name' => $fileName,
            'extension' => $ext,
            'method' => $method,
            'header_excerpt' => $headerExcerpt,
            'relevant_excerpt' => $relevantExcerpt,
            'full_char_count' => mb_strlen($normalized),
            'inline_pdf_base64' => $inlinePdfBase64,
        ];
    }

    /**
     * Pilih potongan teks dokumen regulasi paling relevan untuk Mata Pelajaran, Fase, dan Kelas target.
     */
    public function extractRelevantSections(string $fullText, string $subjectName, string $fase, string $grade, int $maxChars = 24000): string
    {
        $clean = $this->stripRecurringHeadersFooters($this->normalizeExtractedText($fullText));
        if ($clean === '') {
            return '';
        }

        $cleanLen = mb_strlen($clean);
        if ($cleanLen <= $maxChars) {
            return $clean;
        }

        $anchorTerms = array_values(array_unique(array_merge(
            $this->buildSubjectSearchTerms($subjectName),
            [
                'pada akhir fase '.strtolower($fase),
                'pada akhir fase',
                'peserta didik mampu',
                'peserta didik dapat',
                'murid mampu',
                'murid dapat',
                'murid memiliki',
                'capaian pembelajaran',
                'tujuan pembelajaran',
            ]
        )));
        $matches = [];
        $lowerClean = mb_strtolower($clean);
        $lowerCleanLen = mb_strlen($lowerClean);
        $lowerTargetSubject = mb_strtolower(trim((string) preg_replace('/\b(tingkat lanjut|peminatan|wajib|pilihan)\b/i', '', $subjectName)));

        foreach ($anchorTerms as $term) {
            $lowerTerm = mb_strtolower($term);
            $termLen = mb_strlen($lowerTerm);
            if ($termLen < 4 || $termLen > $lowerCleanLen) {
                continue;
            }

            $offset = 0;
            $perTermHits = 0;
            while ($offset <= ($lowerCleanLen - $termLen)) {
                $pos = mb_strpos($lowerClean, $lowerTerm, $offset);
                if ($pos === false) {
                    break;
                }

                $windowStart = min(max(0, $pos - 600), max(0, $cleanLen - 1));
                $snippet = mb_substr($clean, $windowStart, 3400);
                $lowerSnippet = mb_strtolower($snippet);
                $score = 5;

                if (str_contains($lowerSnippet, 'pada akhir fase '.strtolower($fase))) {
                    $score += 45;
                } elseif (str_contains($lowerSnippet, 'pada akhir fase')) {
                    $score += 25;
                }
                if (str_contains($lowerSnippet, 'peserta didik mampu') || str_contains($lowerSnippet, 'peserta didik dapat') || str_contains($lowerSnippet, 'murid mampu') || str_contains($lowerSnippet, 'murid dapat')) {
                    $score += 35;
                }
                if (str_contains($lowerSnippet, 'fase '.strtolower($fase))) {
                    $score += 22;
                }
                if (str_contains($lowerSnippet, 'kelas '.strtolower($grade))) {
                    $score += 12;
                }
                if (str_contains($lowerSnippet, 'capaian pembelajaran')) {
                    $score += 18;
                }
                if (str_contains($lowerSnippet, 'tujuan pembelajaran')) {
                    $score += 20;
                }
                if (str_contains($lowerSnippet, 'alur tujuan pembelajaran')) {
                    $score += 15;
                }
                if (str_contains($lowerSnippet, 'elemen')) {
                    $score += 12;
                }
                if ($lowerTargetSubject !== '' && mb_strlen($lowerTargetSubject) >= 4 && str_contains($lowerSnippet, $lowerTargetSubject)) {
                    $score += 15;
                }
                if (preg_match('/\b(menganalisis|menerapkan|merancang|memahami|mengevaluasi|mengembangkan|mengidentifikasi)\b/', $lowerSnippet)) {
                    $score += 14;
                }

                // Penalti kuat agar halaman hak cipta, daftar pengarah/penulis, dan daftar isi tidak masuk sebagai CP/TP
                foreach (['pengarah', 'penanggung jawab', 'penelaah', 'penyunting', 'ilustrator', 'penata letak', 'katalog dalam terbitan', 'hak cipta', 'diterbitkan oleh', 'daftar isi', 'kata pengantar', 'tim penyusun'] as $noiseWord) {
                    if (str_contains($lowerSnippet, $noiseWord)) {
                        $score -= 60;
                    }
                }
                if (preg_match('/\.{4,}/', $snippet)) {
                    $score -= 60;
                }
                if ($fase !== 'D' && str_contains($lowerSnippet, 'fase d') && ! str_contains($lowerSnippet, 'fase '.strtolower($fase))) {
                    $score -= 20;
                }

                if ($score > 0) {
                    $matches[] = [
                        'start' => $windowStart,
                        'score' => $score,
                        'text' => $snippet,
                    ];
                }

                $perTermHits++;
                if ($perTermHits >= 25 || count($matches) >= 120) {
                    break;
                }

                $nextOffset = $pos + $termLen + 1400;
                if ($nextOffset > ($lowerCleanLen - $termLen)) {
                    break;
                }
                $offset = $nextOffset;
            }
        }

        if (empty($matches)) {
            $nonNoiseLines = array_filter(
                preg_split('/\R+/', $clean) ?: [],
                fn (string $l): bool => ! $this->isFrontMatterNoise($l)
            );
            $fallbackClean = implode("\n", $nonNoiseLines);

            return mb_substr($fallbackClean !== '' ? $fallbackClean : $clean, 0, $maxChars);
        }

        usort($matches, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $selected = [];
        $usedRanges = [];
        $totalLen = 0;

        if (preg_match('/([^\n]{0,180}(?:keputusan kepala bskap|permendikdasmen|permendikbudristek|nomor\s+\d+\/[a-z0-9\/]+)[^\n]{0,120})/i', mb_substr($clean, 0, 4000), $decreeMatch)) {
            $decreeLine = trim($decreeMatch[1]);
            if ($decreeLine !== '' && ! $this->isFrontMatterNoise($decreeLine)) {
                $selected[] = "[DASAR HUKUM REGULASI]\n".$decreeLine;
                $totalLen += mb_strlen($decreeLine) + 30;
            }
        }

        foreach ($matches as $m) {
            $start = $m['start'];
            $overlaps = false;
            foreach ($usedRanges as [$uStart, $uEnd]) {
                if ($start >= $uStart - 500 && $start <= $uEnd + 500) {
                    $overlaps = true;
                    break;
                }
            }
            if ($overlaps) {
                continue;
            }

            $chunk = trim($m['text']);
            if ($totalLen + mb_strlen($chunk) + 40 > $maxChars) {
                continue;
            }

            $selected[] = "[KUTIPAN DOKUMEN RELEVAN — SKOR {$m['score']}]\n".$chunk;
            $usedRanges[] = [$start, $start + 3400];
            $totalLen += mb_strlen($chunk) + 45;
        }

        return implode("\n\n---\n\n", $selected);
    }

    /**
     * Ekstrak CP dan penurunan TP terstruktur langsung dari teks regulasi tanpa karangan (mode non-AI / deterministik).
     *
     * @return array{
     *     dasar_hukum: string,
     *     elemen_cp: array<int, array<string, string>>,
     *     daftar_tp: array<int, array<string, mixed>>
     * }
     */
    public function parseCpTpDeterministically(
        string $sourceText,
        string $subjectName,
        string $fase,
        string $grade,
        string $sourceLabel = ''
    ): array {
        $clean = $this->normalizeExtractedText(preg_replace('/\[(BAGIAN|KUTIPAN|DASAR)[^\]]*\]/u', '', $sourceText) ?? $sourceText);
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R+/', $clean) ?: []),
            fn (string $l): bool => $l !== '' && $l !== '---'
        ));

        $dasarHukum = $sourceLabel !== '' ? "Dokumen Regulasi Terunggah: {$sourceLabel}" : 'Regulasi Capaian Pembelajaran Kurikulum Merdeka';
        foreach (array_slice($lines, 0, 35) as $line) {
            if (preg_match('/(permendikdasmen|permendikbudristek|keputusan kepala bskap|bskap|nomor\s+\d+)/i', $line) && ! $this->isFrontMatterNoise($line)) {
                $dasarHukum = Str::limit($line, 220);
                break;
            }
        }

        $elements = [];
        $currentElemName = '';
        $currentBuffer = [];

        $flushElement = function () use (&$elements, &$currentElemName, &$currentBuffer): void {
            if ($currentElemName !== '' && ! empty($currentBuffer)) {
                $cpText = trim(implode(' ', $currentBuffer));
                if ($cpText !== '' && ! $this->isFrontMatterNoise($cpText)) {
                    $elements[] = [
                        'elemen' => Str::limit($currentElemName, 120),
                        'cp_regulasi' => $cpText,
                        'kompetensi' => self::extractCompetencyVerbsStatic($cpText),
                        'lingkup_materi' => self::extractScopePhraseStatic($cpText),
                    ];
                }
            }
            $currentElemName = '';
            $currentBuffer = [];
        };

        foreach ($lines as $line) {
            if ($this->isFrontMatterNoise($line)) {
                continue;
            }

            if (preg_match('/^elemen\s*[:\-–]?\s*(.+)$/i', $line, $m)) {
                $candidateName = trim($m[1]);
                if ($candidateName !== '' && mb_strlen($candidateName) <= 100 && ! $this->isFrontMatterNoise($candidateName)) {
                    $flushElement();
                    $currentElemName = $candidateName;

                    continue;
                }
            }

            if (preg_match('/^([A-Za-zÀ-ÿ0-9\s,&\/\-]{3,70})\s*\|\s*(.+)$/', $line, $m) && ! str_starts_with(strtolower($m[1]), 'no')) {
                $cpBody = trim($m[2]);
                if ($cpBody !== '' && ! $this->isFrontMatterNoise($cpBody)) {
                    $flushElement();
                    $elements[] = [
                        'elemen' => trim($m[1]),
                        'cp_regulasi' => $cpBody,
                        'kompetensi' => self::extractCompetencyVerbsStatic($cpBody),
                        'lingkup_materi' => self::extractScopePhraseStatic($cpBody),
                    ];
                }

                continue;
            }

            if ($currentElemName !== '') {
                $currentBuffer[] = $line;
            }
        }
        $flushElement();

        // Langkah B: Ekstrak kalimat CP/TP asli berbasis penanda pedagogis (ideal untuk PDF Panduan / tabel CP BSKAP)
        if (empty($elements)) {
            $allSentences = array_values(array_filter(
                preg_split('/(?<=[.!?])\s+/', $clean) ?: [],
                fn (string $s): bool => mb_strlen(trim($s)) >= 25 && ! $this->isFrontMatterNoise($s)
            ));

            $targetFasePattern = '/(?:pada akhir fase\s+'.preg_quote($fase, '/').'\b|fase\s+'.preg_quote($fase, '/').'\b.{0,160}(?:peserta didik|murid)\s+(?:dapat|mampu))/iu';
            $otherFasePattern = '/pada akhir fase\s+(?!'.preg_quote($fase, '/').'\b)[a-f]\b/iu';

            $targetFaseSentences = array_values(array_filter(
                $allSentences,
                fn (string $s): bool => (bool) preg_match($targetFasePattern, $s)
            ));

            if (empty($targetFaseSentences)) {
                $targetFaseSentences = array_values(array_filter(
                    $allSentences,
                    fn (string $s): bool => (bool) preg_match('/(?:peserta didik|murid)\s+(?:dapat|mampu)/iu', $s)
                        && ! preg_match($otherFasePattern, $s)
                ));
            }

            if (empty($targetFaseSentences)) {
                $targetFaseSentences = array_values(array_filter(
                    $allSentences,
                    fn (string $s): bool => (bool) preg_match('/\b(memahami|menganalisis|menerapkan|merancang|mengevaluasi|menjelaskan|mengidentifikasi|mengomunikasikan|menyajikan|memecahkan|mengembangkan)\b/i', $s)
                        && ! preg_match($otherFasePattern, $s)
                ));
            }

            if (! empty($targetFaseSentences)) {
                $chunked = array_chunk(array_slice($targetFaseSentences, 0, 8), 2);
                foreach ($chunked as $idx => $pair) {
                    $cpText = trim(implode(' ', $pair));
                    $elements[] = [
                        'elemen' => 'Elemen '.($idx + 1)." — {$subjectName} (Fase {$fase})",
                        'cp_regulasi' => $cpText,
                        'kompetensi' => self::extractCompetencyVerbsStatic($cpText),
                        'lingkup_materi' => self::extractScopePhraseStatic($cpText),
                    ];
                }
            }
        }

        $gradeNum = match (strtoupper(trim($grade))) {
            'XI', '11' => '11',
            'XII', '12' => '12',
            default => '10',
        };

        $daftarTp = [];
        $tpIdx = 1;
        foreach ($elements as $el) {
            $parts = array_values(array_filter(
                preg_split('/(?<=[.;])\s+/', (string) $el['cp_regulasi']) ?: [],
                fn (string $s): bool => mb_strlen(trim($s)) >= 18 && ! $this->isFrontMatterNoise($s)
            ));
            if (empty($parts)) {
                $candidateCp = trim((string) $el['cp_regulasi']);
                if ($candidateCp !== '' && ! $this->isFrontMatterNoise($candidateCp)) {
                    $parts = [$candidateCp];
                }
            }

            foreach (array_slice($parts, 0, 3) as $sentence) {
                $cleanSentence = trim(rtrim($sentence, " \t\n\r\0\x0B;"));
                if ($cleanSentence === '' || $this->isFrontMatterNoise($cleanSentence)) {
                    continue;
                }
                if (! preg_match('/^(?:peserta didik|murid|siswa)\b/i', $cleanSentence)) {
                    $formattedTail = preg_match('/^[A-Z][a-z]/', $cleanSentence) ? lcfirst($cleanSentence) : $cleanSentence;
                    $cleanSentence = 'Peserta didik mampu '.$formattedTail;
                }
                $sem = ($tpIdx % 2 === 1) ? '1' : '2';
                $daftarTp[] = [
                    'kode_tp' => "{$gradeNum}.{$tpIdx}",
                    'elemen' => $el['elemen'],
                    'tujuan_pembelajaran' => Str::finish($cleanSentence, '.'),
                    'kompetensi' => self::extractCompetencyVerbsStatic($cleanSentence),
                    'materi_inti' => self::extractScopePhraseStatic($cleanSentence),
                    'kelas' => $grade,
                    'semester' => $sem,
                    'alokasi_jp' => '6 JP',
                    'sumber_cp' => Str::limit((string) $el['cp_regulasi'], 160),
                ];
                $tpIdx++;
                if ($tpIdx > 10) {
                    break 2;
                }
            }
        }

        return [
            'dasar_hukum' => $dasarHukum,
            'elemen_cp' => $elements,
            'daftar_tp' => $daftarTp,
        ];
    }

    protected function extractDocxText(string $path): string
    {
        try {
            $entries = PurePhpZip::readEntriesFromFile($path);
            $xml = $entries['word/document.xml'] ?? '';
            if ($xml === '') {
                return '';
            }

            $dom = new DOMDocument;
            @$dom->loadXML($xml);
            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

            $lines = [];
            $bodyNodes = $xpath->query('/w:document/w:body/*');
            if ($bodyNodes) {
                foreach ($bodyNodes as $node) {
                    if (! ($node instanceof DOMElement)) {
                        continue;
                    }
                    if ($node->localName === 'p') {
                        $txt = trim($this->collectNodeText($xpath, $node));
                        if ($txt !== '') {
                            $lines[] = $txt;
                        }
                    } elseif ($node->localName === 'tbl') {
                        $rows = $xpath->query('.//w:tr', $node);
                        if ($rows) {
                            foreach ($rows as $tr) {
                                $cells = [];
                                $tcs = $xpath->query('./w:tc', $tr);
                                if ($tcs) {
                                    foreach ($tcs as $tc) {
                                        $cellTxt = trim(preg_replace('/\s+/', ' ', $this->collectNodeText($xpath, $tc)) ?? '');
                                        if ($cellTxt !== '') {
                                            $cells[] = $cellTxt;
                                        }
                                    }
                                }
                                if (! empty($cells)) {
                                    $lines[] = implode(' | ', $cells);
                                }
                            }
                        }
                    }
                }
            }

            return implode("\n", $lines);
        } catch (Throwable) {
            return '';
        }
    }

    protected function collectNodeText(DOMXPath $xpath, DOMElement $element): string
    {
        $texts = [];
        $tNodes = $xpath->query('.//w:t', $element);
        if ($tNodes) {
            foreach ($tNodes as $tn) {
                $texts[] = $tn->nodeValue;
            }
        }

        return implode('', $texts);
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function extractPdfText(string $path): array
    {
        if (is_file($path)) {
            $binaryName = $this->resolvePdftotextBinary();
            if ($binaryName !== null) {
                try {
                    $process = new Process([$binaryName, '-layout', '-enc', 'UTF-8', $path, '-']);
                    $process->setTimeout(45);
                    $process->run();
                    if ($process->isSuccessful()) {
                        $out = trim($process->getOutput());
                        if (mb_strlen($out) >= 40) {
                            return [$out, 'pdftotext'];
                        }
                    }
                } catch (Throwable) {
                }
            }

            $fileSize = @filesize($path) ?: 0;
            if ($fileSize > 0 && $fileSize <= 24 * 1024 * 1024) {
                $rawBin = @file_get_contents($path);
                if ($rawBin !== false && $rawBin !== '') {
                    $pureText = $this->extractPdfTextPurePhp($rawBin);
                    if (mb_strlen(trim($pureText)) >= 20) {
                        return [$pureText, 'pure_php_pdf'];
                    }
                }
            } elseif ($fileSize > 24 * 1024 * 1024) {
                return ['', 'pdf_large_fallback_skipped'];
            }
        }

        return ['', 'pdf_empty'];
    }

    protected function resolvePdftotextBinary(): ?string
    {
        $candidates = [
            'pdftotext',
            'C:\\laragon\\bin\\git\\mingw64\\bin\\pdftotext.exe',
            '/usr/bin/pdftotext',
        ];
        foreach ($candidates as $cand) {
            if ($cand === 'pdftotext' || is_file($cand)) {
                try {
                    $probe = new Process([$cand, '-v']);
                    $probe->setTimeout(3);
                    $probe->run();
                    if ($probe->getExitCode() !== null && ($probe->isSuccessful() || str_contains($probe->getErrorOutput().$probe->getOutput(), 'pdftotext'))) {
                        return $cand;
                    }
                } catch (Throwable) {
                }
            }
        }

        return null;
    }

    /**
     * Ekstraktor fallback stream PDF murni PHP (tanpa ekstensi tambahan) untuk teks PDF berbasis stream FlateDecode / plain text.
     */
    public function extractPdfTextPurePhp(string $binary): string
    {
        $chunks = [];
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]*endstream/s', $binary, $matches)) {
            foreach ($matches[1] as $stream) {
                $trimmedStream = rtrim($stream, "\r\n");
                $decoded = function_exists('gzuncompress') ? (@gzuncompress($stream) ?: @gzuncompress($trimmedStream)) : false;
                if ($decoded === false && function_exists('gzinflate')) {
                    $decoded = @gzinflate(substr($stream, 2)) ?: @gzinflate(substr($trimmedStream, 2));
                }
                $candidate = is_string($decoded) && $decoded !== '' ? $decoded : $stream;
                $extracted = $this->parsePdfTextOperators($candidate);
                if ($extracted !== '') {
                    $chunks[] = $extracted;
                }
            }
        }

        if (empty($chunks)) {
            $direct = $this->parsePdfTextOperators($binary);
            if ($direct !== '') {
                $chunks[] = $direct;
            }
        }

        return implode("\n", $chunks);
    }

    protected function parsePdfTextOperators(string $stream): string
    {
        $parts = [];
        if (preg_match_all('/BT\b(.*?)ET\b/s', $stream, $blocks)) {
            foreach ($blocks[1] as $block) {
                $lineParts = [];
                if (preg_match_all('/\[(.*?)\]\s*TJ|\(((?:\\\\.|[^\\\\()])*)\)\s*Tj|<([0-9A-Fa-f]+)>\s*Tj/s', $block, $ops, PREG_SET_ORDER)) {
                    foreach ($ops as $op) {
                        if (! empty($op[2])) {
                            $lineParts[] = $this->decodePdfString($op[2]);
                        } elseif (! empty($op[3])) {
                            $hexTxt = $this->decodePdfHexString($op[3]);
                            if ($hexTxt !== '') {
                                $lineParts[] = $hexTxt;
                            }
                        } elseif (! empty($op[1])) {
                            if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)|<([0-9A-Fa-f]+)>|(-?\d+(?:\.\d+)?)/s', $op[1], $sub, PREG_SET_ORDER)) {
                                $buf = '';
                                foreach ($sub as $item) {
                                    if (! empty($item[1])) {
                                        $buf .= $this->decodePdfString($item[1]);
                                    } elseif (! empty($item[2])) {
                                        $buf .= $this->decodePdfHexString($item[2]);
                                    } elseif (isset($item[3]) && $item[3] !== '' && (float) $item[3] < -120.0 && $buf !== '' && ! str_ends_with($buf, ' ')) {
                                        $buf .= ' ';
                                    }
                                }
                                if ($buf !== '') {
                                    $lineParts[] = $buf;
                                }
                            }
                        }
                    }
                }
                $joined = trim(implode(' ', array_filter($lineParts, fn (string $x): bool => $x !== '')));
                if ($joined !== '') {
                    $parts[] = $joined;
                }
            }
        }

        return implode("\n", $parts);
    }

    protected function decodePdfHexString(string $hex): string
    {
        $cleanHex = preg_replace('/\s+/', '', $hex) ?? '';
        if ($cleanHex === '' || strlen($cleanHex) % 2 !== 0) {
            return '';
        }

        $bin = @hex2bin($cleanHex);
        if (! is_string($bin) || $bin === '') {
            return '';
        }

        if (str_starts_with($bin, "\xFE\xFF") && function_exists('mb_convert_encoding')) {
            return (string) @mb_convert_encoding(substr($bin, 2), 'UTF-8', 'UTF-16BE');
        }

        $printableCount = preg_match_all('/[A-Za-z0-9\s.,;:()\-\/]/', $bin);
        if (strlen($bin) > 0 && ($printableCount / strlen($bin)) >= 0.75) {
            return $bin;
        }

        return '';
    }

    /**
     * Bersihkan header/footer halaman PDF Panduan Kemendikdasmen agar tidak mencemari kalimat CP/TP.
     */
    protected function stripRecurringHeadersFooters(string $text): string
    {
        $patterns = [
            '/KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH\s*/iu',
            '/BADAN STANDAR,\s*KURIKULUM,\s*DAN ASESMEN PENDIDIKAN(?:\s+KEMENDIKDASMEN|\s+KEMENTERIAN[^\n]{0,80})?(?:\s+SMP\/MTS\s+SMA\/MA\/SMK\/MAK)?\s*/iu',
            '/SMP\/MTS\s+SMA\/MA\/SMK\/MAK\s*/iu',
            '/(?:^|\s)(?:[ivxlcdm]{1,5}|\d{1,3})\s+Panduan Mata Pelajaran[^\n]{0,70}/iu',
            '/PANDUAN\s+Mata Pelajaran\s+[^\n]{0,60}Fase\s+[A-F](?:\s*[-–]\s*[A-F])?\s*/iu',
        ];

        $cleaned = preg_replace($patterns, ' ', $text) ?? $text;
        $cleaned = preg_replace("/[ \t]{2,}/", ' ', $cleaned) ?? $cleaned;
        $cleaned = preg_replace("/\n{3,}/", "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    protected function decodePdfString(string $raw): string
    {
        $str = str_replace(
            ['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'],
            ['(', ')', '\\', "\n", "\r", ' '],
            $raw
        );

        return preg_replace('/[^\P{C}\n\t]+/u', '', $str) ?? $str;
    }

    protected function normalizeExtractedText(string $raw): string
    {
        $utf8 = function_exists('mb_convert_encoding')
            ? mb_convert_encoding($raw, 'UTF-8', 'UTF-8')
            : $raw;
        $text = str_replace(["\r\n", "\r"], "\n", $utf8);
        $text = preg_replace('/[^\P{C}\n\t]+/u', '', $text) ?? $text;
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * @return array<int, string>
     */
    protected function buildSubjectSearchTerms(string $subjectName): array
    {
        $clean = trim(preg_replace('/\([^)]*\)/', '', $subjectName) ?? $subjectName);
        $terms = [$clean, $subjectName];

        $withoutLevel = trim((string) preg_replace('/\b(tingkat lanjut|peminatan|wajib|pilihan)\b/i', '', $clean));
        if ($withoutLevel !== '' && $withoutLevel !== $clean) {
            $terms[] = $withoutLevel;
        }

        if (str_contains(mb_strtolower($clean), 'ppkn') || str_contains(mb_strtolower($clean), 'pancasila')) {
            $terms[] = 'Pendidikan Pancasila';
        }
        if (str_contains(mb_strtolower($clean), 'pai') || str_contains(mb_strtolower($clean), 'agama islam')) {
            $terms[] = 'Pendidikan Agama Islam dan Budi Pekerti';
        }
        if (str_contains(mb_strtolower($clean), 'pjok')) {
            $terms[] = 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
        }

        return array_values(array_unique(array_filter(array_map('trim', $terms))));
    }

    /**
     * Deteksi teks sampul, hak cipta, daftar pengarah/penulis, atau daftar isi agar tidak dianggap sebagai CP/TP.
     */
    protected function isFrontMatterNoise(string $text): bool
    {
        $trimmed = trim($text);
        if (mb_strlen($trimmed) < 18) {
            return true;
        }

        $lower = mb_strtolower($trimmed);
        $noisePatterns = [
            '/\b(pengarah|penanggung jawab|penelaah|penyunting|ilustrator|penata letak|narasumber|kontributor|desainer|katalog dalam terbitan|diterbitkan oleh|hak cipta|isbn|tim penyusun|cetakan pertama)\b/u',
            '/\bbadan standar,\s*kurikulum/u',
            '/\bpusat kurikulum dan pembelajaran\b/u',
            '/smp\/mts\s+sma\/ma\/smk\/mak/u',
            '/\.{4,}/u',
            '/^(?:kata pengantar|daftar isi|daftar tabel|daftar gambar|bibliografi|daftar pustaka)\b/u',
        ];

        foreach ($noisePatterns as $pat) {
            if (preg_match($pat, $lower)) {
                return true;
            }
        }

        if (preg_match('/\b(prof|dr|m\.pd|m\.kom|m\.sc|m\.ed|ph\.d|s\.pd|s\.kom)\b/u', $lower)
            && ! preg_match('/\b(peserta didik|murid|memahami|menerapkan|menganalisis|merancang|mengevaluasi)\b/u', $lower)) {
            return true;
        }

        // Reject all-caps document covers / banners when no action competency verb is present
        $lettersOnly = preg_replace('/[^A-Za-z]/', '', $trimmed) ?? '';
        if (strlen($lettersOnly) >= 20) {
            $upperCount = preg_match_all('/[A-Z]/', $lettersOnly);
            if (($upperCount / strlen($lettersOnly)) > 0.65 && ! preg_match('/\b(memahami|menerapkan|menganalisis|merancang|mengevaluasi|peserta didik)\b/', $lower)) {
                return true;
            }
        }

        return false;
    }

    protected static function extractCompetencyVerbsStatic(string $text): string
    {
        $verbs = [
            'menganalisis', 'mengevaluasi', 'merancang', 'mencipta', 'memahami', 'menjelaskan',
            'menerapkan', 'mengidentifikasi', 'membandingkan', 'mengomunikasikan', 'menyajikan',
            'memecahkan', 'membuktikan', 'menalar', 'mengonstruksi', 'mendemonstrasikan',
        ];
        $found = [];
        $lower = mb_strtolower($text);
        foreach ($verbs as $v) {
            if (str_contains($lower, $v)) {
                $found[] = ucfirst($v);
            }
        }

        return ! empty($found) ? implode(', ', array_slice($found, 0, 4)) : 'Memahami & Menerapkan';
    }

    protected static function extractScopePhraseStatic(string $text): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
        $clean = preg_replace('/^peserta didik (?:dapat|mampu)\s+\w+\s+/i', '', $clean) ?? $clean;

        return Str::limit($clean, 90);
    }
}

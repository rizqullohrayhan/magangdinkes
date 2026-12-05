<?php

namespace App\Services;

use App\Models\LetterTemplateVersion;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Throwable;
use ZipArchive;

class LetterTemplateService
{
    public const PLACEHOLDERS = [
        'nomor_urut' => 'Titik-titik untuk nomor urut manual',
        'tahun' => 'Tahun surat penerimaan',
        'tanggal_surat' => 'Tanggal pembuatan draft',
        'jabatan_penanda_tangan' => 'Jabatan penanda tangan surat pengantar',
        'universitas' => 'Nama institusi pemohon',
        'kota_universitas' => 'Lokasi surat pengantar',
        'nomor_surat_kampus' => 'Nomor surat pengantar',
        'tanggal_surat_kampus' => 'Tanggal surat pengantar',
        'sebutan_peserta' => 'Mahasiswa, Siswa, atau Mahasiswa/Siswa',
        'jenjang_program_studi' => 'Jenjang dan program studi anggota yang diterima',
        'tanggal_mulai' => 'Tanggal mulai paling awal',
        'tanggal_selesai' => 'Tanggal selesai paling akhir',
        'no' => 'Nomor baris anggota',
        'nama' => 'Nama lengkap dan NIM/NIS',
        'penempatan' => 'Sub-bidang, bidang, dan periode bila berbeda',
        'nama_kontak' => 'Nama narahubung Dinas Kesehatan',
        'telp_kontak' => 'Telepon narahubung Dinas Kesehatan',
        'nama_kepala' => 'Nama penanda tangan surat penerimaan',
        'pangkat' => 'Pangkat penanda tangan surat penerimaan',
        'nip' => 'NIP penanda tangan surat penerimaan',
    ];

    public function __construct(private readonly SettingService $settings, private readonly AuditLogger $audit) {}

    public function activePath(): string
    {
        return $this->settings->getString('letter_template_path');
    }

    public function processor(): array
    {
        $path = $this->activePath();
        $version = $path === '' ? null : LetterTemplateVersion::query()->where('path', $path)->first();
        $file = $path === '' ? resource_path('templates/surat-penerimaan-magang.docx') : Storage::disk('local')->path($path);
        if (! is_file($file) || ($path !== '' && $version === null)) {
            throw ValidationException::withMessages(['template' => 'Template surat aktif tidak ditemukan. Pilih template bawaan atau unggah penggantinya.']);
        }

        return [new TemplateProcessor($file), $version?->id];
    }

    public function upload(UploadedFile $file, int $actor): LetterTemplateVersion
    {
        $unknown = $this->inspect($file->getPathname());
        $path = $file->store('acceptance-letters/templates', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['template' => 'Template gagal disimpan.']);
        }

        try {
            return DB::transaction(function () use ($file, $actor, $unknown, $path): LetterTemplateVersion {
                $version = LetterTemplateVersion::query()->create([
                    'path' => $path,
                    'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                    'unknown_placeholders' => $unknown,
                    'uploaded_by' => $actor,
                ]);
                $this->settings->set('letter_template_path', $version->path);
                $this->audit->log('letter_template_uploaded', 'letter_template_versions', $version->id, null, ['unknown_placeholders' => $unknown], $actor);

                return $version;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
    }

    public function restoreDefault(int $actor): void
    {
        DB::transaction(function () use ($actor): void {
            $previous = $this->activePath();
            $this->settings->set('letter_template_path', null);
            $this->audit->log('letter_template_default_restored', 'letter_template_versions', null, ['path' => $previous], null, $actor);
        });
    }

    private function inspect(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['template' => 'Berkas Word tidak valid.']);
        }

        try {
            if ($zip->numFiles > 2048 || $zip->locateName('_rels/.rels') === false) {
                throw new RuntimeException('Invalid package structure.');
            }
            $size = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $size += $entry['size'];
                if ($size > 50 * 1024 * 1024) {
                    throw new RuntimeException('Unpacked document exceeds limit.');
                }
                if (preg_match('/\.(xml|rels)$/i', $entry['name'])) {
                    $xml = $zip->getFromIndex($index);
                    if ($xml === false || stripos($xml, '<!DOCTYPE') !== false
                        || ! (new DOMDocument)->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                        throw new RuntimeException('Invalid package XML.');
                    }
                }
            }
            $types = $zip->getFromName('[Content_Types].xml');
            $document = $zip->getFromName('word/document.xml');
            if ($types === false || ! str_contains($types, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml') || $document === false) {
                throw new RuntimeException('Not a Word document.');
            }
            $processor = new TemplateProcessor($path);
            $variables = $processor->getVariables();
            $dom = new DOMDocument;
            $dom->loadXML($document, LIBXML_NONET);
            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            foreach ($xpath->query('//w:tr') as $row) {
                if (str_contains($row->textContent, '${no}') && str_contains($row->textContent, '${nama}') && str_contains($row->textContent, '${penempatan}')) {
                    $processor->cloneRowAndSetValues('no', [['no' => '1', 'nama' => 'Nama', 'penempatan' => 'Penempatan']]);
                    if (array_intersect($processor->getVariables(), ['no', 'nama', 'penempatan', 'no#1', 'nama#1', 'penempatan#1'])) {
                        throw new RuntimeException('Required placeholders are outside the repeatable table row.');
                    }

                    return array_values(array_diff($variables, array_keys(self::PLACEHOLDERS)));
                }
            }
        } catch (Throwable $error) {
            throw ValidationException::withMessages(['template' => 'Berkas Word tidak valid atau baris tabel template tidak dapat digandakan.']);
        } finally {
            $zip->close();
        }

        throw ValidationException::withMessages(['template' => 'Satu baris tabel wajib memuat ${no}, ${nama}, dan ${penempatan}.']);
    }
}

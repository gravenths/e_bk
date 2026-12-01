<?php

namespace App\Services;

use App\Models\SuratPeringatan;
use Carbon\Carbon;
use Illuminate\Support\Str;
use ZipArchive;

class SuratPeringatanDocxExporter
{
    private const CONTENT_WIDTH_TWIPS = 9638; // A4 (11906) - margin kiri (1134) - margin kanan (1134)
    private const FONT_FAMILY = 'Open Sans';

    /**
     * Buat file .docx native OOXML ukuran A4 untuk Surat Peringatan
     * dan kembalikan path file sementara beserta nama file unduhan.
     *
     * @return array{path: string, filename: string}
     */
    public function generate(SuratPeringatan $surat): array
    {
        $siswa = $surat->siswa;
        $namaSiswa = $siswa->nama ?? 'Siswa';
        $filename = 'Surat-' . Str::slug($surat->jenis_sp . '-' . $namaSiswa) . '.docx';

        $tempFile = tempnam(sys_get_temp_dir(), 'ebk-sp-');
        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            throw new \RuntimeException('File Word (.docx) tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->documentRelsXml());
        $zip->addFromString('word/styles.xml', $this->stylesXml());
        $zip->addFromString('word/document.xml', $this->documentXml($surat));
        $zip->close();

        return [
            'path' => $tempFile,
            'filename' => $filename,
        ];
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
</Types>
XML;
    }

    private function rootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;
    }

    private function documentRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    private function stylesXml(): string
    {
        $font = self::FONT_FAMILY;

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="{$font}" w:hAnsi="{$font}" w:cs="{$font}"/>
        <w:color w:val="000000"/>
        <w:sz w:val="21"/>
        <w:szCs w:val="21"/>
      </w:rPr>
    </w:rPrDefault>
    <w:pPrDefault>
      <w:pPr>
        <w:spacing w:before="0" w:after="80" w:line="260" w:lineRule="auto"/>
      </w:pPr>
    </w:pPrDefault>
  </w:docDefaults>
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
    <w:name w:val="Normal"/>
  </w:style>
</w:styles>
XML;
    }

    private function documentXml(SuratPeringatan $surat): string
    {
        $siswa = $surat->siswa;
        $tanggalSurat = ($surat->tanggal ? Carbon::parse($surat->tanggal) : now())
            ->locale('id')
            ->translatedFormat('d F Y');

        $nomorSurat = $surat->nomor_surat ?: '-';
        $jenisSp = $surat->jenis_sp ?? 'SP 1';
        $namaSiswa = $siswa->nama ?? '-';
        $nis = $siswa->nis ?? '-';
        $kelas = $siswa->kelas ?? '-';
        $jk = ($siswa->jk ?? '') === 'L' ? 'Laki-Laki' : 'Perempuan';
        $totalPoin = (string) ($siswa->total_poin ?? 0);

        $body = '';

        // 1. KOP SURAT
        $body .= $this->paragraph($this->run('PEMERINTAH PROVINSI KALIMANTAN SELATAN', true, 22), 'center', 0, 20, 240);
        $body .= $this->paragraph($this->run('DINAS PENDIDIKAN DAN KEBUDAYAAN', true, 22), 'center', 0, 20, 240);
        $body .= $this->paragraph($this->run('SMA NEGERI 8 BANJARMASIN', true, 28), 'center', 20, 40, 240);
        $body .= $this->paragraph($this->run('Jl. SMAN 8 RT 23 RW 02 No. 26 Alalak Tengah, Banjarmasin Utara, Kota Banjarmasin', false, 18), 'center', 0, 20, 220);
        $body .= $this->paragraphWithBottomDoubleBorder(
            $this->run('Email: smanegeri8banjarmasin@gmail.com   Website: www.sman8bjmkalsel.sch.id', false, 18),
            'center'
        );

        // 2. TANGGAL SURAT
        $body .= $this->paragraph($this->run('Banjarmasin, ' . $tanggalSurat, false, 21), 'right', 120, 120, 240);

        // 3. META SURAT (Nomor, Lampiran, Perihal)
        $body .= $this->borderlessKeyValueTable([
            ['Nomor', $nomorSurat, false],
            ['Lampiran', '-', false],
            ['Perihal', 'Surat Peringatan ' . $jenisSp, true],
        ], 1500, 250, 7888, 120);

        // 4. JUDUL SURAT
        $body .= $this->paragraph(
            $this->run('SURAT PERINGATAN (' . $jenisSp . ')', true, 23, true),
            'center',
            120,
            160,
            240
        );

        // 5. PARAGRAF PEMBUKA
        $body .= $this->paragraph(
            $this->run('Yang bertanda tangan di bawah ini, Tim Bimbingan Konseling menerbitkan ', false, 21)
            . $this->run('Surat Peringatan ' . $jenisSp, true, 21)
            . $this->run(' kepada siswa berikut:', false, 21),
            'both',
            0,
            120,
            260
        );

        // 6. IDENTITAS SISWA
        $body .= $this->borderlessKeyValueTable([
            ['Nama Siswa', $namaSiswa, false, true],
            ['NIS', $nis, false, true],
            ['Kelas', $kelas, false, true],
            ['Jenis Kelamin', $jk, false, true],
            ['Total Akumulasi Poin', $totalPoin . ' Poin', true, true],
        ], 2600, 250, 6788, 120);

        // 7. PENGANTAR TABEL PELANGGARAN
        $body .= $this->paragraph(
            $this->run('Daftar rincian poin pelanggaran tata tertib sekolah yang telah dicapai:', false, 21),
            'left',
            40,
            100,
            240
        );

        // 8. TABEL PELANGGARAN
        $body .= $this->violationsTable($siswa ? ($siswa->riwayatPelanggaran ?? collect()) : collect());

        // 9. PARAGRAF PENUTUP
        $body .= $this->paragraph(
            $this->run('Demikian Surat Peringatan ini dibuat agar siswa yang bersangkutan dapat memperbaiki sikap dan tidak mengulangi pelanggaran aturan tata tertib sekolah.', false, 21),
            'both',
            140,
            220,
            260
        );

        // 10. BLOK TANDA TANGAN
        $body .= $this->signaturesTable($tanggalSurat);

        // Page size A4 (11906 x 16838 twips), margin atas/bawah 1.5 cm (850), kiri/kanan 2 cm (1134)
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    {$body}
    <w:sectPr>
      <w:pgSz w:w="11906" w:h="16838"/>
      <w:pgMar w:top="850" w:right="1134" w:bottom="850" w:left="1134" w:header="708" w:footer="708" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
XML;
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function run(string $text, bool $bold = false, int $halfPoints = 21, bool $underline = false): string
    {
        $font = self::FONT_FAMILY;
        $bXml = $bold ? '<w:b/><w:bCs/>' : '';
        $uXml = $underline ? '<w:u w:val="single"/>' : '';

        return '<w:r><w:rPr><w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '" w:cs="' . $font . '"/>'
            . $bXml . $uXml
            . '<w:color w:val="000000"/><w:sz w:val="' . $halfPoints . '"/><w:szCs w:val="' . $halfPoints . '"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->esc($text) . '</w:t></w:r>';
    }

    private function paragraph(string $runsXml, string $align = 'left', int $before = 0, int $after = 80, int $line = 250): string
    {
        return '<w:p><w:pPr><w:jc w:val="' . $align . '"/>'
            . '<w:spacing w:before="' . $before . '" w:after="' . $after . '" w:line="' . $line . '" w:lineRule="auto"/>'
            . '</w:pPr>' . $runsXml . '</w:p>';
    }

    private function paragraphWithBottomDoubleBorder(string $runsXml, string $align = 'center'): string
    {
        return '<w:p><w:pPr>'
            . '<w:pBdr><w:bottom w:val="double" w:sz="12" w:space="6" w:color="000000"/></w:pBdr>'
            . '<w:jc w:val="' . $align . '"/>'
            . '<w:spacing w:before="0" w:after="140" w:line="220" w:lineRule="auto"/>'
            . '</w:pPr>' . $runsXml . '</w:p>';
    }

    /**
     * Tabel 3 kolom tanpa border untuk meta surat dan biodata siswa.
     *
     * @param array<int, array{0: string, 1: string, 2?: bool, 3?: bool}> $rows
     */
    private function borderlessKeyValueTable(array $rows, int $wLabel, int $wColon, int $wValue, int $afterSpacing): string
    {
        $total = $wLabel + $wColon + $wValue;
        $rowsXml = '';

        foreach ($rows as $row) {
            $label = $row[0];
            $value = $row[1];
            $boldValue = $row[2] ?? false;
            $boldLabel = $row[3] ?? false;

            $rowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                . $this->plainCell($wLabel, $this->paragraph($this->run($label, $boldLabel, 21), 'left', 0, 30, 240))
                . $this->plainCell($wColon, $this->paragraph($this->run(':', false, 21), 'left', 0, 30, 240))
                . $this->plainCell($wValue, $this->paragraph($this->run($value, $boldValue, 21), 'left', 0, 30, 240))
                . '</w:tr>';
        }

        return '<w:tbl><w:tblPr>'
            . '<w:tblW w:w="' . $total . '" w:type="dxa"/>'
            . '<w:tblLayout w:type="fixed"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/>'
            . '<w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="20" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:bottom w:w="20" w:type="dxa"/><w:right w:w="40" w:type="dxa"/></w:tblCellMar>'
            . '</w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . $wLabel . '"/><w:gridCol w:w="' . $wColon . '"/><w:gridCol w:w="' . $wValue . '"/></w:tblGrid>'
            . $rowsXml
            . '</w:tbl>'
            . $this->paragraph('', 'left', 0, $afterSpacing, 120);
    }

    private function plainCell(int $width, string $contentXml): string
    {
        return '<w:tc><w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/><w:vAlign w:val="top"/></w:tcPr>'
            . $contentXml . '</w:tc>';
    }

    private function violationsTable($riwayatList): string
    {
        $cols = [600, 1400, 3800, 900, 2938]; // Total = 9638 twips (17 cm)
        $total = array_sum($cols);

        $headerXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>'
            . $this->borderedCell($cols[0], $this->paragraph($this->run('No', true, 19), 'center', 0, 0, 220), true)
            . $this->borderedCell($cols[1], $this->paragraph($this->run('Tanggal', true, 19), 'left', 0, 0, 220), true)
            . $this->borderedCell($cols[2], $this->paragraph($this->run('Jenis Pelanggaran', true, 19), 'left', 0, 0, 220), true)
            . $this->borderedCell($cols[3], $this->paragraph($this->run('Poin', true, 19), 'center', 0, 0, 220), true)
            . $this->borderedCell($cols[4], $this->paragraph($this->run('Keterangan', true, 19), 'left', 0, 0, 220), true)
            . '</w:tr>';

        $bodyRowsXml = '';
        $items = $riwayatList ?? [];
        if (count($items) === 0) {
            $bodyRowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $total . '" w:type="dxa"/><w:gridSpan w:val="5"/><w:vAlign w:val="center"/></w:tcPr>'
                . $this->paragraph($this->run('Belum ada riwayat pelanggaran.', false, 19), 'center', 0, 0, 220)
                . '</w:tc></w:tr>';
        } else {
            $no = 1;
            foreach ($items as $r) {
                $tanggal = $r->tanggal ? $r->tanggal->format('d/m/Y') : '-';
                $jenis = $r->jenisPelanggaran->nama ?? '-';
                $poin = '+' . ($r->jenisPelanggaran->poin ?? 0);
                $ket = $r->keterangan ?: '-';

                $bodyRowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                    . $this->borderedCell($cols[0], $this->paragraph($this->run((string) $no++, false, 19), 'center', 0, 0, 220))
                    . $this->borderedCell($cols[1], $this->paragraph($this->run($tanggal, false, 19), 'left', 0, 0, 220))
                    . $this->borderedCell($cols[2], $this->paragraph($this->run($jenis, false, 19), 'left', 0, 0, 220))
                    . $this->borderedCell($cols[3], $this->paragraph($this->run($poin, true, 19), 'center', 0, 0, 220))
                    . $this->borderedCell($cols[4], $this->paragraph($this->run($ket, false, 19), 'left', 0, 0, 220))
                    . '</w:tr>';
            }
        }

        return '<w:tbl><w:tblPr>'
            . '<w:tblW w:w="' . $total . '" w:type="dxa"/>'
            . '<w:tblLayout w:type="fixed"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="70" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:bottom w:w="70" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar>'
            . '</w:tblPr>'
            . '<w:tblGrid>'
            . '<w:gridCol w:w="' . $cols[0] . '"/>'
            . '<w:gridCol w:w="' . $cols[1] . '"/>'
            . '<w:gridCol w:w="' . $cols[2] . '"/>'
            . '<w:gridCol w:w="' . $cols[3] . '"/>'
            . '<w:gridCol w:w="' . $cols[4] . '"/>'
            . '</w:tblGrid>'
            . $headerXml
            . $bodyRowsXml
            . '</w:tbl>';
    }

    private function borderedCell(int $width, string $contentXml, bool $isHeader = false): string
    {
        $shd = $isHeader ? '<w:shd w:val="clear" w:color="auto" w:fill="F3F4F6"/>' : '';

        return '<w:tc><w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/>' . $shd . '<w:vAlign w:val="center"/></w:tcPr>'
            . $contentXml . '</w:tc>';
    }

    private function signaturesTable(string $tanggalSurat): string
    {
        $half = (int) (self::CONTENT_WIDTH_TWIPS / 2); // 4819
        $total = $half * 2;

        $leftCellContent = $this->paragraph($this->run(' ', false, 21), 'center', 0, 20, 240)
            . $this->paragraph($this->run('Guru Bimbingan Konseling (BK)', false, 21), 'center', 0, 720, 240)
            . $this->paragraph($this->run('........................................', false, 21), 'center', 0, 20, 240)
            . $this->paragraph($this->run('NIP. ................................', false, 21), 'center', 0, 0, 240);

        $rightCellContent = $this->paragraph($this->run('Banjarmasin, ' . $tanggalSurat, false, 21), 'center', 0, 20, 240)
            . $this->paragraph($this->run('Kepala Sekolah', false, 21), 'center', 0, 720, 240)
            . $this->paragraph($this->run('........................................', false, 21), 'center', 0, 20, 240)
            . $this->paragraph($this->run('NIP. ................................', false, 21), 'center', 0, 0, 240);

        return '<w:tbl><w:tblPr>'
            . '<w:tblW w:w="' . $total . '" w:type="dxa"/>'
            . '<w:tblLayout w:type="fixed"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/>'
            . '<w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '</w:tblBorders>'
            . '</w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . $half . '"/><w:gridCol w:w="' . $half . '"/></w:tblGrid>'
            . '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
            . $this->plainCell($half, $leftCellContent)
            . $this->plainCell($half, $rightCellContent)
            . '</w:tr>'
            . '</w:tbl>';
    }
}

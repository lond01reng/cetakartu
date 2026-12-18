<?php

namespace App\Controllers\Admin;
use App\Models\AnggotaModel;
use App\Models\NotaModel;
use App\Controllers\BaseController;

class Anggota extends BaseController
{
  public function __construct()
  {
    $this->angg = new AnggotaModel();
    $this->nt = new NotaModel();
  }

  // =====================================================
  // NORMALISASI HURUF AWAL KATA
  // =====================================================

  private function kapitalAwalKata($teks)
  {
    if (!is_string($teks) || trim($teks) === '') {
      return $teks;
    }

    // Ubah semua huruf menjadi kecil
    $teks = mb_strtolower(trim($teks), 'UTF-8');

    // Kapital pada awal kata.
    // Petik tunggal di awal kata tetap diikuti huruf kapital.
    // Petik tunggal di tengah kata tidak memicu kapitalisasi.
    $teks = preg_replace_callback(
      '/(^|\s)([\'’]?)(\p{L})/u',
      function ($match) {
        return $match[1]
          . $match[2]
          . mb_strtoupper($match[3], 'UTF-8');
      },
      $teks
    );

    return $teks;
  }

  // =====================================================
  // DAFTAR ANGGOTA
  // =====================================================

  public function index($nota)
  {
    $data = [
      'act' => 'daftar_anggota',
      'title' => 'Daftar Anggota',
      'nt' => $nota,
      'anggota' => $this->angg->getAnggota($nota)
    ];

    if (!empty($this->nt->getNota1($nota))) {
      return view('admin/daftar_anggota', $data);
    }

    return redirect()->to(base_url('admin/beranda'));
  }

  public function mTambahAnggota()
  {
    $data = [
      'nota' => $this->request->getUri()->getSegment(3)
    ];

    return view('admin/modal_anggota', $data);
  }

  // =====================================================
  // IMPORT CSV
  // =====================================================

  public function simpan_anggota($nota)
  {
    $csvRule = [
      'f_csv' => 'uploaded[f_csv]|max_size[f_csv,2048]|ext_in[f_csv,csv]'
    ];

    $csvErr = [
      'f_csv' => [
        'uploaded' => 'Harap pilih file CSV.',
        'max_size' => 'Ukuran file tidak boleh melebihi 2 MB.',
        'ext_in' => 'Format file harus berupa CSV.'
      ]
    ];

    if (!$this->validate($csvRule, $csvErr)) {
      session()->setFlashdata(
        'errors',
        $this->validator->getErrors()
      );

      return redirect()->back();
    }

    $file = $this->request->getFile('f_csv');

    if ($file && $file->isValid() && !$file->hasMoved()) {
      $newName = $file->getRandomName();
      $uploadPath = WRITEPATH . 'uploads';

      if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
      }

      $file->move($uploadPath, $newName);

      $filePath = $uploadPath . '/' . $newName;

      if ($this->prosesCSV($filePath, $nota) === true) {
        return redirect()
          ->to(base_url('admin/daftar_anggota/' . $nota))
          ->with('success', 'Data berhasil diupload.');
      }

      return redirect()
        ->to(base_url('admin/daftar_anggota/' . $nota))
        ->with('errors', [
          'File CSV salah, gunakan CSV dari template.'
        ]);
    }

    return redirect()->back()->with('errors', [
      'Terjadi kesalahan saat mengupload file CSV.'
    ]);
  }

  private function prosesCSV($filePath, $nota)
  {
    $file = fopen($filePath, 'r');

    if (!$file) {
      return false;
    }

    $header = fgetcsv($file, 1000, ';');

    if (!$header) {
      fclose($file);
      unlink($filePath);
      return false;
    }

    // Bersihkan BOM
    if (isset($header[0])) {
      $header[0] = preg_replace(
        '/^\xEF\xBB\xBF/',
        '',
        $header[0]
      );
    }

    if (!in_array('ag_nisn', $header)) {
      fclose($file);
      unlink($filePath);
      return false;
    }

    $ctHead = count($header);
    $csvArr = [];

    while (($filedata = fgetcsv($file, 1000, ';')) !== false) {
      if (count($filedata) != $ctHead) {
        continue;
      }

      $row = array_combine($header, $filedata);

      if ($row === false) {
        continue;
      }

      // =================================================
      // NORMALISASI SEMUA DATA TEKS
      // =================================================

      foreach ($row as $kolom => $nilai) {
        if (is_string($nilai) && $kolom !== 'ag_nisn') {
          $row[$kolom] = $this->kapitalAwalKata($nilai);
        }
      }

      // =================================================
      // NORMALISASI NISN
      // =================================================

      if (isset($row['ag_nisn'])) {
        $nisn = preg_replace(
          '/[^0-9]/',
          '',
          trim($row['ag_nisn'])
        );

        if (strlen($nisn) > 10) {
          $row['ag_nisn'] = '';
        } else {
          $row['ag_nisn'] = str_pad(
            $nisn,
            10,
            '0',
            STR_PAD_LEFT
          );
        }
      }

      // =================================================
      // NORMALISASI TANGGAL
      // =================================================

      if (isset($row['ag_tgl'])) {
        $row['ag_tgl'] = $this->formatTanggal(
          $row['ag_tgl']
        );
      }

      // =================================================
      // SIMPAN DATA
      // =================================================

      $this->prosesCSVRow($row, $nota);
    }

    fclose($file);
    unlink($filePath);

    return true;
  }

  private function formatTanggal($tanggal)
  {
    if (empty($tanggal)) {
      return null;
    }

    $tanggal = trim($tanggal);

    $formats = [
      'd/m/Y',
      'd-m-Y',
      'd.m.Y',
      'Y/m/d',
      'Y-m-d',
      'Y.m.d',
      'd/m/y',
      'd-m-y',
      'd.m.y'
    ];

    foreach ($formats as $format) {
      $date = \DateTime::createFromFormat('!' . $format, $tanggal);

      $errors = \DateTime::getLastErrors();

      if (
        $date &&
        ($errors === false ||
          ($errors['warning_count'] === 0 &&
            $errors['error_count'] === 0)) &&
        $date->format($format) === $tanggal
      ) {
        return $date->format('Y-m-d');
      }
    }

    try {
      $date = new \DateTime($tanggal);
      return $date->format('Y-m-d');
    } catch (\Exception $e) {
      return null;
    }
  }

  private function prosesCSVRow($rowData, $nota)
  {
    $this->angg->simpan_csv($rowData, $nota);
  }

  // =====================================================
  // EDIT BIODATA
  // =====================================================

  public function edit_bio($nisn)
  {
    $data = $this->angg->getNisn($nisn);

    return view('admin/modal_edit', [
      'data' => $data
    ]);
  }

  // =====================================================
  // SIMPAN BIODATA
  // =====================================================

  public function simpan_bio($nisn)
  {
    $valRule = [
      'bio_nama' => 'required|regex_match[/^[a-zA-Z\' ]+$/]|min_length[3]|max_length[100]',
      'bio_nick' => 'required|regex_match[/^[a-zA-Z\' ]+$/]|min_length[3]|max_length[16]',
      'bio_tempat' => 'required|alpha_space|min_length[3]|max_length[24]',
      'bio_tgl' => 'required|valid_date',
      'bio_bapak' => 'required|regex_match[/^[a-zA-Z\' ]+$/]|min_length[3]|max_length[100]',
      'bio_rt' => 'required|numeric|max_length[2]',
      'bio_rw' => 'required|numeric|max_length[2]',
      'bio_dusun' => 'required|alpha_space|min_length[3]|max_length[24]',
      'bio_desa' => 'required|alpha_space|min_length[3]|max_length[24]',
      'bio_kec' => 'required|alpha_space|min_length[3]|max_length[24]'
    ];

    $valError = [
      'bio_nama' => [
        'required' => 'Nama Wajib Diisi',
        'regex_match' => 'Karakter Nama hanya boleh huruf, spasi dan petik tunggal',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 100 karakter'
      ],
      'bio_nick' => [
        'required' => 'Nama Pendek Wajib Diisi',
        'regex_match' => 'Karakter Nama hanya boleh huruf, spasi dan petik tunggal',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 16 karakter'
      ],
      'bio_tempat' => [
        'required' => 'Tempat Lahir Wajib Diisi',
        'alpha_space' => 'Karakter Tempat Lahir hanya boleh huruf',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 24 karakter'
      ],
      'bio_tgl' => [
        'required' => 'Tanggal Lahir Wajib Diisi',
        'valid_date' => 'Format tanggal yyyy-mm-dd'
      ],
      'bio_bapak' => [
        'required' => 'Nama Bapak Wajib Diisi',
        'regex_match' => 'Karakter Nama hanya boleh huruf, spasi dan petik tunggal',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 100 karakter'
      ],
      'bio_rt' => [
        'required' => 'RT Wajib Diisi',
        'numeric' => 'RT hanya boleh angka',
        'max_length' => 'Maksimal 2'
      ],
      'bio_rw' => [
        'required' => 'RW Wajib Diisi',
        'numeric' => 'RW hanya boleh angka',
        'max_length' => 'Maksimal 2'
      ],
      'bio_dusun' => [
        'required' => 'Dusun Wajib Diisi',
        'alpha_space' => 'Karakter Dusun hanya boleh huruf',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 24 karakter'
      ],
      'bio_desa' => [
        'required' => 'Desa Wajib Diisi',
        'alpha_space' => 'Karakter Desa hanya boleh huruf',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 24 karakter'
      ],
      'bio_kec' => [
        'required' => 'Kecamatan Wajib Diisi',
        'alpha_space' => 'Karakter Kecamatan hanya boleh huruf',
        'min_length' => 'Minimal 3 karakter',
        'max_length' => 'Maksimal 24 karakter'
      ]
    ];

    if (!$this->validate($valRule, $valError)) {
      session()->setFlashdata(
        'errors',
        $this->validator->getErrors()
      );

      return redirect()->back();
    }

    // =================================================
    // AMBIL DAN NORMALISASI DATA
    // =================================================

    $ag_nama = $this->kapitalAwalKata(
      $this->request->getPost('bio_nama')
    );

    $ag_nick = $this->kapitalAwalKata(
      $this->request->getPost('bio_nick')
    );

    $ag_tempat = $this->kapitalAwalKata(
      $this->request->getPost('bio_tempat')
    );

    $ag_tgl = $this->request->getPost('bio_tgl');

    $ag_bapak = $this->kapitalAwalKata(
      $this->request->getPost('bio_bapak')
    );

    $ag_rt = $this->request->getPost('bio_rt');
    $ag_rw = $this->request->getPost('bio_rw');

    $ag_dusun = $this->kapitalAwalKata(
      $this->request->getPost('bio_dusun')
    );

    $ag_desa = $this->kapitalAwalKata(
      $this->request->getPost('bio_desa')
    );

    $ag_kec = $this->kapitalAwalKata(
      $this->request->getPost('bio_kec')
    );

    // =================================================
    // STATUS DL
    // =================================================

    $check = $this->request->getPost('bio_dl');

    if (isset($check)) {
      $ag_dl = null;
    } else {
      $ag_dl = date('Y-m-d H:i:s');
    }

    // =================================================
    // DATA UNTUK DATABASE
    // =================================================

    $data = [
      'ag_nama' => $ag_nama,
      'ag_nick' => $ag_nick,
      'ag_tempat' => $ag_tempat,
      'ag_tgl' => $ag_tgl,
      'ag_bapak' => $ag_bapak,
      'ag_rt' => $ag_rt,
      'ag_rw' => $ag_rw,
      'ag_dusun' => $ag_dusun,
      'ag_desa' => $ag_desa,
      'ag_kec' => $ag_kec,
      'ag_dl' => $ag_dl
    ];

    $this->angg->updateBio($nisn, $data);

    return redirect()->to(previous_url() . '#' . $nisn);
  }

  // =====================================================
  // STATUS CETAK
  // =====================================================

  public function status_cetak()
  {
    $nisn = $this->request->getPost('ag_nisn');

    $this->angg->status_cetak($nisn);

    return redirect()->to(previous_url() . '#' . $nisn);
  }

  // =====================================================
  // UPLOAD FOTO
  // =====================================================

  public function upload_foto()
  {
    return view('admin/modal_foto', []);
  }

  public function simpan_foto($nota, $nisn)
  {
    $path = ROOTPATH . 'public/uploads/' . $nota;

    if (!is_dir($path)) {
      mkdir($path, 0755, true);
    }

    $valRule = [
      'foto' => 'uploaded[foto]|max_size[foto,3072]|ext_in[foto,jpg,png]'
    ];

    $valError = [
      'foto' => [
        'uploaded' => 'Harap pilih file foto.',
        'max_size' => 'Ukuran file foto tidak boleh melebihi 3 MB.',
        'ext_in' => 'Format file foto harus berupa JPG atau PNG.'
      ]
    ];

    if (!$this->validate($valRule, $valError)) {
      session()->setFlashdata(
        'errors',
        $this->validator->getErrors()
      );

      return redirect()->back();
    }

    $file = $this->request->getFile('foto');

    if ($file->isValid() && !$file->hasMoved()) {
      $xtipe = strtolower($file->getExtension());
      $nama = $nisn . '.' . $xtipe;

      $filefoto = FCPATH . 'uploads/' . $nota . '/' . $nama;

      if (file_exists($filefoto)) {
        unlink($filefoto);
      }

      $file->move($path, $nama);

      $this->resize_foto($filefoto);

      session()->setFlashdata(
        'success',
        'Foto berhasil diupload.'
      );

      return redirect()->to(
        base_url('admin/daftar_anggota/' . $nota . '#' . $nisn)
      );
    }

    session()->setFlashdata('errors', [
      'foto' => 'Terjadi kesalahan saat mengupload foto.'
    ]);

    return redirect()->back();
  }

  // =====================================================
  // RESIZE FOTO 3 X 4
  // =====================================================

  private function resize_foto($filefoto)
  {
    if (!file_exists($filefoto)) {
      throw new \Exception(
        'File gambar tidak ditemukan: ' . $filefoto
      );
    }

    $imageService = \Config\Services::image();
    $image = $imageService->withFile($filefoto);

    $size = getimagesize($filefoto);

    $originalWidth = $size[0];
    $originalHeight = $size[1];

    // Target 3x4 cm pada 300 DPI
    $targetWidth = 354;
    $targetHeight = 472;

    $aspectRatioTarget = $targetWidth / $targetHeight;
    $aspectRatioOriginal = $originalWidth / $originalHeight;

    if ($aspectRatioOriginal > $aspectRatioTarget) {
      $newWidth = (int) ($originalHeight * $aspectRatioTarget);
      $newHeight = $originalHeight;

      $x = (int) (($originalWidth - $newWidth) / 2);
      $y = 0;
    } else {
      $newWidth = $originalWidth;
      $newHeight = (int) ($originalWidth / $aspectRatioTarget);

      $x = 0;
      $y = (int) (($originalHeight - $newHeight) / 2);
    }

    $image
      ->crop($newWidth, $newHeight, $x, $y)
      ->resize($targetWidth, $targetHeight, false)
      ->save($filefoto);
  }

  // =====================================================
  // DOWNLOAD DATA ANGGOTA
  // =====================================================

  public function dlAnggota($nota)
  {
    $data = $this->angg->getAnggota($nota);

    header('Content-Type: text/csv; charset=utf-8');

    header(
      'Content-Disposition: attachment; filename="DataAnggota_' .
      $nota . '.csv"'
    );

    header('Pragma: no-cache');
    header('Expires: 0');

    $judul = [
      'NISN',
      'Nama',
      'Nama Pendek',
      'No Induk',
      'Jurusan',
      'Tgl Lahir',
      'Tempat Lahir',
      'Bapak',
      'RT',
      'RW',
      'Dusun',
      'Desa',
      'Kec',
      'Kab',
      'Kelas'
    ];

    $output = fopen('php://output', 'w');

    fputcsv($output, $judul, ';');

    foreach ($data as $row) {
      $csv_row = [
        strval($row->ag_nisn),
        $row->ag_nama,
        $row->ag_nick,
        $row->ag_induk,
        $row->ag_jurusan,
        (string) date('Y-m-d', strtotime($row->ag_tgl)),
        $row->ag_tempat,
        $row->ag_bapak,
        $row->ag_rt,
        $row->ag_rw,
        $row->ag_dusun,
        $row->ag_desa,
        $row->ag_kec,
        $row->ag_kab,
        $row->ag_klas
      ];

      fputcsv($output, $csv_row, ';');
    }

    fclose($output);
    exit;
  }
}
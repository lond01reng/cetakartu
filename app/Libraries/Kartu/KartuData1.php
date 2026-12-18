<?php

namespace App\Libraries\Kartu;

class KartuData
{
  protected $angg;
  protected $nota;

  public function __construct($angg, $nota)
  {
    $this->angg = $angg;
    $this->nota = $nota;
  }

  public function getSiswa($nota, $nisn)
  {
    $nt = $this->nota->getNota1($nota);
    if (empty($nt)) {
      return null;
    }

    $dt = $this->angg->cetakPribadi($nota, $nisn);
    if (empty($dt)) {
      return null;
    }

    return $this->build($nota, $dt, $nt);
  }

  public function getKelas($nota, $jurs, $kls)
  {
    $nt = $this->nota->getNota1($nota);
    if (empty($nt)) {
      return [];
    }

    $rows = $this->angg->cetakKelas($nota, $jurs, $kls);
    if (empty($rows)) {
      return [];
    }

    $result = [];

    foreach ($rows as $dt) {
      $data = $this->build($nota, $dt, $nt);
      if ($data !== null) {
        $result[] = $data;
      }
    }

    return $result;
  }

  public function getSemua($nota)
  {
    $nt = $this->nota->getNota1($nota);
    if (empty($nt)) {
      return [];
    }

    $rows = $this->angg->cetakSemua($nota);
    if (empty($rows)) {
      return [];
    }

    $result = [];

    foreach ($rows as $dt) {
      $data = $this->build($nota, $dt, $nt);
      if ($data !== null) {
        $result[] = $data;
      }
    }

    return $result;
  }

  protected function build($nota, $dt, $nt)
  {
    $foto = $this->getFoto($nota, $dt->ag_nisn);

    if ($dt->ag_tgl == '0000-00-00' || empty($dt->ag_tgl)) {
      $tgll = $dt->ag_tgl;
    } else {
      $tgll = date_id(date('Y-m-d', strtotime($dt->ag_tgl)));
    }

    $lahir = $dt->ag_tempat . ', ' . $tgll;

    $alamat1 = 'RT ' . $dt->ag_rt . ' RW ' . $dt->ag_rw . ' ' . $dt->ag_dusun . ' Desa ' . $dt->ag_desa;
    $alamat2 = 'Kec ' . $dt->ag_kec . ', ' . $dt->ag_kab;

    return [
      'nisn' => $dt->ag_nisn,
      'nama' => strtoupper($dt->ag_nama),
      'nis' => $dt->ag_induk,
      'prodi' => $dt->ag_jurusan,
      'lahir' => $lahir,
      'ortu' => $dt->ag_bapak,
      'alamat1' => $alamat1,
      'alamat2' => $alamat2,
      'sekolah' => $nt->sch_nama,
      'ks' => $nt->nt_ks,
      'nip' => $nt->nt_nip,
      'tgl' => $nt->nt_tgl,
      'nick' => $dt->ag_nick,
      'foto' => $foto,
      'template' => trim($nt->nt_tmpl),
      'bg1' => FCPATH . 'uploads/' . $nota . '/bg1_' . $nota . '.jpg',
      'bg2' => FCPATH . 'uploads/' . $nota . '/bg2_' . $nota . '.jpg',
      'ttd' => FCPATH . 'uploads/' . $nota . '/stp_' . $nota . '.png',
      'plong' => FCPATH . 'uploads/id_plong.png'
    ];
  }

  protected function getFoto($nota, $nisn)
  {
    $jpg = FCPATH . 'uploads/' . $nota . '/' . $nisn . '.jpg';
    $png = FCPATH . 'uploads/' . $nota . '/' . $nisn . '.png';

    if (file_exists($jpg)) {
      return $jpg;
    }

    if (file_exists($png)) {
      return $png;
    }

    return '';
  }
}
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ujian_model extends CI_Model {
    
    public function getDataUjian($id)
    {
        $this->datatables->select('a.id_ujian, a.token, a.nama_ujian, b.nama_matkul, a.jumlah_soal, CONCAT(a.tgl_mulai, " <br/> (", a.waktu, " Menit)") as waktu, a.jenis');
        $this->datatables->from('m_ujian a');
        $this->datatables->join('matkul b', 'a.matkul_id = b.id_matkul');
        if($id!==null){
            $this->datatables->where('dosen_id', $id);
        }
        return $this->datatables->generate();
    }
    
    public function getListUjian($id, $kelas)
    {
        $this->datatables->select("a.id_ujian, e.nama_dosen, d.nama_kelas, a.nama_ujian, b.nama_matkul, a.jumlah_soal, CONCAT(a.tgl_mulai, ' <br/> (', a.waktu, ' Menit)') as waktu,  (SELECT COUNT(id) FROM h_ujian h WHERE h.mahasiswa_id = {$id} AND h.ujian_id = a.id_ujian) AS ada");
        $this->datatables->from('m_ujian a');
        $this->datatables->join('matkul b', 'a.matkul_id = b.id_matkul');
        $this->datatables->join('kelas_dosen c', "a.dosen_id = c.dosen_id");
        $this->datatables->join('kelas d', 'c.kelas_id = d.id_kelas');
        $this->datatables->join('dosen e', 'e.id_dosen = c.dosen_id');
        $this->datatables->where('d.id_kelas', $kelas);
        return $this->datatables->generate();
    }

    public function getUjianById($id)
    {
        $this->db->select('*');
        $this->db->from('m_ujian a');
        $this->db->join('dosen b', 'a.dosen_id=b.id_dosen');
        $this->db->join('matkul c', 'a.matkul_id=c.id_matkul');
        $this->db->where('id_ujian', $id);
        return $this->db->get()->row();
    }

    public function getIdDosen($nip)
    {
        $this->db->select('id_dosen, nama_dosen')->from('dosen')->where('nip', $nip);
        return $this->db->get()->row();
    }

    public function getJumlahSoal($dosen)
    {
        $this->db->select('COUNT(id_soal) as jml_soal');
        $this->db->from('tb_soal');
        $this->db->where('dosen_id', $dosen);
        return $this->db->get()->row();
    }

    public function getIdMahasiswa($nim)
    {
        $this->db->select('*');
        $this->db->from('mahasiswa a');
        $this->db->join('kelas b', 'a.kelas_id=b.id_kelas');
        $this->db->join('jurusan c', 'b.jurusan_id=c.id_jurusan');
        $this->db->where('nim', $nim);
        return $this->db->get()->row();
    }

    public function HslUjian($id, $mhs)
    {
        $this->db->select('*, UNIX_TIMESTAMP(tgl_selesai) as waktu_habis');
        $this->db->from('h_ujian');
        $this->db->where('ujian_id', $id);
        $this->db->where('mahasiswa_id', $mhs);
        return $this->db->get();
    }

    public function getSoal($id)
    {
        $ujian = $this->getUjianById($id);
        $order = $ujian->jenis==="acak" ? 'rand()' : 'id_soal';

        $this->db->select('id_soal, soal, file, tipe_file, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban');
        $this->db->from('tb_soal');
        $this->db->where('dosen_id', $ujian->dosen_id);
        $this->db->where('matkul_id', $ujian->matkul_id);
        $this->db->order_by($order);
        $this->db->limit($ujian->jumlah_soal);
        return $this->db->get()->result();
    }

    public function ambilSoal($pc_urut_soal1, $pc_urut_soal_arr)
    {
        $this->db->select("*, {$pc_urut_soal1} AS jawaban");
        $this->db->from('tb_soal');
        $this->db->where('id_soal', $pc_urut_soal_arr);
        return $this->db->get()->row();
    }

    public function getJawaban($id_tes)
    {
        $this->db->select('list_jawaban');
        $this->db->from('h_ujian');
        $this->db->where('id', $id_tes);
        return $this->db->get()->row()->list_jawaban;
    }

    public function getHasilUjian($nip = null)
    {
        $this->datatables->select('b.id_ujian, b.nama_ujian, b.jumlah_soal, CONCAT(b.waktu, " Menit") as waktu, b.tgl_mulai');
        $this->datatables->select('c.nama_matkul, d.nama_dosen');
        $this->datatables->from('h_ujian a');
        $this->datatables->join('m_ujian b', 'a.ujian_id = b.id_ujian');
        $this->datatables->join('matkul c', 'b.matkul_id = c.id_matkul');
        $this->datatables->join('dosen d', 'b.dosen_id = d.id_dosen');
        $this->datatables->group_by('b.id_ujian');
        if($nip !== null){
            $this->datatables->where('d.nip', $nip);
        }
        return $this->datatables->generate();
    }

    public function HslUjianById($id, $dt=false)
    {
        if($dt===false){
            $db = "db";
            $get = "get";
        }else{
            $db = "datatables";
            $get = "generate";
        }
        
        $this->$db->select('d.id, a.nama, b.nama_kelas, c.nama_jurusan, d.jml_benar, d.nilai');
        $this->$db->from('mahasiswa a');
        $this->$db->join('kelas b', 'a.kelas_id=b.id_kelas');
        $this->$db->join('jurusan c', 'b.jurusan_id=c.id_jurusan');
        $this->$db->join('h_ujian d', 'a.id_mahasiswa=d.mahasiswa_id');
        $this->$db->where(['d.ujian_id' => $id]);
        return $this->$db->$get();
    }

    public function bandingNilai($id)
    {
        $this->db->select_min('nilai', 'min_nilai');
        $this->db->select_max('nilai', 'max_nilai');
        $this->db->select_avg('FORMAT(FLOOR(nilai),0)', 'avg_nilai');
        $this->db->where('ujian_id', $id);
        return $this->db->get('h_ujian')->row();
    }


    // ===================== JAWABAN PER SOAL (tabel d_jawaban) =====================

    public function getSesi($id_tes, $id_mhs)
    {
        return $this->db->get_where('h_ujian', ['id' => $id_tes, 'mahasiswa_id' => $id_mhs])->row();
    }

    // Sesi milik mahasiswa, status masih Y, dan belum lewat batas waktu (toleransi 60 detik)
    public function getSesiAktif($id_tes, $id_mhs)
    {
        $this->db->where('id', $id_tes);
        $this->db->where('mahasiswa_id', $id_mhs);
        $this->db->where('status', 'Y');
        $this->db->where('UNIX_TIMESTAMP(tgl_selesai) + 60 >=', time(), false);
        return $this->db->get('h_ujian')->row();
    }

    // Soal + jawaban peserta, urut sesuai kisi-kisi
    public function getSoalUjian($id_h_ujian)
    {
        $this->db->select('s.*, d.jawaban AS jawaban_peserta, d.ragu, d.no_urut');
        $this->db->from('d_jawaban d');
        $this->db->join('tb_soal s', 's.id_soal = d.id_soal');
        $this->db->where('d.id_h_ujian', $id_h_ujian);
        $this->db->order_by('d.no_urut', 'ASC');
        return $this->db->get()->result();
    }

    // UPDATE hanya 1 baris (1 soal)
    public function updateJawabanSatu($id_h_ujian, $id_soal, $data)
    {
        $this->db->where('id_h_ujian', $id_h_ujian);
        $this->db->where('id_soal', $id_soal);
        return $this->db->update('d_jawaban', $data);
    }

    public function getJawabanUntukNilai($id_h_ujian)
    {
        $this->db->select('d.id_soal, d.jawaban AS jawaban_peserta, s.jawaban AS kunci, s.bobot');
        $this->db->from('d_jawaban d');
        $this->db->join('tb_soal s', 's.id_soal = d.id_soal');
        $this->db->where('d.id_h_ujian', $id_h_ujian);
        return $this->db->get()->result();
    }

    // Sesi lama yang masih memakai string list_jawaban dipindah ke d_jawaban (sekali saja)
    public function migrasiJawabanLama($h)
    {
        if ($this->db->where('id_h_ujian', $h->id)->count_all_results('d_jawaban') > 0) return;
        if (empty($h->list_jawaban)) return;

        $batch = []; $no = 1;
        foreach (explode(',', $h->list_jawaban) as $item) {
            $pc = explode(':', $item);
            if (empty($pc[0])) continue;
            $batch[] = [
                'id_h_ujian' => $h->id,
                'id_soal'    => $pc[0],
                'no_urut'    => $no++,
                'jawaban'    => isset($pc[1]) ? $pc[1] : '',
                'ragu'       => (isset($pc[2]) && $pc[2] === 'Y') ? 'Y' : 'N',
            ];
        }
        if ($batch) $this->db->insert_batch('d_jawaban', $batch);
    }

}
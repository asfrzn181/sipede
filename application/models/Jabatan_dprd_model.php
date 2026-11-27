<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Jabatan_dprd_model extends CI_Model
{
    public function all(): array
    {
        return $this->db->where('is_active', 1)->order_by('urutan')->order_by('nama')->get('jabatan_dprd')->result_array();
    }

    public function find(int $id): ?array
    {
        return $this->db->get_where('jabatan_dprd', array('id' => $id))->row_array() ?: null;
    }
}

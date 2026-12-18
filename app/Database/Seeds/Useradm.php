<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Useradm extends Seeder
{
    public function run()
    {
        $uadm_data=[
            [
                'adm_uname'  => 's03do',
                'adm_pasw' =>'$2y$10$NcrNva.unjinEBjSza2PgeDX75lcf2H0qK/yiGZQwfVr2mQh3mlzy', /*loroG@2022*/
                'adm_nama'  => 'SMKN Ngadirojo',
                'adm_level'     => 'sup',
                'adm_status'    => 'vl'
            ]
        ];
        foreach($uadm_data as $data){
            $this->db->table('useradm')->insert($data);
        }
    }
}

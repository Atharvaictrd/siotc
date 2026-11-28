<?php
namespace App\Controllers;
use App\Models\UserModel;
use App\Models\AdmissionModel;

class Report extends BaseController
{
    private $db;
    public function __construct()
	{
	    
		helper(['url', 'session', 'cookie', 'form']);
		if (!isset($session)) {
			$session = session();
		}
		$session = \Config\Services::session();
    // $this->load->library('session');
    $session = session();
    $this->db = db_connect();
	}
    
    public function student_status(){
        $permissions = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');
        $data['canAdd'] = $permissions->hasPermission(
            'student_status',
            'add',
            $userId
        );

        if (
            strtoupper($this->request->getMethod()) === 'POST'
            && $this->request->getPost('section') !== null
            && !$data['canAdd']
        ) {
            return redirect()->back()->with(
                'error',
                'You do not have permission to insert student status.'
            );
        }

	    return view('acedemic/student_status', $data);  
	}

}
<?php

namespace App\Controllers;
use App\Models\Prospect;
use App\Models\MarketingModel;
class Marketing extends BaseController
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
  
	public function index()
	{
// 		return view('admin/login');
	}
	
	public function create_enquiry(){
	    $data = $this->request->getPost();
	    
	    // convert multiple select array to string
        if(isset($data['class'])){
            $data['class'] = implode(',', $data['class']);
        }
    
        $prospect = new MarketingModel();
    
        if ($prospect->insert($data)) {
            $insertedId = (int) $this->db->insertID();
            $insertedEnquiry = $insertedId > 0 ? $prospect->find($insertedId) : null;
            $logData = is_array($insertedEnquiry) ? $insertedEnquiry : $data;
            $logFields = [
                'enquiry_no',
                'enquiry_date',
                'gender',
                'gender1',
                'f_name',
                'm_name',
                'l_name',
                'class',
                'semister',
                'session',
                'last_school_attended',
                'section',
                'category',
                'percentage',
                'medium',
                'admission_status',
                'prospectus_status',
            ];
            $recordId = isset($logData['enquiry_no']) && is_numeric($logData['enquiry_no'])
                ? (int) $logData['enquiry_no']
                : null;

            activity_log(
                'Marketing',
                'CREATE',
                'New student enquiry created',
                $recordId,
                null,
                array_intersect_key($logData, array_flip($logFields))
            );

            return redirect()->to(base_url(route_to('student_enquiry')))
                ->with('success', 'Data Inserted Successfully');
        } else {
            return redirect()->to(base_url(route_to('student_enquiry')))
                ->with('error', 'Data Not Inserted');
        }
	}
	
// 	public function create_enquiry()
// 	{
// 	    	$data1 = $this->request->getVar();
// 	    	$prospect = new MarketingModel();

// 		//store in db
// 		if ($result = $prospect->create($data1)) {
// 		  //  	$data['error']['success']= 'Data Inserted Successfully';
// 				return redirect()->to(base_url(route_to('student_enquiry')) )->with('success', 'Data Inserted Successfully');
// 		}else{
// 		    	$data['error']['not']= 'Data not inserted';
// 				return redirect()->to(base_url(route_to('student_enquiry')) )->with('error', 'Data Not Inserted');
// 		}
// 	}
	
	public function delete_enquiry($id){
        return $this->removeEnquiry($id, 'student_enquiry');
    }

    public function delete_list_student_enquiry($id)
    {
        return $this->removeEnquiry($id, 'list_student_enquiry');
    }

    private function removeEnquiry($id, string $redirectPath)
    {
        $model = new MarketingModel();
        $existingEnquiry = $model->where('enquiry_no', $id)->first();
        $deleted = $model->where('enquiry_no', $id)->delete();

        if ($deleted && is_array($existingEnquiry)) {
            $logFields = [
                'enquiry_no',
                'enquiry_date',
                'gender',
                'gender1',
                'f_name',
                'm_name',
                'l_name',
                'class',
                'semister',
                'session',
                'last_school_attended',
                'section',
                'category',
                'percentage',
                'medium',
                'admission_status',
                'prospectus_status',
            ];
            $recordId = isset($existingEnquiry['enquiry_no']) && is_numeric($existingEnquiry['enquiry_no'])
                ? (int) $existingEnquiry['enquiry_no']
                : null;

            activity_log(
                'Marketing',
                'DELETE',
                'Student enquiry deleted',
                $recordId,
                array_intersect_key($existingEnquiry, array_flip($logFields)),
                null
            );
        }

        return redirect()->to(base_url($redirectPath))
            ->with('error', 'Deleted !!!');
    }
    
    public function search_enquiry(){
        
$fee_search_key=array();
$from_Date=$this->request->getVar('from_Date');
if(!empty($from_Date)){
$fee_search_key[]="enquiry_date >= $from_Date";
}
$to_Date=$this->request->getVar('to_Date');
if(!empty($to_Date)){
$fee_search_key[]="enquiry_date <= $to_Date";
}
$enquiry_no=$this->request->getVar('enquiry_no');
if(!empty($enquiry_no)){
$fee_search_key[]="enquiry_no = $enquiry_no";
}
$session=$this->request->getVar('session');
if(!empty($session))
{
$fee_search_key[]="session = $session";
}
if(!empty($fee_search_key)){
 $key= ' WHERE ('.implode(' AND ',$fee_search_key).') ';
 $search = $key;
}
if (!isset($key)) {
    $key = '';
    $search = '';
}
if(!empty($enquiry_no)){
 $query1= $this->db->query("SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC");
 $data['source']=$query1->getResultArray();
    }else{
    $query2= $this->db->query("SELECT * FROM marketing_enquiry ORDER BY enquiry_no DESC");
 $data['source']=$query2->getResultArray();
}
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAddListStudentEnquiry'] = $permissions->hasPermission(
            'list_student_enquiry',
            'add',
            session()->get('adminloggedid')
        );
        $data['canDeleteListStudentEnquiry'] = $permissions->hasPermission(
            'list_student_enquiry',
            'delete',
            session()->get('adminloggedid')
        );
    	 foreach($data['source'] as $key => $value):
            //  $cat_id = $row['id'];
            // print_r($value);
   endforeach;
        return view('marketing/list_student_enquiry',$data);
    }
}
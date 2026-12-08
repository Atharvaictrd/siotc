<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\AdmissionModel;
use App\Models\UserCustomMenuModel;

class Admin extends BaseController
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
        return view('admin/login');
    }
    public function support()
    {
        return view('support');
    }


    public function loginsubmit()
    {
        $validation = $this->validate([
            'username' => [
                'label'  => 'User Name',
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Please enter {field} to proceed',
                ],
            ],
            'password' => [
                'label'  => 'Password',
                'rules'  => 'required|min_length[5]|max_length[12]',
                'errors' => [
                    'required' => 'Please enter {field} to proceed',
                    'min_length' => 'Please enter at least 5 characters in {field} to proceed',
                    'max_length' => 'Please enter at most 12 characters in {field} to proceed',
                ],
            ],
        ]);

        if (!$validation) {
            $data['error'] = $this->validator->getErrors();
            return view('login', $data);
        }

        // Get form data
        $username = trim($this->request->getVar('username'));
        $password = $this->request->getVar('password');
        $session1 = $this->request->getVar('session');

        // Create UserModel object
        $admin = new UserModel();

        // Login using username and password
        $row = $admin->where('user_name', $username)
            ->where('password', $password)
            ->first();

        if ($row) {
             $userRole = $this->db->table('user_roles ur')
    ->select('r.role_name')
    ->join('roles r', 'r.role_id = ur.role_id')
    ->where('ur.user_id', $row['user_id'])
    ->get()
    ->getRowArray();

session()->set('role_name', $userRole['role_name'] ?? 'Unknown'); 
            session()->set('adminloggedid', $row['user_id']);
            session()->set('adminloggedname', $row['user_name']);
            session()->set('session_year', $session1);

                activity_log(
        'Authentication',
        'LOGIN',
        'Admin logged in successfully',
        (int) $row['user_id'],
        null,
        ['logged_in' => true]
    );


            return redirect()->to(base_url(route_to('dashboard')));
        } else {

            $data['error']['username'] = 'Invalid Credentials';
            return view('login', $data);
        }
    }


public function dashboard()
{
    $permission = new \App\Libraries\PermissionService($this->db);
    $userId = (int) session()->get('adminloggedid');

    $data['dashboardCards'] = [
        'total_admission' => $permission->hasPermission('student_search', 'view', $userId),
        'total_prospectus' => $permission->hasPermission('prospectus_report', 'view', $userId),
        'total_enquiry' => $permission->hasPermission('list_student_enquiry', 'view', $userId),
        'today_fees_collection' => $permission->hasPermission('daily_collection_report', 'view', $userId),
        'student_search' => $permission->hasPermission('student_search', 'view', $userId),
        'daily_attendance' => $permission->hasPermission('student_attendance_daily', 'view', $userId),
        'database_backup' => $permission->hasPermission('database_backup', 'view', $userId),
        'add_student' => $permission->hasPermission('student_admission', 'add', $userId),
        'create_user' => $permission->hasPermission('create_user', 'add', $userId),
    ];

    return view('index', $data);
}

    public function logout()
    {

     activity_log(
        'Authentication',
        'LOGOUT',
        'Admin logged out successfully',
        session()->get('adminloggedid') !== null
            ? (int) session()->get('adminloggedid')
            : null,
        ['logged_in' => true],
        ['logged_in' => false]
    );
        //unset session for adminid logged in
        unset($_SESSION['adminloggedid']);
        unset($_SESSION['adminloggedname']);
        return redirect()->to(base_url(route_to('admin.login')))->with('success', 'You have Successfully Logout');
    }
    public function regenerateSession()
    {
        $session1 = $this->request->getVar('session_value');
        $id = $_SESSION['adminloggedid'];
        $admin = new UserModel();
        $row = $admin->where('user_id', $id)->first();
        $session = session();
        // Regenerate the session ID to prevent session fixation
        session()->set('adminloggedid', $row['user_id']);
        session()->set('adminloggedname', $row['user_name']);
        session()->set('session_year', $session1);
        $session->regenerate();
        $data = ['success' => true];
        return $this->response->setJSON($data);
    }
    public function section()
    {
        $id = $this->request->getVar('id');
        $query = $this->db->query("SELECT * FROM student_category WHERE section='$id'");
        // echo	  "SELECT * FROM student_category WHERE section='".$id."'";
        echo '<option value="" selected="selected">---Category---</option>';
        $data['source'] = $query->getResultArray();
        // 	print_r($data['source']);
        // 	echo $m;
        foreach ($data['source'] as $key => $value):
            echo '<option value="' . $value['category'] . '" id="' . $value['category'] . '" >' . $value['category'] . '</option> ';
        endforeach;
        // 	echo json_encode($id);
    }
    public function student_enquiry()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAddStudentEnquiry'] = $permissions->hasPermission(
            'student_enquiry',
            'add',
            session()->get('adminloggedid')
        );
        $data['canDeleteStudentEnquiry'] = $permissions->hasPermission(
            'student_enquiry',
            'delete',
            session()->get('adminloggedid')
        );

        return view('marketing/student_enquiry', $data);
    }
    public function list_student_enquiry()
    {
        helper(['form', 'url']);
        $fee_search_key = array();
        $search = '';
        $from_Date = $this->request->getVar('from_Date');
        if (!empty($from_Date)) {
            $fee_search_key[] = "enquiry_date >= '$from_Date'";
        }
        $to_Date = $this->request->getVar('to_Date');
        if (!empty($to_Date)) {
            $fee_search_key[] = "enquiry_date <= '$to_Date'";
        }
        $enquiry_no = $this->request->getVar('enquiry_no');
        if (!empty($enquiry_no)) {
            $fee_search_key[] = "enquiry_no = '$enquiry_no'";
        }
        $session = $this->request->getVar('session');
        if ($session != '') {
            $fee_search_key[] = "session = '$session'";
        }
        if (!empty($fee_search_key)) {
            $search = ' WHERE (' . implode(' AND ', $fee_search_key) . ') ';
        }
        if ($search !== '') {
            $query1 = $this->db->query("SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM marketing_enquiry ORDER BY enquiry_no DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):
        //  $cat_id = $row['id'];
        // print_r($value);
        endforeach;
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

        return view('marketing/list_student_enquiry', $data);
    }
    public function list_student_area()
    {
        $query2 = $this->db->query("SELECT * FROM marketing_enquiry ORDER BY enquiry_no DESC");
        $data['source'] = $query2->getResultArray();
        foreach ($data['source'] as $key => $value):
        //  $cat_id = $row['id'];
        // print_r($value);
        endforeach;
        //return view('marketing/list_student_area',$data);  
    }

    // 	ACEDEMIC

public function prospectus()
{
    $permission = new \App\Libraries\PermissionService($this->db);

    $userId = session()->get('adminloggedid');

    // View Permission
    if (!$permission->hasPermission('prospectus', 'view', $userId)) {
        return redirect()->back()->with(
            'error',
            'You do not have permission to view Prospectus.'
        );
    }

    // Add Permission
    $data['canAdd'] = $permission->hasPermission(
        'prospectus',
        'add',
        $userId
    );

    // Delete Permission
    $data['canDelete'] = $permission->hasPermission(
        'prospectus',
        'delete',
        $userId
    );

    helper(['form', 'url']);

        $fee_search_key = array();
        $search = '';
        $from_Date = $this->request->getVar('f_date');


        if (!empty($from_Date)) {
            $fee_search_key[] = "date >= '$from_Date'";
        }
        $to_Date = $this->request->getVar('t_date');
        if (!empty($to_Date)) {
            $fee_search_key[] = "date <= '$to_Date'";
        }
        $enquiry_no = $this->request->getVar('category');
        if (!empty($enquiry_no)) {
            $fee_search_key[] = "category = '$enquiry_no'";
        }
        $category = $this->request->getVar('category');
        if (!empty($category)) {
            $fee_search_key[] = "category = '$category'";
        }
        $class = $this->request->getVar('class');
        if (!empty($class)) {
            $fee_search_key[] = "class = '$class'";
        }
        $semister = $this->request->getVar('semister');
        if (!empty($semister)) {
            $fee_search_key[] = "semister = '$semister'";
        }
        $session = $this->request->getVar('session');
        if ($session != '') {
            $fee_search_key[] = "session = '$session'";
        }
        if (!empty($fee_search_key)) {
            $search = ' WHERE (' . implode(' AND ', $fee_search_key) . ') ';
        }
        if ($search !== '') {
            $query1 = $this->db->query("SELECT * FROM prospect_sales $search ORDER BY prospect_no DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {

            $query2 = $this->db->query("SELECT * FROM prospect_sales ORDER BY prospect_no DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):
        //  $cat_id = $row['id'];
        // print_r($value);
        endforeach;
        return view('acedemic/prospectus', $data);
    }
    public function prospectus_enquired()
    {
        $permission = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');

        if (!$permission->hasPermission('prospectus_enquired', 'view', $userId)) {
            return redirect()->back()->with(
                'error',
                'You do not have permission to view this page.'
            );
        }

        $data['canAdd'] = $permission->hasPermission(
            'prospectus_enquired',
            'add',
            $userId
        );
        $data['canDelete'] = $permission->hasPermission(
            'prospectus_enquired',
            'delete',
            $userId
        );

        helper(['form', 'url']);
        $fee_search_key = array();
        $search = '';
        $from_Date = $this->request->getVar('f_date');



        if (!empty($fee_search_key)) {
            $search = ' WHERE (' . implode(' AND ', $fee_search_key) . ') ';
        }
        if ($search !== '') {
            $query1 = $this->db->query("SELECT * FROM prospect_sales $search ORDER BY prospect_no DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {

            $query2 = $this->db->query("SELECT * FROM prospect_sales ORDER BY prospect_no DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):
        //  $cat_id = $row['id'];
        // print_r($value);
        endforeach;
        return view('acedemic/prospectus_enquired', $data);
    }
    public function prospectus_enquired1()
    {
        helper(['form', 'url']);
        $fee_search_key = array();
        $search = '';
        $from_Date = $this->request->getVar('f_date');



        if (!empty($fee_search_key)) {
            $search = ' WHERE (' . implode(' AND ', $fee_search_key) . ') ';
        }
        if ($search !== '') {
            $query1 = $this->db->query("SELECT * FROM prospect_sales $search ORDER BY prospect_no DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {

            $query2 = $this->db->query("SELECT * FROM prospect_sales ORDER BY prospect_no DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):
        //  $cat_id = $row['id'];
        // print_r($value);
        endforeach;
        return view('acedemic/prospectus_enquired1', $data);
    }
    public function student_status()
    {
        return view('acedemic/student_status');
    }
    public function section_allocation()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAdd'] = $permissions->hasPermission(
            'section_allocation',
            'add',
            session()->get('adminloggedid')
        );

        helper(['form', 'url']);
        $search_key = array();
        $search = '';

        $class = $this->request->getVar('class');
        // echo $class;
        if ($class != '') {
            // $search_key[]="class = '$class'";
            $search_key[] = "program = '$class'";
        }
        $semister = $this->request->getVar('semister');
        if ($semister != '') {
            $search_key[] = "semister = '$semister'";
        }
        $session = $this->request->getVar('session');
        if ($session != '') {
            $search_key[] = "session_year = '$session'";
        }
        $category = $this->request->getVar('category');
        if ($category != '') {
            $search_key[] = "category = '$category'";
        }

        if (!empty($search_key)) {
            $search = ' WHERE (' . implode(' AND ', $search_key) . ') ';
        }
        if ($search !== '') {
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/section_allocation', $data);
    }
    public function insert_section()
    {
        // $section=$this->request->getVar('section');
        // $section_change = $this->request->getVar('section_change');


        // 	for ($i = 0; $i < count('2'); $i++) {
        // echo $section_change[$i];
        //   $qry2 = mysql_query("UPDATE student_admission_information SET section = '".$_POST['section_name']."' WHERE reg_no = '".$value."'");

        // }

    }
    public function import_excel()
    {
        return view('acedemic/import_excel');
    }
    public function student_search()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canDelete'] = $permissions->hasPermission(
            'student_search',
            'delete',
            session()->get('adminloggedid')
        );

        helper(['form', 'url']);
        $search_key = array();
        $search = '';

        $reg_no = $this->request->getVar('reg_no');
        if (!empty($reg_no)) {
            $search_key[] = "reg_no = '$reg_no'";
        }

        $first_name = $this->request->getVar('first_name');
        if (!empty($first_name)) {
            $search_key[] = "first_name = '$first_name'";
        }

        $middle_name = $this->request->getVar('middle_name');
        if (!empty($middle_name)) {
            $search_key[] = "middle_name = '$middle_name'";
        }

        $last_name = $this->request->getVar('last_name');
        if (!empty($last_name)) {
            $search_key[] = "last_name = '$last_name'";
        }

        $program = $this->request->getVar('program');
        if (!empty($program)) {
            $search_key[] = "class = '$program'";
        }

        $psemister = $this->request->getVar('psemister');
        if (!empty($psemister)) {
            $search_key[] = "semister = '$psemister'";
        }

        $semister = $this->request->getVar('semister');
        if (!empty($semister)) {
            $search_key[] = "semister = '$semister'";
        }

        $phone_no = $this->request->getVar('phone_no');
        if (!empty($phone_no)) {
            $search_key[] = "parent_mobile_number = '$phone_no'";
        }

        $enrollment_no = $this->request->getVar('enrollment_no');
        if (!empty($enrollment_no)) {
            $search_key[] = "enrollment_no = '$enrollment_no'";
        }

        $session = $this->request->getVar('session');
        if (!empty($session)) {
            $search_key[] = "session_year = '$session'";
        }

        $category = $this->request->getVar('category');
        if (!empty($category)) {
            $search_key[] = "category = '$category'";
        }

        $f_date = $this->request->getVar('f_date');
        if (!empty($f_date)) {
            $program_search_key[] = "date_of_admission >= '$f_date'";
        }
        $t_date = $this->request->getVar('t_date');
        if ($t_date != '') {
            $search_key[] = "date_of_admission <= '$t_date'";
        }
        if (!empty($search_key)) {
            $search = ' WHERE (' . implode(' AND ', $search_key) . ') ';
        }
        if ($search !== '') {
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;

        return view('acedemic/student_search', $data);
    }



    public function strength_report()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAdd'] = $permissions->hasPermission(
            'strength_report',
            'add',
            session()->get('adminloggedid')
        );

        return view('acedemic/strength_report', $data);
    }



    public function delete_student_list($student_admission_id)
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');

        if (!$permissions->hasPermission('student_search', 'delete', $userId)) {
            return redirect()->to('student_search')->with(
                'error',
                'You do not have permission to delete this student.'
            );
        }

        $db = \Config\Database::connect();
        $student = $db->table('student_admission_information')
            ->select('student_admission_id, first_name, middle_name, last_name, reg_no, enrollment_no, program, semister, category, active_status, scholarship_status')
            ->where('student_admission_id', $student_admission_id)
            ->get()
            ->getRowArray();
        if (!$student) {
            return redirect()->to('student_search')
                ->with('error', 'Student not found.');
        }

        if ($db->transBegin() !== true) {
            return redirect()->to('student_search')
                ->with('error', 'Unable to start student deletion.');
        }

        try {
            $studentDelete = $db->query("DELETE FROM `student_admission_information` WHERE student_admission_id = '$student_admission_id'");
            $studentRowsDeleted = $db->affectedRows();
            $parentDelete = $db->query("DELETE FROM `student_parent_information` WHERE student_admission_id = '$student_admission_id'");
            $personalDelete = $db->query("DELETE FROM `student_personal_information` WHERE student_admission_id = '$student_admission_id'");
            $contactDelete = $db->query("DELETE FROM `student_contact_detail` WHERE student_admission_id = '$student_admission_id'");

            if (!$studentDelete || $studentRowsDeleted < 1 || !$parentDelete || !$personalDelete || !$contactDelete) {
                throw new \RuntimeException('One or more student records could not be deleted.');
            }

            if ($db->transStatus() === false || $db->transCommit() !== true) {
                throw new \RuntimeException('Student deletion transaction failed.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Delete Student Error: ' . $e->getMessage());

            return redirect()->to('student_search')
                ->with('error', 'Failed to delete student.');
        }

        $studentName = trim(implode(' ', array_filter([
            $student['first_name'],
            $student['middle_name'],
            $student['last_name']
        ])));

        activity_log(
            'Student Admission',
            'DELETE',
            'Student admission and related records deleted',
            (int) $student_admission_id,
            [
                'student_admission_id' => (int) $student['student_admission_id'],
                'student_name' => $studentName,
                'first_name' => $student['first_name'],
                'middle_name' => $student['middle_name'],
                'last_name' => $student['last_name'],
                'reg_no' => $student['reg_no'],
                'enrollment_no' => $student['enrollment_no'],
                'program' => $student['program'],
                'semister' => $student['semister'],
                'category' => $student['category'],
                'active_status' => $student['active_status'],
                'scholarship_status' => $student['scholarship_status']
            ],
            null
        );

        return redirect()->to('student_search')->with('success', 'Deleted successfully !.');
    }
    public function student_admission_form($student_admission_id)
    {
        $data['student_id'] = $student_admission_id;
        return view('acedemic/student_admission_form', $data);
    }
    public function admission_report()
    {
        return view('acedemic/admission_report');
    }



    // 	Fees
    public function fees_report()
    {
        $adminId = session()->get('adminloggedid');

        $db = \Config\Database::connect();

        // Assigned active roles
        $roles = $db->table('user_roles ur')
            ->select('r.role_id, r.role_name')
            ->join('roles r', 'r.role_id = ur.role_id')
            ->where('ur.user_id', $adminId)
            ->where('r.status', 1)
            ->get()
            ->getResultArray();

        $roleIds = array_map('intval', array_column($roles, 'role_id'));

        // Full module permission check
        $hasAllPermissions = false;

        foreach ($roles as $role) {
            $roleName = strtolower(preg_replace(
                '/[\s_-]+/',
                '',
                trim((string) $role['role_name'])
            ));

            if ($roleName === 'superadmin' || $roleName === 'developer') {
                $hasAllPermissions = true;
                break;
            }
        }

        // Fees Report child module keys
        $feesPages = [
            'scholarship_section',
            'fees_collection',
            'bus_fees_collection',
            'collect_other_fees',
            'management_concession',
            'change_student_category',
            'change_student_fees_structure',
            'fees_report_page'
        ];

        $data['allowedFeesPages'] = [];

        if ($hasAllPermissions) {

            foreach ($feesPages as $key) {
                $data['allowedFeesPages'][$key] = true;
            }
        } else {

            // Role-based View permissions
            $rolePermissionIds = [];

            if (!empty($roleIds)) {
                $rolePermissionRows = $db->table('role_permissions')
                    ->select('permission_id')
                    ->whereIn('role_id', $roleIds)
                    ->get()
                    ->getResultArray();

                $rolePermissionIds = array_map(
                    'intval',
                    array_column($rolePermissionRows, 'permission_id')
                );
            }

            // User-specific permission overrides
            $userOverrides = $db->table('user_permissions')
                ->select('permission_id, permission_status')
                ->where('user_id', $adminId)
                ->get()
                ->getResultArray();

            $overrideMap = [];

            foreach ($userOverrides as $override) {
                $overrideMap[(int) $override['permission_id']] =
                    (int) $override['permission_status'];
            }

            // Get child module View permissions
            $permissions = $db->table('modules m')
                ->select('m.module_key, p.permission_id')
                ->join('permissions p', 'p.module_id = m.module_id')
                ->whereIn('m.module_key', $feesPages)
                ->where('p.action_name', 'view')
                ->where('m.status', 1)
                ->get()
                ->getResultArray();

            foreach ($permissions as $permission) {

                $permissionId = (int) $permission['permission_id'];
                $moduleKey = $permission['module_key'];

                // User override takes priority over role permission
                if (array_key_exists($permissionId, $overrideMap)) {
                    $allowed = ($overrideMap[$permissionId] === 1);
                } else {
                    $allowed = in_array($permissionId, $rolePermissionIds, true);
                }

                $data['allowedFeesPages'][$moduleKey] = $allowed;
            }
        }

        return view('acedemic/fees_report', $data);
    }

    public function fees_program()
    {
        return view('acedemic/fees_program');
    }
    public function fees_scholarship()
    {

        $query2 = $this->db->query("SELECT * FROM student_admission_information ORDER BY student_admission_id  DESC");
        $data['source'] = $query2->getResultArray();
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canEditScholarship'] = $permissions->hasPermission(
            'scholarship_section',
            'edit',
            session()->get('adminloggedid')
        );

        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/fees_scholarship', $data);
    }

    public function fees_bus()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAddBusFeesCollection'] = $permissions->hasPermission(
            'bus_fees_collection',
            'add',
            session()->get('adminloggedid')
        );

        return view('acedemic/fees_bus', $data);
    }
    public function fees_collect()
    {
        return view('acedemic/fees_collect');
    }
    public function fees_management()
    {
        return view('acedemic/fees_management');
    }
    public function fees_category()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAddStudentCategory'] = $permissions->hasPermission(
            'change_student_category',
            'add',
            session()->get('adminloggedid')
        );

        return view('acedemic/fees_category', $data);
    }
    public function fees_structure()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAddFeesStructure'] = $permissions->hasPermission(
            'change_student_fees_structure',
            'add',
            session()->get('adminloggedid')
        );

        return view('acedemic/fees_structure', $data);
    }
    public function change_fee_structure($student_admission_id)
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        if (!$permissions->hasPermission(
            'change_student_fees_structure',
            'add',
            session()->get('adminloggedid')
        )) {
            return redirect()->to(base_url(route_to('fees_structure')))
                ->with('error', 'You do not have permission to change student fees structure.');
        }

        $db = \Config\Database::connect();

        // Step 1: Retrieve the fee component data from the form
        $fee_components = $this->request->getPost('comp');
        $amounts = $this->request->getPost('amount');

        // Step 2: Prepare the updated fee data to store
        $updated_fee_data = [];
        $total_amount = 0;

        foreach ($fee_components as $component) {
            if (isset($amounts[$component])) {
                $amount = $amounts[$component];
                // Update total amount
                $total_amount += $amount;
                // Prepare the updated fee data for the component
                $updated_fee_data[] = $component . '_' . $amount;
            }
        }

        // Step 3: Convert the updated fee data into a semicolon-separated string
        $updated_fee_str = implode(';', $updated_fee_data);

        if ($db->transBegin() !== true) {
            return redirect()->back()
                ->with('error', 'Unable to start fee structure update.');
        }

        try {
            $oldFeeStructures = $db->table('student_admission_fee')
                ->select('student_add_fee_id, student_admission_id, fee_component_id, total_amount, date, session')
                ->where('student_admission_id', $student_admission_id)
                ->get()
                ->getResultArray();
            if ($oldFeeStructures === []) {
                throw new \RuntimeException('Existing fee structure was not found.');
            }

            $update = $db->query("UPDATE student_admission_fee SET fee_component_id = ? WHERE student_admission_id = ?", [$updated_fee_str, $student_admission_id]);
            if (!$update || $db->transStatus() === false) {
                throw new \RuntimeException('Fee structure update failed.');
            }

            $savedFeeStructures = $db->table('student_admission_fee')
                ->select('student_add_fee_id, student_admission_id, fee_component_id, total_amount, date, session')
                ->where('student_admission_id', $student_admission_id)
                ->get()
                ->getResultArray();
            if (count($savedFeeStructures) !== count($oldFeeStructures)) {
                throw new \RuntimeException('Saved fee structures could not be verified.');
            }

            $savedFeeStructuresById = [];
            foreach ($savedFeeStructures as $feeStructure) {
                $savedFeeStructuresById[(int) $feeStructure['student_add_fee_id']] = $feeStructure;
            }

            foreach ($oldFeeStructures as $feeStructure) {
                $feeId = (int) $feeStructure['student_add_fee_id'];
                if (
                    !isset($savedFeeStructuresById[$feeId])
                    || $savedFeeStructuresById[$feeId]['fee_component_id'] !== $updated_fee_str
                ) {
                    throw new \RuntimeException('Saved fee structure does not match the requested update.');
                }
            }

            if ($db->transStatus() === false || $db->transCommit() !== true) {
                throw new \RuntimeException('Unable to commit fee structure update.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Update Fee Structure Error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to update fee structure.');
        }

        $oldFeeData = [];
        $newFeeData = [];
        foreach ($oldFeeStructures as $feeStructure) {
            $oldFeeData[] = [
                'student_add_fee_id' => (int) $feeStructure['student_add_fee_id'],
                'student_admission_id' => (int) $feeStructure['student_admission_id'],
                'fee_component_id' => $feeStructure['fee_component_id'],
                'total_amount' => $feeStructure['total_amount'],
                'date' => $feeStructure['date'],
                'session' => $feeStructure['session']
            ];
            $savedFeeStructure = $savedFeeStructuresById[(int) $feeStructure['student_add_fee_id']];
            $newFeeData[] = [
                'student_add_fee_id' => (int) $savedFeeStructure['student_add_fee_id'],
                'student_admission_id' => (int) $savedFeeStructure['student_admission_id'],
                'fee_component_id' => $savedFeeStructure['fee_component_id'],
                'total_amount' => $savedFeeStructure['total_amount'],
                'date' => $savedFeeStructure['date'],
                'session' => $savedFeeStructure['session']
            ];
        }

        activity_log(
            'Student Fees',
            'UPDATE',
            'Student fee structure changed',
            (int) $student_admission_id,
            ['fee_structures' => $oldFeeData],
            ['fee_structures' => $newFeeData]
        );

        return redirect()->to('fees_report/fees_structure')->with('success', 'Fees structure changed successfully');
    }
    public function fees_report2()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);

        $reportModules = [
            'daily_collection_report',
            'bus_collection_report',
            'student_fees_report',
            'balance_student_report',
            'balance_bus_report',
            'balance_only_outstanding',
            'fees_concession_report',
            'bus_fees_report'
        ];

        $data['allowedReports'] = [];

        foreach ($reportModules as $moduleKey) {
            $data['allowedReports'][$moduleKey] = $permissions->hasPermission(
                $moduleKey,
                'view',
                session()->get('adminloggedid')
            );
        }

        return view('acedemic/fees_report2', $data);
    }

    public function leaving()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');
        $data['canAddLeavingCertificate'] = $permissions->hasPermission(
            'leaving',
            'add',
            $userId
        );

        if (
            strtoupper($this->request->getMethod()) === 'POST'
            && !$data['canAddLeavingCertificate']
        ) {
            return $this->response
                ->setStatusCode(403)
                ->setBody('You do not have permission to add Leaving Certificates.');
        }

        return view('acedemic/leaving', $data);
    }

    public function cert_leaving()
    {
        return view('acedemic/cert_leaving');
    }


    public function cer_leaving_print_final()
    {
        return view('acedemic/cer_leaving_print_final');
    }
    public function bonafied()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canAddBonafiedCertificate'] = $permissions->hasPermission(
            'bonafied',
            'add',
            session()->get('adminloggedid')
        );

        if (
            $this->request->getPost('submit') !== null
            && !$data['canAddBonafiedCertificate']
        ) {
            return $this->response
                ->setStatusCode(403)
                ->setBody('You do not have permission to add Bonafied Certificates.');
        }

        return view('acedemic/bonafied', $data);
    }
    public function leaving_list()
    {
        return view('acedemic/leaving_list');
    }
    public function bonafied_list()
    {
        $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
        $data['source'] = $query2->getResultArray();

        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/bonafied_list', $data);
    }

    public function stu_attendence_daily()
    {
        return view('acedemic/stu_attendence_daily');
    }
    public function stu_attendence_report()
    {
        return view('acedemic/stu_attendence_report');
    }

    public function daily_report()
    {
        return view('acedemic/daily_report');
    }
    public function present_report()
    {
        return view('acedemic/present_report');
    }
    public function absent_report()
    {
        return view('acedemic/absent_report');
    }
    public function weekly_report()
    {
        return view('acedemic/weekly_report');
    }
    public function branchwise_report()
    {
        return view('acedemic/branchwise_report');
    }
    public function monthly_report()
    {
        return view('acedemic/monthly_report');
    }
    public function attendence_percentage()
    {
        return view('acedemic/attendence_percentage');
    }
    public function send_sms()
    {
        return view('acedemic/send_sms');
    }

    // 	Student Admission 
    public function student_admission()
    {
        return view('acedemic/student_admission');
    }
    public function new_admission()
    {
        return view('acedemic/new_admission');
    }

    public function student_parent_contact()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');
        $data['canEdit'] = $permissions->hasPermission(
            'student_parent_contact',
            'edit',
            $userId
        );

        if (
            strtoupper($this->request->getMethod()) === 'POST'
            && $this->request->getPost('update') !== null
            && !$data['canEdit']
        ) {
            return $this->response
                ->setStatusCode(403)
                ->setBody('You do not have permission to update student parent contact numbers.');
        }

        return view('acedemic/student_parent_contact', $data);
    }


    // 	ADMINISTRATOR


    public function create_user()
    {
        $permission = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');

        $data['canAddUser'] = $permission->hasPermission('create_user', 'add', $userId);
        $data['canEditUser'] = $permission->hasPermission('create_user', 'edit', $userId);
        $data['canDeleteUser'] = $permission->hasPermission('create_user', 'delete', $userId);
        $data['canManageUserOverrides'] = $permission->isDeveloper($userId)
            || $permission->hasPermission('create_user', 'user_permission_override', $userId);

        $data['roles'] = $this->db->table('roles')
            ->where('status', 1)
            ->orderBy('role_name', 'ASC')
            ->get()
            ->getResultArray();
        if (!$permission->isDeveloper($userId)) {
            $data['roles'] = array_values(array_filter(
                $data['roles'],
                static function ($role) {
                    $normalizedRoleName = strtolower(preg_replace(
                        '/[\s_-]+/',
                        '',
                        trim((string) $role['role_name'])
                    ));

                    return $normalizedRoleName !== 'developer';
                }
            ));
        }

        $data['modules'] = $this->db->table('modules')
            ->where('status', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $feesReportModuleIds = $this->getFeesReportModuleIds();
        $permissionQuery = $this->db->table('permissions p')
            ->select('p.permission_id, p.module_id, p.action_name')
            ->join('modules m', 'm.module_id = p.module_id')
            ->where('m.status', 1)
            ->groupStart()
            ->where('m.route IS NOT NULL', null, false);

        if ($feesReportModuleIds !== []) {
            $permissionQuery->orWhereIn('m.module_id', $feesReportModuleIds);
        }

        $data['permissions'] = $permissionQuery
            ->groupEnd()
            ->orderBy('p.module_id', 'ASC')
            ->orderBy('p.permission_id', 'ASC')
            ->get()
            ->getResultArray();

        $data['assignedPermissions'] = [];

        $selectedRole = $this->request->getGet('role_id');

        if (!empty($selectedRole)) {
            $assigned = $this->db->table('role_permissions rp')
                ->select('rp.permission_id')
                ->join('permissions p', 'p.permission_id = rp.permission_id')
                ->where('rp.role_id', $selectedRole)
                ->get()
                ->getResultArray();

            $data['assignedPermissions'] = array_map(
                'intval',
                array_column($assigned, 'permission_id')
            );
        }

        $data['users'] = $this->db->table('user u')
            ->select('u.*, r.role_name')
            ->join('user_roles ur', 'ur.user_id = u.user_id', 'left')
            ->join('roles r', 'r.role_id = ur.role_id', 'left')
            ->orderBy('u.user_id', 'DESC')
            ->get()
            ->getResultArray();
        $data['isDeveloper'] = $permission->isDeveloper($userId);
        $data['developerUserIds'] = [];
        $userRoles = $this->db->table('user_roles ur')
            ->select('ur.user_id, r.role_name')
            ->join('roles r', 'r.role_id = ur.role_id')
            ->where('r.status', 1)
            ->get()
            ->getResultArray();

        foreach ($userRoles as $userRole) {
            $normalizedRoleName = strtolower(preg_replace(
                '/[\s_-]+/',
                '',
                trim((string) $userRole['role_name'])
            ));

            if ($normalizedRoleName === 'developer') {
                $data['developerUserIds'][] = (int) $userRole['user_id'];
            }
        }
        $data['developerUserIds'] = array_values(array_unique($data['developerUserIds']));

        $data['selectedRole'] = $this->request->getGet('role_id') ?? '';

        return view('administrator/create_user', $data);
    }


    public function save_user()
    {
        $fullName = trim((string) ($this->request->getPost('full_name') ?? ''));
        $email    = trim((string) ($this->request->getPost('email') ?? ''));
        $mobile   = trim((string) ($this->request->getPost('mobile') ?? ''));
        $password = $this->request->getPost('password');
        $roleId   = $this->request->getPost('role_id');
        $address  = trim((string) ($this->request->getPost('address') ?? ''));
        $permissionService = new \App\Libraries\PermissionService($this->db);
        $actorId = session()->get('adminloggedid');
        $isDeveloper = $permissionService->isDeveloper($actorId);
        $canManageUserOverrides = $isDeveloper
            || $permissionService->hasPermission(
                'create_user',
                'user_permission_override',
                $actorId
            );
        $selectedIds = $this->normalizePostedPermissionIds(
            $this->request->getPost('permissions') ?? []
        );
        $editableIds = $this->normalizePostedPermissionIds(
            $this->request->getPost('permission_ids') ?? []
        );

        if (!$canManageUserOverrides) {
            $selectedIds = [];
            $editableIds = [];
        }

        if (
            $fullName === ''
            || $email === ''
            || $mobile === ''
            || empty($password)
            || !is_scalar($roleId)
            || !ctype_digit((string) $roleId)
            || (int) $roleId < 1
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please fill all required fields.');
        }

        if ($selectedIds === null || $editableIds === null) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Invalid permission selection.');
        }

        $validPermissionIds = $this->getAssignablePermissionIds();
        $dashboardPermissionIds = array_values(array_intersect(
            $this->getPermanentDashboardPermissionIds(),
            $validPermissionIds
        ));
        $editableIds = array_values(array_unique(array_merge(
            $editableIds,
            $dashboardPermissionIds
        )));
        $selectedIds = array_values(array_unique(array_merge(
            $selectedIds,
            $dashboardPermissionIds
        )));

        if (
            array_diff($editableIds, $validPermissionIds) !== []
            || array_diff($selectedIds, $editableIds) !== []
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Invalid permission selection.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please enter a valid email.');
        }

        if (!preg_match('/^[0-9]{10}$/', $mobile)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Mobile number must be 10 digits.');
        }
        $role = $this->db->table('roles')
            ->where('role_id', $roleId)
            ->where('status', 1)
            ->get()
            ->getRowArray();

        if (!$role) {
            return redirect()->back()
                ->with('error', 'Invalid role selected.');
        }

        $normalizedRoleName = strtolower(preg_replace(
            '/[\s_-]+/',
            '',
            trim((string) $role['role_name'])
        ));

        if (
            ($normalizedRoleName === 'developer' && !$isDeveloper)
            || ($normalizedRoleName === 'superadmin' && !$this->canAssignSuperAdminRole())
        ) {
            return redirect()->back()
                ->with('error', 'You are not allowed to assign this role.');
        }

        $existingUser = $this->db->table('user')
            ->groupStart()
            ->where('email', $email)
            ->orWhere('user_name', $fullName)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($existingUser) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email already exists.');
        }

        if ($this->db->transBegin() !== true) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Unable to start user creation.');
        }

        try {
            if (!$this->db->table('user')->insert([
                'emp_id'    => 0,
                'user_name' => $fullName,
                'full_name' => $fullName,
                'email'     => $email,
                'mobile'    => $mobile,
                'address'   => $address,
                'password'  => $password
            ])) {
                throw new \RuntimeException('User insert failed.');
            }

            $userId = (int) $this->db->insertID();
            if ($userId < 1) {
                throw new \RuntimeException('User ID was not generated.');
            }

            if (!$this->db->table('user_roles')->insert([
                'user_id' => $userId,
                'role_id' => (int) $roleId
            ])) {
                throw new \RuntimeException('User role assignment failed.');
            }

            $rolePermissionRows = $this->db->table('role_permissions')
                ->select('permission_id')
                ->where('role_id', (int) $roleId)
                ->whereIn('permission_id', $editableIds ?: [0])
                ->get()
                ->getResultArray();
            $rolePermissionIds = array_map(
                'intval',
                array_column($rolePermissionRows, 'permission_id')
            );

            foreach ($editableIds as $permissionId) {
                $isSelected = in_array($permissionId, $selectedIds, true);
                $isGrantedByRole = in_array($permissionId, $rolePermissionIds, true);

                if ($isSelected !== $isGrantedByRole) {
                    if (!$this->db->table('user_permissions')->insert([
                        'user_id' => $userId,
                        'permission_id' => $permissionId,
                        'permission_status' => $isSelected ? 1 : 0
                    ])) {
                        throw new \RuntimeException('User permission override insert failed.');
                    }
                }
            }

            if ($this->db->transStatus() === false || $this->db->transCommit() !== true) {
                throw new \RuntimeException('User creation transaction failed.');
            }

            activity_log(
                'User Management',
                'CREATE',
                'User account created',
                $userId,
                null,
                [
                    'user_id' => $userId,
                    'full_name' => $fullName,
                    'user_name' => $fullName,
                    'email' => $email,
                    'mobile' => $mobile,
                    'address' => $address,
                    'role_id' => (int) $roleId,
                    'role_name' => $role['role_name'],
                    'permission_ids' => $selectedIds
                ]
            );

            return redirect()->to('create_user')
                ->with('success', 'User created successfully.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Create User Error: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'User could not be created.');
        }
    }


    public function update_password()
    {
        $adminId = (int) session()->get('adminloggedid');


        $permissionService = new \App\Libraries\PermissionService($this->db);
        $canUpdatePassword = $permissionService->hasPermission('forgot_password_link', 'add', $adminId)
            || $permissionService->hasPermission('forgot_password_link', 'edit', $adminId);
        if (!$canUpdatePassword) {
            return redirect()->back()->with(
                'select_fail',
                'You do not have permission to change password.'
            );
        }

        // Validation
        $validation = $this->validate([
            'password' => [
                'rules' => 'required|exact_length[6]|numeric',
            ],
            'conf_password' => [
                'rules' => 'required|matches[password]',
            ],
        ]);

        if (!$validation) {
            return view('forget_password', [
                'validation' => $this->validator,
                'canUpdatePassword' => true,
            ]);
        }

        $password = $this->request->getPost('password');

        $oldUser = $this->db->table('user')
            ->select('user_id')
            ->where('user_id', $adminId)
            ->get()
            ->getRowArray();
        $updated = $this->db->table('user')
            ->where('user_id', $adminId)
            ->update([
                'password' =>  $password
            ]);

        if ($updated && $oldUser) {
            activity_log(
                'Authentication',
                'UPDATE',
                'Admin password changed',
                (int) $adminId,
                ['password_changed' => false],
                ['password_changed' => true]
            );
        }

        return redirect()->to('forget_password')
            ->with('success', 'Password Changed successfully!');
    }
    public function permission_panel()
    {
        return view('administrator/permission_panel');
    }
    public function permission_panel1()
    {
        return view('administrator/permission-panel');
    }

    // 	Acedemics - Admision / Report

    public function report_section()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_section', $data);
    }
    public function report_category()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $query1 = $this->db->query("SELECT * FROM student_category $search ORDER BY category_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_category  ORDER BY category_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_category', $data);
    }
    public function report_register()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_register', $data);
    }
    public function report_admission_type()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_admission_type', $data);
    }
    public function report_student()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_student', $data);
    }
    public function report_admission_report()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_admission_report', $data);
    }
    public function report_last_exam()
    {

        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_last_exam', $data);
    }
    public function report_last_school()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_last_school', $data);
    }
    public function report_medium()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_medium', $data);
    }
    public function report_institute()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_institute', $data);
    }
    public function report_percentage()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_percentage', $data);
    }
    public function update_percentage()
    {
        return view('acedemic/update_percentage');
    }
    public function report_sports_achievement()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM student_admission_information $search ORDER BY student_admission_id DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM student_admission_information WHERE active_status='0' ORDER BY student_admission_id  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/report_sports_achievement', $data);
    }
    public function report_custom()
    {
        return view('acedemic/report_custom');
    }
    public function report_area()
    {
        return view('acedemic/report_area');
    }
    public function list_purchase_prospectus()
    {
        helper(['form', 'url']);
        $search_key = array();


        $section = $this->request->getVar('section');
        if ($section != '') {
            $search_key[] = "section = '$section'";
        }

        if (!empty($search_key)) {
            $key = ' WHERE (' . implode(' AND ', $search_key) . ') ';
            $search = $key;
        }

        if ($key == ' AND () ') {
            $key = '';
            $search = '';
        }
        if (($search != '')) {
            $db      = \Config\Database::connect();
            $query1 = $this->db->query("SELECT * FROM prospect_sales $search ORDER BY enquiry_no DESC");
            //  echo "SELECT * FROM marketing_enquiry $search ORDER BY enquiry_no DESC";
            $data['source'] = $query1->getResultArray();
        } else {
            $query2 = $this->db->query("SELECT * FROM prospect_sales  ORDER BY enquiry_no  DESC");
            $data['source'] = $query2->getResultArray();
        }
        foreach ($data['source'] as $key => $value):

        endforeach;
        return view('acedemic/list_purchase_prospectus', $data);
    }
    public function list_not_purchase_prospectus()
    {
        return view('acedemic/list_not_purchase_prospectus');
    }


    public function daily_collection_report()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canDeleteFees'] = $permissions->hasPermission(
            'fees_report',
            'delete',
            session()->get('adminloggedid')
        );

        return view('acedemic/daily_collection_report', $data);
    }
    public function Bus_collection_report()
    {
        $permissions = new \App\Libraries\PermissionService($this->db);
        $data['canDeleteBusFees'] = $permissions->hasPermission(
            'bus_collection_report',
            'delete',
            session()->get('adminloggedid')
        );

        return view('acedemic/bus_collection_report', $data);
    }
    public function student_fees_report()
    {
        return view('acedemic/student_fees_report');
    }
    public function balance_on_student()
    {
        return view('acedemic/balance_on_student');
    }
    public function balance_bus()
    {
        return view('acedemic/balance_bus');
    }
    public function balance_only_outstanding()
    {
        return view('acedemic/balance_only_outstanding');
    }
    public function section_wise()
    {
        return view('acedemic/section_wise');
    }
    public function fees_consession_report()
    {
        return view('acedemic/fees_consession_report');
    }
    public function balance_less_paid()
    {
        return view('acedemic/balance_less_paid');
    }
    public function scholarship_form_not_submitted_ref()
    {
        return view('acedemic/scholarship_form_not_submitted_ref');
    }
    public function scholarship_form_not_submitted()
    {
        return view('acedemic/scholarship_form_not_submitted');
    }
    public function balance_student_reference()
    {
        return view('acedemic/balance_student_reference');
    }
    public function bus_fees_report()
    {
        return view('acedemic/bus_fees_report');
    }

    public function forget_password()
    {
        $permissionService = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');

        return view('forget_password', [
            'canUpdatePassword' => $permissionService->hasPermission('forgot_password_link', 'add', $userId)
                || $permissionService->hasPermission('forgot_password_link', 'edit', $userId),
        ]);
    }

    public function cert_bonafied()
    {
        return view('acedemic/cert_bonafied');
    }

    public function togglestatus()
    {
        //get id
        $id = $this->request->getVar('id');

        // 		//create obj for db
        $Admission = new AdmissionModel();
        $data2 = $Admission->where('student_admission_id', $id)->first();
        // 		$data2['soursce']=$Admissions->fetch_row($id);

        // 		//toggle status
        if ($data2['scholarship_status'] == 1) {
            $data1['scholarship_status'] = 0;
        } else {
            $data1['scholarship_status'] = 1;
        }

        // 		//store in db
        $statusUpdated = $Admission->update_row($id, $data1);
        if ($statusUpdated) {
            activity_log(
                'Student Scholarship',
                'STATUS CHANGE',
                'Student scholarship status changed',
                (int) $id,
                ['scholarship_status' => (int) $data2['scholarship_status']],
                ['scholarship_status' => (int) $data1['scholarship_status']]
            );
        }
        // 		echo json_encode($id);
    }


    //new routes

    public function create_role()
    {
        $roleId = $this->request->getGet('role_id');
        $permission = new \App\Libraries\PermissionService($this->db);
        $userId = session()->get('adminloggedid');

        $data['canAddRole'] = $permission->hasPermission('roles_permissions', 'add', $userId);
        $data['canEditRole'] = $permission->hasPermission('roles_permissions', 'edit', $userId);
        $data['canManageSpecialPermission'] = $permission->isDeveloper($userId);

        $data['roles'] = $this->db->table('roles')
            ->orderBy('role_id', 'DESC')
            ->get()
            ->getResultArray();
        $data['protectedRoleIds'] = [];
        foreach ($data['roles'] as $role) {
            $normalizedRoleName = strtolower(preg_replace(
                '/[\s_-]+/',
                '',
                trim((string) $role['role_name'])
            ));

            if ($normalizedRoleName === 'developer') {
                $data['protectedRoleIds'][] = (int) $role['role_id'];
            }
        }
        $data['selectedRoleIsDeveloper'] = in_array(
            (int) $roleId,
            $data['protectedRoleIds'],
            true
        );
        $data['canEditSelectedRole'] = $data['canEditRole']
            && (!$data['selectedRoleIsDeveloper'] || $data['canManageSpecialPermission']);

        $data['modules'] = $this->db->table('modules')
            ->select('module_id, module_name, module_key, route, parent_id, sort_order')
            ->where('status', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('module_id', 'ASC')
            ->get()
            ->getResultArray();

        $data['permissions'] = $this->db->table('permissions p')
            ->join('modules m', 'm.module_id = p.module_id')
            ->orderBy('p.module_id', 'ASC')
            ->get()
            ->getResultArray();

        $data['assignedPermissions'] = [];

        if (!empty($roleId)) {
            $assigned = $this->db->table('role_permissions')
                ->select('permission_id')
                ->where('role_id', $roleId)
                ->get()
                ->getResultArray();

            $data['assignedPermissions'] = array_map(
                'intval',
                array_column($assigned, 'permission_id')
            );
        }

        // Assigned modules for Role List
        $data['assignedModulesByRole'] = [];

        $assignedModules = $this->db->table('role_permissions rp')
            ->select('rp.role_id, m.module_id, m.module_name')
            ->join('permissions p', 'p.permission_id = rp.permission_id')
            ->join('modules m', 'm.module_id = p.module_id')
            ->where('p.action_name', 'view')
            ->distinct()
            ->get()
            ->getResultArray();

        foreach ($assignedModules as $item) {
            $data['assignedModulesByRole'][$item['role_id']][] = $item['module_name'];
        }

        $data['selectedRole'] = $roleId;

        return view('administrator/create_role', $data);
    }


    public function save_role()
    {
        $roleName = trim($this->request->getPost('role_name') ?? '');

        if ($roleName === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Role name is required.');
        }

        $normalizedRoleName = strtolower(preg_replace(
            '/[\s_-]+/',
            '',
            $roleName
        ));
        if ($normalizedRoleName === 'developer') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'The Developer role is reserved and cannot be created here.');
        }

        $existingRole = $this->db->table('roles')
            ->where('role_name', $roleName)
            ->countAllResults();

        if ($existingRole > 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'This role already exists.');
        }

        try {
            $roleCreated = $this->db->table('roles')->insert([
                'role_name'   => $roleName,
                'description' => '',
                'status'      => 1
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Create Role Error: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Role could not be created.');
        }

        if (!$roleCreated) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Role could not be created.');
        }

        $roleId = (int) $this->db->insertID();
        activity_log(
            'Roles',
            'CREATE',
            'Role created',
            $roleId > 0 ? $roleId : null,
            null,
            ['role_name' => $roleName, 'status' => 1]
        );

        return redirect()->to(base_url('create_role'))
            ->with('success', 'Role created successfully!');
    }


    public function save_role_permissions()
    {
        $submittedRoleId = $this->request->getPost('role_id');
        $submittedPermissionIds = $this->request->getPost('permissions');
        $loggedPermissionIds = [];

        if (is_array($submittedPermissionIds)) {
            foreach (array_slice($submittedPermissionIds, 0, 100) as $permissionId) {
                $loggedPermissionIds[] = is_scalar($permissionId) && ctype_digit((string) $permissionId)
                    ? (string) (int) $permissionId
                    : 'invalid';
            }
        }

        $loggedRoleId = is_scalar($submittedRoleId) && ctype_digit((string) $submittedRoleId)
            ? (string) (int) $submittedRoleId
            : 'invalid';

        log_message(
            'error',
            '[RBAC diagnostic] permission POST received: role_id=' . $loggedRoleId
                . ', permission_count=' . (is_array($submittedPermissionIds) ? count($submittedPermissionIds) : 0)
                . ', permission_ids=' . implode(',', $loggedPermissionIds)
        );

        if (!is_scalar($submittedRoleId) || !ctype_digit((string) $submittedRoleId) || (int) $submittedRoleId < 1) {
            return redirect()->back()
                ->with('error', 'Please select a valid role.');
        }

        $roleId = (int) $submittedRoleId;
        $submittedPermissionIds = $submittedPermissionIds ?? [];

        if (!is_array($submittedPermissionIds)) {
            return redirect()->back()
                ->with('error', 'Invalid permission selection.');
        }

        $permissionIds = [];
        foreach ($submittedPermissionIds as $permissionId) {
            if (!is_scalar($permissionId) || !ctype_digit((string) $permissionId) || (int) $permissionId < 1) {
                return redirect()->back()
                    ->with('error', 'Invalid permission selected.');
            }

            $permissionIds[] = (int) $permissionId;
        }
        $permissionIds = array_values(array_unique($permissionIds));

        // Check role exists and is active
        $role = $this->db->table('roles')
            ->where('role_id', $roleId)
            ->where('status', 1)
            ->get()
            ->getRowArray();

        if (!$role) {
            log_message('error', '[RBAC diagnostic] role validation failed: role_id=' . $roleId);
            return redirect()->back()
                ->with('error', 'Please select a valid role.');
        }

        $actorId = session()->get('adminloggedid');
        $permissionService = new \App\Libraries\PermissionService($this->db);
        $canManageSpecialPermission = $permissionService->isDeveloper($actorId);

        if (!$canManageSpecialPermission && $this->isDeveloperRole($roleId)) {
            return redirect()->to(base_url('create_role'))
                ->with('error', 'Only a Developer can change the Developer role permissions.');
        }

        $permissionIds = array_values(array_unique(array_merge(
            $permissionIds,
            $this->getPermanentDashboardPermissionIds()
        )));

        // Validate submitted permission IDs
        if (!empty($permissionIds)) {
            $validPermissions = $this->db->table('permissions')
                ->select('permission_id')
                ->whereIn('permission_id', $permissionIds)
                ->get()
                ->getResultArray();

            $validIds = array_map(
                'intval',
                array_column($validPermissions, 'permission_id')
            );

            if (count($validIds) !== count($permissionIds)) {
                log_message(
                    'error',
                    '[RBAC diagnostic] permission validation failed: role_id=' . $roleId
                        . ', submitted_count=' . count($permissionIds)
                        . ', valid_count=' . count($validIds)
                );
                return redirect()->back()
                    ->with('error', 'Invalid permission selected.');
            }
        }

        $oldPermissionRows = $this->db->table('role_permissions')
            ->select('permission_id')
            ->where('role_id', $roleId)
            ->get()
            ->getResultArray();
        $oldPermissionIds = array_map(
            'intval',
            array_column($oldPermissionRows, 'permission_id')
        );

        $specialPermission = $this->db->table('permissions p')
            ->select('p.permission_id')
            ->join('modules m', 'm.module_id = p.module_id')
            ->where('m.module_key', 'create_user')
            ->where('p.action_name', 'user_permission_override')
            ->get()
            ->getRowArray();

        $specialPermissionId = $specialPermission
            ? (int) $specialPermission['permission_id']
            : null;

        if ($specialPermissionId !== null && !$canManageSpecialPermission) {
            $permissionIds = array_values(array_diff(
                $permissionIds,
                [$specialPermissionId]
            ));

            if (in_array($specialPermissionId, $oldPermissionIds, true)) {
                $permissionIds[] = $specialPermissionId;
            }

            $permissionIds = array_values(array_unique($permissionIds));
        }

        $transactionStarted = false;
        $saveStage = 'begin';
        try {
            if ($this->db->transBegin() !== true) {
                throw new \RuntimeException('Unable to start the permission transaction.');
            }
            $transactionStarted = true;

            $saveStage = 'delete';
            $deleteSucceeded = $this->db->table('role_permissions')
                ->where('role_id', $roleId)
                ->delete();

            if ($deleteSucceeded !== true) {
                $dbError = $this->db->error();
                $dbMessage = substr(
                    preg_replace('/[\r\n\t]+/', ' ', (string) ($dbError['message'] ?? '')),
                    0,
                    240
                );
                log_message(
                    'error',
                    '[RBAC diagnostic] permission delete failed: role_id=' . $roleId
                        . ', database_error=' . ($dbError['code'] ?? 'unknown')
                        . ', database_message=' . ($dbMessage !== '' ? $dbMessage : 'none')
                );
                throw new \RuntimeException(
                    'Permission delete failed (database error ' . ($dbError['code'] ?? 'unknown') . ').'
                );
            }

            $saveStage = 'insert';
            foreach ($permissionIds as $permissionId) {
                $insertSucceeded = $this->db->table('role_permissions')->insert([
                    'role_id'       => $roleId,
                    'permission_id' => $permissionId
                ]);

                if ($insertSucceeded !== true) {
                    $dbError = $this->db->error();
                    $dbMessage = substr(
                        preg_replace('/[\r\n\t]+/', ' ', (string) ($dbError['message'] ?? '')),
                        0,
                        240
                    );
                    log_message(
                        'error',
                        '[RBAC diagnostic] permission insert failed: role_id=' . $roleId
                            . ', permission_id=' . $permissionId
                            . ', database_error=' . ($dbError['code'] ?? 'unknown')
                            . ', database_message=' . ($dbMessage !== '' ? $dbMessage : 'none')
                    );
                    throw new \RuntimeException(
                        'Permission insert failed for permission_id=' . $permissionId
                            . ' (database error ' . ($dbError['code'] ?? 'unknown') . ').'
                    );
                }
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Permission save failed.');
            }

            $saveStage = 'commit';
            if ($this->db->transCommit() !== true) {
                throw new \RuntimeException('Unable to commit the permission transaction.');
            }
            $transactionStarted = false;

            $saveStage = 'verify';
            $storedPermissionIds = $this->db->table('role_permissions')
                ->select('permission_id')
                ->where('role_id', $roleId)
                ->get()
                ->getResultArray();
            $storedPermissionIds = array_map('intval', array_column($storedPermissionIds, 'permission_id'));
            $expectedPermissionIds = $permissionIds;
            sort($storedPermissionIds);
            sort($expectedPermissionIds);

            if ($storedPermissionIds !== $expectedPermissionIds) {
                throw new \RuntimeException('Saved permissions did not match the submitted permissions.');
            }

            activity_log(
                'Role Permissions',
                'UPDATE',
                'Role permissions updated',
                $roleId,
                ['permission_ids' => $oldPermissionIds],
                ['permission_ids' => $storedPermissionIds]
            );

            log_message(
                'error',
                '[RBAC diagnostic] permission save verified: role_id=' . $roleId
                    . ', stored_count=' . count($storedPermissionIds)
            );

            return redirect()->to(base_url('create_role?role_id=' . $roleId))
                ->with('success', 'Role permissions saved successfully.');
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                $this->db->transRollback();
            }

            $dbError = $this->db->error();
            $dbMessage = substr(
                preg_replace('/[\r\n\t]+/', ' ', (string) ($dbError['message'] ?? '')),
                0,
                240
            );
            log_message(
                'error',
                '[RBAC diagnostic] permission save failed: role_id=' . $roleId
                    . ', stage=' . $saveStage
                    . ', exception=' . get_class($e)
                    . ', database_error=' . ($dbError['code'] ?? 'none')
                    . ', database_message=' . ($dbMessage !== '' ? $dbMessage : 'none')
            );

            return redirect()->back()
                ->with('error', 'Unable to save role permissions.');
        }
    }
    // public function create_menu()
    // {
    //     $data['modules'] = $this->db->table('modules')
    //         ->where('status', 1)
    //         ->orderBy('sort_order', 'ASC')
    //         ->get()
    //         ->getResultArray();

    //     return view('administrator/create_menu', $data);
    // }


    // public function save_menu()
    // {
    //     $menuName = trim($this->request->getPost('module_name') ?? '');
    //     $parentId = $this->request->getPost('parent_id');
    //     $route = trim($this->request->getPost('route') ?? '');
    //     $icon = trim($this->request->getPost('icon') ?? '');
    //     $sortOrder = (int) ($this->request->getPost('sort_order') ?? 0);
    //     $isMenu = (int) ($this->request->getPost('is_menu') ?? 1);
    //     $status = (int) ($this->request->getPost('status') ?? 1);

    //     // Basic validation
    //     if ($menuName === '') {
    //         return redirect()->back()
    //             ->withInput()
    //             ->with('error', 'Menu name is required.');
    //     }

    //     // Generate module key from route or menu name
    //     $moduleKey = strtolower($route !== '' ? $route : $menuName);
    //     $moduleKey = preg_replace('/[^a-z0-9]+/', '_', $moduleKey);
    //     $moduleKey = trim($moduleKey, '_');

    //     if ($moduleKey === '') {
    //         return redirect()->back()
    //             ->withInput()
    //             ->with('error', 'Invalid menu name or route.');
    //     }

    //     // Check duplicate module key
    //     $exists = $this->db->table('modules')
    //         ->where('module_key', $moduleKey)
    //         ->countAllResults();

    //     if ($exists > 0) {
    //         return redirect()->back()
    //             ->withInput()
    //             ->with('error', 'This menu already exists.');
    //     }

    //     // Validate parent menu
    //     $parentId = ($parentId === '' || $parentId === '0')
    //         ? null
    //         : (int) $parentId;

    //     if ($parentId !== null) {
    //         $parentExists = $this->db->table('modules')
    //             ->where('module_id', $parentId)
    //             ->where('status', 1)
    //             ->countAllResults();

    //         if (!$parentExists) {
    //             return redirect()->back()
    //                 ->withInput()
    //                 ->with('error', 'Invalid parent menu selected.');
    //         }
    //     }

    //     $menuData = [
    //         'parent_id'  => $parentId,
    //         'module_name' => $menuName,
    //         'module_key' => $moduleKey,
    //         'route'      => $route,
    //         'icon'       => $icon,
    //         'sort_order' => $sortOrder,
    //         'is_menu'    => $isMenu,
    //         'status'     => $status,
    //         'created_at' => date('Y-m-d H:i:s')
    //     ];

    //     $this->db->transBegin();

    //     try {

    //         // Insert menu
    //         $this->db->table('modules')->insert($menuData);

    //         $moduleId = $this->db->insertID();

    //         // Automatically create four permissions
    //         $permissions = [
    //             ['module_id' => $moduleId, 'action_name' => 'view'],
    //             ['module_id' => $moduleId, 'action_name' => 'add'],
    //             ['module_id' => $moduleId, 'action_name' => 'edit'],
    //             ['module_id' => $moduleId, 'action_name' => 'delete'],
    //         ];

    //         $this->db->table('permissions')->insertBatch($permissions);

    //         if ($this->db->transStatus() === false) {
    //             throw new \RuntimeException('Database operation failed.');
    //         }

    //         $this->db->transCommit();

    //         return redirect()->to(base_url('create_menu'))
    //             ->with('success', 'Menu created successfully with all permissions.');

    //     } catch (\Throwable $e) {

    //         $this->db->transRollback();

    //         log_message('error', 'Create Menu Error: ' . $e->getMessage());

    //         return redirect()->back()
    //             ->withInput()
    //             ->with('error', 'Unable to create menu. Please try again.');
    //     }
    // }

    public function get_role_permissions()
    {
        $roleId = $this->request->getGet('role_id');

        $permissions = [];

        if (!empty($roleId)) {
            $rows = $this->db->table('role_permissions')
                ->select('permission_id')
                ->where('role_id', $roleId)
                ->get()
                ->getResultArray();

            $permissions = array_map(
                'intval',
                array_column($rows, 'permission_id')
            );
        }

        return $this->response->setJSON($permissions);
    }

    public function edit_user($id)
    {
        // User details
        $data['user'] = $this->db->table('user')
            ->where('user_id', $id)
            ->get()
            ->getRow();

        if (!$data['user']) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'User not found.');
        }

        $permissionService = new \App\Libraries\PermissionService($this->db);
        $actorId = (int) session()->get('adminloggedid');
        $targetUserId = (int) $id;
        $isDeveloper = $permissionService->isDeveloper($actorId);

        if (!$isDeveloper && $permissionService->isDeveloper($targetUserId)) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'Developer accounts are protected from changes by other roles.');
        }

        $data['canEditUserDetails'] = $isDeveloper
            || $permissionService->hasPermission('create_user', 'edit', $actorId);
        $data['canEditUserRole'] = $isDeveloper
            || (
                $actorId !== $targetUserId
                && $permissionService->hasPermission('create_user', 'edit', $actorId)
            );
        $data['canEditUserOverrides'] = $isDeveloper
            || $permissionService->hasPermission(
                'create_user',
                'user_permission_override',
                $actorId
            );

        $data['canAssignSuperAdmin'] = $this->canAssignSuperAdminRole();

        $roleQuery = $this->db->table('roles')
            ->where('status', 1)
            ->orderBy('role_name', 'ASC');
        $data['roles'] = $roleQuery->get()->getResultArray();

        if (!$data['canAssignSuperAdmin']) {
            $data['roles'] = array_values(array_filter(
                $data['roles'],
                static function ($role) {
                    return strcasecmp(trim((string) $role['role_name']), 'Super Admin') !== 0;
                }
            ));
        }
        if (!$isDeveloper) {
            $data['roles'] = array_values(array_filter(
                $data['roles'],
                static function ($role) {
                    $normalizedRoleName = strtolower(preg_replace(
                        '/[\s_-]+/',
                        '',
                        trim((string) $role['role_name'])
                    ));

                    return $normalizedRoleName !== 'developer';
                }
            ));
        }

        // Current role
        $userRole = $this->db->table('user_roles')
            ->select('role_id')
            ->where('user_id', $id)
            ->get()
            ->getRowArray();

        $data['selectedRole'] = $userRole['role_id'] ?? '';

        $data['moduleHierarchy'] = $this->db->table('modules')
            ->select('module_id, module_name, module_key, parent_id')
            ->where('status', 1)
            ->get()
            ->getResultArray();

        $feesReportModuleIds = $this->getFeesReportModuleIds();

        // Active modules with parent names
        $moduleQuery = $this->db->table('modules m')
            ->select('m.module_id, m.module_name, m.module_key, m.route, m.parent_id, p.module_name AS parent_name')
            ->join('modules p', 'p.module_id = m.parent_id', 'left')
            ->groupStart()
            ->where('m.route IS NOT NULL', null, false);

        if ($feesReportModuleIds !== []) {
            $moduleQuery->orWhereIn('m.module_id', $feesReportModuleIds);
        }

        $data['modules'] = $moduleQuery
            ->groupEnd()
            ->where('m.status', 1)
            ->orderBy('m.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $permissionQuery = $this->db->table('permissions p')
            ->select('p.permission_id, p.module_id, p.action_name')
            ->join('modules m', 'm.module_id = p.module_id')
            ->groupStart()
            ->where('m.route IS NOT NULL', null, false);

        if ($feesReportModuleIds !== []) {
            $permissionQuery->orWhereIn('m.module_id', $feesReportModuleIds);
        }

        $data['permissions'] = $permissionQuery
            ->groupEnd()
            ->where('m.status', 1)
            ->orderBy('p.module_id', 'ASC')
            ->orderBy('p.permission_id', 'ASC')
            ->get()
            ->getResultArray();

        // Role permissions
        $rolePermissions = [];

        if (!empty($data['selectedRole'])) {
            $rows = $this->db->table('role_permissions')
                ->select('permission_id')
                ->where('role_id', $data['selectedRole'])
                ->get()
                ->getResultArray();

            $rolePermissions = array_map(
                'intval',
                array_column($rows, 'permission_id')
            );
        }

        // User-specific permission overrides
        $userOverrides = $this->db->table('user_permissions')
            ->select('permission_id, permission_status')
            ->where('user_id', $id)
            ->get()
            ->getResultArray();

        $overrideMap = [];

        foreach ($userOverrides as $override) {
            $overrideMap[(int)$override['permission_id']] =
                (int)$override['permission_status'];
        }

        // Effective permissions: user override takes priority over role
        $data['assignedPermissions'] = [];

        foreach ($data['permissions'] as $permission) {
            $permissionId = (int)$permission['permission_id'];

            if (isset($overrideMap[$permissionId])) {
                if ($overrideMap[$permissionId] === 1) {
                    $data['assignedPermissions'][] = $permissionId;
                }
            } elseif (in_array($permissionId, $rolePermissions, true)) {
                $data['assignedPermissions'][] = $permissionId;
            }
        }

        return view('administrator/edit_user', $data);
    }
    public function update_user($id)
    {
        $user = $this->db->table('user')
            ->where('user_id', $id)
            ->get()
            ->getRowArray();

        if (!$user) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'User not found.');
        }

        $oldUserRole = $this->db->table('user_roles')
            ->select('r.role_id, r.role_name')
            ->join('roles r', 'r.role_id = user_roles.role_id')
            ->where('user_roles.user_id', $id)
            ->get()
            ->getRowArray();
        $oldUserPermissions = $this->db->table('user_permissions')
            ->select('permission_id, permission_status')
            ->where('user_id', $id)
            ->get()
            ->getResultArray();
        $permissionService = new \App\Libraries\PermissionService($this->db);
        $actorId = (int) session()->get('adminloggedid');
        $isDeveloper = $permissionService->isDeveloper($actorId);

        if (!$isDeveloper && $permissionService->isDeveloper((int) $id)) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'Developer accounts are protected from changes by other roles.');
        }

        $isSelf = $actorId === (int) $id;
        $canEditUserDetails = $isDeveloper
            || $permissionService->hasPermission('create_user', 'edit', $actorId);
        $canEditUserRole = $isDeveloper
            || (
                !$isSelf
                && $permissionService->hasPermission('create_user', 'edit', $actorId)
            );
        $canEditUserOverrides = $isDeveloper
            || $permissionService->hasPermission(
                'create_user',
                'user_permission_override',
                $actorId
            );

        // Form data
        $fullName = trim($this->request->getPost('full_name'));
        $email    = trim($this->request->getPost('email'));
        $mobile   = trim($this->request->getPost('mobile'));
        $address  = trim($this->request->getPost('address'));
        $password = $this->request->getPost('password');
        $roleId   = $this->request->getPost('role_id');

        if (!$canEditUserDetails) {
            $fullName = trim((string) ($user['full_name'] ?? $user['user_name'] ?? ''));
            $email = trim((string) ($user['email'] ?? ''));
            $mobile = trim((string) ($user['mobile'] ?? ''));
            $address = trim((string) ($user['address'] ?? ''));
            $password = null;
        }

        if (!$canEditUserRole) {
            $roleId = $oldUserRole['role_id'] ?? '';
        }

        $selectedIds = $canEditUserOverrides
            ? $this->normalizePostedPermissionIds($this->request->getPost('permissions') ?? [])
            : [];
        $editableIds = $canEditUserOverrides
            ? $this->normalizePostedPermissionIds($this->request->getPost('permission_ids') ?? [])
            : [];

        // Basic validation
        if ($canEditUserDetails && ($fullName === '' || $email === '')) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Name and Email are required.');
        }

        if ($canEditUserOverrides && ($selectedIds === null || $editableIds === null)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Invalid permission selection.');
        }

        if ($canEditUserOverrides) {
            $validPermissionIds = $this->getAssignablePermissionIds();
            $dashboardPermissionIds = array_values(array_intersect(
                $this->getPermanentDashboardPermissionIds(),
                $validPermissionIds
            ));
            $editableIds = array_values(array_unique(array_merge(
                $editableIds,
                $dashboardPermissionIds
            )));
            $selectedIds = array_values(array_unique(array_merge(
                $selectedIds,
                $dashboardPermissionIds
            )));

            if (
                array_diff($editableIds, $validPermissionIds) !== []
                || array_diff($selectedIds, $editableIds) !== []
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid permission selection.');
            }
        }

        // Duplicate email check
        $duplicateEmail = $canEditUserDetails
            ? $this->db->table('user')
                ->where('email', $email)
                ->where('user_id !=', $id)
                ->countAllResults()
            : 0;

        if ($duplicateEmail > 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email already exists.');
        }

        $canAssignSuperAdmin = $this->canAssignSuperAdminRole();
        $newRole = $canEditUserRole ? null : $oldUserRole;
        if ($canEditUserRole && $roleId !== null && $roleId !== '') {
            if (!is_scalar($roleId) || !ctype_digit((string) $roleId) || (int) $roleId < 1) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid role selected.');
            }

            $role = $this->db->table('roles')
                ->where('role_id', $roleId)
                ->where('status', 1)
                ->get()
                ->getRowArray();
            $normalizedRoleName = strtolower(preg_replace(
                '/[\s_-]+/',
                '',
                trim((string) ($role['role_name'] ?? ''))
            ));

            if (
                !$role
                || ($normalizedRoleName === 'developer' && !$isDeveloper)
                || ($normalizedRoleName === 'superadmin' && !$canAssignSuperAdmin)
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid role selected.');
            }

            $newRole = $role;
        }

        // Prepare user data
        $lastModifyDate = $user['last_modify_date'] ?? null;
        $updateData = [];

        if ($canEditUserDetails) {
            $lastModifyDate = date('Y-m-d H:i:s');
            $updateData = [
                'user_name'       => $fullName,
                'full_name'       => $fullName,
                'email'           => $email,
                'mobile'          => $mobile,
                'address'         => $address,
                'last_modify_date' => $lastModifyDate
            ];
        }

        // Update password only when entered
        if ($canEditUserDetails && !empty($password)) {
            $updateData['password'] = $password;
        }

        if ($this->db->transBegin() !== true) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Unable to start user update.');
        }

        try {

            // 1. Update user details
            if ($canEditUserDetails) {
                $userUpdated = $this->db->table('user')
                    ->where('user_id', $id)
                    ->update($updateData);
                if ($userUpdated !== true) {
                    throw new \RuntimeException('User details could not be updated.');
                }
            }

            // 2. Update user role
            if ($canEditUserRole) {
                $rolesDeleted = $this->db->table('user_roles')
                    ->where('user_id', $id)
                    ->delete();
                if ($rolesDeleted !== true) {
                    throw new \RuntimeException('Existing user role could not be removed.');
                }

                if ($roleId !== null && $roleId !== '') {
                    $roleInserted = $this->db->table('user_roles')->insert([
                        'user_id' => $id,
                        'role_id' => (int) $roleId
                    ]);
                    if ($roleInserted !== true) {
                        throw new \RuntimeException('User role could not be assigned.');
                    }
                }
            }

            if ($canEditUserOverrides && $editableIds !== []) {
                $permissionsDeleted = $this->db->table('user_permissions')
                    ->where('user_id', $id)
                    ->whereIn('permission_id', $editableIds)
                    ->delete();
                if ($permissionsDeleted !== true) {
                    throw new \RuntimeException('Existing user permissions could not be removed.');
                }
            }

            if ($canEditUserOverrides) {
                $rolePermissionIds = [];
                if ($roleId !== null && $roleId !== '') {
                    $rolePermissionRows = $this->db->table('role_permissions')
                        ->select('permission_id')
                        ->where('role_id', (int) $roleId)
                        ->whereIn('permission_id', $editableIds ?: [0])
                        ->get()
                        ->getResultArray();
                    $rolePermissionIds = array_map(
                        'intval',
                        array_column($rolePermissionRows, 'permission_id')
                    );
                }

                foreach ($editableIds as $permissionId) {
                    $isSelected = in_array($permissionId, $selectedIds, true);
                    $isGrantedByRole = in_array($permissionId, $rolePermissionIds, true);

                    if ($isSelected !== $isGrantedByRole) {
                        if (!$this->db->table('user_permissions')->insert([
                            'user_id' => $id,
                            'permission_id' => $permissionId,
                            'permission_status' => $isSelected ? 1 : 0
                        ])) {
                            throw new \RuntimeException('User permission override update failed.');
                        }
                    }
                }
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Database update failed.');
            }

            if ($this->db->transCommit() !== true) {
                throw new \RuntimeException('Unable to commit user update.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Update User Error: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Unable to update user.');
        }

        activity_log(
            'User Management',
            'UPDATE',
            'User account, role, and permissions updated',
            (int) $id,
            [
                'user_id' => (int) $user['user_id'],
                'full_name' => $user['full_name'] ?? null,
                'user_name' => $user['user_name'] ?? null,
                'email' => $user['email'] ?? null,
                'role_id' => isset($oldUserRole['role_id']) ? (int) $oldUserRole['role_id'] : null,
                'role_name' => $oldUserRole['role_name'] ?? null,
                'mobile' => $user['mobile'] ?? null,
'address' => $user['address'] ?? null,
                'permission_overrides' => $oldUserPermissions
            ],
            [
                'user_id' => (int) $id,
                'full_name' => $fullName,
                'user_name' => $fullName,
                'email' => $email,
                'role_id' => ($roleId !== null && $roleId !== '') ? (int) $roleId : null,
                'role_name' => $newRole['role_name'] ?? null,
                'permission_ids' => $selectedIds,
                'mobile' => $mobile,
'address' => $address,
                'last_modify_date' => $lastModifyDate
            ]
        );

        return redirect()->to(base_url('create_user'))
            ->with('success', 'User updated successfully.');
    }

    public function delete_user($id)
    {
        // Get user
        $user = $this->db->table('user')
            ->select('user_id, full_name, user_name, email')
            ->where('user_id', $id)
            ->get()
            ->getRowArray();

        if (!$user) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'User not found.');
        }

        $permissionService = new \App\Libraries\PermissionService($this->db);
        if (
            !$permissionService->isDeveloper(session()->get('adminloggedid'))
            && $permissionService->isDeveloper((int) $id)
        ) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'Developer accounts are protected from changes by other roles.');
        }

        // Prevent deleting Super Admin
        $role = $this->db->table('user_roles ur')
            ->select('r.role_name')
            ->join('roles r', 'r.role_id = ur.role_id')
            ->where('ur.user_id', $id)
            ->get()
            ->getResultArray();

        foreach ($role as $item) {
            if (strcasecmp((string) $item['role_name'], 'Super Admin') === 0) {
                return redirect()->to(base_url('create_user'))
                    ->with('error', 'Super Admin cannot be deleted.');
            }
        }

        if ($this->db->transBegin() !== true) {
            return redirect()->to(base_url('create_user'))
                ->with('error', 'Unable to start user deletion.');
        }

        try {

            // Delete custom permissions
            $permissionsDeleted = $this->db->table('user_permissions')
                ->where('user_id', $id)
                ->delete();
            if ($permissionsDeleted !== true) {
                throw new \RuntimeException('User permissions could not be deleted.');
            }

            // Delete assigned roles
            $rolesDeleted = $this->db->table('user_roles')
                ->where('user_id', $id)
                ->delete();
            if ($rolesDeleted !== true) {
                throw new \RuntimeException('User roles could not be deleted.');
            }

            // Delete user
            $userDeleted = $this->db->table('user')
                ->where('user_id', $id)
                ->delete();
            if ($userDeleted !== true || $this->db->affectedRows() < 1) {
                throw new \RuntimeException('User could not be deleted.');
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('User deletion failed.');
            }

            if ($this->db->transCommit() !== true) {
                throw new \RuntimeException('Unable to commit user deletion.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Delete User Error: ' . $e->getMessage());

            return redirect()->to(base_url('create_user'))
                ->with('error', 'Unable to delete user.');
        }

        activity_log(
            'User Management',
            'DELETE',
            'User account deleted',
            (int) $id,
            [
                'user_id' => (int) $user['user_id'],
                'full_name' => $user['full_name'] ?? null,
                'user_name' => $user['user_name'] ?? null,
                'email' => $user['email'] ?? null,
                'role_name' => $role[0]['role_name'] ?? null,
                'role_names' => array_column($role, 'role_name')
            ],
            null
        );

        return redirect()->to(base_url('create_user'))
            ->with('success', 'User deleted successfully.');
    }

    private function getPermanentDashboardPermissionIds(): array
    {
        $permissions = $this->db->table('permissions p')
            ->select('p.permission_id, p.action_name')
            ->join('modules m', 'm.module_id = p.module_id')
            ->where('m.status', 1)
            ->groupStart()
                ->where('m.module_key', 'dashboard')
                ->orWhereIn('m.route', ['dashboard', '/dashboard'])
            ->groupEnd()
            ->get()
            ->getResultArray();

        $dashboardActions = ['view', 'add', 'edit', 'delete'];
        $permissionIds = [];
        foreach ($permissions as $permission) {
            if (in_array(strtolower(trim((string) $permission['action_name'])), $dashboardActions, true)) {
                $permissionIds[] = (int) $permission['permission_id'];
            }
        }

        return array_values(array_unique($permissionIds));
    }

    private function canAssignSuperAdminRole(): bool
    {
        $userId = session()->get('adminloggedid');
        if ($userId === null || $userId === '') {
            return false;
        }

        $user = $this->db->table('user')
            ->select('usertype')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        $userType = strtolower(preg_replace(
            '/[\s_-]+/',
            '',
            (string) ($user['usertype'] ?? '')
        ));

        return (string) $userId === '1'
            || $userType === 'superadmin'
            || strtolower((string) session()->get('adminloggedname')) === 'superadmin'
            || strcasecmp((string) session()->get('role_name'), 'Super Admin') === 0
            || (new \App\Libraries\PermissionService($this->db))->isSuperAdmin($userId);
    }

    private function getFeesReportModuleId(): ?int
    {
        $module = $this->db->table('modules')
            ->select('module_id')
            ->where('module_key', 'fees_report')
            ->where('status', 1)
            ->get()
            ->getRowArray();

        return $module === null ? null : (int) $module['module_id'];
    }

    private function isDeveloperRole(int $roleId): bool
    {
        $role = $this->db->table('roles')
            ->select('role_name')
            ->where('role_id', $roleId)
            ->get()
            ->getRowArray();

        if (!$role) {
            return false;
        }

        $normalizedRoleName = strtolower(preg_replace(
            '/[\s_-]+/',
            '',
            trim((string) $role['role_name'])
        ));

        return $normalizedRoleName === 'developer';
    }

    private function getFeesReportModuleIds(): array
    {
        $modules = $this->db->table('modules')
            ->select('module_id, module_key, parent_id')
            ->where('status', 1)
            ->get()
            ->getResultArray();

        $childrenByParent = [];
        $feesReportModuleId = null;

        foreach ($modules as $module) {
            $moduleId = (int) $module['module_id'];

            if (($module['module_key'] ?? '') === 'fees_report') {
                $feesReportModuleId = $moduleId;
            }

            if ($module['parent_id'] !== null) {
                $childrenByParent[(int) $module['parent_id']][] = $moduleId;
            }
        }

        if ($feesReportModuleId === null) {
            return [];
        }

        $moduleIds = [$feesReportModuleId];
        $seenModuleIds = [$feesReportModuleId => true];

        for ($index = 0; $index < count($moduleIds); $index++) {
            foreach ($childrenByParent[$moduleIds[$index]] ?? [] as $childModuleId) {
                if (!isset($seenModuleIds[$childModuleId])) {
                    $seenModuleIds[$childModuleId] = true;
                    $moduleIds[] = $childModuleId;
                }
            }
        }

        return $moduleIds;
    }

    private function getAssignablePermissionIds(): array
    {
        $feesReportModuleIds = $this->getFeesReportModuleIds();
        $permissionQuery = $this->db->table('permissions p')
            ->select('p.permission_id')
            ->join('modules m', 'm.module_id = p.module_id')
            ->where('m.status', 1)
            ->where('p.action_name !=', 'user_permission_override')
            ->groupStart()
            ->where('m.route IS NOT NULL', null, false);

        if ($feesReportModuleIds !== []) {
            $permissionQuery->orWhereIn('m.module_id', $feesReportModuleIds);
        }

        $rows = $permissionQuery
            ->groupEnd()
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'permission_id'));
    }

    private function normalizePostedPermissionIds($values): ?array
    {
        if (!is_array($values)) {
            return null;
        }

        $permissionIds = [];
        foreach ($values as $value) {
            if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value < 1) {
                return null;
            }

            $permissionIds[] = (int) $value;
        }

        return array_values(array_unique($permissionIds));
    }
public function create_menu()
{
    $permission = new \App\Libraries\PermissionService($this->db);
    $userId = session()->get('adminloggedid');

    $data['canAddMenu'] = $permission->hasPermission('create_menu', 'add', $userId);
    $data['canEditMenu'] = $permission->hasPermission('create_menu', 'edit', $userId);
    $data['canDeleteMenu'] = $permission->hasPermission('create_menu', 'delete', $userId);

    $data['modules'] = $this->db->table('modules')
        ->where('status', 1)
        ->orderBy('parent_id', 'ASC')
        ->orderBy('sort_order', 'ASC')
        ->get()
        ->getResultArray();

    // Main sections and parent menus for dropdown
    $data['parentMenus'] = $this->db->table('modules')
        ->where('status', 1)
        ->where('is_menu', 1)
        ->orderBy('sort_order', 'ASC')
        ->get()
        ->getResultArray();

        $menuModel = new \App\Models\UserCustomMenuModel();

$data['customMenus'] = $menuModel
    ->select('user_custom_menus.*, user.full_name, user.user_name')
    ->join('user', 'user.user_id = user_custom_menus.user_id')
    ->orderBy('user_custom_menus.menu_id', 'DESC')
    ->findAll();

    return view('administrator/create_menu', $data);
}

  public function save_module_menu()
{
    $menuType = $this->request->getPost('menu_type');
    $parentId = $this->request->getPost('parent_id');
    $menuName = trim($this->request->getPost('module_name'));
    $route    = trim($this->request->getPost('route') ?? '');
    $icon     = trim($this->request->getPost('icon') ?? '');
    $sort     = (int) $this->request->getPost('sort_order');

    // Basic validation
    if (
        !in_array($menuType, ['main', 'parent', 'submenu'], true) ||
        $menuName === ''
    ) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Please enter valid menu details.');
    }

    // Main Section has no parent
    if ($menuType === 'main') {
        $parentId = null;
    } else {

        if (empty($parentId)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please select a parent menu.');
        }

        $parent = $this->db->table('modules')
            ->where('module_id', (int) $parentId)
            ->where('status', 1)
            ->where('is_menu', 1)
            ->get()
            ->getRowArray();

        if (!$parent) {
            return redirect()->back()
                ->with('error', 'Invalid parent menu.');
        }

        $parentParentId = (int) ($parent['parent_id'] ?? 0);

        // Parent Menu must belong to Main Section
        if ($menuType === 'parent' && $parentParentId !== 0) {
            return redirect()->back()
                ->with('error', 'Select a Main Section as parent.');
        }

        // Submenu must belong to a Parent Menu
        if ($menuType === 'submenu' && $parentParentId === 0) {
            return redirect()->back()
                ->with('error', 'Select a Parent Menu for submenu.');
        }
    }

    // Generate unique module_key
    $baseKey = strtolower($menuName);
    $baseKey = preg_replace('/[^a-z0-9]+/', '_', $baseKey);
    $baseKey = trim($baseKey, '_');

    if ($baseKey === '') {
        return redirect()->back()
            ->with('error', 'Unable to generate module key.');
    }

    $moduleKey = $baseKey;
    $counter = 1;

    while (
        $this->db->table('modules')
            ->where('module_key', $moduleKey)
            ->countAllResults() > 0
    ) {
        $moduleKey = $baseKey . '_' . $counter;
        $counter++;
    }

    // Create the menu page and its assignable actions together.
    $transactionStarted = false;
    try {
        if ($this->db->transBegin() !== true) {
            throw new \RuntimeException('Unable to start menu creation transaction.');
        }
        $transactionStarted = true;

        $moduleCreated = $this->db->table('modules')->insert([
            'parent_id'  => $parentId,
            'module_name' => $menuName,
            'module_key'  => $moduleKey,
            'route'       => $route !== '' ? $route : null,
            'icon'        => $icon !== '' ? $icon : 'fa fa-folder',
            'sort_order'  => $sort,
            'is_menu'     => 1,
            'status'      => 1
        ]);

        if (!$moduleCreated) {
            throw new \RuntimeException('Menu record could not be created.');
        }

        $moduleId = (int) $this->db->insertID();

        if ($route !== '') {
            $permissions = [];
            foreach (['view', 'add', 'edit', 'delete'] as $action) {
                $permissions[] = [
                    'module_id' => $moduleId,
                    'action_name' => $action,
                ];
            }

            if ($this->db->table('permissions')->insertBatch($permissions) !== count($permissions)) {
                throw new \RuntimeException('Menu permissions could not be created.');
            }
        }

        if ($this->db->transStatus() === false || $this->db->transCommit() !== true) {
            throw new \RuntimeException('Menu creation transaction failed.');
        }
    } catch (\Throwable $e) {
        if ($transactionStarted) {
            $this->db->transRollback();
        }
        log_message('error', 'Create Menu Error: ' . $e->getMessage());

        return redirect()->back()
            ->withInput()
            ->with('error', 'Menu could not be created.');
    }

    activity_log(
        'Menu Management',
        'CREATE',
        'Sidebar menu created',
        $moduleId > 0 ? $moduleId : null,
        null,
        [
            'parent_id' => $parentId,
            'module_name' => $menuName,
            'module_key' => $moduleKey,
            'route' => $route !== '' ? $route : null,
            'icon' => $icon !== '' ? $icon : 'fa fa-folder',
            'sort_order' => $sort,
            'is_menu' => 1,
            'status' => 1
        ]
    );

    return redirect()->to(base_url('create_menu'))
        ->with('success', 'Menu created successfully.');
}

public function edit_module_menu($id)
{
    $module = $this->db->table('modules')
        ->where('module_id', $id)
        ->get()
        ->getRowArray();

    if (!$module) {
        return redirect()->to(base_url('create_menu'))
            ->with('error', 'Menu not found.');
    }

    $data['module'] = $module;

    $data['parentMenus'] = $this->db->table('modules')
        ->where('status', 1)
        ->where('is_menu', 1)
        ->where('module_id !=', $id)
        ->orderBy('sort_order', 'ASC')
        ->get()
        ->getResultArray();

    return view('administrator/edit_module_menu', $data);
}
public function update_module_menu($id)
{
    $module = $this->db->table('modules')
        ->where('module_id', $id)
        ->get()
        ->getRowArray();

    if (!$module) {
        return redirect()->to(base_url('create_menu'))
            ->with('error', 'Menu not found.');
    }

    $menuType = $this->request->getPost('menu_type');
    $parentId = $this->request->getPost('parent_id');
    $menuName = trim($this->request->getPost('module_name'));

    if (
        !in_array($menuType, ['main', 'parent', 'submenu'], true) ||
        $menuName === ''
    ) {
        return redirect()->back()->withInput()
            ->with('error', 'Invalid menu details.');
    }

    if ($menuType === 'main') {
        $parentId = null;
    } else {
        if (empty($parentId) || (int)$parentId === (int)$id) {
            return redirect()->back()
                ->with('error', 'Please select a valid parent.');
        }

        $parent = $this->db->table('modules')
            ->where('module_id', (int)$parentId)
            ->where('status', 1)
            ->where('is_menu', 1)
            ->get()
            ->getRowArray();

        if (!$parent) {
            return redirect()->back()
                ->with('error', 'Parent menu not found.');
        }

        $parentParentId = (int)($parent['parent_id'] ?? 0);

        if ($menuType === 'parent' && $parentParentId !== 0) {
            return redirect()->back()
                ->with('error', 'Select a Main Section.');
        }

        if ($menuType === 'submenu' && $parentParentId === 0) {
            return redirect()->back()
                ->with('error', 'Select a Parent Menu.');
        }
    }

    // Prevent moving a menu under its own descendant.
    $descendants = [];
    $pending = [$id];

    while (!empty($pending)) {
        $currentId = array_shift($pending);

        $children = $this->db->table('modules')
            ->select('module_id')
            ->where('parent_id', $currentId)
            ->get()
            ->getResultArray();

        foreach ($children as $child) {
            $childId = (int)$child['module_id'];
            $descendants[] = $childId;
            $pending[] = $childId;
        }
    }

    if ($parentId !== null &&
        in_array((int)$parentId, $descendants, true)) {
        return redirect()->back()
            ->with('error', 'A menu cannot be placed under its own submenu.');
    }

    $updatedMenuData = [
        'parent_id'  => $parentId,
        'module_name' => $menuName,
        'route'       => trim($this->request->getPost('route') ?? '') ?: null,
        'icon'        => trim($this->request->getPost('icon') ?? '') ?: 'fa fa-folder',
        'sort_order'  => (int)$this->request->getPost('sort_order'),
        'is_menu'     => 1
    ];
    $menuUpdated = $this->db->table('modules')
        ->where('module_id', $id)
        ->update($updatedMenuData);

    if ($menuUpdated) {
        activity_log(
            'Menu Management',
            'UPDATE',
            'Sidebar menu updated',
            (int) $id,
            [
                'parent_id' => $module['parent_id'],
                'module_name' => $module['module_name'],
                'route' => $module['route'],
                'icon' => $module['icon'],
                'sort_order' => $module['sort_order'],
                'is_menu' => $module['is_menu']
            ],
            $updatedMenuData
        );
    }

    return redirect()->to(base_url('create_menu'))
        ->with('success', 'Sidebar menu updated successfully.');
}

    public function delete_module_menu($id)
    {
        $module = $this->db->table('modules')
            ->where('module_id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$module) {
            return redirect()->to(base_url('create_menu'))
                ->with('error', 'Menu not found.');
        }

        if ($this->db->transBegin() !== true) {
            return redirect()->to(base_url('create_menu'))
                ->with('error', 'Unable to start menu deletion.');
        }

        try {
            $moduleIds = [(int) $id];
            $visited = [(int) $id => true];
            $pending = [(int) $id];

            while ($pending !== []) {
                $parentId = array_shift($pending);
                $children = $this->db->table('modules')
                    ->select('module_id')
                    ->where('parent_id', $parentId)
                    ->get()
                    ->getResultArray();

                foreach ($children as $child) {
                    $childId = (int) $child['module_id'];
                    if (!isset($visited[$childId])) {
                        $visited[$childId] = true;
                        $moduleIds[] = $childId;
                        $pending[] = $childId;
                    }
                }
            }

            $permissions = $this->db->table('permissions')
                ->select('permission_id')
                ->whereIn('module_id', $moduleIds)
                ->get()
                ->getResultArray();
            $permissionIds = array_column($permissions, 'permission_id');

            if ($permissionIds !== []) {
                foreach (['role_permissions', 'user_permissions'] as $table) {
                    if ($this->db->table($table)
                        ->whereIn('permission_id', $permissionIds)
                        ->delete() !== true
                    ) {
                        throw new \RuntimeException('Menu permission assignments could not be deleted.');
                    }
                }

                if ($this->db->table('permissions')
                    ->whereIn('permission_id', $permissionIds)
                    ->delete() !== true
                ) {
                    throw new \RuntimeException('Menu permissions could not be deleted.');
                }
            }

            foreach (array_reverse($moduleIds) as $moduleId) {
                $deleted = $this->db->table('modules')
                    ->where('module_id', $moduleId)
                    ->delete();

                if ($deleted !== true || $this->db->affectedRows() !== 1) {
                    throw new \RuntimeException('Menu could not be deleted.');
                }
            }

            if ($this->db->transStatus() === false || $this->db->transCommit() !== true) {
                throw new \RuntimeException('Menu deletion failed.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Delete Module Menu Error: ' . $e->getMessage());

            return redirect()->to(base_url('create_menu'))
                ->with('error', 'Unable to delete menu.');
        }

        activity_log(
            'Menu Management',
            'DELETE',
            'Sidebar menu and its submenus deleted',
            (int) $id,
            ['module_ids' => $moduleIds],
            null
        );

        return redirect()->to(base_url('create_menu'))
            ->with('success', 'Menu deleted successfully.');
    }

    public function delete_custom_menu($id)
    {
        $menuModel = new UserCustomMenuModel();

        $menu = $menuModel->find($id);

        if (!$menu) {
            return redirect()->to(base_url('create_menu'))
                ->with('error', 'Menu not found.');
        }

        $submenus = $menuModel->where('parent_id', $id)->findAll();
        $menuLogData = [
            'menu_id' => (int) $menu['menu_id'],
            'user_id' => (int) $menu['user_id'],
            'parent_id' => $menu['parent_id'],
            'menu_name' => $menu['menu_name'],
            'route' => $menu['route'],
            'icon' => $menu['icon'],
            'sort_order' => $menu['sort_order'],
            'is_menu' => $menu['is_menu'],
            'status' => $menu['status']
        ];
        $submenuLogData = [];
        foreach ($submenus as $submenu) {
            $submenuLogData[] = [
                'menu_id' => (int) $submenu['menu_id'],
                'user_id' => (int) $submenu['user_id'],
                'parent_id' => $submenu['parent_id'],
                'menu_name' => $submenu['menu_name'],
                'route' => $submenu['route'],
                'icon' => $submenu['icon'],
                'sort_order' => $submenu['sort_order'],
                'is_menu' => $submenu['is_menu'],
                'status' => $submenu['status']
            ];
        }

        $db = \Config\Database::connect();
        if ($db->transBegin() !== true) {
            return redirect()->to(base_url('create_menu'))
                ->with('error', 'Unable to start menu deletion.');
        }

        try {
            // Delete its submenus first
            $submenusDeleted = $menuModel->where('parent_id', $id)->delete();
            if ($submenusDeleted !== true || $db->affectedRows() !== count($submenus)) {
                throw new \RuntimeException('Menu submenus could not be deleted.');
            }

            $menuDeleted = $menuModel->delete($id);
            if ($menuDeleted !== true || $db->affectedRows() < 1) {
                throw new \RuntimeException('Menu could not be deleted.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Menu deletion failed.');
            }

            if ($db->transCommit() !== true) {
                throw new \RuntimeException('Unable to commit menu deletion.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Delete Custom Menu Error: ' . $e->getMessage());

            return redirect()->to(base_url('create_menu'))
                ->with('error', 'Unable to delete menu.');
        }

        activity_log(
            'Menu Management',
            'DELETE',
            'Custom menu and its submenus deleted',
            (int) $id,
            [
                'menu' => $menuLogData,
                'submenus' => $submenuLogData
            ],
            null
        );

        return redirect()->to(base_url('create_menu'))
            ->with('success', 'Menu deleted successfully.');
    }
}

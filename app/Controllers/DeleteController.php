<?php

namespace App\Controllers;
use App\Models\Prospect;
use App\Models\MarketingModel;
use App\Models\AdmissionPersonalModel;
use App\Models\AdmissionModel;
use App\Models\ParentModel;
use App\Models\ContactModel;
use App\Models\QualificationModel;
use App\Models\CertificateIssue;
use App\Models\CertificateEnclosed;
use App\Models\AdmissionYear;

class DeleteController extends BaseController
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
		public function delete_fees($id){
	   // 	$id = $this->request->getVar('id');
		$db = \Config\Database::connect();
        $feeCollection = $db->table('fees_collection')
            ->select('ID, student_admission_id, reg_no, date, amount_type, sem')
            ->where('ID', $id)
            ->get()
            ->getRowArray();
        $feeDetails = $db->table('fees_collection_detail')
            ->select('fee_id, student_admission_id, reg_no, date, fee_component_id, amount, session_year, sem')
            ->where('fee_id', $id)
            ->get()
            ->getResultArray();
        $query=$db->query("DELETE FROM `fees_collection` WHERE ID = '$id'");
        $query1=$db->query("DELETE FROM `fees_collection_detail` WHERE fee_id = '$id'");
        $query2 = $db->query("SELECT * FROM `cashbook` WHERE `head`='Fees: Registration / Admission' AND `vch_no` = '$id'");
    
        $data['cash']=$query2->getResultArray();
        // print_r($data['cash'][0]['credit']);
        // echo "UPDATE `cashbook` SET `debit` = '".$data['cash'][0]['credit']."' WHERE `head`='Fees: Registration / Admission' AND `vch_no` = '$id'";
       
        if (!$query) {
             $Update=$db->query("UPDATE `cashbook` SET `debit` = '".$data['cash'][0]['credit']."', `credit`='0' WHERE `head`='Fees: Registration / Admission' AND `vch_no` = '$id'");
            return  redirect('daily_collection_report')->back->with('fail', 'Failed to Add !.');
        } else {
            if ($query1 && is_array($feeCollection)) {
                activity_log(
                    'Fee Collection',
                    'DELETE',
                    'Fee collection and its details deleted',
                    (int) $feeCollection['ID'],
                    [
                        'fee_collection' => $feeCollection,
                        'fee_details' => $feeDetails
                    ],
                    null
                );
            }
            return  redirect()->to('daily_collection_report')->with('success', 'Deleted successfully !.');
        }
    }
    public function delete_bus_fees($id){
	   // 	$id = $this->request->getVar('id');
		$db = \Config\Database::connect();
        $oldFee = $db->table('other_fees')
            ->select('ID, student_admission_id, reg_no, session, class, c_name, c_amount, paid_type, Date')
            ->where('ID', $id)
            ->get()
            ->getRowArray();
        $query=$db->query("DELETE FROM `other_fees` WHERE ID = '$id'");
        // $query1=$db->query("DELETE FROM `fees_collection_detail` WHERE fee_id = '$id'");
        $query2 = $db->query("SELECT * FROM `cashbook` WHERE `head`='Fees: Stationary / Uniform' AND `vch_no` = '$id'");
    
        $data['cash']=$query2->getResultArray();
        // print_r($data['cash'][0]['credit']);
        // echo "UPDATE `cashbook` SET `debit` = '".$data['cash'][0]['credit']."' WHERE `head`='Fees: Registration / Admission' AND `vch_no` = '$id'";
       
        if (!$query) {
             $Update=$db->query("UPDATE `cashbook` SET `debit` = '".$data['cash'][0]['credit']."', `credit`='0' WHERE `head`='Fees: Stationary / Uniform' AND `vch_no` = '$id'");
            return  redirect('bus_collection_report')->back->with('fail', 'Failed to Add !.');
        } else {
            if (is_array($oldFee)) {
                activity_log(
                    'Other Fees',
                    'DELETE',
                    'Other fee record deleted',
                    (int) $oldFee['ID'],
                    $oldFee,
                    null
                );
            }
            return  redirect()->to('bus_collection_report')->with('success', 'Deleted successfully !.');
        }
    }
    
    public function delete_management($id){
        $db = \Config\Database::connect();
        $oldConcession = $db->table('management_consession')
            ->select('sr_no, reg_no, student_admission_id, class, semister, category, session_year, consession_amount, actual_fees, balance_amount')
            ->where('sr_no', $id)
            ->get()
            ->getRowArray();
        $query=$db->query("DELETE FROM `management_consession` WHERE sr_no = '$id'");
         if (!$query) {
           
            return  redirect('fees_consession_report')->back->with('fail', 'Failed to Add !.');
        } else {
            if (is_array($oldConcession)) {
                activity_log(
                    'Fee Concession',
                    'DELETE',
                    'Fee concession record deleted',
                    (int) $oldConcession['sr_no'],
                    $oldConcession,
                    null
                );
            }
            return  redirect()->to('fees_consession_report')->with('success', 'Deleted successfully !.');
        }
    }
}
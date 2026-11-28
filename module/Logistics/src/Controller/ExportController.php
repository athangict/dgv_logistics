<?php
/**
 * sina
 */
namespace Logistics\Controller;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Tour\Model As Tour;
use Logistics\Model As Logic;
use Logistics\Model As Export;
use Accounts\Model As Accounts;
class ExportController extends AbstractActionController
{   
	private $_container;
	protected $_table; 		// database table 
    protected $_user; 		// user detail
    protected $_login_id; 	// logined user id
    protected $_login_role; // logined user role
    protected $_author; 	// logined user id
    protected $_created; 	// current date to be used as created dated
    protected $_modified; 	// current date to be used as modified date
    protected $_config; 	// configuration details
    protected $_dir; 		// default file directory
    protected $_id; 		// route parameter id, usally used by crude
    protected $_auth; 		// checking authentication
    protected $_safedataObj; //safedata controller plugin
    protected $_connection; //Transaction connection
    
	public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
   /**
	 * Laminas Default TableGateway
	 * Table name as the parameter
	 * returns obj
	 */
	public function getDefaultTable($table)
	{
		$this->_table = new TableGateway($table, $this->_container->get('Laminas\Db\Adapter\Adapter'));
		return $this->_table;
	}
	/**
	 * User defined Model
	 * Table name as the parameter
	 * returns obj
	 */
	public function getDefinedTable($table)
    {
        $definedTable = $this->_container->get($table);
        return $definedTable;
    }
    /**
     * initial set up
     * general variables are defined here
     */
	public function init()
	{
		$this->_auth = new AuthenticationService;
		if(!$this->_auth->hasIdentity()):
			$this->flashMessenger()->addMessage('error^ You dont have right to access this page!');
			$this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		
		$this->_config = $this->_container->get('Config');
		
		$this->_user = $this->identity();		
		$this->_login_id = $this->_user->id;  
		$this->_login_role = $this->_user->role;  
		$this->_author = $this->_user->id;  
		
		$this->_id = $this->params()->fromRoute('id');
		
	    $this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		//$this->_dir =realpath($fileManagerDir);

		//$this->_safedataObj =  $this->SafeDataPlugin();
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();

	}
	public function exportformAction()
    {	
		$this->init();	
		$user_id=$this->_login_id;
		$user_role=$this->_login_role;
		return new ViewModel(array(
			'title' => 'Index',
			'user'  =>$user_id,
			'role'=>$user_role,
			'export' => $this->getDefinedTable(Export\CashmemoTable::class)->getAll(),
            'partyObj' => $this->getDefinedTable(Accounts\PartyTable::class),
		   
		));
    }
	/**
     *  Add Cash Memo  Action
     */
	public function addexportdtlAction()
	{	
		$this->init();
		$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
		$admin_loc_array = explode(',',$admin_locs);
		$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
		$sales_no = $this->_id;
		if($sales_no != "" || $sales_no != 0 ){
			$sales = $this->getDefinedTable(Sales\SalesTable::class)->get(array('sales_no'=>$sales_no));
			$sales_dtls = $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$sales_no));
			$source_loc = $this->getDefinedTable(Sales\SalesTable::class)->getColumn(array('sales_no'=>$sales_no),'location');
		}
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();  
			$subhead = isset($form['subhead']) ? $form['subhead'] : [];
			$quantity = isset($form['quantity']) ? $form['quantity'] : [];
			$rate = isset($form['rate']) ? $form['rate'] : [];
			$gst = isset($form['gst']) ? $form['gst'] : [];
			$total = isset($form['total']) ? $form['total'] : [];
			if(!empty($form['bank'])){
				$acc=$form['bank'];
			}
			if(!empty($form['cash'])){
				$acc=$form['cash'];
			}
			if(!empty($form['client'])){
				$acc=$form['client'];
			}
			if (count($subhead) === count($quantity) && count($quantity) === count($rate)) {
				foreach ($subhead as $index => $value) {
				$getNo = $this->getDefinedTable(Export\CashmemoTable::class)->getLastNo();
				$Number = $getNo > 0 ? $getNo + 1 : 1;
				$data = array(
    'cashmemo_no' => $Number, 
    'name'        => $form['name'],
    'address'     => $form['address'],

    'gstcharged'  => $form['gstcharged'][$index],
    'grandtotal'  => $form['grandtotal'][$index],

    'memo_dtl'    => $form['location'],
    'contact'     => $form['contact'],
    'mode'        => $form['rd'],
    'end'         => $form['end'],
    'bank'        => $acc,
    'jrnl_no'     => (!empty($form['jrnl_no'])) ? $form['jrnl_no'] : '2',
    'date'        => $form['date'],

    'subhead'     => $subhead[$index],
    'quantity'    => $quantity[$index],
    'rate'        => $rate[$index],
    'total'       => $total[$index],

    'status'      => 1,
    'author'      => $this->_author,
    'created'     => $this->_created,
    'modified'    => $this->_modified,
);
				//echo'<pre>';print_r($data);exit;
			    $result = $this->getDefinedTable(Export\CashmemoTable::class)->save($data);
		        }
				if($result > 0){ 
					$this->flashMessenger()->addMessage("success^ Successfully added new Purchase Order :");
					return $this->redirect()->toRoute('export', array('action' =>'exportform', 'id' => $result));
				}else{
					$this->flashMessenger()->addMessage("error^ Failed to add new Purchase Order");
					return $this->redirect()->toRoute('addexport');
				}		
	        }
	    }
		return new ViewModel(array(
			'address'=> $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'amount' => $this->getDefinedTable(Export\AmountTable::class)->getAll(),
			'gst' => $this->getDefinedTable(Export\GstTable::class)->getAll(),
			'particular' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'item' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
			'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
			'admin_location' => $admin_loc_array,
			'source_locs'=>$source_locs,
			'sheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>32)),
			'banks'        => $this->getDefinedTable(Accounts\BankaccountTable::class)->getAll(),
			'cash' => $this->getDefinedTable(Accounts\CashaccountTable::class)->getAll(),
			'parties' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
		));
	}
	public function editcashmemoAction()
	{	
		$this->init();
		// echo '<pre>';print_r( $this->_id);exit;
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();  
			$subhead = isset($form['subhead']) ? $form['subhead'] : [];
			$quantity = isset($form['quantity']) ? $form['quantity'] : [];
			$rate = isset($form['rate']) ? $form['rate'] : [];
			$total = isset($form['total']) ? $form['total'] : [];
$gstcharged = isset($form['gstcharged']) ? $form['gstcharged'] : [];
$grandtotal = isset($form['grandtotal']) ? $form['grandtotal'] : [];
			if(!empty($form['bank'])){
				$acc=$form['bank'];
			}
			if(!empty($form['cash'])){
				$acc=$form['cash'];
			}
			if(!empty($form['client'])){
				$acc=$form['client'];
			}
			if (count($subhead) === count($quantity) && count($quantity) === count($rate)) {
				foreach ($subhead as $index => $value) {
				$getNo = $this->getDefinedTable(Export\CashmemoTable::class)->getLastNo();
				$Number = $getNo > 0 ? $getNo + 1 : 1;
				$data = array(
				    'id'	   		  =>$form['id'],
					'cashmemo_no'    => $Number, 
					'name'           => $form['name'],
					'address'        => $form['address'],
					'memo_dtl'       => $form['location'],
					'contact'        => $form['contact'],
					'mode'           => $form['rd'],
					'end'           => $form['end'],
					
'gstcharged'  => $gstcharged[$index],
'grandtotal'  => $grandtotal[$index],
					 'bank'           => $acc,
					'jrnl_no'        => (!empty($form['jrnl_no']))? $form['jrnl_no']:'2',
					'date'           => $form['date'],
					'subhead' => $subhead[$index], 
					'quantity' => $quantity[$index],
					'rate' => $rate[$index],
					'total' => $total[$index],
					'status'         => 1,
					'author' 	=>$this->_author,
					'created' => $this->_created,
					'modified' =>$this->_modified,
				);
				
			    $result = $this->getDefinedTable(Export\CashmemoTable::class)->save($data);
		        }
			    //echo'<pre>';print_r($data);exit;
				if($result > 0){ 
					$this->flashMessenger()->addMessage("success^ Successfully added new Purchase Order :");
					return $this->redirect()->toRoute('export', array('action' =>'views', 'id' => $data['id']));
				}else{
					$this->flashMessenger()->addMessage("error^ Failed to add new Purchase Order");
					return $this->redirect()->toRoute('export',['action' => 'views', 'id' => $this->_id]);
				
				}		
	        }
	    }
	return new ViewModel(array(
    'exp' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
    'address'=> $this->getDefinedTable(Export\CashmemoTable::class)->getAlL(),
    'amount' => $this->getDefinedTable(Export\AmountTable::class)->getAll(),
    'particular' => $this->getDefinedTable(Export\CashmemoTable::class)->getAll(),
    'item' => $this->getDefinedTable(Export\CashmemoTable::class)->getAll(),
    'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
    'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
    'sheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>32)),
    'banks' => $this->getDefinedTable(Accounts\BankaccountTable::class)->getAll(),
    'cash' => $this->getDefinedTable(Accounts\CashaccountTable::class)->getAll(),
    'parties' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
   'gst' => $this->getDefinedTable(Export\GstTable::class)->getAll(),
));
	}
	/**
     *  View  Action
    */
	public function viewsAction()
	{
		$this->init();	
		return new ViewModel( array(
			'id' => $this->_id,
			'name' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'amount' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'particular' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'item' => $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id),
			'names' =>$this->getDefinedTable(Export\CashmemoTable::class)->getAll(),
			'subhObj'    => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>32)),
			'subhObj' => $this->getDefinedTable(Accounts\SubheadTable::class),
			'memoObj' => $this->getDefinedTable(Logic\MemoTable::class),
			'userObj' => $this->getDefinedTable(Administration\UsersTable::class),
		) );
	}
   	/**
     *  Commit Action
	 *  Account
    */
    public function commitAction()
    {
    $this->init();
    $cashmemo = $this->getDefinedTable(Export\CashmemoTable::class)->get($this->_id);
	$total=0;
	foreach($cashmemo as $cm):
	    $total+=$cm['total'];
		  $grandtotal+=$cm['grandtotal'];
		
	

	endforeach;
    foreach ($cashmemo as $cmd);
	$data = array(
		'id' => $this->_id,
		'status' => 4, 
		'author' => $this->_author,
	);
    $data = $this->_safedataObj->rteSafe($data);
    $result = $this->getDefinedTable(Export\CashmemoTable::class)->save($data);
	//echo '<pre>';print_r($cashmemo);
	$mode_p=$cmd['mode'];
	$acc=$cmd['bank'];
	//echo '<pre>';print_r($mode_p);
	if($mode_p==1):
	$subhead=$this->getDefinedTable(Accounts\SubheadTable::class)->get(['ref_id' => $acc, 'sh.type' => 3]);
	elseif($mode_p==2):
	$subhead=$this->getDefinedTable(Accounts\SubheadTable::class)->get(['ref_id' => $acc, 'sh.type' => 6]);
	else:
	$subhead=$this->getDefinedTable(Accounts\SubheadTable::class)->get(['ref_id' => $acc, 'sh.type' => 2]);
	endif;
	//echo '<pre>';print_r($subhead);exit;
		foreach($subhead as $banksh);
	if($result){
		//$location= $porder['location'];
		$region = $this->getDefinedTable(Administration\UsersTable::class)->getColumn(array('id'=>$this->_author),'region');
		$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($this->_user->location, 'prefix');
		$prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn(25,'prefix');
		$date = date('ym',strtotime(date('Y-m-d')));
		$tmp_VCNo = $loc.'-'.$prefix.$date;
		
		$results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);
		
		 $pltp_no_list = array();
		 foreach($results as $re):
		 	array_push($pltp_no_list, substr($re['voucher_no'], 14));
		 endforeach;
		 $next_serial = max($pltp_no_list) + 1;
		 switch(strlen($next_serial)){
		 	case 1: $next_dc_serial = "0000".$next_serial; break;
		 	case 2: $next_dc_serial = "000".$next_serial;  break;
		 	case 3: $next_dc_serial = "00".$next_serial;   break;
		 	case 4: $next_dc_serial = "0".$next_serial;    break;
		 	default: $next_dc_serial = $next_serial;       break;
		 }	
		$voucher_no = $tmp_VCNo.$next_dc_serial;
		
		$dataT = array(
			'voucher_date' 		=> $cm['date'],
			'voucher_type' 		=> 4,
			'region'   			=>$region,
			'doc_id'   			=>"Cash-memo",
			'doc_type'          =>"Cash-memo",
			'voucher_no' 		=> $voucher_no,
			'voucher_amount' 	=> $grandtotal,
			'status' 			=>3, 
			'remark'			=>'',
			'author' 			=>$this->_author,
			'created' 			=>$this->_created,  
			'modified' 			=>$this->_modified,
		);
		$resultTrans = $this->getDefinedTable(Accounts\TransactionTable::class)->save($dataT);
		if($resultTrans):
		    $tdetailsdata1 = array(
				'transaction' => $resultTrans,
				'voucher_dates' => $cm['date'],
				'voucher_types' =>4,
				'location' => $cmd['memo_dtl'],
				'activity' => $cmd['memo_dtl'],
				'currency' =>1,
				'against' =>0,
				'rate' =>'0.000',
				'debit_sdr' =>'0.000',
				'head' =>$banksh['head_id'],
				'sub_head' => $banksh['id'],
				'bank_ref_type' => '',
				'cheque_no' =>'ref',
				'debit' =>$grandtotal, 
				'credit' =>'0.00',
				'ref_no'=> 'ref', 
				'type' => '1',
				'status' => 3,
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			);
			$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata1);
			foreach($cashmemo as $cmds):
			$total1+=$cmds['total'];
			$tdetailsdata = array(
				'transaction' => $resultTrans,
				'voucher_dates' => $cmds['date'],
				'voucher_types' => 4,
				'location' => $cmds['memo_dtl'],
				'activity' => $cmds['memo_dtl'],
				'currency' =>1,
				'against' =>0,
				'rate' =>'0.000',
				'debit_sdr' =>'0.000',
				'head' =>'32',
				'sub_head' => $cmds['subhead'],//NOT SAVED IN THE BILLDETAILS TABLE-directly fetching from subhead.
				'bank_ref_type' => '',
				'cheque_no' =>'tr', //$cheque_no[$i],
				'debit' => '0.00',
				'credit' =>(isset($cmds['total']))? $cmds['total']:'0.000', //(isset($credit[$i]))? $credit[$i]:'0.000',
				'ref_no'=> 'te',//$reference[$i], 
				'type' => '1',
				'status' => 3,
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			);
			$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);

			$gstdata = array(
				'transaction' => $resultTrans,
				'voucher_dates' => $cmds['date'],
				'voucher_types' => 4,
				'location' => $cmds['memo_dtl'],
				'activity' => $cmds['memo_dtl'],
				'currency' =>1,
				'against' =>0,
				'rate' =>'0.000',
				'debit_sdr' =>'0.000',
				'head' =>'14',
				'sub_head' => '251',//NOT SAVED IN THE BILLDETAILS TABLE-directly fetching from subhead.
				'bank_ref_type' => '',
				'cheque_no' =>'tr', //$cheque_no[$i],
				'debit' => '0.00',//(isset($cmds['gstcharged']))? $cmds['gstcharged']:'0.000',
				'credit' =>(isset($cmds['gstcharged']))? $cmds['gstcharged']:'0.000', //(isset($credit[$i]))? $credit[$i]:'0.000',
				'ref_no'=> 'te',//$reference[$i], 
				'type' => '1',
				'status' => 3,
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			);
			$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($gstdata);
			endforeach;
			if ($result1):
                $this->flashMessenger()->addMessage("success^ Successfully committed cashmemo_no " . $voucher_no);
                return $this->redirect()->toRoute('export', ['action' => 'view', 'id' => $this->_id]);
                
			endif;
		endif;
	}}
public function getbankAction()
	{		
		$form = $this->getRequest()->getPost();
		$bankId = $form['bankId'];
		$block = $this->getDefinedTable(Accounts\BankaccountTable::class)->get(array('bank'=>$bankId));
		
		$bank = "<option value=''></option>";
		foreach($block as $blocks):
			$bank.="<option value='".$blocks['id']."'>".$blocks['account']."</option>";
		endforeach;
		
		echo json_encode(array(
				'bank' => $bank,
		));
		exit;
	}	



	public function memoreportAction()
{
    $this->init();
    $admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
	$admin_loc_array = explode(',',$admin_locs);
	$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
    // Extract parameters from `_id` (if needed)
    $array_id = explode("_", (string)($this->_id ?? ''));
    $location = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
    $subhead = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
    $name = (sizeof($array_id) > 1) ? $array_id[1] : '-1';

    if ($this->getRequest()->isPost()) {
        $form = $this->getRequest()->getPost();
        $location = $form['location'];
        $subhead = $form['subhead'];
        $name = $form['name'];
        $start_date = $form['start_date'];
        $end_date = $form['end_date'];
        
    }else{
		$location ='-1';
		$name = '-1';
		$start_date =date('Y-m-d');
		$end_date   = date('Y-m-d');
		
	}
    // Prepare data for fetching report
    $data = [
        'location' => $location,
        'name' => $name,
        'start_date' => $start_date,
        'end_date' => $end_date,
       
    ];
    //echo'<pre>';print_r($data);exit;
    // Fetch user location (if required)
    //$userloc = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author, 'location');

    // Fetch filtered memo report
    $filteredData = $this->getDefinedTable(Export\CashmemoTable::class)->getReportByUsers($data, $start_date, $end_date);
	//echo'<pre>';print_r($filteredData);exit;
    return new ViewModel([
        'title' => 'Memo Report',
        'paginator' => $this->getDefinedTable(Export\CashmemoTable::class)->getReportByUsers($data, $start_date, $end_date),
        'data' => $data,
        'parties' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
        'partiesObj' => $this->getDefinedTable(Accounts\PartyTable::class),
       'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
        'subhObj' => $this->getDefinedTable(Accounts\SubheadTable::class),
		'admin_location' => $admin_loc_array,
		'source_locs'=>$source_locs,
    //     'userObj' => $this->getDefinedTable(Administration\CashmemoTable::class),
    //     'users' => $this->getDefinedTable(Administration\CashmemoTable::class)->getUsers(),
     ]);
}

    // public function getUsersAction()
    // {
    //     $form = $this->getRequest()->getPost();
    //     $location = $form['locationId'];
    //     $users = $this->getDefinedTable(CashmemoTable::class)->get(['location' => $location]);
        
    //     $userlist = "<option value='-1'>All</option>";
    //     foreach ($users as $user) {
    //         $userlist .= "<option value='" . $user['id'] . "'>" . $user['mode'] . "</option>";
    //     }
        
    //     echo Json::encode(['users' => $userlist]);
    //     exit;
    // }

	 // Return the view with filtered data
//     return new ViewModel([
//         'title' => 'Report',
//         'data' => $data,
//         'parties' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
// 		'partiesObj' => $this->getDefinedTable(Accounts\PartyTable::class),
//         'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
// 		'locObj' => $this->getDefinedTable(Administration\LocationTable::class),
//         'subhObj' => $this->getDefinedTable(Accounts\SubheadTable::class),
//         'paginator' => $CashmemoTable, // Passing filtered cash memo data to the view
//     ]);
// }

public function reportAction()
{
    $this->init();
     $admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
		$admin_loc_array = explode(',',$admin_locs);
		$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
     // Extract parameters from `_id` (if needed)
	 $array_id = explode("_", $this->_id);
	 $location = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
	 $subhead = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
	 $name = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
 
	 if ($this->getRequest()->isPost()) {
		 $form = $this->getRequest()->getPost();
		 $location = $form['location'];
		 $subhead = $form['subhead'];
		 $name = $form['name'];
		 $start_date = $form['start_date'];
		 $end_date = $form['end_date'];
		 
	 }else{
		 $location ='-1';
		 $name = '-1';
		 $start_date =date('Y-m-d');
		 $end_date   = date('Y-m-d');
		 
	 }
	 // Prepare data for fetching report
	 $data = [
		 'location' => $location,
		 'name' => $name,
		 'start_date' => $start_date,
		 'end_date' => $end_date,
       
    ];
   
    $filteredData = $this->getDefinedTable(Export\CashmemoTable::class)->getReportByUser($data, $start_date, $end_date);
	
    return new ViewModel([
        'title' => 'Report',
		'data' => $data,
		'paginator' => $this->getDefinedTable(Export\CashmemoTable::class)->getReportByUser($data, $start_date, $end_date),
		  'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
		'sheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>32)),
		'subhObj' => $this->getDefinedTable(Accounts\SubheadTable::class),
		'parties' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
        'partiesObj' => $this->getDefinedTable(Accounts\PartyTable::class),
		'admin_location' => $admin_loc_array,
		'source_locs'=>$source_locs,
    
     ]);
}

}
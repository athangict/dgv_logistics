<?php
/**
 * yaezer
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
use Logistics\Model As Logic;
use Accounts\Model As Accounts;
use Administration\Model As Administration;
class BillController extends AbstractActionController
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

	public function billAction()
    {	
		$this->init();
		$year = date('Y');
		$month = '-1'; // Default to all months
		$client = '-1'; // Default to all transitions
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$year = $form['year'] ?: $year;
			$month = $form['month'] ?: '-1';
			$client = $form['client'] ?: '-1';
		}
		$data = [
			'year' => $year,
             'month' => $month,
			'client' => $client,
		];
		$bill = $this->getDefinedTable(Logic\BillTable::class)->getDateWise('date', $year, $month,$client);
		// $sl = $this->getDefinedTable(Logic\BillTable::class)->getMaxSerial() + 1;
		  return new ViewModel(array(
			'title'         => 'Bill',
			'minYear' => $this->getDefinedTable(Logic\BillTable::class)->getMin('date'),
			'bill' => $this->getDefinedTable(Logic\BillTable::class)->getAll(),
			'party'=> $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'bill' => $bill,
			'partyObj' => $this->getDefinedTable(Accounts\PartyTable::class),
			'data' => $data,
			
			
            // 'customer' => $this->getDefinedTable(Logic\CustomerDetailsTable::class)->get($this->_id),
			// 'customer_order' => $customerOrder
		));
    }
public function addbillAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($this->_user->location, 'prefix');
			// $tmp_VCNo = $loc.'-'.$prefix.$date;
			$form = $this->getRequest()->getpost();
			$consignment = (!empty($form['consignment_type']) && is_array($form['consignment_type'])) ? $form['consignment_type'] : array('0');
			$consignment_type = implode(',', $consignment);
			$getNo = $this->getDefinedTable(Logic\BillTable::class)->getLastNo();
			if($getNo > 0){
				$Number = $getNo+1;
			}
			else{
				$Number =1;
			}
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'bill_no'		=> $Number,
				// 'bill_r' => $form['bill_r'],//yesterday work
				'quotation_no' =>$form['quotation_no'],
				// 'bill_order' =>$form['quotation_no'],//yesterday work
				'date'		  =>$form['date'],
				'client'		  =>$form['client'],
				 'bl'		  =>$form['bl'],
				 'consignment_type' => $consignment_type,
				 'noc'        =>$form['noc'],
		        'location'   =>$form['location'],
				//'acchn'            => $acchn,
				'status' 			=> 2, 
				'author' 	  	  => $this->_author,
				//'created'	  	  => $this->_created,   
			);
			//echo'<pre>';print_r($data );exit;
			$result = $this->getDefinedTable(Logic\BillTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('bill', array('action'=>'index'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the Bill ");
				return $this->redirect()->toRoute('bill', array('action'=>'index'));
			endif;
		}
		$user_region= $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_login_id,'region');
	    /* role=8-Western Union User
           role=6-casher*/	
		if($this->_login_role ==100|| $this->_login_role==99 || $this->_login_role==7|| $this->_login_role==8 || $this->_login_role==6):
		   $regions=$this->getDefinedTable(Administration\RegionTable::class)->getAll();
		else:
		   $regions=$this->getDefinedTable(Administration\RegionTable::class)->get(array('id'=>$user_region));
		endif;//exit;
		//echo '<pre>';print_r($voucher);exit;
		$user_admin_location=$this->getDefinedTable(Administration\UsersTable::class)->get($this->_login_id,'admin_location');
		return new ViewModel([
			'accn'  => $this->getDefinedTable(Accounts\BankaccountTable::class)->getAll(),
			'accObj'          => $this->getDefinedTable(Accounts\BankaccountTable::class),
			'client' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'qn'     => $this->getDefinedTable(Logic\LogisdetailsTable::class)->getqn(array('qt.status'=>4)),////yesterday work
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'regions' => $regions,
			'userlocation' => $user_admin_location,
			'consignment'=> $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll()
]);
}
/**
     *  Edit Bill Action
    */

    public function editbillAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			
			$consignment = (!empty($form['consignment_type']) && is_array($form['consignment_type'])) ? $form['consignment_type'] : array('0');
			$consignment_type = implode(',', $consignment);
			$form = $this->getRequest()->getpost();
			$getNo = $this->getDefinedTable(Logic\BillTable::class)->getLastNo();
			if($getNo > 0){
				$Number = $getNo+1;
			}
			else{
				$Number =1;
			}
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'bill_no'		=> $Number,
			    'id'	   		  =>$form['id'],
			  	'date'	  =>$form['date'],
				'location'	  =>$form['location'],
				'client'	  =>$form['client'],
				 'consignment_type' => $consignment_type,
				 'noc'        =>$form['noc'],
				'quotation_no'	  =>$form['quotation_no'],
				'bl'	  =>$form['bl'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\BillTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('bill', array('action'=>'index'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit bill index");
				return $this->redirect()->toRoute('bill', array('action'=>'index'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'bill' => $this->getDefinedTable(Logic\BillTable::class)->get($this->_id),
			'cliente' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'quote'     => $this->getDefinedTable(Logic\LogisdetailsTable::class)->getqn(array('qt.status'=>4)),////yesterday work
			'regions'     => $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(false);
	   return $ViewModel;
    }
	// -----------------------------------------viewbill----------------------------------------------------------------------------//
	public function viewbillAction()
	{
		$this->init();	
		return new ViewModel( array(
			    'id' => $this->_id,
				'billdtl' => $this->getDefinedTable(Logic\BillDetailsTable::class)->get(array('bill_order' => $this->_id)),
				'bill_order' => $this->getDefinedTable(Logic\BillTable::class)->get($this->_id),
				'userObj' => $this->getDefinedTable(Administration\UsersTable::class),
				'accn'  => $this->getDefinedTable(Accounts\BankaccountTable::class)->getAll(),
				'bankObj'          => $this->getDefinedTable(Administration\BankTable::class),
				'subhObj'    => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>17)),
				'bill' => $this->getDefinedTable(Logic\BillTable::class)->getAll(),
				'accObj'          => $this->getDefinedTable(Accounts\BankaccountTable::class),
				'partyObj' => $this->getDefinedTable(Accounts\PartyTable::class),
				'quotationObj' =>$this->getDefinedTable(Logic\LogisdetailsTable::class)->get(array('quotation_no' => $this->_id)),
				'otObj' => $this->getDefinedTable(Logic\LogisdetailsTable::class),
				'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				'userObj' => $this->getDefinedTable(Administration\UsersTable::class),
				'login_id'  =>$this->_login_id,
				'subhObj' => $this->getDefinedTable(Accounts\SubheadTable::class),
				'consObj'  =>  $this->getDefinedTable(Logic\ConsignmentTable::class),
		) );
	}
    /**
     *  Add Action
    */
	public function addbilldtlsAction()
	{   
		$this->init();
	    // echo '<pre>';print_r( $this->_id);exit;
		if ($this->getRequest()->isPost()) {
			// Retrieve form data
			$form = $this->getRequest()->getPost();
			// Get form values (ensuring empty arrays if they are not set)
			$subhead = isset($form['subhead']) ? $form['subhead'] : [];
			$description = isset($form['description']) ? $form['description'] : [];
			$unit = isset($form['unit']) ? $form['unit'] : [];  
			$cpu = isset($form['cpu']) ? $form['cpu'] : [];
			$total = isset($form['total']) ? $form['total'] : [];
			$profit = isset($form['profit']) ? $form['profit'] : [];
			// Validate that all arrays have the same length
			if (count($subhead) === count($unit) && count($description) === count($unit)  && count($unit) === count($cpu) && count($cpu) === count($total) && count($total) === count($profit)) {	
				foreach ($subhead as $index => $value) {
				$data = array(
					'bill_order'  => $form['bill'],
					'subhead'     =>$subhead[$index],
					'description' =>    $description[$index],
					'qty'         => $unit[$index],
					'rate'        => $cpu[$index],
					'profit' =>    $profit[$index],
					'total'       => $total[$index],
					'author'      => $this->_author,
					'created'     => $this->_created,
				);
				$result = $this->getDefinedTable(Logic\BillDetailsTable::class)->save($data);
			}
			if ($result > 0) {
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('bill', array('action' => 'viewbill', 'id' => $data['bill_order']));
			}
		}			
		$this->flashMessenger()->addMessage("error^ Failed to add customer details");
		return $this->redirect()->toRoute('bill', ['action' => 'viewbill', 'id' => $this->_id]);
		}

		return new ViewModel([
			'bill_id' => $this->_id,
			'sheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>17)),
			'consignment'=> $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll()
		]);
	}
	// //////////////////////////
	public function editbilldtlAction(){
		$this->init();
		//echo '<pre>'; print_r($this->_id);exit;
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$subhead = isset($form['subhead']) ? $form['subhead'] : [];
			$description = isset($form['description']) ? $form['description'] : [];
			$unit = isset($form['unit']) ? $form['unit'] : [];  
			$cpu = isset($form['cpu']) ? $form['cpu'] : [];
			$total = isset($form['total']) ? $form['total'] : [];
			$profit = isset($form['profit']) ? $form['profit'] : [];

			// Validate that all arrays have the same length
			if (count($subhead) === count($unit) && count($description) === count($unit)  && count($unit) === count($cpu) && count($cpu) === count($total) && count($total) === count($profit)) {	

				foreach ($subhead as $index => $value) {
					$data = array(
						'id'	   		=>$form['id'][$index],
						'bill_order'    =>$form['bill_order_id'],
						'subhead' =>    $subhead[$index],
						'description' =>    $description[$index],
						'qty'         => $unit[$index],
					   	 'rate'        => $cpu[$index],
						'profit' =>    $profit[$index],
						'total'       => $total[$index],
						'author'      => $this->_author,
						'created'     => $this->_created,
					);
					$result = $this->getDefinedTable(Logic\BillDetailsTable::class)->save($data);
				//	echo '<pre>'; print_r($data);
				}
				// exit;
				if ($result > 0) {
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('bill', array('action' => 'viewbill', 'id' => $form['bill_order_id']));
				}
				}			
				// Handle failure
				$this->flashMessenger()->addMessage("error^ Failed to add customer details");
				return $this->redirect()->toRoute('bill', ['action' => 'viewbill', 'id' => $this->_id]);
				}
				
        $ViewModel = new ViewModel(array(
			'id' => $this->_id,
			'bill_id' => $this->_id,
			'bill_order' => $this->getDefinedTable(Logic\BillTable::class)->get($this->_id),
			'billdetails' => $this->getDefinedTable(Logic\BillDetailsTable::class)->get(array('bill_order' => $this->_id)),
			 'sheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>17)),
	    ));
	   $ViewModel->setTerminal(false);
	   return $ViewModel;
    }
	/**
	 * commit purchase order Action
	 * 
	*/
	public function commitAction()
    {
    $this->init();
    $pur_order = $this->getDefinedTable(Logic\BillTable::class)->get($this->_id);
	$billdtls = $this->getDefinedTable(Logic\BillDetailsTable::class)->get(array('bill_order'=>$this->_id));
    $total=0;
	foreach($billdtls as $dtl):
	    $total+=$dtl['total'];
	endforeach;
    foreach ($pur_order as $porder);
	$data = array(
		'id' => $this->_id,
		'status' => 4, 
		'author' => $this->_author,
	);
	$partyid=$porder['client'];
	$subhead=$this->getDefinedTable(Accounts\SubheadTable::class)->get(['ref_id' => $partyid, 'sh.type' => 2]);
	foreach($subhead as $sh);
    $data = $this->_safedataObj->rteSafe($data);
    $result = $this->getDefinedTable(Logic\BillTable::class)->save($data);
	if($result){
		$location= $porder['location'];
		$region = $this->getDefinedTable(Administration\UsersTable::class)->getColumn(array('id'=>$this->_author),'region');
		$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($porder['location'], 'prefix');
		$prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn(25,'prefix');
		$date = date('ym',strtotime(date('Y-m-d')));
		$tmp_VCNo = $loc.'-'.$prefix.$date;
		
		$results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);
		
		$pltp_no_list = array();
		foreach($results as $re):
			array_push($pltp_no_list, substr($re['voucher_no'],-5));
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
			'voucher_date' 		=> $porder['date'],
			'voucher_type' 		=> 4,
			'region'   			=>$region,
			'doc_id'   			=>"Billing",
			'doc_type'          =>"Logistics-Bill",
			'voucher_no' 		=> $voucher_no,
			'voucher_amount' 	=> $total,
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
				'voucher_dates' => $porder['voucher_date'],
				'voucher_types' =>4,
				'location' => $location,
				'activity' => $location,
				'currency' =>1,
				'against' =>0,
				'rate' =>'0.000',
				'debit_sdr' =>'0.000',
				'head' =>'7',
				'sub_head' => $sh['id'],
				'bank_ref_type' => '',
				'cheque_no' =>'ref',
				'debit' =>$total, 
				'credit' => '0.000',
				'ref_no'=> 'ref', 
				'type' => '1',
				'status' => 3,
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			);
			$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata1);
			foreach($billdtls as $dtl):
			$total+=$dtl['total'];
			$tdetailsdata = array(
				'transaction' => $resultTrans,
				'voucher_dates' => $porder['date'],
				'voucher_types' => 4,
				'location' => $location,
				'activity' => $location,
				'currency' =>1,
				'against' =>0,
				'rate' =>'0.000',
				'debit_sdr' =>'0.000',
				'head' =>'17',
				'sub_head' => $dtl['subhead'],//NOT SAVED IN THE BILLDETAILS TABLE-directly fetching from subhead.
				'bank_ref_type' => '',
				'cheque_no' =>'tr', //$cheque_no[$i],
				'debit' => '0.00',
				'credit' =>(isset($dtl['total']))? $dtl['total']:'0.000', //(isset($credit[$i]))? $credit[$i]:'0.000',
				'ref_no'=> 'te',//$reference[$i], 
				'type' => '1',
				'status' => 3,
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			);
			$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);
			endforeach;
			if ($result1):
				$this->flashMessenger()->addMessage("success^ Successfully committed quotation_no " . $porder['quotation_no']);
				return $this->redirect()->toRoute('bill', array('action' => 'viewbill', 'id' => $this->_id));
			endif;
		endif;
	}}
	
	
	
}

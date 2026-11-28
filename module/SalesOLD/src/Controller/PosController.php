<?php
namespace Sales\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Accounts\Model As Accounts;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Stock\Model As Stock;
use Sales\Model As Sales;
class PosController extends AbstractActionController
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
    protected $_safedataObj; // safedata controller plugin
	protected $_userloc; //location of the current user
	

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
		if(!isset($this->_config)) {
			$this->_config = $this->_container->get('Config');
		}
		if(!isset($this->_user)) {
			$this->_user = $this->identity();
		}
		if(!isset($this->_login_id)){
			$this->_login_id = $this->_user->id;  
		}
		if(!isset($this->_login_role)){
			$this->_login_role = $this->_user->role;  
		}

		if(!isset($this->_author)){
			$this->_author = $this->_user->id;  
		}
		
		$this->_id = $this->params()->fromRoute('id');

		$this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
	
		if(!isset($this->_userloc)){
			$this->_userloc = $this->_user->location;  
		}
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();

	}
	
        //check if eos or not
	public function eoscheckdateAction()
	{
		$this->init();
		$form = $this->getRequest()->getPost();
		
		$dated = $form['date_val'];
		$location = $form['sales_loc'];
		
		$date_add = $this->getDefinedTable(Sales\SalesTable::class)->getMaxTranDate(array('location' => $location),'sales_date');
		$date_add = strtotime($date_add);
		$date_add = strtotime("+1 day", $date_add);
		$date_add = date('Y-m-d', $date_add);
		
		$check = $this->getDefinedTable(Sales\SalesTable::class)->getColumn(array('sales_date' => $dated,'location' => $location),'transaction');
		$date = ($check > 0)?$date_add:$dated;
		$booln = ($check > 0)?'1':'0';
		echo json_encode(array(
					'dated' => $date,
					'booln' => $booln,
			));
		exit;
	}
	/**
	 * Action for getting Accounts
	 */
	public function getptypeAction()
	{
		//$this->init();
		
		$this->init();
		
		$form = $this->getRequest()->getPost();
		$p_type = $form['pt_type'];
		    $customerObj = $this->getDefinedTable(Accounts\PartyTable::class);
			$cus_type_id = $customerObj->getColumn(array('id'=>$p_type,'role'=>8),'p_type');
			$custypeObj = $this->getDefinedTable(Accounts\PartyTypeTable::class);
			$ptypes = $custypeObj->get(array('id'=>$cus_type_id));
			$ptype.="<option value=''></option>";
			foreach($ptypes as $ptype):
				$ptype.="<option value='".$ptype['id']."'>".$ptype['code']."</option>";
			endforeach;
		echo json_encode(array(
				'fp_type' => $ptype,
		));
		exit;
	}
	/**
	 * index action of Sales
	 */
	public function indexAction()
	{
		$this->init();
		$sales='';
		$sales_dtls='';
		$sales_no = $this->_id;
		if($sales_no != "" || $sales_no != 0 ){
			$sales = $this->getDefinedTable(Sales\SalesTable::class)->get(array('sales_no'=>$sales_no));
			$sales_dtls = $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$sales_no));
		}
		
		$source_loc = $this->_userloc; 
		$location_prefix = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($source_loc,'prefix');
		$machine_no = '0';
		if($this->getRequest()->isPost()):
    		$form = $this->getRequest()->getPost();
		
			$status = $form['btn']; //if 1 - Confirm Sales, 2 - Save as Draft
			
			$ca_credit = $form['credit'];
			if($ca_credit == 1){ 
				$ca_customer = $form['customer'];
				$customer_credit_ceiling = $this->getDefinedTable(Accounts\PartyTable::class)->getColumn($ca_customer,'credit_ceiling');
				if($customer_credit_ceiling == '1'){ //follow credit authority
					//Total Credit Amount of this Customer
					$pre = $this->getDefinedTable(Sales\SalesTable::class)->getSumCredit(array('credit' => '1','customer' => $ca_customer),'payment_amount','received_amount');
					$curr = $form['total_amount'];
					$customer_total_credit_amount = $pre + $curr;
					//Credit Ceiling Authority of the User
					$user_credit_ceiling = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author, 'credit_authority');
					if($user_credit_ceiling != '0'){ //has credit authority
						//Credit Authority Details of the user
						$credit_authority = $this->getDefinedTable(Sales\CreditAuthorityTable::class)->get($user_credit_ceiling);
						
						foreach($credit_authority as $ca);
						
						if($ca['condition'] == '1'){ //less than or equal
							if($customer_total_credit_amount <= $ca['approval_limit']){
								//echo $ca['authority']."within ur limit....sales it";
								$status = $form['btn'];
							}else{
								//echo $ca['authority']."beyond ur limie....go to higher authorities";
								$status = '2';
								$msg = '1';
							}
						}else if($ca['condition'] == '2'){ //greater than
							if($customer_total_credit_amount > $ca['approval_limit']){
								//echo $ca['authority']."sale it...its is the highest authority";
								$status = $form['btn'];
							}
						}
					}else{ //$user_credit_ceiling == '0' (no credit authority)
						$status = '2';
						$msg = '2';
					}
				}
			}
    		$date = date('ym',strtotime($form['sales_date']));
			
			$customer = ($form['credit']==1)?$form['customer']:0;
			$due_date = ($form['credit']==1)?$form['due_date']:'';
                        			$payment_type = ($form['credit']==0)?$form['payment_type']:'';

			$customer_type = ($form['customer'] > 0)?$form['customer_type']:'';
			$cheque_no = ($form['payment_type']==2 || $form['credit']==0)?$form['cheque_no']:'';
			$employee_id = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'employee');
			$sales_person = ($employee_id > 0)?$employee_id:'0';
    		if($status == 1): //Confirm Sales
				//checking the item sold
				$salesArray = array();
				$sldata = array(
					'id'            => $form['draft_sales_id'],   
					'sales_no'   	=> $sales_no,
					'sales_date' 	=> $form['sales_date'],
					'location'   	=> $source_loc,
					'credit'     	=> $form['credit'],
					'customer'   	=> $customer,
					'customer_type' => $customer_type,
					'due_date'   	=> $due_date,
					'payment_type' 	=> $payment_type,
					'cheque_no'		=> $cheque_no,
					'payment_amount'=> $form['total_amount'],
				);
				array_push($salesArray,$sldata);
				//echo "<pre>";print_r($sldata);exit;
				$item = $form['item'];
				$batch = $form['batch'];
				$uom = $form['uom'];
				$rate = $form['rate'];
				$quantity = $form['quantity'];
				$discount = $form['discount'];
				$scheme_dtls = $form['scheme_dtls'];                			
				$free_item_id = $form['free_item_id'];
				$free_item_uom_id = $form['free_item_uom_id'];
				$free_item_qty = $form['free_item_qty'];
				$sales_item = $form['sales_item'];
				$salesDtlsArray = array();
				$DontArray = array();
				$DoArray = array();
				$zeroQtyItem = array();
				for($i=0; $i < sizeof($item); $i++):
					if(isset($item[$i]) && $item[$i] > 0):
						if(isset($quantity[$i]) && $quantity[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0 && isset($rate[$i]) && $rate[$i] > 0):
							if(in_array($item[$i],$sales_item)){
								$key = array_search($item[$i],$sales_item);
								$checkdata = array(
										'id'    => $details_id[$i],
										'sales' => $sales_no,
										'item'  => $item[$i],
										'batch' => $batch[$i],
										'uom'   => $uom[$i],
										'rate'  => $rate[$i],
										'quantity' => $quantity[$i],
										'scheme_dtls' => $scheme_dtls[$i],
										'free_item' => $free_item_id[$key],
										'free_item_uom' => $free_item_uom_id[$key],
										'discount_qty' => $free_item_qty[$key],
								);
							}else{
								$checkdata = array(
										'id'    => $details_id[$i],
										'sales' => $sales_no,
										'item' => $item[$i],
										'batch' => $batch[$i],
										'uom'   => $uom[$i],
										'rate'  => $rate[$i],
										'quantity' => $quantity[$i],
										'scheme_dtls' => $scheme_dtls[$i],
										'free_item' => '',
										'free_item_uom' => '',
										'discount_qty' => $discount[$i],
								);
							}
							array_push($DoArray,$checkdata);
						else:
							$checkdata = array(
									'id'    => $details_id[$i],
									'sales' => $sales_no,
									'item'  => $item[$i],
									'batch' => $batch[$i],
									'uom'   => $uom[$i],
									'rate'  => $rate[$i],
									'quantity' => '0',
									'scheme_dtls' => '0',
									'free_item' => '0',
									'free_item_uom' => '0',
									'discount_qty' => '0',
							);
							array_push($DontArray,$checkdata);
							array_push($zeroQtyItem,$item[$i]);
						endif;
						array_push($salesDtlsArray,$checkdata);
					endif;
				endfor;
				
				if($form['credit'] == 1 && $form['customer'] < 1):
					if(sizeof($DontArray) > 0):
						$this->flashMessenger()->addMessage("notice^ Credit Customer not selected And Uom or Rate or Quantity for some of the items are 0 . Please Check!");
					else:
						$this->flashMessenger()->addMessage("notice^ Credit Customer not selected. Please Check!");
					endif;
					return new ViewModel( array(
							'title' => 'Sales',
							'source_loc' => $source_loc,
							'customers' => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>8,'p.location'=>$this->_userloc)),
							'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
							'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
							'itemuomObj' => $this->getDefinedTable(Stock\ItemUomTable::class),
							'sales' =>  $salesArray,
							'sales_dtls' => $salesDtlsArray,
							'zeroQty' => $zeroQtyItem,
							'batchObj'	=> $this->getDefinedTable(Stock\BatchTable::class),
							'batchdltObj' => $this->getDefinedTable(Stock\BatchDetailsTable::class),
							'movingitemObj' => $this->getDefinedTable(Stock\MovingItemTable::class),
							'schemeObj' => $this->getDefinedTable(Sales\SchemeTable::class),
							'schemedtlsObj' => $this->getDefinedTable(Sales\SchemeDetailsTable::class),
					));
				else:
					if(sizeof($DontArray) > 0):
						$this->flashMessenger()->addMessage("notice^ Uom or Rate or Quantity for some of the items are 0. Please Check!");
						return new ViewModel( array(
								'title' => 'Sales',
								'source_loc' => $source_loc,
								'customers' => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>8,'p.location'=>$this->_userloc)),
								'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
								'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
								'itemuomObj' => $this->getDefinedTable(Stock\ItemUomTable::class),
								'sales' =>  $salesArray,
								'sales_dtls' => $salesDtlsArray,
								'zeroQty' => $zeroQtyItem,
								'batchObj'	=> $this->getDefinedTable(Stock\BatchTable::class),
								'batchdltObj' => $this->getDefinedTable(Stock\BatchDetailsTable::class),
								'movingitemObj' => $this->getDefinedTable(Stock\MovingItemTable::class),
								'schemeObj' => $this->getDefinedTable(Sales\SchemeTable::class),
								'schemedtlsObj' => $this->getDefinedTable(Sales\SchemeDetailsTable::class),
						));
					else:
						//echo 'Proceed';
						$tmp_SLNo = $location_prefix."SL".$machine_no.$date;
						$results = $this->getDefinedTable(Sales\SalesTable::class)->getMonthlySL($tmp_SLNo);
					
						if(sizeof($results) < 1 ):
							$next_serial = "0001";
						else:
							$sheet_no_list = array();
							foreach($results as $result):
								array_push($sheet_no_list, substr($result['sales_no'], 9));
							endforeach;
							$next_serial = max($sheet_no_list) + 1;
						endif;
						
						switch(strlen($next_serial)){
							case 1: $next_sl_serial = "000".$next_serial; break;
							case 2: $next_sl_serial = "00".$next_serial;  break;
							case 3: $next_sl_serial = "0".$next_serial;   break;
							default: $next_sl_serial = $next_serial;      break;
						}            			
						$sales_no = $tmp_SLNo.$next_sl_serial;
						//echo $form['draft_sales_id']; exit;
						if($form['draft_sales_id']){
							$data = array(
								'id'            => $form['draft_sales_id'],   
								'sales_no'   	=> $sales_no,
								'sales_date' 	=> $form['sales_date'],
								'location'   	=> $source_loc,
								'credit'     	=> $form['credit'],
								'customer'   	=> $customer,
								'customer_type' => $customer_type,
								'due_date'   	=> $due_date,
								'payment_type' 	=> $payment_type,
								'cheque_no'		=> $cheque_no,
								//'payment_amount'=> $form['total_amount'],
								//'received_amount'=> $received_amount,
								'status'        => '3',
								'transaction'   => '',
								'salesperson'   => $sales_person,
								'author'		=> $this->_author,
								'modified'		=> $this->_modified,
							);
						}else{
							$data = array(
									'sales_no'   	=> $sales_no,
									'sales_date' 	=> $form['sales_date'],
									'location'   	=> $source_loc,
									'credit'     	=> $form['credit'],
									'customer'   	=> $customer,
									'customer_type' => $customer_type,
									'due_date'   	=> $due_date,
									'payment_type' 	=> $payment_type,
									'cheque_no'		=> $cheque_no,
									//'payment_amount'=> $form['total_amount'],
									//'received_amount'=> $received_amount,
									'status'        => '3',
									'transaction'   => '',
									'salesperson'   => $sales_person,
									'author'		=> $this->_author,
									'created'		=> $this->_created,
									'modified'		=> $this->_modified,
							);
						}
						//echo "<pre>"; print_r($data); exit;
						$data = $this->_safedataObj->rteSafe($data);
						$this->_connection->beginTransaction(); //***Transaction begins here***//
						$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($data);
							
						if($sales_result):
							$item = $form['item'];
							$batch = $form['batch'];
							$uom = $form['uom'];
							$rate = $form['rate'];
							$quantity = $form['quantity'];
							$discount = $form['discount'];
							$scheme_dtls = $form['scheme_dtls'];                			
							$free_item_id = $form['free_item_id'];
							$free_item_uom_id = $form['free_item_uom_id'];
							$free_item_qty = $form['free_item_qty'];
							$sales_item = $form['sales_item'];
							$details_id   = $form['details_id'];
							$delete_rows = $this->getDefinedTable(Sales\SalesDetailsTable::class)->getNotIn($details_id, array('sales' => $form['draft_sales_no']));
							$total_amount = 0;
							if($form['draft_sales_id']){
								for($i=0; $i < sizeof($item); $i++):
									if(isset($item[$i]) && $item[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0):
										$basic_uom = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item[$i],'uom');
										if(($basic_uom == $uom[$i])){
											$basic_qty = $quantity[$i];
										}else{
											$conversion = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item' => $item[$i], 'uom' => $uom[$i]),'conversion');
											$basic_qty = $quantity[$i] * $conversion;
										}
										if(in_array($item[$i],$sales_item)){
											$key = array_search($item[$i],$sales_item);
											$sales_dtls_data = array(
													'id'    => $details_id[$i],
													'sales' => $sales_no,
													'item'  => $item[$i],
													'batch' => $batch[$i],
													'uom'   => $uom[$i],
													'rate'  => $rate[$i],
													'quantity' => $quantity[$i],
													'scheme_dtls' => $scheme_dtls[$i],
													'free_item' => $free_item_id[$key],
													'free_item_uom' => $free_item_uom_id[$key],
													'discount_qty' => $free_item_qty[$key],
													'basic_quantity' => $basic_qty,
													'author' => $this->_author,
													'modified' => $this->_modified,
											);
											$amt = $rate[$i] * $quantity[$i];
											$total_amount += $amt;
										}else{
											$sales_dtls_data = array(
													'id'    => $details_id[$i],
													'sales' => $sales_no,
													'item' => $item[$i],
													'batch' => $batch[$i],
													'uom'   => $uom[$i],
													'rate'  => $rate[$i],
													'quantity' => $quantity[$i],
													'scheme_dtls' => $scheme_dtls[$i],
													'free_item' => '',
													'free_item_uom' => '',
													'discount_qty' => $discount[$i],
													'basic_quantity' => $basic_qty,
													'author' => $this->_author,
													'modified' => $this->_modified,
											);
											$amt = $rate[$i] * $quantity[$i];
											$amt = $amt - $discount[$i];
											$total_amount += $amt;
										}
										//echo "<pre>"; print_r($sales_dtls_data);
										$sales_dtls_data = $this->_safedataObj->rteSafe($sales_dtls_data);
										$resultSalesDtl = $this->getDefinedTable(Sales\SalesDetailsTable::class)->save($sales_dtls_data);
										//echo "batch no".$batch[$i];
										if($batch[$i] > 0):
											$batch_details = $this->getDefinedTable(Stock\BatchDetailsTable::class)->get(array('batch'=>$batch[$i],'location'=>$source_loc));
											foreach($batch_details as $batch_detail);
											$act_quantity = $batch_detail['quantity'];
											if($free_item_id[$key] == $item[$i])
											{  
												$updated_qty = $act_quantity - ($basic_qty + $free_item_qty[$key]);  
											}else{ 
												$updated_qty = $act_quantity - $basic_qty; 
											}	
											$batch_data = array(
														'id' => $batch_detail['id'],
														'quantity' => $updated_qty,
											);
											$batch_data = $this->_safedataObj->rteSafe($batch_data);
											$this->getDefinedTable(Stock\BatchDetailsTable::class)->save($batch_data);
										else:
											$movingitems = $this->getDefinedTable(Stock\MovingItemTable::class)->get(array('item'=>$item[$i],'location'=>$source_loc));
											foreach($movingitems as $movingitem) { $act_quantity = $movingitem['quantity']; }
											$updated_qty = $act_quantity - $basic_qty; 
											$moving_data = array(
													'id' => $movingitem['id'],
													'quantity' => $updated_qty,
											);
											$moving_data = $this->_safedataObj->rteSafe($moving_data);
											$this->getDefinedTable(Stock\MovingItemTable::class)->save($moving_data);
										endif;   
									endif;
								endfor;
								foreach($delete_rows as $delete_row):
									//echo $delete_row['id'];
									$this->getDefinedTable(Sales\SalesDetailsTable::class)->remove($delete_row['id']);
								endforeach;
							}else{
								for($i=0; $i < sizeof($item); $i++):
									if(isset($item[$i]) && $item[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0):
										$basic_uom = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item[$i],'uom');
										if(($basic_uom == $uom[$i])){
											$basic_qty = $quantity[$i];
										}else{
											$conversion = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item' => $item[$i], 'uom' => $uom[$i]),'conversion');
											$basic_qty = $quantity[$i] * $conversion;
										}
										if(in_array($item[$i],$sales_item)){
											$key = array_search($item[$i],$sales_item);
											$sales_dtls_data = array(
													'sales' => $sales_no,
													'item'  => $item[$i],
													'batch' => $batch[$i],
													'uom'   => $uom[$i],
													'rate'  => $rate[$i],
													'quantity' => $quantity[$i],
													'scheme_dtls' => $scheme_dtls[$i],
													'free_item' => $free_item_id[$key],
													'free_item_uom' => $free_item_uom_id[$key],
													'discount_qty' => $free_item_qty[$key],
													'basic_quantity' => $basic_qty,
													'author' => $this->_author,
													'created' => $this->_created,
													'modified' => $this->_modified,
											);
											$amt = $rate[$i] * $quantity[$i];
											$total_amount += $amt;
										}else{
											$sales_dtls_data = array(
													'sales' => $sales_no,
													'item' => $item[$i],
													'batch' => $batch[$i],
													'uom'   => $uom[$i],
													'rate'  => $rate[$i],
													'quantity' => $quantity[$i],
													'scheme_dtls' => $scheme_dtls[$i],
													'free_item' => '',
													'free_item_uom' => '',
													'discount_qty' => $discount[$i],
													'basic_quantity' => $basic_qty,
													'author' => $this->_author,
													'created' => $this->_created,
													'modified' => $this->_modified,
											);
											$amt = $rate[$i] * $quantity[$i];
											$amt = $amt - $discount[$i];
											$total_amount += $amt;
										}
										//echo "<pre>"; print_r($sales_dtls_data);
										$sales_dtls_data = $this->_safedataObj->rteSafe($sales_dtls_data);
										$resultSalesDtl = $this->getDefinedTable(Sales\SalesDetailsTable::class)->save($sales_dtls_data);
										//echo "batch no".$batch[$i];
										if($batch[$i] > 0):
											$batch_details = $this->getDefinedTable(Stock\BatchDetailsTable::class)->get(array('batch'=>$batch[$i],'location'=>$source_loc));
											foreach($batch_details as $batch_detail);
											$act_quantity = $batch_detail['quantity'];
											if($free_item_id[$key] == $item[$i])
											{  
												$updated_qty = $act_quantity - ($basic_qty + $free_item_qty[$key]);  
											}else{ 
												$updated_qty = $act_quantity - $basic_qty; 
											}	
											$batch_data = array(
														'id' => $batch_detail['id'],
														'quantity' => $updated_qty,
											);
											$batch_data = $this->_safedataObj->rteSafe($batch_data);
											$this->getDefinedTable(Stock\BatchDetailsTable::class)->save($batch_data);
										else:
											$movingitems = $this->getDefinedTable(Stock\MovingItemTable::class)->get(array('item'=>$item[$i],'location'=>$source_loc));
											foreach($movingitems as $movingitem) { $act_quantity = $movingitem['quantity']; }
											$updated_qty = $act_quantity - $basic_qty; 
											$moving_data = array(
													'id' => $movingitem['id'],
													'quantity' => $updated_qty,
											);
											$moving_data = $this->_safedataObj->rteSafe($moving_data);
											$this->getDefinedTable(Stock\MovingItemTable::class)->save($moving_data);
										endif;   
									endif;
								endfor;
							}
						endif;   //end of $sales_result  
						
						if($resultSalesDtl){
							$received_amount = ($form['credit'] == 0)?$total_amount:'0.00';
							$final_data = array(
									'id' => $sales_result,
									'payment_amount' => $total_amount,
									'received_amount' => $received_amount,
							);
							$final_data = $this->_safedataObj->rteSafe($final_data);
							$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($final_data);
							
							$this->_connection->commit(); 
							$this->flashMessenger()->addMessage("success^ Sales ".$sales_no." successfully updated in server ");
						}else{
							$this->_connection->rollback(); 
							$this->flashMessenger()->addMessage("error^ Failed to save sales records");
						} //end of $resultSalesDtl
						
						if($form['print'] == 1):
							return $this->redirect()->toRoute('pos', array('action' =>'viewsales','id' => $sales_no));
						else:
							return $this->redirect()->toRoute('pos');
						endif;
						
					endif;
				endif;
			else: //Save as Draft
				$tmp_SLNo = $location_prefix."draft".$machine_no.$date;
				$results = $this->getDefinedTable(Sales\SalesTable::class)->getMonthlySL($tmp_SLNo);
				
				if(sizeof($results) < 1 ):
					$next_serial = "0001";
				else:
					$sheet_no_list = array();
					foreach($results as $result):
						array_push($sheet_no_list, substr($result['sales_no'], 12));
					endforeach;
					$next_serial = max($sheet_no_list) + 1;
				endif;
				switch(strlen($next_serial)){
					case 1: $next_sl_serial = "000".$next_serial; break;
					case 2: $next_sl_serial = "00".$next_serial;  break;
					case 3: $next_sl_serial = "0".$next_serial;   break;
					default: $next_sl_serial = $next_serial;      break;
				}
					
				$sales_no = $tmp_SLNo.$next_sl_serial;
				$received_amount = ($form['credit'] == 0)?$form['total_amount']:'0.000';
				if($form['draft_sales_id']){
					$data = array(
							'id'            => $form['draft_sales_id'],   
							'sales_no'   	=> $sales_no,
							'sales_date' 	=> $form['sales_date'],
							'location'   	=> $source_loc,
							'credit'     	=> $form['credit'],
							'customer'   	=> $customer,
							'customer_type' => $customer_type,
							'due_date'   	=> $due_date,
							'payment_type' 	=> $payment_type,
							'cheque_no'		=> $cheque_no,
							//'payment_amount'=> $form['total_amount'],
							//'received_amount'=> $received_amount,
							'status'        => '1',
							'transaction'   => '',
							'salesperson'   => $sales_person,
							'author'		=> $this->_author,
							'modified'		=> $this->_modified,
					);
				}else{
					$data = array(
							'sales_no'   	=> $sales_no,
							'sales_date' 	=> $form['sales_date'],
							'location'   	=> $source_loc,
							'credit'     	=> $form['credit'],
							'customer'   	=> $customer,
							'customer_type' => $customer_type,
							'due_date'   	=> $due_date,
							'payment_type' 	=> $payment_type,
							'cheque_no'		=> $cheque_no,
							//'payment_amount'=> $form['total_amount'],
							//'received_amount'=> $received_amount,
							'status'        => '1',
							'transaction'   => '',
							'salesperson' => $sales_person,
							'author'		=> $this->_author,
							'created'		=> $this->_created,
							'modified'		=> $this->_modified,
					);
				}
				//echo "<pre>"; print_r($data); exit;
				$record['sales'][0]= $data; // store sales
				$this->_connection->beginTransaction(); //***Transaction begins here***//
				$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($data);
				
				if($sales_result):
    				$item = $form['item'];
    				$batch = $form['batch'];
    				$uom = $form['uom'];
    				$rate = $form['rate'];
    				$quantity = $form['quantity'];
    				$discount = $form['discount'];
    				$scheme_dtls = $form['scheme_dtls'];
    					
    				$free_item_id = $form['free_item_id'];
    				$free_item_uom_id = $form['free_item_uom_id'];
    				$free_item_qty = $form['free_item_qty'];
    				$sales_item = $form['sales_item'];
    				
					$details_id   = $form['details_id'];
					$delete_rows = $this->getDefinedTable(Sales\SalesDetailsTable::class)->getNotIn($details_id, array('sales' => $form['draft_sales_no']));
					$total_amount = 0;
					if($form['draft_sales_id']){
						for($i=0; $i < sizeof($item); $i++):
							if(isset($item[$i]) && $item[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0):
								if(in_array($item[$i],$sales_item)){
									$key = array_search($item[$i],$sales_item);
									$sales_dtls_data = array(
									        'id'    => $details_id[$i],
											'sales' => $sales_no,
											'item' => $item[$i],
											'batch' => $batch[$i],
											'uom'   => $uom[$i],
											'rate'  => $rate[$i],
											'quantity' => $quantity[$i],
											'scheme_dtls' => $scheme_dtls[$i],
											'free_item' => $free_item_id[$key],
											'free_item_uom' => $free_item_uom_id[$key],
											'discount_qty' => $free_item_qty[$key],
											'author' => $this->_author,
											'modified' => $this->_modified,
									);
									$amt = $rate[$i] * $quantity[$i];
									$total_amount += $amt;
								}else{
									$sales_dtls_data = array(
											'id'    => $details_id[$i],
											'sales' => $sales_no,
											'item' => $item[$i],
											'batch' => $batch[$i],
											'uom'   => $uom[$i],
											'rate'  => $rate[$i],
											'quantity' => $quantity[$i],
											'scheme_dtls' => $scheme_dtls[$i],
											'free_item' => '',
											'free_item_uom' => '',
											'discount_qty' => $discount[$i],
											'author' => $this->_author,
											'modified' => $this->_modified,
									);
									$amt = $rate[$i] * $quantity[$i];
									$amt = $amt - $discount[$i];
									$total_amount += $amt;
								}
								$record['sl_dtls'][] = $sales_dtls_data; // store sales detail
								$resultSalesDtl = $this->getDefinedTable(Sales\SalesDetailsTable::class)->save($sales_dtls_data);
							endif;
						endfor;
						foreach($delete_rows as $delete_row):
							//echo $delete_row['id'];
							$this->getDefinedTable(Sales\SalesDetailsTable::class)->remove($delete_row['id']);
						endforeach;
					}else{
						for($i=0; $i < sizeof($item); $i++):
							if(isset($item[$i]) && $item[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0):
								//$amt = $rate[$i] * $quantity[$i];
								//$total_amount += $amt;
								if(in_array($item[$i],$sales_item)){
									$key = array_search($item[$i],$sales_item);
									$sales_dtls_data = array(
											'sales' => $sales_no,
											'item' => $item[$i],
											'batch' => $batch[$i],
											'uom'   => $uom[$i],
											'rate'  => $rate[$i],
											'quantity' => $quantity[$i],
											'scheme_dtls' => $scheme_dtls[$i],
											'free_item' => $free_item_id[$key],
											'free_item_uom' => $free_item_uom_id[$key],
											'discount_qty' => $free_item_qty[$key],
											'author' => $this->_author,
											'created' => $this->_created,
											'modified' => $this->_modified,
									);
									//echo "<pre>"; print_r($sales_dtls);
									$amt = $rate[$i] * $quantity[$i];
									$total_amount += $amt;
								}else{
									$sales_dtls_data = array(
											'sales' => $sales_no,
											'item' => $item[$i],
											'batch' => $batch[$i],
											'uom'   => $uom[$i],
											'rate'  => $rate[$i],
											'quantity' => $quantity[$i],
											'scheme_dtls' => $scheme_dtls[$i],
											'free_item' => '',
											'free_item_uom' => '',
											'discount_qty' => $discount[$i],
											'author' => $this->_author,
											'created' => $this->_created,
											'modified' => $this->_modified,
									);
									//echo "<pre>"; print_r($sales_dtls_data);
									$amt = $rate[$i] * $quantity[$i];
									$amt = $amt - $discount[$i];
									$total_amount += $amt;
								}
								$record['sl_dtls'][] = $sales_dtls_data; // store sales detail
								$resultSalesDtl = $this->getDefinedTable(Sales\SalesDetailsTable::class)->save($sales_dtls_data);
							endif;
						endfor;
					}
					
    				if($resultSalesDtl){
						$received_amount = ($form['credit'] == 0)?$total_amount:'0.00';
						$final_data = array(
								'id' => $sales_result,
								'payment_amount' => $total_amount,
								'received_amount' => $received_amount,
						);
						$final_data = $this->_safedataObj->rteSafe($final_data);
						$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($final_data);
						$this->_connection->commit(); // commit transaction on success
						if($msg == '2'){
							$this->flashMessenger()->addMessage("error^ Sales Person has no Credit Authority! Saved as Draft with Sales No. :". $sales_no);
						}else if ($msg == '1'){
							$this->flashMessenger()->addMessage("error^ Credit Authority Doesn't allow this sale. Go to higher Sales Authority! Saved as Draft with Sales No. :". $sales_no);
						}else{
							$this->flashMessenger()->addMessage("success^ Draft Sales successfull with Sales No. :". $sales_no);
						}
						return $this->redirect()->toRoute('pos');
					}else{
						return $this->redirect()->toRoute('pos',array('action'=>'index','id'=>$sales_no));
						$this->_connection->rollback(); // rollback transaction over failure
					}
				endif;
			endif;   //end of Status
        endif; //end of POST
		$admin_locs = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'location');
        $admin_loc_array = explode(',',$admin_locs);
        $assigned_act = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'name');//assigned_activity
		$assigned_act_array = explode(',',$assigned_act);
		return new ViewModel( array(
				'title' => 'Sales',
				'source_loc' => $source_loc,
				'customers' => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>8,'p.location'=>$admin_loc_array)),
				'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
				'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
				'itemuomObj' => $this->getDefinedTable(Stock\ItemUomTable::class),
				'sales' => $sales,
				'sales_dtls' => $sales_dtls,
				'batchObj'	=> $this->getDefinedTable(Stock\BatchTable::class),
				'batchdltObj' => $this->getDefinedTable(Stock\BatchDetailsTable::class),
				'movingitemObj' => $this->getDefinedTable(Stock\MovingItemTable::class),
				'schemeObj' => $this->getDefinedTable(Sales\SchemeTable::class),
				'schemedtlsObj' => $this->getDefinedTable(Sales\SchemeDetailsTable::class),
				'p_typeObj' => $this->getDefinedTable(Accounts\PartyTypeTable::class),
				'assigned_act_array' => $assigned_act_array,
		));
	}
	/**
	 * getitem action
	 * On Change Of Item 
	 */
	public function getitemAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		$item_id = $form['item_id'];
		$dated = $form['sales_date'];
		//$item_id = 1043;
		$source_loc = $form['location']; 
		
		$selected_item = $this->getDefinedTable(Stock\ItemTable::class)->get($item_id);
		
		/***** Select UOM Options *****/
		$itemuoms = $this->getDefinedTable("Stock\ItemUomTable")->get(array('ui.item'=>$item_id));
		$select_uom .="<option value=''></option>";
		foreach($selected_item as $item):
			$select_uom .="<option value='".$item['st_uom_id']."'>".$item['st_uom_code']."</option>";
		endforeach;
		foreach($itemuoms as $itemuom):
			$select_uom .="<option value='".$itemuom['uom_id']."'>".$itemuom['uom_code']."</option>";
		endforeach;
		
		foreach($selected_item as $item);
		$item_valuation = $item['valuation'];
		
		$batchObj = $this->getDefinedTable(Stock\BatchTable::class);
		if($item_valuation == 1)://Wt Movining Average/Food Grain
			$batch = "<option value='0'>N/A</option>";
			$movingitemObj = $this->getDefinedTable("Stock\MovingItemTable");
			
			$batch_uom = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'uom');
			$stock_qty = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'quantity');
			//if($dated == date('Y-m-d')){
				//$rate = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'selling_price');
			//}else{
			$rate = $this->getDefinedTable("Sales\MovingItemSpTable")->getRateColumn(array('m.item'=>$item_id,'bd.location'=>$source_loc),$dated);

			//}
			echo json_encode(array(
					'batch' => $batch,
					'uom' => $select_uom,
					'batch_uom' => $batch_uom,
					'rate' => $rate,
					'stock_qty' => $stock_qty,
			));
		else: //$item_valuation == 0/FIFO/Agency
			$batchs = $batchObj->getSalesBatch(array('b.item'=>$item_id,'d.location'=>$source_loc));
			$select_batch .="<option value=''></option>";
			foreach($batchs as $batch):
				$select_batch .="<option value='".$batch['id']."'>".$batch['batch']."</option>";
			endforeach;
			//$max_batch_id = $batchObj->getMax('id',array('item'=>$item_id));
			$max_batch_id = $batchObj->getMaxbatch('b.id',array('b.item'=>$item_id,'d.location'=>$source_loc));
			$batch_uom = $batchObj->getColumn($max_batch_id,'uom');
			//Check batch is revise or not 
			$margin_adjust_batchdtls = $this->getDefinedTable('Stock\MarginAdjustTable')->getSaleMABatch(array('batch'=>$max_batch_id,'mab.location'=>$source_loc),$dated);
			if(sizeof($margin_adjust_batchdtls) > 0):
			    foreach($margin_adjust_batchdtls as $margin_adjust_batchdtl);
				$rate = $margin_adjust_batchdtl['selling_price'];
			else:
			    $rate = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$max_batch_id,'location'=>$source_loc),'selling_price');
			endif;
			$stock_qty = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$max_batch_id,'location'=>$source_loc),'quantity');
			echo json_encode(array(
					'batch' => $select_batch,
					'uom' => $select_uom,
					'batch_uom' => $batch_uom,
					'latest_batch' => $max_batch_id,
					'rate' => $rate,
					'stock_qty' => $stock_qty,
			));
		endif;
		exit;
	}
	
	/**
	 * get item details by barcode
	 * On Change Of Barcode
	 */
	public function getitemdetailsAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		$barcode = $form['barcode'];
		$dated = $form['sales_date'];

		foreach($selected_item as $item);
		$item_valuation = $item['valuation'];
		$batchObj = $this->getDefinedTable(Stock\BatchTable::class);
		if($item_valuation == 1)://Wt Movining Average/Food Grain
			$item_id = $this->getDefinedTable(Stock\ItemTable::class)->getColumn(array('barcode'=>$barcode),'id');
		else: //$item_valuation == 0/FIFO/Agency
			$item_id = $batchObj->getColumn(array('barcode'=>$barcode),'item');
		endif;
	
		$source_loc = $form['location']; 
		
		$selected_item = $this->getDefinedTable(Stock\ItemTable::class)->get($item_id);
		foreach($selected_item as $item):		  
			$select_item .="<option value='".$item['id']."'>".$item['code']."</option>";
		endforeach;
		/***** Select UOM Options *****/
		$itemuoms = $this->getDefinedTable("Stock\ItemUomTable")->get(array('ui.item'=>$item_id));
		$select_uom .="<option value=''></option>";
		foreach($selected_item as $item):
			$select_uom .="<option value='".$item['st_uom_id']."'>".$item['st_uom_code']."</option>";
		endforeach;
		foreach($itemuoms as $itemuom):
			$select_uom .="<option value='".$itemuom['uom_id']."'>".$itemuom['uom_code']."</option>";
		endforeach;
		
		if($item_valuation == 1)://Wt Movining Average/Food Grain
			$batch = "<option value=''>N/A</option>";
			$movingitemObj = $this->getDefinedTable("Stock\MovingItemTable");
			
			$batch_uom = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'uom');
			$rate = $this->getDefinedTable("Stock\MovingItemSpTable")->getRateColumn(array('m.item'=>$item_id,'bd.location'=>$source_loc),$dated);
			//$rate = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'selling_price');
			$stock_qty = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'quantity');
			echo json_encode(array(
					'item' => $select_item,
					'batch' => $batch,
					'uom' => $select_uom,
					'batch_uom' => $batch_uom,
					'rate' => $rate,
					'stock_qty' => $stock_qty,
			));
		else: //$item_valuation == 0/FIFO/Agency
			$batchs = $batchObj->getSalesBatch(array('b.item'=>$item_id,'d.location'=>$source_loc));
			$select_batch .="<option value=''></option>";
			foreach($batchs as $batch):
				$select_batch .="<option value='".$batch['id']."'>".$batch['batch']."</option>";
			endforeach;
			$max_batch_id = $batchObj->getMax(array('item'=>$item_id),'id');
			$batch_uom = $batchObj->getColumn($max_batch_id,'uom');
			$rate = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$max_batch_id,'location'=>$source_loc),'selling_price');
			$stock_qty = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$max_batch_id,'location'=>$source_loc),'quantity');
			echo json_encode(array(
					'item' => $select_item,
					'batch' => $select_batch,
					'uom' => $select_uom,
					'batch_uom' => $batch_uom,
					'latest_batch' => $max_batch_id,
					'rate' => $rate,
					'stock_qty' => $stock_qty,
			));
		endif;
		exit;
	}
	/**
	 * getdiscount Action
	 */
	public function getdiscountAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		
		$item_id = $form['item_id'];
		$batch_id = $form['batch_id'];
		$uom_id = $form['uom_id'];
		$quantity = $form['quantity'];
		$rate = $form['rate'];
		$sales_date = $form['sales_date'];
		
		/*$item_id = 316;
		$batch_id = 1;
		$uom_id = 55;
		$quantity = 2;
		$rate = 2916;*/
		/*
		echo "Selected Item ID: ".$item_id."<br>";
		echo "Selected Batch ID: ".$batch_id."<br>";
		echo "Selected UOM ID: ". $uom_id."<br>";
		echo "Given Quantity : ".$quantity."<br>";
		echo "Given Rate : ".$rate."<br>";
		echo "<hr>";*/
		
		$source_loc = $form['location']; 
		
		$selected_item = $this->getDefinedTable(Stock\ItemTable::class)->get($item_id);
		//echo "<pre>"; print_r($selected_item);exit;
		foreach($selected_item as $item);
		$item_valuation = $item['valuation'];
		//echo $item_valuation;
		$basic_unit = $item['uom'];
		//echo "Basic Unit = ".$basic_unit."<br>";
		$conversion = (int)$this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$uom_id),'conversion');
		$conversion = ($conversion == 0)?"1":$conversion;
		
		//echo "Selected Item Uom conversion = ".$conversion."<br>";
		$basic_quantity = ($uom_id==$basic_unit)?$quantity:$quantity * $conversion;
		$basic_rate = ($uom_id == $basic_unit)?$rate:$rate / $conversion;
	    
		//echo "Basic of the Given Quantity = ".$basic_quantity."<br>";
		//echo "Basic of the Given Rate = ".$basic_rate."<br>";
		//echo "<hr>";

		$item_schemes = $this->getDefinedTable(Sales\SchemeTable::class)->getDiscount(array('item'=>$item_id,'status'=>'3'),$sales_date);
		//echo "<pre>"; print_r($item_schemes);exit;
		if(sizeof($item_schemes)>0):
		$scheme_arr = array();
		foreach($item_schemes as $item_scheme):
			$scheme_id = $item_scheme['id'];
			$scheme_type = $item_scheme['scheme_type'];
			$scheme_actual_rate = $this->getDefinedTable(Sales\SchemeTypeTable::class)->getColumn($scheme_type,'type');
			//echo "Scheme actual/rate : ".$scheme_actual_rate."<br>"; 
			//echo "Scheme_id : ".$scheme_id."<br>";
			//echo "Scheme Type : ".$scheme_type."<br>";
			//echo "<hr>";
			if($scheme_id>0):
				if($item_valuation == 0): //FIFO
					$scheme_batch = $this->getDefinedTable(Sales\SchemeBatchTable::class)->get(array('scheme'=>$scheme_id,'batch'=>array('-1',$batch_id),'location'=>array('-1',$source_loc)));
				else: //Wt Moving Avg
					$scheme_batch = $this->getDefinedTable(Sales\SchemeBatchTable::class)->get(array('scheme'=>$scheme_id,'location'=>array('-1',$source_loc)));
				endif;
				//echo "<pre>"; print_r($scheme_batch);
				if(sizeof($scheme_batch)>0):
					$scheme_details = $this->getDefinedTable(Sales\SchemeDetailsTable::class)->get(array('scheme'=>$scheme_id));
					//echo "<pre>"; print_r($scheme_details);
					switch($scheme_type){
						case 1://Free Item
							foreach($scheme_details as $scheme_detail):
								//echo "<pre>"; print_r($scheme_detail);
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_slab = (int)$this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_slab = ($conversion_slab == 0)?"1":$conversion_slab;
								//echo "Conversion of the Selected Scheme UOM : ".$conversion_slab."<br>";
								$basic_qty_slab1 = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['qty_slab1']:$scheme_detail['qty_slab1']*$conversion_slab;
								//taking care of above in qty_slab2
								$quant = ($scheme_detail['uom']==$basic_unit)?$basic_quantity:$basic_quantity/$conversion;
								$qty_slab2 = ($scheme_detail['qty_slab2'] == '-1')?$quant:$scheme_detail['qty_slab2'];
								$basic_qty_slab2 = ($scheme_detail['uom']==$basic_unit)?$qty_slab2:$qty_slab2*$conversion_slab;
								//echo "Slab 1 = ".$basic_qty_slab1."<br>";
								//echo "Slab 2 = ".$basic_qty_slab2."<br>";
								
								if($basic_quantity>=$basic_qty_slab1 && $basic_quantity<=$basic_qty_slab2):
									//echo $scheme_detail['id'];
									$conversion_free = (int)$this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$scheme_detail['free_item'],'uom'=>$scheme_detail['free_item_uom']),'conversion');
									$conversion_free = ($conversion_free == 0)?"1":$conversion_free;
									$basic_discount_qty = ($scheme_detail['free_item_uom']==$basic_unit)?$scheme_detail['discount_qty']:$scheme_detail['discount_qty']*$conversion_free;
									if($scheme_actual_rate == 1): //Actual
										$figure = $basic_quantity/ $conversion_slab;
										$qty = $basic_discount_qty  * $figure;
										//echo "Scheme is Actual.<br>";
									else: //Rate 
										$qty = $basic_discount_qty;
										//echo "Scheme id Rate.<br>";
									endif;
									//$qty = ($scheme_detail['uom'] == $scheme_detail['free_item_uom'])?$qty:$qty/$conversion_slab;
									$qty = ($scheme_detail['free_item_uom']==$basic_unit)?$qty:$qty/$conversion_free;
									//echo "Free Item Quantity :".$qty."<br><br>";
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								
								$free_item = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($scheme_detail['free_item'],'code');
								$free_item_uom = $this->getDefinedTable("Stock\UomTable")->getColumn($scheme_detail['free_item_uom'],'code');
								$item = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item_id,'code');
								
								$free_item_id = $scheme_detail['free_item'];
								$free_item_uom_id = $scheme_detail['free_item_uom'];
								$free_item_qty = $qty;
								if($free_item_qty > 0):
									$discount = "<tr>
													<td><input type='hidden' name='free_item_id[]' id='free_item_id' value='$free_item_id'/>".$free_item."</td>
													<td><input type='hidden' name='free_item_uom_id[]' id='free_item_uom_id' value='$free_item_uom_id'/>".$free_item_uom."</td>
													<td><input type='hidden' name='free_item_qty[]' id='free_item_qty' value='$free_item_qty'/>".$qty."</td>
													<td><input type='hidden' name='sales_item[]' id='sales_item' value='$item_id'/>".$item."</td>
												</tr>";
									$scheme_type = '1';
									$scheme_dtls = $scheme_detail_id;
								endif;
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
						case 2://Cash Discount
							foreach($scheme_details as $scheme_detail):
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_slab = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_slab = ($conversion_slab == 0)?"1":$conversion_slab;
								//echo "Conversion of the Selected Scheme UOM : ".$conversion_slab."<br>"; 
								$basic_qty_slab1 = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['qty_slab1']:$scheme_detail['qty_slab1']*$conversion_slab;
								//taking care of above in qty_slab2
								$quant = ($scheme_detail['uom']==$basic_unit)?$basic_quantity:$basic_quantity/$conversion;
								$qty_slab2 = ($scheme_detail['qty_slab2'] == '-1')?$quant:$scheme_detail['qty_slab2'];
								$basic_qty_slab2 = ($scheme_detail['uom']==$basic_unit)?$qty_slab2:$qty_slab2*$conversion_slab;
								//echo "Slab 1 = ".$basic_qty_slab1."<br>";
								//echo "Slab 2 = ".$basic_qty_slab2."<br>";
								//echo $scheme_detail['discount_qty']."<br>";
								if($basic_quantity>=$basic_qty_slab1 && $basic_quantity<=$basic_qty_slab2):
									if($scheme_actual_rate == 1): //Actual
                                                                                ///$disc = $scheme_detail['discount_qty'];
										$figure = $basic_quantity/ $conversion_slab;
										$disc = $scheme_detail['discount_qty'] * $figure;
										//echo "Scheme is Actual.<br>";
									else: //Rate 
										$disc = $scheme_detail['discount_qty'];// * $basic_quantity
										//$disc = ($scheme_detail['uom']==$basic_unit)?$disc:$disc/$conversion_slab;
										//echo "Scheme is Rate.<br>";
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								$discount = $disc;
								$scheme_type = '2';
								$scheme_dtls = $scheme_detail_id;
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
						case 3://Percent Discount
							foreach($scheme_details as $scheme_detail):
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_slab = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_slab = ($conversion_slab == 0)?"1":$conversion_slab;
								//echo "Conversion of the Selected Scheme UOM : ".$conversion_slab."<br>"; 
								$basic_qty_slab1 = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['qty_slab1']:$scheme_detail['qty_slab1']*$conversion_slab;
								//taking care of above in qty_slab2
								$quant = ($scheme_detail['uom']==$basic_unit)?$basic_quantity:$basic_quantity/$conversion;
								$qty_slab2 = ($scheme_detail['qty_slab2'] == '-1')?$quant:$scheme_detail['qty_slab2'];
								$basic_qty_slab2 = ($scheme_detail['uom']==$basic_unit)?$qty_slab2:$qty_slab2*$conversion_slab;
								
								//echo "Slab 1 = ".$basic_qty_slab1."<br>";
								//echo "Slab 2 = ".$basic_qty_slab2."<br>";
								if($basic_quantity>=$basic_qty_slab1 && $basic_quantity<=$basic_qty_slab2):
									if($scheme_actual_rate == 1): //Actual
										$Actual_amount = $conversion_slab * $basic_rate;
										$figure = $basic_quantity / $conversion_slab;
										$disc = $Actual_amount * ($scheme_detail['discount_qty']/100) * $figure;
										//echo "Scheme is Actual.<br>";
										//echo "Actual Amount = ".$Actual_amount."<br>";
										//echo "Discount = ".$disc."<br>";
									else: //Rate 
										$Actual_amount = $basic_quantity * $basic_rate;
										$disc = $Actual_amount * ($scheme_detail['discount_qty']/100);
										//echo "Scheme is Rate<br>";
										//echo "Actual Amount = ".$Actual_amount."<br>";
										//echo "Discount = ".$disc."<br>";
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								$discount = $disc;
								$scheme_type = '3';
								$scheme_dtls = $scheme_detail_id;
								//echo "<br>";
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
						case 4://Actual Free Item
							foreach($scheme_details as $scheme_detail):
								//echo "<pre>"; print_r($scheme_detail);
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_slab = (int)$this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_slab = ($conversion_slab == 0)?"1":$conversion_slab;
								//echo "Conversion of the Selected Scheme UOM : ".$conversion_slab."<br>";
								$basic_qty_slab1 = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['qty_slab1']:$scheme_detail['qty_slab1']*$conversion_slab;
								//taking care of above in qty_slab2
								$quant = ($scheme_detail['uom']==$basic_unit)?$basic_quantity:$basic_quantity/$conversion;
								$qty_slab2 = ($scheme_detail['qty_slab2'] == '-1')?$quant:$scheme_detail['qty_slab2'];
								$basic_qty_slab2 = ($scheme_detail['uom']==$basic_unit)?$qty_slab2:$qty_slab2*$conversion_slab;
								//echo "Slab 1 = ".$basic_qty_slab1."<br>";
								//echo "Slab 2 = ".$basic_qty_slab2."<br>";
								
								$conversion_free = (int)$this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$scheme_detail['free_item'],'uom'=>$scheme_detail['free_item_uom']),'conversion');
								$conversion_free = ($conversion_free == 0)?"1":$conversion_free;
								$basic_discount_qty = ($scheme_detail['free_item_uom']==$basic_unit)?$scheme_detail['discount_qty']:$scheme_detail['discount_qty']*$conversion_free;
								if($basic_quantity>=$basic_qty_slab1 && $basic_quantity<=$basic_qty_slab2):
									if($scheme_actual_rate == 2):
										$qty = $basic_discount_qty;
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								
								$free_item = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($scheme_detail['free_item'],'code');
								$item = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item_id,'code'); 
								$free_uom_id = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item_id,'uom');
								$free_item_uom = $this->getDefinedTable("Stock\UomTable")->getColumn($free_uom_id,'code');								
								$free_item_id = $scheme_detail['free_item'];
								$free_item_qty = $qty;
								if($free_item_qty > 0):
									$discount = "<tr>
													<td><input type='hidden' name='free_item_id[]' id='free_item_id' value='$free_item_id'/>".$free_item."</td>
													<td><input type='hidden' name='free_item_uom_id[]' id='free_item_uom_id' value='$free_uom_id'/>".$free_item_uom."</td>
													<td><input type='hidden' name='free_item_qty[]' id='free_item_qty' value='$free_item_qty'/>".$qty."</td>
													<td><input type='hidden' name='sales_item[]' id='sales_item' value='$item_id'/>".$item."</td>
												</tr>";
									$scheme_type = '4';
									$scheme_dtls = $scheme_detail_id;
								endif;
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
						case 5://Actual Cash Discount
							foreach($scheme_details as $scheme_detail):
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_slab = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_slab = ($conversion_slab == 0)?"1":$conversion_slab;
								//echo "Conversion of the Selected Scheme UOM : ".$conversion_slab."<br>"; 
								$basic_qty_slab1 = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['qty_slab1']:$scheme_detail['qty_slab1']*$conversion_slab;
								//taking care of above in qty_slab2
								$quant = ($scheme_detail['uom']==$basic_unit)?$basic_quantity:$basic_quantity/$conversion;
								$qty_slab2 = ($scheme_detail['qty_slab2'] == '-1')?$quant:$scheme_detail['qty_slab2'];
								$basic_qty_slab2 = ($scheme_detail['uom']==$basic_unit)?$qty_slab2:$qty_slab2*$conversion_slab;
								//echo "Slab 1 = ".$basic_qty_slab1."<br>";
								//echo "Slab 2 = ".$basic_qty_slab2."<br>";
								//echo $scheme_detail['discount_qty']."<br>";
								if($basic_quantity>=$basic_qty_slab1 && $basic_quantity<=$basic_qty_slab2):
									if($scheme_actual_rate == 2): //Actual
										$figure = floor($basic_quantity/$basic_qty_slab1);
										$disc = $figure * $scheme_detail['discount_qty'];
										//echo "Multiplier = ".$figure."<br>";
										//echo "Discount = ".$disc."<br>";
									else: //Rate 
										$disc = $scheme_detail['discount_qty'] * $basic_quantity;
										//echo "Discount :".$disc."<br><br>";
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								$discount = $disc;
								$scheme_type = '5';
								$scheme_dtls = $scheme_detail_id;
								//echo "<br>";
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;	
						case 6://Actual Percent Discount
							foreach($scheme_details as $scheme_detail):
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_slab = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_slab = ($conversion_slab == 0)?"1":$conversion_slab;
								//echo "Conversion of the Selected Scheme UOM : ".$conversion_slab."<br>"; 
								$basic_qty_slab1 = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['qty_slab1']:$scheme_detail['qty_slab1']*$conversion_slab;
								//taking care of above in qty_slab2
								$quant = ($scheme_detail['uom']==$basic_unit)?$basic_quantity:$basic_quantity/$conversion;
								$qty_slab2 = ($scheme_detail['qty_slab2'] == '-1')?$quant:$scheme_detail['qty_slab2'];
								$basic_qty_slab2 = ($scheme_detail['uom']==$basic_unit)?$qty_slab2:$qty_slab2*$conversion_slab;
								
								//echo "Slab 1 = ".$basic_qty_slab1."<br>";
								//echo "Slab 2 = ".$basic_qty_slab2."<br>";
								if($basic_quantity>=$basic_qty_slab1 && $basic_quantity<=$basic_qty_slab2):
									if($scheme_actual_rate == 2): //Actual
										$Actual_amount = floor($basic_qty_slab1 * $basic_rate);
										$disc = $Actual_amount * ($scheme_detail['discount_qty']/100);
										//echo "Scheme is Actual.<br>";
										//echo "Actual Amount = ".$Actual_amount."<br>";
										//echo "Discount = ".$disc."<br>";
									else: //Rate 
										$Actual_amount = $basic_quantity * $basic_rate;
										$disc = $Actual_amount * ($scheme_detail['discount_qty']/100);
										//echo "Scheme is Rate<br>";
										//echo "Actual Amount = ".$Actual_amount."<br>";
										//echo "Discount = ".$disc."<br>";
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								$discount = $disc;
								$scheme_type = '6';
								$scheme_dtls = $scheme_detail_id;
								//echo "<br>";
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;	
						case 7://Unit Item
							foreach($scheme_details as $scheme_detail):
								//echo "<pre>"; print_r($scheme_detail);
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_unit_qty = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_unit_qty = ($conversion_unit_qty == 0)?"1":$conversion_unit_qty;
								//echo "Conversion of Unit Qty: ".$conversion_unit_qty."<br>";
								
								$basic_unit_qty = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['unit_quantity']:$scheme_detail['unit_quantity']*$conversion_unit_qty;
								//echo "Basic Unit Qty : ".$basic_unit_qty."<br>";
								
								$conversion_free = (int)$this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$scheme_detail['free_item'],'uom'=>$scheme_detail['free_item_uom']),'conversion');
								$conversion_free = ($conversion_free == 0)?"1":$conversion_free;
								//echo "Conversion of Free Item: ".$conversion_free."<br>";
								
								$basic_discount_qty = ($scheme_detail['free_item_uom']==$basic_unit)?$scheme_detail['discount_qty']:$scheme_detail['discount_qty']*$conversion_free;
								//echo "Basic Discount Qty : ".$basic_discount_qty."<br>";
								
								if($basic_quantity>=$basic_unit_qty):
									//echo $scheme_detail['id'];
									if($scheme_actual_rate == 0): //Actual
										$figure = floor($basic_quantity/$basic_unit_qty);
										$qty = $basic_discount_qty * $figure;
										//echo "Free Item Quantity :".$qty."<br><br>";
									else: //Rate 
										$qty = $basic_discount_qty * $basic_quantity;
									endif;
									$qty = ($scheme_detail['free_item_uom']==$basic_unit)?$qty:$qty/$conversion_free;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
									
								
								$free_item = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($scheme_detail['free_item'],'code');
								$free_item_uom = $this->getDefinedTable("Stock\UomTable")->getColumn($scheme_detail['free_item_uom'],'code');
								$item = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item_id,'code');
								
								$free_item_id = $scheme_detail['free_item'];
								$free_item_uom_id = $scheme_detail['free_item_uom'];
								$free_item_qty = $qty;
								if($free_item_qty > 0):
									$discount = "<tr>
													<td><input type='hidden' name='free_item_id[]' id='free_item_id' value='$free_item_id'/>".$free_item."</td>
													<td><input type='hidden' name='free_item_uom_id[]' id='free_item_uom_id' value='$free_item_uom_id'/>".$free_item_uom."</td>
													<td><input type='hidden' name='free_item_qty[]' id='free_item_qty' value='$free_item_qty'/>".$qty."</td>
													<td><input type='hidden' name='sales_item[]' id='sales_item' value='$item_id'/>".$item."</td>
												</tr>";
									$scheme_type = '7';
									$scheme_dtls = $scheme_detail_id;
								endif;
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
						case 8://Unit Cash
							foreach($scheme_details as $scheme_detail):
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_unit_qty = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_unit_qty = ($conversion_unit_qty == 0)?"1":$conversion_unit_qty;
								//echo "Conversion of Unit Qty: ".$conversion_unit_qty."<br>";
								$basic_unit_qty = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['unit_quantity']:$scheme_detail['unit_quantity']*$conversion_unit_qty;
								//echo "Basic Discount Qty : ".$basic_unit_qty."<br>";
								if($basic_quantity>=$basic_unit_qty):
									$conversion_free = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
									$conversion_free = ($conversion_free == 0)?"1":$conversion_free;
									//echo "Conversion of Free Item: ".$conversion_free."<br>";
									if($scheme_actual_rate == 0): //Actual
										$figure = floor($basic_quantity/$basic_unit_qty);
										$disc = $figure * $scheme_detail['discount_qty'];
										//echo "Multiplier = ".$figure."<br>";
										//echo "Discount = ".$disc."<br>";
									else: //Rate 
										$disc = $scheme_detail['discount_qty'] * $basic_quantity;
										//echo "Discount :".$disc."<br><br>";
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								$discount = $disc;
								$scheme_type = '8';
								$scheme_dtls = $scheme_detail_id;
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
						case 9://Unit Percent
							foreach($scheme_details as $scheme_detail):
								//echo "Scheme UOM = ".$scheme_detail['uom']."<br>";
								$conversion_unit_qty = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item'=>$item_id,'uom'=>$scheme_detail['uom']),'conversion');
								$conversion_unit_qty = ($conversion_unit_qty == 0)?"1":$conversion_unit_qty;
								//echo "Conversion of Unit Qty: ".$conversion_unit_qty."<br>";
								$basic_unit_qty = ($scheme_detail['uom']==$basic_unit)?$scheme_detail['unit_quantity']:$scheme_detail['unit_quantity']*$conversion_unit_qty;
								//echo "Basic Discount Qty : ".$basic_unit_qty."<br>";
								if($basic_quantity>=$basic_unit_qty):
									if($scheme_actual_rate == 0): //Actual
										$figure = floor($basic_quantity/$basic_unit_qty);
										$unit_qty = $figure * $basic_unit_qty;
										$disc = $unit_qty * $basic_rate * $scheme_detail['discount_qty']/100;
										//echo "Multiplier = ".$figure."<br>";
										//echo "Unit Qty = ".$unit_qty."<br>";
										//echo "Discount = ".$disc."<br>";
									else: //Rate 
										$disc = $basic_quantity * $basic_rate * $scheme_detail['discount_qty']/100;
										//echo "Discount = ".$disc."<br>";
									endif;
									$scheme_detail_id = $scheme_detail['id'];
								endif;
								$discount = $disc;
								$scheme_type = '9';
								$scheme_dtls = $scheme_detail_id;
							endforeach;
							$record = array(
									'scheme_type' => $scheme_type,
									'discount' => $discount,
									'scheme_dtls' => $scheme_dtls,
							);
							array_push($scheme_arr,$record);
							break;
					}
                                else:
					$scheme_arr = array(array(
									'scheme_type' => '0',
									'discount' => '0.00',
					));
				endif;
			endif;
		endforeach;
		echo json_encode(array(
					'scheme_dtls' => $scheme_arr,
		));
		else:  //no scheme
			echo json_encode(array(
				'scheme_dtls' => array(array('scheme_type' => '0','discount' => "0.00"))
			));
		endif;
		exit;
	}
	/**
	 * On change of Batch
	 */
	 public function getbatchchangeAction()
	{
		$this->init();
		$form = $this->getRequest()->getPost();
		
		$source_loc = $form['location']; 
		
		$batch_id = $form['batch_id'];	
		
		$batchObj = $this->getDefinedTable(Stock\BatchTable::class);
		
		//$batch_uom = $batchObj->getColumn($batcha_id,'uom');
                $margin_adjust_batchdtls = $this->getDefinedTable('Stock\MarginAdjustTable')->getSMABatch(array('batch'=>$batch_id,'mab.location'=>$source_loc));
		if(sizeof($margin_adjust_batchdtls) > 0):
			foreach($margin_adjust_batchdtls as $margin_adjust_batchdtl);
			$rate = $margin_adjust_batchdtl['selling_price'];
		else:
		    $rate = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$batch_id,'location'=>$source_loc),'selling_price');
		endif;
                $batch_uom = $batchObj->getColumn($batch_id,'uom');
		$stock_qty = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$batch_id,'location'=>$source_loc),'quantity');
		
		echo json_encode(array(
				'batch_uom' => $batch_uom,
				'rate' => $rate,
				'stock_qty' => $stock_qty,
		));
		exit;
	}
	/**
	 * On change of UOM
	 */
	 public function getuomchangeAction()
	{
		$this->init();
		$form = $this->getRequest()->getPost();
		
		$source_loc = $form['location'];
		
		$item_id = $form['item_id'];
		$batch_id = $form['batch_id'];
		$uom_id = $form['uom_id'];
		$dated = $form['sales_date'];
		
		/*$item_id = 1053;
		$batch_id = 7;
		$uom_id = 19;*/
		
		//basic unit of the item
		$basic_uom = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item_id,'uom');
		//echo "basic uom = ".$basic_uom."<br>";
		//echo "selected uom = ".$uom_id."<br>";
		
		//selected uom converion
		$selected_uom_conversion = $this->getDefinedTable("Stock\ItemUomTable")->getColumn(array('item'=>$item_id,'uom'=>$uom_id),'conversion');
		$selected_uom_conversion = (!is_numeric($selected_uom_conversion))?"1":$selected_uom_conversion;
		//echo "selected uom conversion =".$selected_uom_conversion."<br>";
	
		//item valuation
		$item_valuation = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item_id,'valuation');
		
		$batchObj = $this->getDefinedTable(Stock\BatchTable::class);
		$itemuomObj = $this->getDefinedTable("Stock\ItemUomTable");
		if($item_valuation == 1)://Wt Movining Average/Food Grain
			$movingitemObj = $this->getDefinedTable("Stock\MovingItemTable");
			//$batch_uom = $batchObj->getColumn($batch_id,'uom');
			$batch_uom = $movingitemObj->getColumn(array('item' => $item_id, 'location' => $source_loc),'uom');
			$batch_uom_conversion = $itemuomObj->getColumn(array('item'=>$item_id,'uom'=>$batch_uom),'conversion');
			$batch_uom_conversion = (!is_numeric($batch_uom_conversion))?"1":$batch_uom_conversion;
			//echo "Batch uom = ".$batch_uom."<br>";
			//echo "Batch uom conversion = ".$batch_uom_conversion."<br>";
			
			$rate = $this->getDefinedTable("Stock\MovingItemSpTable")->getRateColumn(array('m.item'=>$item_id,'bd.location'=>$source_loc),$dated);
			//$rate = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'selling_price');
			//echo "Rate = ".$rate."<br>";
			$basic_rate = ($batch_uom == $basic_uom)?$rate: $rate / $batch_uom_conversion;
			$converted_rate = ($basic_uom == $uom_id)?$basic_rate: $basic_rate * $selected_uom_conversion;
			
			$stock_qty = $movingitemObj->getColumn(array('item'=>$item_id,'location'=>$source_loc),'quantity');
			
			$basic_stock_qty = ($batch_uom == $basic_uom)?$stock_qty: $stock_qty * $batch_uom_conversion;
			$converted_qty = ($basic_uom == $uom_id)?$basic_stock_qty: $basic_stock_qty / $selected_uom_conversion;
			
			echo json_encode(array(
					'rate' => $converted_rate,
					'stock_qty' => $converted_qty,
			));
		else: //$item_valuation == 0/FIFO/Agency
			$batch_uom = $batchObj->getColumn($batch_id,'uom');
			$batch_uom_conversion = $itemuomObj->getColumn(array('item'=>$item_id,'uom'=>$batch_uom),'conversion');
			$batch_uom_conversion = (!is_numeric($batch_uom_conversion))?"1":$batch_uom_conversion;
			//echo "Batch uom = ".$batch_uom."<br>";
			//echo "Batch uom conversion = ".$batch_uom_conversion."<br>";
			$margin_adjust_batchdtls = $this->getDefinedTable('Stock\MarginAdjustTable')->getSMABatch(array('batch'=>$batch_id,'mab.location'=>$source_loc));
			if(sizeof($margin_adjust_batchdtls) > 0):
			foreach($margin_adjust_batchdtls as $margin_adjust_batchdtl);
				$rate = $margin_adjust_batchdtl['selling_price'];
			else:
				$rate = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$batch_id,'location'=>$source_loc),'selling_price');
			endif;
			//$rate = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$batch_id,'location'=>$source_loc),'selling_price');
			//echo "Rate = ".$rate."<br>";
			$basic_rate = ($batch_uom == $basic_uom)?$rate: $rate / $batch_uom_conversion;
			//echo "Basic Rate = ".$basic_rate."<br>";
			$converted_rate = ($basic_uom == $uom_id)?$basic_rate: $basic_rate * $selected_uom_conversion;
			//echo "Converted Rate = ".$converted_rate."<br>";
			
			$stock_qty = $this->getDefinedTable(Stock\BatchDetailsTable::class)->getColumn(array('batch'=>$batch_id,'location'=>$source_loc),'quantity');
			
			$basic_stock_qty = ($batch_uom == $basic_uom)?$stock_qty: $stock_qty * $batch_uom_conversion;
			$converted_qty = ($basic_uom == $uom_id)?$basic_stock_qty: $basic_stock_qty / $selected_uom_conversion;
			
			echo json_encode(array(
					'rate' => $converted_rate,
					'stock_qty' => $converted_qty,
			));
		endif;
		exit;
	} 
	/**
	 * sales Action
	 */
	public function salesrecordAction()
	{
		$this->init();
		$year = '';
		$month = '';
		$admin_locs = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'location');
		$admin_loc_array = explode(',',$admin_locs);
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			
			$year = $form['year'];
			$month = $form['month'];
			if(strlen($month)==1){
				$month = '0'.$month;
			}
			$location = $form['location'];
			$payment = $form['payment'];
		}else{
			$month = ($month == '')?date('m'):$month;
			$year = ($year == '')? date('Y'):$year;
			
			$location = $this->_userloc;
			$location = (in_array($location,$admin_loc_array))?$location:'-1'; 
			$payment = '-1';
		}
		$minYear = $this->getDefinedTable(Sales\SalesTable::class)->getMin('sales_date');
		$minYear = ($minYear == "")?date('Y-m-d'):$minYear;
		$minYear = date('Y', strtotime($minYear));
		$data = array(
				'year' => $year,
				'month' => $month,
				'minYear' => $minYear,
				'location' => $location,
				'payment' => $payment,
		);
		//echo $location;exit;
		$salesrecord = $this->getDefinedTable(Sales\SalesTable::class)->getDateLocCreditWise('sales_date',$year,$month,$location, $payment, array('status'=>array(2,3,4)),$admin_loc_array);
		
		return new ViewModel(array(
				'title' 	  => 'Sales',
				'data'        => $data,
				'salesrecord' => $salesrecord,
		        'customerObj' => $this->getDefinedTable(Accounts\PartyTable::class),
				'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				'admin_location' => $admin_loc_array,
		));
	}
	/**
	 * view sale action
	 */
	public function viewsalesAction()
	{
		$this->init();
	    
		return new ViewModel(array(
				'title' 	  => 'View Sales',
				'sales' 	  => $this->getDefinedTable(Sales\SalesTable::class)->get(array('sales_no'=>$this->_id)),
				'saledetails' => $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$this->_id)),
				'itemObj' 	  => $this->getDefinedTable(Stock\ItemTable::class),
				'uomObj'	  => $this->getDefinedTable(Stock\UomTable::class),
				'batchObj'	  => $this->getDefinedTable(Stock\BatchTable::class),
		        'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
		        'customerObj' => $this->getDefinedTable(Accounts\PartyTable::class),
		        'userObj'   => $this->getDefinedTable(Acl\UsersTable::class),
				'userRoleObj'  => $this->getDefinedTable(Acl\UserroleTable::class),
				'userID' => $this->_author,
				'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
		));
	}
	/**
	 * recipt for the sales made
	 */
	public function salesreciptAction()
	{
	    $this->init();
        
	    $sales_no = $this->_id;
	 
		$ViewModel = new ViewModel(array(
				'title' => 'Sales Receipt',
				'sales' => $this->getDefinedTable(Sales\SalesTable::class)->get(array('sales_no'=> $sales_no)),
				'sales_details' => $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$sales_no)),
				'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
		        'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
				'customerObj' => $this->getDefinedTable(Accounts\PartyTable::class),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
	 * pos recipt for the sales made
	 */
	public function posreciptAction()
	{
	    $this->init();
        
	    $sales_no = $this->_id;
	 
		return new ViewModel(array(
				'title' => 'Sales Receipt',
				'sales' => $this->getDefinedTable(Sales\SalesTable::class)->get(array('sales_no'=> $sales_no)),
				'sales_details' => $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$sales_no)),
				'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
		        'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
		));
	}
	/**
	 * Sales on Draft -->draftsales
	 */
	public function draftsalesAction()
	{
		$this->init();
		$year = '';
		$month = '';
		$admin_locs = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'location');
		$admin_loc_array = explode(',',$admin_locs);
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			
			$year = $form['year'];
			$month = $form['month'];
			if(strlen($month)==1){
				$month = '0'.$month;
			}
			$location = $form['location'];
			$payment = $form['payment'];
		}else{
			$month = ($month == '')?date('m'):$month;
			$year = ($year == '')? date('Y'):$year;
			
			$location = $this->_userloc;
			$location = (in_array($location,$admin_loc_array))?$location:'-1'; 
			$payment = '-1';
		}
		$minYear = $this->getDefinedTable(Sales\SalesTable::class)->getMin('sales_date');
		$minYear = ($minYear == "")?date('Y-m-d'):$minYear;
		$minYear = date('Y', strtotime($minYear));
		$data = array(
				'year' => $year,
				'month' => $month,
				'minYear' => $minYear,
				'location' => $location,
				'payment' => $payment,
		);
		//echo $location;exit;
		$salesrecord = $this->getDefinedTable(Sales\SalesTable::class)->getDateLocCreditWise('sales_date',$year,$month,$location, '-1', array('status'=>array(1,4)),$admin_loc_array);
		
		return new ViewModel(array(
				'title' 	  => 'Sales',
				'data'        => $data,
				'salesrecord' => $salesrecord,
		        'customerObj' => $this->getDefinedTable(Accounts\PartyTable::class),
				'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				'admin_location' => $admin_loc_array,
				'userLocation' => $this->_userloc,
		));
	}
	/**
	 * Delete Sales 
	 * Cancel the Sales and Update the batch table
	**/
	public function deletesalesAction()
	{
		$this->init();
		
		$sales_no = $this->_id;
		$sales_id = $this->getDefinedTable(Sales\SalesTable::class)->getColumn(array('sales_no'=>$sales_no),'id');
		$sales_loc = $this->getDefinedTable(Sales\SalesTable::class)->getColumn(array('sales_no'=>$sales_no),'location');
		$sales_dtls = $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$sales_no));
		$this->_connection->beginTransaction(); //***Transaction begins here***//
		foreach($sales_dtls as $sales_dtl):
			//echo "<pre>";print_r($sales_dtl);
			$item_valuation = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($sales_dtl['item'],'valuation');
			//echo $item_valuation;
			if($item_valuation == 1):
				$movingitems = $this->getDefinedTable(Stock\MovingItemTable::class)->get(array('item'=>$sales_dtl['item'],'location'=>$sales_loc));
				foreach($movingitems as $movingitem); 
				$updated_qty = $movingitem['quantity'] + $sales_dtl['basic_quantity'];
				$moving_data = array(
						'id' => $movingitem['id'],
						'quantity' => $updated_qty,
				);
				$moving_data = $this->_safedataObj->rteSafe($moving_data);
				$result = $this->getDefinedTable(Stock\MovingItemTable::class)->save($moving_data);
			else:
				$batch_details = $this->getDefinedTable(Stock\BatchDetailsTable::class)->get(array('batch'=>$sales_dtl['batch'],'location'=>$sales_loc));
				foreach($batch_details as $batch_detail);
				$updated_qty = $batch_detail['quantity'] + $sales_dtl['basic_quantity'];
				$batch_data = array(
							'id' => $batch_detail['id'],
							'quantity' => $updated_qty,
				);
				$batch_data = $this->_safedataObj->rteSafe($batch_data);
				$result = $this->getDefinedTable(Stock\BatchDetailsTable::class)->save($batch_data);
			endif;   
		endforeach;
		if($result):
			$data = array(
					'id' => $sales_id,
					'status' => '1',
					'author' => $this->_author,
					'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($data);
			if($sales_result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Cancalled sales no. ".$sales_no);
			}else{
				$this->_connection->rollback(); 
				$this->flashMessenger()->addMessage("error^ Failed to cancel sales records");
			}
		else:
			$this->_connection->rollback(); 
			$this->flashMessenger()->addMessage("error^ Failed to updates quantity in server");
		endif;
		return $this->redirect()->toRoute('pos', array('action' =>'viewsales','id' => $sales_no));
	}
	/**
	 * cancel sales
	 */
	public function cancelsalesAction()
	{
		$this->init();
	
		$suspended_sales_no = $this->_id;
	
		$sales_id = $this->getDefinedTable(Sales\SalesTable::class)->getColumn(array('sales_no'=>$suspended_sales_no),'id');
		$sales_dtls = $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$suspended_sales_no));
		
		foreach($sales_dtls as $sd):
			$this->getDefinedTable(Sales\SalesDetailsTable::class)->remove($sd['id']);
		endforeach;
		
		$result = $this->getDefinedTable(Sales\SalesTable::class)->remove($sales_id);
		if($result > 0):
			$this->flashMessenger()->addMessage("success^ Successfully deleted Sales No. :". $suspended_sales_no);
			return $this->redirect()->toRoute('pos', array('action' =>'draftsales'));
		else:
			$this->flashMessenger()->addMessage("error^ Unsuccessful to delete Sales No. :". $suspended_sales_no);
			return $this->redirect()->toRoute('pos', array('action' =>'draftsales'));
		endif;
	}
	
	/**
	 * SALES ENTRY - BACK DATE SALES ENTRY
	 * Specially for farm shop without internet connection
	 * Manual entry of rate
	**/
	public function salesentryAction()
	{
		$this->init();
		$sales='';
		$sales_dtls='';
		$employees='';
		$admin_locs = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'location');
		$admin_loc_array = explode(',',$admin_locs);
		$assigned_act = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'name');//assigned_activity
		$assigned_act_array = explode(',',$assigned_act);
		$sales_no = $this->_id;
		if($sales_no != "" || $sales_no != 0 ){
			$sales = $this->getDefinedTable(Sales\SalesTable::class)->get(array('sales_no'=>$sales_no));
			$sales_dtls = $this->getDefinedTable(Sales\SalesDetailsTable::class)->get(array('sales'=>$sales_no));
			$source_loc = $this->getDefinedTable(Sales\SalesTable::class)->getColumn(array('sales_no'=>$sales_no),'location');
			$employees = $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.location' => $source_loc));
		}
		
		if($this->getRequest()->isPost()):
    		$form = $this->getRequest()->getPost();
			$source_loc = $form['location']; 
			$location_prefix = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($source_loc,'prefix');
			$machine_no = '0';
			
    		$date = date('ym',strtotime($form['sales_date']));
			
			$customer = ($form['credit']==1)?$form['customer']:0;
			$due_date = ($form['credit']==1)?$form['due_date']:'';
			$payment_type = ($form['credit']==0)?$form['payment_type']:'';
			$cheque_no = ($form['payment_type']==2 || $form['credit']==0)?$form['cheque_no']:'';
			
			//checking the item sold
			$salesArray = array();
			$sldata = array(
				'id'            => $form['draft_sales_id'],   
				'sales_no'   	=> $sales_no,
				'sales_date' 	=> $form['sales_date'],
				'location'   	=> $source_loc,
				'credit'     	=> $form['credit'],
				'customer'   	=> $customer,
				'due_date'   	=> $due_date,
				'payment_type' 	=> $payment_type,
				'cheque_no'		=> $cheque_no,
				'payment_amount'=> $form['total_amount'],
				'salesperson'   => $form['sales_person'],
			);
			array_push($salesArray,$sldata);
			//echo "<pre>";print_r($sldata);exit;
			$item = $form['item'];
			$batch = $form['batch'];
			$uom = $form['uom'];
			$rate = $form['rate'];
			$quantity = $form['quantity'];
			$discount = $form['discount'];
			$scheme_dtls = $form['scheme_dtls'];                			
			$free_item_id = $form['free_item_id'];
			$free_item_uom_id = $form['free_item_uom_id'];
			$free_item_qty = $form['free_item_qty'];
			$sales_item = $form['sales_item'];
			$salesDtlsArray = array();
			$DontArray = array();
			$DoArray = array();
			$zeroQtyItem = array();
			for($i=0; $i < sizeof($item); $i++):
				if(isset($item[$i]) && $item[$i] > 0):
					if(isset($quantity[$i]) && $quantity[$i] > 0):
						if(in_array($item[$i],$sales_item)){
							$key = array_search($item[$i],$sales_item);
							$checkdata = array(
									'id'    => $details_id[$i],
									'sales' => $sales_no,
									'item'  => $item[$i],
									'batch' => $batch[$i],
									'uom'   => $uom[$i],
									'rate'  => $rate[$i],
									'quantity' => $quantity[$i],
									'scheme_dtls' => $scheme_dtls[$i],
									'free_item' => $free_item_id[$key],
									'free_item_uom' => $free_item_uom_id[$key],
									'discount_qty' => $free_item_qty[$key],
							);
						}else{
							$checkdata = array(
									'id'    => $details_id[$i],
									'sales' => $sales_no,
									'item' => $item[$i],
									'batch' => $batch[$i],
									'uom'   => $uom[$i],
									'rate'  => $rate[$i],
									'quantity' => $quantity[$i],
									'scheme_dtls' => $scheme_dtls[$i],
									'free_item' => '',
									'free_item_uom' => '',
									'discount_qty' => $discount[$i],
							);
						}
						array_push($DoArray,$checkdata);
					else:
						$checkdata = array(
								'id'    => $details_id[$i],
								'sales' => $sales_no,
								'item'  => $item[$i],
								'batch' => $batch[$i],
								'uom'   => $uom[$i],
								'rate'  => $rate[$i],
								'quantity' => '0',
								'scheme_dtls' => '0',
								'free_item' => '0',
								'free_item_uom' => '0',
								'discount_qty' => '0',
						);
						array_push($DontArray,$checkdata);
						array_push($zeroQtyItem,$item[$i]);
					endif;
					array_push($salesDtlsArray,$checkdata);
				endif;
			endfor;
			
			if($form['credit'] == 1 && $form['customer'] < 1):
				if(sizeof($DontArray) > 0):
					$this->flashMessenger()->addMessage("notice^ Credit Customer not selected And Quantity for some of the items are 0 . Please Check!");
				else:
					$this->flashMessenger()->addMessage("notice^ Credit Customer not selected. Please Check!");
				endif;
				return new ViewModel( array(
						'title' => 'Sales',
						'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
						'customers' => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>8,'p.location'=>$this->_userloc)),
						'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
						'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
						'itemuomObj' => $this->getDefinedTable(Stock\ItemUomTable::class),
						'sales' =>  $salesArray,
						'sales_dtls' => $salesDtlsArray,
						'zeroQty' => $zeroQtyItem,
						'batchObj'	=> $this->getDefinedTable(Stock\BatchTable::class),
						'batchdltObj' => $this->getDefinedTable(Stock\BatchDetailsTable::class),
						'movingitemObj' => $this->getDefinedTable(Stock\MovingItemTable::class),
						'schemeObj' => $this->getDefinedTable(Sales\SchemeTable::class),
						'schemedtlsObj' => $this->getDefinedTable(Sales\SchemeDetailsTable::class),
						'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.location' => $source_loc)),
				));
			else:
				if(sizeof($DontArray) > 0):
					$this->flashMessenger()->addMessage("notice^ Quantity for some of the items are 0. Please Check!");
					return new ViewModel( array(
							'title' => 'Sales',
							'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
							'customers' => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>8,'p.location'=>$this->_userloc)),
							'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
							'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
							'itemuomObj' => $this->getDefinedTable(Stock\ItemUomTable::class),
							'sales' =>  $salesArray,
							'sales_dtls' => $salesDtlsArray,
							'zeroQty' => $zeroQtyItem,
							'batchObj'	=> $this->getDefinedTable(Stock\BatchTable::class),
							'batchdltObj' => $this->getDefinedTable(Stock\BatchDetailsTable::class),
							'movingitemObj' => $this->getDefinedTable(Stock\MovingItemTable::class),
							'schemeObj' => $this->getDefinedTable(Sales\SchemeTable::class),
							'schemedtlsObj' => $this->getDefinedTable(Sales\SchemeDetailsTable::class),
							'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.location' => $source_loc)),
					));
				else:
					//echo 'Proceed';
					$tmp_SLNo = $location_prefix."SL".$machine_no.$date;
					$results = $this->getDefinedTable(Sales\SalesTable::class)->getMonthlySL($tmp_SLNo);
				
					if(sizeof($results) < 1 ):
						$next_serial = "0001";
					else:
						$sheet_no_list = array();
						foreach($results as $result):
							array_push($sheet_no_list, substr($result['sales_no'], 9));
						endforeach;
						$next_serial = max($sheet_no_list) + 1;
					endif;
					
					switch(strlen($next_serial)){
						case 1: $next_sl_serial = "000".$next_serial; break;
						case 2: $next_sl_serial = "00".$next_serial;  break;
						case 3: $next_sl_serial = "0".$next_serial;   break;
						default: $next_sl_serial = $next_serial;      break;
					}            			
					$sales_no = $tmp_SLNo.$next_sl_serial;
					//echo $form['draft_sales_id']; exit;
					if($form['draft_sales_id']){
						$data = array(
							'id'            => $form['draft_sales_id'],   
							'sales_no'   	=> $sales_no,
							'sales_date' 	=> $form['sales_date'],
							'location'   	=> $source_loc,
							'credit'     	=> $form['credit'],
							'customer'   	=> $customer,
							'due_date'   	=> $due_date,
							'payment_type' 	=> $payment_type,
							'cheque_no'		=> $cheque_no,
							//'payment_amount'=> $form['total_amount'],
							//'received_amount'=> $received_amount,
							'status'        => '3',
							'transaction'   => '',
							'salesperson'   => $form['sales_person'],
							'author'		=> $this->_author,
							'modified'		=> $this->_modified,
						);
					}else{
						$data = array(
								'sales_no'   	=> $sales_no,
								'sales_date' 	=> $form['sales_date'],
								'location'   	=> $source_loc,
								'credit'     	=> $form['credit'],
								'customer'   	=> $customer,
								'due_date'   	=> $due_date,
								'payment_type' 	=> $payment_type,
								'cheque_no'		=> $cheque_no,
								//'payment_amount'=> $form['total_amount'],
								//'received_amount'=> $received_amount,
								'status'        => '3',
								'transaction'   => '',
								'salesperson'   => $form['sales_person'],
								'author'		=> $this->_author,
								'created'		=> $this->_created,
								'modified'		=> $this->_modified,
						);
					}
					//echo "<pre>"; print_r($data); exit;
					$data = $this->_safedataObj->rteSafe($data);
					$this->_connection->beginTransaction(); //***Transaction begins here***//
					$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($data);
						
					if($sales_result):
						$item = $form['item'];
						$batch = $form['batch'];
						$uom = $form['uom'];
						$rate = $form['rate'];
						$quantity = $form['quantity'];
						$discount = $form['discount'];
						$scheme_dtls = $form['scheme_dtls'];                			
						$free_item_id = $form['free_item_id'];
						$free_item_uom_id = $form['free_item_uom_id'];
						$free_item_qty = $form['free_item_qty'];
						$sales_item = $form['sales_item'];
						$details_id   = $form['details_id'];
						$delete_rows = $this->getDefinedTable(Sales\SalesDetailsTable::class)->getNotIn($details_id, array('sales' => $form['draft_sales_no']));
						$total_amount = 0;
						if($form['draft_sales_id']){
							for($i=0; $i < sizeof($item); $i++):
								if(isset($item[$i]) && $item[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0):
									$basic_uom = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item[$i],'uom');
									if(($basic_uom == $uom[$i])){
										$basic_qty = $quantity[$i];
									}else{
										$conversion = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item' => $item[$i], 'uom' => $uom[$i]),'conversion');
										$basic_qty = $quantity[$i] * $conversion;
									}
									if(in_array($item[$i],$sales_item)){
										$key = array_search($item[$i],$sales_item);
										$sales_dtls_data = array(
												'id'    => $details_id[$i],
												'sales' => $sales_no,
												'item'  => $item[$i],
												'batch' => $batch[$i],
												'uom'   => $uom[$i],
												'rate'  => $rate[$i],
												'quantity' => $quantity[$i],
												'scheme_dtls' => $scheme_dtls[$i],
												'free_item' => $free_item_id[$key],
												'free_item_uom' => $free_item_uom_id[$key],
												'discount_qty' => $free_item_qty[$key],
												'basic_quantity' => $basic_qty,
												'author' => $this->_author,
												'modified' => $this->_modified,
										);
										$amt = $rate[$i] * $quantity[$i];
										$total_amount += $amt;
									}else{
										$sales_dtls_data = array(
												'id'    => $details_id[$i],
												'sales' => $sales_no,
												'item' => $item[$i],
												'batch' => $batch[$i],
												'uom'   => $uom[$i],
												'rate'  => $rate[$i],
												'quantity' => $quantity[$i],
												'scheme_dtls' => $scheme_dtls[$i],
												'free_item' => '',
												'free_item_uom' => '',
												'discount_qty' => $discount[$i],
												'basic_quantity' => $basic_qty,
												'author' => $this->_author,
												'modified' => $this->_modified,
										);
										$amt = $rate[$i] * $quantity[$i];
										$amt = $amt - $discount[$i];
										$total_amount += $amt;
									}
									//echo "<pre>"; print_r($sales_dtls_data);
									$sales_dtls_data = $this->_safedataObj->rteSafe($sales_dtls_data);
									$resultSalesDtl = $this->getDefinedTable(Sales\SalesDetailsTable::class)->save($sales_dtls_data);
									//echo "batch no".$batch[$i];
									if($batch[$i] > 0):
										$batch_details = $this->getDefinedTable(Stock\BatchDetailsTable::class)->get(array('batch'=>$batch[$i],'location'=>$source_loc));
										foreach($batch_details as $batch_detail);
										$act_quantity = $batch_detail['quantity'];
										if($free_item_id[$key] == $item[$i])
										{  
											$updated_qty = $act_quantity - ($basic_qty + $free_item_qty[$key]);  
										}else{ 
											$updated_qty = $act_quantity - $basic_qty; 
										}	
										$batch_data = array(
													'id' => $batch_detail['id'],
													'quantity' => $updated_qty,
										);
										$batch_data = $this->_safedataObj->rteSafe($batch_data);
										$this->getDefinedTable(Stock\BatchDetailsTable::class)->save($batch_data);
									else:
										$movingitems = $this->getDefinedTable(Stock\MovingItemTable::class)->get(array('item'=>$item[$i],'location'=>$source_loc));
										foreach($movingitems as $movingitem) { $act_quantity = $movingitem['quantity']; }
										$updated_qty = $act_quantity - $basic_qty; 
										$moving_data = array(
												'id' => $movingitem['id'],
												'quantity' => $updated_qty,
										);
										$moving_data = $this->_safedataObj->rteSafe($moving_data);
										$this->getDefinedTable(Stock\MovingItemTable::class)->save($moving_data);
									endif;   
								endif;
							endfor;
							foreach($delete_rows as $delete_row):
								//echo $delete_row['id'];
								$this->getDefinedTable(Sales\SalesDetailsTable::class)->remove($delete_row['id']);
							endforeach;
						}else{
							for($i=0; $i < sizeof($item); $i++):
								if(isset($item[$i]) && $item[$i] > 0 && isset($uom[$i]) && $uom[$i] > 0):
									$basic_uom = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($item[$i],'uom');
									if(($basic_uom == $uom[$i])){
										$basic_qty = $quantity[$i];
									}else{
										$conversion = $this->getDefinedTable(Stock\ItemUomTable::class)->getColumn(array('item' => $item[$i], 'uom' => $uom[$i]),'conversion');
										$basic_qty = $quantity[$i] * $conversion;
									}
									if(in_array($item[$i],$sales_item)){
										$key = array_search($item[$i],$sales_item);
										$sales_dtls_data = array(
												'sales' => $sales_no,
												'item'  => $item[$i],
												'batch' => $batch[$i],
												'uom'   => $uom[$i],
												'rate'  => $rate[$i],
												'quantity' => $quantity[$i],
												'scheme_dtls' => $scheme_dtls[$i],
												'free_item' => $free_item_id[$key],
												'free_item_uom' => $free_item_uom_id[$key],
												'discount_qty' => $free_item_qty[$key],
												'basic_quantity' => $basic_qty,
												'author' => $this->_author,
												'created' => $this->_created,
												'modified' => $this->_modified,
										);
										$amt = $rate[$i] * $quantity[$i];
										$total_amount += $amt;
									}else{
										$sales_dtls_data = array(
												'sales' => $sales_no,
												'item' => $item[$i],
												'batch' => $batch[$i],
												'uom'   => $uom[$i],
												'rate'  => $rate[$i],
												'quantity' => $quantity[$i],
												'scheme_dtls' => $scheme_dtls[$i],
												'free_item' => '',
												'free_item_uom' => '',
												'discount_qty' => $discount[$i],
												'basic_quantity' => $basic_qty,
												'author' => $this->_author,
												'created' => $this->_created,
												'modified' => $this->_modified,
										);
										$amt = $rate[$i] * $quantity[$i];
										$amt = $amt - $discount[$i];
										$total_amount += $amt;
									}
									//echo "<pre>"; print_r($sales_dtls_data);
									$sales_dtls_data = $this->_safedataObj->rteSafe($sales_dtls_data);
									$resultSalesDtl = $this->getDefinedTable(Sales\SalesDetailsTable::class)->save($sales_dtls_data);
									//echo "batch no".$batch[$i];
									if($batch[$i] > 0):
										$batch_details = $this->getDefinedTable(Stock\BatchDetailsTable::class)->get(array('batch'=>$batch[$i],'location'=>$source_loc));
										foreach($batch_details as $batch_detail);
										$act_quantity = $batch_detail['quantity'];
										if($free_item_id[$key] == $item[$i])
										{  
											$updated_qty = $act_quantity - ($basic_qty + $free_item_qty[$key]);  
										}else{ 
											$updated_qty = $act_quantity - $basic_qty; 
										}	
										$batch_data = array(
													'id' => $batch_detail['id'],
													'quantity' => $updated_qty,
										);
										$batch_data = $this->_safedataObj->rteSafe($batch_data);
										$this->getDefinedTable(Stock\BatchDetailsTable::class)->save($batch_data);
									else:
										$movingitems = $this->getDefinedTable(Stock\MovingItemTable::class)->get(array('item'=>$item[$i],'location'=>$source_loc));
										foreach($movingitems as $movingitem) { $act_quantity = $movingitem['quantity']; }
										$updated_qty = $act_quantity - $basic_qty; 
										$moving_data = array(
												'id' => $movingitem['id'],
												'quantity' => $updated_qty,
										);
										$moving_data = $this->_safedataObj->rteSafe($moving_data);
										$this->getDefinedTable(Stock\MovingItemTable::class)->save($moving_data);
									endif;   
								endif;
							endfor;
						}
					endif;   //end of $sales_result  
					
					if($resultSalesDtl){
						$received_amount = ($form['credit'] == 0)?$total_amount:'0.00';
						$final_data = array(
								'id' => $sales_result,
								'payment_amount' => $total_amount,
								'received_amount' => $received_amount,
						);
						$final_data = $this->_safedataObj->rteSafe($final_data);
						$sales_result = $this->getDefinedTable(Sales\SalesTable::class)->save($final_data);
						
						$this->_connection->commit(); 
						$this->flashMessenger()->addMessage("success^ Sales ".$sales_no." successfully updated in server ");
					}else{
						$this->_connection->rollback(); 
						$this->flashMessenger()->addMessage("error^ Failed to save sales records");
					} //end of $resultSalesDtl
					return $this->redirect()->toRoute('pos',array('action'=>'salesentry'));
				endif;
			endif;
        endif; //end of POST
		
		return new ViewModel( array(
				'title'         => 'Sales Entry',
				'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
				'customers' => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>8,'p.location'=>$this->_userloc)),
				'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
				'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
				'itemuomObj' => $this->getDefinedTable(Stock\ItemUomTable::class),
				'sales' => $sales,
				'sales_dtls' => $sales_dtls,
				'batchObj'	=> $this->getDefinedTable(Stock\BatchTable::class),
				'batchdltObj' => $this->getDefinedTable(Stock\BatchDetailsTable::class),
				'movingitemObj' => $this->getDefinedTable(Stock\MovingItemTable::class),
				'schemeObj' => $this->getDefinedTable(Sales\SchemeTable::class),
				'schemedtlsObj' => $this->getDefinedTable(Sales\SchemeDetailsTable::class),
				'employees' => $employees,
				'admin_location' => $admin_loc_array,
				'assigned_act_array' => $assigned_act_array,
		));
	}
	/**
	 * Get the Sales Person By location
	 * @param location_id
	 * @return employee where location = location_id
	**/
	public function getsalespersonAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		
		$location_id = $form['location'];
		if($this->_userloc = $location_id):
			$selected_emp = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'employee');
		endif;
		
		$employees = $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.location' => $location_id));
		$emp = "<option value=''></option>";
		foreach($employees as $employee):
			$emp .="<option value='".$employee['id']."'>".$employee['full_name'].'|'.$employee['position_title']."</option>";
		endforeach;
		$assigned_act = $this->getDefinedTable(Acl\UsersTable::class)->getColumn($this->_author,'assigned_activity');
		$assigned_act_array = explode(',',$assigned_act);
		$movingitems = $this->getDefinedTable(Stock\MovingItemTable::class)->getSaleItems(array('m.location'=>$location_id),$assigned_act_array);
		$batchs = $this->getDefinedTable(Stock\BatchTable::class)->getSaleItems(array('b.status'=>'3','d.location'=>$location_id),$assigned_act_array);
		$items = "<option value=''></option>";
		foreach($movingitems as $movingitem):
			$items .="<option value='".$movingitem['item']."'>".$this->getDefinedTable(Stock\ItemTable::class)->getColumn($movingitem['item'],'code')."</option>";
		endforeach;
		foreach($batchs as $batch):
			//if($batch['end_date'] == "0000-00-00" || $batch['end_date'] == ""):
				$items .="<option value='".$batch['item_id']."'>".$batch['item']."</option>";
			//endif; 
		endforeach;
		
		echo json_encode(array(
				'sales_person' => $emp,
				'selected_emp' => $selected_emp,
				'items' => $items,
		));
		exit;
	}
}

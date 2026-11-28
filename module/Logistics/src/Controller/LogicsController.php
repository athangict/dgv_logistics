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
use Acl\Model as Acl;
use Administration\Model as Administration;
use Tour\Model as Tour;
use Logistics\Model as Export;
use Logistics\Model as Logic;
use Accounts\Model as Accounts;

class LogicsController extends AbstractActionController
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
		if (!$this->_auth->hasIdentity()):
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
	public function quotationformAction()
	{
		$this->init();

		$year = date('Y');
		$month = '-1'; // Default to all months
		$natureoftransition = '-1'; // Default to all transitions
		$status = '-1'; // Default to all statuses

		// Handle form submission for filtering
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$year = $form['year'] ?: $year;
			$month = $form['month'] ?: '-1';
			$natureoftransition = $form['natureoftransition'] ?: '-1';
			$status = $form['status'] ?: '-1';
		}

		// Data for filters
		$data = [
			'year' => $year,
			'month' => $month,
			'natureoftransition' => $natureoftransition,
			'status' => $status,
		];

		// Fetch filtered results based on the selected filters
		$logics = $this->getDefinedTable(Logic\LogisdetailsTable::class)
			->getDateWise('date', $year, $month, $natureoftransition, $status);

		return new ViewModel([
			'title' => 'Filtered Data',
			'minYear' => $this->getDefinedTable(Logic\LogisdetailsTable::class)->getMin('date'),
			'data' => $data,
			'logics' => $logics,
			'tranObj' => $this->getDefinedTable(Logic\TransportationsTable::class),
			'servObj' => $this->getDefinedTable(Logic\ServiceTable::class),
			'custObj' => $this->getDefinedTable(Logic\ClientTable::class),
			'detObj' => $this->getDefinedTable(Logic\CustomerTable::class),
			'detsObj' => $this->getDefinedTable(Logic\NatureoftransitionsTable::class),
			'loadObj' => $this->getDefinedTable(Logic\LoadTypeTable::class),
			'consigObj' => $this->getDefinedTable(Logic\ConsignmentTable::class),
			'countryObj' => $this->getDefinedTable(Logic\CountryTable::class),
			'portObj' => $this->getDefinedTable(Logic\PortTable::class),
			'status' => $this->getDefinedTable(Acl\StatusTable::class)->get(['id' => [2, 4, 5]]),
		]);
	}



	/**
	 *  Add Customer  Action
	 */
	public function addlogdtlAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			// echo '<pre>';print_r($form);exit;
			$form = $this->getRequest()->getPost();
			$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($this->_user->location, 'prefix');
			//this code is to save in array
			$consignment = (!empty($form['consignment_type']) && is_array($form['consignment_type'])) ? $form['consignment_type'] : array('0');
			$consignment_type = implode(',', $consignment);
			$transportation = (sizeof($form['transportation_type']) < 1) ? array('0') : $form['transportation_type'];
			$transportation_type = implode(',', $transportation);
			$service = (sizeof($form['service_charge']) < 1) ? array('0') : $form['service_charge'];
			$service_charge = implode(',', $service); //this code is save in array
			$getNo = $this->getDefinedTable(logic\LogisdetailsTable::class)->getLastNo();
			if ($getNo > 0) {
				$Number = $getNo + 1;
			} else {
				$Number = 1;
			}
			$data = array(
				'quotation_no'		=> $Number,
				'customer_type' => $form['customer_type'],
				'customer_detail' => $form['customer_detail'],
				'country_of_origin' => $form['country_of_origin'],
				'consignment_type' => $consignment_type,
				'charges' => $form['charges'],
				'contact' => $form['contact'],
				'address' => $form['address'],
				'date' => $form['date'],
				'load_type' => $form['load_type'],
				'location'   => $form['location'],
				//  'transportation_type' =>  $form['transportation_type'],
				'transportation_type'            => $transportation_type,
				'service_charge'            => $service_charge,
				'designation' => $form['designation'],
				'note' => $form['note'],
				'dzongkhag' => $form['dzongkhag'],
				'natureoftransition' => $form['natureoftransition'],

				'gewog' => $form['gewog'],

				'port_of_entry' => $form['port'],
				'status' => 2,
				'created' => $this->_created,
				'modified' => $this->_modified,
			);


			$result = $this->getDefinedTable(Logic\LogisdetailsTable::class)->save($data);
			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('logic', array('action' => 'index'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the index ");
				return $this->redirect()->toRoute('logic', array('action' => 'index'));
			endif;
		}
		$user_region = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_login_id, 'region');
		/* role=8-Western Union User
           role=6-casher*/
		if ($this->_login_role == 100 || $this->_login_role == 99 || $this->_login_role == 5 || $this->_login_role == 8 || $this->_login_role == 6):
			$regions = $this->getDefinedTable(Administration\RegionTable::class)->getAll();
		else:
			$regions = $this->getDefinedTable(Administration\RegionTable::class)->get(array('id' => $user_region));
		endif; //exit;
		//echo '<pre>';print_r($voucher);exit;
		$user_admin_location = $this->getDefinedTable(Administration\UsersTable::class)->get($this->_login_id, 'admin_location');
		return new ViewModel(array(
			'customer' => $this->getDefinedTable(Logic\CustomerTable::class)->getAll(),
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
			'countryo' => $this->getDefinedTable(Logic\CountryTable::class)->getAll(),
			'load' => $this->getDefinedTable(Logic\LoadTypeTable::class)->getAll(),
			// 'port' => $this->getDefinedTable(Logic\PortTable::class)->getAll(),
			'service_charge' => $this->getDefinedTable(Logic\ServiceTable::class)->getAll(),
			// 'customerp' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'dz' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'gewObj' => $this->getDefinedTable(Administration\BlockTable::class),
			'client' => $this->getDefinedTable(Logic\ClientTable::class)->getAll(),
			'trans'  => $this->getDefinedTable(Logic\TransportationsTable::class)->getAll(),
			'cus_id' => $this->_id,
			// 'dzo' => $this->getDefinedTable(Logic\EmployeeTable::class)->get($this->_id),
			'tranObj' => $this->getDefinedTable(Logic\TransportationsTable::class),
			'port' => $this->getDefinedTable(Logic\PortTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'regions' => $regions,
			'userlocation' => $user_admin_location,
			// 'charges'      => $this->getDefinedTable(Logic\CustomerDetailsTable::class)->get(array('customer_order' => $this->_id)),
			'natureoftransition' => $this->getDefinedTable(Logic\NatureoftransitionsTable::class)->getAll(),
		));
	}
	/**
	 *  Edit Entry Sector  Action
	 */
	// Controller Action: editemployeeAction
	public function editlogAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getpost();
			//this code is to save in array
			$consignment = (sizeof($form['consignment_type']) < 1) ? array('0') : $form['consignment_type'];
			//$consignment = (!empty($form['consignment_type']) && is_array($form['consignment_type'])) ? $form['consignment_type'] : array('0');
			$consignment_type = implode(',', $consignment);
			$transportation = (sizeof($form['transportation_type']) < 1) ? array('0') : $form['transportation_type'];
			$transportation_type = implode(',', $transportation);
			$service = (sizeof($form['service_charge']) < 1) ? array('0') : $form['service_charge'];
			$service_charge = implode(',', $service); //this code is save in array
			//echo '<pre>'; print_r($data); exit;
			$data = array(
				'id'	   		  => $form['id'],
				'service_charge'            => $service_charge,
				'customer_type' => $form['customer_type'],
				'customer_detail' => $form['customer_detail'],
				'country_of_origin' => $form['country_of_origin'],
				'consignment_type' => $consignment_type,
				'location'   => $form['location'],
				'date' => $form['date'],
				'load_type' => $form['load_type'],
				//  'transportation_type' =>  $form['transportation_type'],
				'transportation_type'            => $transportation_type,

				'dzongkhag' => $form['dzongkhag'],
				'note' => $form['note'],
				'port_of_entry' => $form['port_of_entry'],
				'status' => 2,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			//echo '<pre>'; print_r($data); exit;  
			$result = $this->getDefinedTable(Logic\LogisdetailsTable::class)->save($data);
			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('logic', array('action' => 'index'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the index ");
				return $this->redirect()->toRoute('logic', array('action' => 'index'));
			endif;
		}

		return new ViewModel(array(
			'customer' => $this->getDefinedTable(Logic\CustomerTable::class)->getAll(),
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
			'countryo' => $this->getDefinedTable(Logic\CountryTable::class)->getAll(),
			'load' => $this->getDefinedTable(Logic\LoadTypeTable::class)->getAll(),
			'port' => $this->getDefinedTable(Logic\PortTable::class)->getAll(),
			'sc' => $this->getDefinedTable(Logic\ServiceTable::class)->getAll(),
			'customerp' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'dzongkhags' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'transpo'  => $this->getDefinedTable(Logic\TransportationsTable::class)->getAll(),
			'cus_id' => $this->_id,
			'client' => $this->getDefinedTable(Logic\ClientTable::class)->getAll(),
			'ldtl' => $this->getDefinedTable(Logic\LogisdetailsTable::class)->get($this->_id),
			'tranObj' => $this->getDefinedTable(Logic\TransportationsTable::class),
			'regions'     => $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),

		));
	}
	public function updatelogicAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$data = array(
				'id'           				=> $this->_id,
				'status'       				=> $form['status'],
				'author'       				=> $this->_author,
				'modified'     				=> $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Logic\LogisdetailsTable::class)->save($data);
			if ($result):
				$this->flashMessenger()->addMessage("success^ Successfully Updated Quotation.");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to Updated Quotation.");
			endif;
			return $this->redirect()->toRoute('logic', array('action' => 'index'));
		}
		$ViewModel = new ViewModel(array(
			'title'      => 'Update Logic',
			'id'  => $this->_id,
			'status' => $this->getDefinedTable(Acl\StatusTable::class)->get(array('id' => [5])),
		));
		$ViewModel->setTerminal(false);
		return $ViewModel;
	}
	public function gethotelAction()
	{

		$form = $this->getRequest()->getPost();
		$dzoId = $form['dzoId'];
		$hotel   = $this->getDefinedTable(Tour\HotelTable::class)->get(array('dzongkhag_id' => $dzoId));

		$hotel_name = "<option value=''></option>";
		foreach ($hotel as $hotels):
			//. dot is important 
			$hotel_name .= "<option value='" . $hotels['id'] . "'>" . $hotels['hotel_name'] . "</option>";
		endforeach;

		echo json_encode(array(
			'hotel' => $hotel_name,
		));
		exit;
	}
	/**
	 *  View  Action
	 */
	public function viewAction()
	{
		$this->init();
		return new ViewModel(array(
			'id' => $this->_id,
			'customer_order' => $this->getDefinedTable(Logic\LogisdetailsTable::class)->get($this->_id),
			'tranObj' => $this->getDefinedTable(Logic\TransportationsTable::class),
			'clientObj' => $this->getDefinedTable(Logic\ClientTable::class),
			'coustypeObj' => $this->getDefinedTable(Logic\CustomerTable::class),
			'dzokObj' => $this->getDefinedTable(Administration\DistrictTable::class),
			'loadObj' => $this->getDefinedTable(Logic\LoadTypeTable::class),
			'consObj'     => $this->getDefinedTable(Logic\ConsignmentTable::class),
			'countryObj'     => $this->getDefinedTable(Logic\CountryTable::class),
			'load' => $this->getDefinedTable(Logic\LoadTypeTable::class)->getAll(),
			'portObj' => $this->getDefinedTable(Logic\PortTable::class),
			'service_charge' => $this->getDefinedTable(Logic\ServiceTable::class)->getAll(),
			// 'customerp' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'dzongkhags' => $this->getDefinedTable(Logic\ClientTable::class)->getAll(),
			// 'customerp' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'charges'      => $this->getDefinedTable(Logic\CustomerDetailsTable::class)->get(array('customer_order' => $this->_id)),
			'logis' => $this->getDefinedTable(Logic\LogisdetailsTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'userObj' => $this->getDefinedTable(Administration\UsersTable::class),
			'login_id'  => $this->_login_id,
			'detsObj' => $this->getDefinedTable(Logic\NatureoftransitionsTable::class),
		));
	}
	/**	Add new CustDetails action	**/
	public function addcusdetailsAction()
	{
		$this->init();
		//echo '<pre>';print_r( $this->_id);exit;

		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			// Ensure these are arrays
			$particular = isset($form['particular']) ? $form['particular'] : [];
			$quantity = isset($form['quantity']) ? $form['quantity'] : [];
			$rate = isset($form['rate']) ? $form['rate'] : [];
			$total = isset($form['total']) ? $form['total'] : [];
			// Validate that all arrays have the same length
			if (count($particular) === count($quantity) && count($quantity) === count($rate)) {
				foreach ($particular as $index => $value) {
					$data = array(
						'customer_order' => $form['cust'], // Assuming 'cust' is properly passed
						'particular' => $particular[$index],  // Use array index
						'quantity' => $quantity[$index],
						'rate' => $rate[$index],
						'total' => $total[$index],
						'author' => $this->_author,
						'created' => $this->_created,
					);
					//   echo '<pre>';print_r($data);exit;
					$result = $this->getDefinedTable(Logic\CustomerDetailsTable::class)->save($data);
				}

				if ($result > 0) {
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('logic', ['action' => 'view', 'id' => $form['cust']]);
				}
			}

			// Handle failure
			$this->flashMessenger()->addMessage("error^ Failed to add customer details");
			return $this->redirect()->toRoute('logic', ['action' => 'view', 'id' => $this->_id]);
		}

		return new ViewModel([
			'cus_id' => $this->_id,
			'departments' => $this->getDefinedTable(Logic\LogisdetailsTable::class)->get($this->_id),
			// 'charges' => $this->getDefinedTable(Logic\ServiceTable::class)->get(['customer_order' => $this->_id]),
			'tranObj' => $this->getDefinedTable(Logic\TransportationsTable::class),
		]);
	}
	public function editcdtlAction()
	{
		$this->init();
		//echo '<pre>'; print_r($this->_id);exit;
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getpost();
			$particular = isset($form['particular']) ? $form['particular'] : [];
			$quantity = isset($form['quantity']) ? $form['quantity'] : [];
			$rate = isset($form['rate']) ? $form['rate'] : [];
			$total = isset($form['total']) ? $form['total'] : [];

			// Validate that all arrays have the same length
			if (count($particular) === count($quantity) && count($quantity) === count($rate)) {
				foreach ($particular as $index => $value) {
					$data = array(
						'id'	   		=> $form['id'][$index],
						'customer_order'    => $form['customer_order_id'],
						'particular' => $particular[$index],  // Use array index
						'quantity' => $quantity[$index],
						'rate' => $rate[$index],
						'total'       => $total[$index],
						'author'      => $this->_author,
						'created'     => $this->_created,
					);
					//echo '<pre>';print_r($form['customer_order_id']);exit;

					$result = $this->getDefinedTable(Logic\CustomerDetailsTable::class)->save($data);
				}

				// exit;
				if ($result > 0) {
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('logic', array('action' => 'view', 'id' => $form['customer_order_id']));
				}
			}
			// Handle failure
			$this->flashMessenger()->addMessage("error^ Failed to add customer details");
			return $this->redirect()->toRoute('logic', ['action' => 'view', 'id' => $this->_id]);
		}

		$ViewModel = new ViewModel(array(
			'id' => $this->_id,
			'cus_id' => $this->_id,
			'customer_order' => $this->getDefinedTable(Logic\LogisdetailsTable::class)->get($this->_id),
			'cdtl' => $this->getDefinedTable(Logic\CustomerDetailsTable::class)->get(array('customer_order' => $this->_id)),
		));
		$ViewModel->setTerminal(false);
		return $ViewModel;
	}

	public function deletequotationAction()
	{
		$this->init();
		$ids = $this->_id;
		$array_id = explode("_", $ids);
		$id = $array_id[0];
		//print_r($id);exit;
		try {
			$this->getDefinedTable(Logic\CustomerDetailsTable::class)->remove($id);

			$this->flashMessenger()->addMessage("success^ Successfully deleted quotation.");
		} catch (\Exception $e) {

			$this->flashMessenger()->addMessage("error^ Failed to remove quotation: " . $e->getMessage());
		}

		return $this->redirect()->toRoute('logic', ['action' => 'editcdtl', 'id' => $array_id[1]]);
	}

	public function commitAction()
	{
		$this->init();

		// Get the employee order by ID
		$pur_order = $this->getDefinedTable(Logic\LogisdetailsTable::class)->get($this->_id);

		foreach ($pur_order as $porder):
			// Update the status to 'committed' (4)
			$data = array(
				'id' => $this->_id,
				'status' => 4, // Mark as committed
				'author' => $this->_author,
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Logic\LogisdetailsTable::class)->save($data);

			if ($result):
				// Add a success message and redirect
				$this->flashMessenger()->addMessage("success^ Successfully committed quotation_no " . $porder['quotation_no']);
				return $this->redirect()->toRoute('logic', array('action' => 'view', 'id' => $this->_id));
			endif;
		endforeach;
	}


	public function getaddressAction()
	{
		$form = $this->getRequest()->getPost();
		$customerId = $form['customerId'];
		$client = $this->getDefinedTable(Logic\ClientTable::class)->get($customer_name);
		$selectedsup = $client[0]['address'];

		$address = $this->getDefinedTable(Logic\ClientTable::class)->get($selectedaddress);
		$address = "<option value=''></option>";
		foreach ($address as $addresses) {
			$isSelected = ($addresses['id'] == $selectedaddress) ? ' selected' : '';
			$supplier .= "<option value='" . $addresses['id'] . "'" . $isSelected . ">" . $addresses['address'] . "</option>";
		}
		echo json_encode(array(
			'address' => $address,
		));
		exit;
	}



	/////////////////// billcontroller//////////////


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
		$bill = $this->getDefinedTable(Logic\BillTable::class)->getDateWise('date', $year, $month, $client);
		// $sl = $this->getDefinedTable(Logic\BillTable::class)->getMaxSerial() + 1;
		return new ViewModel(array(
			'title'         => 'Bill',
			'minYear' => $this->getDefinedTable(Logic\BillTable::class)->getMin('date'),
			'bill' => $this->getDefinedTable(Logic\BillTable::class)->getAll(),
			'party' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'billdObj' => $this->getDefinedTable(Logic\BillDetailsTable::class),
			'bill' => $bill,
			'partyObj' => $this->getDefinedTable(Accounts\PartyTable::class),
			'data' => $data,

		));
	}
	public function addbillAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($this->_user->location, 'prefix');
			// $tmp_VCNo = $loc.'-'.$prefix.$date;
			$form = $this->getRequest()->getpost();
			$consignment = (!empty($form['consignment_type']) && is_array($form['consignment_type'])) ? $form['consignment_type'] : array('0');
			$consignment_type = implode(',', $consignment);
			//$getNo = $this->getDefinedTable(Logic\BillTable::class)->getLastNo();
			$billYear = date('Y', strtotime($form['date']));
			$getNo = $this->getDefinedTable(Logic\BillTable::class)->getLastNo($billYear);
			if ($getNo > 0) {
				$Number = $getNo + 1;
			} else {
				$Number = 1;
			}
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'bill_no'		=> $Number,
				// 'bill_r' => $form['bill_r'],//yesterday work
				'quotation_no' => $form['quotation_no'],
				// 'bill_order' =>$form['quotation_no'],//yesterday work
				'date'		  => $form['date'],
				'client'		  => $form['client'],
				'bl'		  => $form['bl'],
				'consignment_type' => $consignment_type,
				'noc'        => $form['noc'],
				'location'   => $form['location'],
				//'acchn'            => $acchn,
				'status' 			=> 2,
				'author' 	  	  => $this->_author,
				//'created'	  	  => $this->_created,   
			);
			//echo'<pre>';print_r($data );exit;
			$result = $this->getDefinedTable(Logic\BillTable::class)->save($data);
			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('logic', array('action' => 'bill'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the Bill ");
				return $this->redirect()->toRoute('logic', array('action' => 'bill'));
			endif;
		}
		$user_region = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_login_id, 'region');
		/* role=8-Western Union User
           role=6-casher*/
		if ($this->_login_role == 100 || $this->_login_role == 99 || $this->_login_role == 7 || $this->_login_role == 8 || $this->_login_role == 6):
			$regions = $this->getDefinedTable(Administration\RegionTable::class)->getAll();
		else:
			$regions = $this->getDefinedTable(Administration\RegionTable::class)->get(array('id' => $user_region));
		endif; //exit;
		//echo '<pre>';print_r($voucher);exit;
		$user_admin_location = $this->getDefinedTable(Administration\UsersTable::class)->get($this->_login_id, 'admin_location');
		return new ViewModel([
			'accn'  => $this->getDefinedTable(Accounts\BankaccountTable::class)->getAll(),
			'accObj'          => $this->getDefinedTable(Accounts\BankaccountTable::class),
			'client' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'qn'     => $this->getDefinedTable(Logic\LogisdetailsTable::class)->getqn(array('qt.status' => 4)), ////yesterday work
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'regions' => $regions,
			'userlocation' => $user_admin_location,
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll()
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
			$form = $this->getRequest()->getPost();
			$consignment = (isset($form['consignment_type']) && is_array($form['consignment_type'])) ? $form['consignment_type'] : [];
			$consignment_type = implode(',', $consignment);

			$Number = null;
			if (!empty($form['id'])) {
				$existingBill = $this->getDefinedTable(Logic\BillTable::class)->get($form['id']);
				if (!empty($existingBill) && isset($existingBill[0]['bill_no'])) {
					$Number = $existingBill[0]['bill_no'];
				}
			}
			if ($Number === null) {
				$Number = 1;
			}
			//echo '<pre>'; print_r($form); exit;
			  $data = array(
			'bill_no' => $Number,
			'id' => $form['id'],
			'date' => $form['date'],
			'location' => $form['location'],
			'client' => $form['client'],
			'consignment_type' => $consignment_type,
			'noc' => $form['noc'],
			'quotation_no' => $form['quotation_no'],
			'bl' => $form['bl'],
			'author' => $this->_author,
			'created' => $this->_created,
    );

			$result = $this->getDefinedTable(Logic\BillTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('logic', array('action'=>'bill'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit bill index");
				return $this->redirect()->toRoute('logic', array('action'=>'bill'));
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

		$billData = $this->getDefinedTable(Logic\BillTable::class)->get($this->_id);

		// get() returns array of arrays — grab first row
		$bdtls = (!empty($billData) && isset($billData[0])) ? $billData[0] : [];

		

		return new ViewModel(array(
			'id'           => $this->_id,
			'bill_id'      => isset($bdtls['id'])            ? $bdtls['id']            : 0,
			'date'         => isset($bdtls['date'])          ? $bdtls['date']          : date('Y-m-d'),
			'bill_no'      => isset($bdtls['bill_no'])       ? $bdtls['bill_no']       : '0000',
			'client'       => isset($bdtls['client'])        ? $bdtls['client']        : null,
			'location'     => isset($bdtls['location'])      ? $bdtls['location']      : null,
			'quotation_no' => isset($bdtls['quotation_no'])  ? $bdtls['quotation_no']  : '',
			'bl'           => isset($bdtls['bl'])            ? $bdtls['bl']            : '',
			'noc'          => isset($bdtls['noc'])           ? $bdtls['noc']           : '',
			'status'       => isset($bdtls['status'])        ? $bdtls['status']        : 0,
			'consignment_type' => isset($bdtls['consignment_type']) ? $bdtls['consignment_type'] : '',
			'bill_order'   => $bdtls, // pass the clean single row

			'billdtl'      => $this->getDefinedTable(Logic\BillDetailsTable::class)->get(array('bill_order' => $this->_id)),

			'grand_total' => isset($bdtls['grand_total']) ? $bdtls['grand_total'] : 0,

			'subhObj'      => $this->getDefinedTable(Accounts\SubheadTable::class),
			'partyObj'     => $this->getDefinedTable(Accounts\PartyTable::class),
			'locationObj'  => $this->getDefinedTable(Administration\LocationTable::class),
			'consObj'      => $this->getDefinedTable(Logic\ConsignmentTable::class),
			'accObj'       => $this->getDefinedTable(Accounts\BankaccountTable::class),
			'bankObj'      => $this->getDefinedTable(Administration\BankTable::class),
			'userObj'      => $this->getDefinedTable(Administration\UsersTable::class),
			'otObj'        => $this->getDefinedTable(Logic\LogisdetailsTable::class),
			'login_id'     => $this->_login_id,
		));
	}
	/**
	 * Add Bill Details Action
	 */
	/**
	 * Add Bill Details Action
	 */
	public function addbilldtlsAction()
{
    $this->init();

    if ($this->getRequest()->isPost()) {
        $form = $this->getRequest()->getPost();

        $subhead     = isset($form['subhead'])     ? $form['subhead']     : [];
        $description = isset($form['description']) ? $form['description'] : [];
        $unit        = isset($form['unit'])        ? $form['unit']        : [];
        $cpu         = isset($form['cpu'])         ? $form['cpu']         : [];
        $total       = isset($form['total'])       ? $form['total']       : [];
        $profit      = isset($form['profit'])      ? $form['profit']      : [];
        $gst         = isset($form['gst'])         ? $form['gst']         : [];
        $gst_amount  = isset($form['gst_amount'])  ? $form['gst_amount']  : [];

        $count  = count($subhead);
        $result = false;

        for ($i = 0; $i < $count; $i++) {

            if (empty($subhead[$i]) && empty($cpu[$i])) continue;

            $rowTotal = round((float)($cpu[$i] ?? 0) * (float)($unit[$i] ?? 0), 2);

$rowGstPercent = isset($gst[$i]) ? (float)$gst[$i] : 0;
$rowGstAmount  = isset($gst_amount[$i]) ? (float)$gst_amount[$i] : 0;

// Recalculate GST if missing
if ($rowGstAmount == 0 && $rowGstPercent > 0) {
    $rowGstAmount = round(($rowTotal * $rowGstPercent) / 100, 2);
} else {
    $rowGstAmount = round($rowGstAmount, 2);
}

$grandTotal = round($rowTotal + $rowGstAmount, 2);

            $data = [
                'bill_order'  => $form['bill'],
                'subhead'     => $subhead[$i],
                'description' => isset($description[$i]) ? $description[$i] : '',
                'qty'         => isset($unit[$i]) ? $unit[$i] : 0,
                'rate'        => isset($cpu[$i]) ? $cpu[$i] : 0,

                // ✅ FIXED FIELDS
                'gst'         => $rowGstPercent,
                'gst_amount'  => $rowGstAmount,

                'profit'      => isset($profit[$i]) ? $profit[$i] : 0,
                'total'       => $rowTotal,
                'grand_total' => $grandTotal,

                'author'      => $this->_author,
                'created'     => $this->_created,
            ];

            $result = $this->getDefinedTable(Logic\BillDetailsTable::class)->save($data);
        }

        if ($result) {
            $this->flashMessenger()->addMessage("success^Successfully Added");
            return $this->redirect()->toRoute('logic', ['action' => 'viewbill', 'id' => $form['bill']]);
        }

        $this->flashMessenger()->addMessage("error^Failed to add bill details");
        return $this->redirect()->toRoute('logic', ['action' => 'viewbill', 'id' => $this->_id]);
    }

    return new ViewModel([
        'bill_id' => $this->_id,
        'sheads'  => $this->getDefinedTable(Accounts\SubheadTable::class)->get(['head' => 17]),
        'gst'     => $this->getDefinedTable(Export\GstTable::class)->getAll(),
    ]);
}
	// //////////////////////////
	public function editbilldtlAction()
{
    $this->init();

    if ($this->getRequest()->isPost()) {
        $form = $this->getRequest()->getpost();

        $subhead     = isset($form['subhead'])     ? $form['subhead']     : [];
        $description = isset($form['description']) ? $form['description'] : [];
        $unit        = isset($form['unit'])        ? $form['unit']        : [];
        $cpu         = isset($form['cpu'])         ? $form['cpu']         : [];
        $total       = isset($form['total'])       ? $form['total']       : [];
        $profit      = isset($form['profit'])      ? $form['profit']      : [];
        $gst         = isset($form['gst'])         ? $form['gst']         : [];
        $gst_amount  = isset($form['gst_amount'])  ? $form['gst_amount']  : [];

        $bill_order_id = isset($form['bill_order_id']) ? (int)$form['bill_order_id'] : 0;

        if (
            count($subhead) === count($unit) &&
            count($description) === count($unit) &&
            count($unit) === count($cpu) &&
            count($cpu) === count($total) &&
            count($total) === count($profit)
        ) {
            $result = 0;

            foreach ($subhead as $index => $value) {

                $rowTotal = round((float)($cpu[$index] ?? 0) * (float)($unit[$index] ?? 0), 2);

$rowGstPercent = isset($gst[$index]) ? (float)$gst[$index] : 0;
$rowGstAmount  = isset($gst_amount[$index]) ? (float)$gst_amount[$index] : 0;

if ($rowGstAmount == 0 && $rowGstPercent > 0) {
    $rowGstAmount = round(($rowTotal * $rowGstPercent) / 100, 2);
} else {
    $rowGstAmount = round($rowGstAmount, 2);
}

$grandTotal = round($rowTotal + $rowGstAmount, 2);

                $data = array(
                    'id'          => isset($form['id'][$index]) ? $form['id'][$index] : null,
                    'bill_order'  => $bill_order_id,
                    'subhead'     => $subhead[$index],
                    'description' => $description[$index],
                    'qty'         => $unit[$index],
                    'rate'        => $cpu[$index],
                    'gst'         => $rowGstPercent,
                    'gst_amount'  => $rowGstAmount,
                    'profit'      => $profit[$index],
                    'total' => $rowTotal,
                    'grand_total' => $grandTotal,
                    'author'      => $this->_author,
                    'created'     => $this->_created,
                );

                $result = $this->getDefinedTable(Logic\BillDetailsTable::class)->save($data);
            }

            if ($result > 0) {
                $this->flashMessenger()->addMessage("success^ Successfully Updated");
                return $this->redirect()->toRoute('logic', array(
                    'action' => 'viewbill',
                    'id'     => $bill_order_id  // ✅ use extracted scalar ID
                ));
            }
        }

        // Handle failure
        $this->flashMessenger()->addMessage("error^ Failed to update bill details");
        return $this->redirect()->toRoute('logic', array(
            'action' => 'editbilldtl',
            'id'     => $this->_id  // ✅ stay on edit page on failure
        ));
    }

    // GET — load view data
    $billdetails = $this->getDefinedTable(Logic\BillDetailsTable::class)->get(array('bill_order' => $this->_id));
    $gstData     = $this->getDefinedTable(Export\GstTable::class)->getAll();

    $ViewModel = new ViewModel(array(
        'id'          => $this->_id,
        'bill_id'     => $this->_id,
        'bill_order'  => $this->_id,  // ✅ pass scalar ID not full object
        'billdetails' => is_array($billdetails) ? $billdetails : [],
        'sheads'      => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head" => 17)),
        'gst'         => is_array($gstData) ? $gstData : [],
    ));

    $ViewModel->setTerminal(false);
    return $ViewModel;
}


	public function deleteAction()
	{
		$this->init();
		$ids = $this->_id;
		$array_id = explode("_", $ids);
		//print_r($array_id);exit;
		$id = $array_id[0];
		try {
			$this->getDefinedTable(Logic\BillDetailsTable::class)->remove($id);

			$this->flashMessenger()->addMessage("success^ Successfully deleted Purchase Order.");
		} catch (\Exception $e) {

			$this->flashMessenger()->addMessage("error^ Failed to remove Purchase Order: " . $e->getMessage());
		}

		return $this->redirect()->toRoute('logic', ['action' => 'editbilldtl', 'id' => $array_id[1]]);
	}

	/**
	 * commit purchase order Action
	 * 
	 */
	public function commitsAction()
	{
		$this->init();
		$pur_order = $this->getDefinedTable(Logic\BillTable::class)->get($this->_id);
		$billdtls = $this->getDefinedTable(Logic\BillDetailsTable::class)->get(array('bill_order' => $this->_id));
		$total = 0;
		foreach ($billdtls as $dtl):
			$total += $dtl['total'];
			 $grandtotal+=$dtl['grand_total'];
		endforeach;
		foreach ($pur_order as $porder);
		$data = array(
			'id' => $this->_id,
			'status' => 4,
			'author' => $this->_author,
		);
		$partyid = $porder['client'];
		$subhead = $this->getDefinedTable(Accounts\SubheadTable::class)->get(['ref_id' => $partyid, 'sh.type' => 2]);
		foreach ($subhead as $sh);
		$data = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Logic\BillTable::class)->save($data);
		if ($result) {
			$location = $porder['location'];
			$region = $this->getDefinedTable(Administration\UsersTable::class)->getColumn(array('id' => $this->_author), 'region');
			$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($porder['location'], 'prefix');
			$prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn(25, 'prefix');
			$date = date('ym', strtotime(date('Y-m-d')));
			$tmp_VCNo = $loc . '-' . $prefix . $date;

			$results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);

			$pltp_no_list = array();
			foreach ($results as $re):
				array_push($pltp_no_list, substr($re['voucher_no'], -5));
			endforeach;
			$next_serial = max($pltp_no_list) + 1;
			switch (strlen($next_serial)) {
				case 1:
					$next_dc_serial = "0000" . $next_serial;
					break;
				case 2:
					$next_dc_serial = "000" . $next_serial;
					break;
				case 3:
					$next_dc_serial = "00" . $next_serial;
					break;
				case 4:
					$next_dc_serial = "0" . $next_serial;
					break;
				default:
					$next_dc_serial = $next_serial;
					break;
			}
			$voucher_no = $tmp_VCNo . $next_dc_serial;

			$dataT = array(
				'voucher_date' 		=> $porder['date'],
				'voucher_type' 		=> 4,
				'region'   			=> $region,
				'doc_id'   			=> "Billing",
				'doc_type'          => "Logistics-Bill",
				'voucher_no' 		=> $voucher_no,
				'voucher_amount' 	=> $grandtotal,
				'status' 			=> 3,
				'remark'			=> '',
				'author' 			=> $this->_author,
				'created' 			=> $this->_created,
				'modified' 			=> $this->_modified,
			);
			$resultTrans = $this->getDefinedTable(Accounts\TransactionTable::class)->save($dataT);
			if ($resultTrans):
				$tdetailsdata1 = array(
					'transaction' => $resultTrans,
					'voucher_dates' => $porder['voucher_date'],
					'voucher_types' => 4,
					'location' => $location,
					'activity' => $location,
					'currency' => 1,
					'against' => 0,
					'rate' => '0.000',
					'debit_sdr' => '0.000',
					'head' => '7',
					'sub_head' => $sh['id'],
					'bank_ref_type' => '',
					'cheque_no' => 'ref',
					'debit' => $grandtotal,
					'credit' => '0.000',
					'ref_no' => 'ref',
					'type' => '1',
					'status' => 3,
					'author' => $this->_author,
					'created' => $this->_created,
					'modified' => $this->_modified,
				);
				$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata1);
				foreach ($billdtls as $dtl):
					$total += $dtl['total'];
					$tdetailsdata = array(
						'transaction' => $resultTrans,
						'voucher_dates' => $porder['date'],
						'voucher_types' => 4,
						'location' => $location,
						'activity' => $location,
						'currency' => 1,
						'against' => 0,
						'rate' => '0.000',
						'debit_sdr' => '0.000',
						'head' => '17',
						'sub_head' => $dtl['subhead'], //NOT SAVED IN THE BILLDETAILS TABLE-directly fetching from subhead.
						'bank_ref_type' => '',
						'cheque_no' => 'tr', //$cheque_no[$i],
						'debit' => '0.00',
						'credit' => (isset($dtl['total'])) ? $dtl['total'] : '0.000', //(isset($credit[$i]))? $credit[$i]:'0.000',
						'ref_no' => 'te', //$reference[$i], 
						'type' => '1',
						'status' => 3,
						'author' => $this->_author,
						'created' => $this->_created,
						'modified' => $this->_modified,
					);
					$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);


					// ---------------- GST ENTRY ----------------
if (!empty($dtl['gst_amount']) && floatval($dtl['gst_amount']) > 0) {

    $gstdata = array(
        'transaction' => $resultTrans,
        'voucher_dates' => $porder['date'],
        'voucher_types' => 4,
        'location' => $location,
        'activity' => $location,
        'currency' => 1,
        'against' => 0,
        'rate' => '0.000',
        'debit_sdr' => '0.000',
        'head' => '14',
        'sub_head' => '251',
        'bank_ref_type' => '',
        'cheque_no' => 'tr',
        'debit' => '0.00',
        'credit' => $dtl['gst_amount'],
        'ref_no' => 'te',
        'type' => '1',
        'status' => 3,
        'author' => $this->_author,
        'created' => $this->_created,
        'modified' => $this->_modified,
    );

   $result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($gstdata);
}



					
				endforeach;
				if ($result1):
					
					$this->flashMessenger()->addMessage("success^ Successfully committed quotation_no " . $porder['quotation_no']);
					return $this->redirect()->toRoute('logic', array('action' => 'viewbill', 'id' => $this->_id));
				endif;
			endif;
		}
	}
}

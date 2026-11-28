<?php
namespace Fleet\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Accounts\Model As Accounts;
use Administration\Model As Administration;
use Hr\Model As Hr;
use Fleet\Model As Fleet;
use Stock\Model As Stock;

class VehicleController extends AbstractActionController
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
		$this->_userloc = $this->_user->location;
		
		$this->_id = $this->params()->fromRoute('id');
		
	    $this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		//$this->_dir =realpath($fileManagerDir);

		//$this->_safedataObj =  $this->SafeDataPlugin();
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();

	}
	/**
	 * vehicle index action
	 */
	public function indexAction()
	{
		$this->init();		
			
		return new ViewModel( array(
				'title' => "Vehicle Set up",
		));
	}
	/**
	 * Vehicle records 
	*/
	public function vehicleAction()
	{
		$this->init();
		return new ViewModel( array(
			'title' => " Transport ",
			'transport' => $this->getDefinedTable(Fleet\TransportTable::class)->getAll(),
			'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class),
			'assetObj'   	=> $this->getDefinedTable(Accounts\AssetsTable::class),
			'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
		));
	}
	/**
	 * addvehiclerecord Action
	 */
	public function addvehiclerecordAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();					
			$data = array(
				'license_plate'        => $form['license_plate'],
				'location'             => $form['location'],
				'region'             => $form['region'],
				'class'                => $form['class'], 					 
				'vehicle_code'         => $form['vehicle_code'],
				'registered_date'      => $form['registered_date'],
				'acquisition_date'     => $form['acquisition_date'],
				'make'                 => $form['make'],
				'model'                => $form['model'],
				'source_of_fund'       => $form['source_of_fund'],
		        'naked_vehicle_value'  => $form['naked_vehicle_value'],
		        'final_vehicle_value'  => $form['final_vehicle_value'],
		        'engine_no'            => $form['engine_no'],
		        'chasis_no'            => $form['chasis_no'],
		        'odometer_value'       => $form['odometer_value'],
		        'fuel_type'            => $form['fuel_type'],
		        'tank_capacity'        => $form['tank_capacity'],
		        'color'                => $form['color'],
		        'no_of_wheels'         => $form['no_of_wheels'],
		        'rim_size'             => $form['rim_size'],
				'insurance_company'    => $form['insurance_company'],
				'policy_no'            => $form['policy_no'],
				'sum_assured'          => $form['sum_assured'],
				'fuel_supplier'        => $form['fuel_supplier'],
				'supplier_book_no'     => $form['supplier_book_no'],
				'advance_ceiling'      => $form['advance_ceiling'],
				'remarks'              => $form['remarks'],
				'status' 		       => $form['vehicle_status'],
				'author'               => $this->_author,
				'created'              => $this->_created,
				'modified'             => $this->_modified
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\TransportTable::class)->save($data);
			if($result > 0){ 
				$tr_details = array(
					'transport'        => $result,
					'date_of_handing'  => $form['date_of_handing'],
					'employee'         => $form['employee'],
					'pool_designated'  => $form['pool_designated'],
					'driver'           => $form['driver'],
					'remarks' 	 	   => $form['remarks'],
					'author'    	   => $this->_author,
					'created'   	   => $this->_created,
					'modified'  	   => $this->_modified
				);
		     	$tr_details   = $this->_safedataObj->rteSafe($tr_details);
				$this->_connection->commit(); // commit transaction on success
			    $this->getDefinedTable(Fleet\TransportDetailsTable::class)->save($tr_details);								
				$this->flashMessenger()->addMessage("success^ Successfully add new transport");
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewvehicle', 'id' => $result));
			}
			else{
				$this->_connection->rollback(); // rollback transaction on failure
				$this->flashMessenger()->addMessage("error^ Failed to add new transport");
				return $this->redirect()->toRoute('transport');
			}		
		}	
		return new ViewModel( array(
			'title' 		  => "Add Vehicle Record",
			'user_loc'        => $this->_userloc,
			'regionObj'       => $this->getDefinedTable(Administration\RegionTable::class),
			'locationObj' 	  => $this->getDefinedTable(Administration\LocationTable::class),
			'activities'  	  => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'parties'   	  => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>9)),
			'employee_drivers'=> $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'vehiclepartObj'  => $this->getDefinedTable(Fleet\VehiclePartTable::class),
			'rowsets'         => $this->getDefinedTable(Accounts\AssetsTable::class)->getAsset(),
			'classesObj'      => $this->getDefinedTable(Fleet\VehicleClassTable::class),
			'makeObj'         => $this->getDefinedTable(Fleet\MakeTable::class),
			'pooldtnObj'      => $this->getDefinedTable(Fleet\TransportPDTable::class),
			'fuelObj'         => $this->getDefinedTable(Fleet\FuelTable::class),
			'employees'       => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
	    ));
	}
	
	/**
	 * editvehiclerecord Action
	 */
	public function editvehiclerecordAction()
	{
		$this->init();
		if($this->getRequest()->isPost()):
			$request= $this->getRequest();
			$form = $request->getPost();				
			$data = array(
				'id'                   => $form['transport_id'],
				'license_plate'        => $form['license_plate'],
'region'             => $form['region'],
				'location'             => $form['location'],
				'class'                => $form['class'], 					 
				'vehicle_code'         => $form['vehicle_code'],
				'registered_date'      => $form['registered_date'],
				'acquisition_date'     => $form['acquisition_date'],
				'make'                 => $form['make'],
				'model'                => $form['model'],
				'source_of_fund'       => $form['source_of_fund'],
		        'naked_vehicle_value'  => $form['naked_vehicle_value'],
		        'final_vehicle_value'  => $form['final_vehicle_value'],
		        'engine_no'            => $form['engine_no'],
		        'chasis_no'            => $form['chasis_no'],
		        'odometer_value'       => $form['odometer_value'],
		        'fuel_type'            => $form['fuel_type'],
		        'tank_capacity'        => $form['tank_capacity'],
		        'color'                => $form['color'],
		        'no_of_wheels'         => $form['no_of_wheels'],
		        'rim_size'             => $form['rim_size'],
				'insurance_company'    => $form['insurance_company'],
				'policy_no'            => $form['policy_no'],
				'sum_assured'          => $form['sum_assured'],
				'fuel_supplier'        => $form['fuel_supplier'],
				'supplier_book_no'     => $form['supplier_book_no'],
				'advance_ceiling'      => $form['advance_ceiling'],
				'remarks'              => $form['remarks'],
				'status' 		       => $form['vehicle_status'],
				'author'               => $this->_author,
				'modified'             => $this->_modified
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\TransportTable::class)->save($data);
			if($result > 0){ 
				$tr_details = array(
				    'id'               => $form['transport_dtls_id'],
					'transport'        => $result,
					'date_of_handing'  => $form['date_of_handing'],
					'employee'         => $form['employee'],
					'pool_designated'  => $form['pool_designated'],
				    'driver'           => $form['driver'],
					'remarks' 	 	   => $form['remarks'],
					'author'    	   => $this->_author,
					'modified'  	   => $this->_modified
				);
		     	$tr_details   = $this->_safedataObj->rteSafe($tr_details);
				$this->_connection->commit(); // commit transaction on success
			    $this->getDefinedTable(Fleet\TransportDetailsTable::class)->save($tr_details);								
				$this->flashMessenger()->addMessage("success^ Successfully updated new transport");
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewvehicle', 'id' => $result));
			}
			else{
				$this->_connection->rollback(); // rollback transaction on failure
				$this->flashMessenger()->addMessage("error^ Failed to updated transport");
				return $this->redirect()->toRoute('transport');
			}		
		endif;	
		return new ViewModel( array(
			'title' 		  => "Edit Transport",
			'user_loc'        => $this->_userloc,
			'regionObj'       => $this->getDefinedTable(Administration\RegionTable::class),
			'locationObj' 	  => $this->getDefinedTable(Administration\LocationTable::class),
			'activities'  	  => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'parties'   	  => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>9)),
			'employee_driver' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'rowsets'         => $this->getDefinedTable(Accounts\AssetsTable::class)->getAll(),
			'classesObj'      => $this->getDefinedTable(Fleet\VehicleClassTable::class),
			'makeObj'         => $this->getDefinedTable(Fleet\MakeTable::class),
			'fuelObj'         => $this->getDefinedTable(Fleet\FuelTable::class),
			'employees'       => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'transports'      => $this->getDefinedTable(Fleet\TransportTable::class)->get($this->_id),
			'transport_dtls'  => $this->getDefinedTable(Fleet\TransportDetailsTable::class)->get(array('transport' =>$this->_id)),
			'pooldtnObj'      => $this->getDefinedTable(Fleet\TransportPDTable::class),
	    ));
	}
	/**
	 *  View Vehicle Records 
	*/
	public function viewvehicleAction()
	{
		$this->init();
		return new ViewModel( array(
			'title'           => "View Transport",
			'transports'      => $this->getDefinedTable(Fleet\TransportTable::class)->get($this->_id),
			'transports_dtls' => $this->getDefinedTable(Fleet\TransportDetailsTable::class)->get(array('transport'=>$this->_id)),
			'locationObj' 	  => $this->getDefinedTable(Administration\LocationTable::class),
			'assetObj'   	  => $this->getDefinedTable(Accounts\AssetsTable::class),
			'employeeObj'     => $this->getDefinedTable(Hr\EmployeeTable::class),
			'fuelObj'         => $this->getDefinedTable(Fleet\FuelTable::class),
			'makeObj'         => $this->getDefinedTable(Fleet\MakeTable::class),
			'typeObj'         => $this->getDefinedTable(Fleet\TransportTypeTable::class),
			'pooldtnObj'      => $this->getDefinedTable(Fleet\TransportPDTable::class),
			'trans_histories' => $this->getDefinedTable(Fleet\TransportHistoryTable::class)->get(array('transport' =>$this->_id)),
		));
	}
	/**
	 * View trans history records 
	*/
	public function transhistoryAction()
	{
		$this->init();
		if($this->_id <= 0):
            $this->flashmessenger()->addMessage('notice^ Add Transport details first');
            return $this->redirect()->toRoute('vehicle', array('action' => 'addvehiclerecord'));
		endif;
		return new ViewModel( array(
			'title'           => " View Transport ",
			'id'              => $this->_id,
			'transports'      => $this->getDefinedTable(Fleet\TransportTable::class)->get($this->_id),
			'trans_histories' => $this->getDefinedTable(Fleet\TransportHistoryTable::class)->get(array('transport' =>$this->_id)),
			'typeObj'         => $this->getDefinedTable(Fleet\TransportTypeTable::class),
		));
	}
	/**
	 * addtranshistory Action
	*/
	public function addtranshistoryAction()
	{
		$this->init();		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest();
			$data=array(
				'transport'      => $this->_id,
				'recording_date' => $form->getPost('recording_date'),
				'type'           => $form->getPost('type'),
				'start_date'     => $form->getPost('start_date'),
				'end_date'       => $form->getPost('end_date'),
				'amount'         => $form->getPost('amount'),
				'author'         => $this->_author,
				'created'        => $this->_created,
				'modified'       => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable('Fleet\TransportHistoryTable')->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New transport history successfully added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add new New transport history");
			endif;
			return $this->redirect()->toRoute('vehicle', array('action' => 'transhistory', 'id' => $this->_id));
		}	
		$ViewModel = new ViewModel(array(
			'title' => 'Add Transport History',
			'id' => $this->_id,
			'typeObj' => $this->getDefinedTable(Fleet\TransportTypeTable::class),
		));

		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
    /**
	 *Edit transaction history action
	**/
	public function edittranshistoryAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data=array(
			    'id'             => $this->_id,
				'transport'      => $form['transport_his_id'], 
				'recording_date' => $form['recording_date'],
				'type'           => $form['type'],
				'start_date'     => $form['start_date'],
				'end_date'       => $form['end_date'],
				'amount'         => $form['amount'],
				'author'         => $this->_author,
				'modified'       => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable('Fleet\TransportHistoryTable')->save($data);
	
			if($result > 0):
			$this->flashMessenger()->addMessage("success^ Transport History successfully Updated");
			else:
			$this->flashMessenger()->addMessage("Failed^ Failed to Update Transport History");
			endif;
			return $this->redirect()->toRoute('vehicle', array('action' => 'transhistory', 'id' => $form['transport_his_id']));
		}
		$ViewModel = new ViewModel(array(
				'id'              => $this->_id,
				'title'           => 'Edit Transport History',
				'trans_histories' => $this->getDefinedTable('Fleet\TransportHistoryTable')->get($this->_id),
			    'typeObj'         => $this->getDefinedTable('Fleet\TransportTypeTable'),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
	 * View trans history records 
	*/
	public function transdetailAction()
	{
		$this->init();
		if($this->_id <= 0):
            $this->flashmessenger()->addMessage('notice^ Add Transport details first');
            return $this->redirect()->toRoute('vehicle', array('action' => 'addvehiclerecord'));
		endif;
		return new ViewModel( array(
			'title'           => " Transport ",
			'id'              => $this->_id,
			'transports'      => $this->getDefinedTable(Fleet\TransportTable::class)->get($this->_id),
			'trans_dtls'      => $this->getDefinedTable(Fleet\TransportDetailsTable::class)->get(array('transport' =>$this->_id)),
		    'pooldtnObj'      => $this->getDefinedTable(Fleet\TransportPDTable::class),
			'employeeObj'     => $this->getDefinedTable(Hr\EmployeeTable::class),

		));
	}
	/**
	 * addtranshistory Action
	*/
	public function addtransdetailAction()
	{
		$this->init();		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest();
			$data=array(
				'transport'       => $this->_id,
				'date_of_handing' => $form->getPost('date_of_handing'),
				'pool_designated' => $form->getPost('pool_designated'),
				'employee'        => $form->getPost('employee'),
				'driver'          => $form->getPost('driver'),
				'remarks'          => $form->getPost('remark'),
				'author'          => $this->_author,
				'created'         => $this->_created,
				'modified'        => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Fleet\TransportDetailsTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New transport details successfully added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add new New transport details");
			endif;
			return $this->redirect()->toRoute('vehicle', array('action' => 'transdetail', 'id' => $this->_id));
		}	
		$ViewModel = new ViewModel(array(
			'title'            => 'Add Transport Detail',
			'id'               => $this->_id,
			'pooldtnObj'       => $this->getDefinedTable(Fleet\TransportPDTable::class),
			'employee_drivers' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'employeeObj'      => $this->getDefinedTable(Hr\EmployeeTable::class),
		));

		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
    /**
	 *Edit transaction history action
	**/
	public function edittransdetailAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data=array(
			    'id'               => $this->_id,
				'transport'        => $form['transport_dtls_id'], 
				'date_of_handing'  => $form['date_of_handing'],
				'pool_designated'  => $form['pool_designated'],
				'employee'         => $form['employee'],
				'driver'           => $form['driver'],
				'remarks'          => $form['remarks'],
				'author'           => $this->_author,
				'modified'         => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Fleet\TransportDetailsTable::class)->save($data);
	
			if($result > 0):
			$this->flashMessenger()->addMessage("success^ Transport Detail successfully Updated");
			else:
			$this->flashMessenger()->addMessage("Failed^ Failed to Update Transport Detail");
			endif;
			return $this->redirect()->toRoute('vehicle', array('action' => 'transdetail', 'id' => $form['transport_dtls_id']));
		}
		$ViewModel = new ViewModel(array(
			'title'            => 'Edit Transport Detail',
			'id'               => $this->_id,
			'pooldtnObj'       => $this->getDefinedTable(Fleet\TransportPDTable::class),
			'employee_drivers' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'employeeObj'      => $this->getDefinedTable(Hr\EmployeeTable::class),
			'trans_dtls'       => $this->getDefinedTable(Fleet\TransportDetailsTable::class)->get($this->_id),
	        'transports'       => $this->getDefinedTable(Fleet\TransportTable::class)->get($this->_id),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
	 * Get Uom
	**/
	public function getUomAction()
	{
		$this->init();		
		$form = $this->getRequest()->getPost();		
		$itemID = $form['item_id'];
		
		$itemDtls = $this->getDefinedTable(Fleet\VehiclePartTable::class)->get($itemID);
		$itemuoms = $this->getDefinedTable(Stock\ItemUomTable::class)->get(array('ui.item'=>$itemID,'ui.costing_uom'=>'1'));
		$uom_for .="<option value=''></option>";
		foreach($itemDtls as $dtl):
			$uom_for .="<option value='".$dtl['st_uom_id']."' selected>".$dtl['st_uom_code']."</option>";		
		endforeach;	
		echo json_encode(array(
				'uom' => $uom_for,
		));
		exit;
	}
	/*
	 *repair Action
	*/
	public function repairAction()
     {
       $this->init();
	   $month = '';
	   $year = '';
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			
			$year = $form['year'];
			$month = $form['month'];
			if(strlen($month)==1){
				$month = '0'.$month;
			}
		}else{
			$month = ($month == '')?date('m'):$month;
			$year = ($year == '')? date('Y'):$year;
		}
		$month = ($month == '')?date('m'):$month;
		$year = ($year == '')? date('Y'):$year;
		
		$minYear = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->getMin('work_order_date');
		$minYear = ($minYear == "")?date('Y-m-d'):$minYear;
		$minYear = date('Y', strtotime($minYear));
		$data = array(
			'year' => $year,
			'month' => $month,
			'minYear' => $minYear,
		);
		$results = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->getLocDateWise('work_order_date',$year,$month,array('status'=>array(1,3)));
		//print_r($results); exit;
		return new ViewModel(array(
			'title' 	  => 'Repair',
			'data'        => $data,
			'repair_maintaneses' => $results,
		));                
     }
	/**
	 * Vehicle Repair  
	 */
	public function viewrepairAction()
	{
		$this->init();
		return new ViewModel( array(
		    'id'             =>$this->_id,
			'title'              => "View Vehicle Repair and Maintansese",
			'repair_maintaneses' => $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->get($this->_id),
			'RMObj'              => $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->get($this->_id),
			'RMDObject'          => $this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class),
			'locationObj' 	     => $this->getDefinedTable(Administration\LocationTable::class),
			'vehiclepartObj'     => $this->getDefinedTable(Fleet\VehiclePartTable::class),
			'transObj'   => $this->getDefinedTable(Accounts\TransactionTable::class),
			'uomObj'             => $this->getDefinedTable(Stock\UomTable::class),
			'userObj'   => $this->getDefinedTable(Administration\UsersTable::class),
		));
	}
	
	/**
	 * Get gettransportDetails Action
	**/
	public function gettransportDetailsAction()
	{
		$this->init();		
		$form = $this->getRequest()->getPost();		
		$assets_id = $form['assets_id'];
		
		$assetDtls = $this->getDefinedTable(Fleet\TransportTable::class)->get(array('vehicle_code' =>$assets_id));
		foreach($assetDtls as $dtl);
		$locs .="<option value='".$dtl['location_id']."'selected>".$dtl['location']."</option>";      
		$tr_details = $this->getDefinedTable(Fleet\TransportDetailsTable::class)->get(array('td.transport' =>$dtl['id']));
		$driver .="<option value=''></option>";
		foreach($tr_details as $tr_dtl):
		    $driver .="<option value='".$tr_dtl['driver_id']."'selected>".$tr_dtl['driver']."</option>";
        endforeach;			
		echo json_encode(array(
			'locs' => $locs,
			'driver' =>$driver,
		));
		exit;
	}
	/**
	 * addrepair Action
	 */
	public function addrepairAction()
	{
		$this->init();
		$location_id = $this->_userloc;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();					
			
			$location_prefix = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($location_id,'prefix');	
			$date = date('ym',strtotime($form['work_order_date']));			
			$tmp_RMNo = $location_prefix."RM".$date; 			
			$results = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->getMonthlyRM($tmp_RMNo);
			
			$rm_no_list = array();
			
			foreach($results as $result):
				array_push($rm_no_list, substr($result['repair_no'], 8));
			endforeach;
			
			$next_serial = max($rm_no_list) + 1;	
			switch(strlen($next_serial)){
				case 1: $next_rm_serial = "000".$next_serial; break;
				case 2: $next_rm_serial = "00".$next_serial;  break;
				case 3: $next_rm_serial = "0".$next_serial;   break;
				default: $next_rm_serial = $next_serial;       break;
			}
			
			$rm_no = $tmp_RMNo.$next_rm_serial;
	      
			$data = array(
				'repair_no'        => $rm_no,
				'work_order_date'  => $form['work_order_date'], 					 
				'transport'        => $form['transport'],
				'location'         => $form['location'],
				'driver'           => $form['transporter_fcb'],
				'cost_center'      => $form['cost_center'],
				'supplier'         => $form['supplier'],
				'work_order_ref'   => $form['work_order_ref'],
		        'total_amount'     => $form['rm_amount'],
				'remarks'          => $form['remarks'],
				'status' 		   => '1', 
				'author'           => $this->_author,
				'created'          => $this->_created,
				'modified'         => $this->_modified
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->save($data);
			if($result > 0){ 
				$service_item = $form['service_item'];
				$uom          = $form['uom'];
				$quantity     = $form['quantity'];
				$rate         = $form['rate'];
				$amount       = $form['amount'];
				$remarks      = $form['note'];
				for($i=0; $i < sizeof($service_item); $i++):
				if(isset($service_item[$i]) && is_numeric($quantity[$i])):
					$rm_details = array(
						'repair'         => $result,
						'service_item'   => $service_item[$i],
						'uom'            => $uom[$i],
						'quantity'  	 => $quantity[$i],
						'rate'      	 => $rate[$i],
						'amount'      	 => $amount[$i],
						'remarks' 	 	 => $remarks[$i],
						'author'    	 => $this->_author,
						'created'   	 => $this->_created,
						'modified'  	 => $this->_modified
					);
		     		$rm_details   = $this->_safedataObj->rteSafe($rm_details);
			     	$this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class)->save($rm_details);		
				endif; 		     
				endfor;
				$this->_connection->commit(); // commit transaction on success
				$this->flashMessenger()->addMessage("success^ Successfully updated Vehicle and Maintanese :". $rm_no);
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewrepair', 'id' => $result));
			}
			else{
				$this->_connection->rollback(); // rollback transaction on failuer
				$this->flashMessenger()->addMessage("error^ Failed to add new Vehicle and Maintanese");
				return $this->redirect()->toRoute('repair');
			}		
		}	
		return new ViewModel( array(
			'title' 		  => "Add Repair and Maintansese",
			'user_loc'        => $this->_userloc,
			'regionObj'       => $this->getDefinedTable(Administration\RegionTable::class),
			'locationObj' 	  => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'activities'  	  => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			// 'parties'   	  => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>9)),
			'parties'   	  => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'employee_driver' => $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.position_title'=>array(26,30,34,38,39,25))),
			'userObj'         => $this->getDefinedTable(Administration\UsersTable::class),
			'uomObj'          => $this->getDefinedTable(Stock\UomTable::class)->getAll(),
			'vehiclepartObj'  => $this->getDefinedTable(Fleet\VehiclePartTable::class),
			'rowsets'         => $this->getDefinedTable(Accounts\AssetsTable::class)->getAsset(),
	    ));
	}
	/**
	 * editrepair Action
	 */
	public function editrepairAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
		  $form = $this->getRequest()->getpost();
           			
		if($form['location'] == ""):
		     $this->flashMessenger()->addMessage("error^ Failed to update, Please select location");
		     return $this->redirect()->toRoute('vehicle', array('action'=>'editrepair','id'=>$form['repair_id']));
		else:
			$data = array(
				'id'               => $form['repair_id'],
				'work_order_date'  => $form['work_order_date'], 					 
				'transport'        => $form['transport'],
				'location'         => $form['location'],
				'driver'           => $form['transporter_fcb'],
				'cost_center'      => $form['cost_center'],
				'supplier'         => $form['supplier'],
				'work_order_ref'   => $form['work_order_ref'],
		        'total_amount'     => $form['rm_amount'],
				'remarks'          => $form['remarks'],
				'status' 		   => '1', 
				'author'           => $this->_author,
				'created'          => $this->_created,
				'modified'         => $this->_modified
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->save($data);
			if($result > 0){ 
			    $details_id   = $form['details_id'];
				$service_item = $form['service_item'];
				$uom          = $form['uom'];
				$quantity     = $form['quantity'];
				$rate         = $form['rate'];
				$amount       = $form['amount'];
				$remarks      = $form['note'];
				
				$delete_rows = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class)->getNotIn($details_id, array('repair' => $result));
				for($i=0; $i < sizeof($service_item); $i++):
				if(isset($service_item[$i]) && is_numeric($quantity[$i])):
					$rm_details = array(
						'id'             => $details_id[$i],
						'repair'         => $result,
						'service_item'   => $service_item[$i],
						'uom'            => $uom[$i],
						'quantity'  	 => $quantity[$i],
						'rate'      	 => $rate[$i],
						'amount'      	 => $amount[$i],
						'remarks' 	 	 => $remarks[$i],
						'author'    	 => $this->_author,
						'created'   	 => $this->_created,
						'modified'  	 => $this->_modified
					);
		     		$rm_details   = $this->_safedataObj->rteSafe($rm_details);
					$this->_connection->commit(); // commit transaction on success
			     	$this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class)->save($rm_details);		
				   	endif; 		     
				endfor;
				foreach($delete_rows as $delete_row):
					$this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class)->remove($delete_row['id']);
				endforeach;
				$rm_no = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->getColumn($form['repair_id'],'repair_no');
				$this->flashMessenger()->addMessage("success^ Successfully added new Vehicle and Maintanese :". $rm_no);
			}
			else{
				$this->_connection->rollback(); // rollback transaction on failure
				$this->flashMessenger()->addMessage("error^ Failed to add new Vehicle and Maintanese");
			}	
		  return $this->redirect()->toRoute('vehicle',array('action'=>'viewrepair','id'=>$form['repair_id']));	
        endif;		  
		}		
		return new ViewModel( array(
			'title' 		     => "edit Repair and Maintansese",
			'user_loc'           => $this->_userloc,
			'regionObj'          => $this->getDefinedTable(Administration\RegionTable::class),
			'locationObj' 	     => $this->getDefinedTable(Administration\LocationTable::class),
			'activities'  	     => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'parties'   	     => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>9)),
			'employee_driver'    => $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.position_title'=>array(26,30,34,38,39,25))),
			'userRoleObj'        => $this->getDefinedTable(Administration\UsersTable::class),
			'uomObj'             => $this->getDefinedTable(Stock\UomTable::class),
			'itemuomObj'         => $this->getDefinedTable(Stock\ItemUomTable::class),
			'vehiclepartObj'     => $this->getDefinedTable(Fleet\VehiclePartTable::class),
			'rowsets'            => $this->getDefinedTable(Accounts\AssetsTable::class)->getAll(),
			'repair_maintaneses' => $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->get($this->_id),
			'RMDObject'          => $this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class),
	    ));
	}
	/**
	 * commitrm Action
	 */
	public function commitrmAction()
    {
        $this->init();
        $location_id = $this->_userloc;
      	$rmDtls = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseDtlsTable::class)->get(array('rmd.repair'=>$this->_id));
      	if(sizeof($rmDtls) > 0){   
      	    $rmResults = $this->getDefaultTable("tp_repair")->select(array('id'=>$this->_id));
            foreach ($rmResults as $row):
               $repair_id = $row->id;
               $repair_no = $row->repair_no;
               $transport = $row->transport;
			   $location = $row->location;
			   $activity = $row->cost_center;
			   $voucher_amount = $row->total_amount;
            endforeach;
      	    $loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($location_id, 'prefix');
      	    $voucherType = '4'; //Journal
      	    $prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn($voucherType,'prefix');
      	     
      	    $date = date('ym',strtotime(date('Y-m-d')));
			$tmp_VCNo = $loc.$prefix.$date;
      	    $results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);
			$pltp_no_list = array();
			 foreach($results as $result):
				  array_push($pltp_no_list, substr($result['voucher_no'], 8));
			 endforeach;
			$next_serial = max($pltp_no_list) + 1;
				
			switch(strlen($next_serial)){
			case 1: $next_dc_serial = "000".$next_serial; break;
			case 2: $next_dc_serial = "00".$next_serial;  break;
			case 3: $next_dc_serial = "0".$next_serial;   break;
			default: $next_dc_serial = $next_serial;       break;
			}	
			$voucher_no = $tmp_VCNo.$next_dc_serial;
      	    $data1 = array(
				'voucher_date' => date('Y-m-d'),
				'voucher_type' => $voucherType,
				'doc_id' => $repair_no,
				'doc_type' => 'Vechicle Maintanese and Repair',
				'voucher_no' => $voucher_no,
				'voucher_amount' => $voucher_amount,
				'remark' => 'Vechicle Maintanese and Repairs',
				'status' => 3, // status commited
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
      	    );      	 
      	    $data1 = $this->_safedataObj->rteSafe($data1);
      	    $this->_connection->beginTransaction(); //***Transaction begins here***//
      	    $result = $this->getDefinedTable(Accounts\TransactionTable::class)->save($data1);
      	    $sub_headResults = $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.type'=>'1', 'sh.head'=>array('141','136'),'sh.ref_id'=>$transport));
			if($result > 0 && sizeof($sub_headResults) > 0){
			    foreach($sub_headResults as $row);				      	           	   
				$tdetailsdata = array(
					'transaction'  => $result,
					'location'     => $location,
					'activity'     => $activity,
					'head'         => $row['head_id'],
					'sub_head'     => $row['id'],
					'debit'        => $voucher_amount,
					'credit'       => '0.00',
					'ref_no'       => '',
					'type'         => '2', //System Generated
					'author'       => $this->_author,
					'created'      => $this->_created,
					'modified'     => $this->_modified,
				);              	  
				$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
				$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata); 
				if($result1 > 0){
				   $tdetailsdata1 = array(
						'transaction' 	=> $result,
						'location' 		=> $location,
						'activity' 		=> '5',
						'head' 			=> 102, // Expense Payable
						'sub_head' 		=> 21996,// Vechicle Maintanese bill
						'debit' 		=> '0.00',
						'credit' 		=> $voucher_amount,
						'ref_no'		=> '',
						'type' 			=> '2', //System Generated
						'author' 		=>$this->_author,
						'created' 		=>$this->_created,
						'modified' 		=>$this->_modified,
					);
				   $tdetailsdata1 = $this->_safedataObj->rteSafe($tdetailsdata1);
				   $result2 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata1);
          	        if($result2 > 0){					
          	        //update the receipt status to commit
          	        $repairData = array(
          	        	'id'          =>$this->_id,
          	            'transaction' =>$result,
          	            'status'      =>'3',
          	            'modified'    =>$this->_modified,
          	        );
          	        $result3 = $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->save($repairData);				
          	        $this->_connection->commit();
          	        $this->flashMessenger()->addMessage("success^ Repair and maintanese voucher Booked with transaction No. : ".$voucher_no);
          	        return $this->redirect()->toRoute('vehicle', array('action' =>'viewrepair', 'id'=>$this->_id));
					}
					 $this->getDefinedTable(Fleet\VehicleRepairMaintaneseTable::class)->updateRecords($repair_id,$result);			
				}		
				else{
					$this->flashMessenger()->addMessage("error^ Not able to commit and book the repair and maintanese");
					return $this->redirect()->toRoute('vehicle', array('action' =>'viewrepair', 'id'=>$this->_id));
				}
            }  
      	    else{
      	        $this->_connection->rollback();
      	        $this->flashMessenger()->addMessage("error^ Repair and maintanese voucher cannot be booked. Please contact Administrator to map the heads and sub heads");
      	        return $this->redirect()->toRoute('vehicle', array('action' =>'viewrepair', 'id'=>$this->_id));
      	    }		
        }		
  	    else{
        	$this->flashMessenger()->addMessage("error^ Not able to commit and book the repair and maintanese");
        	return $this->redirect()->toRoute('vehicle', array('action' =>'viewrepair', 'id'=>$this->_id));
        }      	
      	return new ViewModel(array(
      
      	));
    }
	/*
	 *vehicle requisition Action
	*/
	public function vehiclerequisitionAction()
     {
       $this->init();
	   $year ='';
	   $month = '';
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			
			$year = $form['year'];
			$month = $form['month'];
			if(strlen($month)==1){
				$month = '0'.$month;
			}
		}else{
			$month = ($month == '')?date('m'):$month;
			$year = ($year == '')? date('Y'):$year;
		}
		$month = ($month == '')?date('m'):$month;
		$year = ($year == '')? date('Y'):$year;
		
		$minYear = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->getMin('issue_date');
		$minYear = ($minYear == "")?date('Y-m-d'):$minYear;
		$minYear = date('Y', strtotime($minYear));
		$data = array(
			'year' => $year,
			'month' => $month,
			'minYear' => $minYear,
		);
		$results = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->getLocDateWise('issue_date',$year,$month,array('status'=>array(1,2,3)));
		return new ViewModel(array(
			'title' 	   => 'Vehicle Requisition',
			'data'         => $data,
			'requisitions' => $results,
		));                
     }
    /**
	 * addvehiclerequisition Action
	 */
	public function addvehiclerequisitionAction()
	{
		$this->init();
		$location_id = $this->_userloc;
		if($this->getRequest()->isPost()){
			
			$form = $this->getRequest()->getpost();					
			
			$location_prefix = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($location_id,'prefix');	
			$date = date('ym',strtotime($form['issue_date']));			
			$tmp_RQNo = $location_prefix."RQ".$date; 			
			$results = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->getMonthlyRQ($tmp_RQNo);
			
			$rq_no_list = array();
			foreach($results as $result):
				array_push($rq_no_list, substr($result['requisition_no'], 8));
			endforeach;
			$next_serial = max($rq_no_list) + 1;	
			switch(strlen($next_serial)){
				case 1: $next_rq_serial = "000".$next_serial; break;
				case 2: $next_rq_serial = "00".$next_serial;  break;
				case 3: $next_rq_serial = "0".$next_serial;   break;
				default: $next_rq_serial = $next_serial;       break;
			}	
			$rq_no = $tmp_RQNo.$next_rq_serial;
	      
			$data = array(
				'requisition_no'   => $rq_no,
				'issue_date'       => $form['issue_date'], 					 
				'transport'        => $form['transport'],
				'driver'           => $form['transporter_fcb'],
				'location'         => $form['location'],
				'total_quantity'   => $form['rq_quantity'],
				'previous_reading' => $form['previous_reading'],
				'current_reading'  => $form['current_reading'],
				'km_covered'       => $form['km_covered'],
				'remarks'          => $form['note'],
				'status' 		   => '1', 
				'author'           => $this->_author,
				'created'          => $this->_created,
				'modified'         => $this->_modified
			);
			//print_r($data); exit;
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->save($data);
			if($result > 0){ 
				$service_item = $form['service_item'];
				$uom          = $form['uom'];
				$quantity     = $form['quantity'];
				$remarks      = $form['note'];
				for($i=0; $i < sizeof($service_item); $i++):
				if(isset($service_item[$i]) && is_numeric($quantity[$i])):
						$rq_details = array(
							'requisition' => $result,
							'item'        => $service_item[$i],
							'uom'         => $uom[$i],
							'quantity'    => $quantity[$i],
							'remarks' 	  => $remarks[$i],
							'author'      => $this->_author,
							'created'     => $this->_created,
							'modified'    => $this->_modified
						);
					//print_r($rq_details); exit;
		     		$rq_details   = $this->_safedataObj->rteSafe($rq_details);
			     	$this->getDefinedTable(Fleet\VehicleRequisitionDtlsTable::class)->save($rq_details);		
				   	endif; 		     
				endfor;
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully added new Requisition :". $rq_no);
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewrequisition', 'id' => $result));
			}
			else{
				  $this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add new Requisition");
				return $this->redirect()->toRoute('vehiclerequisition');
			}		
		}	
		return new ViewModel( array(
			'title' 		=> "Add Vehicle Requisition",
			'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'employee_driver'=> $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'uomObj' => $this->getDefinedTable(Stock\UomTable::class)->getAll(),
			'vehiclepartObj' => $this->getDefinedTable(Fleet\VehiclePartTable::class),
			'rowsets' => $this->getDefinedTable(Accounts\AssetsTable::class)->getAsset(),
			'requisition_itemObj' => $this->getDefinedTable(Fleet\RequisitionItemTable::class),
	    ));
	}
    /**
	 * editvehiclerequisition Action
	 */
	public function editvehiclerequisitionAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();					
	      
			$data = array(
				'id'               => $form['requisition_id'],
				'issue_date'       => $form['issue_date'], 					 
				'transport'        => $form['transport'],
				'driver'           => $form['transporter_fcb'],
				'location'         => $form['location'],
				'total_quantity'   => $form['rq_quantity'],
				'previous_reading' => $form['previous_reading'],
				'current_reading'  => $form['current_reading'],
				'km_covered'       => $form['km_covered'],
				'remarks'          => $form['note'],
				'status' 		   => '1', 
				'author'           => $this->_author,
				'created'          => $this->_created,
				'modified'         => $this->_modified
			);
			//print_r($data); exit;
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->save($data);
			if($result > 0){ 
                $rquisition_dtls_id = $form['details_id'];
				$service_item = $form['service_item'];
				$uom          = $form['uom'];
				$quantity     = $form['quantity'];
				$remarks      = $form['note'];
				$delete_rows = $this->getDefinedTable(Fleet\VehicleRequisitionDtlsTable::class)->getNotIn($rquisition_dtls_id, array('requisition' => $result));

				for($i=0; $i < sizeof($service_item); $i++):
				if(isset($service_item[$i]) && is_numeric($quantity[$i])):
						$rq_details = array(
							'id'          => $rquisition_dtls_id,
							'requisition' => $result,
							'item'        => $service_item[$i],
							'uom'         => $uom[$i],
							'quantity'    => $quantity[$i],
							'remarks' 	  => $remarks[$i],
							'author'      => $this->_author,
							'created'     => $this->_created,
							'modified'    => $this->_modified
						);
					//print_r($rq_details); exit;
		     		$rq_details   = $this->_safedataObj->rteSafe($rq_details);
			     	$this->getDefinedTable(Fleet\VehicleRequisitionDtlsTable::class)->save($rq_details);		
				   	endif; 		     
				endfor;
                foreach($delete_rows as $delete_row):
					$this->getDefinedTable(Fleet\VehicleRequisitionDtlsTable::class)->remove($delete_row['id']);
				endforeach;
				$this->_connection->commit();
				$rq_no = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->getColumn($form['requisition_id'],'requisition_no');
				$this->flashMessenger()->addMessage("success^ Successfully updated Requisition :". $rq_no);
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewrequisition', 'id' => $result));
			}
			else{
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add new Requisition");
				return $this->redirect()->toRoute('vehiclerequisition');
			}		
		}	
		return new ViewModel( array(
			'title' 		=> "Edit Vehicle Requisition",
			'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
			'vehiclepartObj' => $this->getDefinedTable(Fleet\VehiclePartTable::class),
			'rowsets' => $this->getDefinedTable(Accounts\AssetsTable::class)->getAsset(),
            'requisitions' => $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->get($this->_id),
			'requisitions_dtls' => $this->getDefinedTable(Fleet\VehicleRequisitionDtlsTable::class)->get(array('requisition'=>$this->_id)),
	    ));
	}
	/**
	 * Vehicle requisition 
	*/
	public function viewrequisitionAction()
	{
		$this->init();
		return new ViewModel( array(
			'title' => "Vehicle Requisition",
			'requisitions' => $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->get($this->_id),
			'requisitions_dtls' => $this->getDefinedTable(Fleet\VehicleRequisitionDtlsTable::class)->get(array('requisition'=>$this->_id)),
			'uomObj' => $this->getDefinedTable(Stock\UomTable::class),
			'vehiclepartObj' => $this->getDefinedTable(Fleet\VehiclePartTable::class),
		));
	}
    /**
	 * Commit requisition 
	*/
    public function commitrequisitionAction()
      { 
      	$this->init();      
		$requisition_status = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->getColumn($this->_id,'status'); 
      	//change the status to cancel and revert the credit details table
		if($requisition_status != "3"){              
			$requisition_data = array(
				'id'  => $this->_id,
				'status' => '3',
				'modified' =>$this->_modified
			);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Fleet\VehicleRequisitionTable::class)->save($requisition_data);
			if($result){
				$this->_connection->commit(); // rollback transaction over failure
				$this->flashMessenger()->addMessage("success^ Requisition successfuly commited the requisition");
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewrequisition', 'id'=>$this->_id));
			}
			else{
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessenger()->addMessage("error^ Fail to commit the requisition");
				return $this->redirect()->toRoute('vehicle', array('action' =>'viewrequisition', 'id'=>$this->_id));
			} 
        }
        else{
            	$this->flashMessenger()->addMessage("error^ Not able to cancel the requisition");
            	return $this->redirect()->toRoute('vehicle', array('action' =>'viewrequisition', 'id'=>$this->_id));
        }              	
      	return new ViewModel(array());      	
      }
}

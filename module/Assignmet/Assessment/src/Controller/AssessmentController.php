<?php
namespace Assessment\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Laminas\Paginator\Paginator;
use Laminas\Paginator\Adapter\ArrayAdapter;
use Assessment\Model As Assessment; 
use Acl\Model As Acl;
use Hr\Model As Hr;
use Fleet\Model As Fleet;
use Administration\Model As Administration;
class AssessmentController extends AbstractActionController
{
    private $_container;
    protected $_table;       // Database table
    protected $_user;        // User details
    protected $_loginId;     // Logged-in user ID
    protected $_loginRole;   // Logged-in user role
    protected $_author;      // Author ID
    protected $_created;     // Created date
    protected $_modified;    // Modified date
    protected $_config;      // Configuration details
    protected $_dir;         // Default file directory
    protected $_id;          // Route parameter ID
    protected $_auth;        // Authentication service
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
	*IndexAction
	**/
	public function indexAction()
	{
		$this->init();		
			
		return new ViewModel( array(
				'title' => "Quarry Assessment",
		));   
	}

	/**
	 * Create AssessmentActions
	 **/
	public function assessmentAction()
	{
		$this->init();
		$page = (int) $this->params()->fromRoute('page', 1); 
		$itemsPerPage = 20;
		$assessmentTable = $this->getDefinedTable(Assessment\AssessmentTable::class);
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($assessmentTable->getAll()));
	

		$paginator->setCurrentPageNumber($page);
		$paginator->setItemCountPerPage($itemsPerPage);
		$paginator->setPageRange(8);
	

		return new ViewModel([
			'title' => 'Step 1 - Infrastructure Details',
			'paginator'      => $paginator, 
			'page'           => $page,        
			'itemsPerPage'   => $itemsPerPage,
			'assessment'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->getAll(),

		]);
	}

	/**
	 * Add AssessmentAction
	 **/
	public function addassessmentAction()
	{   
		$this->init();
		// $location =$this->_login_location;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			// $location_code = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($this->_login_location,'location_code');
			$app_no_data = array(
				'service_code'  =>'A',
				// 'location_code' => $location_code,
				'date'          => $this->_created,
				'column'        => 'application_no',
				'tableObj'      => $this->getDefinedTable(Assessment\AssessmentTable::class),
			);
			$application_no = $this->generateApplicationNo($app_no_data);
			$data = [
				'application_no'     =>$application_no,
			 	'date'		         =>$form['date'],
				'category'           => $form['categoryy'],
				'author' 	  	     => $this->_author,
	 		    'created'	  	     => $this->_created,
				'maxstep' 			 => 1,
				'status'             => 2,
				'author'  		     => $this->_author,
				'created'            => $this->_created,
				'modified'           => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
							$this->_connection->commit(); 
							$this->flashMessenger()->addMessage("success^ Successfully Added Applicant Details."); 	             
							return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$result));
						}else {
							$this->_connection->rollback();
							$this->flashMessenger()->addMessage("error^ Failed to add Applicant Details.");
							return $this->redirect()->toRoute('q/paginator', array('action'=>'addassessment','page'=>$this->_id, 'id'=>'0'));
						}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Add New Application',
			'application_id'       => $this->_id,
			'esec' => $this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'categories'            =>$this->getDefinedTable(Assessment\WorkcategoryTable::class)->getAll(),


		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**** generate unigue Id ***/
	public function generateApplicationNo($data)
	{
		$service_code = $data['service_code'];
		//  $location_code = $data['location_code'];
		$year = date('y', strtotime($data['date']));  
		$month = date('m', strtotime($data['date']));
		$prefix_no = $service_code . $year . $month;
		$column = $data['column'];
		$tableObj = $data['tableObj'];
		$results = $tableObj->getApplicationNo($prefix_no, $column);
		if (!$results) {
			$results = [];
		}
	
		$array_list = [];
		foreach ($results as $result) {
			array_push($array_list, substr($result[$column], 7)); 
		}
	
		$next_serial = (count($array_list) > 0) ? max($array_list) + 1 : 1;
		switch (strlen($next_serial)) {
			case 1: $next_tr_serial = "0000" . $next_serial; break;
			case 2: $next_tr_serial = "000" . $next_serial; break;
			case 3: $next_tr_serial = "00" . $next_serial; break;
			case 4: $next_tr_serial = "0" . $next_serial; break;
			default: $next_tr_serial = $next_serial; break;
		}
	
		return $application_no = $prefix_no . $next_tr_serial;
	}
	/** 
	 *  Edit AssessmentAction
	**/
	public function editassessmentAction()
	{   
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                        => $form['application_id'],
				'date'		  =>$form['date'],
				'category'     => $form['categoryy'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Edited Applcation.");
				return $this->redirect()->toRoute('q', array('action'=>'step1', 'id' =>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Applcation.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Applications',
			'assessmentdetails'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'categories'            =>$this->getDefinedTable(Assessment\WorkcategoryTable::class)->getAll(),
			
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
	 *  Step 1 overview 
	 *  @Assignment Process 
	 */
	public function step1Action()
	{
		$this->init();
		$application_id = $this->_id; 
	
		if (!$application_id) {
			$this->flashMessenger()->addMessage("error^ Invalid Application ID.");
			return $this->redirect()->toRoute('someRoute');
		}

		$application = $this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id);
		$applications = $this->getDefinedTable(Assessment\InfrastructureTable::class)->getByAssessmentId($this->_id);
		$explosives = $this->getDefinedTable(Assessment\ExplosiveTable::class)->getByAssessmentId($this->_id);
		$vechileassign = $this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id);
	
		return new ViewModel([
			'title'          => 'Step 1 - Infrastructure Details',
			'application'    => $application,
			'applications'   => $applications,
			'explosives'     => $explosives,
			'vechileassign'     => $vechileassign,
			'application_id' => $application_id,
		]);
	}
	/**
	 *  Application overview -- Direct to Step by Step
	 *  @Application Process 
	 **/
	public function overviewAction()
	{
		$this->init();
		$params = explode("-", $this->_id);
		$application_id =  $params['0'];
		if(sizeof($params)>1) {if($params['1'] > 0){
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}}
		$step = $this->getDefinedTable(Assessment\AssessmentTable::class)->getColumn($application_id,'maxstep');
		switch($step){
			case 1: return $this->redirect()->toRoute('q', array('action'=>'step1', 'id'=>$application_id));
					break;
			case 2: return $this->redirect()->toRoute('q', array('action'=>'step2', 'id'=>$application_id));
					break;
			case 3: return $this->redirect()->toRoute('q', array('action'=>'step3', 'id'=>$application_id));
					break;
			case 4: return $this->redirect()->toRoute('q', array('action'=>'step4', 'id'=>$application_id));
					break;
			default: return $this->redirect()->toRoute('q', array('action'=>'step4', 'id'=>$application_id));
					break;
		}
	}
	/** 
	 *  Add Infrastructure  Action
	 **/
	public function addinfrastructureAction()
	{   
		$this->init();
	   //$data = $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee();
	 // echo'<pre>';print_r($data);exit;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'assessment_id'      => $form['application_id'],
				'vehicle_no'         => $form['vehicle_no'],
				'driver_name'        => $form['driver_name'],
				'start_meter'        => $form['start_meter'],
				'hsd_issued'         => $form['hsd_issued'],
				'author'  		     => $this->_author,
				'modified'           => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\InfrastructureTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Added Infrastructure Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$data['assessment_id']));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add Infrastructure Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Add Infrastructure Details',
			'application_id'       => $this->_id, 
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getData($this->_id),
				
		   
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	

	public function getvehicleAction()
	{		
		$form = $this->getRequest()->getPost();
		$vehicleId = $form['vehicleId'];
		$vehicledtl = $this->getDefinedTable(Assessment\HiringvehicleTable::class)->get(array('company'=>$vehicleId));	 
		$vehicle = "<option value=''></option>";
		foreach($vehicledtl as $vehicledtls){
			$vehicle.="<option value='".$vehicledtls['id']."'>". $vehicledtls['vehicle']."</option>";
		}
		echo json_encode(array(
				'vehicle' => $vehicle,
		));
		exit;
	}


	/** 
	 *  Edit EditinfrastructureAction  Action
	 **/
	public function editinfrastructureAction()
	{   
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", $id);  //double id
		$infa_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			
			$data = [
				'assessment_id'         => $form['application_id'],
				'id'           => $form['infa_id'],
				'vehicle_no'         => $form['vehicle_no'],
				'driver_name'        => $form['driver_name'],
				'start_meter'        => $form['start_meter'],
				'hsd_issued'         => $form['hsd_issued'], 
				'author'  		        => $this->_author,
				'modified'              => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\InfrastructureTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Edited Infrastructure Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$data['assessment_id']));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Infrastructure Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		
		$ViewModel = new ViewModel([
			'title'                => 'Edit Infrastructure Details',
			'application_id'       => $this->_id, 
			'infrastructuredetails'     =>$this->getDefinedTable(Assessment\InfrastructureTable::class)->get($infa_id),
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** 
    *Add Addexplosive  Action
	 **/
	 public function addexplosiveAction()
	 {	
		 $this->init();
		 if($this->getRequest()->isPost())
		 {
			 $form = $this->getRequest()->getpost();
			 $data = array(
				 'assessment_id'          => $form['application_id'],
				 'no_ofexplosive'		  =>$form['no_ofexplosive'],
				 'explosive_name'		  =>$form['explosive_name'],
				 'blasters'               => $form['blasters'],
				 'author' 	  	          => $this->_author,
				 'created'	  	          => $this->_created,
				
			 );
			// echo'<pre>';print_r($data);exit;
			 $this->_connection->beginTransaction();
			 $result = $this->getDefinedTable(Assessment\ExplosiveTable::class)->save($data);
			 if($result){
				 $this->_connection->commit(); 
				 $this->flashMessenger()->addMessage("success^ Successfully Added Infrastructure Details."); 	             
				 return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$data['assessment_id']));
			 }else {
				 $this->_connection->rollback();
				 $this->flashMessenger()->addMessage("error^ Failed to add Infrastructure Details.");
				 return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			 }
		 }
		 $ViewModel = new ViewModel([
			 'title'                => 'Add Explosive',
			 'application_id'       => $this->_id, 
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getData($this->_id),
			 'explosive'     =>$this->getDefinedTable(Assessment\MasterexplosiveTable::class)->getAll(), 
		 ]);	
		 $ViewModel->setTerminal(True);
		 return $ViewModel;
	 }
	/** 
	 *  Edit editexplosiveAction  
	 **/
	public function editexplosiveAction()
	{   
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", $id);  //double id
		$explosive_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                   => $form['explosive_id'],
				'assessment_id'          => $form['application_id'],
				'no_ofexplosive'		  =>$form['no_ofexplosive'],
				'explosive_name'		  =>$form['explosive_name'],
				'specification'		      =>$form['specification'],
				'blasters'                => $form['blasters'],
				'author'  		          => $this->_author,
				'modified'                => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\ExplosiveTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Edited Explosive Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Explosive Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Explosive Details',
			'application_id'       => $this->_id, 
			'assessmentdetails'    =>$this->getDefinedTable(Assessment\ExplosiveTable::class)->get($explosive_id),
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getData($explosive_id),
			'explosive'     =>$this->getDefinedTable(Assessment\MasterexplosiveTable::class)->getAll($explosive_id),
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}


	/**
	 *  ADD Assign vehicle 
	 */
	public function addassignvehicleAction()
	{	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'assessment_id'      => $form['application_id'],
				'company' 		     => $form['company'],
				'vehicle_no' 		 => $form['vehicle_no'],
				'vehicle' 		     => $form['vehicle'],
				'start_meter'        => $form['start_meter'],
				'author' 	  	     => $this->_author,
				'created'	  	     => $this->_created,
			   
			);
		   // echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\TruckassignmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Assigned Trucks ."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$data['assessment_id']));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Assign Truck .");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Add Explosive',
			'application_id'       => $this->_id, 
		    'companys'        =>$this->getDefinedTable(Assessment\HiringcompanyTable::class)->getAll($this->_id),

		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	public function getvehiclessAction()
	{		
		$form = $this->getRequest()->getPost();
		$vehicleId = $form['vehicleId'];
		$vehicledtl = $this->getDefinedTable(Assessment\HiringvehicleTable::class)->get(array('company'=>$vehicleId));	 
		$vehicle = "<option value=''></option>";
		foreach($vehicledtl as $vehicledtls){
			$vehicle.="<option value='".$vehicledtls['id']."'>". $vehicledtls['vehicle']."</option>";
		}
		echo json_encode(array(
				'vehicle' => $vehicle,
		));
		exit;
	}


	/** 
	 *  Edit editassignvehicleAction
	 **/
	public function editassignvehicleAction()
	{   
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", $id);
		$assign_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [

				
				'assessment_id'      => $form['application_id'],
				'id'                 => $form['assign_id'],
				'company' 		     => $form['company'],
				'vehicle_no' 		 => $form['vehicle_no'],
				'vehicle' 		     => $form['vehicle'],
				'start_meter'        => $form['start_meter'],
				'author'  		          => $this->_author,
				'modified'                => $this->_modified
			];
			echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\TruckassignmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Edited Explosive Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Explosive Details.");
				return $this->redirect()->toRoute('q', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Explosive Details',
			'application_id'       => $this->_id, 
			'assign'     =>$this->getDefinedTable(Assessment\TruckassignmentTable::class)->get($assign_id),
			// 'assigns'     =>$this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id), 
			  'companys'        =>$this->getDefinedTable(Assessment\HiringcompanyTable::class)->getAll($this->_id),

		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
	 * Step 2 -- Attendence DETAILS
	  */
	public function step2Action()
	{
		$this->init();
		$application_id = $this->_id;
		$maxstep = $this->getDefinedTable(Assessment\AssessmentTable::class)->getColumn($application_id,'maxstep');
		if($maxstep < 2):
			$this->getDefinedTable(Assessment\AssessmentTable::class)->save(array('id'=>$application_id,'maxstep'=>'2'));
		endif;
		$applications = $this->getDefinedTable(Assessment\AssessmentTable::class)->get($application_id);
		
		$applicationTable = $this->getDefinedTable(Assessment\AssessmentTable::class)->get(['id'=>$application_id]);
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($applicationTable));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(20);
		$paginator->setPageRange(8);
		
		return new ViewModel([
			'title'               => 'Step 2- Extraction',
			'login_id'            =>$this->_login_id,
			// 'paginator'        => $paginator,
			'application'         =>$applications,
			'page'      	      => $page,
			'attendence'          =>$this->getDefinedTable(Assessment\AttendanceTable::class)->getByAssessmentId($this->_id),
		]);
	}                      
	 /**
	  * Step 3 -- Tips
	 **/
	public function step3Action()
	{
		$this->init();
		$application_id = $this->_id;
		$maxstep = $this->getDefinedTable(Assessment\AssessmentTable::class)->getColumn($application_id,'maxstep');
		if($maxstep < 3):
			$this->getDefinedTable(Assessment\AssessmentTable::class)->save(array('id'=>$application_id,'maxstep'=>'3'));
		endif;
		$applications = $this->getDefinedTable(Assessment\AssessmentTable::class)->get($application_id);
		
		$applicationTable = $this->getDefinedTable(Assessment\AssessmentTable::class)->get(['id'=>$application_id]);
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($applicationTable));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(20);
		$paginator->setPageRange(8);
		
		return new ViewModel([
			'title'               => 'Step 3- Trips',
			'login_id'            =>$this->_login_id,
			'application'         =>$applications,
			'page'      	      => $page,
			'extractiondetails'   =>$this->getDefinedTable(Assessment\ExtractionTable::class)->getByAssessmentId($this->_id),
		]);
	}
   /** 
	 *  Add AddAttendance  Action
   **/
	 public function addattendanceAction()
	 {   
		 $this->init();
		 if($this->getRequest()->isPost()){
			 $form = $this->getRequest()->getpost();
			 $data = [
				 'assessment_id'             => $form['application_id'],
				 'attendance_employee'       => $form['attendance_employee'],
				 'attendance_status'         => $form['attendance_status'],
				 'replacement_employee'      => $form['replacement_employee'],
				 'time'                      => $form['time'],
				 'late'                      => $form['late'],
				 'remarks'                   => $form['remarks'],
				 'author'  		             => $this->_author,
				 'modified'                  => $this->_modified
			 ];
			 //echo'<pre>';print_r($data);exit;
			 $this->_connection->beginTransaction();
			 $result = $this->getDefinedTable(Assessment\AttendanceTable::class)->save($data);
			 if($result){
				 $this->_connection->commit(); 
				 $this->flashMessenger()->addMessage("success^ Successfully Added Attendance Details."); 	             
				 return $this->redirect()->toRoute('q', array('action' => 'step2', 'id'=>$data['assessment_id']));
			 }else {
				 $this->_connection->rollback();
				 $this->flashMessenger()->addMessage("error^ Failed to add Attendance Details.");
				 return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			 }
		 }
		 $ViewModel = new ViewModel([
			 'title'                => 'Add Attendance Details',
			 'application_id'       => $this->_id, 
			 //'status'     =>$this->getDefinedTable(Assessment\StatusTable::class)->getAll($this->_id),
			 'bemployees'          => $this->getDefinedTable(Assessment\ExplosiveTable::class)->getByAssessmentId($this->_id), 
			 'employees'          => $this->getDefinedTable(Assessment\InfrastructureTable::class)->getByAssessmentId($this->_id), 
			 'employeestatus' => $this->getDefinedTable(Hr\EmployeeTable::class)->getEmpByStatus($this->_id),
			 'employeess' => $this->getDefinedTable(Hr\EmployeeTable::class)->getData($this->_id),

		 ]);	
		 $ViewModel->setTerminal(True);
		 return $ViewModel;
	 }
 /** 
	 *  Edit editattendance  Action
	 **/
	public function editattendanceAction()
	{   
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", $id); 
		$attendance_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'assessment_id'         => $form['application_id'],
				'id'           => $form['attendance_id'],
				'attendance_employee'       => $form['attendance_employee'],
				'attendance_status'         => $form['attendance_status'],
				'replacement_employee'      => $form['replacement_employee'],
				'time'                      => $form['time'],
				'late'                      => $form['late'],
				'remarks'                   => $form['remarks'],
				'author' 	  	            => $this->_author,
			    'created'	  	            => $this->_created,
			];
		//echo'<pre>';print_r($data);exit;
		$this->_connection->beginTransaction();
		$result = $this->getDefinedTable(Assessment\AttendanceTable::class)->save($data);
		if($result){
			$this->_connection->commit(); 
			$this->flashMessenger()->addMessage("success^ Successfully Edited Infrastructure Details."); 	             
			return $this->redirect()->toRoute('q', array('action' => 'step2', 'id'=>$data['assessment_id']));
		}else {
			$this->_connection->rollback();
			$this->flashMessenger()->addMessage("error^ Failed to Edit Infrastructure Details.");
			return $this->redirect()->toRoute('q', array('action'=>'step2','page'=>$this->_id, 'id'=>'0'));
		}
	}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Attendance',
			'application_id'       => $this->_id, 
			'attendances'          => $this->getDefinedTable(Assessment\AttendanceTable::class)->getByAssessmentId($this->_id), 
			'attendance'          => $this->getDefinedTable(Assessment\AttendanceTable::class)->get($attendance_id), 
			'employees'          => $this->getDefinedTable(Assessment\InfrastructureTable::class)->getByAssessmentId($this->_id), 
			'bemployees'          => $this->getDefinedTable(Assessment\ExplosiveTable::class)->getByAssessmentId($this->_id), 
			'status'     =>$this->getDefinedTable(Assessment\StatusTable::class)->getAll($this->_id),

		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/** 
	 *  Add budgets  Action
	 */
	public function addextractionAction()
	{   
		$this->init();
	//  $data = $this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id);
	//  echo'<pre>';print_r($data);exit;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'assessment_id'             => $form['application_id'],
				'company' 		     => $form['company'],
				'vehicle' 		     => $form['vehicle'],
				'start_meter' 		     => $form['start_meter'],
				'type_ofdispatche'          => $form['type_ofdispatche'],
				'aprox_weight'              => $form['aprox_weight'],
				'permit_no'                 => $form['permit_no'],
				'time'                      => $form['time'],
				'vehicle_no'                => $form['vehicle_no'],
				'weight'                    => $form['weight'],
				'author'  		            => $this->_author,
				'modified'                  => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\ExtractionTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Added Extraction Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step3', 'id'=>$data['assessment_id']));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add Extraction Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Add Extraction Details',
			'application_id'       => $this->_id,
			'Dispatchs'     =>$this->getDefinedTable(Assessment\DispatchedTable::class)->getAll($this->_id),
			'companys'        =>$this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id),
			'vehicle_no' => $this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id),


			
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	
	public function getvehiclesAction()
	{		
		$form = $this->getRequest()->getPost();
		$vehiclesId = $form['vehiclesId'];
		$vehicledtl = $this->getDefinedTable(Assessment\TruckassignmentTable::class)->get(array('company'=>$vehiclesId));	 
		$vehicle = "<option value=''></option>";
		foreach($vehicledtl as $vehicledtls){
			$vehicle.="<option value='".$vehicledtls['id']."'>". $vehicledtls['vehicle']."</option>";
		}
		echo json_encode(array(
				'vehicle' => $vehicle,
		));
		exit;
	}

	public function getvehiclenoAction()
	{		
		$form = $this->getRequest()->getPost();
		$vehiclenoId = $form['vehiclenoId'];
		$vehicledt2 = $this->getDefinedTable(Assessment\TruckassignmentTable::class)->get(array('vehicle'=>$vehiclenoId));	 
		foreach($vehicledt2 as $vehicledtls1):
			$vehicle_no.="<option value='".$vehicledtls1['id']."'>".$vehicledtls1['vehicle_no']."</option>";
		endforeach;
		echo json_encode(array(
				'vehicle_no' => $vehicle_no,
		));
		exit;
	}
	/** 
	 *  Edit editextractionAction
	 **/
	public function editextractionAction()
	{   
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", $id);
		$extraction_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                 => $form['extraction_id'],
			    'assessment_id'             => $form['application_id'],
				'company' 		     => $form['company'],
				'vehicle' 		     => $form['vehicle'],
				'start_meter' 		     => $form['start_meter'],
				'type_ofdispatche'          => $form['type_ofdispatche'],
				'aprox_weight'              => $form['aprox_weight'],
				'permit_no'                 => $form['permit_no'],
				'time'                      => $form['time'],
				'vehicle_no'                => $form['vehicle_no'],
				// 'weight'                    => $form['weight'],
				'author'  		            => $this->_author,
				'modified'                  => $this->_modified
			];
			echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\ExtractionTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Added Extraction Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step3', 'id'=>$data['assessment_id']));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add Extraction Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Extraction Details',
			'application_id'       => $this->_id, 
			'vehicles'     =>$this->getDefinedTable(Assessment\ExtractionTable::class)->get($extraction_id),
			'vehicless'     =>$this->getDefinedTable(Assessment\ExtractionTable::class)->getByAssessmentId($this->_id), 
			'Dispatchs'     =>$this->getDefinedTable(Assessment\DispatchedTable::class)->getAll($this->_id),
			'companys'        =>$this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id),
			'vehiclec' => $this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id),
			'vehicelno' => $this->getDefinedTable(Assessment\TruckassignmentTable::class)->getByAssessmentId($this->_id),

		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
    /** 
	 *  Edit editextractionAction
	 **/
	public function updateweighbridgeAction()
	{
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", $id);
		$extraction_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			
			$data = array(
				'assessment_id'         => $form['application_id'],
				'id'           => $form['extraction_id'],
				'weight'    => $form['weight'],
				'author'    => $this->_author,
				'created'   => $this->_created,
				'modified'  => $this->_modified,
			);
            //echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\ExtractionTable::class)->save($data);

			if ($result) {
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully Edited Budget Details.");
				return $this->redirect()->toRoute('q', array('action' => 'step3', 'id' => $data['assessment_id'])); 
			} else {

				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Budget Details.");
				return $this->redirect()->toRoute('q/paginator', array('action' => 'step1', 'page' => $this->_id, 'id' => '0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'     => 'Edit Applicant Details',
			'application_id'       => $this->_id, 
			'vehicles'     =>$this->getDefinedTable(Assessment\ExtractionTable::class)->get($extraction_id),
			'vehicless'     =>$this->getDefinedTable(Assessment\ExtractionTable::class)->getByAssessmentId($this->_id), 
			
		]);
		$ViewModel->setTerminal(true);
		return $ViewModel;
	}
	 /**
	  * Step 4 -- OVERVIEW
	 **/
	public function step4Action()
	{
		$this->init();
		$application_id = $this->_id;
		$maxstep = $this->getDefinedTable(Assessment\AssessmentTable::class)->getColumn($application_id,'maxstep');
		if($maxstep < 4):
			$this->getDefinedTable(Assessment\AssessmentTable::class)->save(array('id'=>$application_id,'maxstep'=>'4'));
		endif;
		$applications = $this->getDefinedTable(Assessment\AssessmentTable::class)->get($application_id);
		
		$applicationTable = $this->getDefinedTable(Assessment\AssessmentTable::class)->get(['id'=>$application_id]);
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($applicationTable));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(20);
		$paginator->setPageRange(8);
		return new ViewModel([
			'title'               => 'Step 4- Overview',
			'login_id'            =>$this->_login_id,
			'paginator'           => $paginator,
			'application'         => $applications,
			'page'      	      => $page,
			
		]);
	}
	/**
	 * Notification Action
	 **/
	public function notify($application_id,$privilege_id,$remarks = NULL)
	{
		$userlists='';
		$applications = $this->getDefinedTable(Protection\ProtectionWorkTable::class)->get($application_id);
		foreach($applications as $app);
		$privileges = $this->getDefinedTable(Administration\FlowPrivilegeTable::class)->get($privilege_id);
		foreach ($privileges as $flow) {
			$notify_msg = $app['application_no']." - ".$flow['description']."<br>[".$remarks."]";
			$notification_data = array(
				'route'         => 'q',
				'action'        => 'overview',
				'key' 		    => $application_id,
				'description'   => $notify_msg,
				'author'	    => $this->_author,
				'created'       => $this->_created,
				'modified'      => $this->_modified,   
			);
			//echo '<pre>';print_r($notification_data);exit;
			$notificationResult = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification_data);
			if($notificationResult > 0 ){
				$notification_array = explode("|", $flow['route_notification_to']);
				if(sizeof($notification_array)>0){
					for($k=0;$k<sizeof($notification_array);$k++){
						$focalusers=$this->getDefinedTable(Administration\FlowTransactionTable::class)->get(array('application'=>$application_id));
						foreach($focalusers as $applicationfocal):
						$focal_id = $applicationfocal['role_id'];
						if($notification_array[$k]=='2'){
							$location_id = $this->$this->getDefinedTable(Administration\LocationTable::class)->getColumn(array('district'=>$app['district']),'id');
							if($location_id){
								if(!empty($focal_id)):
								   $userlists = $this->getDefinedTable(Administration\UsersTable::class)->get(array('id'=>$focal_id,'role'=>$notification_array[$k], 'location'=>$location_id,'status'=>'1'));
								else:
								   $userlists = $this->getDefinedTable(Administration\UsersTable::class)->get(array('role'=>$notification_array[$k], 'location'=>$location_id,'status'=>'1'));
								endif;
							}
						}else{
							if(!empty($focal_id)):
							   $userlists = $this->getDefinedTable(Administration\UsersTable::class)->get(array('id'=>$focal_id,'role'=>$notification_array[$k],'status'=>'1'));
							   
							else:
							   $userlists = $this->getDefinedTable(Administration\UsersTable::class)->get(array('role'=>$notification_array[$k],'status'=>'1'));
							endif;
						}
						endforeach;
						
					}
				}
				//echo '<pre>';print_r($userlists);exit;
				$email_array = [];
				$loop_count = 1;
				foreach($userlists as $userlist):
					$notify_data = array(
						'notification' => $notificationResult,
						'user'    	   => $userlist['id'],
						'flag'    	   => '0',
						'desc'    	   => $notify_msg,
						'author'	   => $this->_author,
						'created'      => $this->_created,
						'modified'     => $this->_modified,  
					);
					if($flow['notification'] == 1){
						$notifyResult = $this->getDefinedTable(Acl\NotifyTable::class)->save($notify_data);
					}
					if($loop_count == 1){
						$recipient_email = $userlist['email'];
						$recipient_name = $userlist['name'];
					}else{
						array_push($email_array, ['email'=>$userlist['email'],'name'=>$userlist['name']]);
					}
					$loop_count += 1;
				endforeach;
				if($flow['email_notify'] == 1):
					$mail = array(
						'email'    => $recipient_email,
						'name'     => $recipient_name,
						'subject'  => 'DoC-CHS: Application No.'.$app['application_no'],
						'message'  => $notify_msg,
						'cc_array' => $email_array,
					);
					$this->EmailPlugin()->sendmail($mail);
				endif;
			}               	
		}
	}
}
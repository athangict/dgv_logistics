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

	public function indexAction()
	{
		$this->init();		
			
		return new ViewModel( array(
				'title' => "Quarry Assessment",
		));   
	}

	
	public function viewassessmentAction()
	{
		$this->init();
		$this->_id = $this->params()->fromRoute('id');
		$id = $this->_id;
		$array_id = explode("_", $id);
		$district = (sizeof($array_id) > 0) ? $array_id[0] : '-1';
		$block = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
		$category = (sizeof($array_id) > 2) ? $array_id[2] : '-1';
		$identity = (sizeof($array_id) > 3) ? $array_id[3] : '-1';
	
		if ($this->getRequest()->isPost()):
			$form = $this->getRequest()->getPost();
			$district = $form['district'];
			$block = $form['block'];
			$category = $form['category'];
			$identity = $form['identity'];
		endif;
	
		$data = array(
			'district' => $district,
			'block' => $block,
			'category' => $category,
			'identity' => $identity,
		);

		// echo '<pre>'; print_r($data); exit;
	
		$assessmentTable = $this->getDefinedTable(Assessment\AssessmentTable::class)->getAll($data);
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($assessmentTable));
	
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page); 
		$paginator->setItemCountPerPage(20);
		$paginator->setPageRange(8);
	
		return new ViewModel(array(
			'title' => 'Work Assessment',
			'paginator' => $paginator,
			'page' => $page,
			'data' => $data,
			'districtObj' => $this->getDefinedTable(Administration\DistrictTable::class),
			'statusObj' => $this->getDefinedTable(Acl\StatusTable::class),
		));
	}
	public function addassessmentAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				
				'date'		  =>$form['date'],
				'category'     => $form['categoryy'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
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
			'esec' => $this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'categories'            =>$this->getDefinedTable(Assessment\WorkcategoryTable::class)->getAll(),
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
/** 
	 *  Edit newassessment  Action
	 */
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

	public function generateApplicationNo($data)
	{
		$service_code = $data['service_code'];
		$location_code = $data['location_code'];
		$year = date('y',strtotime($data['date']));	
		$month = date('m',strtotime($data['date']));
		$prefix_no = $service_code.$location_code.$year.$month;
		$column = $data['column'];
		$tableObj = $data['tableObj'];

		$results = $tableObj->getApplicationNo($prefix_no,$column);
		$array_list = array();
		foreach($results as $result): 
			array_push($array_list, substr($result[$column], 7)); 
		endforeach;
		
		$next_serial = (sizeof($array_list) > 0)?max($array_list) + 1:1;
		switch(strlen($next_serial)){
			case 1: $next_tr_serial = "0000".$next_serial; break;
			case 2: $next_tr_serial = "000".$next_serial; break;
			case 3: $next_tr_serial = "00".$next_serial; break;
			case 4: $next_tr_serial = "0".$next_serial; break;
			default: $next_tr_serial = $next_serial; break; 
		}
		return $application_no = $prefix_no.$next_tr_serial;
	}


	/**
	 * Step 1 -- Applicant Details
	 */
	public function step1Action()
	{
		$this->init();
		$application_id = $this->_id;
		
		return new ViewModel(array(
			'title'             => 'Step 1-Infrastructure Details',
			'application'       => $this->getDefinedTable(Assessment\AssessmentTable::class)->get($application_id), 
			// 'identityObj'       => $this->getDefinedTable(Heritage\IdentityTable::class),
			// 'districtObj'       => $this->getDefinedTable(Administration\DistrictTable::class),
			// 'blockObj'          => $this->getDefinedTable(Administration\BlockTable::class),
			// 'applicanttypeObj'  =>$this->getDefinedTable(Protection\ApplicantTypeTable::class), 
			// 'ownershipObj'      => $this->getDefinedTable(Heritage\OwnownershipTable::class),
			// 'landtypeObj'       =>$this->getDefinedTable(Heritage\OwnlandtypeTable::class),  
			// 'categoryObj'       => $this->getDefinedTable(Heritage\CategoryTable::class), 
		));
	}

		/**
	 *  Application overview -- Direct to Step by Step
	 *  @Application Process 
	 */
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
	 *  Add Heritagedetails  Action
	 */
	
	 public function addinfrastructureAction()
	 {   
		 $this->init();
		///$data = $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee();
		//echo'<pre>';print_r($data);exit;
		 if($this->getRequest()->isPost()){
			 $form = $this->getRequest()->getpost();
			 $data = [
				 'application_id'           => $form['application_id'],
				 'vehicle_type'            => $form['vehicle_type'],
				 'vehicle_no'            => $form['vehicle_no'],
				 'operator'            => $form['operator'],
				 'start_meter'            => $form['start_meter'],
				 'hsd_issued'            => $form['hsd_issued'],
				 'author'  		            => $this->_author,
				 'modified'                  => $this->_modified
			 ];
			 //echo'<pre>';print_r($data);exit;
			 $this->_connection->beginTransaction();
			 $result = $this->getDefinedTable(Assessment\InfrastructureTable::class)->save($data);
			 if($result){
				 $this->_connection->commit(); 
				 $this->flashMessenger()->addMessage("success^ Successfully Added Infrastructure Details."); 	             
				 return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$result));
			 }else {
				 $this->_connection->rollback();
				 $this->flashMessenger()->addMessage("error^ Failed to add Infrastructure Details.");
				 return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			 }
		 }
		 $ViewModel = new ViewModel([
			 'title'                => 'Add Infrastructure Details',
			 'application_id'       => $this->_id, 
			 'vehicle_types'        =>$this->getDefinedTable(Assessment\VehicleTable::class)->getAll($this->_id),
			 'employees'     =>$this->getDefinedTable(Assessment\QuarryempTable::class)->getAll(),
			// 'employees'       => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			
		 ]);	
		 $ViewModel->setTerminal(True);
		 return $ViewModel;
	 }

	 
		/** 
	 *  Edit Heritagedetails  Action
	 */
	public function editinfrastructureAction()
	{   
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                        => $form['application_id'],
				'vehicle_type'            => $form['vehicle_type'],
				'vehicle_no'            => $form['vehicle_no'],
				'operator'            => $form['operator'],
				'spare_parts'            => $form['spare_parts'],
				'start_meter'            => $form['start_meter'],
				'end_meter'            => $form['end_meter'],
				'hsd_issued'            => $form['hsd_issued'],
				'hsd_cover'            => $form['hsd_cover'],
				'overtime'            => $form['overtime'], 
				'author'  		            => $this->_author,
				'modified'                  => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Edited Infrastructure Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Infrastructure Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Infrastructure Details',
			'infrastructuredetails'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'vehicle_types'        =>$this->getDefinedTable(Assessment\VehicleTable::class)->getAll($this->_id),
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}


	
	public function addexplosiveAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id'                        => $form['application_id'],
				'no_ofexplosive'		  =>$form['no_ofexplosive'],
				'blasters'     => $form['blasters'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Added Explosive Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step1', 'id'=>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add Explosive Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'addassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Add Explosive',
			'application_id'       => $this->_id, 
			//'employees'       => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'employees'     =>$this->getDefinedTable(Assessment\QuarryempTable::class)->getAll(),

			
			
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

		/** 
	 *  Edit Heritagedetails  Action
	 */
	public function editexplosiveAction()
	{   
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                        => $form['application_id'],
				'no_ofexplosive'		  =>$form['no_ofexplosive'],
				'blasters'     => $form['blasters'], 
				'author'  		            => $this->_author,
				'modified'                  => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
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
			//'employees'       => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'assessmentdetails'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'employees'     =>$this->getDefinedTable(Assessment\QuarryempTable::class)->getAll(),
	
		
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 * Step 2 -- BUDGET DETAILS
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
			'paginator'           => $paginator,
			'application'         =>$applications,
			'page'      	      => $page,
			
		]);
	}
	/** 
	 *  Add budgets  Action
	 */
	public function addextractionAction()
	{   
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                        => $form['application_id'],
				'type_ofdispatche'             => $form['type_ofdispatche'],
				'vehicle_no'             => $form['vehicle_no'],
				'author'  		            => $this->_author,
				'modified'                  => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Added Extraction Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step2', 'id'=>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add Extraction Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Add Extraction Details',
			'application_id'       => $this->_id,
			'vehicle_nos'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'Dispatchs'     =>$this->getDefinedTable(Assessment\DispatchedTable::class)->getAll($this->_id),

			
		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/** 
	 *  Edit editbudget  Action
	 */
	public function editextractionAction()
	{   
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                        => $form['application_id'],
				'type_ofdispatche'             => $form['type_ofdispatche'],
				'vehicle_no'             => $form['vehicle_no'],
				'author'  		            => $this->_author,
				'modified'                  => $this->_modified
			];
			//echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Edited Extraction Details."); 	             
				return $this->redirect()->toRoute('q', array('action' => 'step2', 'id'=>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Edit Extraction Details.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Extraction Details',
			'extractiondet'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),

		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	// /**
	//  * Step 3 -- ATTACHMENTS
	//  */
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
			'title'               => 'Step 3- Attachments & Attendance',
			'login_id'            =>$this->_login_id,
			'paginator'           => $paginator,
			'application'         =>$applications,
			'page'      	      => $page,
	
		]);
	}

    /** 
	 *  Add AddAttendance  Action
	 */
	
	 public function addattendanceAction()
	 {   
		 $this->init();
		 if($this->getRequest()->isPost()){
			 $form = $this->getRequest()->getpost();
			 $data = [
				 'id'                        => $form['application_id'],
				 'attendance_employee'            => $form['attendance_employee'],
				 'attendance_status'            => $form['attendance_status'],
				 'author'  		            => $this->_author,
				 'modified'                  => $this->_modified
			 ];
			 //echo'<pre>';print_r($data);exit;
			 $this->_connection->beginTransaction();
			 $result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			 if($result){
				 $this->_connection->commit(); 
				 $this->flashMessenger()->addMessage("success^ Successfully Added Attendance Details."); 	             
				 return $this->redirect()->toRoute('q', array('action' => 'step3', 'id'=>$result));
			 }else {
				 $this->_connection->rollback();
				 $this->flashMessenger()->addMessage("error^ Failed to add Attendance Details.");
				 return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			 }
		 }
		 $ViewModel = new ViewModel([
			 'title'                => 'Add Attendance Details',
			 'application_id'       => $this->_id, 
			 //'blasters' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			 //'vehicle_types'        =>$this->getDefinedTable(Assessment\AssessmentTable::class),
			 'status'     =>$this->getDefinedTable(Assessment\StatusTable::class)->getAll($this->_id),
			 'employees'     =>$this->getDefinedTable(Assessment\QuarryempTable::class)->getAll(),
			
		 ]);	
		 $ViewModel->setTerminal(True);
		 return $ViewModel;
	 }
/** 
	 *  Edit editattendance  Action
	 */
	public function editattendanceAction()
	{   
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = [
				'id'                        => $form['application_id'],
				'attendance_employee'            => $form['attendance_employee'],
				'attendance_status'            => $form['attendance_status'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			];
			echo'<pre>';print_r($data);exit;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Assessment\AssessmentTable::class)->save($data);
			if($result){
				$this->_connection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Attendance Applcation.");
				return $this->redirect()->toRoute('q', array('action'=>'step1', 'id' =>$result));
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to Attendance Applcation.");
				return $this->redirect()->toRoute('q/paginator', array('action'=>'viewassessment','page'=>$this->_id, 'id'=>'0'));
			}
		}
		$ViewModel = new ViewModel([
			'title'                => 'Edit Attendance',
			'assessmentdetails'     =>$this->getDefinedTable(Assessment\AssessmentTable::class)->get($this->_id),
			'status'     =>$this->getDefinedTable(Assessment\StatusTable::class)->getAll($this->_id),

		]);	
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	// /**
	//  * Step 4 -- OVERVIEW
	//  */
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
	 */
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
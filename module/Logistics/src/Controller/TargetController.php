<?php
namespace Logistics\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Administration\Model As Administration;
use Logistics\Model As Logistics;
use Acl\Model As Acl;

class TargetController extends AbstractActionController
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
	protected $_connection; // database connection
    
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
		//$this->_safedataObj = $this->SafeDataPlugin();
		//$this->_userloc = $this->_user->location;
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();
	}

// 	public function indexAction()
// {
//     $this->init();
//     $year = '';
//     $month = '';
//     $period = null; // Initialize to avoid undefined
//     $type = null;   // Initialize to avoid undefined
// 	$location = null;   // Initialize to avoid undefined
//     if ($this->getRequest()->isPost()) {
//         $form = $this->getRequest()->getPost();

//         $year = $form['year'];
//         $month = $form['month'];
//         $period = $form['period'] ?? null;
//         $type = $form['type'] ?? null;
// 		$location = $form['location'] ?? null;
//         $month = ($month == 0) ? date('m') : $month;
//         $year = ($year == 0) ? date('Y') : $year;
//     } else {
//         $month = ($month == 0) ? date('m') : $month;
//         $year = ($year == 0) ? date('Y') : $year;
//     }

//     $data = array(
//         'year' => $year,
//         'month' => $month,
//         'period' => $period,
//         'type' => $type,
// 		'location' => $location,
//     );
//     $target_results = $this->getDefinedTable(Logistics\TargetTable::class)->getAll();

//     return new ViewModel(array(
//         'target_results' => $target_results,
//         'statusObj'      => $this->getDefinedTable(Acl\StatusTable::class),
//         'data'           => $data,
//         'periodObj'      => $this->getDefinedTable(Logistics\TargetPeriodTable::class),
//         'typeObj'        => $this->getDefinedTable(Logistics\TargetTypeTable::class),
//         'activitytypeObj' => $this->getDefinedTable(Logistics\ActivitytypeTable::class),
//         'touristtypeObj' => $this->getDefinedTable(Logistics\TransactionTable::class),
//         'period'         => $period,  
//         'type'           => $type,
// 		'quaterObj'        => $this->getDefinedTable(Logistics\QuaterTable::class),
// 		'monthObj'        => $this->getDefinedTable(Logistics\MonthTable::class),
// 		'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
//         'locObj' => $this->getDefinedTable(Administration\LocationTable::class),
			
//     ));
// }
public function indexAction()
	{
		$this->init();
		$year = date('Y');
		$month = '-1'; // Default to all months
        $location ='-1';
		$period ='-1';
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$year = $form['year'] ?: $year;
			$month = $form['month'] ?: '-1';
			$location =$form['location'] ? : '-1';
			$period =$form['period'] ? : '-1';
		}
		$data = [
			'year' => $year,
			'month' => $month,
			'location' => $location,
			'period' => $period,
		]; 
		$target_results = $this->getDefinedTable(Logistics\TargetTable::class)->getDateWise($year, $month,$location,$period);
		// $target_results = $this->getDefinedTable(Logistics\TargetTable::class)->getAll()
		return new ViewModel([
			'title'			  => 'Group report',
			'data'      	  => $data, 
			'target_obj' 	  => $this->getDefinedTable(Logistics\TargetTable::class),
			'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
        	'locObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'target_results' => $this->getDefinedTable(Logistics\TargetTable::class)->getAll(),
			'quaterObj'        => $this->getDefinedTable(Logistics\QuaterTable::class),
		    'monthObj'        => $this->getDefinedTable(Logistics\MonthTable::class),
			'periodObj'      => $this->getDefinedTable(Logistics\TargetPeriodTable::class),
			'subperiodObj'      => $this->getDefinedTable(Logistics\TargetPeriodTable::class),
			'perObj'=> $this->getDefinedTable(Logistics\TargetPeriodTable::class),
			'target_results' =>$target_results
		]);
	}
	/** 
	 * Add Purchase Order Action
	 */
	public function addtargetAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'year'          => $form['year'],
					'location'          => $form['location'],
					'period'          => $form['period'],
					'sub_period'          => $form['subperiod'],
					'types'          => $form['types'],
					'target'        => $form['target'],
					
					'status' 			=> 2, 
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Logistics\TargetTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Target :");
				return $this->redirect()->toRoute('target', array('action' =>'viewtarget', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Target");
				return $this->redirect()->toRoute('target', array('action' =>'addtarget'));
			}		
		}		
		return new ViewModel( array(
				//'user_location' => $this->_userloc,
				'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class),
				'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				'target_type'	=> $this->getDefinedTable(Logistics\TargetTypeTable::class)->getAll(),
				'target_period'	=> $this->getDefinedTable(Logistics\TargetPeriodTable::class)->getAll(),
				'locObj' => $this->getDefinedTable(Administration\LocationTable::class),
				
		));		 
	}
	public function edittargetAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'id'					=> $this->_id,
					'year'          => $form['year'],
					'location'          => $form['location'],
					'period'          => $form['period'],
					'types'          => $form['types'],
					'target'        => $form['target'],
					'status' 				=> 2, 
					'author'           		=> $this->_author,
					'modified'         		=> $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Logistics\TargetTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully editted target :");
				return $this->redirect()->toRoute('target', array('action' =>'viewtarget', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Tender");
				return $this->redirect()->toRoute('target', array('action' =>'edittarget','id'=>$this->_id));
			}		
		}		
		return new ViewModel( array(
				//'activitytype'        => $this->getDefinedTable(Logistics\ActivitytypeTable::class)->getAll(),
				//'touristtype'        => $this->getDefinedTable(Logistics\TransactionTable::class)->getAll(),
				'target_type'	=> $this->getDefinedTable(Logistics\TargetTypeTable::class)->getAll(),
				'target_period'	=> $this->getDefinedTable(Logistics\TargetPeriodTable::class)->getAll(),
				'target'	=> $this->getDefinedTable(Logistics\TargetTable::class)->get($this->_id),
				'regions'     => $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				
		));		
	}
	public function viewtargetAction()
	{
		$this->init();
		$target = $this->getDefinedTable(Logistics\TargetTable::class)->get($this->_id);
		return new ViewModel(array(
			'target' => $target,
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'periodObj'        => $this->getDefinedTable(Logistics\TargetPeriodTable::class),
			'typeObj'        => $this->getDefinedTable(Logistics\TargetTypeTable::class),
			'activitytypeObj'        => $this->getDefinedTable(Logistics\ActivitytypeTable::class),
			//'touristtypeObj'        => $this->getDefinedTable(Logistics\TouristtypeTable::class),
			'quaterObj'        => $this->getDefinedTable(Logistics\QuaterTable::class),
			'monthObj'        => $this->getDefinedTable(Logistics\MonthTable::class),
			'locObj' => $this->getDefinedTable(Administration\LocationTable::class),
			
		) );
	}








		/**
	 * commit Action
	 * 
	 */
	public function commitAction(){
		$this->init();
		
		$data = array(
				'id'			=>$this->_id,
				'status' 		=> 4,
				'author'	    => $this->_author,
				'modified'      => $this->_modified,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Logistics\TargetTable::class)->save($data);
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('target',array('action'=>'index','id'=>$this->_id));
		
	}
	/**
	 * getsubtype - Get sub type based on type
	 * **/
	public function getsubtypeAction()
	{
		$form = $this->getRequest()->getPost();
		$id =$form['id'];
		if($id==3){
			$list= $this->getDefinedTable(Logistics\ActivitytypeTable::class)->getAll();
		}
		elseif($id==4){
			$list= $this->getDefinedTable(Logistics\TransactionTable::class)->getAll();	
		
		}
		$sub = "<option value=''>None</option>";
		foreach($list as $lists):
			if($id==3){
			$sub.="<option value='".$lists['id']."'>".$lists['name']."</option>";
			}
			elseif($id==4){
				$sub.="<option value='".$lists['id']."'>".$lists['transaction']."</option>";
			}
			else{
				$sub = "<option value='0'></option>";
			}
		endforeach;
		echo json_encode(array(
				'subtype' => $sub,
		));
		exit;
	}
	/**
	 * getsubtype - Get sub type based on type
	 * **/
	public function getsubperiodAction()
	{
		$form = $this->getRequest()->getPost();
		$id =$form['id'];
		if($id==1){
			$list= $this->getDefinedTable(Logistics\QuaterTable::class)->getAll();
		}
		elseif($id==2){
			$list= $this->getDefinedTable(Logistics\MonthTable::class)->getAll();	
		
		}
		$sub = "<option value=''>None</option>";
		foreach($list as $lists):
			if($id==3){
				$sub = "<option value='0'></option>";
			}
			
			else{
				$sub.="<option value='".$lists['id']."'>".$lists['name']."</option>";
			}
		endforeach;
		echo json_encode(array(
				'subperiod' => $sub,
		));
		exit;
	}

	// public function addtargetdtlsAction()
	// {
	// 	$this->init();
		
	// 	if($this->getRequest()->isPost()){
	// 		$form = $this->getRequest()->getpost();						
	// 		$data = array(
    //                 'product'               => $form['product_id'],
	// 				'pd_date'               => $form['pd_date'],
	// 				'manure'                => $form['manure'],
	// 				'manure_amt'            => $form['manure_amt'],
	// 				'fertilizer'            => $form['fertilizer'],
    //                 'fertilizer_amt'		=> $form['fertilizer_amt'],
    //                 'mulching'              => $form['mulching'],
    //                 'mulching_amt'              => $form['mulching_amt'],
    //                 'mulching_qty'              => $form['mulching_qty'],
    //                 'pest'                  => $form['pest'],
    //                 'weeding'               => $form['weeding'],
    //                 'harvest'               => $form['harvest'],
    //                 'irrigation'            => $form['irrigation'],
	// 				'remarks'               => $form['remarks'],
	// 				// 'status' 			=> 2, 
	// 				// 'author'           => $this->_author,
	// 				// 'created'          => $this->_created,
	// 				// 'modified'         => $this->_modified,
	// 		);
	// 		$data   = $this->_safedataObj->rteSafe($data);
	// 		$result = $this->getDefinedTable(Agri\ProductDetailsTable::class)->save($data);
	// 		if($result > 0){ 
	// 			$this->flashMessenger()->addMessage("success^ Successfully added new Target :");
	// 			return $this->redirect()->toRoute('production', array('action' =>'viewproduct','id'=>$form['product_id']));
	// 		}
	// 		else{
	// 			$this->flashMessenger()->addMessage("error^ Failed to add new Target");
	// 			return $this->redirect()->toRout('production', array('action' =>'viewproduct','id'=>$form['product_id']));
	// 		}		
	// 	}		
	// 	$ViewModel = new ViewModel([
	// 		'title' => 'Add Product Details',
    //         'product_id'    => $this->_id,
	// 		'item' 	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
	// 		'irrigation' 	=> $this->getDefinedTable(Agri\IrrigationTypeTable::class)->getAll(),
	// 		'pest' 	=> $this->getDefinedTable(Agri\PestManagementTable::class)->getAll(),
	// 		'mulching' 	=> $this->getDefinedTable(Agri\MethodTable::class)->getAll(),
	// 		'manure_uom'     	=> $this->getDefinedTable(Stock\UomTable::class)->getAll(),
	// 		'fertilizer_uom'     	=> $this->getDefinedTable(Stock\UomTable::class)->getAll(),
			
			
	// 	]);
	// 	$ViewModel->setTerminal(True);
	// return $ViewModel;	 
	// }

	
}
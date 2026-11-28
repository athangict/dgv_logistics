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
class LogisticreportController extends AbstractActionController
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


	public function lreportsAction()
	{	
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$start_date = $form['start_date'];
			$end_date = $form['end_date'];
			$client = $form['client'];    
		}else{
			$start_date =date('Y-m-d');
		    $end_date   = date('Y-m-d');
			$client='-1';
		}	
		$data = array(
			'start_date' => $start_date,
            'end_date' => $end_date,
			'client' => $client,
		);
		  return new ViewModel(array(
			'title'         => 'Bill',
			'minYear' => $this->getDefinedTable(Logic\BillTable::class)->getMin('date'),
			'bill' =>$this->getDefinedTable(Logic\BillTable::class)->getclient($data,'total'),
			'party'=> $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
			'partyObj' => $this->getDefinedTable(Accounts\PartyTable::class),
			'nocObj' => $this->getDefinedTable(Logic\BillTable::class),
			'consiObj' => $this->getDefinedTable(Logic\ConsignmentTable::class),
			'valueObj' => $this->getDefinedTable(Logic\BillDetailsTable::class),
			'data' => $data,
			'consObj'  =>  $this->getDefinedTable(Logic\ConsignmentTable::class),
			
		));
    }

	public function reportAction()
{
    $this->init();
    
     // Extract parameters from `_id` (if needed)
	 $array_id = explode("_", (string) ($this->_id ?? ''));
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
   
    $filteredData = $this->getDefinedTable(Logic\CashmemoTable::class)->getReportByUser($data, $start_date, $end_date);
	
    return new ViewModel([
        'title' => 'Report',
		'data' => $data,
		'paginator' => $this->getDefinedTable(Logic\CashmemoTable::class)->getReportByUser($data, $start_date, $end_date),
		'locations' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
        'locObj' => $this->getDefinedTable(Administration\LocationTable::class),
		'sheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array("head"=>32)),
		'subhObj' => $this->getDefinedTable(Accounts\SubheadTable::class),
		'parties' => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
        'partiesObj' => $this->getDefinedTable(Accounts\PartyTable::class),
    
     ]);
}


public function overallreportAction()
{
    $this->init();

    $array_id = explode("_", (string) ($this->_id ?? ''));
    $location = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
    $subhead = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
    $name = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
    $client = '-1';

    if ($this->getRequest()->isPost()) {
        $form = $this->getRequest()->getPost();
        $location = $form['location'] ?? '-1';
        $subhead = $form['subhead'] ?? '-1';
        $name = $form['name'] ?? '-1';
        $client = $form['client'] ?? '-1';
        $start_date = $form['start_date'] ?? date('Y-m-d');
        $end_date = $form['end_date'] ?? date('Y-m-d');
    } else {
        $location = '-1';
        $subhead = '-1';
        $name = '-1';
        $client = '-1';
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
    }

    // Common data filters
    $data = [
        'location'    => $location,
        'subhead'     => $subhead,
        'name'        => $name,
        'client'      => $client,
        'start_date'  => $start_date,
        'end_date'    => $end_date,
    ];

    // Fetching both datasets
    $billData = $this->getDefinedTable(Logic\BillTable::class)->getclient($data, 'total');
    $cashMemoData = $this->getDefinedTable(Logic\CashmemoTable::class)->getReportByUser($data, $start_date, $end_date);

    return new ViewModel([
        'title'         => 'Overall Report',
        'data'          => $data,
        'bill'          => $billData,
        'cashmemo'      => $cashMemoData,

        // Optional: provide paginator if needed
        'paginator'     => $cashMemoData, // for pagination in view

        // Support data
        'minYear'       => $this->getDefinedTable(Logic\BillTable::class)->getMin('date'),
        'party'         => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),
        'parties'       => $this->getDefinedTable(Accounts\PartyTable::class)->getAll(),

        // Object references
        'partyObj'      => $this->getDefinedTable(Accounts\PartyTable::class),
        'partiesObj'    => $this->getDefinedTable(Accounts\PartyTable::class),
        'locObj'        => $this->getDefinedTable(Administration\LocationTable::class),
        'sheads'        => $this->getDefinedTable(Accounts\SubheadTable::class)->get(['head' => 32]),
        'subhObj'       => $this->getDefinedTable(Accounts\SubheadTable::class),
        'nocObj'        => $this->getDefinedTable(Logic\BillTable::class),
        'consiObj'      => $this->getDefinedTable(Logic\ConsignmentTable::class),
        'valueObj'      => $this->getDefinedTable(Logic\BillDetailsTable::class),
        'consObj'       => $this->getDefinedTable(Logic\ConsignmentTable::class),

        // Dropdown filters
        'locations'     => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
    ]);
}


}

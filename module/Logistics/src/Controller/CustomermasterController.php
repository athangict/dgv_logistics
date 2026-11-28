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
use Administration\Model As Administration;
class CustomermasterController extends AbstractActionController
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
	public function cusmasterAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Master',
			'customer' => $this->getDefinedTable(Logic\CustomerTable::class)->getAll(),
			
		));
    }

	public function gstAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'GST',
			'amount' => $this->getDefinedTable(Logic\GstTable::class)->getAll(),
			
		));
    }

	 public function addgstAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'gst'		  =>$form['gst'],
	
			);
			$result = $this->getDefinedTable(Logic\GstTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'gst'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the gst ");
				return $this->redirect()->toRoute('masters', array('action'=>'gst'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'amount' => $this->getDefinedTable(Logic\GstTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
	/**
     *  Add Customer  Action
     */
	 public function addcustomerAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'customer_type'		  =>$form['customer_type'],
				'description' 	 		  =>$form['description'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,   
			);
			$result = $this->getDefinedTable(Logic\CustomerTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'cusmaster'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the cusmaster ");
				return $this->redirect()->toRoute('masters', array('action'=>'cusmaster'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'customer' => $this->getDefinedTable(Logic\CustomerTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 }  
	/**
     *  Edit Action
    */
	public function editcustomerAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'customer_type'	  =>$form['customer_type'],
				'description'	  =>$form['description'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\CustomerTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'cusmaster'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit cusmaster");
				return $this->redirect()->toRoute('masters', array('action'=>'cusmaster'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'type' => $this->getDefinedTable(Logic\CustomerTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }

	
    public function indexAction()
    {	
		$this->init();
        return new ViewModel(array(
				'title' => 'Dashboard',
				// 'menus' => $this->getDefinedTable(Acl\AclTable::class)->renderDashboard($this->_user),
		));
    }

	public function consignmentsAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Customer',
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
			
		));
    }
	public function addconsignmentsAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'consignment'		  =>$form['consignment'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,   
			);
			$result = $this->getDefinedTable(Logic\ConsignmentTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the consignments ");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
    
	/**
     *  Edit Action
    */
	public function editconsignmentsAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'consignment'	  =>$form['consignment'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\ConsignmentTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
		/***--------------------  Vechicles view Action ---------------***/
	public function transportationAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Customer',
			'transportation' => $this->getDefinedTable(logic\TransportationsTable::class)->getAll(),
			
		));
    }
	public function addtransportationAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'transportation_type'		  =>$form['transportation_type'],
				'modified' 	  	  => $this->_created,
			    'created'	  	  => $this->_created,   
			);
			$result = $this->getDefinedTable(Logic\TransportationsTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'transportation'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the transportation ");
				return $this->redirect()->toRoute('masters', array('action'=>'transportation'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'transportation' => $this->getDefinedTable(Logic\TransportationsTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
    
	/***  Edit Action ***/
	public function edittransportationAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
				'transportation_type'		  =>$form['transportation_type'],
				// 'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\TransportationsTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'transportation'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'transportation'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'transportation' => $this->getDefinedTable(Logic\TransportationsTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
		/***----------------------------------------------  country  Action --------------------------------------------------***/
	public function addcountryAction()
	{
		$this->init();
	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'country' => $form['country'],
					'created' =>$this->_created,
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Logic\CountryTable::class)->save($data);
	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Type of Country status successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Country status");
			endif;
			return $this->redirect()->toRoute('masters',array('action' => 'country'));			 
		}
		$ViewModel = new ViewModel(array(
		));		 
		$ViewModel->setTerminal(True);
		return $ViewModel;	
	}
	public function countryAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Country',
			'country' => $this->getDefinedTable(logic\CountryTable::class)->getAll(),
			
		));
    }
	public function editcountryAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
				'country'		  =>$form['country'],
				// 'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\CountryTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'country'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'country'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'country' => $this->getDefinedTable(Logic\CountryTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	// ///////////////////////////////////////////port/////////////////////////////////////////////
	public function portAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Customer',
			'port' => $this->getDefinedTable(logic\PortTable::class)->getAll(),
			
		));
    }
	public function addportAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'port_of_entry'		  =>$form['port_of_entry'],
			    'created'	  	  => $this->_created,   
			);
			$result = $this->getDefinedTable(Logic\PortTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'port'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the port ");
				return $this->redirect()->toRoute('masters', array('action'=>'port'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'port' => $this->getDefinedTable(Logic\PortTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 

	 public function editportAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
				'port_of_entry'		  =>$form['port_of_entry'],
				// 'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\PortTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'port'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'port'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'port' => $this->getDefinedTable(Logic\PortTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	 // ///////////////////////////////////////////District/////////////////////////////////////////////
	public function clientAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'district',
			'dzo' => $this->getDefinedTable(logic\ClientTable::class)->getAll(),
			
		));
    }
	public function addclientAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'customer_name'		  =>$form['customer_name'],
				'address'		  =>$form['address'],
				'contact'		  =>$form['contact'],
			    'created'	  	  => $this->_created,   
				'modified'	  	  => $this->_modified,  
			);
			$result = $this->getDefinedTable(Logic\ClientTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'client'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the client ");
				return $this->redirect()->toRoute('masters', array('action'=>'client'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'dzo' => $this->getDefinedTable(Logic\ClientTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 

	 ///////////////////////////////////////////////////////////
	 public function MemoinfoAction()
	 {	
		 $this->init();
		   return new ViewModel(array(
			 'title'         => 'district',
			 'memo' => $this->getDefinedTable(logic\MemoTable::class)->getAll(),
			 
		 ));
	 }

	 public function addmemoinfoAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'contact'		  =>$form['contact'],
				'location'		  =>$form['location'],
				'email'		  =>$form['email'],
		        'account' =>$form['account']
			);
			$result = $this->getDefinedTable(Logic\MemoTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'memoinfo'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the memoinfo ");
				return $this->redirect()->toRoute('masters', array('action'=>'memoinfo'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'memo' => $this->getDefinedTable(Logic\MemoTable::class)->getAll(),
			
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
	  // ///////////////////////////////////////////Edit/////////////////////////
	 public function editmemoinfoAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
				'contact'		  =>$form['contact'],
				'location'		  =>$form['location'],
				'email'		  =>$form['email'],
				'account' =>$form['account']
			);
			$result = $this->getDefinedTable(Logic\MemoTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'memoinfo'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'memoinfo'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'memo' => $this->getDefinedTable(Logic\MemoTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	  // ///////////////////////////////////////////Services/////////////////////////////////////////////
	  
	public function serviceAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'district',
			'service' => $this->getDefinedTable(logic\ServiceTable::class)->getAll(),
			
		));
    }
	public function editclientAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
				'customer_name'		  =>$form['customer_name'],
				'address'		  =>$form['address'],
				'contact'		  =>$form['contact'],
				// 'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created, 
			);
			$result = $this->getDefinedTable(Logic\ClientTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'client'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'client'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'client' => $this->getDefinedTable(Logic\ClientTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	public function addserviceAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'service_charge'		  =>$form['service_charge'],
			    'created'	  	  => $this->_created,   
				'modified'	  	  => $this->_modified,  
			);
			$result = $this->getDefinedTable(Logic\ServiceTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'service'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the service ");
				return $this->redirect()->toRoute('masters', array('action'=>'service'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'service' => $this->getDefinedTable(Logic\ServiceTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
	 public function editserviceAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
				'service_charge'		  =>$form['service_charge'],
				// 'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created, 
			);
			$result = $this->getDefinedTable(Logic\ServiceTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'service'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'service'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'service' => $this->getDefinedTable(Logic\ServiceTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	   // ///////////////////////////////////////////Load/////////////////////////////////////////////
	public function loadAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Load type',
			'load' => $this->getDefinedTable(logic\LoadTypeTable::class)->getAll(),
			
		));
    }
	public function addloadAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'load_type'		  =>$form['load_type'],
				
			    'created'	  	  => $this->_created,   
				'modified'	  	  => $this->_modified,  
			);
			$result = $this->getDefinedTable(logic\LoadTypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'load'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the load ");
				return $this->redirect()->toRoute('masters', array('action'=>'load'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'load' => $this->getDefinedTable(logic\LoadTypeTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
	 public function editloadAction()
	 {	
		 $this->init();
		 if($this->getRequest()->isPost())
		 {
			 $form = $this->getRequest()->getpost();
			 $data = array(
				 'id'	   		  =>$form['id'],
				 'load_type'		  =>$form['load_type'],
				 // 'author' 	  	  => $this->_author,
				 'created'	  	  => $this->_created, 
			 );
			 $result = $this->getDefinedTable(Logic\LoadTypeTable::class)->save($data);
			 if($result > 0): 
				 $this->flashMessenger()->addMessage("success^ Successfully Edited");
				 return $this->redirect()->toRoute('masters', array('action'=>'load'));
			 else:
				 $this->flashMessenger()->addMessage("error^ Failed to edit goods");
				 return $this->redirect()->toRoute('masters', array('action'=>'load'));
			 endif;
		 }
		 $ViewModel = new ViewModel(array(
			 'load' => $this->getDefinedTable(Logic\LoadTypeTable::class)->get($this->_id),
		 ));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	 }


	 public function amountAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Customer',
			'amount' => $this->getDefinedTable(Logic\AmountTable::class)->getAll(),
			
		));
    }
	public function addamountAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'amount'		  =>$form['amount'],
	
			);
			$result = $this->getDefinedTable(Logic\AmountTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'amount'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the amount ");
				return $this->redirect()->toRoute('masters', array('action'=>'amount'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'amount' => $this->getDefinedTable(Logic\AmountTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
    /**
     *  Edit amount
    */
	public function editamountAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'amount'		  =>$form['amount'],
			   
			);
			$result = $this->getDefinedTable(Logic\AmountTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'amount'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'amount'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'amount' => $this->getDefinedTable(Logic\AmountTable::class)->get($this->_id)
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }

	/**
     *  Edit Action
    */
	public function editcosignmentsAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'consignment'	  =>$form['consignment'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\ConsignmentTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }


	public function natureoftransitionAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Customer',
			// 'amount' => $this->getDefinedTable(Logic\OtherchargesTable::class)->getAll(),
			'natureoftransition' => $this->getDefinedTable(Logic\NatureoftransitionsTable::class)->getAll(),
			
		));
    }

	public function addnatureoftransitionAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'natureoftransition'		  =>$form['natureoftransition'],
				// 'amount'		  =>$form['amount'],
	
			);
			$result = $this->getDefinedTable(Logic\NatureoftransitionsTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('masters', array('action'=>'natureoftransition'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the natureoftransition ");
				return $this->redirect()->toRoute('masters', array('action'=>'natureoftransition'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			// 'amount' => $this->getDefinedTable(Logic\OtherchargesTable::class)->getAll(),
			'natureoftransition' => $this->getDefinedTable(Logic\NatureoftransitionsTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	 } 
    /**
     *  Edit Action
    */
	public function editnatureAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'natureoftransition'		  =>$form['natureoftransition'],
			);
			$result = $this->getDefinedTable(Logic\NatureoftransitionsTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'natureoftransition'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'natureoftransition'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'natureoftransition' => $this->getDefinedTable(Logic\NatureoftransitionsTable::class)->get($this->_id)
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit Action
    */
	public function editotherchargesAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'consignment'	  =>$form['consignment'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Logic\ConsignmentTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit goods");
				return $this->redirect()->toRoute('masters', array('action'=>'consignments'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'consignment' => $this->getDefinedTable(Logic\ConsignmentTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
}

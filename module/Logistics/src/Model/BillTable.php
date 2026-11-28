<?php
namespace Logistics\Model;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\ResultSet\HydratingResultSet;
use Laminas\Db\Adapter\AdapterAwareInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;
class BillTable extends AbstractTableGateway 
{
	protected $table = 'logic_bill'; //tablename

	public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }	

	/**
	 * Return All records of table
	 * @return Array
	 */
	public function getAll()
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table);
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	
	/**
	 * Return records of given condition array | given id
	 * @param Int | Array $param
	 * @return Array
	 */
	public function get($param)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
			   ->where($where);
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	
	/**
	 * Return column value of given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getColumn($param, $column)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$fetch = array($column);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns($fetch);
		$select->where($where);
	
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		foreach ($results as $result):
		   $columns =  $result[$column];
		endforeach;
		 
		return $columns;
	}
	/**public function getLastNo()
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns(array(
				'max' => new Expression('MAX(bill_no)')
		));
		
		//$select->where->like('ta_no',$no."%");
		
		 $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		//print_r($results);exit;
		foreach ($results as $result):
		$column =  $result['max'];
		endforeach;
	
		return (int)$column;
	} 
	 */
	// NEW UPDATE YEAR WISE
	 public function getLastNo($year)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);

		$select = $sql->select();
		$select->from($this->table);
		$select->columns([
			'max' => new Expression('MAX(bill_no)')
		]);

		// IMPORTANT: filter by year
		$select->where->expression('YEAR(date) = ?', [$year]);

		$selectString = $sql->getSqlStringForSqlObject($select);

		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();

		$column = 0;

		foreach ($results as $result):
			$column = $result['max'];
		endforeach;

		return (int)$column;
	}
	public function getDateWise($column, $year, $month,$client)
		{	
			$adapter = $this->adapter;
			$sql = new Sql($adapter);
			$select = $sql->select();
			$select->from($this->table)
				->columns([
					'id', 'date','client','location', 'bill_no', 'quotation_no', 'status', 'created',
					'year' => new Expression('YEAR(' . $column . ')'),
					'month' => new Expression('MONTH(' . $column . ')'),
				])
				->having(['year' => $year]) // Filter by year
				->order(['id DESC']);
			
			// Filter by nature of transition if not "All" (-1)
			if ($client != '-1') {
				$select->where(['client' => $client]);
			}
			if ($month != '-1') {
				$select->having(['month' => $month]);
			}
			$selectString = $sql->getSqlStringForSqlObject($select);
			$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
			return $results;
		}
public function getClient($data, $column, $where = NULL)
{
    $adapter = $this->adapter;
    $sql = new Sql($adapter);
    $select = $sql->select();

    $select->from(['b' => $this->table])

        // JOIN bill details table
        ->join(
            ['bd' => 'logic_bill_dtls'],
            'b.id = bd.bill_order',
            [],
            Select::JOIN_LEFT
        )

        // Columns with totals, profit, and GST
        ->columns([
            'id',
            'date',
            'client',
            'location',
            'bill_no',
            'quotation_no',
            'status',
            'created',
            'noc',
            'consignment_type',

            // Calculated totals
            'total' => new Expression('SUM(COALESCE(bd.total,0))'),
            'profit' => new Expression('SUM(COALESCE(bd.profit,0))'),

            // Corrected GST calculation
            'gst_amount' => new Expression('SUM(COALESCE(bd.gst_amount,0))')
        ]);

    // Date filter
    $select->where->between('b.date', $data['start_date'], $data['end_date']);

    // Only approved bills
    $select->where(['b.status' => 4]);

    // Client filter
    if ($data['client'] != '-1') {
        $select->where(['b.client' => $data['client']]);
    }

    // Important: group by bill id
    $select->group('b.id');

    $selectString = $sql->getSqlStringForSqlObject($select);
    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();

    return $results;
}
public function getresults($data, $year, $month, $where = NULL)
{
    $adapter = $this->adapter;
    $sql = new Sql($adapter);
    $select = $sql->select();

    // Define the correct date column
    $dateColumn = 'bt.date';

    $select->from(array('bt' => $this->table))
        ->join(array('bd' => 'logic_bill_dtls'), 'bt.id = bd.bill_order', array('profit', 'total'), Select::JOIN_LEFT)
        ->columns(array(
            'id', 'date', 'client', 'accn', 'acchn', 'quotation_no',
            'bill_no', 'location', 'consignment_type', 'status', 'author',
            'bl', 'noc', 'created',
            'year' => new Expression('YEAR('.$dateColumn.')'),
            'month' => new Expression('MONTH('.$dateColumn.')'),
        ))
		->where->between($dateColumn, $data['start_date'], $data['end_date']);

    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();

    return $results;
}
	/**
	 * Save record
	 * @param String $array
	 * @return Int
	 */
	public function save($data)
	{
	    if ( !is_array($data) ) $data = $data->toArray();
	    $id = isset($data['id']) ? (int)$data['id'] : 0;
	    
	    if ( $id > 0 )
	    {
	    	$result = ($this->update($data, array('id'=>$id)))?$id:0;
	    } else {
	        $this->insert($data);
	    	$result = $this->getLastInsertValue(); 
	    }	    	    
	    return $result;	     
	}

	/**
     *  Delete a record
     *  @param int $id
     *  @return true | false
     */
	public function remove($id)
	{
		return $this->delete(array('id' => $id));
	}

   /**
	 * Return max value of the column
	 * @param Array $where
	 * @param String $column
	 * @return String | Int
	 */
	public function getMax($column, $where=NULL)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns(array(
				'max' => new Expression('MAX('.$column.')')
		));
		
		if($where!=NULL){
			$select->where($where);
		}
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		foreach ($results as $result):
		  $column =  $result['max'];
		endforeach;	
		return $column;
	}
	
	/**
	 * Return Min value of the column
	 * @param Array $where
	 * @param String $column
	 * @return String | Int
	 */
	public function getMin($column, $where = NULL)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns(array(
				'min' => new Expression('MIN('.$column.')')
		));
		if($where!=NULL){
			$select->where($where);
		}
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		foreach ($results as $result):
			$column =  $result['min'];
		endforeach;
	
		return $column;
	}
		/**
	 * Return max empid of the column
	 * @param String $year
	 * @return String | Int
	 */
	
	/**
	 * Return records of given condition array
	 * @param Int $column
	 * @param Int $param
	 * @return Array
	 */
	public function getMaxRow($column,$param)
	{
		$where = ( is_array($param) )? $param: array('q.id' => $param);
		$adapter = $this->adapter;
		
		$sub0 = new Select($this->table);
		$sub0->columns(array(
				$column => new Expression('MAX('.$column.')')
		));
		//$sub0 = $sub0->toArray();
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->where($where)
				->where($column);
	
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	
	/**
	 * Return records of given condition array
	 * @param Int $column
	 * @param Int $param
	 * @return Array
	 */
	public function getMinRow($column,$param)
	{
		$where = ( is_array($param) )? $param: array('q.id' => $param);
		$adapter = $this->adapter;
	
		$sub0 = new Select($this->table);
		$sub0->columns(array(
				$column => new Expression('MIN('.$column.')')
		));
		//$sub0 = $sub0->toArray();
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
		->where($where)
		->where($column);
	
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	* check particular row is present in the table 
	* with given column and its value
	* MODIFIED FOR FROM VALIDATION (REMOTE VALIDATOR) 
	**/
	public function checkAvailability($column, $value)
		{
		$column = $column; $value = $value;
		$resultSet = $this->select(function(Select $select) use ($column, $value){
		$select->where(array($column => $value));
		});

		$resultSet = $resultSet->toArray();
		return (sizeof($resultSet)>0)?FALSE:TRUE;
		}

			/**
	* check particular row is present in the table 
	* with given column and its value
	* 
	*/
	public function isPresent($column, $value)
	{
		$column = $column; $value = $value;
		$resultSet = $this->select(function(Select $select) use ($column, $value){
			$select->where(array($column => $value));
		});
		
		$resultSet = $resultSet->toArray();
		return (sizeof($resultSet)>0)? TRUE:FALSE;
	} 
}

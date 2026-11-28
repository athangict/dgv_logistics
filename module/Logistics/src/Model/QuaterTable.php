<?php
namespace Logistics\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class QuaterTable extends AbstractTableGateway 
{
    protected $table = 'app_quater';

    public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }

    public function getAll()
    {  
        $sql = new Sql($this->adapter);
        $select = $sql->select()->from($this->table);

        $selectString = $sql->getSqlStringForSqlObject($select);
        return $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();
    }

    public function get($param)
    {
        $where = is_array($param) ? $param : ['id' => $param];
        $sql = new Sql($this->adapter);
        $select = $sql->select()->from($this->table)->where($where);

        $selectString = $sql->getSqlStringForSqlObject($select);
        return $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();
    }

    public function getColumn($param, $column)
    {
        $where = is_array($param) ? $param : ['id' => $param];
        $sql = new Sql($this->adapter);
        $select = $sql->select()
            ->from($this->table)
            ->columns([$column])
            ->where($where);

        $selectString = $sql->getSqlStringForSqlObject($select);
        $results = $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();

        $value = null;
        foreach ($results as $result) {
            $value = $result[$column];
        }

        return $value;
    }

    public function save($data)
    {
        if (!is_array($data)) $data = $data->toArray();
        $id = isset($data['id']) ? (int) $data['id'] : 0;

        if ($id > 0) {
            return $this->update($data, ['id' => $id]) ? $id : 0;
        } else {
            $this->insert($data);
            return $this->getLastInsertValue();
        }
    }

    public function remove($id)
    {
        return $this->delete(['id' => $id]);
    }

    public function isPresent($column, $value)
    {
        $resultSet = $this->select(function (Select $select) use ($column, $value) {
            $select->where([$column => $value]);
        });

        return (count($resultSet->toArray()) > 0);
    }

    public function getMax($column, $where = null)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select()
            ->from($this->table)
            ->columns(['max' => new Expression('MAX(' . $column . ')')]);

        if ($where !== null) {
            $select->where($where);
        }

        $selectString = $sql->getSqlStringForSqlObject($select);
        $results = $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();

        return !empty($results[0]['max']) ? $results[0]['max'] : null;
    }

    public function getMin($column, $where = null)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select()
            ->from($this->table)
            ->columns(['min' => new Expression('MIN(' . $column . ')')]);

        if ($where !== null) {
            $select->where($where);
        }

        $selectString = $sql->getSqlStringForSqlObject($select);
        $results = $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();

        return !empty($results[0]['min']) ? $results[0]['min'] : null;
    }

    public function getMaxRow($column, $param)
    {
        $where = is_array($param) ? $param : ['q.id' => $param];
        $sql = new Sql($this->adapter);
        $select = $sql->select()
            ->from($this->table)
            ->where($where)
            ->where($column); // This is unclear: might be logically wrong

        $selectString = $sql->getSqlStringForSqlObject($select);
        return $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();
    }

    public function getMinRow($column, $param)
    {
        $where = is_array($param) ? $param : ['q.id' => $param];
        $sql = new Sql($this->adapter);
        $select = $sql->select()
            ->from($this->table)
            ->where($where)
            ->where($column); // This is unclear: might be logically wrong

        $selectString = $sql->getSqlStringForSqlObject($select);
        return $this->adapter->query($selectString, $this->adapter::QUERY_MODE_EXECUTE)->toArray();
    }

    public function checkAvailability($column, $value)
    {
        $resultSet = $this->select(function (Select $select) use ($column, $value) {
            $select->where([$column => $value]);
        });

        return (count($resultSet->toArray()) === 0);
    }
}

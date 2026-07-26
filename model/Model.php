<?php

abstract class Model
{
    private ?\DBconnection $connection = null;

    private function db(): \DBconnection
    {
        if ($this->connection === null) {
            $this->connection = new \DBconnection();
            $this->connection->openDB();
        }

        return $this->connection;
    }

    protected function query(string $sql)
    {
        return $this->db()->query($sql);
    }

    protected function queryParams(string $sql, array $params)
    {
        return $this->db()->queryParams($sql, $params);
    }

    protected function escape(string $value): string
    {
        return $this->db()->escape($value);
    }

    protected function lastError(): string
    {
        return $this->db()->lastError();
    }
}

<?php
    class DBconnection {
        private $conn;
    
        public function openDB(){
            $host   = $_ENV['DB_HOST'] ?? 'localhost';
            $port   = $_ENV['DB_PORT'] ?? '5432';
            $dbname = $_ENV['DB_NAME'] ?? 'areas_liberacion';
            $user   = $_ENV['DB_USER'] ?? 'postgres';
            $pass   = $_ENV['DB_PASS'] ?? 'secret';//nueva_password

            $this->conn = pg_connect(
                "host=$host port=$port dbname=$dbname user=$user password=$pass"
            );
            
            if (!$this->conn) {
                die("Error de conexión: " . pg_last_error());
            }
        }
    
        public function query($sql){
            if (!$this->conn) {
                die("Error: No hay conexión a la base de datos.");
            }
            return pg_query($this->conn, $sql);
        }

        public function queryParams($sql, $params){
            if (!$this->conn) {
                die("Error: No hay conexión a la base de datos.");
            }
            return pg_query_params($this->conn, $sql, $params);
        }

        public function escape($string){
            return pg_escape_string($this->conn, $string);
        }
    
        public function lastError(){
            return $this->conn ? pg_last_error($this->conn) : '';
        }

        public function closeDB(){
            if ($this->conn) {
                pg_close($this->conn);
            }
        }
    }
    
?>

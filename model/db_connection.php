<?php
    class DBconnection {
        private $conn;
    
        public function openDB(){
            $host   = getenv('DB_HOST') ?: 'localhost';
            $port   = getenv('DB_PORT') ?: '5433';
            $dbname = getenv('DB_NAME') ?: 'areas_liberacion';
            $user   = getenv('DB_USER') ?: 'postgres';
            $pass   = getenv('DB_PASS') ?: '021114';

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
            return pg_query($this->conn, $sql); // Se pasa la conexión explícitamente
        }
    
        public function closeDB(){
            if ($this->conn) {
                pg_close($this->conn); // Se cierra la conexión correctamente
            }
        }
    }
    
?>
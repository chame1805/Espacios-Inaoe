<?php
    class DBconnection {
        private $conn;

        private function loadEnvIfNeeded(){
            if (!empty($_ENV['DB_HOST']) || getenv('DB_HOST')) {
                return;
            }

            $root = dirname(__DIR__);
            $autoload = $root . '/vendor/autoload.php';

            if (file_exists($autoload) && class_exists('Dotenv\\Dotenv') === false) {
                require_once $autoload;
            }

            if (class_exists('Dotenv\\Dotenv')) {
                $dotenv = Dotenv\Dotenv::createImmutable($root);
                $dotenv->safeLoad();
                return;
            }

            $envFile = $root . '/.env';
            if (!file_exists($envFile)) {
                return;
            }

            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                $_ENV[$key] = $value;
                putenv($key . '=' . $value);
            }
        }
    
        public function openDB(){
            $this->loadEnvIfNeeded();

            $host   = $_ENV['DB_HOST'] ?? 'localhost';
            $port   = $_ENV['DB_PORT'] ?? '5432';
            $dbname = $_ENV['DB_NAME'] ?? 'areas_liberacion';
            $user   = $_ENV['DB_USER'] ?? 'postgres';
            $pass   = $_ENV['DB_PASS'] ?? 'secret';

            $this->conn = pg_connect(
                "host=$host port=$port dbname=$dbname user=$user password=$pass"
            );
            
            if (!$this->conn) {
                if (PHP_SAPI === 'cli') {
                    throw new \RuntimeException("No se pudo conectar a la base de datos PostgreSQL.");
                }
                die("No se pudo conectar a la base de datos PostgreSQL.");
            }

            // Alinea CURRENT_DATE de Postgres con la zona horaria que usa PHP,
            // para que los conteos de "días restantes" no salten de más
            // si el servidor de BD corre en otra zona horaria (p. ej. UTC).
            pg_query($this->conn, "SET TIME ZONE 'America/Mexico_City'");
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

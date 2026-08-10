<?php
    // Envuelve la conexión nativa a PostgreSQL (pg_connect / pg_query / pg_query_params)
    // para que los modelos no llamen las funciones pg_* directamente.
    class DBconnection {
        private $conn; // handle de la conexión pg_connect(), null hasta abrir

        // Carga bootstrap.php (autoload + .env) solo si las variables de entorno aún no están cargadas.
        private function loadEnvIfNeeded(){
            if (!empty($_ENV['DB_HOST']) || getenv('DB_HOST')) { // ya hay env cargado (p. ej. index.php ya corrió bootstrap)
                return; // no hace falta volver a cargar
            }

            require_once dirname(__DIR__) . '/bootstrap.php'; // carga .env (caso de scripts CLI que no pasan por bootstrap antes)
        }

        // Abre la conexión real a Postgres usando las credenciales del .env (con defaults de desarrollo).
        public function openDB(){
            $this->loadEnvIfNeeded(); // asegura que env_get() tenga datos

            $host   = env_get('DB_HOST', 'localhost'); // host del servidor Postgres
            $port   = env_get('DB_PORT', '5432'); // puerto de Postgres
            $dbname = env_get('DB_NAME', 'areas_liberacion'); // nombre de la base de datos
            $user   = env_get('DB_USER', 'angeldejesuschamevera'); // usuario de conexión
            $pass   = env_get('DB_PASS', '1'); // contraseña de conexión

            $this->conn = pg_connect( // abre la conexión con el connection string armado
                "host=$host port=$port dbname=$dbname user=$user password=$pass"
            );

            if (!$this->conn) { // pg_connect falló
                if (PHP_SAPI === 'cli') { // en scripts de línea de comandos (cron, etc.)
                    throw new \RuntimeException("No se pudo conectar a la base de datos PostgreSQL."); // lanza excepción en vez de morir silenciosamente
                }
                die("No se pudo conectar a la base de datos PostgreSQL."); // en web, corta la ejecución con el mensaje
            }

            // Alinea CURRENT_DATE de Postgres con la zona horaria que usa PHP,
            // para que los conteos de "días restantes" no salten de más
            // si el servidor de BD corre en otra zona horaria (p. ej. UTC).
            pg_query($this->conn, "SET TIME ZONE 'America/Mexico_City'"); // fija la zona horaria de la sesión de BD
        }

        // Ejecuta una consulta SQL sin parámetros (para SQL fijo, sin datos de usuario interpolados).
        public function query($sql){
            if (!$this->conn) { // no hay conexión abierta
                die("Error: No hay conexión a la base de datos."); // corta ejecución con mensaje de error
            }
            return pg_query($this->conn, $sql); // ejecuta y regresa el resource de resultado (o false si falla)
        }

        // Ejecuta una consulta parametrizada ($1, $2, ...) — la forma segura de meter datos de usuario en SQL.
        public function queryParams($sql, $params){
            if (!$this->conn) { // no hay conexión abierta
                die("Error: No hay conexión a la base de datos.");
            }
            return pg_query_params($this->conn, $sql, $params); // Postgres hace el bind de los parámetros, sin riesgo de inyección SQL
        }

        // Escapa un string para poder interpolarlo a mano en SQL (solo se usa donde no cabe un parámetro, p. ej. nombres de columna dinámicos).
        public function escape($string){
            return pg_escape_string($this->conn, $string);
        }

        // Devuelve el último mensaje de error que reportó Postgres en esta conexión.
        public function lastError(){
            return $this->conn ? pg_last_error($this->conn) : '';
        }

        // Cierra la conexión a la base de datos.
        public function closeDB(){
            if ($this->conn) {
                pg_close($this->conn);
            }
        }
    }

?>

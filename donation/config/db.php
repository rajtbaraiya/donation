<?php
/**
 * Database Connection Class using PDO
 */
class Database {
    private $host = "localhost";
    private $db_name = "donation_reuse_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            // Establish PDO connection
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch(PDOException $exception) {
            // In a real production environment, log the error and show a user-friendly message.
            // For placement project, showing connection detail is helpful for debugging.
            error_log("Connection error: " . $exception->getMessage());
            die("Database Connection Error. Please verify database server is running and configured correctly. Details: " . $exception->getMessage());
        }

        return $this->conn;
    }
}
?>

<?php
class Database
{
    private $host;
    private $port;
    private $username;
    private $password;

    public function __construct()
    {
        $this->host = getenv('DB_HOST') ?: '127.0.0.1';
        $this->port = getenv('DB_PORT') ?: '3306';
        $this->username = getenv('DB_USER') ?: 'root';

        $this->password = getenv('DB_PASSWORD');

        if ($this->password === false) {
            $this->password = '';
        }
    }

    public function connect($databaseName)
    {
        $allowedDatabases = [
            "users_db",
            "blood_db",
            "requests_db",
            "notifications_db"
        ];

        if (!in_array($databaseName, $allowedDatabases, true)) {
            throw new InvalidArgumentException(
                "Invalid database name."
            );
        }

        $dsn = "mysql:host=" . $this->host
             . ";port=" . $this->port
             . ";dbname=" . $databaseName
             . ";charset=utf8mb4";

        return new PDO(
            $dsn,
            $this->username,
            $this->password,
            [
                PDO::ATTR_ERRMODE =>
                    PDO::ERRMODE_EXCEPTION,

                PDO::ATTR_DEFAULT_FETCH_MODE =>
                    PDO::FETCH_ASSOC,

                PDO::ATTR_EMULATE_PREPARES =>
                    false
            ]
        );
    }
}

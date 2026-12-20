<?php
// Compatibility layer for the mysqli calls used by this application.
final class ExamSQLite {
    private PDO $db;
    public $connect_error = null;
    public $error = '';
    public $affected_rows = 0;

    public function __construct(string $path) {
        $file = realpath($path);
        $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__.'/..');
        if (!$file || !is_file($file) || !$root || strpos($file, $root.'/') === 0) {
            throw new RuntimeException('Use an existing private database outside the document root.');
        }
        $this->db = new PDO('sqlite:'.$file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READWRITE
        ]);
        $this->db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
        $version = (int)$this->db->query('PRAGMA user_version')->fetchColumn();
        if ($version === 1) {
            $this->db->exec('BEGIN IMMEDIATE');
            try {
                if ((int)$this->db->query('PRAGMA user_version')->fetchColumn() === 1) {
                    $this->db->exec(file_get_contents(__DIR__.'/scoring.sql'));
                }
                $this->db->exec('COMMIT');
            } catch (Throwable $e) {
                $this->db->exec('ROLLBACK');
                throw $e;
            }
        } elseif ($version !== 2) {
            throw new RuntimeException('Unexpected exam database version');
        }
        $this->db->sqliteCreateFunction('NOW', static fn() => (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s'), 0);
    }

    public function pdo(): PDO { return $this->db; }

    public function prepare($sql) {
        return new ExamStatement($this->db->prepare($sql));
    }

    public function query($sql) {
        $stmt = $this->prepare($sql);
        $stmt->execute();
        $this->affected_rows = $stmt->affected_rows;
        return $stmt;
    }

    public function real_escape_string($text) { return substr($this->db->quote($text), 1, -1); }
    public function close() {}
}

final class ExamStatement implements IteratorAggregate {
    private PDOStatement $stmt;
    private $params = [], $output = [], $rows = [], $index = 0;
    public $num_rows = 0, $affected_rows = 0, $error = '', $field_count = 0;

    public function __construct(PDOStatement $stmt) { $this->stmt = $stmt; }

    public function bind_param($types, &...$args) {
        if (strlen($types) !== count($args)) throw new InvalidArgumentException('Binding count');
        $this->params = $args;
        foreach ($args as $i => &$value) {
            $this->stmt->bindParam($i+1, $value, $types[$i] === 'i' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        return true;
    }

    public function execute() {
        $this->stmt->execute();
        $this->field_count = $this->stmt->columnCount();
        $this->affected_rows = $this->stmt->rowCount();
        $this->rows = $this->field_count ? $this->stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $this->stmt->closeCursor();
        $this->num_rows = count($this->rows);
        $this->index = 0;
        return true;
    }

    public function bind_result(&...$args) { $this->output = $args; return true; }
    public function fetch() {
        $row = $this->fetch_row();
        if ($row === null) return null;
        foreach ($this->output as $i => &$value) $value = $row[$i];
        return true;
    }
    public function fetch_assoc() { return $this->rows[$this->index++] ?? null; }
    public function fetch_row() { $row = $this->fetch_assoc(); return $row === null ? null : array_values($row); }
    public function get_result() { return $this; }
    public function store_result() { return true; }
    public function data_seek($offset) { $this->index = $offset; return isset($this->rows[$offset]); }
    public function getIterator(): Traversable { yield from $this->rows; }
    public function close() { return $this->stmt->closeCursor(); }
}

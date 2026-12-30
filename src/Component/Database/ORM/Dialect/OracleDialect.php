<?php

declare(strict_types=1);

namespace Strux\Component\Database\ORM\Dialect;

class OracleDialect extends SqlDialect
{
    /**
     * Quote a value in keyword identifiers for Oracle (double quotes).
     */
    public function quote(string $value): string
    {
        if (str_contains(strtolower($value), ' as ')) {
            $parts = preg_split('/\s+as\s+/i', $value);
            return $this->quote($parts[0]) . ' AS ' . $this->quote($parts[1]);
        }

        if (str_contains($value, '.')) {
            return implode('.', array_map([$this, 'quote'], explode('.', $value)));
        }

        if ($value === '*') {
            return $value;
        }

        return '"' . str_replace('"', '""', $value) . '"';
    }

    public function buildSelectQuery(array $query): string
    {
        $sql = "SELECT ";

        if (!empty($query['distinct'])) {
            $sql .= "DISTINCT ";
        }

        if (empty($query['selects'])) {
            $sql .= $this->quoteTable($query['from']) . ".*";
        } else {
            $selectParts = [];
            foreach ($query['selects'] as $select) {
                $selectSql = (string) $select['sql'];
                if (preg_match(
                    '/^(?:\*|[A-Za-z_][A-Za-z0-9_$#]*)(?:\.(?:\*|[A-Za-z_][A-Za-z0-9_$#]*))*(?:\s+AS\s+[A-Za-z_][A-Za-z0-9_$#]*)?$/i',
                    trim($selectSql)
                )) {
                    $selectSql = $this->quote($selectSql);
                }
                $selectParts[] = $selectSql;
            }
            $sql .= implode(', ', $selectParts);
        }

        $sql .= " FROM " . $this->quoteTable($query['from']);

        if (!empty($query['joins'])) {
            foreach ($query['joins'] as $join) {
                $sql .= " {$join['type']} JOIN " . $this->quoteTable($join['table']) . " ON " . $this->quote($join['first']) . " {$join['operator']} " . $this->quote($join['second']);
            }
        }

        if (!empty($query['wheres'])) {
            $sql .= " WHERE " . $this->compileWheres($query['wheres']);
        }

        if (!empty($query['groups'])) {
            $sql .= " GROUP BY " . implode(', ', array_map([$this, 'quote'], $query['groups']));
        }

        if (!empty($query['havings'])) {
            $sql .= " HAVING ";
            foreach ($query['havings'] as $i => $having) {
                if ($i > 0) {
                    $sql .= " {$having['boolean']} ";
                }
                $sql .= $this->quote($having['column']) . " {$having['operator']} ?";
            }
        }

        if (!empty($query['orders'])) {
            $orderParts = array_map(function ($o) {
                return $this->quote($o['column']) . " {$o['direction']}";
            }, $query['orders']);
            $sql .= " ORDER BY " . implode(', ', $orderParts);
        }

        if ($query['take'] !== null || $query['skip'] !== null) {
            $skip = (int) ($query['skip'] ?? 0);
            $sql .= " OFFSET {$skip} ROWS";

            if ($query['take'] !== null) {
                $take = (int) $query['take'];
                $sql .= " FETCH NEXT {$take} ROWS ONLY";
            }
        }

        return $sql;
    }

    public function wrapJsonPath(string $column, string $path): string
    {
        return sprintf("JSON_VALUE(%s, '%s')", $this->quote($column), $path);
    }

    public function buildUpsertQuery(string $table, array $columns, array $placeholders, array $uniqueBy, array $update): string
    {
        $columnsStr = implode(', ', array_map([$this, 'quote'], $columns));
        $tableName = $this->quoteTable($table);
        
        // Oracle requires a SELECT ... FROM DUAL to build the source for MERGE INTO
        $sourceSelects = [];
        foreach ($columns as $index => $col) {
            $sourceSelects[] = "{$placeholders[$index]} AS " . $this->quote($col);
        }
        $sourceStr = "SELECT " . implode(', ', $sourceSelects) . " FROM DUAL";

        $sql = "MERGE INTO {$tableName} target ";
        $sql .= "USING ({$sourceStr}) source ";
        
        $onClauses = [];
        foreach ($uniqueBy as $col) {
            $qCol = $this->quote($col);
            $onClauses[] = "target.{$qCol} = source.{$qCol}";
        }
        $sql .= "ON (" . implode(' AND ', $onClauses) . ") ";
        
        if (!empty($update)) {
            $sql .= "WHEN MATCHED THEN UPDATE SET ";
            $updateClauses = [];
            foreach ($update as $key => $value) {
                if (is_int($key)) {
                    $qCol = $this->quote($value);
                    $updateClauses[] = "{$qCol} = source.{$qCol}";
                } else {
                    $updateClauses[] = $this->quote($key) . " = ?";
                }
            }
            $sql .= implode(', ', $updateClauses) . " ";
        }
        
        $sql .= "WHEN NOT MATCHED THEN INSERT ({$columnsStr}) VALUES (";
        $sourceCols = array_map(fn($c) => "source." . $this->quote($c), $columns);
        $sql .= implode(', ', $sourceCols) . ")";
        
        return $sql;
    }

    public function buildCreateTableQuery(string $table, array $columns, array $options = []): string
    {
        foreach ($columns as &$column) {
            $column = preg_replace('/\s+(NOT NULL|NULL)\s+DEFAULT\s+(.+)$/i', ' DEFAULT $2 $1', $column);
            $column = preg_replace('/\s+AUTO_INCREMENT(\s+(?:NOT )?NULL)?$/i', ' GENERATED BY DEFAULT ON NULL AS IDENTITY$1', $column);
        }
        unset($column);

        $columnsSql = implode(', ', $columns);
        
        // Convert remaining generic AUTO_INCREMENT definitions used by callers
        // such as the framework migration tracking table.
        $columnsSql = str_ireplace('AUTO_INCREMENT', 'GENERATED BY DEFAULT ON NULL AS IDENTITY', $columnsSql);
        
        // Remove UNSIGNED
        $columnsSql = str_ireplace(' UNSIGNED', '', $columnsSql);
        
        $sql = "CREATE TABLE " . $this->quoteTable($table) . " (";
        $sql .= $columnsSql;
        $sql .= ")";

        return $sql;
    }

    public function buildTableExistsQuery(string $table): string
    {
        // Table names are typically uppercase in USER_TABLES unless explicitly quoted lowercase during creation
        return "SELECT TABLE_NAME FROM USER_TABLES WHERE TABLE_NAME = UPPER('{$table}') OR TABLE_NAME = '{$table}'";
    }

    public function buildShowColumnsQuery(string $table): string
    {
        $table = str_replace("'", "''", $table);

        return "SELECT COLUMN_NAME AS \"Field\", DATA_TYPE || CASE WHEN DATA_TYPE IN ('VARCHAR2', 'CHAR', 'NVARCHAR2', 'NCHAR') THEN '(' || DATA_LENGTH || ')' WHEN DATA_TYPE = 'NUMBER' AND DATA_PRECISION IS NOT NULL THEN '(' || DATA_PRECISION || CASE WHEN DATA_SCALE IS NOT NULL AND DATA_SCALE <> 0 THEN ',' || DATA_SCALE ELSE '' END || ')' ELSE '' END AS \"Type\", CASE NULLABLE WHEN 'Y' THEN 'YES' ELSE 'NO' END AS \"Null\", DATA_DEFAULT AS \"Default\", CASE IDENTITY_COLUMN WHEN 'YES' THEN 'auto_increment' ELSE '' END AS \"Extra\" FROM USER_TAB_COLUMNS WHERE TABLE_NAME = UPPER('{$table}') OR TABLE_NAME = '{$table}'";
    }

    public function buildShowConstraintsQuery(string $table): string
    {
        $table = str_replace("'", "''", $table);

        return "SELECT CONSTRAINT_NAME AS \"CONSTRAINT_NAME\" FROM USER_CONSTRAINTS WHERE CONSTRAINT_TYPE = 'R' AND (TABLE_NAME = UPPER('{$table}') OR TABLE_NAME = '{$table}')";
    }

    public function buildShowIndexesQuery(string $table): string
    {
        $table = str_replace("'", "''", $table);

        return "SELECT INDEX_NAME AS \"Key_name\" FROM USER_INDEXES WHERE TABLE_NAME = UPPER('{$table}') OR TABLE_NAME = '{$table}'";
    }

    public function dropAllTables(\PDO $db): void
    {
        $sql = "
            BEGIN
                FOR t IN (SELECT table_name FROM user_tables) LOOP
                    EXECUTE IMMEDIATE 'DROP TABLE \"' || t.table_name || '\" CASCADE CONSTRAINTS';
                END LOOP;
            END;
        ";
        $db->exec($sql);
    }

    public function buildDropIndexQuery(string $table, string $indexName): string
    {
        return "DROP INDEX {$this->quote($indexName)}";
    }

    public function buildAddColumnQuery(string $table, string $definition): string
    {
        return "ALTER TABLE " . $this->quoteTable($table) . " ADD ({$definition})";
    }

    public function buildModifyColumnQuery(string $table, string $definition): string
    {
        return "ALTER TABLE " . $this->quoteTable($table) . " MODIFY ({$definition})";
    }

    public function buildDropForeignKeyQuery(string $table, string $constraint): string
    {
        return "ALTER TABLE " . $this->quoteTable($table) . " DROP CONSTRAINT " . $this->quote($constraint);
    }

    public function normalizeType(string $type): string
    {
        $type = parent::normalizeType($type);

        $type = str_replace('varchar2', 'varchar', $type);
        $type = preg_replace('/\((\d+)\s+char\)/', '($1)', $type);
        $type = str_replace('number(1)', 'tinyint(1)', $type);
        $type = str_replace('number(20)', 'bigint', $type);
        $type = str_replace('number', 'decimal', $type);
        $type = str_replace('clob', 'text', $type);
        $type = str_replace('blob', 'blob', $type);
        $type = str_replace('timestamp', 'datetime', $type);
        $type = str_replace('raw', 'binary', $type);
        $type = str_replace('float', 'float', $type);

        return $type;
    }

    public function translateType(string $type): string
    {
        $type = strtoupper($type);

        if ($type === 'TINYINT(1)' || $type === 'BOOLEAN') {
            return 'NUMBER(1)';
        }

        if (str_starts_with($type, 'INT') || str_starts_with($type, 'INTEGER')) {
            return 'NUMBER(10)';
        }
        
        if (str_starts_with($type, 'BIGINT')) {
            return 'NUMBER(20)';
        }

        if (str_starts_with($type, 'MEDIUMINT')) {
            return 'NUMBER(7)';
        }

        if (str_starts_with($type, 'SMALLINT')) {
            return 'NUMBER(5)';
        }

        if (str_starts_with($type, 'TINYINT')) {
            return 'NUMBER(3)';
        }

        if ($type === 'DATETIME' || $type === 'TIMESTAMP') {
            return 'TIMESTAMP';
        }

        if (str_starts_with($type, 'VARCHAR') || str_starts_with($type, 'CHAR')) {
            return str_replace(['VARCHAR', 'CHAR'], ['VARCHAR2', 'CHAR'], $type);
        }

        if ($type === 'TEXT' || $type === 'MEDIUMTEXT' || $type === 'LONGTEXT' || $type === 'TINYTEXT' || $type === 'JSON') {
            return 'CLOB';
        }

        if ($type === 'BLOB') {
            return 'BLOB';
        }

        if ($type === 'DOUBLE') {
            return 'BINARY_DOUBLE';
        }

        if ($type === 'YEAR') {
            return 'NUMBER(4)';
        }

        if ($type === 'TIME') {
            return 'INTERVAL DAY TO SECOND';
        }

        // Remove UNSIGNED
        $type = str_replace(' UNSIGNED', '', $type);

        return $type;
    }
}

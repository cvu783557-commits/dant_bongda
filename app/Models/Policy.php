<?php

namespace App\Models;

use App\Model;

class Policy extends Model
{
    public function get()
    {
        return $this->connection
            ->executeQuery('SELECT title, content, updated_at FROM site_policies WHERE id = 1')
            ->fetchAssociative();
    }

    public function update(string $title, string $content): void
    {
        $this->connection->executeStatement(
            'INSERT INTO site_policies (id, title, content) VALUES (1, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content)',
            [$title, $content]
        );
    }
}

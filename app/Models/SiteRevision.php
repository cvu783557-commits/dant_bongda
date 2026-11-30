<?php

namespace App\Models;

use App\Model;

class SiteRevision extends Model
{
    public function current(): string
    {
        $revision = $this->connection->fetchOne(
            'SELECT revision FROM site_sync_state WHERE id = 1'
        );
        if ($revision === false) {
            throw new \RuntimeException('Trạng thái đồng bộ trang chưa được khởi tạo.');
        }

        return (string)$revision;
    }
}

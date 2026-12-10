<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class RevokedTokensTable extends Table
{
    public function initialize(array $config): void
    {
        $this->setTable('revoked_tokens');
    }
}
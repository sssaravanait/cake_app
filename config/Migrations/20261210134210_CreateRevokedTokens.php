<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateRevokedTokens extends BaseMigration
{
    /**
     * Change Method.
     *
     * More information on this method is available here:
     * https://book.cakephp.org/migrations/5/guides/writing-migrations/migration-methods.html#the-change-method
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('revoked_tokens');
        $table->addColumn('jti', 'string', [
            'limit' => 64,
            'null' => false,
        ]);
        $table->addColumn('expires_at', 'datetime', [
            'null' => false,
        ]);
        $table->addIndex([
            'jti',
        
            ], [
            'name' => 'UNIQUE_JTI',
            'unique' => true,
        ]);
        $table->create();
    }
}

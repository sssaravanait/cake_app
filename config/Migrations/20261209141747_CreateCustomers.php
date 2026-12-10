<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateCustomers extends BaseMigration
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
        $table = $this->table('customers');

        $table->addColumn('owner_id', 'integer', [
            'null' => false,
        ])
        ->addColumn('name', 'string', [
            'limit' => 120,
            'null' => false,
        ])
        ->addColumn('email', 'string', [
            'limit' => 254,
            'null' => false,
        ])
        ->addColumn('phone', 'string', [
            'default' => null,
            'limit' => 30,
            'null' => true,
        ])
        ->addColumn('company', 'string', [
            'limit' => 120,
            'null' => false,
        ])
        ->addColumn('status', 'string', [
            'default' => 'lead',
            'limit' => 10,
            'null' => false,
        ])
        ->addColumn('notes', 'string', [
            'default' => null,
            'limit' => 2000,
            'null' => true,
        ])
        ->addColumn('createdAt', 'datetime')
        ->addColumn('modifiedAt', 'datetime')
        ->addIndex(['owner_id', 'email'], ['unique' => true])
        ->create();
    }
}

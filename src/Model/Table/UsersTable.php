<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Users model.
 *
 * Handles validation for registration and login data. Password hashing
 * is done explicitly in the controller for clarity.
 */
class UsersTable extends Table
{
    /**
     * @param array<string, mixed> $config
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        // The existing schema (id, name, email, password) has no timestamp
        // columns, so the Timestamp behavior is intentionally not used.
        $this->setTable('users');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
    }

    /**
     * Validation rules for user registration / general persistence.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationRegister(Validator $validator): Validator
    {
        return $validator
            ->requirePresence(['name', 'email', 'password', 'password_confirm'])
            ->notEmptyString('name', 'Name is required.')
            ->minLength('name', 2)
            ->maxLength('name', 100)

            ->requirePresence('email')
            ->notEmptyString('email', 'Email is required.')
            ->email('email', false, 'Enter a valid email address.')
            ->maxLength('email', 255)
            ->add('email', 'unique', [
                'rule' => 'validateUnique',
                'provider' => 'table',
                'message' => 'This email is already registered.',
            ])

            ->requirePresence('password')
            ->notEmptyString('password', 'Password is required.')
            ->minLength('password', 8, 'Password must be at least 8 characters.')
            ->maxLength('password', 72)   // bcrypt limit
            ->add('password', 'complexity', [
                'rule' => function ($value) {
                    return (bool)preg_match('/[A-Z]/', $value)
                        && (bool)preg_match('/[a-z]/', $value)
                        && (bool)preg_match('/\d/', $value);
                },
                'message' => 'Password needs upper, lower case letters and a number.',
            ])

            ->requirePresence('password_confirm')
            ->sameAs('password_confirm', 'password', 'Passwords do not match.');
    }

    public function validationLogin(Validator $validator): Validator
    {
        return $validator
            ->requirePresence(['email', 'password'])
            ->notEmptyString('email', 'Email is required.')
            ->email('email', false, 'Enter a valid email address.')
            ->notEmptyString('password', 'Password is required.');
    }
}

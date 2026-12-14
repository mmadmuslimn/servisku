<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class UsersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('users');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created_at' => 'new',
                    'updated_at' => 'always',
                ],
            ],
        ]);

        $this->belongsTo('Workshops', [
            'foreignKey' => 'workshop_id',
        ]);
        $this->hasMany('Vehicles', [
            'foreignKey' => 'user_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Full name is required.');

        $validator
            ->email('email')
            ->requirePresence('email', 'create')
            ->notEmptyString('email', 'Email address is required.');

        $validator
            ->scalar('password')
            ->minLength('password', 6, 'Password must be at least 6 characters.')
            ->requirePresence('password', 'create')
            ->notEmptyString('password', 'Password is required.', 'create')
            ->allowEmptyString('password', 'update');

        $validator
            ->inList('role', ['owner', 'workshop', 'admin'], 'Invalid role selected.')
            ->requirePresence('role', 'create')
            ->notEmptyString('role');

        $validator->allowEmptyString('workshop_id');
        $validator->scalar('phone')->maxLength('phone', 20)->allowEmptyString('phone');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email'], 'This email address is already registered.'));
        $rules->add($rules->existsIn(['workshop_id'], 'Workshops', ['allowNullableNulls' => true]));

        return $rules;
    }
}

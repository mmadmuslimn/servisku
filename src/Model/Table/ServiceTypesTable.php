<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ServiceTypesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('service_types');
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

        $this->hasMany('ServiceRecords', ['foreignKey' => 'service_type_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('name')->maxLength('name', 255)->requirePresence('name', 'create')->notEmptyString('name');
        $validator->inList('category', ['periodic', 'repair', 'tyre', 'other'])->notEmptyString('category');
        $validator->nonNegativeInteger('interval_km')->allowEmptyString('interval_km');
        $validator->nonNegativeInteger('interval_months')->allowEmptyString('interval_months');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'This service type name already exists.'));
        return $rules;
    }
}

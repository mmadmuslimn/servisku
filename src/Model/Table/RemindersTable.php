<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class RemindersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('reminders');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created_at' => 'new',
                    'updated_at' => 'always',
                ],
            ],
        ]);

        $this->belongsTo('Vehicles', ['foreignKey' => 'vehicle_id']);
        $this->belongsTo('ServiceRecords', ['foreignKey' => 'service_record_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->notEmptyString('vehicle_id', 'Vehicle is required.');
        $validator->scalar('title')->maxLength('title', 255)->requirePresence('title', 'create')->notEmptyString('title', 'Title is required.');
        $validator->inList('reminder_type', ['date', 'mileage'])->notEmptyString('reminder_type');
        $validator->date('due_date')->allowEmptyDate('due_date');
        $validator->nonNegativeInteger('due_mileage')->allowEmptyString('due_mileage');
        $validator->inList('status', ['open', 'done'])->notEmptyString('status');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['vehicle_id'], 'Vehicles'));
        $rules->add($rules->existsIn(['service_record_id'], 'ServiceRecords', ['allowNullableNulls' => true]));

        return $rules;
    }
}

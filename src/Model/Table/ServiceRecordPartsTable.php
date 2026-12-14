<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ServiceRecordPartsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('service_record_parts');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created_at' => 'new',
                    'updated_at' => 'always',
                ],
            ],
        ]);

        $this->belongsTo('ServiceRecords', ['foreignKey' => 'service_record_id']);
        $this->belongsTo('Parts', ['foreignKey' => 'part_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->notEmptyString('service_record_id');
        $validator->notEmptyString('part_id');
        $validator->integer('quantity')->greaterThan('quantity', 0);
        $validator->numeric('unit_price')->greaterThanOrEqual('unit_price', 0);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['service_record_id'], 'ServiceRecords'));
        $rules->add($rules->existsIn(['part_id'], 'Parts'));

        return $rules;
    }
}

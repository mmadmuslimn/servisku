<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ServiceRecordsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('service_records');
        $this->setDisplayField('invoice_no');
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
        $this->belongsTo('Workshops', ['foreignKey' => 'workshop_id']);
        $this->belongsTo('ServiceTypes', ['foreignKey' => 'service_type_id']);
        $this->hasMany('ServiceRecordParts', [
            'foreignKey' => 'service_record_id',
            'dependent' => true,
        ]);
        $this->belongsToMany('Parts', [
            'through' => 'ServiceRecordParts',
        ]);
        $this->hasMany('Reminders', [
            'foreignKey' => 'service_record_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->notEmptyString('vehicle_id', 'Vehicle is required.');
        $validator->scalar('invoice_no')->maxLength('invoice_no', 50)->allowEmptyString('invoice_no');
        $validator->date('service_date')->requirePresence('service_date', 'create')->notEmptyDate('service_date');
        $validator->nonNegativeInteger('mileage')->requirePresence('mileage', 'create')->notEmptyString('mileage');
        $validator->numeric('labour_cost')->greaterThanOrEqual('labour_cost', 0)->notEmptyString('labour_cost');
        $validator->numeric('total_cost')->greaterThanOrEqual('total_cost', 0)->notEmptyString('total_cost');
        $validator->inList('payment_method', ['cash', 'card', 'ewallet'])->allowEmptyString('payment_method');
        $validator->boolean('under_warranty')->allowEmptyString('under_warranty');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['invoice_no'], ['allowMultipleNulls' => true, 'message' => 'This invoice number already exists.']));
        $rules->add($rules->existsIn(['vehicle_id'], 'Vehicles'));
        $rules->add($rules->existsIn(['workshop_id'], 'Workshops', ['allowNullableNulls' => true]));
        $rules->add($rules->existsIn(['service_type_id'], 'ServiceTypes', ['allowNullableNulls' => true]));

        return $rules;
    }
}

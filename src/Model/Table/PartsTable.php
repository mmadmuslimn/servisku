<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class PartsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('parts');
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

        $this->hasMany('ServiceRecordParts', ['foreignKey' => 'part_id']);
        $this->belongsToMany('ServiceRecords', [
            'through' => 'ServiceRecordParts',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('part_no')->maxLength('part_no', 50)->requirePresence('part_no', 'create')->notEmptyString('part_no');
        $validator->scalar('name')->maxLength('name', 255)->requirePresence('name', 'create')->notEmptyString('name');
        $validator->numeric('unit_price')->greaterThanOrEqual('unit_price', 0)->requirePresence('unit_price', 'create')->notEmptyString('unit_price');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['part_no'], 'This part number is already in the catalogue.'));
        return $rules;
    }
}

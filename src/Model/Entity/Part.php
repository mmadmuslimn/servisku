<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Part extends Entity
{
    protected array $_accessible = [
        'part_no' => true,
        'name' => true,
        'unit_price' => true,
        'created_at' => true,
        'updated_at' => true,
        'service_record_parts' => true,
    ];
}

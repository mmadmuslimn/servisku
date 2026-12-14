<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ServiceRecordPart extends Entity
{
    protected array $_accessible = [
        'service_record_id' => true,
        'part_id' => true,
        'quantity' => true,
        'unit_price' => true,
        'created_at' => true,
        'updated_at' => true,
        'service_record' => true,
        'part' => true,
    ];

    protected function _getSubtotal(): float
    {
        return round(((int) $this->quantity) * ((float) $this->unit_price), 2);
    }
}

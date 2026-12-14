<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\Date;
use Cake\ORM\Entity;

class Reminder extends Entity
{
    protected array $_accessible = [
        'vehicle_id' => true,
        'service_record_id' => true,
        'title' => true,
        'reminder_type' => true,
        'due_date' => true,
        'due_mileage' => true,
        'status' => true,
        'notified_at' => true,
        'completed_at' => true,
        'created_at' => true,
        'updated_at' => true,
        'vehicle' => true,
        'service_record' => true,
    ];

    public function isOverdue(?Vehicle $vehicle = null): bool
    {
        if ($this->status !== 'open') {
            return false;
        }

        $dateOverdue = false;
        if ($this->due_date !== null) {
            $today = Date::today();
            $due = $this->due_date instanceof Date ? $this->due_date : new Date((string) $this->due_date);
            $dateOverdue = $due->format('Y-m-d') < $today->format('Y-m-d');
        }

        $v = $vehicle ?? ($this->vehicle ?? null);
        $mileageOverdue = $this->due_mileage !== null
            && $v !== null
            && (int) $v->current_mileage >= (int) $this->due_mileage;

        return $dateOverdue || $mileageOverdue;
    }
}

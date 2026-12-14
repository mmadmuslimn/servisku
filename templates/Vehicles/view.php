<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Vehicle $vehicle
 */
$this->assign('title', 'Vehicle: ' . $vehicle->plate);
$this->assign('page_title', 'Vehicle Details & History');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn btn-sm sk-btn-tonal">
        <i class="bi bi-arrow-left me-1"></i>Back to Vehicles
    </a>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!$authUser->isOwner()): ?>
            <a href="<?= $this->Url->build(['controller' => 'ServiceRecords', 'action' => 'add', '?' => ['vehicle_id' => $vehicle->id]]) ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i>New Service Card
            </a>
        <?php endif; ?>
        <a href="<?= $this->Url->build(['controller' => 'Reminders', 'action' => 'add', '?' => ['vehicle_id' => $vehicle->id]]) ?>" class="btn btn-sm sk-btn-tonal">
            <i class="bi bi-bell me-1"></i>Add Reminder
        </a>
        <a href="<?= $this->Url->build(['action' => 'edit', $vehicle->id]) ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row g-4 align-items-center">
            <div class="col-md-5">
                <span class="plate-badge"><?= h($vehicle->plate) ?></span>
                <h2 class="h4 fw-bold mt-2 mb-1"><?= h($vehicle->vehicle_model->full_name) ?></h2>
                <div class="small text-muted">
                    Year <?= (int) $vehicle->year ?> &bull; Colour: <?= h($vehicle->colour ?: '—') ?> &bull; Chassis: <code><?= h($vehicle->chassis_no ?: '—') ?></code>
                </div>
                <div class="small text-muted mt-1">
                    <?= h(ucfirst($vehicle->vehicle_model->vehicle_type)) ?> &bull;
                    <?= $vehicle->vehicle_model->engine_cc ? (int) $vehicle->vehicle_model->engine_cc . ' cc' : 'Electric' ?> &bull;
                    <?= h(strtoupper($vehicle->vehicle_model->fuel_type)) ?> &bull;
                    <?= h(strtoupper($vehicle->vehicle_model->transmission)) ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sk-eyebrow">Owner</div>
                <div class="fw-semibold"><?= h($vehicle->owner->name) ?></div>
                <div class="small text-muted"><?= h($vehicle->owner->phone ?: $vehicle->owner->email) ?></div>
                <div class="small mt-2 d-flex flex-wrap gap-3 tabular-nums">
                    <span>Road Tax: <strong><?= $vehicle->road_tax_expiry ? h($vehicle->road_tax_expiry->format('d M Y')) : '—' ?></strong></span>
                    <span>Insurance: <strong><?= $vehicle->insurance_expiry ? h($vehicle->insurance_expiry->format('d M Y')) : '—' ?></strong></span>
                </div>
            </div>
            <div class="col-md-3 text-md-end">
                <div class="sk-eyebrow">Current Odometer</div>
                <div class="kpi-value" style="color: var(--sk-accent);"><?= number_format((int) $vehicle->current_mileage) ?> km</div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Service History</span>
        <span class="badge text-bg-light border tabular-nums"><?= count($vehicle->service_records) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Invoice No.</th>
                    <th>Date</th>
                    <th>Service Type</th>
                    <th>Workshop</th>
                    <th>Mileage</th>
                    <th class="text-end">Total (RM)</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($vehicle->service_records)): ?>
                <tr>
                    <td colspan="7">
                        <div class="sk-empty-state">
                            <div class="sk-empty-icon"><i class="bi bi-clipboard2"></i></div>
                            <div class="fw-medium">No service records yet</div>
                            <div class="small text-muted mt-1">Service visits for this vehicle will be logged here.</div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($vehicle->service_records as $sr): ?>
                    <tr>
                        <td><code><?= h($sr->invoice_no ?? '#' . $sr->id) ?></code></td>
                        <td class="text-nowrap tabular-nums"><?= h($sr->service_date->format('d M Y')) ?></td>
                        <td class="fw-medium"><?= h($sr->service_type?->name ?? 'General Service') ?></td>
                        <td class="small text-muted"><?= h($sr->workshop?->name ?? '—') ?></td>
                        <td class="tabular-nums"><?= number_format((int) $sr->mileage) ?> km</td>
                        <td class="text-end fw-semibold tabular-nums"><?= number_format((float) $sr->total_cost, 2) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= $this->Url->build(['controller' => 'ServiceRecords', 'action' => 'view', $sr->id]) ?>" class="sk-icon-btn" title="View"><i class="bi bi-eye"></i></a>
                            <a href="<?= $this->Url->build(['controller' => 'ServiceRecords', 'action' => 'exportPdf', $sr->id]) ?>" target="_blank" class="sk-icon-btn sk-icon-danger" title="PDF Invoice"><i class="bi bi-file-earmark-pdf"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Maintenance Reminders</span>
        <span class="badge text-bg-light border tabular-nums"><?= count($vehicle->reminders) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Due Date</th>
                    <th>Due Mileage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($vehicle->reminders)): ?>
                <tr>
                    <td colspan="5">
                        <div class="sk-empty-state">
                            <div class="sk-empty-icon"><i class="bi bi-bell-slash"></i></div>
                            <div class="fw-medium">No reminders scheduled</div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($vehicle->reminders as $rem): ?>
                    <tr>
                        <td class="fw-medium"><?= h($rem->title) ?></td>
                        <td class="small text-muted"><?= h(ucfirst($rem->reminder_type)) ?></td>
                        <td class="tabular-nums"><?= $rem->due_date ? h($rem->due_date->format('d M Y')) : '—' ?></td>
                        <td class="tabular-nums"><?= $rem->due_mileage ? number_format((int) $rem->due_mileage) . ' km' : '—' ?></td>
                        <td>
                            <?php if ($rem->status === 'done'): ?>
                                <span class="badge text-bg-success">Done</span>
                            <?php elseif ($rem->isOverdue($vehicle)): ?>
                                <span class="badge text-bg-danger">Overdue</span>
                            <?php else: ?>
                                <span class="badge text-bg-primary">Open</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

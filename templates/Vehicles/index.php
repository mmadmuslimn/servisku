<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Vehicle[] $vehicles
 */
$this->assign('title', 'Vehicles');
$this->assign('page_title', 'Vehicles');
$csrfToken = (string) $this->request->getAttribute('csrfToken');
?>
<div class="sk-page-header">
    <div>
        <div class="sk-eyebrow">Fleet Registry</div>
        <h2 class="sk-page-title"><?= $authUser->isOwner() ? 'My Vehicles' : 'Registered Vehicles' ?></h2>
        <p class="sk-page-subtitle">Cars &amp; motorcycles linked to models, road tax &amp; insurance expiry, and full service history.</p>
    </div>
    <a href="<?= $this->Url->build(['action' => 'add']) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Register Vehicle
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="<?= $this->Url->build(['action' => 'index']) ?>" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" value="<?= h($search) ?>" placeholder="Plate, chassis no., make, model, owner...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <select name="vehicle_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="car" <?= $vehicleType === 'car' ? 'selected' : '' ?>>Car</option>
                    <option value="motorcycle" <?= $vehicleType === 'motorcycle' ? 'selected' : '' ?>>Motorcycle</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Fuel</label>
                <select name="fuel_type" class="form-select">
                    <option value="">All Fuel</option>
                    <option value="petrol" <?= $fuelType === 'petrol' ? 'selected' : '' ?>>Petrol</option>
                    <option value="hybrid" <?= $fuelType === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                    <option value="ev" <?= $fuelType === 'ev' ? 'selected' : '' ?>>EV</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn sk-btn-tonal">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Plate &amp; Chassis</th>
                    <th>Model &amp; Specs</th>
                    <th>Owner</th>
                    <th>Mileage</th>
                    <th>Road Tax / Ins</th>
                    <th class="text-center">Services</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($vehicles->count() === 0): ?>
                <tr>
                    <td colspan="7">
                        <div class="sk-empty-state">
                            <div class="sk-empty-icon"><i class="bi bi-car-front"></i></div>
                            <div class="fw-medium">No vehicles found</div>
                            <div class="small text-muted mt-1">Try adjusting your filters or register a new vehicle.</div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($vehicles as $v): ?>
                    <tr>
                        <td>
                            <span class="plate-badge"><?= h($v->plate) ?></span>
                            <div class="small text-muted mt-1"><code><?= h($v->chassis_no ?: 'No chassis') ?></code></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= h($v->vehicle_model->full_name) ?> (<?= (int) $v->year ?>)</div>
                            <div class="small text-muted">
                                <?= h(ucfirst($v->vehicle_model->vehicle_type)) ?> &bull;
                                <?= h(strtoupper($v->vehicle_model->fuel_type)) ?> &bull;
                                <?= h(strtoupper($v->vehicle_model->transmission)) ?>
                                <?php if ($v->vehicle_model->engine_cc): ?> &bull; <?= (int) $v->vehicle_model->engine_cc ?>cc<?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="fw-medium"><?= h($v->owner->name) ?></div>
                            <div class="small text-muted"><?= h($v->owner->phone ?: $v->owner->email) ?></div>
                        </td>
                        <td class="fw-medium text-nowrap tabular-nums"><?= number_format((int) $v->current_mileage) ?> km</td>
                        <td class="small text-nowrap tabular-nums">
                            <div>RT: <?= $v->road_tax_expiry ? h($v->road_tax_expiry->format('d M Y')) : '—' ?></div>
                            <div class="text-muted">Ins: <?= $v->insurance_expiry ? h($v->insurance_expiry->format('d M Y')) : '—' ?></div>
                        </td>
                        <td class="text-center"><span class="badge text-bg-light border tabular-nums"><?= (int) ($serviceCounts[$v->id] ?? 0) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= $this->Url->build(['action' => 'view', $v->id]) ?>" class="sk-icon-btn" title="View"><i class="bi bi-eye"></i></a>
                            <a href="<?= $this->Url->build(['action' => 'edit', $v->id]) ?>" class="sk-icon-btn sk-icon-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= $this->Url->build(['action' => 'delete', $v->id]) ?>" class="d-inline"
                                  data-confirm="Delete vehicle <?= h($v->plate) ?> and all its service records &amp; reminders?">
                                <input type="hidden" name="_csrfToken" value="<?= h($csrfToken) ?>">
                                <button type="submit" class="sk-icon-btn sk-icon-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($this->Paginator->total() > 1): ?>
        <div class="card-footer d-flex justify-content-between align-items-center small text-muted">
            <span><?= $this->Paginator->counter('Page {{page}} of {{pages}}') ?></span>
            <ul class="pagination pagination-sm mb-0"><?= $this->Paginator->prev('‹') . $this->Paginator->numbers() . $this->Paginator->next('›') ?></ul>
        </div>
    <?php endif; ?>
</div>

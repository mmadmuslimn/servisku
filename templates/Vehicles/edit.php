<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Vehicle $vehicle
 */
$this->assign('title', 'Edit Vehicle');
$this->assign('page_title', 'Edit Vehicle: ' . $vehicle->plate);
$csrfToken = (string) $this->request->getAttribute('csrfToken');
$errors = $vehicle->getErrors();
?>
<div class="mb-4">
    <a href="<?= $this->Url->build(['action' => 'view', $vehicle->id]) ?>" class="btn btn-sm sk-btn-tonal">
        <i class="bi bi-arrow-left me-1"></i>Back to Vehicle
    </a>
</div>

<div class="card" style="max-width: 860px;">
    <div class="card-header">Update Vehicle Details</div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="sk-flash sk-flash-danger small mb-4" role="alert">
                <span class="sk-flash-icon"><i class="bi bi-exclamation-lg"></i></span>
                <ul class="mb-0 ps-3 flex-grow-1"><?php foreach ($errors as $fe) { foreach ($fe as $m) { echo '<li>' . h($m) . '</li>'; } } ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $this->Url->build(['action' => 'edit', $vehicle->id]) ?>" novalidate>
            <input type="hidden" name="_csrfToken" value="<?= h($csrfToken) ?>">
            <div class="row g-3">
                <?php if (!$authUser->isOwner()): ?>
                    <div class="col-md-6">
                        <label class="form-label">Vehicle Owner *</label>
                        <select name="user_id" class="form-select" required>
                            <?php foreach ($owners as $owner): ?>
                                <option value="<?= (int) $owner->id ?>" <?= (string) $vehicle->user_id === (string) $owner->id ? 'selected' : '' ?>>
                                    <?= h($owner->name) ?> (<?= h($owner->email) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="<?= $authUser->isOwner() ? 'col-md-8' : 'col-md-6' ?>">
                    <label class="form-label">Vehicle Model *</label>
                    <select name="vehicle_model_id" class="form-select" required>
                        <?php foreach ($vehicleModels as $vm): ?>
                            <option value="<?= (int) $vm->id ?>" <?= (string) $vehicle->vehicle_model_id === (string) $vm->id ? 'selected' : '' ?>>
                                <?= h($vm->full_name) ?> (<?= h(ucfirst($vm->vehicle_type)) ?>, <?= h(strtoupper($vm->fuel_type)) ?>, <?= h(strtoupper($vm->transmission)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4"><label class="form-label">Plate Number *</label><input type="text" name="plate" class="form-control text-uppercase" value="<?= h((string) $vehicle->plate) ?>" required></div>
                <div class="col-md-4"><label class="form-label">Chassis No.</label><input type="text" name="chassis_no" class="form-control text-uppercase" maxlength="17" value="<?= h((string) $vehicle->chassis_no) ?>"></div>
                <div class="col-md-4"><label class="form-label">Year *</label><input type="number" name="year" class="form-control" value="<?= (int) $vehicle->year ?>" required></div>
                <div class="col-md-4"><label class="form-label">Colour</label><input type="text" name="colour" class="form-control" value="<?= h((string) $vehicle->colour) ?>"></div>
                <div class="col-md-4"><label class="form-label">Current Mileage (km) *</label><input type="number" name="current_mileage" class="form-control" min="0" value="<?= (int) $vehicle->current_mileage ?>" required></div>
                <div class="col-md-4"><label class="form-label">Road Tax Expiry</label><input type="date" name="road_tax_expiry" class="form-control" value="<?= $vehicle->road_tax_expiry ? h($vehicle->road_tax_expiry->format('Y-m-d')) : '' ?>"></div>
                <div class="col-md-4"><label class="form-label">Insurance Expiry</label><input type="date" name="insurance_expiry" class="form-control" value="<?= $vehicle->insurance_expiry ? h($vehicle->insurance_expiry->format('Y-m-d')) : '' ?>"></div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                <a href="<?= $this->Url->build(['action' => 'view', $vehicle->id]) ?>" class="btn sk-btn-tonal">Cancel</a>
            </div>
        </form>
    </div>
</div>

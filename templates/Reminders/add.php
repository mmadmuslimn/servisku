<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reminder $reminder
 */
$this->assign('title', 'New Reminder');
$this->assign('page_title', 'Schedule Maintenance Reminder');
$csrfToken = (string) $this->request->getAttribute('csrfToken');
$errors = $reminder->getErrors();
?>
<div class="mb-4"><a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn btn-sm sk-btn-tonal"><i class="bi bi-arrow-left me-1"></i>Back to Reminders</a></div>

<div class="card" style="max-width: 780px;">
    <div class="card-header">New Maintenance Reminder</div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="sk-flash sk-flash-danger small mb-4" role="alert">
                <span class="sk-flash-icon"><i class="bi bi-exclamation-lg"></i></span>
                <ul class="mb-0 ps-3 flex-grow-1"><?php foreach ($errors as $fe) { foreach ($fe as $m) { echo '<li>' . h($m) . '</li>'; } } ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $this->Url->build(['action' => 'add']) ?>" novalidate>
            <input type="hidden" name="_csrfToken" value="<?= h($csrfToken) ?>">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="vehicle_id" class="form-label">Vehicle *</label>
                    <select id="vehicle_id" name="vehicle_id" class="form-select" required>
                        <option value="">-- Select Vehicle --</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= (int) $v->id ?>" data-mileage="<?= (int) $v->current_mileage ?>"
                                <?= (string) $this->request->getData('vehicle_id', $selectedVehicleId) === (string) $v->id ? 'selected' : '' ?>>
                                <?= h($v->plate) ?> — <?= h($v->vehicle_model->full_name) ?> (<?= h($v->owner->name) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="vehicle_mileage_hint" class="form-text"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Reminder Type *</label>
                    <select name="reminder_type" class="form-select" required>
                        <option value="mileage" <?= $this->request->getData('reminder_type', 'mileage') === 'mileage' ? 'selected' : '' ?>>Mileage</option>
                        <option value="date" <?= $this->request->getData('reminder_type') === 'date' ? 'selected' : '' ?>>Date</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Reminder Title *</label>
                    <input type="text" name="title" class="form-control" value="<?= h((string) $this->request->getData('title')) ?>" placeholder="e.g. 40,000 km periodic service" required>
                </div>
                <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= h((string) $this->request->getData('due_date', date('Y-m-d', strtotime('+6 months')))) ?>"></div>
                <div class="col-md-4"><label class="form-label">Due Mileage (km)</label><input type="number" name="due_mileage" class="form-control" min="0" value="<?= h((string) $this->request->getData('due_mileage')) ?>" placeholder="e.g. 40120"></div>
                <div class="col-md-4">
                    <label class="form-label">Linked Service Record</label>
                    <select name="service_record_id" class="form-select">
                        <option value="">-- Optional --</option>
                        <?php foreach ($serviceRecords as $sr): ?>
                            <option value="<?= (int) $sr->id ?>" <?= (string) $this->request->getData('service_record_id') === (string) $sr->id ? 'selected' : '' ?>>
                                <?= h($sr->invoice_no ?? '#' . $sr->id) ?> (<?= h($sr->vehicle->plate) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Reminder</button>
                <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn sk-btn-tonal">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reminder $reminder
 */
$this->assign('title', 'Edit Reminder');
$this->assign('page_title', 'Edit Maintenance Reminder');
$csrfToken = (string) $this->request->getAttribute('csrfToken');
$errors = $reminder->getErrors();
?>
<div class="mb-4"><a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn btn-sm sk-btn-tonal"><i class="bi bi-arrow-left me-1"></i>Back to Reminders</a></div>

<div class="card" style="max-width: 780px;">
    <div class="card-header">Edit Reminder</div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="sk-flash sk-flash-danger small mb-4" role="alert">
                <span class="sk-flash-icon"><i class="bi bi-exclamation-lg"></i></span>
                <ul class="mb-0 ps-3 flex-grow-1"><?php foreach ($errors as $fe) { foreach ($fe as $m) { echo '<li>' . h($m) . '</li>'; } } ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $this->Url->build(['action' => 'edit', $reminder->id]) ?>" novalidate>
            <input type="hidden" name="_csrfToken" value="<?= h($csrfToken) ?>">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="vehicle_id" class="form-label">Vehicle *</label>
                    <select id="vehicle_id" name="vehicle_id" class="form-select" required>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= (int) $v->id ?>" data-mileage="<?= (int) $v->current_mileage ?>"
                                <?= (string) $reminder->vehicle_id === (string) $v->id ? 'selected' : '' ?>>
                                <?= h($v->plate) ?> — <?= h($v->vehicle_model->full_name) ?> (<?= h($v->owner->name) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Reminder Type *</label>
                    <select name="reminder_type" class="form-select" required>
                        <option value="mileage" <?= $reminder->reminder_type === 'mileage' ? 'selected' : '' ?>>Mileage</option>
                        <option value="date" <?= $reminder->reminder_type === 'date' ? 'selected' : '' ?>>Date</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Reminder Title *</label>
                    <input type="text" name="title" class="form-control" value="<?= h((string) $reminder->title) ?>" required>
                </div>
                <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= $reminder->due_date ? h($reminder->due_date->format('Y-m-d')) : '' ?>"></div>
                <div class="col-md-4"><label class="form-label">Due Mileage (km)</label><input type="number" name="due_mileage" class="form-control" min="0" value="<?= h((string) $reminder->due_mileage) ?>"></div>
                <div class="col-md-4">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="open" <?= $reminder->status === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="done" <?= $reminder->status === 'done' ? 'selected' : '' ?>>Done</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Linked Service Record</label>
                    <select name="service_record_id" class="form-select">
                        <option value="">-- Optional --</option>
                        <?php foreach ($serviceRecords as $sr): ?>
                            <option value="<?= (int) $sr->id ?>" <?= (string) $reminder->service_record_id === (string) $sr->id ? 'selected' : '' ?>>
                                <?= h($sr->invoice_no ?? '#' . $sr->id) ?> (<?= h($sr->vehicle->plate) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn sk-btn-tonal">Cancel</a>
            </div>
        </form>
    </div>
</div>

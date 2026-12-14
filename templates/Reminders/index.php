<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reminder[] $reminders
 */
$this->assign('title', 'Maintenance Reminders');
$this->assign('page_title', 'Maintenance Reminders');
$csrfToken = (string) $this->request->getAttribute('csrfToken');
?>
<div class="sk-page-header">
    <div>
        <div class="sk-eyebrow">Proactive Care</div>
        <h2 class="sk-page-title">Maintenance Reminders</h2>
        <p class="sk-page-subtitle">Track upcoming &amp; overdue service reminders by date or mileage, with notification &amp; completion logs.</p>
    </div>
    <a href="<?= $this->Url->build(['action' => 'add']) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Reminder
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="<?= $this->Url->build(['action' => 'index']) ?>" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" value="<?= h($search) ?>" placeholder="Title, vehicle plate, or owner name...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
                    <option value="done" <?= $status === 'done' ? 'selected' : '' ?>>Done</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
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
                    <th>Vehicle &amp; Owner</th>
                    <th>Reminder Title</th>
                    <th>Due Date / Mileage</th>
                    <th>Activity Log</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($reminders)): ?>
                <tr>
                    <td colspan="6">
                        <div class="sk-empty-state">
                            <div class="sk-empty-icon"><i class="bi bi-bell-slash"></i></div>
                            <div class="fw-medium">No reminders found</div>
                            <div class="small text-muted mt-1">Schedule a new reminder to stay ahead of vehicle maintenance.</div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($reminders as $rem): ?>
                    <tr>
                        <td>
                            <span class="plate-badge"><?= h($rem->vehicle->plate) ?></span>
                            <div class="small fw-medium mt-1"><?= h($rem->vehicle->owner->name) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= h($rem->title) ?></div>
                            <div class="small text-muted">
                                Trigger: <?= h(ucfirst($rem->reminder_type)) ?>
                                <?php if ($rem->service_record): ?> &bull; From <code><?= h($rem->service_record->invoice_no) ?></code><?php endif; ?>
                            </div>
                        </td>
                        <td class="small tabular-nums">
                            <div>Date: <strong><?= $rem->due_date ? h($rem->due_date->format('d M Y')) : '—' ?></strong></div>
                            <div class="text-muted">Mileage: <strong style="color: var(--sk-text-primary);"><?= $rem->due_mileage ? number_format((int) $rem->due_mileage) . ' km' : '—' ?></strong> (Now: <?= number_format((int) $rem->vehicle->current_mileage) ?> km)</div>
                        </td>
                        <td class="small text-muted tabular-nums">
                            <div>Notified: <?= $rem->notified_at ? h($rem->notified_at->format('d M Y H:i')) : '—' ?></div>
                            <div>Completed: <?= $rem->completed_at ? h($rem->completed_at->format('d M Y H:i')) : '—' ?></div>
                        </td>
                        <td>
                            <?php if ($rem->status === 'done'): ?>
                                <span class="badge text-bg-success">Done</span>
                            <?php elseif ($rem->isOverdue()): ?>
                                <span class="badge text-bg-danger">Overdue</span>
                            <?php else: ?>
                                <span class="badge text-bg-primary">Open</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($rem->status === 'open'): ?>
                                <form method="post" action="<?= $this->Url->build(['action' => 'markNotified', $rem->id]) ?>" class="d-inline">
                                    <input type="hidden" name="_csrfToken" value="<?= h($csrfToken) ?>">
                                    <button type="submit" class="sk-icon-btn" title="Log Notified"><i class="bi bi-send"></i></button>
                                </form>
                                <form method="post" action="<?= $this->Url->build(['action' => 'markDone', $rem->id]) ?>" class="d-inline">
                                    <input type="hidden" name="_csrfToken" value="<?= h($csrfToken) ?>">
                                    <button type="submit" class="sk-icon-btn sk-icon-success" title="Mark Done"><i class="bi bi-check2-circle"></i></button>
                                </form>
                            <?php endif; ?>
                            <a href="<?= $this->Url->build(['action' => 'edit', $rem->id]) ?>" class="sk-icon-btn sk-icon-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= $this->Url->build(['action' => 'delete', $rem->id]) ?>" class="d-inline" data-confirm="Delete this reminder?">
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
</div>

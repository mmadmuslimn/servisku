<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Reports & PDF');
$this->assign('page_title', 'Reports & PDF Export');
$exportQuery = http_build_query($filters);
?>
<div class="sk-page-header">
    <div>
        <div class="sk-eyebrow">Analytics</div>
        <h2 class="sk-page-title">Service &amp; Cost Reports</h2>
        <p class="sk-page-subtitle">Filter by date, workshop, service category, vehicle plate, payment method, or warranty.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= $this->Url->build(['action' => 'exportPdf']) . ($exportQuery ? '?' . $exportQuery : '') ?>" target="_blank" class="btn sk-btn-tonal">
            <i class="bi bi-file-earmark-pdf me-1"></i>Preview PDF
        </a>
        <a href="<?= $this->Url->build(['action' => 'exportPdf']) . '?' . ($exportQuery ? $exportQuery . '&' : '') . 'download=1' ?>" class="btn btn-primary">
            <i class="bi bi-download me-1"></i>Download PDF
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="<?= $this->Url->build(['action' => 'index']) ?>" class="row g-3 align-items-end">
            <div class="col-md-2"><label class="form-label">Date From</label><input type="date" name="date_from" class="form-control" value="<?= h($filters['date_from']) ?>"></div>
            <div class="col-md-2"><label class="form-label">Date To</label><input type="date" name="date_to" class="form-control" value="<?= h($filters['date_to']) ?>"></div>
            <div class="col-md-3">
                <label class="form-label">Workshop</label>
                <select name="workshop_id" class="form-select">
                    <option value="">All Workshops</option>
                    <?php foreach ($workshops as $w): ?>
                        <option value="<?= (int) $w->id ?>" <?= (string) $filters['workshop_id'] === (string) $w->id ? 'selected' : '' ?>><?= h($w->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Category</label>
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach (['periodic', 'repair', 'tyre', 'other'] as $cat): ?>
                        <option value="<?= h($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= h(ucfirst($cat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Vehicle Plate</label><input type="text" name="plate" class="form-control text-uppercase" value="<?= h($filters['plate']) ?>" placeholder="e.g. VKB 8821"></div>
            <div class="col-md-2">
                <label class="form-label">Payment</label>
                <select name="payment_method" class="form-select">
                    <option value="">All Methods</option>
                    <option value="cash" <?= $filters['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="card" <?= $filters['payment_method'] === 'card' ? 'selected' : '' ?>>Card</option>
                    <option value="ewallet" <?= $filters['payment_method'] === 'ewallet' ? 'selected' : '' ?>>e-Wallet</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Warranty</label>
                <select name="under_warranty" class="form-select">
                    <option value="">All</option>
                    <option value="1" <?= $filters['under_warranty'] === '1' ? 'selected' : '' ?>>Under Warranty</option>
                    <option value="0" <?= $filters['under_warranty'] === '0' ? 'selected' : '' ?>>Non-Warranty</option>
                </select>
            </div>
            <div class="col-md-8 d-flex gap-2">
                <button type="submit" class="btn btn-dark"><i class="bi bi-funnel me-1"></i>Apply Filters</button>
                <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn sk-btn-tonal">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Filtered Service Visits</div>
                <div class="kpi-value mt-2"><?= (int) $summary['count'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Parts / Labour Split</div>
                <div class="fw-bold mt-2 tabular-nums" style="font-size: 1.05rem;">RM <?= number_format((float) $summary['total_parts'], 2) ?></div>
                <div class="kpi-sub tabular-nums">Labour: RM <?= number_format((float) $summary['total_labour'], 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Grand Total Invoiced</div>
                <div class="kpi-value mt-2" style="color: var(--sk-accent);">RM <?= number_format((float) $summary['grand_total'], 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Under Warranty Visits</div>
                <div class="kpi-value mt-2" style="color: var(--sk-success);"><?= (int) $summary['warranty_count'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Plate</th>
                    <th>Model &amp; Owner</th>
                    <th>Workshop &amp; Type</th>
                    <th class="text-end">Parts (RM)</th>
                    <th class="text-end">Labour (RM)</th>
                    <th class="text-end">Total (RM)</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($records)): ?>
                <tr>
                    <td colspan="9">
                        <div class="sk-empty-state">
                            <div class="sk-empty-icon"><i class="bi bi-bar-chart"></i></div>
                            <div class="fw-medium">No matching records</div>
                            <div class="small text-muted mt-1">Adjust your filter criteria to see results.</div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($records as $sr): ?>
                    <tr>
                        <td><a href="<?= $this->Url->build(['controller' => 'ServiceRecords', 'action' => 'view', $sr->id]) ?>" class="text-decoration-none"><code><?= h($sr->invoice_no ?? '#' . $sr->id) ?></code></a></td>
                        <td class="text-nowrap tabular-nums"><?= h($sr->service_date->format('d M Y')) ?></td>
                        <td><span class="plate-badge"><?= h($sr->vehicle->plate) ?></span></td>
                        <td class="small"><div class="fw-medium"><?= h($sr->vehicle->vehicle_model->full_name) ?></div><div class="text-muted"><?= h($sr->vehicle->owner->name) ?></div></td>
                        <td class="small"><div><?= h($sr->service_type?->name ?? 'General') ?></div><div class="text-muted"><?= h($sr->workshop?->name ?? '—') ?></div></td>
                        <td class="text-end tabular-nums"><?= number_format((float) $sr->parts_cost, 2) ?></td>
                        <td class="text-end tabular-nums"><?= number_format((float) $sr->labour_cost, 2) ?></td>
                        <td class="text-end fw-semibold tabular-nums"><?= number_format((float) $sr->total_cost, 2) ?></td>
                        <td class="small">
                            <?php if ($sr->payment_method): ?><span class="badge text-bg-secondary"><?= h(strtoupper($sr->payment_method)) ?></span><?php else: ?>—<?php endif; ?>
                            <?php if ($sr->under_warranty): ?> <span class="badge text-bg-success">W</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <?php if (!empty($records)): ?>
                <tfoot class="fw-bold tabular-nums">
                    <tr>
                        <td colspan="5" class="text-end text-muted small text-uppercase">Grand Total (<?= (int) $summary['count'] ?> visits)</td>
                        <td class="text-end">RM <?= number_format((float) $summary['total_parts'], 2) ?></td>
                        <td class="text-end">RM <?= number_format((float) $summary['total_labour'], 2) ?></td>
                        <td class="text-end" style="color: var(--sk-accent);">RM <?= number_format((float) $summary['grand_total'], 2) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

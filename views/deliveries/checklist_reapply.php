<?php
/**
 * Réapplication des règles documentaires actuelles à une expédition existante : prévisualisation puis confirmation motivée.
 * @var array $d expédition @var bool $allowed @var list<array<string,mixed>> $changes (ChecklistService::planForDelivery)
 */
use App\Core\View;

$id = (int) $d['id'];
$req = function (?array $r): string {
    if ($r === null) {
        return '—';
    }
    if (!$r['required']) {
        return t('documents.reapply.optional');
    }
    return $r['blocking_stage'] ? t('documents.reapply.blocking', ['stage' => t('documents.stage.' . $r['blocking_stage'])]) : t('documents.reapply.required');
};
$badge = ['add' => 'available', 'update' => 'maintenance', 'remove' => 'breakdown', 'obsolete' => 'neutral'];

echo View::partial('partials/page_header', [
    'icon' => 'refresh-cw',
    'heading' => t('documents.reapply.title', ['ref' => $d['reference']]),
    'meta' => $d['order_reference'] . ' · ' . $d['customer_name'],
    'actions' => '<a class="btn" href="' . e(url("/deliveries/$id#documents")) . '">' . icon('arrow-left') . ' ' . e(t('common.cancel')) . '</a>',
]);
?>
<?php if (!$allowed): ?>
    <div class="alert alert--error" role="alert"><?= icon('lock') ?> <span><?= e(t('documents.error.reapply_closed')) ?></span></div>
<?php elseif (!$changes): ?>
    <div class="alert alert--success" role="status"><?= icon('circle-check') ?> <span><?= e(t('documents.reapply.none')) ?></span></div>
<?php else: ?>
<section class="card">
    <div class="card__title"><h2><?= icon('list') ?> <?= e(t('documents.reapply.changes', ['n' => count($changes)])) ?></h2></div>
    <p class="hint"><?= icon('info') ?> <?= e(t('documents.reapply.hint')) ?></p>
    <div class="table-wrap">
    <table class="table">
        <thead><tr>
            <th><?= e(t('documents.reapply.col.action')) ?></th>
            <th><?= e(t('documents.reapply.col.document')) ?></th>
            <th><?= e(t('documents.reapply.col.level')) ?></th>
            <th><?= e(t('documents.reapply.col.before')) ?></th>
            <th><?= e(t('documents.reapply.col.after')) ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($changes as $c): ?>
            <tr>
                <td><span class="badge badge--<?= $badge[$c['action']] ?>"><?= e(t('documents.reapply.action.' . $c['action'])) ?></span></td>
                <td><span class="mono"><?= e($c['code']) ?></span> <?= e($c['name']) ?></td>
                <td><?= e(t('documents.reapply.level.' . $c['level'])) ?></td>
                <td><?= e($req($c['from'])) ?></td>
                <td><?= e($c['action'] === 'remove' ? t('documents.reapply.removed') : $req($c['to'])) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
</section>

<section class="card">
    <div class="card__title"><h2><?= icon('check') ?> <?= e(t('documents.reapply.confirm_title')) ?></h2></div>
    <form method="post" action="<?= e(url("/deliveries/$id/checklist")) ?>" data-no-ajax>
        <?= csrf_field() ?>
        <div class="field">
            <label for="reason" class="required"><?= e(t('documents.reapply.reason')) ?></label>
            <textarea id="reason" name="reason" rows="2" maxlength="300" required></textarea>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= e(url("/deliveries/$id#documents")) ?>"><?= e(t('common.cancel')) ?></a>
            <button type="submit" class="btn btn--primary"><?= icon('refresh-cw') ?> <?= e(t('documents.reapply.submit')) ?></button>
        </div>
    </form>
</section>
<?php endif ?>

<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */
    $palette = ['#3b658c', '#2b7b66', '#d19b32', '#b54a51', '#7066a0', '#41858d', '#8c7259', '#6b7888'];
    $total = array_sum(array_column($chart['items'], 'value'));
    $maximum = $chart['unit'] === '%' ? 100 : max([1, ...array_column($chart['items'], 'value')]);
    $segments = [];
    $colors = [];
    $semantic = ['Confirmed' => '#3b658c', 'Ongoing' => '#41858d', 'Completed' => '#2b7b66', 'Approved' => '#2b7b66', 'Placed' => '#2b7b66',
        'Offer accepted' => '#2b7b66', 'Rejected' => '#b54a51', 'Ended early' => '#b54a51', 'Cancelled' => '#b54a51', 'Late' => '#b54a51', 'Missing' => '#b54a51',
        'Offer declined' => '#b54a51', 'Offer expired' => '#b54a51', 'Pending' => '#d19b32', 'Pending review' => '#d19b32', 'Corrections requested' => '#d19b32',
        'Without placement' => '#d19b32', 'Awaiting evaluation' => '#d19b32', 'Needs follow-up' => '#d19b32', 'No current flags' => '#2b7b66'];
    $angle = 0;
    foreach ($chart['items'] as $key => $item) {
        $next = $total > 0 ? $angle + $item['value'] / $total * 100 : 0;
        $colors[$key] = $semantic[$item['label']] ?? $palette[$key % count($palette)];
        $segments[] = $colors[$key].' '.round($angle, 3).'% '.round($next, 3).'%';
        $angle = $next;
    }
?>
<section class="dashboard-panel report-chart">
    <h2><?php echo e($chart['title']); ?></h2>
    <?php if ($chart['note']): ?><p class="helper"><?php echo e($chart['note']); ?></p><?php endif; ?>
    <?php if (! $chart['items'] || $total === 0): ?>
        <p class="report-empty">No matching data.</p>
    <?php elseif ($donut): ?>
        <div class="report-distribution">
            <div class="report-donut" aria-hidden="true" style="background: conic-gradient(<?php echo e(implode(', ', $segments)); ?>)"><div><strong><?php echo e(number_format($total)); ?></strong><span><?php echo e($chart['unit']); ?></span></div></div>
            <ul class="report-legend">
                <?php foreach ($chart['items'] as $key => $item): ?><li>
                    <span class="report-swatch" style="background: <?php echo e($colors[$key]); ?>" aria-hidden="true"></span>
                    <span><?php echo e($item['label']); ?></span><strong><?php echo e(number_format($item['value'])); ?></strong><small><?php echo e(number_format($item['value'] / $total * 100, 1)); ?>%</small>
                </li><?php endforeach; ?>
            </ul>
        </div>
    <?php else: ?>
        <ol class="report-bars">
            <?php foreach ($chart['items'] as $key => $item): ?><li>
                <div><span><?php echo e($item['label']); ?></span><strong><?php echo e(number_format($item['value'], $chart['unit'] === '%' ? 1 : 0)); ?><?php echo $chart['unit'] === '%' ? '%' : ''; ?></strong></div>
                <span class="report-bar-track" aria-hidden="true"><span style="width: <?php echo e(round(max(0, min(100, $item['value'] / $maximum * 100)), 2)); ?>%; background: <?php echo e($colors[$key]); ?>"></span></span>
            </li><?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $managed = $managed ?? false; ?>
<section aria-label="Resource library">
    <ul class="resource-list">
        <?php $empty1 = true; foreach ($resources as $resource): $empty1 = false; ?>
            <li>
                <details class="resource-details resource-card">
                    <summary class="resource-summary">
                        <span class="resource-title">
                            <span class="disclosure-chevron" aria-hidden="true"></span>
                            <strong><?php echo e($resource->title); ?></strong>
                        </span>
                        <span class="resource-summary-meta">
                            <span class="resource-category"><?php echo e(\App\Models\StudentResource::CATEGORIES[$resource->category] ?? 'Resource'); ?></span>
                            <span class="resource-count"><?php echo e(trans_choice(':count file|:count files', 1 + $resource->files->count())); ?></span>
                        </span>
                    </summary>
                    <div class="resource-expanded">
                        <dl class="resource-published">
                            <div>
                                <dt>Uploaded</dt>
                                <dd>
                                    <time datetime="<?php echo e($resource->created_at->toIso8601String()); ?>">
                                        <?php echo e($resource->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?>
                                    </time>
                                </dd>
                            </div>
                            <?php if ($managed): ?>
                                <div>
                                    <dt>Cohort</dt>
                                    <dd><?php echo e($resource->session?->name ?? 'All cohorts'); ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if ($managed || $resource->faculty): ?>
                                <div>
                                    <dt>Faculty</dt>
                                    <dd>
                                        <?php echo e($resource->faculty ? (\App\Enums\Faculty::tryFrom($resource->faculty)?->label() ?? $resource->faculty) : 'All faculties'); ?>
                                    </dd>
                                </div>
                            <?php endif; ?>
                        </dl>
                        <?php if (filled($resource->description)): ?>
                            <div class="resource-description">
                                <h3>Details &amp; instructions</h3>
                                <p class="preserve-lines"><?php echo e($resource->description); ?></p>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3>Attached files</h3>
                            <?php echo $__viewRenderer->partial('internship.resources.files', [], get_defined_vars()); ?>
                        </div>
                    </div>
                </details>
            </li>
        <?php endforeach; if ($empty1): ?>
            <li class="dashboard-panel resource-empty">
                <?php echo e($managed ? 'No matching resources.' : 'No resources available for your cohort and faculty yet.'); ?>
            </li>
        <?php endif; ?>
    </ul>
</section>

<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ $__view->push('scripts', true, 'pdf-preview'); ?>
    <script src="<?php echo e(asset('js/pdf-preview.js').'?v='.filemtime(public_path('js/pdf-preview.js'))); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->push('dialogs', true, 'pdf-preview'); ?>
    <dialog class="pdf-overlay" data-pdf-dialog aria-labelledby="pdf-overlay-title">
        <header class="pdf-viewer-toolbar">
            <form method="dialog">
                <button class="pdf-viewer-action" type="submit" autofocus>
                    <?php echo $__viewRenderer->component('icon', ['name' => 'arrow-left'], ''); ?> Close
                </button>
            </form>
            <h2 id="pdf-overlay-title" data-pdf-title></h2>
            <a class="pdf-viewer-action" data-pdf-download-link>
                <?php echo $__viewRenderer->component('icon', ['name' => 'download'], ''); ?> Download
            </a>
        </header>
        <iframe class="pdf-preview-frame" data-pdf-frame title="PDF preview"></iframe>
    </dialog>
<?php $__view->stop(); ?>

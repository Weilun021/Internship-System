<!-- Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. -->
<ul class="attachment-list">
    <?php echo $__viewRenderer->component('resource-attachment', ['name' => $resource->original_name ?? $resource->title.'.'.$resource->extension, 'extension' => $resource->extension, 'download' => route('resources.download', $resource), 'preview' => $resource->extension === 'pdf' ? route('resources.preview', $resource) : null], ''); ?>
    <?php foreach ($resource->files as $file): ?>
        <?php echo $__viewRenderer->component('resource-attachment', ['name' => $file->original_name, 'extension' => $file->extension, 'download' => route('resources.files.download', [$resource, $file]), 'preview' => $file->extension === 'pdf' ? route('resources.files.preview', [$resource, $file]) : null], ''); ?>
    <?php endforeach; ?>
</ul>

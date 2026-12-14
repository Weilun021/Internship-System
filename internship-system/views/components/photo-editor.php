<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<dialog class="photo-editor" aria-labelledby="photo-editor-title" data-photo-editor>
    <h2 id="photo-editor-title">Adjust photo</h2>
    <div
        class="photo-crop-stage"
        tabindex="0"
        role="group"
        aria-label="Photo position"
        aria-describedby="photo-crop-help"
        data-crop-stage
    >
        <canvas width="320" height="320" aria-label="Photo crop preview" data-crop-canvas></canvas>
    </div>
    <p id="photo-crop-help" class="helper">Drag or use arrow keys to move. Scroll or use Zoom to resize.</p>
    <label for="photo-zoom">Zoom</label>
    <input id="photo-zoom" type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom>
    <p class="photo-error" role="alert" data-crop-error hidden></p>
    <div class="photo-editor-actions">
        <button class="photo-cancel" type="button" data-crop-cancel>Cancel</button>
        <button class="button" type="button" data-crop-save>Save photo</button>
    </div>
</dialog>

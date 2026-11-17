<div class="padded-container">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= Backend::url('pixelvault/publishing/images') ?>">PixelVault Images</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($this->pageTitle) ?></li>
        </ol>
    </nav>

    <?php if ($this->fatalError): ?>
        <p class="flash-message static error"><?= e($this->fatalError) ?></p>
    <?php else: ?>
        <?= Form::ajax('onSave', ['flash' => true]) ?>
            <?= $this->formRender() ?>
            <div class="form-buttons">
                <button type="submit" class="btn btn-primary" data-attach-loading>
                    <?= $editing ? 'Save Image' : 'Create Image' ?>
                </button>
                <a class="btn btn-secondary" href="<?= Backend::url('pixelvault/publishing/images') ?>">Cancel</a>
                <?php if ($editing): ?>
                    <button type="button" class="btn btn-danger" data-request="onDelete"
                        data-request-confirm="Delete this image and its attachment?"
                        data-request-flash data-attach-loading>Delete Image</button>
                <?php endif ?>
            </div>
        <?= Form::close() ?>
    <?php endif ?>
</div>

